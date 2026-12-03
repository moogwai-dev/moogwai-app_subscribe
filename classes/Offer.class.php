<?php
// This file is part of Moogwai - private project

/**
 * the common base class for all subscribe objects.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die;

use DateTimeImmutable;
use DateInterval;
use moogwai_url;
use moogwai_backoffice\core\Date;
use moogwai_backoffice\core\context\context_system;
use moogwai_backoffice\core\output\templatable;
use moogwai_backoffice\core\output\renderable;
use moogwai_filter\manager as filter_manager;
use moogwai_backoffice\core\output\renderer_base;
use app_subscribe\context\context_offer;
use moogwai_backoffice\exceptions\MoogwaiException;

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
class Offer extends DBObject implements renderable, templatable {

    /** @var DB table (for DBObject) */
    static $table = 'app_subscribe_offer';

    /** @var an array of items, keyed by planitemid */
    protected $items;

    /** @var the owner plan of the offer **/
    protected $plan; 

    /** @var the plan context */
    protected $context;

    /**
     * Constructor
     * @param mixed $idorrecord
     * @param bool $light lightweight object (without categories) if true.
     */
    protected function __construct($idorrecord, $light = false, $caller = null) {
        global $DB;

        parent::__construct($idorrecord, self::$table);

        $this->items = [];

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
            $this->record->name = get_string('newoffer', 'app_subscribe');
            $this->record->description = '';
            $this->record->planid = 0;
            $this->record->monthlyrate = 0;
            $this->record->minengagement = 12;
            $this->record->yearlydiscount = 0;
            $this->record->available = 1;
            $this->record->rolename = '';
            $this->record->ordering = 0;
            $this->record->deleted = 0;
        }
    }

    public static function instance($idorrecord, $light = false, ?Plan $caller = null) {
        static $OFFERS = [];

        if (is_object($idorrecord)) {
            $idorrecord = $idorrecord->id;
        }

        if (empty($idorrecord)) {
            // New unsaved objects are never cached.
            return new Offer(0, $light, $caller);
        }

        if (array_key_exists($idorrecord, $OFFERS)) {
            if ($light == false && $OFFERS[$idorrecord]->islight == true) {
                $OFFERS[$idorrecord]->load($caller);
            }
            return $OFFERS[$idorrecord];
        }

        // A new object in memory.
        $OFFERS[$idorrecord] = new Offer($idorrecord, $light, $caller);
        return $OFFERS[$idorrecord];
    }

    public function get_value($planitemid) {
        if ($this->islight) {
            $this->load();
        }

        if (!array_key_exists($planitemid, $this->items)) {
            throw new MoogwaiException("Unkown planitem id in offer ");
        }

        return $this->items[$planitemid]->get_value();
    }

    public function get_item($planitemid) {
        if ($this->islight) {
            $this->load();
        }

        if (!array_key_exists($planitemid, $this->items)) {
            throw new MoogwaiException("Unkown planitem id in offer ");
        }

        return $this->items[$planitemid];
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
            $items = OfferItem::get_instances(['offerid' => $this->record->id], false, 'id', '*', 0, '', $this);
            // Reindex items by planitemid.
            foreach ($items as $it) {
                $this->items[$it->planitemid] = $it;
            }
        }
        $this->islight = false;
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool $light get lightweight instances.
     */
    public static function get_instances($filter, $light = false, $order = 'ordering', $fields = '*', $limitfrom = 0, $limitnum = '', $caller = null) {
        $filter['deleted'] = 0;
        return parent::_get_instances(self::$table, $filter, $light, $order, $fields, $limitfrom, $limitnum, $caller);
    }

    /**
     * Get some instances
     * @param array $filter
     * @param string $order
     * @param string $namefield
     */
    public static function get_instances_menu($filter, $sort = 'ordering', $namefield = 'name') {
        return parent::_get_instances_menu(self::$table, $filter, $sort, $namefield);
    }

    /**
     * Get some instances
     * @param array $filter
     * @param bool $light
     */
    public static function count_instances($filter) {
        $filter['deleted'] = 0;
        return parent::_count_instances(self::$table, $filter);
    }

    /**
     * Soft deletes the offer and its items.
     */
    public function delete() {
        $offeritems = OfferItem::get_instances(['offerid' => $this->record->id], true);
        foreach ($offeritems as $oi) {
            $oi->delete();
        }
        parent::_delete();
    }

    /**
     * Export for rendering
     * @param renderer_base $renderer
     */
    public function export_for_template(renderer_base $renderer) {

        // Work on a copy : never alter the DB record.
        $template = clone($this->record);
        $filtermanager = filter_manager::instance();

        $template->name = $filtermanager->filter_string($this->record->name, $this->context);
        $template->description = $filtermanager->filter_text($this->record->description, $this->context);

        if (!empty($this->items)) {
            $template->hasitems = true;
            foreach ($this->items as $item) {
                $offeritemtpl = $item->export_for_template($renderer);
                $template->items[] = $offeritemtpl;
            }
        }

        // Yearly discount is stored as a percentage.
        $yearlydiscount = (int) ($this->record->yearlydiscount ?? 0);

        $now = new DateTimeImmutable();
        $onemonthinterval =  DateInterval::createFromDateString('1 month');
        $threemonthsinterval =  DateInterval::createFromDateString('3 months');
        $oneyearinterval =  DateInterval::createFromDateString('1 year');

        $shopid = (!empty($this->plan) && !empty($this->plan->subscribe)) ? $this->plan->subscribe->shopid : 0;
        $confirmstr = get_string('confirm');

        // @TODO : wrap to shop currency capabilities.
        $template->currency = 'euros';
        $template->fromdate = Date::strftime('%D', $now);

        // Decimal columns come back as strings ("0.00" is not empty() in PHP, and truthy in mustache) : use the number.
        $monthlyrate = round((float) $this->record->monthlyrate, 2);
        // Template value : localised 2 decimals amount, or 0 (falsy) for a free offer.
        $template->monthlyrate = ($monthlyrate > 0) ? format_float($monthlyrate, 2) : 0;

        if ($monthlyrate > 0) {

            $durationprices = [
                '1' => $monthlyrate,
                '3' => round($monthlyrate * 3, 2),
                '12' => round($monthlyrate * 12 * (1 - $yearlydiscount / 100), 2),
            ];
            $template->onemonthoption = format_float($durationprices[1], 2);
            $template->threemonthsoption = format_float($durationprices[3], 2);
            $template->oneyearoption = format_float($durationprices[12], 2);
            $template->onemonthtodate = Date::strftime('%D', $now->add($onemonthinterval));
            $template->threemonthstodate = Date::strftime('%D', $now->add($threemonthsinterval));
            $template->oneyeartodate = Date::strftime('%D', $now->add($oneyearinterval));
            if (!empty($yearlydiscount)) {
                $template->yearlydiscountstr = '<br/><span class="smalltext">'.get_string('yearlydiscount', 'app_subscribe', $yearlydiscount).'</span>';
            }

            // Make buttons to shop front office : 
            // Shopping cart will be preset with the subscription product.
            // Front Automation is required up to "customer info screen"

            // Note that shop products must be addressed by product CODE.
            // Product generation in Shop will be automated from app_subscibe
            // administration. @TODO.
            $params = [
                'shopid' => $shopid,
                'view' => 'shop',
                'autodrive' => true,
                'what' => 'import',
            ];
            $shopshortname = 'APPSUBSCRIBE_OFFER'.$this->id.'_M1';
            $url1 = new moogwai_url('/app/shop/front/view.php', array_merge($params, [$shopshortname => 1]));
            $template->onemonthconfirmbutton = $renderer->single_button($url1, $confirmstr);

            $shopshortname = 'APPSUBSCRIBE_OFFER'.$this->id.'_M3';
            $url2 = new moogwai_url('/app/shop/front/view.php', array_merge($params, [$shopshortname => 1]));
            $template->threemonthsconfirmbutton = $renderer->single_button($url2, $confirmstr);

            $shopshortname = 'APPSUBSCRIBE_OFFER'.$this->id.'_M12';
            $url3 = new moogwai_url('/app/shop/front/view.php', array_merge($params, [$shopshortname => 1]));
            $template->oneyearconfirmbutton = $renderer->single_button($url3, $confirmstr);
        } else {
            $shopshortname = 'app_subscribe_offer_'.$this->id.'_free';
            $params = ['shopid' => $shopid, 'view' => 'shop', 'autodrive' => true, $shopshortname => 1];
            $url = new moogwai_url('/app/shop/front/view.php', $params);
            $template->freeconfirmbutton = $renderer->single_button($url, $confirmstr);
        }

        return $template;
    }
}