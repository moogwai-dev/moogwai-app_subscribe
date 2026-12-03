<?php
// This file is part of Moogwai - private project
/**
 * Edits a offer instance.
 *
 * @package     app_subscribe
 */
require('../../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\backoffice\offer_controller;
use app_subscribe\form\offer_form;
use app_subscribe\Offer;
use app_subscribe\context\context_offer;
use app_subscribe\context\context_plan;

// Security.

$planid = required_param('planid', PARAM_INT); // Plan id.
$offerid = optional_param('offerid', 0, PARAM_INT);

$DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], 'id', MUST_EXIST);
if ($offerid) {
    // The offer must belong to the plan.
    $DB->get_record('app_subscribe_offer', ['id' => $offerid, 'planid' => $planid, 'deleted' => 0], 'id', MUST_EXIST);
}

require_login();

// Offers are managed at plan level.
$context = context_plan::instance($planid);
require_capability('app/subscribe:manageplan', $context);

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/offer/edit_offer.php', ['planid' => $planid, 'offerid' => $offerid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$returnurl = new moogwai_url('/app/subscribe/offers.php', ['planid' => $planid]);
$PAGE->breadcrumb->add(get_string('offers', 'app_subscribe'), $returnurl);

if ($offerid) {
    $offer = Offer::instance($offerid, true);
    $formdata = clone($offer->record);

    $mform = new offer_form($url, ['what' => 'edit', 'context' => context_offer::instance($offerid), 'planid' => $planid,
        'rolename' => $offer->rolename]);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass();
    $mform = new offer_form($url, ['what' => 'add', 'context' => $context, 'planid' => $planid]);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscribe/offers.php', ['planid' => $planid]));
}

if ($data = $mform->get_data()) {

    $cmd = ($offerid) ? 'edit' : 'add';
    $controller = new offer_controller();
    $controller->receive($cmd, $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/offers.php', ['planid' => $planid]));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
