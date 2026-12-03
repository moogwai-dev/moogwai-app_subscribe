<?php
// This file is part of Moogwai - private project

/**
 * Events.
 *
 * @package    app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

$observers = [
    // A shop product built with the eventbased handler has been paid : provision the seats.
    [
        'eventname'   => '\shophandler_eventbased\event\item_purchased',
        'callback'    => '\app_subscribe\observer::on_item_purchased',
        'internal'    => true,
        'priority'    => 9999,
    ],
    // Seat notifications. After the transaction : a mail must not be sent for a rolled back operation.
    [
        'eventname'   => '\app_subscribe\event\seat_assigned',
        'callback'    => '\app_subscribe\observer::on_seat_assigned',
        'internal'    => false,
    ],
    [
        'eventname'   => '\app_subscribe\event\seat_revoked',
        'callback'    => '\app_subscribe\observer::on_seat_revoked',
        'internal'    => false,
    ],
    // The product has been deleted in the shop : revoke the seats it produced.
    [
        'eventname'   => '\shophandler_eventbased\event\product_deleted',
        'callback'    => '\app_subscribe\observer::on_product_deleted',
        'internal'    => true,
        'priority'    => 9999,
    ],
];
