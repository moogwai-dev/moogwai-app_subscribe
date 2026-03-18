<?php
// This file is part of Moogwai - private project

/**
 * An offer item give the single value for an item in an offer.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die;

use moogwai_backoffice\core\context\context_system;
use moogwai_backoffice\core\output\templatable;
use moogwai_filter\manager as filter_manager;
use moogwai_backoffice\core\output\renderer_base;

/**
 * A subscription offer is a single option of a suubscription plan.
 *
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.ExcessivePublicCount)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.TooManyMethods)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class OfferItem extends DBObject {

    /** @var DB table (for DBObject) */
    static $table = 'app_subscribe_offer_item';

    /** @var the planitem this instance represents in the offer  */
    protected $planitem;

    /** @var the offer */
    protected $offer;

    /**
     * Constructor
     * @param mixed $idorrecord
     * @param bool $light lightweight object (without categories) if true.
     */
    protected function __construct($idorrecord, $light = false, $caller = null) {
        global $DB;

        parent::__construct($idorrecord, self::$table);

        if ($idorrecord) {

            if ($light) {
                // This builds a lightweight proxy of the Store, without products nor facilities.
                $this->islight = true;
                return;
            }

            $this->load($caller);
        } else {
            // Initiate empty fields.
            $this->record->id = 0;
            $this->record->planitemid = 0;
            $this->record->offerid = 0;
            $this->record->intvalue = 0;
            $this->record->stringvalue = '';
            $this->record->floatvalue = 0;
            $this->record->timemodified = 0;
        }
    }

    /**
     * Get a single instance
     * @param int $id
     * @param Offer $caller a parent object to set
     */
    public static function instance($idorrecord, $light, ?Offer $caller = null) {
        static $OFFERITEMS = [];

        if (is_object($idorrecord)) {
            $idorrecord = $idorrecord->id;
        }

        if (array_key_exists($idorrecord, $OFFERITEMS)) {
            if ($light == false && $OFFERITEMS[$idorrecord]->islight == true) {
                $OFFERITEMS[$idorrecord]->load($caller);
            }
            return $OFFERITEMS[$idorrecord];
        }

        // A new object in memory.
        $OFFERITEMS[$idorrecord] = new OfferItem($idorrecord, $light, $caller);
        return $OFFERITEMS[$idorrecord];
    }

    /**
     * Hydrates a light object
     * @param Offer $caller a parent object to set
     */
    public function load(Offer $caller = null) {

        if ($caller) {
            $this->offer = $caller;
        } else {
            $this->offer = Offer::instance($this->record->offerid, true);
        }
        $this->planitem = PlanItem::instance($this->record->planitemid, true);

        $this->islight = false;
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool $light
     */
    public static function get_instances($filter, $light, $order = '', $fields = '*', $limitfrom = 0, $limitnum = '', $caller = null) {
        return parent::_get_instances(self::$table, $filter, $light, $order, $fields, $limitfrom, $limitnum, $caller);
    }

    public function get_value() {
        global $OUTPUT;

        if (in_array($this->planitem->itemvaluetype, ['int', 'bool'])) {
            $value = $this->intvalue;
        } else if ($this->planitem->itemvaluetype == 'float') {
            $value = $this->floatvalue;
        } else {
            $value = $this->stringvalue;
        }
        return $value;
    }

    public function get_planitem() {
        if ($this->islight) {
            $this->load();
        }
        return $this->planitem;
    }

    public function get_offer() {
        if ($this->islight) {
            $this->load();
        }
        return $this->offer;
    }

    /**
     * Exports for rendering
     * @param renderer_base $renderer
     */
    public function export_for_template(renderer_base $renderer) {
        global $OUTPUT;

        static $pixiconok;
        static $pixiconnonok;

        if (is_null($pixiconok)) {
            $pixiconok = $OUTPUT->pix_icon('i/valid', get_string('yes'), 'core');
            $pixiconnonok = $OUTPUT->pix_icon('i/invalid', get_string('no'), 'core');
        }

        $template = $this->record;

        if ($this->planitem->itemvaluetype == 'bool') {
            $template->value = ($this->get_value()) ? $pixiconok : $pixiconnonok ;
        } else {
            $template->value = $this->get_value();
        }

        $template->timemodified = userdate($this->timemodified);

        return $template;
    }

    /**
     * Delete this instance (and all related things).
     */
    public function delete() {
        parent::_delete();
    }
}