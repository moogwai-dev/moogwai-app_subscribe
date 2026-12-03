<?php
// This file is part of Moogwai - private project

/**
 * Seats life cycle and offer roles.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use Exception;
use moogwai_backoffice\core\context\context_app;
use app_subscribe\context\context_offer;
use app_subscribe\exceptions\SubscribeException;
use app_subscribe\event\subscription_created;
use app_subscribe\event\subscription_updated;
use app_subscribe\event\seat_assigned;
use app_subscribe\event\seat_revoked;

/**
 * A seat is a row of app_subscribe_subscription :
 * - ownerid : the payer, who can (re)assign the seat ;
 * - userid : the beneficiary, 0 when the seat is unassigned (pool) ;
 * - offerid / planid : what the seat gives. A user occupies at most one live seat per plan ;
 * - timestart / timeend : the validity period (timeend 0 : no end).
 *
 * A seat is active when it is assigned, not deleted, not suspended and within its period.
 * An active seat of an offer having a role, in an instance bound to an app, holds a role
 * assignment of that role, for the beneficiary, in the context given by the app,
 * marked component = 'app_subscribe' and itemid = seat id. Subscribe never touches
 * role assignments it does not own (manual or custom roles).
 *
 * All seat changes go through this class, which keeps roles, caches and events consistent.
 * The scheduled task \app_subscribe\task\sync_seats_task is the safety net (expirations,
 * failures, offers or roles changed after the seats were given).
 */
class seat_manager {

    /** @var string component marking the role assignments owned by subscribe */
    const COMPONENT = 'app_subscribe';

    /**
     * Tells if a seat is active.
     * @param object $seat a seat record.
     * @param int|null $now
     * @return bool
     */
    public static function is_active($seat, ?int $now = null): bool {
        $now = $now ?? time();
        return !empty($seat->userid) && empty($seat->deleted) && empty($seat->admin_suspended) &&
            $seat->timestart <= $now && (empty($seat->timeend) || $seat->timeend > $now);
    }

    /**
     * End of a period of some months.
     * @param int $start
     * @param int $months 0 : no end.
     * @return int
     */
    public static function period_end(int $start, int $months): int {
        if ($months <= 0) {
            return 0;
        }
        return strtotime('+'.$months.' months', $start);
    }

    /**
     * Provisions the seats of a purchase. Idempotent per bill item.
     *
     * Beneficiaries are user ids already resolved by the shop. For each of them, an existing live seat
     * in the same plan is renewed (same offer) or switched (other offer) rather than doubled.
     * Seats beyond the beneficiaries list are created unassigned (pool), unless the instance
     * gives the first of them to the buyer (autoassignbuyer).
     *
     * @param int $offerid
     * @param int $months duration of the period, 0 for no end.
     * @param int $quantity number of seats bought.
     * @param int $ownerid the buyer user id (0 if unknown).
     * @param array $userids beneficiaries user ids.
     * @param int $billitemid the shop bill item (0 if none).
     * @param string $transactionid the shop transaction id (stored on the seats).
     * @return array seat ids.
     */
    public static function provision_purchase(int $offerid, int $months, int $quantity, int $ownerid, array $userids,
                                              int $billitemid = 0, string $transactionid = ''): array {
        global $DB;

        $offer = $DB->get_record('app_subscribe_offer', ['id' => $offerid, 'deleted' => 0], '*', MUST_EXIST);
        $plan = $DB->get_record('app_subscribe_plan', ['id' => $offer->planid], '*', MUST_EXIST);
        $subscribe = $DB->get_record('app_subscribe', ['id' => $plan->subscribeid], '*', MUST_EXIST);

        // Idempotency : a bill item is produced once (production can be replayed by sales admins).
        if ($billitemid) {
            $existing = $DB->get_records('app_subscribe_subscription', ['shopbillitemid' => $billitemid, 'deleted' => 0],
                'id', 'id');
            if ($existing) {
                return array_keys($existing);
            }
        }

        $quantity = max(1, $quantity);

        // Valid, unique beneficiaries.
        $beneficiaries = [];
        foreach ($userids as $userid) {
            $userid = (int) $userid;
            if ($userid && !in_array($userid, $beneficiaries) &&
                    $DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
                $beneficiaries[] = $userid;
            }
        }
        if (!empty($subscribe->autoassignbuyer) && $ownerid && !in_array($ownerid, $beneficiaries) &&
                count($beneficiaries) < $quantity) {
            array_unshift($beneficiaries, $ownerid);
        }
        $beneficiaries = array_slice($beneficiaries, 0, $quantity);

        // Each seat goes through the common registration, also used by the external function subscribe().
        $seatids = [];
        foreach ($beneficiaries as $userid) {
            $seatids[] = self::register_seat($offerid, $userid, $ownerid, 0, 0, $months, $billitemid, $transactionid)['seatid'];
        }
        for ($i = count($beneficiaries); $i < $quantity; $i++) {
            $seatids[] = self::register_seat($offerid, 0, $ownerid, 0, 0, $months, $billitemid, $transactionid)['seatid'];
        }

        return $seatids;
    }

