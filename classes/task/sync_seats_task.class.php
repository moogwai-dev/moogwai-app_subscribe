<?php
// This file is part of Moogwai - private project

/**
 * Seats reconciliation task.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\task;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\task\scheduled_task;
use app_subscribe\seat_manager;

/**
 * Safety net of the seats : expirations, failed observers, offers or roles changed after the seats were given.
 */
class sync_seats_task extends scheduled_task {

    /**
     * Task name.
     * @return string
     */
    public function get_name() {
        return get_string('syncseatstask', 'app_subscribe');
    }

    /**
     * Runs the reconciliation.
     */
    public function execute() {
        $stats = seat_manager::sync_all();
        mtrace("app_subscribe seats : {$stats['checked']} checked, {$stats['changed']} role changes, ".
            "{$stats['expired']} expired, {$stats['reminded']} expiry reminders, ".
            "{$stats['orphans']} orphan role assignments removed.");
    }
}
