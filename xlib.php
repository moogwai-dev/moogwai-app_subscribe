<?php
// This file is part of Moogwai - private project

/**
 * Cross-plugin API
 *
 * Apps should prefer the \app_subscribe\entitlements class (typed values, lists, quotas, cache).
 *
 * @package   app_subscribe
 */

use app_subscribe\entitlements;

/**
 * Gets the subscribed value for a subscription item for a user.
 * @param int $userid
 * @param string $itemname the plan item shortname (key shared with the app manifest).
 * @return mixed the typed value, or null if no active seat of the user gives the item.
 */
function user_subscription_value_for_item($userid, $itemname) {
    return entitlements::get_value((int) $userid, (string) $itemname, null);
}
