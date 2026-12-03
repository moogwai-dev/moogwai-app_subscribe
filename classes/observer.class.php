<?php
// This file is part of Moogwai - private project

/**
 * Events.
 *
 * @package    app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die();

use Exception;
use shophandler_eventbased\event\item_purchased;
use shophandler_eventbased\event\product_deleted;

/**
 * Shop events observer.
 *
 * Subscribe does not know the shop internals : it reads the scalar data of the shop events
 * (bill item id, product code, quantity, buyer, beneficiaries already resolved to user ids).
 */
class observer {

    /** @var string product code scheme of subscription offers : APPSUBSCRIBE_OFFER<offerid>_M<months> */
    const PRODUCT_CODE_PATTERN = '/APPSUBSCRIBE_OFFER(\d+)_M(\d+)/';

    /**
     * Some item has been purchased in a shop. If it is a subscription offer, provision the seats.
     * @param item_purchased $event
     */
    public static function on_item_purchased(item_purchased $event) {
        global $DB;

        $code = $event->other['code'] ?? '';
        if (!preg_match(self::PRODUCT_CODE_PATTERN, $code, $matches)) {
            return;
        }
        $offerid = (int) $matches[1];
        $months = (int) $matches[2];

        if (!$DB->record_exists('app_subscribe_offer', ['id' => $offerid, 'deleted' => 0])) {
            debugging("app_subscribe : product $code points to an unknown offer.");
            return;
        }

        $billitemid = (int) $event->objectid;
        $quantity = max(1, (int) ($event->other['quantity'] ?? 1));
        $ownerid = (int) ($event->relateduserid ?? 0);
        $userids = (array) ($event->other['userids'] ?? []);
        $transactionid = substr((string) ($event->other['transactionid'] ?? ''), 0, 48);

        try {
            seat_manager::provision_purchase($offerid, $months, $quantity, $ownerid, $userids, $billitemid, $transactionid);
        } catch (Exception $e) {
            // Observers must not break the shop production. The seats can be fixed from the backoffice.
            debugging("app_subscribe : seats provisioning failed for bill item $billitemid : ".$e->getMessage());
        }
    }

    /**
     * A seat has been given to a user : tell him.
     * @param \app_subscribe\event\seat_assigned $event
     */
    public static function on_seat_assigned(\app_subscribe\event\seat_assigned $event) {
        global $DB;

        if ($seat = $DB->get_record('app_subscribe_subscription', ['id' => $event->objectid])) {
            notifier::seat_assigned($seat);
        }
    }

    /**
     * A user lost a seat (released, deleted or expired) : tell him, and the owner when it expired.
     * @param \app_subscribe\event\seat_revoked $event
     */
    public static function on_seat_revoked(\app_subscribe\event\seat_revoked $event) {
        global $DB;

        // The seat may now be held by nobody (released) : the former beneficiary is the related user of the event.
        $seat = $DB->get_record('app_subscribe_subscription', ['id' => $event->objectid]);
        if (!$seat || empty($event->relateduserid)) {
            return;
        }
        $seat->userid = (int) $event->relateduserid;
        notifier::seat_revoked($seat, (string) ($event->other['reason'] ?? ''));
    }

    /**
     * A product has been deleted in the shop : revoke the seats it produced.
     * @param product_deleted $event
     */
    public static function on_product_deleted(product_deleted $event) {
        $billitemids = array_unique(array_filter([
            (int) ($event->other['initialbillitemid'] ?? 0),
            (int) ($event->other['currentbillitemid'] ?? 0),
        ]));
        foreach ($billitemids as $billitemid) {
            seat_manager::revoke_billitem($billitemid);
        }
    }
}
