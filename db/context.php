<?php

// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die;

define('CONTEXT_APP_SUBSCRIBE_INSTANCE', 200);
define('CONTEXT_APP_SUBSCRIBE_PLAN', 210);
define('CONTEXT_APP_SUBSCRIBE_OFFER', 220);

$contextlevels = [

    'subscribe' => [
        'contextlevel' => 200,
        'parentcontextlevel' => 'system',
        'objectclass' => '\app_subscribe\Subscribe',
        'instanciator' => 'instance',
        'dbtable' => '',
    ],
    'plan' => [
        'contextlevel' => 210,
        'parentcontextlevel' => 'subscribe',
        'objectclass' => '\app_subscribe\Plan',
        'instanciator' => 'instance',
        'dbtable' => '',
    ],
    'offer' => [
        'contextlevel' => 220,
        'parentcontextlevel' => 'plan',
        'objectclass' => '\app_subscribe\Offer',
        'instanciator' => 'instance',
        'dbtable' => '',
    ],
];