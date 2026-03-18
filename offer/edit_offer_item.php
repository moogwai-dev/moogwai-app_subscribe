<?php
// This file is part of Moogwai - private project
/**
 * Edits a offer instance.
 *
 * @package     app_subscribe
 */
require('../../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\backoffice\offer_item_controller;
use app_subscribe\form\offer_item_form;
use app_subscribe\OfferItem;
use app_subscribe\context\context_offer;

// Security.

$id = optional_param('id', 1, PARAM_INT); // subscribe offe instance.
$offeritemid = optional_param('offeritemid', 0, PARAM_INT);

$appcontext = context_app::instance('subscribe');

require_login();
require_capability('app/subscribe:manageoffer', $appcontext);

if ($offeritemid) {
    // Check user can edit this offer.
    $offercontext = context_offer::instance($offeritemid);
    require_capability('app/subscribe:manageoffer', $offercontext);
}

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/offers/edit_offer_item.php', ['id' => $id, 'offeritemid' => $offeritemid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->navbar->add(get_string('offers', 'app_subscribe'));

if ($offeritemid) {
    $offeritem = new OfferItem($offeritemid);
    $formdata = new StdClass;
    $formdata = $offeritem->record;
    $formdata->offeritemid = $offeritem->id;
    $formdata->id = $id; // Offer id.

    $mform = new offer_item_form('', ['what' => 'edit']);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass;
    $formdata->id = $id; // Plan id.
    $mform = new offer_item_form('', ['what' => 'add']);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscribe/offer.php'));
}

if ($data = $mform->get_data()) {

    $controller = new offer_controller();
    $controller->receive('edit', $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/offer.php'));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
