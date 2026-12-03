<?php
// This file is part of Moogwai - private project

/**
 * A single subscribe service instance.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die;

use moogwai_backoffice\core\context\context_app;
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
class Subscribe extends DBObject {

    /** @var DB table (for DBObject) */
    static $table = 'app_subscribe';

    /** @var an array of plans */
    public $plans;

    /**
     * Constructor
     * @param mixed $idorrecord
     * @param bool $light lightweight object (without categories) if true.
     */
    protected function __construct($idorrecord, $light = false) {
        global $DB;

        parent::__construct($idorrecord, self::$table);

        if ($idorrecord) {

            if ($light) {
                // This builds a lightweight proxy of the Store, without products nor facilities.
                $this->islight = true;
                return;
            }

            $this->load();
        } else {
            // Initiate empty fields.
            $this->record->id = 0;
            $this->record->name = get_string('newinstance', 'app_subscribe');
            $this->record->ownerid = 0;
            $this->record->shopid = 0;
            $this->record->ordering = 0;
            $this->record->appcomponent = '';
            $this->record->autoassignbuyer = 1;
            $this->record->deleted = 0;
        }
    }

    /**
     * Get a single instance of subscribe service
     * @param int $id
     * @param object $caller Ignored.
     */
    public static function instance($idorrecord, $light = true, $caller = null) {
        static $SUBSCRIBES = [];

        if (is_object($idorrecord)) {
            $idorrecord = $idorrecord->id;
        }

        if (empty($idorrecord)) {
            // New unsaved objects are never cached.
            return new Subscribe(0, $light);
        }

        if (array_key_exists($idorrecord, $SUBSCRIBES)) {
            if ($light == false && $SUBSCRIBES[$idorrecord]->islight == true) {
                $SUBSCRIBES[$idorrecord]->load();
            }
            return $SUBSCRIBES[$idorrecord];
        }

        // A new object in memory.
        $SUBSCRIBES[$idorrecord] = new Subscribe($idorrecord, $light);
        return $SUBSCRIBES[$idorrecord];
    }

    /**
     * Hydrates a lightweight object
     */
    public function load() {
        if ($this->islight) {
            $this->plans = Plan::get_instances(['subscribeid' => $this->record->id], false, 'id', '*', 0, '', $this);
        }
        $this->islight = false;
    }

    /**
     * Get subscribe instances.
     */
    public static function get_instances($filter, $light = false, $order = 'ordering') {
        // Always exclude soft-deleted instances.
        $filter['deleted'] = 0;
        return parent::_get_instances(self::$table, $filter, $light, $order);
    }

    /**
     * Soft deletes the subscribe instance and all its plans.
     */
    public function delete() {
        $plans = Plan::get_instances(['subscribeid' => $this->record->id], true);
        foreach ($plans as $plan) {
            $plan->delete();
        }
        parent::_delete();
    }

    /**
     * Exports for rendering.
     */
    public function export_for_template(renderer_base $renderer) {
        $template = clone($this->record);

        if (!empty($this->plans)) {
            $template->hasplans = true;
            foreach ($this->plans as $plan) {
                $plantpl = $plan->export_for_template($renderer);
                $template->plans[] = $plantpl;
            }
        }

        return $template;
    }
}