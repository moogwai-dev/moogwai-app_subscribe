<?php
// This file is part of Moogwai - private project

/**
 * @package     app_shop
 * This is a public page. If user is logged in, will redirect to "mysubscriptions" page.
 */

require('../../config.php');

$planid = required_param('planid', PARAM_INT);

use moogwai_backoffice\core\context\context_system;
use app_subscribe\Plan;

if (isloggedin()) {
    $mysubcriptionsurl = new moogwai_url('/app/subscribe/mysubscriptions.php');
    redirect ($mysubcriptionsurl);
}

$context = get_system_context();
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');

$plan = Plan::instances($planid);
$renderer = $PAGE->get_renderer('app_subscribe');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('plan', 'app_subscribe'));

$renderer->plan($plan);

echo $OUTPUT->footer();

