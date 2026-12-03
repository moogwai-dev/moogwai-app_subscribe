<?php
// This file is part of Moogwai - private project

/**
 * The plan matrix : plan items crossed with the plan offers. Each value is edited in place.
 *
 * @package     app_subscribe
 */

require('../../../config.php');

use app_subscribe\Plan;
use app_subscribe\PlanItem;
use app_subscribe\Offer;
use app_subscribe\context\context_plan;

$planid = required_param('planid', PARAM_INT);

$planrec = $DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], '*', MUST_EXIST);

require_login();

$context = context_plan::instance($planid);
$canedit = has_capability('app/subscribe:manageplan', $context);
if (!$canedit) {
    // Read only access for viewall holders.
    require_capability('app/subscribe:viewall', $context);
}

$url = new moogwai_url('/app/subscribe/plan/matrix.php', ['planid' => $planid]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('matrix', 'app_subscribe'));
$PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'), new moogwai_url('/app/subscribe/index.php'));
$PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'),
    new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $planrec->subscribeid]));
$PAGE->breadcrumb->add(get_string('matrix', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

$plan = Plan::instance($planid);
$planitems = PlanItem::get_instances(['planid' => $planid], true, 'ordering, id');
// Offers fully loaded : their items (the matrix values) are needed.
$offers = Offer::get_instances(['planid' => $planid], false, 'ordering, id');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('matrix', 'app_subscribe'));

echo $renderer->plan_header($plan);

echo $OUTPUT->box(get_string('matrix_desc', 'app_subscribe'), 'generalbox text-muted');

echo $renderer->matrix($plan, $planitems, $offers, $canedit);

// Navigation to the structure of the matrix.
$itemsurl = new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]);
$offersurl = new moogwai_url('/app/subscribe/offers.php', ['planid' => $planid]);
echo '<div class="pull-right">';
echo $OUTPUT->single_button($itemsurl, get_string('planitems', 'app_subscribe'), 'get');
echo ' '.$OUTPUT->single_button($offersurl, get_string('offers', 'app_subscribe'), 'get');
echo '</div>';

echo $OUTPUT->footer();
