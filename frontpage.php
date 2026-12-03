<?php
// This file is part of Moogwai - private project

/* 
 * this page provides all content for moogwai frontpage from the app.
 */

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Subscribe;
use app_subscribe\Plan;

$subscribeid = optional_param('id', 0, PARAM_INT);
if (!$subscribeid) {
    // No instance given : take the first active subscribe instance.
    $subscribeid = (int) $DB->get_field_sql('SELECT MIN(id) FROM {app_subscribe} WHERE deleted = 0');
}
$DB->get_record('app_subscribe', ['id' => $subscribeid, 'deleted' => 0], 'id', MUST_EXIST);

$renderer = $PAGE->get_renderer('app_subscribe');
$subscribe = Subscribe::instance($subscribeid, true);
$plans = Plan::get_instances(['subscribeid' => $subscribeid, 'enabled' => 1], false, 'ordering', '*', 0, '', $subscribe);

echo $OUTPUT->heading(get_string('pluginname', 'app_subscribe'));

if (empty($plans)) {
    $context = context_app::instance('subscribe');
    echo $OUTPUT->notification(get_string('noplans', 'app_subscribe'));
    if (has_capability('app/subscribe:managesubscribe', $context)) {
        echo $renderer->add_plan_button($subscribeid);
    }
} else if (1 == count($plans)) {
    echo $renderer->plan(array_values($plans)[0]);
} else {
    echo $renderer->plans($plans);
}
