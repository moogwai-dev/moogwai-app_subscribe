<?php
// This file is part of Moogwai - private project

/**
 * Events.
 *
 * @package    app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

$observers = [
    [
        'eventname'   => '\app_shop\event\item_puchased',
        'callback'    => '\app_subscribe\observer::on_item_purchased',
        'internal'    => true,
        'priority'    => 9999,
    ],
];
