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

$appcontext = context_app::instance('subscribe');

require_login();
require_capability('app/subscribe:managesubscribe', $appcontext);

if ($planitemid) {
    // Check user can edit this planitem.
    $planitemcontext = context_plan::instance($planitemid);
    require_capability('app/subscribe:manageplan', $planitemcontext);
}

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/plan/edit_plan_item.php', ['planid' => $planid, 'planitemid' => $planitemid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->navbar->add(get_string('planitems', 'app_subscribe'));

if ($planitemid) {
    $planitem = PlanItem::instance($planitemid);
    $formdata = new StdClass;
    $formdata = $planitem->record;

    $mform = new plan_item_form($url, ['what' => 'edit']);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass;
    $mform = new plan_item_form($url, ['what' => 'add']);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]));
}

if ($data = $mform->get_data()) {

    $cmd = ($itemid) ? 'edit' : 'add';
    $controller = new plan_item_controller();
    $controller->receive($cmd, $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
