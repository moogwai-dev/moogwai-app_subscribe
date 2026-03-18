<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 * This is a public page. If user is logged in, will redirect to "mysubscriptions" page.
 */

require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use app_subscribe\Subscribe;

$appcontext = context_app::instance('subscribe');

require_login();
require_capability('app/subscribe:managesubscribe', $appcontext);

$url = new moogwai_url('/app/subscribe/index.php');

$PAGE->set_context($appcontext);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->navbar->add(get_string('plugnname', 'app_subscribe'));
$PAGE->navbar->add(get_string('subscribes', 'app_subscribe'));

$renderer = $PAGE->get_renderer('app_subscribe', 'backoffice');

if (has_capability('app/subscribe:managesubscribe', $appcontext)) {
    $filter = [];
} else {
    $filter = ['ownerid' => $USER->id];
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

