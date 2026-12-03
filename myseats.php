<?php
// This file is part of Moogwai - private project

/**
 * Seats bought by the current user : post-attribution of unassigned seats, release of assigned ones.
 *
 * @package     app_subscribe
 */
require('../../config.php');

use moogwai_backoffice\core\context\context_app;
use moogwai_backoffice\utilities\html_table;
use moogwai_backoffice\utilities\html_writer;
use moogwai_backoffice\exceptions\MoogwaiException;
use moogwai_backoffice\core\output\notification;
use moogwai_backoffice\utilities\text;
use app_subscribe\seat_manager;
use app_subscribe\context\context_plan;

require_login();

$what = optional_param('what', '', PARAM_ALPHA);
$seatid = optional_param('seatid', 0, PARAM_INT);

$url = new moogwai_url('/app/subscribe/myseats.php');
$context = context_app::instance('subscribe');

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('myseats', 'app_subscribe'));
$PAGE->set_heading(get_string('myseats', 'app_subscribe'));

/**
 * Loads a seat the current user can manage (owner, or subscriptions manager of the plan).
 * @param int $seatid
 * @return object
 */
function app_subscribe_myseats_get_seat(int $seatid) {
    global $DB, $USER;

    $seat = $DB->get_record('app_subscribe_subscription', ['id' => $seatid, 'deleted' => 0], '*', MUST_EXIST);
    if ($seat->ownerid != $USER->id) {
        require_capability('app/subscribe:managesubscriptions', context_plan::instance($seat->planid));
    }
    return $seat;
}

if ($what == 'assign' && $seatid) {
    require_sesskey();
    $seat = app_subscribe_myseats_get_seat($seatid);
    $who = trim(required_param('who', PARAM_RAW_TRIMMED));
    $user = $DB->get_record('user', ['username' => text::strtolower($who), 'deleted' => 0]);
    if (!$user) {
        $users = $DB->get_records('user', ['email' => $who, 'deleted' => 0], 'id', 'id', 0, 2);
        $user = (count($users) == 1) ? reset($users) : null;
    }
    if (!$user) {
        redirect($url, get_string('errorseatusernotfound', 'app_subscribe', s($who)), null,
            notification::NOTIFY_ERROR);
    }
    try {
        seat_manager::assign_seat($seat->id, $user->id);
        redirect($url, get_string('seatassigned', 'app_subscribe'), null,
            notification::NOTIFY_SUCCESS);
    } catch (MoogwaiException $e) {
        redirect($url, $e->getMessage(), null, notification::NOTIFY_ERROR);
    }
}

if ($what == 'release' && $seatid) {
    $seat = app_subscribe_myseats_get_seat($seatid);
    if (optional_param('confirm', 0, PARAM_BOOL)) {
        require_sesskey();
        seat_manager::release_seat($seat->id);
        redirect($url, get_string('seatreleased', 'app_subscribe'), null,
            notification::NOTIFY_SUCCESS);
    }
    $beneficiary = $DB->get_record('user', ['id' => $seat->userid], 'id, firstname, lastname');
    $name = $beneficiary ? $beneficiary->firstname.' '.$beneficiary->lastname : $seat->userid;
    $confirmurl = new moogwai_url($url, ['what' => 'release', 'seatid' => $seat->id, 'confirm' => 1, 'sesskey' => sesskey()]);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmreleaseseat', 'app_subscribe', s($name)), $confirmurl, $url);
    echo $OUTPUT->footer();
    die;
}

// Seats owned by the user, live first.
$sql = "
    SELECT
        s.*,
        o.name AS offername,
        p.name AS planname
    FROM
        {app_subscribe_subscription} s
    JOIN
        {app_subscribe_offer} o ON o.id = s.offerid
    JOIN
        {app_subscribe_plan} p ON p.id = s.planid
    WHERE
        s.ownerid = :ownerid AND
        s.deleted = 0
    ORDER BY
        p.ordering, o.ordering, s.timeend DESC, s.id
";
$seats = $DB->get_records_sql($sql, ['ownerid' => $USER->id]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('myseats', 'app_subscribe'));

if (empty($seats)) {
    echo $OUTPUT->notification(get_string('noseats', 'app_subscribe'));
    echo $OUTPUT->footer();
    die;
}

echo html_writer::tag('p', get_string('myseats_help', 'app_subscribe'));

$now = time();
$table = new html_table();
$table->width = '95%';
$table->head = [
    get_string('plan', 'app_subscribe'),
    get_string('offer', 'app_subscribe'),
    get_string('enddate', 'app_subscribe'),
    get_string('beneficiary', 'app_subscribe'),
    '',
];

foreach ($seats as $seat) {
    $live = empty($seat->timeend) || $seat->timeend > $now;
    $end = $seat->timeend ? userdate($seat->timeend) : '-';
    if (!$live) {
        $end .= ' ('.get_string('expired', 'app_subscribe').')';
    }

    if ($seat->userid) {
        $beneficiary = $DB->get_record('user', ['id' => $seat->userid], 'id, firstname, lastname, email');
        $cell = $beneficiary ? s($beneficiary->firstname.' '.$beneficiary->lastname).' &lt;'.s($beneficiary->email).'&gt;' : '?';
        $action = '';
        if ($live) {
            $releaseurl = new moogwai_url($url, ['what' => 'release', 'seatid' => $seat->id]);
            $action = html_writer::link($releaseurl, get_string('releaseseat', 'app_subscribe'));
        }
    } else {
        $cell = html_writer::tag('em', get_string('unassignedseat', 'app_subscribe'));
        $action = '';
        if ($live) {
            $form = html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out_omit_querystring(),
                'class' => 'form-inline']);
            $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'what', 'value' => 'assign']);
            $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'seatid', 'value' => $seat->id]);
            $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
            $form .= html_writer::empty_tag('input', ['type' => 'text', 'name' => 'who', 'size' => 30,
                'class' => 'form-control', 'placeholder' => get_string('seatwho', 'app_subscribe')]);
            $form .= ' '.html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-secondary',
                'value' => get_string('assignseat', 'app_subscribe')]);
            $form .= html_writer::end_tag('form');
            $action = $form;
        }
    }

    $table->add([
        format_string($seat->planname),
        format_string($seat->offername),
        $end,
        $cell,
        $action,
    ]);
}

echo html_writer::table($table);
echo $OUTPUT->footer();
