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

// Security.

$id = optional_param('id', 1, PARAM_INT); // subscribe app instance.

$appcontext = context_app::instance('subscribe');

require_login();
require_capability('app/subscribe:managesubscribe', $appcontext);

$planid = required_param('planid', PARAM_INT); // Plan id.
$offerid = optional_param('offerid', 0, PARAM_INT);
if ($offerid) {
    // Check user can edit this offer.
    $offercontext = context_offer::instance($offerid);
    require_capability('app/subscribe:manageoffer', $offercontext);
}

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/offer/edit_offer.php', ['planid' => $planid, 'offerid' => $offerid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->navbar->add(get_string('offers', 'app_subscribe'));

if ($offerid) {
    $offer = new offer($offerid);
    $formdata = new StdClass;
    $formdata = $offer->record;

    $mform = new offer_form($url, ['what' => 'edit']);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass;
    $mform = new offer_form($url, ['what' => 'add']);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscribe/offers.php', ['planid' => $planid]));
}

if ($data = $mform->get_data()) {

    $cmd = ($data->id) ? 'edit': 'add';
    $controller = new offer_controller();
    $controller->receive($cmd, $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/offers.php', ['planid' => $planid]));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