    /**
     * Registers one seat. Common entry point of the shop purchases (provision_purchase) and of the external
     * function app_subscribe_subscribe.
     *
     * - userid = 0 creates an unassigned seat (pool) ;
     * - a user holding a live seat in the plan gets it renewed (same offer) or switched (other offer) rather than doubled ;
     * - period : explicit timestart/timeend when given, else starts now and lasts $duration months (0 : no end).
     *   Without explicit dates, renewing the same offer extends the running period ;
     * - idempotent for an assigned seat of the same transaction (or bill item), offer and user : replays return the existing seat.
     *   Pool seats are not : a caller wanting n of them calls n times.
     *
     * @param int $offerid
     * @param int $userid the holder, 0 for an unassigned seat.
     * @param int $ownerid the payer, 0 : the holder.
     * @param int $timestart 0 : now.
     * @param int $timeend 0 : computed from the duration.
     * @param int $duration in months. Derived from the dates when only they are given.
     * @param int $billitemid the shop bill item (0 if none).
     * @param string $transactionid id of the transaction (shop or external service), '' if none.
     * @return array seatid, status (created|renewed|switched|existing), planid, offerid, userid, timestart, timeend.
     * @throws SubscribeException
     */
    public static function register_seat(int $offerid, int $userid, int $ownerid = 0, int $timestart = 0, int $timeend = 0,
                                         int $duration = 0, int $billitemid = 0, string $transactionid = ''): array {
        global $DB;

        $offer = $DB->get_record('app_subscribe_offer', ['id' => $offerid, 'deleted' => 0]);
        if (!$offer) {
            throw new SubscribeException('errorseatoffer', 'app_subscribe');
        }
        if ($userid && !$DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
            throw new SubscribeException('errorseatuser', 'app_subscribe');
        }
        if ($ownerid && !$DB->record_exists('user', ['id' => $ownerid, 'deleted' => 0])) {
            throw new SubscribeException('errorseatowner', 'app_subscribe');
        }

        if ($userid && ($transactionid !== '' || $billitemid)) {
            // A transaction can buy several offers : the offer is part of the replay key.
            $key = ['userid' => $userid, 'offerid' => $offerid, 'deleted' => 0];
            if ($transactionid !== '') {
                $key['transactionid'] = $transactionid;
            } else {
                $key['shopbillitemid'] = $billitemid;
            }
            $existing = $DB->get_records('app_subscribe_subscription', $key, 'id', '*', 0, 1);
            if ($existing) {
                return self::seat_result(reset($existing), 'existing');
            }
        }

        $explicit = ($timestart > 0 || $timeend > 0);
        $start = $timestart > 0 ? $timestart : time();
        if ($timeend > 0) {
            if ($timeend <= $start) {
                throw new SubscribeException('errorseatperiod', 'app_subscribe');
            }
            $end = $timeend;
            if ($duration <= 0) {
                $duration = max(1, (int) round(($timeend - $start) / (30.44 * DAYSECS)));
            }
        } else {
            $end = self::period_end($start, $duration);
        }

        $seat = $userid ? self::get_live_seat((int) $offer->planid, $userid) : false;
        if ($seat) {
            $status = ($seat->offerid == $offer->id) ? 'renewed' : 'switched';
            $seatid = self::renew_seat($seat, $offer, $duration, $ownerid, $billitemid, $transactionid,
                $explicit ? $start : null, $explicit ? $end : null);
        } else {
            $status = 'created';
            $seatid = self::create_seat($offer, $duration, $ownerid, $userid, $billitemid, $transactionid, $start, $end);
        }

        return self::seat_result($DB->get_record('app_subscribe_subscription', ['id' => $seatid], '*', MUST_EXIST), $status);
    }

