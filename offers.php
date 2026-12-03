<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * Manage plan items.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Plan;
use app_subscribe\Offer;
use app_subscribe\context\context_plan;
use app_subscribe\context\context_subscribe;
use app_subscribe\backoffice\offer_controller;

$planid = required_param('planid', PARAM_INT);
$action = optional_param('what', '', PARAM_ALPHA);

$url = new moogwai_url('/app/subscribe/offers.php', ['planid' => $planid]);

$DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], 'id', MUST_EXIST);

require_login();

$plan = Plan::instance($planid);

$context = context_plan::instance($planid);
$appcontext = context_app::instance('subscribe');
$subscribecontext = context_subscribe::instance($plan->subscribeid);

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
if (has_capability('app/subscribe:managesubscribe', $appcontext)) {
    $instancesurl = new moogwai_url('/app/subscribe/index.php');
    $PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'), $instancesurl);
} else {
    $PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'));
}
if (has_capability('app/subscribe:managesubscribe', $subscribecontext)) {
    $plansurl = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $plan->subscribeid]);
    $PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'), $plansurl);
} else {
    $PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'));
}
$PAGE->breadcrumb->add(get_string('offers', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

require_capability('app/subscribe:manageplan', $context);

if (in_array($action, ['delete', 'hide', 'show'])) {
    $offerid = required_param('offerid', PARAM_INT);
    $offerrec = $DB->get_record('app_subscribe_offer', ['id' => $offerid, 'planid' => $planid, 'deleted' => 0], '*', MUST_EXIST);

    if ($action == 'hide' || $action == 'show') {
        require_sesskey();
        $DB->set_field('app_subscribe_offer', 'available', ($action == 'show') ? 1 : 0, ['id' => $offerid]);
        redirect($url);
    }

    // Delete.
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        $controller = new offer_controller();
        $controller->receive('deleteoffer');
        redirect($controller->process());
    }
    $confirmurl = new moogwai_url($url, ['what' => 'delete', 'offerid' => $offerid, 'confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmdeleteoffer', 'app_subscribe', format_string($offerrec->name)), $confirmurl, $url);
    echo $OUTPUT->footer();
    die;
}

$offers = Offer::get_instances(['planid' => $planid]);

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('offers', 'app_subscribe'));

echo $renderer->plan_header($plan);

echo $renderer->offers($offers, $plan);

echo $renderer->add_offer_button($plan);
echo $renderer->matrix_button($plan);

echo $OUTPUT->footer();

