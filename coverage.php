<?php
// This file is part of Moogwai - private project

/**
 * Coverage report between the app manifest (technical side) and the plans and offers (commercial side).
 *
 * Diagnostic tool, not a synchronisation : the commercial design may precede the technical one.
 * It also lets import the declared features missing in a plan as plan items.
 *
 * @package     app_subscribe
 */
require('../../config.php');

use app_subscribe\app_binding;
use app_subscribe\context\context_subscribe;
use moogwai_backoffice\utilities\html_table;
use moogwai_backoffice\utilities\html_writer;
use moogwai_backoffice\utilities\text;
use moogwai_backoffice\exceptions\MoogwaiException;
use app_subscribe\context\context_plan;

$subscribeid = required_param('subscribeid', PARAM_INT);
$what = optional_param('what', '', PARAM_ALPHA);

$subscribe = $DB->get_record('app_subscribe', ['id' => $subscribeid, 'deleted' => 0], '*', MUST_EXIST);

require_login();
$context = context_subscribe::instance($subscribeid);
require_capability('app/subscribe:manageplan', $context);

$url = new moogwai_url('/app/subscribe/coverage.php', ['subscribeid' => $subscribeid]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('coverage', 'app_subscribe'));
$PAGE->set_heading(get_string('pluginname', 'app_subscribe'));
$PAGE->breadcrumb->add(get_string('pluginname', 'app_subscribe'), new moogwai_url('/app/subscribe/index.php'));
$PAGE->breadcrumb->add(get_string('plans', 'app_subscribe'), new moogwai_url('/app/subscribe/plans.php',
    ['subscribeid' => $subscribeid]));
$PAGE->breadcrumb->add(get_string('coverage', 'app_subscribe'));

$binding = app_binding::for_subscribe($subscribe);

$plans = $DB->get_records('app_subscribe_plan', ['subscribeid' => $subscribeid, 'deleted' => 0], 'ordering');

// Import of the declared features missing in a plan.
if ($what == 'import' && $binding) {
    require_sesskey();
    $planid = required_param('planid', PARAM_INT);
    if (!array_key_exists($planid, $plans)) {
        throw new MoogwaiException('invalidrecord', 'error');
    }
    require_capability('app/subscribe:manageplan', context_plan::instance($planid));
    $existing = $DB->get_records_menu('app_subscribe_plan_item', ['planid' => $planid, 'deleted' => 0], '', 'id, shortname');
    $ordering = (int) $DB->get_field('app_subscribe_plan_item', 'MAX(ordering)', ['planid' => $planid]);
    $now = time();
    $imported = 0;
    foreach ($binding->get_features() as $feature) {
        if (in_array($feature->key, $existing)) {
            continue;
        }
        $item = new StdClass();
        $item->planid = $planid;
        $item->shortname = $feature->key;
        // Marketing will rework the public label.
        $item->name = ($feature->description !== '') ? text::substr($feature->description, 0, 255) : $feature->key;
        $item->itemtype = 'feature';
        $item->itemvaluetype = $feature->valuetype;
        $item->timecreated = $now;
        $item->timemodified = $now;
        $item->ordering = ++$ordering;
        $item->deleted = 0;
        $DB->insert_record('app_subscribe_plan_item', $item);
        $imported++;
    }
    redirect($url, get_string('featuresimported', 'app_subscribe', $imported));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('coverage', 'app_subscribe').' : '.format_string($subscribe->name));

if (!$binding) {
    echo $OUTPUT->notification(get_string('coveragenoapp', 'app_subscribe'));
    echo $OUTPUT->footer();
    die;
}

$appname = get_string_manager()->string_exists('pluginname', $binding->get_component()) ?
    get_string('pluginname', $binding->get_component()) : $binding->get_component();
echo html_writer::tag('p', get_string('coverageapp', 'app_subscribe', $appname.' ('.$binding->get_component().')'));

if (!$binding->has_manifest()) {
    echo $OUTPUT->notification(get_string('coveragenomanifest', 'app_subscribe', $binding->get_component()));
}

$features = $binding->get_features();

// Plan items of the instance, by key.
$sql = "
    SELECT
        pi.id, pi.shortname, pi.itemtype, pi.itemvaluetype, pi.planid
    FROM
        {app_subscribe_plan_item} pi,
        {app_subscribe_plan} p
    WHERE
        pi.planid = p.id AND
        p.subscribeid = :subscribeid AND
        p.deleted = 0 AND
        pi.deleted = 0
";
$planitems = $DB->get_records_sql($sql, ['subscribeid' => $subscribeid]);
$itemsbykey = [];
foreach ($planitems as $pi) {
    $itemsbykey[$pi->shortname][] = $pi;
}

$ok = $OUTPUT->pix_icon('i/valid', get_string('yes'), 'core');
$ko = $OUTPUT->pix_icon('i/invalid', get_string('no'), 'core');
$warn = $OUTPUT->pix_icon('i/warning', get_string('warning'), 'core');

