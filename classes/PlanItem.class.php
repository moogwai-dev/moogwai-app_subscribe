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
            $this->record->planid = 0; // Should be set by caller.
            $this->record->shortname = '';
            $this->record->name = get_string('newplanitem', 'app_subscribe');
            $this->record->itemtype = 'feature';
            $this->record->itemvaluetype = 'bool';
            $this->record->ordering = 0;
            $this->record->deleted = 0;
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

        if (empty($idorrecord)) {
            // New unsaved objects are never cached.
            return new PlanItem(0, $light, $caller);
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
    public function load($caller = null) {
        if ($caller instanceof Plan) {
            $this->plan = $caller;
        }
        $this->islight = false;
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool light
     */
    public static function get_instances($filter, $light = false, $order = 'ordering', $fields = '*', $limitfrom = 0, $limitnum = '', $caller = null) {
        $filter['deleted'] = 0;
        return parent::_get_instances(self::$table, $filter, $light, $order, $fields, $limitfrom, $limitnum, $caller);
    }

    /**
     * Count non deleted instances
     * @param array $filter
     */
    public static function count_instances($filter) {
        $filter['deleted'] = 0;
        return parent::_count_instances(self::$table, $filter);
    }

    /**
     * Exports for rendering
     * @param renderer_base $renderer
     */
    public function export_for_template(renderer_base $renderer) {

        // Work on a copy : never alter the DB record.
        $template = clone($this->record);
        $filtermanager = filter_manager::instance();
        $context = get_system_context();
        $template->name = $filtermanager->filter_string($template->name, $context);

        return $template;
    }

    /**
     * Delete this instance (and all related things).
     */
    /**
     * Duplicates the plan item, optionally into another plan.
     *
     * Offer values (offer items) are NOT duplicated : they belong to the offers of the source plan.
     * In the target plan, the item gets the default (empty) value in each offer until edited.
     *
     * @param array|null $params fields to override in the copy (typically ['planid' => $targetplanid]).
     * @return PlanItem the new plan item.
     */
    public function duplicate($params = null) {
        global $DB;

        $newrec = clone($this->record);
        unset($newrec->id);

        if (!empty($params)) {
            foreach ($params as $key => $value) {
                $newrec->$key = $value;
            }
        }

        $sameplan = ($newrec->planid == $this->record->planid);
        if ($sameplan) {
            // Same plan : make the name distinguishable.
            $newrec->name .= ' ('.get_string('copy').')';
        }

        // Shortname is the functional key of the item (see xlib.php) : keep it unique in the target plan.
        $baseshortname = $newrec->shortname;
        $i = 1;
        $select = 'planid = ? AND shortname = ? AND deleted = 0';
        while ($DB->record_exists_select(self::$table, $select, [$newrec->planid, $newrec->shortname])) {
            $i++;
            $newrec->shortname = $baseshortname.'_'.$i;
        }

        $maxordering = $DB->get_field_sql('SELECT MAX(ordering) FROM {'.self::$table.'} WHERE planid = ? AND deleted = 0',
            [$newrec->planid]);
        $newrec->ordering = (int) $maxordering + 1;
        $newrec->deleted = 0;
        $newrec->timecreated = time();
        $newrec->timemodified = time();

        $newid = $DB->insert_record(self::$table, $newrec);

        return self::instance($newid, true);
    }

    public function delete() {
        $offeritems = OfferItem::get_instances(['planitemid' => $this->id], true);
        if ($offeritems) {
            foreach ($offeritems as $oi) {
                $oi->delete();
            }
        }

        parent::_delete();
    }
}