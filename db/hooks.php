<?php
// This file is part of Moogwai - private project

/**
 * Hook callbacks.
 *
 * @package    app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

use app_subscribe\hook_callbacks;
use moogwai_user\hook\extend_user_menu;

$callbacks = [
    [
        'hook' => extend_user_menu::class,
        'callback' => [hook_callbacks::class, 'extend_user_menu'],
    ],
];