    /**
     * Describes a seat for the callers of register_seat().
     * @param object $seat
     * @param string $status
     * @return array
     */
    protected static function seat_result($seat, string $status): array {
        return [
            'seatid' => (int) $seat->id,
            'status' => $status,
            'planid' => (int) $seat->planid,
            'offerid' => (int) $seat->offerid,
            'userid' => (int) $seat->userid,
            'timestart' => (int) $seat->timestart,
            'timeend' => (int) $seat->timeend,
            'transactionid' => (string) $seat->transactionid,
        ];
    }

    /**
     * The live seat (not deleted, not ended) of a user in a plan.
     * @param int $planid
     * @param int $userid
     * @param int $excludeid a seat id to ignore.
     * @return object|false
     */
    public static function get_live_seat(int $planid, int $userid, int $excludeid = 0) {
        global $DB;

        $select = "planid = :planid AND userid = :userid AND deleted = 0 AND id <> :excludeid AND
            (timeend = 0 OR timeend > :now)";
        $params = ['planid' => $planid, 'userid' => $userid, 'excludeid' => $excludeid, 'now' => time()];
        $seats = $DB->get_records_select('app_subscribe_subscription', $select, $params, 'timeend DESC', '*', 0, 1);
        return $seats ? reset($seats) : false;
    }

    /**
     * Finds a seat of the same user and the same offer whose period overlaps the given one.
     * Periods are half-open [start, end[ so that a renewal can start where the previous period ends. An end of 0 is open.
     * @param int $userid
     * @param int $offerid
     * @param int $start
     * @param int $end 0 : no end.
     * @param int $excludeid a seat id to ignore (the seat being edited).
     * @return object|false the first conflicting seat.
     */
    public static function find_overlap(int $userid, int $offerid, int $start, int $end, int $excludeid = 0) {
        global $DB;

        $select = "userid = :userid AND offerid = :offerid AND deleted = 0 AND id <> :excludeid AND
            (:end1 = 0 OR timestart < :end2) AND (timeend = 0 OR timeend > :start)";
        $params = ['userid' => $userid, 'offerid' => $offerid, 'excludeid' => $excludeid,
            'start' => $start, 'end1' => $end, 'end2' => $end];
        $seats = $DB->get_records_select('app_subscribe_subscription', $select, $params, 'timestart', '*', 0, 1);
        return $seats ? reset($seats) : false;
    }

    /**
     * Creates a seat.
     * @param object $offer
     * @param int $months
     * @param int $ownerid
     * @param int $userid 0 for an unassigned seat.
     * @param int $billitemid
     * @param string $transactionid
     * @param int $start
     * @param int|null $end null : computed from the months.
     * @return int seat id.
     */
    protected static function create_seat($offer, int $months, int $ownerid, int $userid, int $billitemid,
                                          string $transactionid, int $start, ?int $end = null): int {
        global $DB;

        $seat = new StdClass();
        $seat->userid = $userid;
        $seat->ownerid = $ownerid ?: $userid;
        $seat->planid = $offer->planid;
        $seat->offerid = $offer->id;
        $seat->durationtime = $months;
        $seat->timecreated = time();
        $seat->timemodified = time();
        $seat->timestart = $start;
        $seat->timeend = $end ?? self::period_end($start, $months);
        $seat->admin_suspended = 0;
        $seat->shopbillitemid = $billitemid;
        $seat->transactionid = $transactionid;
        $seat->deleted = 0;
        $seat->id = $DB->insert_record('app_subscribe_subscription', $seat);

        self::trigger(subscription_created::class, $seat);
        if ($userid) {
            self::sync_seat($seat);
            entitlements::purge_user($userid);
            self::trigger(seat_assigned::class, $seat);
        }
        return $seat->id;
    }

