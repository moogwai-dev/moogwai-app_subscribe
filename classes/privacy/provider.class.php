<?php
// This file is part of Moogwai - private project

/**
 * Privacy Subsystem implementation for app_subscribe.
 *
 * Personal data held by the plugin :
 * - app_subscribe_subscription : the subscriptions of a user (stored in the context of the subscribed offer),
 * - app_subscribe_history : the offer/duration changes of those subscriptions,
 * - app_subscribe.ownerid : the user who created a subscribe service instance (subscribe instance context).
 *
 * Payment and billing data are held by app_shop (linked through shopbillitemid) and handled by its own provider.
 *
 * @package    app_subscribe
 */

namespace app_subscribe\privacy;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use moogwai_privacy\local\metadata\collection;
use moogwai_privacy\local\metadata\provider as metadata_provider;
use moogwai_privacy\local\request\plugin\provider as plugin_provider;
use moogwai_privacy\local\request\core_userlist_provider;
use moogwai_privacy\local\request\contextlist;
use moogwai_privacy\local\request\approved_contextlist;
use moogwai_privacy\local\request\userlist;
use moogwai_privacy\local\request\approved_userlist;
use moogwai_privacy\local\request\writer;
use moogwai_privacy\local\request\transform;
use moogwai_backoffice\core\context\context;

/**
 * Privacy provider for app_subscribe.
 */
