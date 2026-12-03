<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * This is a public page. If user is logged in, will redirect to "mysubscriptions" page.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_system;
use app_subscribe\Plan;

$planid = required_param('planid', PARAM_INT);

if (isloggedin()) {
    $mysubcriptionsurl = new moogwai_url('/app/subscribe/mysubscriptions.php');
    redirect ($mysubcriptionsurl);
}

$context = get_system_context();
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_url(new moogwai_url('/app/subscribe/plan.php', ['planid' => $planid]));

$DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0, 'enabled' => 1], 'id', MUST_EXIST);
$plan = Plan::instance($planid);
$renderer = $PAGE->get_renderer('app_subscribe');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('plan', 'app_subscribe'));

echo $renderer->plan($plan);

echo $OUTPUT->footer();

