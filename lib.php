<?php
// This file is part of Moogwai - private project

/**
 * @package     app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\context\context_system;
use app_subscribe\OfferItem;
use app_subscribe\Offer;
use moogwai_backoffice\utilities\text;
use moogwai_filter\manager as filter_manager;
use moogwai_backoffice\output\inplace_editable;


/**
 * phpcs:disable moogwai.Commenting.ValidTags.Invalid
 */

/**
 * This is part of the dual release distribution system.
 * Tells wether a feature is supported or not. Gives back the
 * implementation path where to fetch resources.
 * @param string $feature a feature key to be tested.
 */
function app_subscribe_supports_feature($feature = null) {
    static $supports;

    if (!during_initial_install()) {
        $config = get_config('app_subscribe');
    }

    if (!isset($supports)) {
        $supports = [
            'pro' => [
            ],
            'community' => [
            ],
        ];
    }

    // Check existance of the 'pro' dir in plugin.
    if (is_dir(__DIR__.'/pro')) {
        if ($feature == 'emulate/community') {
            return 'pro';
        }
        if (empty($config->emulatecommunity)) {
            $versionkey = 'pro';
        } else {
            $versionkey = 'community';
        }
    } else {
        $versionkey = 'community';
    }

    if (empty($feature)) {
        // Just return version.
        return $versionkey;
    }

    list($feat, $subfeat) = explode('/', $feature);

    if (!array_key_exists($feat, $supports[$versionkey])) {
        return false;
    }

    if (!in_array($subfeat, $supports[$versionkey][$feat])) {
        return false;
    }

    return $versionkey;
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

    if ($context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }

    $areas = app_subscribe_get_file_areas();

    // Filearea must contain a real area.
    if (!isset($areas[$filearea])) {
        return false;
    }

    $itemid = (int)array_shift($args);

    if ($filearea != 'subscribelogo') {
        if (!$DB->get_record($areas[$filearea], ['id' => $itemid])) {
            return false;
        }
    }

    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = "/$context->id/app_subscribe/$filearea/$itemid/$relativepath";

    if (!$file = $fs->get_file_by_hash(sha1($fullpath))) {
        // Try getting an old file when subscribe was a block.

        $filerec = new Stdclass;
        $filerec->contextid = $context->id;
        $filerec->component = 'app_subscribe';
        $filerec->filearea = $filearea;
        $filerec->itemid = $itemid;
        $filerec->filepath = str_replace('//', '/', '/'.dirname($relativepath).'/');
        $filerec->filename = basename($relativepath);

        $file = $fs->create_file_from_storedfile($filerec, $oldfile);
    } else {
        if ($file->is_directory()) {
            return false;
        }
    }

    // Finally send the file.
    $forcedownload = true;
    send_stored_file($file, 0, 0, $forcedownload, $options); // Download MUST be forced - security!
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

function app_subscribe_role_archetypes() {
    $archetypes = [
        'subscriptionmanager' => 'subscriptionmanager',
    ];

    return $archetypes;
}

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
            $offer->name = $newvalue;
            $offer->save();
            $newvaluedisplay = $filtermanager->filter_string($newvalue, $offer->get_context());
            $return = new inplace_editable('app_subscribe', 'offername', $itemid, true,
            $newvaluedisplay, $newvalue, '', get_string('edit'));
            break;
        }

        case 'offeritemvalue': {
            if (text::strpos($itemid, ',') !== false) {
                // OfferItem not yet registered
                list($offerid, $planitemid) = explode(',', $itemid);
                $offeritem = OfferItem::instance(0, true);
                $offeritem->planitemid = $planitemid;
                $offeritem->offerid = $offerid;
            } else {
                $offeritem = OfferItem::instance($itemid, true);
            }
            $offeritem->timemodified = time();

            $valuetype = $offeritem->get_planitem()->itemvaluetype;

            switch($valuetype) {
                case 'int':
                case 'bool': {
                    $DB->set_field('app_subscribe_offer_item', 'intvalue', $newvalue, ['id' => $itemid]);
                    $newvaluedisplay = $newvalue;
                    if ($valuetype == 'bool') {
                        $newvaluedisplay = ($newvalue) ? $pixiconok : $pixiconnook ;
                    }
                    break;
                }
                case 'float': {
                    $newvaluedisplay = $newvalue;
                    $DB->set_field('app_subscribe_offer_item', 'floatvalue', $newvalue, ['id' => $itemid]);
                    break;
                }
                case 'text': {
                    $DB->set_field('app_subscribe_offer_item', 'textvalue', $newvalue, ['id' => $itemid]);
                    $newvaluedisplay = $filtermanager->filter_string($newvalue, $offeritem->get_offer()->get_context());
                    break;
                }
            }
            $return = new inplace_editable('app_subscribe', 'offeritemvalue', $itemid, true,
            $newvaluedisplay, $newvalue, '', get_string('edit'));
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

/**
 * Standard My Widget
 */
function app_subscribe_my_widget() {
    global $OUTPUT;

    $template = new StdClass;
    $template->mysubscriptionsurl = new moogwai_url('/app/subscribe/mysubscriptions.php');
    return $OUTPUT->render_from_template('app_subscribe/my', $template);
}