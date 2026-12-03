<?php
// This file is part of Moogwai - private project

/**
 * Notifications of the subscription seats.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use Exception;
use core_user;
use moogwai_url;

/**
 * Builds and sends the messages about seats. A notification failure never breaks the seat operation.
 *
 * Messages :
 * - seatassigned : to the beneficiary, when a seat is given to him (not when he did it himself, nor when he bought it) ;
 * - seatrevoked : to the former beneficiary, when the seat is released or deleted (not by himself) ;
 * - seatexpired : to the beneficiary, and to the owner when he is someone else, when the period is over ;
 * - seatexpiring : same recipients, a few days before the end of the period.
 */
class notifier {

    /**
     * Notifies the beneficiary a seat has been given to him.
     * @param object $seat
     */
    public static function seat_assigned($seat) {
        $userid = (int) $seat->userid;
        if (!$userid || $userid == (int) $seat->ownerid || self::is_actor($userid)) {
            return;
        }
        self::send_seat('seatassigned', $userid, $seat);
    }

    /**
     * Notifies the former beneficiary a seat has been taken back, or ended.
     * @param object $seat the seat as it was held.
     * @param string $reason released|deleted|expired
     */
    public static function seat_revoked($seat, string $reason) {
        $userid = (int) $seat->userid;
        if (!$userid) {
            return;
        }
        if ($reason == 'expired') {
            self::send_seat('seatexpired', $userid, $seat);
            $ownerid = (int) $seat->ownerid;
            if ($ownerid && $ownerid != $userid) {
                self::send_seat('seatexpired', $ownerid, $seat, true);
            }
            return;
        }
        if (!self::is_actor($userid)) {
            self::send_seat('seatrevoked', $userid, $seat);
        }
    }

    /**
     * Warns the beneficiary and the owner a seat ends soon.
     * @param object $seat
     */
    public static function seat_expiring($seat) {
        $userid = (int) $seat->userid;
        $ownerid = (int) $seat->ownerid;
        if ($userid) {
            self::send_seat('seatexpiring', $userid, $seat);
        }
        if ($ownerid && $ownerid != $userid) {
            self::send_seat('seatexpiring', $ownerid, $seat, true);
        }
    }

    /**
     * Is the user the one currently acting ? (no point in notifying him of his own action).
     * @param int $userid
     * @return bool
     */
    protected static function is_actor(int $userid): bool {
        global $USER;

        return !CLI_SCRIPT && !empty($USER->id) && (int) $USER->id == $userid;
    }

    /**
     * Sends one message about a seat.
     * @param string $name message provider.
     * @param int $userid the recipient.
     * @param object $seat
     * @param bool $asowner the recipient is the owner of the seat : the beneficiary is named in the message.
     * @return bool success.
     */
    protected static function send_seat(string $name, int $userid, $seat, bool $asowner = false): bool {
        global $DB;

        try {
            $userto = core_user::get_user($userid);
            if (!$userto || !empty($userto->deleted)) {
                return false;
            }

            $a = new StdClass();
            $a->offer = format_string($DB->get_field('app_subscribe_offer', 'name', ['id' => $seat->offerid]) ?: '');
            $a->date = $seat->timeend ? userdate($seat->timeend, '', $userto->timezone) : '';
            $a->user = get_string('seatunassigned', 'app_subscribe');
            if ($asowner && !empty($seat->userid) && ($u = core_user::get_user((int) $seat->userid))) {
                $a->user = fullname($u);
            }
            $key = $asowner ? $name.'_owner' : $name;
            $url = (new moogwai_url('/app/subscribe/'.($asowner ? 'myseats.php' : 'mysubscriptions.php')))->out(false);

            $message = new \core\message\message();
            $message->courseid = SITEID;
            $message->component = 'app_subscribe';
            $message->name = $name;
            $message->userfrom = core_user::get_noreply_user();
            $message->userto = $userto;
            $message->subject = get_string($key.'_subject', 'app_subscribe', $a);
            $message->fullmessage = get_string($key.'_body', 'app_subscribe', $a)."\n\n".$url;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '<p>'.get_string($key.'_body', 'app_subscribe', $a).'</p><p><a href="'.$url.'">'.$url.'</a></p>';
            $message->smallmessage = get_string($key.'_subject', 'app_subscribe', $a);
            $message->notification = 1;
            $message->contexturl = $url;
            $message->contexturlname = get_string('mysubscriptions', 'app_subscribe');

            return (bool) message_send($message);
        } catch (Exception $e) {
            debugging("app_subscribe : notification $name failed for user $userid : ".$e->getMessage());
            return false;
        }
    }
}
