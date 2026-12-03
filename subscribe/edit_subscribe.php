<?php
// This file is part of Moogwai - private project

/**
 * Edits a subscribe servive instance. This is the top hierarchy level for
 * subscribe application.
 *
 * @package     app_subscribe
 */
require('../../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\backoffice\subscribe_controller;
use app_subscribe\form\subscribe_form;
use app_subscribe\Subscribe;
use app_subscribe\context\context_subscribe;

// Security.

$appcontext = context_app::instance('subscribe');

require_login();
require_capability('app/subscribe:managesubscribe', $appcontext);

$subscribeid = optional_param('subscribeid', 0, PARAM_INT);

$instancecontext = $appcontext;
if ($subscribeid) {
    // Check user can edit this subscribe service.
    $DB->get_record('app_subscribe', ['id' => $subscribeid, 'deleted' => 0], 'id', MUST_EXIST);
    $instancecontext = context_subscribe::instance($subscribeid);
    require_capability('app/subscribe:managesubscribe', $instancecontext);
}

// Make page header and navigation.

$url = new moogwai_url('/app/subscribe/subscribe/edit_subscribe.php', ['subscribeid' => $subscribeid]);
$PAGE->set_url($url);
$PAGE->set_context($instancecontext);
$PAGE->set_title(get_string('pluginname', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->breadcrumb->add(get_string('subscribes', 'app_subscribe'));

if ($subscribeid) {
    $subscribe = Subscribe::instance($subscribeid, true);
    $formdata = clone($subscribe->get_record());
    $formdata->subscribeid = $subscribe->id;

    $mform = new subscribe_form('', ['what' => 'edit', 'subscribeid' => $subscribe->id,
        'appcomponent' => $subscribe->appcomponent]);
    $mform->set_data($formdata);
} else {
    $formdata = new StdClass();
    $mform = new subscribe_form('', ['what' => 'add']);
}

if ($mform->is_cancelled()) {
    redirect(new moogwai_url('/app/subscribe/index.php'));
}

if ($data = $mform->get_data()) {

    $controller = new subscribe_controller();
    $controller->receive('edit', $data, $mform);
    $controller->process();

    redirect(new moogwai_url('/app/subscribe/index.php'));
}

echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();
