<?php
// This file is part of Moogwai - private project

/**
 * the common base class for all subscribe objects.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die;

use moogwai_backoffice\core\context\context_system;
use moogwai_backoffice\core\output\templatable;
use moogwai_filter\manager as filter_manager;
use moogwai_backoffice\core\output\renderer_base;
use app_subscribe\context\context_offer;
use moogwai_backoffice\exceptions\MoogwaiException;

/**
 * A subscription is a single option currently subscribed by a user.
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
class Subscription extends DBObject {

    /** @var DB table (for DBObject) */
    static $table = 'app_subscribe_subscription';

    /** @var the plan of the current offer **/
    protected $plan;

    /** @var the offer that has been subscribed to **/
    protected $offer;

    /** @var the context **/
    protected $context;

    /**
     * Constructor
     * @param mixed $idorrecord
     * @param bool $light lightweight object (without categories) if true.
     */
    protected function __construct($idorrecord, $light = false, $caller = null) {
        global $DB;

        parent::__construct($idorrecord, self::$table);

        if ($idorrecord) {

            if (is_object($idorrecord)) {
                $this->context = context_offer::instance($idorrecord->id);
            } else {
                $this->context = context_offer::instance($idorrecord);
            }

            if ($light) {
                // This builds a lightweight proxy of the Store, without products nor facilities.
                $this->islight = true;
                return;
            }

            $this->load($caller);
        } else {
            // Initiate empty fields.
            $this->record->id = 0;
            $this->record->userid = 0;
            $this->record->planid = 0;
            $this->record->offerid = 0;
            $this->record->durationtime = 0; // in months.
            $this->record->timecreated = 0;
            $this->record->timemodified = 0;
            $this->record->admin_suspended = 0;
            $this->record->shopbillitemid = 0;
            $this->record->deleted = 0;
        }
    }

    public static function instance($idorrecord, $light, ?Plan $caller = null) {
        static $SUBSCRIPTIONS = [];

        if (is_object($idorrecord)) {
            $idorrecord = $idorrecord->id;
        }

        if (array_key_exists($idorrecord, $SUBSCRIPTIONS)) {
            if ($light == false && $SUBSCRIPTIONS[$idorrecord]->islight == true) {
                $SUBSCRIPTIONS[$idorrecord]->load($caller);
            }
            return $SUBSCRIPTIONS[$idorrecord];
        }

        // A new object in memory.
        $SUBSCRIPTIONS[$idorrecord] = new Subscription($idorrecord, $light, $caller);
        return $SUBSCRIPTIONS[$idorrecord];
    }

    /**
     * Get an instance for some user related to one plan.
     * @param int $planid a plan
     * @param int $userid a user
     * @param int $light
     */
    public static function instance_by_plan($planid, $userid, $light = false) {
        global $DB;

        if ($subscription = $DB->get_record(self::$table, ['planid' => $planid, 'userid'], 'id,planid,userid')) {
            return self::instance($subscription->id);
        }
        return null;
    }

    /**
     * Get some instances
     * @param array $filter
     * @param int $limitfrom
     * @param int $limitnum
     */
    public static function count_instances($filter, $limitfrom = 0, $limitnum = '') {
        return parent::_count_instances(self::$table, $filter, $limitfrom, $limitnum);
    }

    public function get_context() {
        return $this->context;
    }

    /**
     * Hydrates a light object.
     * @param Plan $caller a parent object to set.
     */
    public function load(Plan $caller = null) {

        if ($caller) {
            $this->plan = $caller;
        } else {
            $this->plan = Plan::instance($this->record->planid);
        }
        if ($this->islight) {
            $this->offer = Offer::instance($this->record->offerid);
        }

        $this->islight = false;
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool $light get lightweight instances.
     */
    public static function get_instances($filter, $light = false, $order = '', $fields = '*', $limitfrom = 0, $limitnum = '', $caller = null) {
        return parent::_get_instances(self::$table, $filter, $light, $order, $fields, $limitfrom, $limitnum, $caller);
    }

    /**
     * Export for rendering
     * @param renderer_base $renderer
     */
    public function export_for_template(renderer_base $renderer) {

        $template = $this->record;
        $filtermanager = filter_manager::instance();

        $template->name = $filtermanager->filter_string($this->name, $this->context);

        return $template;
    }

    /**
     * Delete this instance (and all related things).
     */
    public function delete($hard = false) {
        global $DB;

        // Delete subscription history.
        $DB->delete_records('app_subscribe_history', ['subscriptionid' => $this->id]);

        $context = context_offer::instance($this->offerid);
        $params = [
            'objectid' => $this->id,
            'context' => $context
        ];

        parent::_delete();

        $event = subscription_deleted::create($params);
        $event->add_record_snapshot($this->record);
        $event->trigger();
    }
}