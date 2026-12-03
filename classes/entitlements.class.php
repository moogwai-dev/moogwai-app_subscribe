<?php
// This file is part of Moogwai - private project

/**
 * Read API of the feature values a user is entitled to.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_cache\cache;

/**
 * Apps read the values of the plan items through this API, by the key they share with
 * subscribe (the plan item shortname, declared in the app manifest db/subscribe.php).
 *
 * The value of a key for a user comes from the offers of the active seats the user occupies.
 * A user occupies at most one seat per plan. Plans add-on to an app carry distinct keys, so
 * a key is normally given by a single seat. Should two seats give the same key, the first one
 * (lowest plan ordering) wins and a debugging message is emitted.
 *
 * Values are cached per user (application cache), and the cache is purged by the seat manager
 * on any seat change. Cached entries also carry their own expiry : the next seat start or end.
 *
 * The app keeps counting its own consumption : subscribe only gives limits.
 */
class entitlements {

    /** @var int conventional value of an unlimited quota */
    const UNLIMITED = -1;

    /**
     * All the values a user is entitled to now.
     * @param int $userid
     * @return array key => typed value.
     */
    public static function get_user_values(int $userid): array {
        if (empty($userid)) {
            return [];
        }

        $now = time();
        $cache = cache::make('app_subscribe', 'uservalues');
        $entry = $cache->get($userid);
        if ($entry !== false && ($entry['expires'] == 0 || $entry['expires'] > $now)) {
            return $entry['values'];
        }

        $entry = self::compute_user_values($userid, $now);
        $cache->set($userid, $entry);
        return $entry['values'];
    }

    /**
     * Value of a feature for a user.
     * @param int $userid
     * @param string $key the plan item shortname.
     * @param mixed $default value when no active seat gives the key. Apps should give the "denied" value.
     * @return mixed
     */
    public static function get_value(int $userid, string $key, $default = null) {
        $values = self::get_user_values($userid);
        return array_key_exists($key, $values) ? $values[$key] : $default;
    }

    /**
     * Boolean features (option activations).
     * @param int $userid
     * @param string $key
     * @return bool
     */
    public static function has_feature(int $userid, string $key): bool {
        return !empty(self::get_value($userid, $key, false));
    }

    /**
     * List features : a string value holding a comma separated list of allowed options.
     * @param int $userid
     * @param string $key
     * @param array $default
     * @return array
     */
    public static function get_list(int $userid, string $key, array $default = []): array {
        $value = self::get_value($userid, $key, null);
        if (is_null($value) || $value === '') {
            return $default;
        }
        return array_values(array_filter(array_map('trim', explode(',', (string) $value)), 'strlen'));
    }

    /**
     * Quota check.
     * @param int $userid
     * @param string $key
     * @param int|float $consumed what the user already consumed (the app counts it).
     * @param int|float $increment what the user is about to consume.
     * @return bool true if consumed + increment stays within the limit.
     */
    public static function within_limit(int $userid, string $key, $consumed, $increment = 1): bool {
        $limit = self::get_value($userid, $key, 0);
        if ($limit == self::UNLIMITED) {
            return true;
        }
        return ($consumed + $increment) <= $limit;
    }

    /**
     * Purges the cached values of a user.
     * @param int $userid
     */
    public static function purge_user(int $userid) {
        if ($userid) {
            cache::make('app_subscribe', 'uservalues')->delete($userid);
        }
    }

    /**
     * Purges all cached values (ex : after an offer matrix change).
     */
    public static function purge_all() {
        cache::make('app_subscribe', 'uservalues')->purge();
    }

    /**
     * Computes values from the database.
     * @param int $userid
     * @param int $now
     * @return array ['values' => array, 'expires' => int]
     */
    protected static function compute_user_values(int $userid, int $now): array {
        global $DB;

        $sql = "
            SELECT
                oi.id,
                pi.shortname,
                pi.itemvaluetype,
                oi.intvalue,
                oi.floatvalue,
                oi.stringvalue,
                s.id AS subscriptionid,
                p.ordering AS planordering
            FROM
                {app_subscribe_subscription} s
            JOIN
                {app_subscribe_plan} p ON p.id = s.planid AND p.deleted = 0
            JOIN
                {app_subscribe_offer} o ON o.id = s.offerid AND o.deleted = 0
            JOIN
                {app_subscribe_offer_item} oi ON oi.offerid = o.id AND oi.deleted = 0
            JOIN
                {app_subscribe_plan_item} pi ON pi.id = oi.planitemid AND pi.deleted = 0
            WHERE
                s.userid = :userid AND
                s.deleted = 0 AND
                s.admin_suspended = 0 AND
                s.timestart <= :now1 AND
                (s.timeend = 0 OR s.timeend > :now2)
            ORDER BY
                p.ordering, p.id, oi.id
        ";
        $params = ['userid' => $userid, 'now1' => $now, 'now2' => $now];
        $records = $DB->get_records_sql($sql, $params);

        $values = [];
        $givenby = [];
        foreach ($records as $rec) {
            if (array_key_exists($rec->shortname, $values)) {
                if ($givenby[$rec->shortname] != $rec->subscriptionid) {
                    debugging("app_subscribe : key {$rec->shortname} is given by several seats of user $userid. ".
                        "Plans add-on to an app should carry distinct keys.", DEBUG_DEVELOPER);
                }
                continue;
            }
            $values[$rec->shortname] = self::typed_value($rec);
            $givenby[$rec->shortname] = $rec->subscriptionid;
        }

        // The cache entry expires at the next seat boundary (an end, or a future start).
        $sql = "
            SELECT
                MIN(CASE WHEN timestart > :now1 THEN timestart ELSE timeend END)
            FROM
                {app_subscribe_subscription}
            WHERE
                userid = :userid AND
                deleted = 0 AND
                (timestart > :now2 OR timeend > :now3)
        ";
        $params = ['userid' => $userid, 'now1' => $now, 'now2' => $now, 'now3' => $now];
        $expires = (int) $DB->get_field_sql($sql, $params);

        return ['values' => $values, 'expires' => $expires];
    }

    /**
     * Gets the typed value of an offer item record.
     * @param object $rec with itemvaluetype, intvalue, floatvalue, stringvalue.
     * @return mixed
     */
    public static function typed_value($rec) {
        switch ($rec->itemvaluetype) {
            case 'bool':
                return !empty($rec->intvalue);
            case 'int':
                return (int) $rec->intvalue;
            case 'float':
                return (float) $rec->floatvalue;
            default:
                return (string) $rec->stringvalue;
        }
    }
}
