<?php
// This file is part of Moogwai - private project

/**
 * A single item of a subscription plan.
 *
 * @package     app_subscribe */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die;

use moogwai_backoffice\core\context\context_system;
use moogwai_backoffice\core\output\templatable;
use moogwai_filter\manager as filter_manager;
use moogwai_backoffice\core\output\renderer_base;

/**
 * A subscription instance where an owner can propose several subscription plans to his services.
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
class PlanItem extends DBObject {

    /** @var DB table (for DBObject) */
    static $table = 'app_subscribe_plan_item';

    /** @var the parent plan */
    public $plan;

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
            $this->record->planid = // Should be set;
            $this->record->shortname = '';
            $this->record->name = get_string('newplan', 'app_subscribe');
            $this->record->itemtype = 'feature';
            $this->record->itemvaluetype = 'bool';
        }
    }

    /**
     * Get a single instance
     * @param int $idorrecord
     * @param bool $light lightweight version ?
     * @param Plan $caller a parent object to set
     */
    public static function instance($idorrecord, $light = false, ?Plan $caller = null) {
        static $PLANITEMS = [];

        if (is_object($idorrecord)) {
            $idorrecord = $idorrecord->id;
        }

        if (array_key_exists($idorrecord, $PLANITEMS)) {
            if ($light == false && $PLANITEMS[$idorrecord]->islight == true) {
                $PLANITEMS[$idorrecord]->load($caller);
            }
            return $PLANITEMS[$idorrecord];
        }

        // A new object in memory.
        $PLANITEMS[$idorrecord] = new PlanItem($idorrecord, $light, $caller);
        return $PLANITEMS[$idorrecord];
    }

    /**
     * Hydrates a light object
     */
    public function load() {
        if ($this->islight) {
            $this->offers = Offer::get_instances(['planid' => $this->record->id], true, 'id', '*', 0, '', $this->plan);
        }
        $this->islight = false;
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool light
     */
    public static function get_instances($filter, $light = false, $order = '', $fields = '*', $limitfrom = 0, $limitnum = '', $caller = null) {
        return parent::_get_instances(self::$table, $filter, $light, $order, $fields, $limitfrom, $limitnum, $caller);
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool $light
     */
    public static function count_instances($filter, $light = false) {
        return parent::_count_instances(self::$table, $filter, $light);
    }

    /**
     * Exports for rendering
     * @param renderer_base $renderer
     */
    public function export_for_template(renderer_base $renderer) {

        $template = $this->record;
        $filtermanager = filter_manager::instance();
        $context = get_system_context();
        $template->name = $filtermanager->filter_string($template->name, $context);

        $level = 0;
        if (!empty($this->plans)) {
            $template->hasplans = true;
            foreach ($this->plans as $plan) {
                $plantpl = $plan->export_for_template($renderer);
                $plantpl->level = $level;
                $plantpl->displevel = $level + 2;
                $template->categories[] = $plantpl;
            }
        }

        return $template;
    }

    /**
     * Delete this instance (and all related things).
     */
    public function delete() {
        $offeritems = OfferItem::get_instances(['planitemid' => $this->id], $light = true);
        if ($offeritems) {
            foreach ($offeritems as $oi) {
                $oi->delete();
            }
        }

        parent::_delete();
    }
}