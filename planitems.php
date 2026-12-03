<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * Manage plan items.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Plan;
use app_subscribe\PlanItem;
use app_subscribe\context\context_plan;
use app_subscribe\context\context_subscribe;
use app_subscribe\backoffice\plan_item_controller;
use moogwai_backoffice\exceptions\MoogwaiException;
use moogwai_backoffice\output\group_action_menu;
use moogwai_backoffice\core\ordering_helper;

$planid = required_param('planid', PARAM_INT);
$action = optional_param('what', '', PARAM_ALPHA);

$url = new moogwai_url('/app/subscribe/planitems.php', ['planid' => $planid]);

$DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], 'id', MUST_EXIST);

require_login();

$plan = Plan::instance($planid);

$context = context_plan::instance($planid);
$appcontext = context_app::instance('subscribe');
$subscribecontext = context_subscribe::instance($plan->subscribeid);

require_capability('app/subscribe:manageplan', $context);

$PAGE->set_context($context);

$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
if (has_capability('app/subscribe:managesubscribe', $appcontext)) {
    $instancesurl = new moogwai_url('/app/subscribe/index.php');
    $PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'), $instancesurl);
} else {
    $PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'));
}
if (has_capability('app/subscribe:managesubscribe', $subscribecontext)) {
    $plansurl = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $plan->subscribeid]);
    $PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'), $plansurl);
} else {
    $PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'));
}
$PAGE->breadcrumb->add(get_string('planitems', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

if ($action == 'paste' || $action == 'groupdelete') {
    // Group actions come through the group action menu (jumpto.php) : the sesskey is carried by the base url.
    require_sesskey();
    $controller = new plan_item_controller();
    $controller->receive($action);
    redirect($controller->process());
}

if ($action == 'delete') {
    $planitemid = required_param('planitemid', PARAM_INT);
    $planitemrec = $DB->get_record('app_subscribe_plan_item', ['id' => $planitemid, 'planid' => $planid, 'deleted' => 0],
        '*', MUST_EXIST);
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        $controller = new plan_item_controller();
        $controller->receive($action);
        $return = $controller->process();
        if ($return instanceof moogwai_url) {
            redirect($return);
        }
    }
    $confirmurl = new moogwai_url($url, ['what' => 'delete', 'planitemid' => $planitemid, 'confirm' => 1,
        'sesskey' => sesskey()]);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmdeleteplanitem', 'app_subscribe', format_string($planitemrec->name)),
        $confirmurl, $url);
    echo $OUTPUT->footer();
    die;
}

// Drag and drop reordering swaps ordering slots : duplicated or missing ordering values (older data, pastes)
// must be normalized first, otherwise moves would have no visible effect.
$sql = "SELECT COUNT(*) AS n, COUNT(DISTINCT ordering) AS d, MIN(ordering) AS mn
          FROM {app_subscribe_plan_item}
         WHERE planid = ? AND deleted = 0";
$stats = $DB->get_record_sql($sql, [$planid]);
if ($stats->n > 0 && ($stats->n != $stats->d || $stats->mn < 1)) {
    $helper = new ordering_helper('app_subscribe_plan_item', ['planid' => $planid, 'deleted' => 0]);
    $helper->reorder();
}

$planitems = PlanItem::get_instances(['planid' => $planid], false, 'ordering, id');

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('planitems', 'app_subscribe'));

echo $renderer->plan_header($plan);

echo $renderer->planitems($planitems, $plan);

// Group actions on selected items : copy / move to the clipboard, paste from the clipboard, delete.
$options = [
    'sourcegroup' => 'planitem-toggle-group',
    'baseurl' => new moogwai_url($url, ['sesskey' => sesskey()]),
    'delete' => true,
    'copy' => true,
    'move' => true,
    'paste' => true,
    'component' => 'app_subscribe',
    'entity' => 'planitem',
];
echo $renderer->render(new group_action_menu($options));

echo $renderer->add_planitem_button($plan);
echo $renderer->matrix_button($plan);

echo $OUTPUT->footer();

