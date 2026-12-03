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

$capabilities = [

    /*
     * People having this capability will be able to manage a subscription instance
     */
    'app/subscribe:managesubscribe' => [
        'captype' => 'write',
        'riskbitmask' => RISK_CONFIG,
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_INSTANCE,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'subscriptionmanager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to manage plans, plan items and offers.
     */
    'app/subscribe:manageplan' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_PLAN,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'subscriptionmanager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to manage user subscriptions in a plan.
     */
    'app/subscribe:managesubscriptions' => [
        'captype' => 'write',
        'riskbitmask' => RISK_PERSONAL,
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_PLAN,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'subscriptionmanager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to see all plans, offers and subscriptions
     * of a subscribe instance (including disabled ones), in read only mode.
     */
    'app/subscribe:viewall' => [
        'captype' => 'read',
        'riskbitmask' => RISK_PERSONAL,
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_INSTANCE,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'subscriptionmanager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to view a plan.
     */
    'app/subscribe:viewplan' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_PLAN,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'subscriptionmanager' => CAP_ALLOW,
            'subscriber' => CAP_ALLOW,
            'user' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to to view an offer
     */
    'app/subscribe:viewoffer' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_OFFER,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'subscriptionmanager' => CAP_ALLOW,
            'subscriber' => CAP_ALLOW,
            'user' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to to apply to an offer (choose it)
     */
    'app/subscribe:applytooffer' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_OFFER,
        'archetypes' => [
            'subscriber' => CAP_ALLOW,
            'user' => CAP_ALLOW,
        ]
    ],

];
