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

$planid = optional_param('planid', 0, PARAM_INT);
$subscriptionid = optional_param('id', 0, PARAM_INT);

$context = context_plan::instance($planid);

require_login();
require_capability('app/subscribe:managesubscriptions', $context);

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/subscription/edit_subscription.php', ['id' => $subscriptionid]);
$PAGE->set_url($url);
$PAGE->set_context($instancecontext);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->navbar->add(get_string('subscribes', 'app_subscribe'));

$offers = Offer::get_instances_menu(['planid' => $planid, 'deleted' => 0], 'ordering', 'id,name');

if ($subscriptionid) {
    $subscription = new Subscription($subscriptionid);
    $formdata = new StdClass;
    $formdata = $subscription->get_record();
    $formdata->subscriptionid = $subscription->id;

    $mform = new subscription_form('', ['what' => 'edit', 'offers' => $offers]);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass;
    $mform = new subscription_form('', ['what' => 'add', 'offers' => $offers]);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscription/subscriptions.php'));
}

if ($data = $mform->get_data()) {

    $controller = new subscription_controller();
    $controller->receive('edit', $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/subscription/subscriptions.php', ['planid' => $planid]));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
