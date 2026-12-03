<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * Manage plans.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Plan;
use app_subscribe\context\context_subscribe;
use app_subscribe\backoffice\plan_controller;
use app_subscribe\context\context_plan;
use app_subscribe\export\PlanExporter;

$subscribeid = required_param('subscribeid', PARAM_INT);
$what = optional_param('what', '', PARAM_ALPHA);

$url = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $subscribeid]);

$subscribe = $DB->get_record('app_subscribe', ['id' => $subscribeid, 'deleted' => 0], '*', MUST_EXIST);
$context = context_subscribe::instance($subscribeid);

require_login();
require_capability('app/subscribe:manageplan', $context);

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'), new moogwai_url('/app/subscribe/index.php'));
$PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

if ($what == 'delete') {
    $planid = required_param('planid', PARAM_INT);
    $plan = $DB->get_record('app_subscribe_plan', ['id' => $planid, 'subscribeid' => $subscribeid, 'deleted' => 0], '*', MUST_EXIST);
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        $controller = new plan_controller();
        $controller->receive('deleteplan');
        redirect($controller->process());
    }
    $confirmurl = new moogwai_url($url, ['what' => 'delete', 'planid' => $planid, 'confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmdeleteplan', 'app_subscribe', format_string($plan->name)), $confirmurl, $url);
    echo $OUTPUT->footer();
    die;
}

if ($what == 'exportyaml') {
    require_sesskey();
    $planid = required_param('planid', PARAM_INT);
    $params = ['id' => $planid, 'subscribeid' => $subscribeid, 'deleted' => 0];
    $plan = $DB->get_record('app_subscribe_plan', $params, '*', MUST_EXIST);
    require_capability('app/subscribe:manageplan', context_plan::instance($planid));
    $exporter = new PlanExporter($plan);
    // Sends the file as an attachment and stops here.
    send_file($exporter->to_yaml(), 'Plan_'.$planid.'.yaml', 0, 0, true, true, 'application/x-yaml');
}

$plans = Plan::get_instances(['subscribeid' => $subscribeid]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('plans', 'app_subscribe'));

if (empty($plans)) {
    echo $OUTPUT->notification(get_string('noplans', 'app_subscribe'));
} else {
    echo $renderer->plans($plans, $subscribeid);
}
echo $renderer->add_plan_button($subscribeid);

echo $OUTPUT->footer();
