<?php
// This file is part of Moogwai - private project

/**
 * This page displays a subscription offer to a user.
 * the user can be unlogged.
 *
 * @package    app_subscribe
 */

require_once(dirname(__FILE__) . '/../../config.php');

use app_subscribe\Offer;
use moogwai_backoffice\core\context\context_app;

$offerid = optional_param('offer', 0, PARAM_INT);
if (!$offerid) {
    // Old links targeted this page with a subscribe instance id : send them to the instance front page.
    $subscribeid = optional_param('id', 0, PARAM_INT);
    $params = ($subscribeid) ? ['id' => $subscribeid] : [];
    redirect(new moogwai_url('/app/subscribe/view.php', $params));
}

$context = context_app::instance('subscribe');
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('subscriptions', 'app_subscribe'));
$url = new moogwai_url('/app/subscribe/subscribe.php', ['offer' => $offerid]);
$PAGE->set_url($url);

if (isloggedin() && !isguestuser()) {
    $redirecturl = new moogwai_url('/app/subscribe/mysubscriptions.php');
    redirect($redirecturl);
}

// Only available offers of enabled plans can be displayed.
$sql = "SELECT o.id
          FROM {app_subscribe_offer} o
          JOIN {app_subscribe_plan} p ON p.id = o.planid
         WHERE o.id = ? AND o.deleted = 0 AND o.available = 1 AND p.deleted = 0 AND p.enabled = 1";
if (!$DB->record_exists_sql($sql, [$offerid])) {
    throw new moogwai_backoffice\exceptions\MoogwaiException('invalidrecord', 'error', '', 'app_subscribe_offer');
}
$offer = Offer::instance($offerid, false);
$renderer = $PAGE->get_renderer('app_subscribe');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'app_subscribe'));

echo $renderer->render($offer);

echo $OUTPUT->footer();
