<?php
// This file is part of Moogwai - private project
/**
 * Edits a plan instance.
 *
 * @package     app_subscribe
 */
require('../../../config.php');

use app_subscribe\backoffice\plan_controller;
use app_subscribe\form\plan_form;
use app_subscribe\Plan;
use app_subscribe\context\context_plan;
use app_subscribe\context\context_subscribe;

// Security.

$planid = optional_param('planid', 0, PARAM_INT);

if ($planid) {
    // The owning subscribe instance is always taken from the plan itself.
    $planrec = $DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], '*', MUST_EXIST);
    $subscribeid = $planrec->subscribeid;
} else {
    $subscribeid = required_param('subscribeid', PARAM_INT); // Subscribe app instance.
}
$DB->get_record('app_subscribe', ['id' => $subscribeid, 'deleted' => 0], 'id', MUST_EXIST);

require_login();

if ($planid) {
    // Check user can edit this plan.
    $context = context_plan::instance($planid);
} else {
    // Check user can add plans in this subscribe instance.
    $context = context_subscribe::instance($subscribeid);
}
require_capability('app/subscribe:manageplan', $context);

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/plan/edit_plan.php', ['subscribeid' => $subscribeid, 'planid' => $planid]);
$returnurl = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $subscribeid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'), $returnurl);

if ($planid) {
    $plan = Plan::instance($planid, true);
    $formdata = clone($plan->record);
    $formdata->planid = $plan->id;

    $mform = new plan_form($url, ['what' => 'edit', 'context' => $context]);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass();
    $formdata->subscribeid = $subscribeid;
    $formdata->planid = 0;
    $mform = new plan_form($url, ['what' => 'add', 'context' => $context]);
    $mform->set_data($formdata);
}

if ($mform->is_cancelled()) {
    redirect($returnurl);
}

if ($data = $mform->get_data()) {
    $data->subscribeid = $subscribeid; // Never trust the posted value.
    $cmd = ($planid) ? 'edit' : 'add';
    $controller = new plan_controller();
    $controller->receive($cmd, $data, $mform);
    $controller->process();

    redirect($returnurl);
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
