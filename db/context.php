<?php

// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die;

// Shared with db/context.php : guard against double definition.
defined('CONTEXT_APP_SUBSCRIBE_INSTANCE') || define('CONTEXT_APP_SUBSCRIBE_INSTANCE', 200);
defined('CONTEXT_APP_SUBSCRIBE_PLAN') || define('CONTEXT_APP_SUBSCRIBE_PLAN', 210);
defined('CONTEXT_APP_SUBSCRIBE_OFFER') || define('CONTEXT_APP_SUBSCRIBE_OFFER', 220);

$contextlevels = [

    'subscribe' => [
        'contextlevel' => 200,
        'parentcontextlevel' => 'app',
        'objectclass' => '\app_subscribe\Subscribe',
        'instanciator' => 'instance',
        'dbtable' => 'app_subscribe',
        'deletedfield' => 'deleted',
    ],
    'plan' => [
        'contextlevel' => 210,
        'parentcontextlevel' => 'subscribe',
        'objectclass' => '\app_subscribe\Plan',
        'instanciator' => 'instance',
        'dbtable' => 'app_subscribe_plan',
        'parentfield' => 'subscribeid',
        'deletedfield' => 'deleted',
    ],
    'offer' => [
        'contextlevel' => 220,
        'parentcontextlevel' => 'plan',
        'objectclass' => '\app_subscribe\Offer',
        'instanciator' => 'instance',
        'dbtable' => 'app_subscribe_offer',
        'parentfield' => 'planid',
        'deletedfield' => 'deleted',
    ],
];