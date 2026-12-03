<?php
// This file is part of Moogwai - private project

/**
 * Caches definitions
 *
 * @package   app_subscribe
 */

defined('MOOGWAI_INTERNAL') || die();

use moogwai_cache\cache_store;

$definitions = [
    // Feature values a user is entitled to, by userid. Purged on seat changes (see \app_subscribe\entitlements).
    'uservalues' => [
        'mode' => cache_store::MODE_APPLICATION,
        'simplekeys' => true,
        'staticacceleration' => true,
        'staticaccelerationsize' => 100,
    ],
];
