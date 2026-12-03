<?php
// This file is part of Moogwai - private project
/**
 * Edits a planitem instance.
 *
 * @package     app_subscribe
 */
require('../../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\backoffice\plan_item_controller;
use app_subscribe\form\plan_item_form;
use app_subscribe\PlanItem;
use app_subscribe\context\context_plan;

// Security.

$planid = required_param('planid', PARAM_INT);
$planitemid = optional_param('planitemid', 0, PARAM_INT);

$DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], 'id', MUST_EXIST);
if ($planitemid) {
    // The item must belong to the plan.
    $DB->get_record('app_subscribe_plan_item', ['id' => $planitemid, 'planid' => $planid, 'deleted' => 0], 'id', MUST_EXIST);
}

require_login();

// Plan items are managed at plan level.
$context = context_plan::instance($planid);
require_capability('app/subscribe:manageplan', $context);

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/plan/edit_plan_item.php', ['planid' => $planid, 'planitemid' => $planitemid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$returnurl = new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]);
$PAGE->breadcrumb->add(get_string('planitems', 'app_subscribe'), $returnurl);

if ($planitemid) {
    $planitem = PlanItem::instance($planitemid, true);
    $formdata = clone($planitem->record);

    $mform = new plan_item_form($url, ['what' => 'edit']);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass();
    $mform = new plan_item_form($url, ['what' => 'add']);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]));
}

if ($data = $mform->get_data()) {

    $cmd = ($planitemid) ? 'edit' : 'add';
    $controller = new plan_item_controller();
    $controller->receive($cmd, $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
