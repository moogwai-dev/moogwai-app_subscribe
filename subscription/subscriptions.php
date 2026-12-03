<?php
// This file is part of Moogwai - private project

/**
 * This page allows a power user to manage subscriptions
 *
 * @package    app_subscribe
 */

require_once(dirname(__FILE__) . '/../../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Plan;
use app_subscribe\context\context_plan;
use app_subscribe\Subscription;
use app_subscribe\backoffice\subscription_controller;

$planid = optional_param('planid', 0, PARAM_INT);
$subscribeid = optional_param('subscribeid', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$pagesize = $CFG->pagesize ?? 30;
$offset = $page * $pagesize;

require_login();
$appcontext = context_app::instance('subscribe');

// Resolve the plan from the subscribe instance (first enabled plan).
if ($planid == 0 && $subscribeid) {
    $firstplan = $DB->get_records('app_subscribe_plan', ['subscribeid' => $subscribeid, 'deleted' => 0, 'enabled' => 1], 'id', 'id', 0, 1);
    if ($firstplan) {
        $planid = key($firstplan);
    }
}

// Resolve default planid.
if ($planid == 0) {
    $planid = Plan::get_default_plan(null, true);
    if (is_null($planid)) {
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('subscriptions', 'app_subscribe'));
        echo $OUTPUT->box_start();
        echo $OUTPUT->notification(get_string('noplanavailable', 'app_subscribe'));
        echo $OUTPUT->box_end();
        echo $OUTPUT->footer();
        die;
    }
}

$context = context_plan::instance($planid, MUST_EXIST);
$plan = Plan::instance($planid);

$url = new moogwai_url('/app/subscribe/subscription/subscriptions.php', ['planid' => $planid]);

$PAGE->set_url($url);
$PAGE->set_context($context);

// Managers can edit, viewall holders can only read.
$canmanage = has_capability('app/subscribe:managesubscriptions', $context);
if (!$canmanage) {
    require_capability('app/subscribe:viewall', $context);
}

$what = optional_param('what', '', PARAM_ALPHA);
if ($what == 'delete') {
    require_capability('app/subscribe:managesubscriptions', $context);
    $subscriptionid = required_param('id', PARAM_INT);
    // The subscription must belong to this plan.
    $subscription = $DB->get_record('app_subscribe_subscription',
        ['id' => $subscriptionid, 'planid' => $planid, 'deleted' => 0], '*', MUST_EXIST);

    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        $controller = new subscription_controller();
        $controller->receive('delete');
        redirect($controller->process());
    }

    $who = get_string('unassignedseat', 'app_subscribe');
    if (!empty($subscription->userid)) {
        $user = $DB->get_record('user', ['id' => $subscription->userid], 'id,firstname,lastname');
        if ($user) {
            $who = fullname($user);
        }
    }
    $confirmurl = new moogwai_url($url, ['what' => 'delete', 'id' => $subscription->id, 'confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmdeletesubscription', 'app_subscribe', s($who)), $confirmurl, $url);
    echo $OUTPUT->footer();
    die;
}

$allsubscriptions = Subscription::count_instances(['planid' => $planid]);
$subscriptions = Subscription::get_instances(['planid' => $planid], false, 'id', '*', $offset, $pagesize);

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');
if ($canmanage) {
    $PAGE->requires->js_call_amd('app_subscribe/suspend_switch', 'init');
}

echo $OUTPUT->header();

echo $renderer->plan_header($plan);
echo $OUTPUT->heading(get_string('subscriptions', 'app_subscribe'));

if ($allsubscriptions == 0) {
    echo $OUTPUT->notification(get_string('nosubscriptions', 'app_subscribe'));
} else {

    if ($allsubscriptions > count($subscriptions)) {
        echo $OUTPUT->paging_bar($allsubscriptions, $page, $pagesize, $url);
    }

    echo $renderer->subscriptions_table($subscriptions, $canmanage);

    if ($allsubscriptions > count($subscriptions) && $allsubscriptions > ($pagesize / 2)) {
        echo $OUTPUT->paging_bar($allsubscriptions, $page, $pagesize, $url);
    }
}

if ($canmanage) {
    echo $renderer->subscribe_user_button($planid);
}

echo $OUTPUT->footer();
