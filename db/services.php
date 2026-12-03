<?php
// This file is part of Moogwai - private project

/**
 * External functions and service definitions.
 *
 * @package    app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

$functions = [
    'app_subscribe_subscribe' => [
        'classname' => 'app_subscribe\\external\\external',
        'methodname' => 'subscribe',
        'description' => 'Registers a subscription (a seat) on an offer. The plan is deduced from the offer.',
        'type' => 'write',
        'capabilities' => 'app/subscribe:managesubscriptions',
    ],

    'app_subscribe_set_suspended' => [
        'classname' => 'app_subscribe\\external\\external',
        'methodname' => 'set_suspended',
        'description' => 'Suspends or restores a subscription (seat) from the backoffice list',
        'type' => 'write',
        'capabilities' => 'app/subscribe:managesubscriptions',
        'ajax' => true,
    ],
];

$services = [
    'Subscribe registration API' => [
        'functions' => [
            'app_subscribe_subscribe',
        ],
        'requiredcapability' => 'app/subscribe:managesubscriptions',
        'restrictedusers' => 1,
        'enabled' => 0, // Used only when installing the services.
    ],
];