    /**
     * Renews a live seat with a new purchase : same offer extends the period, another offer
     * (upgrade or downgrade) starts a new period now. The role is switched by sync_seat()
     * (new role assigned before the old one is removed).
     * @param object $seat
     * @param object $offer
     * @param int $months
     * @param int $ownerid
     * @param int $billitemid
     * @param string $transactionid
     * @param int|null $start explicit period start (with $end), null : computed.
     * @param int|null $end explicit period end.
     * @return int seat id.
     */
    protected static function renew_seat($seat, $offer, int $months, int $ownerid, int $billitemid, string $transactionid = '',
                                         ?int $start = null, ?int $end = null): int {
        global $DB;

        $now = time();
        $history = new StdClass();
        $history->subscriptionid = $seat->id;
        $history->fromofferid = $seat->offerid;
        $history->fromdurationtime = $seat->durationtime;
        $history->toofferid = $offer->id;
        $history->todurationtime = $months;
        $history->timemodified = $now;
        $DB->insert_record('app_subscribe_history', $history);

        if ($start !== null && $end !== null) {
            // Explicit period given by the caller.
            $seat->timestart = $start;
            $seat->timeend = $end;
        } else if ($seat->offerid == $offer->id && $seat->timeend > $now) {
            // Extension of the running period.
            $seat->timeend = self::period_end((int) $seat->timeend, $months);
        } else {
            $seat->timestart = $now;
            $seat->timeend = self::period_end($now, $months);
        }
        $seat->offerid = $offer->id;
        $seat->durationtime = $months;
        if ($ownerid) {
            $seat->ownerid = $ownerid;
        }
        $seat->shopbillitemid = $billitemid;
        $seat->transactionid = $transactionid;
        $seat->admin_suspended = 0;
        $seat->timemodified = $now;
        $DB->update_record('app_subscribe_subscription', $seat);

        self::sync_seat($seat);
        entitlements::purge_user((int) $seat->userid);
        self::trigger(subscription_updated::class, $seat);
        return $seat->id;
    }

    /**
     * Assigns an unassigned seat to a user.
     * @param int $seatid
     * @param int $userid
     * @throws SubscribeException
     */
    public static function assign_seat(int $seatid, int $userid) {
        global $DB;

        $seat = $DB->get_record('app_subscribe_subscription', ['id' => $seatid, 'deleted' => 0], '*', MUST_EXIST);
        if (!empty($seat->userid)) {
            throw new SubscribeException('errorseatnotfree', 'app_subscribe');
        }
        if (!$DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
            throw new SubscribeException('errorseatuser', 'app_subscribe');
        }
        if (self::get_live_seat($seat->planid, $userid, $seat->id)) {
            // One offer per plan and per user.
            throw new SubscribeException('errorseatalreadyinplan', 'app_subscribe');
        }

        $seat->userid = $userid;
        $seat->timemodified = time();
        $DB->update_record('app_subscribe_subscription', $seat);

        self::sync_seat($seat);
        entitlements::purge_user($userid);
        self::trigger(seat_assigned::class, $seat);
    }

    /**
     * Takes a seat back to the pool (the owner can give it to someone else).
     * @param int $seatid
     */
    public static function release_seat(int $seatid) {
        global $DB;

        $seat = $DB->get_record('app_subscribe_subscription', ['id' => $seatid, 'deleted' => 0], '*', MUST_EXIST);
        if (empty($seat->userid)) {
            return;
        }
        $formeruser = clone($seat);

        $seat->userid = 0;
        $seat->timemodified = time();
        $DB->update_record('app_subscribe_subscription', $seat);

        self::sync_seat($seat);
        entitlements::purge_user((int) $formeruser->userid);
        self::trigger(seat_revoked::class, $formeruser, ['reason' => 'released']);
    }

