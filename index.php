<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * This is a public page. If user is logged in, will redirect to "mysubscriptions" page.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Subscribe;
use app_subscribe\context\context_subscribe;

$appcontext = context_app::instance('subscribe');

require_login();
require_capability('app/subscribe:managesubscribe', $appcontext);

$url = new moogwai_url('/app/subscribe/index.php');

$PAGE->set_context($appcontext);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'));
$PAGE->breadcrumb->add(get_string('subscribes', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

if (has_capability('app/subscribe:managesubscribe', $appcontext)) {
    $filter = [];
} else {
    $filter = ['ownerid' => $USER->id];
}

$what = optional_param('what', '', PARAM_ALPHA);
$subscribeid = optional_param('subscribeid', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

if ($what == 'delete' && $subscribeid) {
    $subscribe = $DB->get_record('app_subscribe', ['id' => $subscribeid, 'deleted' => 0], '*', MUST_EXIST);
    $instancecontext = context_subscribe::instance($subscribeid);
    require_capability('app/subscribe:managesubscribe', $instancecontext);

    if ($confirm) {
        require_sesskey();
        // Soft delete, subscriptions and plans history is kept.
        $DB->set_field('app_subscribe', 'deleted', 1, ['id' => $subscribeid]);
        redirect($url);
    }

    $confirmurl = new moogwai_url('/app/subscribe/index.php', [
        'what' => 'delete', 'subscribeid' => $subscribeid, 'confirm' => 1, 'sesskey' => sesskey(),
    ]);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmdeletesubscribe', 'app_subscribe', format_string($subscribe->name)), $confirmurl, $url);
    echo $OUTPUT->footer();
    die;
}

$subscribes = Subscribe::get_instances($filter);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'app_subscribe'));

if (empty($subscribes)) {
    echo $OUTPUT->notification(get_string('noinstances', 'app_subscribe'));
} else {
    echo $renderer->subscribes($subscribes);
}
if (has_capability('app/subscribe:managesubscribe', $appcontext)) {
    echo $renderer->add_subscribe_button();
}

echo $OUTPUT->footer();

