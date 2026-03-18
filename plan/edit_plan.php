<?php
// This file is part of Moogwai - private project
/**
 * Edits a plan instance.
 *
 * @package     app_subscribe
 */
require('../../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\backoffice\plan_controller;
use app_subscribe\form\plan_form;
use app_subscribe\Plan;
use app_subscribe\context\context_plan;

// Security.

$subscribeid = optional_param('id', 1, PARAM_INT); // subscribe app instance.

$appcontext = context_app::instance('subscribe');

require_login();
require_capability('app/subscribe:managesubscribe', $appcontext);

$planid = optional_param('planid', 0, PARAM_INT);
if ($planid) {
    // Check user can edit this plan.
    $plancontext = context_plan::instance($planid);
    require_capability('app/subscribe:manageplan', $plancontext);
}

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/plan/edit_plan.php', ['id' => $subscribeid, 'planid' => $planid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->navbar->add(get_string('plans', 'app_subscribe'));

if ($planid) {
    $plan = Plan::instance($planid);
    $formdata = new StdClass;
    $formdata = $plan->record;

    $mform = new plan_form($url, ['what' => 'edit']);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass;
    $mform = new plan_form($url, ['what' => 'add']);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscribe/plans.php', ['id' => $subscribeid]));
}

if ($data = $mform->get_data()) {

    $cmd = ($planid) ? 'edit' : 'add';
    $controller = new plan_controller();
    $controller->receive($cmd, $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/plans.php', ['id' => $subscribeid]));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
