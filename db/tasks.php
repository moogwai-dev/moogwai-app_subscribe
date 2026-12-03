<?php
// This file is part of Moogwai - private project

/**
 * Scheduled tasks definitions
 *
 * @package   app_subscribe
 */

defined('MOOGWAI_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'app_subscribe\\task\\sync_seats_task',
        'blocking' => 0,
        'minute' => '7',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
];
