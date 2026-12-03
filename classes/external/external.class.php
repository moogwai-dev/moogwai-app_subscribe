<?php
// This file is part of Moogwai - private project

/**
 * External functions of app_subscribe : registration of subscriptions by external services
 * (marketing front ends, other billing solutions). The shop purchases go through the same
 * core, seat_manager::register_seat().
 *
 * @package     app_subscribe
 */
namespace app_subscribe\external;

defined('MOOGWAI_INTERNAL') || die;

use moogwai_backoffice\core\external\api;
use moogwai_backoffice\exceptions\InvalidParameterException;
use moogwai_backoffice\utilities\text;
use moogwai_backoffice\core\external\function_parameters;
use moogwai_backoffice\core\external\single_structure;
use moogwai_backoffice\core\external\value;
use app_subscribe\seat_manager;
use app_subscribe\context\context_plan;

class external extends api {

    /**
     * Parameters of subscribe().
     * @return function_parameters
     */
    public static function subscribe_parameters(): function_parameters {
        return new function_parameters([
            'userid' => new value(PARAM_INT, 'The subscriber (holder of the seat). 0 creates an unassigned seat.'),
            'ownerid' => new value(PARAM_INT, 'The payer, who can reassign the seat. 0 : the subscriber.', VALUE_DEFAULT, 0),
            'offerid' => new value(PARAM_INT, 'The subscribed offer. The plan is deduced from it.'),
            'timestart' => new value(PARAM_INT, 'Start of the period (timestamp). 0 : now.', VALUE_DEFAULT, 0),
            'timeend' => new value(PARAM_INT, 'End of the period (timestamp). 0 : computed from the duration.', VALUE_DEFAULT, 0),
            'duration' => new value(PARAM_INT, 'Duration in months, used when no end is given. 0 : no end.', VALUE_DEFAULT, 0),
            'transactionid' => new value(PARAM_RAW_TRIMMED, 'Id of the transaction the subscription comes from, in the calling system (48 chars max). Empty : none.', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Registers a subscription (a seat) on an offer.
     *
     * A user holding a live seat in the plan has it renewed (same offer) or switched (other offer). Replaying a call
     * with the same bill item for the same subscriber returns the existing seat.
     *
     * @param int $userid
     * @param int $ownerid
     * @param int $offerid
     * @param int $timestart
     * @param int $timeend
     * @param int $duration
     * @param string $transactionid
     * @return array
     */
    public static function subscribe($userid, $ownerid, $offerid, $timestart = 0, $timeend = 0, $duration = 0,
                                     $transactionid = '') {
        global $DB;

        $params = self::validate_parameters(self::subscribe_parameters(), [
            'userid' => $userid,
            'ownerid' => $ownerid,
            'offerid' => $offerid,
            'timestart' => $timestart,
            'timeend' => $timeend,
            'duration' => $duration,
            'transactionid' => $transactionid,
        ]);

        // The plan is deduced from the offer.
        $offer = $DB->get_record('app_subscribe_offer', ['id' => $params['offerid'], 'deleted' => 0], 'id, planid');
        if (!$offer) {
            throw new \app_subscribe\exceptions\SubscribeException('errorseatoffer', 'app_subscribe');
        }
        $context = context_plan::instance($offer->planid);
        self::validate_context($context);
        require_capability('app/subscribe:managesubscriptions', $context);

        if (text::strlen($params['transactionid']) > 48) {
            throw new InvalidParameterException('transactionid : 48 characters max');
        }

        return seat_manager::register_seat($params['offerid'], $params['userid'], $params['ownerid'], $params['timestart'],
            $params['timeend'], $params['duration'], 0, $params['transactionid']);
    }

    /**
     * Return structure of subscribe().
     * @return single_structure
     */
    public static function subscribe_returns() {
        return new single_structure([
            'seatid' => new value(PARAM_INT, 'The subscription (seat) id'),
            'status' => new value(PARAM_ALPHA, 'created, renewed, switched (another offer of the plan) or existing (replay)'),
            'planid' => new value(PARAM_INT, 'The plan of the offer'),
            'offerid' => new value(PARAM_INT, 'The offer'),
            'userid' => new value(PARAM_INT, 'The subscriber, 0 if the seat is unassigned'),
            'timestart' => new value(PARAM_INT, 'Start of the period'),
            'timeend' => new value(PARAM_INT, 'End of the period, 0 for no end'),
            'transactionid' => new value(PARAM_RAW, 'The transaction id stored on the seat'),
        ]);
    }
    /**
     * Parameters of set_suspended().
     * @return function_parameters
     */
    public static function set_suspended_parameters(): function_parameters {
        return new function_parameters([
            'subscriptionid' => new value(PARAM_INT, 'The subscription (seat) to suspend or restore.'),
            'suspended' => new value(PARAM_BOOL, 'true suspends the seat, false restores it.'),
        ]);
    }

    /**
     * Suspends or restores a subscription (seat) from the backoffice subscriptions list.
     * @param int $subscriptionid
     * @param bool $suspended
     * @return array
     */
    public static function set_suspended($subscriptionid, $suspended) {
        global $DB;

        $params = self::validate_parameters(self::set_suspended_parameters(), [
            'subscriptionid' => $subscriptionid,
            'suspended' => $suspended,
        ]);

        $seat = $DB->get_record('app_subscribe_subscription', ['id' => $params['subscriptionid'], 'deleted' => 0],
            'id, planid', MUST_EXIST);
        $context = context_plan::instance($seat->planid);
        self::validate_context($context);
        require_capability('app/subscribe:managesubscriptions', $context);

        $state = seat_manager::set_suspended((int) $seat->id, (bool) $params['suspended']);
        return ['subscriptionid' => (int) $seat->id, 'suspended' => $state];
    }

    /**
     * Return structure of set_suspended().
     * @return single_structure
     */
    public static function set_suspended_returns() {
        return new single_structure([
            'subscriptionid' => new value(PARAM_INT, 'The subscription (seat) id'),
            'suspended' => new value(PARAM_BOOL, 'The state of the seat once done'),
        ]);
    }
}
