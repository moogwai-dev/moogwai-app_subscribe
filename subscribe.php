<?php
// This file is part of Moogwai - private project

/**
 * This page displays a subscription offer to a user.
 * the user can be unlogged.
 *
 * @package    app_subscribe
 */

require_once(dirname(__FILE__) . '/../../config.php');

use app_subscribe\Offer;
use moogwai_backoffice\core\context\context_app;

$offerid = required_param('offer', PARAM_INT);

$context = context_app::instance('subscribe');
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('subscriptions', 'app_subscribe'));
$url = new moogwai_url('/app/subscribe/subscribe.php');
$PAGE->set_url($url);

if (isloggedin() && !isguestuser()) {
    $redirecturl = new moogwai_url('/app/subscribe/mysubscriptions.php');
    redirect($redirecturl);
}

$offer = Offer::instance($offerid, false);
$renderer = $PAGE->get_renderer('app_subscribe');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'app_subscribe'));

echo $renderer->render($offer);

echo $OUTPUT->footer();
