<?php
// This file is part of Moogwai - private project

/**
 * Plugin uninstall sequence
 *
 * @package   app_subscribe
 */

/**
 * Post install function.
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(ExcessiveMethodLength)
 */
function xmldb_app_subscribe_uninstall() {
    global $DB, $CFG;

    // Unregister from app table.
    if ($app = $DB->get_record('app', ['component' => 'app_subscribe'])) {
        $DB->delete_records('app', ['id' => $app->id]);
        $DB->delete_records('context', ['contextlevel' => CONTEXT_APP, 'instanceid' => $app->id]);
    }
    // Remove app internal contexts (subscribe, plan, offer levels).
    $DB->delete_records_list('context', 'contextlevel', [200, 210, 220]);
}
