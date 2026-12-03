<?php
// This file is part of Moogwai - private project

/* 
 * this page provides all content for moogwai frontpage from the app.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;

$context = context_app::instance('subscribe');
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('subscriptions', 'app_subscribe'));
$url = new moogwai_url('/app/subscribe/view.php', ['id' => optional_param('id', 0, PARAM_INT)]);
$PAGE->set_url($url);

echo $OUTPUT->header();

include('frontpage.php');

echo $OUTPUT->footer();
