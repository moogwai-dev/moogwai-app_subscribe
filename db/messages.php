<?php
// This file is part of Moogwai - private project

/**
 * Defines message providers (types of messages being sent).
 *
 * @package   app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

$messageproviders = [
    // A seat has been given to the user.
    'seatassigned' => [],

    // A seat has been taken back from the user (released by its owner or deleted).
    'seatrevoked' => [],

    // The subscription of the user has ended.
    'seatexpired' => [],

    // The subscription of the user (or a seat the user owns) ends soon.
    'seatexpiring' => [],
];