    /**
     * Revokes (soft deletes) all seats produced by a bill item (product cancelled in the shop).
     * @param int $billitemid
     * @return int number of seats revoked.
     */
    public static function revoke_billitem(int $billitemid): int {
        if (empty($billitemid)) {
            return 0;
        }
        $seats = Subscription::get_instances(['shopbillitemid' => $billitemid], true);
        foreach ($seats as $seat) {
            $seat->delete();
        }
        return count($seats);
    }

    /**
     * Cleans what a seat produced, before it is deleted. Called by Subscription::delete().
     * @param object $seat the seat record, before deletion.
     */
    public static function on_seat_deleted($seat) {
        role_unassign_all(['component' => self::COMPONENT, 'itemid' => $seat->id]);
        if (!empty($seat->userid)) {
            entitlements::purge_user((int) $seat->userid);
            self::trigger(seat_revoked::class, $seat, ['reason' => 'deleted']);
        }
    }

    /**
     * Suspends or restores a seat (backoffice switch). The role and the caches follow the new state.
     * @param int $seatid
     * @param bool $suspended true suspends the seat, false restores it.
     * @return bool the state of the seat once done.
     */
    public static function set_suspended(int $seatid, bool $suspended): bool {
        global $DB;

        $before = $DB->get_record('app_subscribe_subscription', ['id' => $seatid, 'deleted' => 0], '*', MUST_EXIST);
        $flag = $suspended ? 1 : 0;
        if ((int) $before->admin_suspended === $flag) {
            return $suspended;
        }

        $rec = new \stdClass();
        $rec->id = $seatid;
        $rec->admin_suspended = $flag;
        $rec->timemodified = time();
        $DB->update_record('app_subscribe_subscription', $rec);

        // Reconcile the role and the caches, then signal the change as a backoffice edition does.
        self::on_seat_edited($before, $seatid);
        $event = \app_subscribe\event\subscription_updated::create([
            'objectid' => $seatid,
            'context' => \app_subscribe\context\context_offer::instance($before->offerid),
            'relateduserid' => $before->userid,
            'other' => ['offerid' => $before->offerid, 'planid' => $before->planid, 'duration' => $before->durationtime],
        ]);
        $event->trigger();

        return $suspended;
    }

    /**
     * After a backoffice edition of a seat : reconcile, purge caches, signal beneficiary changes.
     * @param object $before the seat record before edition (null if created).
     * @param int $seatid
     */
    public static function on_seat_edited($before, int $seatid) {
        global $DB;

        $seat = $DB->get_record('app_subscribe_subscription', ['id' => $seatid], '*', MUST_EXIST);
        self::sync_seat($seat);

        $formeruserid = $before ? (int) $before->userid : 0;
        if ($formeruserid && $formeruserid != $seat->userid) {
            entitlements::purge_user($formeruserid);
            self::trigger(seat_revoked::class, $before, ['reason' => 'released']);
        }
        if (!empty($seat->userid)) {
            entitlements::purge_user((int) $seat->userid);
            if ($formeruserid != $seat->userid) {
                self::trigger(seat_assigned::class, $seat);
            }
        }
    }

