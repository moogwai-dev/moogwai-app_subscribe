<?php
// This file is part of Moogwai - private project

/**
 * Privacy Subsystem implementation for core_filters.
 *
 * @package    app_subscription
 */

namespace app_subscribe\privacy;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_privacy\local\metadata\null_provider;

/**
 * Privacy Subsystem for app_subscription implementing null_provider.
 */
class provider implements null_provider {

    /**
     * Get the language string identifier with the component's language
     * file to explain why this plugin stores no data.
     *
     * @return  string
     */
    public static function get_reason() : string {
        return 'privacy:reason';
    }
}