// Features.
echo $OUTPUT->heading(get_string('coveragefeatures', 'app_subscribe'), 3);
$table = new html_table();
$table->width = '95%';
$table->head = [
    get_string('shortname', 'app_subscribe'),
    get_string('itemvaluetype', 'app_subscribe'),
    get_string('coveragedeclared', 'app_subscribe'),
    get_string('plans', 'app_subscribe'),
    get_string('status'),
];
$keys = array_unique(array_merge(array_keys($features), array_keys($itemsbykey)));
sort($keys);
foreach ($keys as $key) {
    $feature = $features[$key] ?? null;
    $items = $itemsbykey[$key] ?? [];
    $plannames = [];
    $typemismatch = false;
    $isservice = true;
    foreach ($items as $pi) {
        $planname = isset($plans[$pi->planid]) ? format_string($plans[$pi->planid]->name) : $pi->planid;
        $planlink = html_writer::link(new moogwai_url('/app/subscribe/planitems.php', ['planid' => $pi->planid]), $planname);
        $plannames[] = $planlink.' ('.$pi->itemvaluetype.')';
        if ($feature && $pi->itemvaluetype != $feature->valuetype) {
            $typemismatch = true;
        }
        if ($pi->itemtype != 'service') {
            $isservice = false;
        }
    }

    if ($feature && $items) {
        $status = $typemismatch ? $warn.' '.get_string('coveragetypemismatch', 'app_subscribe') :
            $ok.' '.get_string('coverageok', 'app_subscribe');
    } else if ($feature) {
        $status = $warn.' '.get_string('coveragenotsold', 'app_subscribe');
    } else if ($isservice) {
        $status = get_string('coverageservice', 'app_subscribe');
    } else {
        // The real commercial risk : sold but not implemented.
        $status = $ko.' '.get_string('coveragenotimplemented', 'app_subscribe');
    }

    $table->add([
        html_writer::tag('code', s($key)),
        $feature ? $feature->valuetype : '',
        $feature ? ($ok.' '.s($feature->description)) : '',
        implode('<br/>', $plannames),
        $status,
    ]);
}
echo html_writer::table($table);

// Import form.
if ($features && $plans) {
    $options = [];
    foreach ($plans as $plan) {
        $options[$plan->id] = format_string($plan->name);
    }
    $form = html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out_omit_querystring()]);
    $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'subscribeid', 'value' => $subscribeid]);
    $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'what', 'value' => 'import']);
    $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    $form .= get_string('importfeaturesinto', 'app_subscribe').' ';
    $form .= html_writer::select($options, 'planid', '', false);
    $form .= ' '.html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-secondary',
        'value' => get_string('importfeatures', 'app_subscribe')]);
    $form .= html_writer::end_tag('form');
    echo html_writer::div($form, 'app-subscribe-import');
}

// Roles.
echo $OUTPUT->heading(get_string('coverageroles', 'app_subscribe'), 3);
$offers = [];
if ($plans) {
    list($insql, $params) = $DB->get_in_or_equal(array_keys($plans));
    $offers = $DB->get_records_select('app_subscribe_offer', "planid $insql AND deleted = 0", $params, 'planid, ordering');
}
$offersbyrole = [];
foreach ($offers as $offer) {
    $offersbyrole[$offer->rolename][] = $offer;
}

$table = new html_table();
$table->width = '95%';
$table->head = [
    get_string('offerrole', 'app_subscribe'),
    get_string('coverageroleexists', 'app_subscribe'),
    get_string('coverageappcontext', 'app_subscribe'),
    get_string('offers', 'app_subscribe'),
];
$declaredroles = $binding->get_roles();
foreach ($declaredroles as $role) {
    $offerlinks = [];
    foreach ($offersbyrole[$role->shortname] ?? [] as $offer) {
        $offerlinks[] = html_writer::link(new moogwai_url('/app/subscribe/offers.php', ['planid' => $offer->planid]),
            format_string($offer->name));
    }
    $table->add([
        html_writer::tag('code', s($role->shortname)).($role->exists ? ' '.s($role->name) : ''),
        $role->exists ? $ok : $ko.' '.get_string('coveragerolemissing', 'app_subscribe'),
        $role->exists ? (in_array(CONTEXT_APP, $role->contextlevels) ? $ok :
            $warn.' '.get_string('coveragerolecontext', 'app_subscribe')) : '',
        implode('<br/>', $offerlinks),
    ]);
}
echo html_writer::table($table);

// Offers whose role is not declared by the app, or has no role.
$problems = [];
foreach ($offers as $offer) {
    $planname = format_string($plans[$offer->planid]->name);
    $offerlink = html_writer::link(new moogwai_url('/app/subscribe/offers.php', ['planid' => $offer->planid]),
        $planname.' / '.format_string($offer->name));
    if ($offer->rolename === '') {
        if ($declaredroles) {
            $problems[] = $warn.' '.$offerlink.' : '.get_string('coverageofferwithoutrole', 'app_subscribe');
        }
    } else if (!array_key_exists($offer->rolename, $declaredroles)) {
        $problems[] = $ko.' '.$offerlink.' : '.get_string('coverageofferroleundeclared', 'app_subscribe', s($offer->rolename));
    }
}
if ($problems) {
    echo $OUTPUT->heading(get_string('coverageoffers', 'app_subscribe'), 3);
    echo html_writer::alist($problems);
}

echo $OUTPUT->footer();
