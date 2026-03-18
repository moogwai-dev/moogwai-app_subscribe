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

$planid = optional_param('planid', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$pagesize = $CFG->pagesize ?? 30;
$offset = $page * $pagesize;

require_login();
$appcontext = context_app::instance('subscribe');
require_capability('app/subscribe:managesubscriptions', $appcontext);

// Resolve default planid.
if ($planid == 0) {
    $planid = Plan::get_default_plan(null, true);
    if (is_null($planid)) {
        echo $OUTPUT->header();
        echo $OUPUT->heading(get_string('subscriptions', 'app_subscribe'));
        echo $OUTPUT->box_start();
        echo $OUTPUT->notification(get_string('noplanavailable', 'app_subscribe'));
        echo $OUTPUT->box_end();
        echo $OUTPUT->footer();
        die;
    }
}

$context = context_plan::instance($planid, MUST_EXIST);
$plan = Plan::instance($planid);

$url = new moogwai_url('/app/subscribe/subscribe/subscribes.php', ['planid' => $planid]);

$PAGE->set_url($url);
$PAGE->set_context($context);

require_capability('app/subscribe:managesubscriptions', $context);

$allsubscriptions = Subscription::count_instances(['planid' => $planid]);
$subscriptions = Subscription::get_instances(['planid' => $planid], 'true', 'id', '*', $offset, $pagesize ?? 30);

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

echo $OUTPUT->header();

echo $renderer->plan_header($plan);
echo $OUTPUT->heading(get_string('subscriptions', 'app_subscribe'));

if ($allsubscriptions == 0) {
    echo $OUTPUT->notification(get_string('nosubscriptions', 'app_subscribe'));
} else {

    if ($allsubscriptions > count($subscriptions)) {
        echo $OUTPUT->paging_bar($allsubscriptions, $page, $pagesize, $url);
    }

    echo $renderer->subscriptions_table($subscriptions);

    if ($allsubscriptions > count($subscriptions) && $allsubscriptions > ($pagesize / 2)) {
        echo $OUTPUT->paging_bar($allsubscriptions, $page, $pagesize, $url);
    }
}

echo $renderer->subscribe_user_button($planid);

echo $OUTPUT->footer();
