<?php
// This file is part of Moogwai - private project

/**
 * Edits a subscription.
 *
 * @package     app_subscribe
 */
require('../../../config.php');

use app_subscribe\backoffice\subscription_controller;
use app_subscribe\form\subscription_form;
use app_subscribe\Subscription;
use app_subscribe\Offer;
use app_subscribe\context\context_plan;

// Security.

$planid = required_param('planid', PARAM_INT);
$subscriptionid = optional_param('id', 0, PARAM_INT);

$DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], 'id', MUST_EXIST);
if ($subscriptionid) {
    // The subscription must belong to the plan.
    $DB->get_record('app_subscribe_subscription', ['id' => $subscriptionid, 'planid' => $planid, 'deleted' => 0], 'id',
        MUST_EXIST);
}

require_login();

$context = context_plan::instance($planid);
require_capability('app/subscribe:managesubscriptions', $context);

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/subscription/edit_subscription.php', ['planid' => $planid, 'id' => $subscriptionid]);
$returnurl = new moogwai_url('/app/subscribe/subscription/subscriptions.php', ['planid' => $planid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->breadcrumb->add(get_string('subscriptions', 'app_subscribe'), $returnurl);

$offers = Offer::get_instances_menu(['planid' => $planid, 'deleted' => 0], 'ordering', 'name');

if ($subscriptionid) {
    $subscription = Subscription::instance($subscriptionid, true);
    $formdata = clone($subscription->get_record());
    // The form 'timemodified' field is the start date of the current period.
    $formdata->timemodified = $formdata->timestart;
    $formdata->planid = $planid;

    $mform = new subscription_form($url, ['what' => 'edit', 'offers' => $offers]);
    $mform->set_data($formdata);
} else {
    $mform = new subscription_form($url, ['what' => 'add', 'offers' => $offers]);
    // The hidden fields of the form carry the plan : without a value they would override the one of the URL on submit.
    $mform->set_data((object) ['planid' => $planid, 'id' => 0]);
}

if ($mform->is_cancelled()) {
    redirect($returnurl);
}

if ($data = $mform->get_data()) {

    $controller = new subscription_controller();
    $controller->receive('edit', $data, $mform);
    $controller->process();

    redirect($returnurl);
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
