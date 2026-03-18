<?php
// This file is NOT part of Moogwai - private project

/**
 * @package     app_subscribe
 */
namespace app_subscribe_pro;

defined('MOOGWAI_INTERNAL') || die();

use local_vfcore_pro\license_manager;

require_once($CFG->dirroot.'/app/subscribe/lib.php');

final class pro_manager extends license_manager {

    const TRACE_ERRORS = 1;
    const TRACE_DEBUG = 5;
    const TRACE_DEBUG_FINE = 10;

    public static $shortcomponent = 'app_subscribe';
    public static $component = 'app_subscribe';
    public static $componentpath = 'app/subscribe';
    public static $componentsettings = 'appsettingsubscribe';

    // No more changes beyond this line.

    protected function __construct() {
        assert(1);
    }

    /**
     * Singleton implementation. Why it is better than pure static class :
     * Allows manipulation of methods through a single instance that
     * DO NOT mention the class name, so more portable accross plugins.
     * The class name is used just once per script when calling to the singleton.
     */
    public static function instance() {
        static $manager;

        if (is_null($manager)) {
            $manager = new pro_manager();
        }

        return $manager;
    }
}