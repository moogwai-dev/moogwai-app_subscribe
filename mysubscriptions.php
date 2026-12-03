<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * This is a public page. If user is logged in, will redirect to "mysubscriptions" page.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Subscription;

require_login();

$url = new moogwai_url('/app/subscribe/mysubscriptions.php');
$context = context_app::instance('subscribe');

$PAGE->set_url($url);
$PAGE->set_context($context);

$renderer = $PAGE->get_renderer('app_subscribe');
// Subscriptions can be owned in several subscribe instances and plans.
$subscriptions = Subscription::get_instances(['userid' => $USER->id]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('mysubscriptions', 'app_subscribe'));

if (empty($subscriptions)) {
    echo $OUTPUT->box_start();
    echo $OUTPUT->notification(get_string('nosubscriptions', 'app_subscribe'));
    echo $OUTPUT->box_end();
} else {
    echo $renderer->my_subscriptions($subscriptions);
}

// Seats bought for others (or not yet given).
if ($DB->record_exists('app_subscribe_subscription', ['ownerid' => $USER->id, 'deleted' => 0])) {
    $seatsurl = new moogwai_url('/app/subscribe/myseats.php');
    echo $OUTPUT->single_button($seatsurl, get_string('myseats', 'app_subscribe'), 'get');
}

echo $OUTPUT->footer();
