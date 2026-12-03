<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\context\context_system;
use moogwai_backoffice\exceptions\CodingException;
use app_subscribe\OfferItem;
use app_subscribe\Offer;
use moogwai_backoffice\utilities\text;
use moogwai_filter\manager as filter_manager;
use moogwai_backoffice\output\inplace_editable;
use app_subscribe\context\context_plan;
use app_subscribe\context\context_offer;


/**
 * phpcs:disable moogwai.Commenting.ValidTags.Invalid
 */

/**
 * This is part of the dual release distribution system.
 * Tells wether a feature is supported or not. Gives back the
 * implementation path where to fetch resources.
 * @param string $feature a feature key to be tested.
 */
function app_subscribe_supports_feature($feature = null, bool $getsupported = false) {
    static $supports;

    if (!isset($supports)) {
        $supports = [
            'pro' => [
                'emulate' => ['community'],
            ],
            'community' => [
            ],
        ];
    }

    if (!empty($getsupported)) {
        return $supports;
    }

    if (empty($feature)) {
        throw new CodingException('<modname>_supports_feature() needs a non empty feature.');
    }

    [$feat, $subfeat] = explode('/', $feature);

    // Community prevails.
    if (array_key_exists($feat, $supports['community'])) {
        if (in_array($subfeat, $supports['community'][$feat])) {
            return 'community';
        }
    }

    if (array_key_exists($feat, $supports['pro'])) {
        if (in_array($subfeat, $supports['pro'][$feat])) {
            return 'pro';
        }
    }

    // Unkown feature.
    return false;
}


/**
 * Standard pluginfile
 * @param object $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
 */
