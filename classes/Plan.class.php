<?php
// This file is part of Moogwai - private project

/**
 * A subscription plan.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die;

use moogwai_url;
use moogwai_backoffice\core\context\context_system;
use moogwai_backoffice\core\output\templatable;
use moogwai_filter\manager as filter_manager;
use moogwai_backoffice\core\output\renderer_base;
use app_subscribe\context\context_plan;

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
class Plan extends DBObject {

    /** @var DB table (for DBObject) */
    static $table = 'app_subscribe_plan';

    /** @var an array of planitems */
    protected $features;

    /** @var an array of planitems */
    protected $services;

    /** @var an array of offers */
    protected $offers;

    /** @var the plan context */
    protected $context;

    /** @var subscribe instance it belongs to */
    protected $subscribe;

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
                $this->context = context_plan::instance($idorrecord->id);
            } else {
                $this->context = context_plan::instance($idorrecord);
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
            $this->record->name = get_string('newplan', 'app_subscribe');
            $this->record->subscribeid = 0;
            $this->record->description = '';
            $this->record->enabled = 1;
            $this->record->ordering = 0;
            $this->record->deleted = 0;
        }
    }

    /**
     * Get a single instance
     * @param int|object $idorrecord
     * @param bool $light lightweight instance
     * @param object $caller a parent object to set
     */
    public static function instance($idorrecord, $light = false, $caller = null) {
        static $PLANS = [];

        if (is_object($idorrecord)) {
            $idorrecord = $idorrecord->id;
        }

        if (empty($idorrecord)) {
            // New unsaved objects are never cached.
            return new Plan(0, $light, $caller);
        }

        if (array_key_exists($idorrecord, $PLANS)) {
            if ($light == false && $PLANS[$idorrecord]->islight == true) {
                $PLANS[$idorrecord]->load($caller);
            }
            return $PLANS[$idorrecord];
        }

        // A new object in memory.
        $PLANS[$idorrecord] = new Plan($idorrecord, $light, $caller);
        return $PLANS[$idorrecord];
    }

    /**
     * Hydrates a light object
     */
    public function load() {
        if ($this->islight) {
            $params = ['planid' => $this->record->id];
            $this->offers = Offer::get_instances($params, false, 'ordering', '*', 0, '', $this);
            $params = ['planid' => $this->record->id, 'itemtype' => 'feature'];
            $this->features = PlanItem::get_instances($params, false, 'ordering', '*', 0, '', $this);
            $params = ['planid' => $this->record->id, 'itemtype' => 'service'];
            $this->services = PlanItem::get_instances($params, false, 'ordering', '*', 0, '', $this);
            $this->subscribe = Subscribe::instance($this->subscribeid, true); // Ask for light object;
        }
        $this->islight = false;
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool $light
     */
    public static function get_instances($filter, $light = false, $order = 'ordering', $fields = '*',
                                         $limitfrom = 0, $limitnum = '', $caller = null) {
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

    public function get_name() {
        $filtermanager = filter_manager::instance();
        return $filtermanager->filter_string($this->name, $this->context);
    }

    public function get_context() {
        return $this->context;
    }

    /**
     * Get the first plan the current user can access to
     * @param user or object $user if null, checks for current user.
     * @param bool $idonly if true returns (int), otherwise returns null|Plan
     *
     */
    public static function get_default_plan($user = null, $idonly = false) {
        global $DB, $USER;

        if (is_null($user)) {
            $userid = $USER->id;
        } else {
            $userid = is_object($user) ? $user->id : $user;
        }

        $found = null;
        $plans = $DB->get_recordset('app_subscribe_plan', ['deleted' => 0, 'enabled' => 1], 'ordering, id');
        foreach ($plans as $plan) {
            $context = context_plan::instance($plan->id);
            $caps = ['app/subscribe:managesubscriptions', 'app/subscribe:viewall'];
            if (has_any_capability($caps, $context, $userid)) {
                $found = $plan;
                break;
            }
        }
        $plans->close();

        if (!$found) {
            return null;
        }
        $plan = $found;

        if ($idonly) {
            return $plan->id;
        }
        return self::instance($plan);
    }

    /**
     * Exports a plan for rendering
     * @param renderer_base $renderer
     */
    public function export_for_template(renderer_base $renderer) {
        global $OUTPUT;

        // Work on a copy : never alter the DB record (would be saved back filtered).
        $template = clone($this->record);
        $filtermanager = filter_manager::instance();

        $template->name = $this->get_name();
        $template->description = $filtermanager->filter_text($template->description, $this->context);
        $template->hasservices = false;
        $template->hasfeatures = false;

        $template->offercount = 0;

        // Setup offer names
        if (!empty($this->offers)) {
            $num = 1;
            foreach ($this->offers as $offer) {
                $offertpl = $offer->export_for_template($renderer);
                $offertpl->offernum = $num;
                $subscribeurl = new moogwai_url('/app/subscribe/subscribe.php', ['offer' => $offer->id]);
                $offertpl->subscribebutton = $OUTPUT->single_button($subscribeurl, get_string('subscribe', 'app_subscribe'), 'post');
                $template->offers[] = $offertpl;
                $template->offercount++;
                $num++;
            }
        }

        if (!empty($this->features)) {
            $template->hasfeatures = true;
            foreach ($this->features as $planitem) {
                $itemtpl = $planitem->export_for_template($renderer);
                $itemtpl->itemoffers = []; // Need to mask upper offers array.
                $num = 1;
                foreach ($this->offers as $offer) {
                    $offeritem = $offer->items[$planitem->id] ?? null;
                    if ($offeritem) {
                        $offeritemtpl = $offeritem->export_for_template($renderer);
                    } else {
                        // Keep the columns aligned : an empty cell for an offer without this item.
                        $offeritemtpl = (object) ['value' => '<span class="plan-novalue">&#8212;</span>'];
                    }
                    $offeritemtpl->offernum = $num;
                    $itemtpl->itemoffers[] = $offeritemtpl;
                    $num++;
                }
                $template->features[] = $itemtpl;
            }
        }

        if (!empty($this->services)) {
            $template->hasservices = true;
            foreach ($this->services as $planitem) {
                $itemtpl = $planitem->export_for_template($renderer);
                $itemtpl->itemoffers = []; // Need to mask upper offers array.
                $num = 1;
                foreach ($this->offers as $offer) {
                    $offeritem = $offer->items[$planitem->id] ?? null;
                    if ($offeritem) {
                        $offeritemtpl = $offeritem->export_for_template($renderer);
                    } else {
                        // Keep the columns aligned : an empty cell for an offer without this item.
                        $offeritemtpl = (object) ['value' => '<span class="plan-novalue">&#8212;</span>'];
                    }
                    $offeritemtpl->offernum = $num;
                    $itemtpl->itemoffers[] = $offeritemtpl;
                    $num++;
                }
                $template->services[] = $itemtpl;
            }
        }

        // Subscribe buttons are repeated under the comparison table when it has rows.
        $template->hasitems = $template->hasfeatures || $template->hasservices;

        return $template;
    }

    /**
     * Soft delete this instance (and all related things).
     */
    public function delete() {
        $planitems = PlanItem::get_instances(['planid' => $this->id], true);
        if ($planitems) {
            foreach ($planitems as $pi) {
                $pi->delete();
            }
        }

        // Offer items should be gone already. So continue with offers.
        $offers = Offer::get_instances(['planid' => $this->id], true);
        if ($offers) {
            foreach ($offers as $o) {
                $o->delete();
            }
        }

        // Finish with subscriptions.
        $subscriptions = Subscription::get_instances(['planid' => $this->id], true);
        if ($subscriptions) {
            foreach ($subscriptions as $s) {
                $s->delete();
            }
        }

        parent::_delete();
    }
}