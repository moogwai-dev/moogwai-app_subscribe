<?php
// This file is part of Moogwai - private project

/**
 * Cross-plugin API
 *
 * @package   app_mintl
 */

/**
 * Gets the subscribed value for a subscription item for a user.
 */
function user_subscription_value_for_item($userid, $itemname) {
    global $DB;

    $sql = "
        SELECT
            oi.*
        FROM
            {app_subscribe_offer_item} oi,
            {app_subscribe_plan_item} pi,
            {app_subscribe_subscription} s
        WHERE
            oi.planitemid = pi.id AND
            oi.offerid = s.offerid AND
            oi.deleted = 0 AND
            s.userid = ? AND
            s.admin_suspended = 0 AND
            s.deleted = 0 AND
            s.timemodified + s.durationtime > ? AND
            pi.deleted = 0 AND
            pi.shortname = ?
    ";

    $params = [$userid, time(), $itemname];

    $offeritems = $DB->get_records_sql($sql, $params);

    if (empty($offeritems)) {
        return null;
    }

    // Should be one.
    $offeritemrec = array_shift($offeritems);

    $offeritem = OfferItem::instance($offeritemrec);

    return $offeritem->get_value();
}