function app_subscribe_pluginfile($context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;

    $areas = app_subscribe_get_file_areas();

    // Filearea must contain a real area.
    if (!isset($areas[$filearea])) {
        return false;
    }

    // Description files are stored in the plan (resp. offer) own context.
    $expectedlevels = [
        'plandescription' => CONTEXT_APP_SUBSCRIBE_PLAN,
        'offerdescription' => CONTEXT_APP_SUBSCRIBE_OFFER,
    ];
    if ($context->contextlevel != $expectedlevels[$filearea]) {
        return false;
    }

    $itemid = (int)array_shift($args);
    if ($itemid != $context->instanceid) {
        return false;
    }

    if (!$DB->record_exists($areas[$filearea], ['id' => $itemid, 'deleted' => 0])) {
        return false;
    }

    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = "/$context->id/app_subscribe/$filearea/$itemid/$relativepath";

    if (!$file = $fs->get_file_by_hash(sha1($fullpath))) {
        return false;
    }
    if ($file->is_directory()) {
        return false;
    }

    // Finally send the file.
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * maps back all used fileareas to the table where the
 * item entity resides
 */
function app_subscribe_get_file_areas() {
    return [
        'plandescription' => 'app_subscribe_plan',
        'offerdescription' => 'app_subscribe_offer',
    ];
}

/**
 * Formats a (possibly multilang) short text for display, invoking the multilang filter directly
 * (string filters configuration is not reliable for this). Same as backoffice_renderer::format_name().
 * @param string $text
 * @param object $context
 * @return string
 */
function app_subscribe_format_name($text, $context) {
    $mlfilter = new \moogwai_filter_multilangenhanced\filter($context, []);
    return clean_text($mlfilter->filter((string) $text));
}

/**
 * In place editing callback : offer names and offer item values (the plan matrix).
 * @param string $itemtype
 * @param string $itemid
 * @param mixed $newvalue
 */
function app_subscribe_inplace_editable($itemtype, $itemid, $newvalue) {
    global $DB, $OUTPUT;

    $filtermanager = filter_manager::instance();
    $return = null;

    static $pixiconok;
    static $pixiconnonok;

    if (is_null($pixiconok)) {
        $pixiconok = $OUTPUT->pix_icon('i/valid', get_string('yes'), 'core');
        $pixiconnonok = $OUTPUT->pix_icon('i/invalid', get_string('no'), 'core');
    }

    switch($itemtype) {
        case 'offername': {
            $offer = Offer::instance($itemid, true);
            require_capability('app/subscribe:manageplan', context_plan::instance($offer->planid));
            $newvalue = clean_param($newvalue, PARAM_RAW_TRIMMED);
            $offer->name = $newvalue;
            $offer->timemodified = time();
            $offer->save();
            $newvaluedisplay = app_subscribe_format_name($newvalue, $offer->get_context());
            $return = new inplace_editable('app_subscribe', 'offername', $itemid, true,
            $newvaluedisplay, $newvalue, get_string('edit'), get_string('edit'));
            break;
        }

        case 'offeritemvalue': {
            if (text::strpos($itemid, ',') !== false) {
                // OfferItem not yet registered for this (offer, planitem) pair of the matrix.
                list($offerid, $planitemid) = array_map('intval', explode(',', $itemid));
                // The plan item and the offer must belong to the same plan.
                $sql = "SELECT pi.id
                          FROM {app_subscribe_plan_item} pi
                          JOIN {app_subscribe_offer} o ON o.planid = pi.planid
                         WHERE pi.id = ? AND o.id = ? AND pi.deleted = 0 AND o.deleted = 0";
                if (!$DB->record_exists_sql($sql, [$planitemid, $offerid])) {
                    throw new \moogwai_backoffice\exceptions\MoogwaiException('invalidrecord', 'error');
                }
                // The page may be stale : reuse the record if it was created meanwhile.
                $params = ['offerid' => $offerid, 'planitemid' => $planitemid, 'deleted' => 0];
                if ($existingid = $DB->get_field('app_subscribe_offer_item', 'id', $params)) {
                    $offeritem = OfferItem::instance($existingid, true);
                } else {
                    $offeritem = OfferItem::instance(0, true);
                    $offeritem->planitemid = $planitemid;
                    $offeritem->offerid = $offerid;
                }
            } else {
                $offeritem = OfferItem::instance((int) $itemid, true);
            }

            $offer = $offeritem->get_offer();
            require_capability('app/subscribe:manageplan', context_plan::instance($offer->planid));

            $offeritem->timemodified = time();
            $valuetype = $offeritem->get_planitem()->itemvaluetype;

            switch($valuetype) {
                case 'int':
                case 'bool': {
                    $newvalue = clean_param($newvalue, PARAM_INT);
                    $offeritem->intvalue = $newvalue;
                    $newvaluedisplay = $newvalue;
                    if ($valuetype == 'bool') {
                        $newvaluedisplay = ($newvalue) ? $pixiconok : $pixiconnonok;
                    }
                    break;
                }
                case 'float': {
                    $newvalue = round((float) unformat_float($newvalue), 2); // Localised input, 2 decimals.
                    $offeritem->floatvalue = $newvalue;
                    $newvaluedisplay = format_float($newvalue, 2);
                    break;
                }
                default: {
                    // 'string' value type.
                    $newvalue = text::substr(clean_param($newvalue, PARAM_RAW_TRIMMED), 0, 64); // Column size.
                    $offeritem->stringvalue = $newvalue;
                    $newvaluedisplay = app_subscribe_format_name($newvalue, $offer->get_context());
                    break;
                }
            }
            // Insert (first edit of an offer/planitem pair) or update.
            $itemid = $offeritem->save();
            // Seat holders of the offer read the new value.
            \app_subscribe\entitlements::purge_all();

            $return = new inplace_editable('app_subscribe', 'offeritemvalue', $itemid, true,
            $newvaluedisplay, $newvalue, get_string('edit'), get_string('edit'));
            if ($valuetype == 'bool') {
                $options = [
                    0 => get_string('no'),
                    1 => get_string('yes'),
                ];
                $return->set_type_select($options);
            }

            break;
        }
    }

    return $return;
}