class provider implements
        metadata_provider,
        plugin_provider,
        core_userlist_provider {

    /**
     * Loads the plugin context level constants.
     */
    protected static function load_levels() {
        global $CFG;
        require_once($CFG->dirroot.'/app/subscribe/db/context.php');
    }

    /**
     * Returns meta data about this system.
     *
     * @param collection $items The initialised collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $items) : collection {

        $items->add_database_table('app_subscribe_subscription', [
            'userid' => 'privacy:metadata:subscription:userid',
            'ownerid' => 'privacy:metadata:subscription:ownerid',
            'planid' => 'privacy:metadata:subscription:planid',
            'offerid' => 'privacy:metadata:subscription:offerid',
            'durationtime' => 'privacy:metadata:subscription:durationtime',
            'timecreated' => 'privacy:metadata:subscription:timecreated',
            'timemodified' => 'privacy:metadata:subscription:timemodified',
            'timestart' => 'privacy:metadata:subscription:timestart',
            'timeend' => 'privacy:metadata:subscription:timeend',
            'admin_suspended' => 'privacy:metadata:subscription:admin_suspended',
            'shopbillitemid' => 'privacy:metadata:subscription:shopbillitemid',
            'deleted' => 'privacy:metadata:subscription:deleted',
        ], 'privacy:metadata:subscription');

        $items->add_database_table('app_subscribe_history', [
            'subscriptionid' => 'privacy:metadata:history:subscriptionid',
            'fromofferid' => 'privacy:metadata:history:fromofferid',
            'fromdurationtime' => 'privacy:metadata:history:fromdurationtime',
            'toofferid' => 'privacy:metadata:history:toofferid',
            'todurationtime' => 'privacy:metadata:history:todurationtime',
            'timemodified' => 'privacy:metadata:history:timemodified',
        ], 'privacy:metadata:history');

        $items->add_database_table('app_subscribe', [
            'ownerid' => 'privacy:metadata:subscribe:ownerid',
            'name' => 'privacy:metadata:subscribe:name',
            'timecreated' => 'privacy:metadata:subscribe:timecreated',
        ], 'privacy:metadata:subscribe');

        return $items;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     * Soft deleted subscriptions are still stored data, so they are reported too.
     *
     * @param int $userid The user to search.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid) : contextlist {
        self::load_levels();

        $contextlist = new contextlist();

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {app_subscribe_subscription} s ON s.offerid = ctx.instanceid AND ctx.contextlevel = :offerlevel
                 WHERE s.userid = :userid OR s.ownerid = :ownerid";
        $contextlist->add_from_sql($sql, ['offerlevel' => CONTEXT_APP_SUBSCRIBE_OFFER, 'userid' => $userid,
            'ownerid' => $userid]);

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {app_subscribe} a ON a.id = ctx.instanceid AND ctx.contextlevel = :subscribelevel
                 WHERE a.ownerid = :userid";
        $contextlist->add_from_sql($sql, ['subscribelevel' => CONTEXT_APP_SUBSCRIBE_INSTANCE, 'userid' => $userid]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist) {
        self::load_levels();

        $context = $userlist->get_context();

        if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_OFFER) {
            $sql = "SELECT userid FROM {app_subscribe_subscription} WHERE offerid = :offerid";
            $userlist->add_from_sql('userid', $sql, ['offerid' => $context->instanceid]);
            $sql = "SELECT ownerid FROM {app_subscribe_subscription} WHERE offerid = :offerid";
            $userlist->add_from_sql('ownerid', $sql, ['offerid' => $context->instanceid]);
        } else if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_INSTANCE) {
            $sql = "SELECT ownerid FROM {app_subscribe} WHERE id = :id";
            $userlist->add_from_sql('ownerid', $sql, ['id' => $context->instanceid]);
        }
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        self::load_levels();

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();
        $strsubscriptions = get_string('subscriptions', 'app_subscribe');

        foreach ($contextlist->get_contexts() as $context) {

            if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_OFFER) {
                $offer = $DB->get_record('app_subscribe_offer', ['id' => $context->instanceid]);
                $params = ['offerid' => $context->instanceid, 'userid' => $user->id];
                $subscriptions = $DB->get_records('app_subscribe_subscription', $params, 'timecreated');

                foreach ($subscriptions as $sub) {
                    $data = new StdClass();
                    $data->offer = ($offer) ? format_string($offer->name, true, ['context' => $context]) : $sub->offerid;
                    $data->userid = transform::user($sub->userid);
                    $data->durationtime = $sub->durationtime;
                    $data->timecreated = transform::datetime($sub->timecreated);
                    $data->ownerid = transform::user($sub->ownerid);
                    $data->timestart = transform::datetime($sub->timestart);
                    $data->timeend = ($sub->timeend) ? transform::datetime($sub->timeend) : '-';
                    $data->admin_suspended = transform::yesno($sub->admin_suspended);
                    $data->shopbillitemid = $sub->shopbillitemid;
                    $data->deleted = transform::yesno($sub->deleted);

                    $data->history = [];
                    $history = $DB->get_records('app_subscribe_history', ['subscriptionid' => $sub->id], 'timemodified');
                    foreach ($history as $h) {
                        $data->history[] = (object) [
                            'fromofferid' => $h->fromofferid,
                            'fromdurationtime' => $h->fromdurationtime,
                            'toofferid' => $h->toofferid,
                            'todurationtime' => $h->todurationtime,
                            'timemodified' => transform::datetime($h->timemodified),
                        ];
                    }

                    writer::with_context($context)->export_data([$strsubscriptions, $sub->id], $data);
                }

            } else if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_INSTANCE) {
                $instance = $DB->get_record('app_subscribe', ['id' => $context->instanceid, 'ownerid' => $user->id]);
                if ($instance) {
                    $data = (object) [
                        'name' => format_string($instance->name, true, ['context' => $context]),
                        'ownerid' => transform::user($instance->ownerid),
                        'timecreated' => transform::datetime($instance->timecreated ?? 0),
                    ];
                    writer::with_context($context)->export_data([], $data);
                }
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * Subscriptions and their history are physically deleted. Billing records are kept by
     * app_shop under its own legal retention policy. Subscribe instances are not deleted :
     * their ownership is anonymised.
     *
     * @param context $context The specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        global $DB;

        self::load_levels();

        if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_OFFER) {
            self::delete_subscriptions($context->instanceid);
        } else if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_INSTANCE) {
            $DB->set_field('app_subscribe', 'ownerid', 0, ['id' => $context->instanceid]);
        }
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user information to delete information for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        self::load_levels();

        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_OFFER) {
                self::delete_subscriptions($context->instanceid, [$userid]);
            } else if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_INSTANCE) {
                $DB->set_field('app_subscribe', 'ownerid', 0, ['id' => $context->instanceid, 'ownerid' => $userid]);
            }
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        self::load_levels();

        $context = $userlist->get_context();
        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_OFFER) {
            self::delete_subscriptions($context->instanceid, $userids);
        } else if ($context->contextlevel == CONTEXT_APP_SUBSCRIBE_INSTANCE) {
            list($insql, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $params['id'] = $context->instanceid;
            $DB->set_field_select('app_subscribe', 'ownerid', 0, "id = :id AND ownerid {$insql}", $params);
        }
    }

    /**
     * Physically deletes subscriptions (and their history) of an offer, optionally restricted to some users.
     *
     * @param int $offerid
     * @param array|null $userids
     */
    protected static function delete_subscriptions($offerid, $userids = null) {
        global $DB;

        $select = 'offerid = :offerid';
        $params = ['offerid' => $offerid];
        if (!is_null($userids)) {
            list($insql, $inparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            // Seats these users paid for others stay, anonymised on the owner side.
            $ownerparams = $params + $inparams;
            $DB->set_field_select('app_subscribe_subscription', 'ownerid', 0, "offerid = :offerid AND ownerid {$insql}",
                $ownerparams);
            $select .= " AND userid {$insql}";
            $params += $inparams;
        }

        $subscriptionids = $DB->get_fieldset_select('app_subscribe_subscription', 'id', $select, $params);
        if (empty($subscriptionids)) {
            return;
        }

        foreach ($subscriptionids as $subscriptionid) {
            // Offer roles held by the seats.
            role_unassign_all(['component' => 'app_subscribe', 'itemid' => $subscriptionid]);
        }
        \app_subscribe\entitlements::purge_all();

        $DB->delete_records_list('app_subscribe_history', 'subscriptionid', $subscriptionids);
        $DB->delete_records_list('app_subscribe_subscription', 'id', $subscriptionids);
    }
}
