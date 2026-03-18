<?php

// This file is part of Moogwai - private project

/**
 * @package     local_advancedperfs
 */
defined('MOOGWAI_INTERNAL') || die;

define('CONTEXT_APP_SUBSCRIBE_INSTANCE', 200);
define('CONTEXT_APP_SUBSCRIBE_PLAN', 210);
define('CONTEXT_APP_SUBSCRIBE_OFFER', 220);

$capabilities = [

    /*
     * People having this capability will be able to manage a subscription instance
     */
    'app/subscribe:managesubscribe' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_INSTANCE,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to manage a store
     */
    'app/subscribe:manageplan' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_PLAN,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to manage a store
     */
    'app/subscribe:managesubscriptions' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_PLAN,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to manage a store
     */
    'app/subscribe:viewplan' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_PLAN,
        'archetypes' => [
            'manager' => CAP_ALLOW,
            'user' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to to view an offer
     */
    'app/subscribe:viewoffer' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_SUBSCRIBE_OFFER,
        'archetypes' => [
            'manager' => CAP_ALLOW,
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
            'user' => CAP_ALLOW,
        ]
    ],

];