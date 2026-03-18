<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * Manage plans.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Plan;
use app_subscribe\context\context_subscribe;

$subscribeid = required_param('subscribeid', PARAM_INT);

$url = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $subscribeid]);

$context = context_subscribe::instance($subscribeid);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->navbar->add(get_string('plugnname', 'app_subscribe'));
$PAGE->navbar->add(get_string('plans', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

if (!has_capability('app/subscribe:manageplan', $context)) {
    throw new MoogwaiException("Access denied");
}

$plans = Plan::get_instances(['subscribeid' => $subscribeid]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('plans', 'app_subscribe'));

echo $renderer->plans($plans);

echo $OUTPUT->footer();

