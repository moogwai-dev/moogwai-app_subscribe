<?php
// This file is part of Moogwai - private project

/* 
 * this page provides all content for moogwai frontpage from the app.
 */

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Subscribe;
use app_subscribe\Plan;

$subscribeid = optional_param('id', 1, PARAM_INT);

$renderer = $PAGE->get_renderer('app_subscribe');
$subscribe = Subscribe::instance($subscribeid);
$plans = Plan::get_instances(['subscribeid' => $subscribeid, 'enabled' => 1, 'deleted' => 0], false, '', '*', '', '', $subscribe);

echo $OUTPUT->heading(get_string('pluginname', 'app_subscribe'));

if (empty($plans)) {
    $context = context_app::instance('subscribe');
    echo $OUTPUT->notification(get_string('noplans', 'app_subscribe'));
    if (has_capability('app/subscribe:managesubscribe', $context)) {
        echo $renderer->add_plan_button();
    }
} else if (1 == count($plans)) {
    echo $renderer->plan(array_values($plans)[0]);
} else {
    echo $renderer->plans($plans);
}
