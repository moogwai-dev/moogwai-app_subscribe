<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * Manage plan items.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Plan;
use app_subscribe\PlanItem;
use app_subscribe\context\context_plan;
use app_subscribe\context\context_subscribe;
use app_subscribe\backoffice\plan_item_controller;
use moogwai_backoffice\exceptions\MoogwaiException;

$planid = required_param('planid', PARAM_INT);
$action = optional_param('what', '', PARAM_TEXT);

$url = new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]);

$plan = Plan::instance($planid, MUST_EXIST);

$context = context_plan::instance($planid);
$appcontext = context_app::instance('subscribe');
$subscribecontext = context_subscribe::instance($plan->subscribeid);

$PAGE->set_context($context);

require_login();

$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
if (has_capability('app/subscribe:managesubscribe', $appcontext)) {
    $instancesurl = new moogwai_url('/app/subscribe/index.php');
    $PAGE->navbar->add(get_string('pluginname', 'app_subscribe'), $instancesurl);
} else {
    $PAGE->navbar->add(get_string('pluginname', 'app_subscribe'));
}
if (has_capability('app/subscribe:managesubscribe', $subscribecontext)) {
    $plansurl = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $plan->subscribeid]);
    $PAGE->navbar->add(get_string('plans', 'app_subscribe'), $plansurl);
} else {
    $PAGE->navbar->add(get_string('plans', 'app_subscribe'));
}
$PAGE->navbar->add(get_string('planitems', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

if (!has_capability('app/subscribe:manageplan', $context)) {
    throw new MoogwaiException("Access denied");
}

if ($action) {
    $controller = new plan_item_controller();
    $controller->receive($action);
    $return = $controller->process();
    if ($return instanceof moogwai_url) {
        redirect($return);
    }
}

$planitems = PlanItem::get_instances(['planid' => $planid]);

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('planitems', 'app_subscribe'));

echo $renderer->plan_header($plan);

echo $renderer->planitems($planitems, $plan);

echo $renderer->add_planitem_button($plan);

echo $OUTPUT->footer();