    /**
     * Reconciles the role assignment of a seat with its expected state.
     * @param int|object $seatorid
     * @return bool true if something changed.
     */
    public static function sync_seat($seatorid): bool {
        global $DB;

        $seat = is_object($seatorid) ? $seatorid :
            $DB->get_record('app_subscribe_subscription', ['id' => $seatorid]);
        if (!$seat) {
            return false;
        }

        $params = ['component' => self::COMPONENT, 'itemid' => $seat->id];
        $current = $DB->get_records('role_assignments', $params);

        $expected = self::expected_assignment($seat);
        $changed = false;
        $keepid = 0;

        if ($expected) {
            foreach ($current as $ra) {
                if ($ra->roleid == $expected->roleid && $ra->userid == $expected->userid &&
                        $ra->contextid == $expected->contextid) {
                    $keepid = $ra->id;
                    $currentend = ($ra->timeend === null) ? null : (int) $ra->timeend;
                    if ($ra->timestart != $expected->timestart || $currentend !== $expected->timeend) {
                        $DB->update_record('role_assignments', (object) ['id' => $ra->id,
                            'timestart' => $expected->timestart, 'timeend' => $expected->timeend]);
                    }
                    break;
                }
            }
            if (!$keepid) {
                // The new role is given before the old one is removed : no gap in capabilities.
                try {
                    $keepid = role_assign($expected->roleid, $expected->userid, $expected->contextid, self::COMPONENT,
                        $seat->id, time(), $expected->timestart, $expected->timeend);
                    $changed = true;
                } catch (Exception $e) {
                    debugging("app_subscribe : could not assign role {$expected->roleid} for seat {$seat->id} : ".
                        $e->getMessage());
                }
            }
        }

        foreach ($current as $ra) {
            if ($ra->id != $keepid) {
                role_unassign($ra->roleid, $ra->userid, $ra->contextid, self::COMPONENT, $seat->id);
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * The role assignment a seat should hold, if any.
     * @param object $seat
     * @return object|null (roleid, userid, contextid, timestart, timeend)
     */
    protected static function expected_assignment($seat) {
        global $DB;
        static $roleids = [];

        if (!self::is_active($seat)) {
            return null;
        }

        $offer = $DB->get_record('app_subscribe_offer', ['id' => $seat->offerid], 'id, rolename, deleted');
        if (!$offer || $offer->deleted || $offer->rolename === '') {
            return null;
        }

        $binding = app_binding::for_plan((int) $seat->planid);
        if (!$binding) {
            return null;
        }

        if (!array_key_exists($offer->rolename, $roleids)) {
            $roleids[$offer->rolename] = (int) $DB->get_field('role', 'id', ['shortname' => $offer->rolename]);
        }
        if (!$roleids[$offer->rolename]) {
            debugging("app_subscribe : role {$offer->rolename} of offer {$offer->id} does not exist.");
            return null;
        }

        $context = $binding->resolve_context($seat);
        if (!$context) {
            return null;
        }

        $expected = new StdClass();
        $expected->roleid = $roleids[$offer->rolename];
        $expected->userid = (int) $seat->userid;
        $expected->contextid = $context->id;
        $expected->timestart = (int) $seat->timestart;
        $expected->timeend = empty($seat->timeend) ? null : (int) $seat->timeend;
        return $expected;
    }

    /**
     * Counts the live seats (not deleted, not ended) of a subscribe instance.
     * The app binding of an instance is frozen as soon as it has live seats.
     * @param int $subscribeid
     * @return int
     */
    public static function count_live_seats(int $subscribeid): int {
        global $DB;

        if (empty($subscribeid)) {
            return 0;
        }
        $sql = "
            SELECT
                COUNT(s.id)
            FROM
                {app_subscribe_subscription} s,
                {app_subscribe_plan} p
            WHERE
                s.planid = p.id AND
                p.subscribeid = :subscribeid AND
                s.deleted = 0 AND
                (s.timeend = 0 OR s.timeend > :now)
        ";
        return (int) $DB->count_records_sql($sql, ['subscribeid' => $subscribeid, 'now' => time()]);
    }

    /**
     * Reconciles all the seats of an offer (after its role changed).
     * @param int $offerid
     */
    public static function sync_offer(int $offerid) {
        global $DB;

        $seats = $DB->get_records('app_subscribe_subscription', ['offerid' => $offerid, 'deleted' => 0]);
        foreach ($seats as $seat) {
            if (self::sync_seat($seat)) {
                entitlements::purge_user((int) $seat->userid);
            }
        }
    }

    /**
     * Full reconciliation, run by the scheduled task.
     * - every live seat gets its expected role state ;
     * - seats ended since the last run lose their role and signal it (seat_revoked, reason 'expired').
     *   The very first run only takes its mark ;
     * - role assignments owned by subscribe whose seat is gone are removed.
     * @return array counters.
     */
    public static function sync_all(): array {
        global $DB;

        $now = time();
        $lastrun = (int) get_config('app_subscribe', 'lastseatsync');
        $stats = ['checked' => 0, 'changed' => 0, 'expired' => 0, 'orphans' => 0];

        $rs = $DB->get_recordset('app_subscribe_subscription', ['deleted' => 0], 'id');
        foreach ($rs as $seat) {
            $stats['checked']++;
            if (self::sync_seat($seat)) {
                $stats['changed']++;
                entitlements::purge_user((int) $seat->userid);
            }
            if ($lastrun && !empty($seat->userid) && $seat->timeend && $seat->timeend > $lastrun && $seat->timeend <= $now) {
                $stats['expired']++;
                entitlements::purge_user((int) $seat->userid);
                self::trigger(seat_revoked::class, $seat, ['reason' => 'expired']);
            }
        }
        $rs->close();

        $stats['reminded'] = self::send_expiry_reminders($lastrun, $now);

        $sql = "
            SELECT DISTINCT
                ra.itemid
            FROM
                {role_assignments} ra
            LEFT JOIN
                {app_subscribe_subscription} s ON s.id = ra.itemid AND s.deleted = 0
            WHERE
                ra.component = :component AND
                s.id IS NULL
        ";
        $orphans = $DB->get_fieldset_sql($sql, ['component' => self::COMPONENT]);
        foreach ($orphans as $itemid) {
            role_unassign_all(['component' => self::COMPONENT, 'itemid' => $itemid]);
            $stats['orphans']++;
        }

        set_config('lastseatsync', $now, 'app_subscribe');
        return $stats;
    }

    /**
     * Warns the holders and the owners of the seats whose end comes within the reminder delay.
     * Each seat is warned once : only the seats that crossed the threshold since the last run are concerned.
     * The very first run only takes its mark.
     * @param int $lastrun time of the previous run (0 : first).
     * @param int $now
     * @return int number of seats signaled.
     */
    protected static function send_expiry_reminders(int $lastrun, int $now): int {
        global $DB;

        $raw = get_config('app_subscribe', 'expiryreminderdays');
        $days = ($raw === false || $raw === '') ? 7 : (int) $raw;
        if ($days <= 0 || !$lastrun) {
            return 0;
        }
        $lead = $days * DAYSECS;

        $select = "deleted = 0 AND timeend > :from AND timeend <= :to AND timeend > :now AND admin_suspended = 0";
        $params = ['from' => $lastrun + $lead, 'to' => $now + $lead, 'now' => $now];
        $count = 0;
        foreach ($DB->get_recordset_select('app_subscribe_subscription', $select, $params, 'id') as $seat) {
            notifier::seat_expiring($seat);
            $count++;
        }
        return $count;
    }

    /**
     * Fires a seat event.
     * @param string $eventclass
     * @param object $seat
     * @param array $extra additional 'other' data.
     */
    protected static function trigger(string $eventclass, $seat, array $extra = []) {
        global $DB;

        $subscribeid = (int) $DB->get_field('app_subscribe_plan', 'subscribeid', ['id' => $seat->planid]);
        $binding = app_binding::for_subscribe($subscribeid);

        try {
            $context = context_offer::instance($seat->offerid);
        } catch (Exception $e) {
            $context = context_app::instance('subscribe');
        }

        $params = [
            'objectid' => $seat->id,
            'context' => $context,
            'other' => array_merge([
                'offerid' => (int) $seat->offerid,
                'planid' => (int) $seat->planid,
                'subscribeid' => $subscribeid,
                'appcomponent' => $binding ? $binding->get_component() : '',
                'duration' => (int) $seat->durationtime,
            ], $extra),
        ];
        if (!empty($seat->userid)) {
            $params['relateduserid'] = (int) $seat->userid;
        }
        $event = $eventclass::create($params);
        $event->trigger();
    }
}
