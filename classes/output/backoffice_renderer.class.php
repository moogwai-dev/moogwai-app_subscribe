<?php
// This file is part of Moogwai - private project

namespace app_subscribe\output;

use stdclass;
use moogwai_backoffice\core\context\context_app;
use moogwai_filter\manager as filter_manager;
use moogwai_filter_multilangenhanced\filter as multilang_filter;
use moogwai_backoffice\core\output\plugin_renderer_base;
use moogwai_backoffice\utilities\html_table;
use moogwai_backoffice\utilities\html_writer;
use moogwai_backoffice\utilities\action_menu;
use moogwai_backoffice\utilities\action_menu_link;
use moogwai_backoffice\utilities\pix_icon;
use moogwai_url;
use app_subscribe\context\context_subscribe;
use app_subscribe\context\context_plan;
use app_subscribe\Plan;
use app_subscribe\PlanItem;
use app_subscribe\Offer;
use app_subscribe\OfferItem;
use app_subscribe\Subscription;
use Exception;
use moogwai_backoffice\output\inplace_editable;
use moogwai_backoffice\output\checkbox_toggleall;
use moogwai_backoffice\utilities\orderable_table;

class backoffice_renderer extends plugin_renderer_base {

    /**
     * Formats a (possibly multilang) name for display. The multilang filter is
     * invoked directly so that display does not depend on string filters configuration.
     * @param string $text
     * @param object $context
     * @return string
     */
    protected function format_name($text, $context) {
        static $mlfilter;
        if (is_null($mlfilter)) {
            $mlfilter = new multilang_filter($context, []);
        }
        return clean_text($mlfilter->filter((string) $text));
    }
    /**
     * Renders plans in  backoffice.
     * @param array $plans
     */
    public function plans($plans, $subscribeid = 0) {

        $strplan = get_string('plan', 'app_subscribe');
        $stritems = get_string('planitems', 'app_subscribe');
        $stroffers = get_string('offers', 'app_subscribe');

        $table = new html_table();
        $table->width = '95%';
        $table->head = ['', $strplan, $stritems, $stroffers, get_string('matrix', 'app_subscribe'), ''];
        $table->size = ['5%', '35%', '15%', '15%', '10%', '20%'];
        $table->align = ['center', 'left', 'center', 'center', 'center', 'right'];
        foreach ($plans as $plan) {
            $context = context_plan::instance($plan->id, MUST_EXIST);
            $row = [];

            $row[] = html_writer::tag('input', '', ['type' => 'checkbox', 'class' => 'selector', 'name' => 'sel'.$plan->id]);

            $row[] = $this->format_name($plan->name, $context);

            $itemsbackurl = new moogwai_url('/app/subscribe/planitems.php', ['planid' => $plan->id]);
            $pixicon = $this->output->pix_icon('e/layers', get_string('planitems', 'app_subscribe'));
            $itemsbacklink = '';
            if (has_capability('app/subscribe:manageplan', $context)) {
                $itemsbacklink = ' '.html_writer::link($itemsbackurl, $pixicon);
            }
            $row[] = PlanItem::count_instances(['planid' => $plan->id]).' '.$itemsbacklink;

            $offersbackurl = new moogwai_url('/app/subscribe/offers.php', ['planid' => $plan->id]);
            $pixicon = $this->output->pix_icon('e/vlayers', get_string('offers', 'app_subscribe'));
            $offersbacklink = '';
            if (has_capability('app/subscribe:manageplan', $context)) {
                $offersbacklink = ' '.html_writer::link($offersbackurl, $pixicon);
            }
            $row[] = Offer::count_instances(['planid' => $plan->id]).' '.$offersbacklink;

            // The plan matrix (items x offers values).
            $matrixurl = new moogwai_url('/app/subscribe/plan/matrix.php', ['planid' => $plan->id]);
            $pixicon = $this->output->pix_icon('i/report', get_string('matrix', 'app_subscribe'));
            $row[] = html_writer::link($matrixurl, $pixicon);

            $cmds = '';
            $editurl = new moogwai_url('/app/subscribe/plan/edit_plan.php', ['subscribeid' => $plan->subscribeid, 'planid' => $plan->id]);
            $pixicon = $this->output->pix_icon('t/edit', get_string('edit'), 'core');
            $cmds .= html_writer::link($editurl, $pixicon);

            $rolesurl = new moogwai_url('/admin/role/assign.php', ['contextid' => $context->id, 'return' => $plan->id]);
            $pixicon = $this->output->pix_icon('t/assignroles', get_string('roles'), 'core');
            $cmds .= ' '.html_writer::link($rolesurl, $pixicon);

            if (has_capability('app/subscribe:manageplan', $context)) {
                $params = ['subscribeid' => $plan->subscribeid, 'what' => 'exportyaml', 'planid' => $plan->id,
                    'sesskey' => sesskey()];
                $exporturl = new moogwai_url('/app/subscribe/plans.php', $params);
                $pixicon = $this->output->pix_icon('t/download', get_string('exportasyaml', 'app_subscribe'), 'core');
                $cmds .= ' '.html_writer::link($exporturl, $pixicon);
            }

            $params = ['subscribeid' => $plan->subscribeid, 'what' => 'delete', 'planid' => $plan->id];
            $deleteurl = new moogwai_url('/app/subscribe/plans.php', $params);
            $pixicon = $this->output->pix_icon('t/delete', get_string('delete'), 'core');
            $cmds .= ' '.html_writer::link($deleteurl, $pixicon);
            $row[] = $cmds;

            $table->add($row);
        }

        return html_writer::table($table);
    }

    public function add_plan_button($subscribeid = 0) {
        $url = new moogwai_url('/app/subscribe/plan/edit_plan.php', ['subscribeid' => $subscribeid]);
        $button = $this->output->single_button($url, get_string('newplan', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }

    /**
     *
     */
    public function subscribes($subscribes) {
        global $DB;

        $filtermanager = filter_manager::instance();
        $context = context_app::instance('subscribe');

        $strinstance = get_string('subscribeinstance', 'app_subscribe');
        $strowner = get_string('owner', 'app_subscribe');
        $strplans = get_string('plans', 'app_subscribe');

        $table = new html_table();
        $table->width = '95%';
        $table->head = ['', $strinstance, $strowner, $strplans, ''];
        $table->size = ['5%', '35%', '20%', '20%', '20%'];
        $table->align = ['center', 'left', 'left', 'center', 'right'];
        foreach ($subscribes as $subscribe) {
            $row = [];

            $row[] = html_writer::tag('input', '', ['type' => 'checkbox', 'class' => 'selector', 'name' => 'sel'.$subscribe->id]);

            // Front page of the subscribe instance (its enabled plans). subscribe.php displays a single offer.
            $subscribefronturl = new moogwai_url('/app/subscribe/view.php', ['id' => $subscribe->id]);
            $subscribebackurl = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $subscribe->id]);
            $name = $this->format_name($subscribe->name, $context);
            $frontlink = html_writer::link($subscribefronturl, $name);
            $pixicon = $this->output->pix_icon('e/layers', get_string('plans', 'app_subscribe'));
            $instancecontext = context_subscribe::instance($subscribe->id);
            $backlink = '';
            if (has_capability('app/subscribe:managesubscribe', $instancecontext)) {
                $backlink = ' '.html_writer::link($subscribebackurl, $pixicon);
            }
            $row[] = $frontlink.$backlink;

            $userlink = '';
            if (!empty($subscribe->ownerid)) {
                $owner = $DB->get_record('user', ['id' => $subscribe->ownerid]);
                if ($owner) {
                    $ownerurl = new moogwai_url('/user/profile.php', ['id' => $owner->id]);
                    $userlink = html_writer::link($ownerurl, fullname($owner));
                }
            }
            $row[] = $userlink;

            $row[] = Plan::count_instances(['subscribeid' => $subscribe->id]);

            $cmds = '';
            $editurl = new moogwai_url('/app/subscribe/subscribe/edit_subscribe.php', ['subscribeid' => $subscribe->id]);
            $pixicon = $this->output->pix_icon('t/edit', get_string('edit'), 'core');
            $cmds .= html_writer::link($editurl, $pixicon);

            if (!empty($subscribe->appcomponent)) {
                // Manifest / plans coverage of the bound app.
                $coverageurl = new moogwai_url('/app/subscribe/coverage.php', ['subscribeid' => $subscribe->id]);
                $pixicon = $this->output->pix_icon('i/checked', get_string('coverage', 'app_subscribe'), 'core');
                $cmds .= ' '.html_writer::link($coverageurl, $pixicon);
            }

            $subscribersurl = new moogwai_url('/app/subscribe/subscription/subscriptions.php', ['subscribeid' => $subscribe->id]);
            $pixicon = $this->output->pix_icon('i/users', get_string('subscribers', 'app_subscribe'), 'core');
            $cmds .= ' '.html_writer::link($subscribersurl, $pixicon);

            $deleteurl = new moogwai_url('/app/subscribe/index.php', ['what' => 'delete', 'subscribeid' => $subscribe->id]);
            $pixicon = $this->output->pix_icon('t/delete', get_string('delete'), 'core');
            $cmds .= ' '.html_writer::link($deleteurl, $pixicon);
            $row[] = $cmds;

            $table->add($row);
        }

        return html_writer::table($table);
    }

    public function add_subscribe_button() {
        $url = new moogwai_url('/app/subscribe/subscribe/edit_subscribe.php');
        $button = $this->output->single_button($url, get_string('newinstance', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }

    /**
     * Prints PlanItem management table.
     */
    public function planitems($planitems, Plan $plan) {
        $filtermanager = filter_manager::instance();
        $context = context_plan::instance($plan->id);

        $strtype = get_string('itemtype', 'app_subscribe');
        $strvaluetype = get_string('itemvaluetype', 'app_subscribe');
        $strname = get_string('itemname', 'app_subscribe');
        $stroffers = get_string('offers', 'app_subscribe');

        // Offer values (the plan matrix) are edited in plan/matrix.php : this table manages the item structure only.
        $table = new html_table();
        $table->width = '95%';
        // Selection checkboxes drive the group action menu (copy/move/paste/delete) of planitems.php.
        $toggleall = new checkbox_toggleall('planitem-toggle-group', true);
        $strshortname = get_string('shortname', 'app_subscribe');
        $table->head = [$this->output->render($toggleall), $strname, $strshortname, $strvaluetype, $strtype, ''];
        $table->size = ['5%', '35%', '15%', '15%', '15%', '15%'];
        $table->align = ['center', 'left', 'left', 'center', 'center', 'right'];

        foreach ($planitems as $planitem) {

            $row = [];

            $params = ['id' => 'sel'.$planitem->id, 'name' => 'sel'.$planitem->id];
            $row[] = $this->output->render(new checkbox_toggleall('planitem-toggle-group', false, $params));

            $row[] = $this->format_name($planitem->name, $context);

            $row[] = s($planitem->shortname);

            $row[] = get_string($planitem->itemvaluetype, 'app_subscribe');

            $row[] = get_string($planitem->itemtype, 'app_subscribe');

            $cmds = '';
            $menu = new action_menu();

            $editurl = new moogwai_url('/app/subscribe/plan/edit_plan_item.php', ['planid' => $plan->id, 'planitemid' => $planitem->id]);
            $pixicon = new pix_icon('t/edit', get_string('edit'), 'core');
            $menu->add(new action_menu_link($editurl, $pixicon, get_string('edit'), ['class' => 'icon']));

            $params = ['planid' => $plan->id, 'what' => 'delete', 'planitemid' => $planitem->id];
            $deleteurl = new moogwai_url('/app/subscribe/planitems.php', $params);
            $pixicon = new pix_icon('t/delete', get_string('delete'), 'core');
            $menu->add(new action_menu_link($deleteurl, $pixicon, get_string('delete'), ['class' => 'icon']));

            $row[] = html_writer::div($this->render($menu));

            $table->add($row);
        }

        // Drag and drop ordering of the items of the plan (deleted items stay out of the ordering range).
        if (!empty($planitems) && has_capability('app/subscribe:manageplan', $context)) {
            $orderable = new orderable_table('app_subscribe_plan_item', ['planid' => $plan->id, 'deleted' => 0],
                'app/subscribe:manageplan', $context);
            $labels = [];
            foreach ($planitems as $pi) {
                $labels[] = (object) ['id' => $pi->id, 'name' => strip_tags($this->format_name($pi->name, $context))];
            }
            $orderable->decorate($table, $labels);
            // The handle column is added to head and align by decorate(), not to size.
            array_unshift($table->size, '');
        }

        return html_writer::table($table);
    }

    /**
     * Renders the plan matrix : plan items (rows, grouped by type) crossed with the offers (columns).
     * Each cell is the value of the item in the offer, editable in place when $canedit.
     *
     * @param Plan $plan
     * @param array $planitems PlanItem instances of the plan, in their ordering.
     * @param array $offers Offer instances of the plan (fully loaded : items are needed), in their ordering.
     * @param bool $canedit
     * @return string
     */
    public function matrix(Plan $plan, array $planitems, array $offers, $canedit = true) {
        $context = context_plan::instance($plan->id);

        if (empty($offers)) {
            return $this->output->notification(get_string('matrixnooffers', 'app_subscribe'), 'info');
        }
        if (empty($planitems)) {
            return $this->output->notification(get_string('matrixnoitems', 'app_subscribe'), 'info');
        }

        $table = new html_table();
        $table->attributes['class'] = 'generaltable app-subscribe-matrix';
        $table->head = [get_string('itemname', 'app_subscribe')];
        $table->align = ['left'];
        $table->size = ['30%'];
        $colwidth = floor(70 / count($offers)).'%';

        foreach ($offers as $offer) {
            $name = $this->format_name($offer->name, $context);
            if ($canedit) {
                $name = $this->output->render(new inplace_editable('app_subscribe', 'offername', $offer->id, true,
                    $name, $offer->name, get_string('edit'), get_string('edit')));
            }
            $rate = ((float) $offer->monthlyrate <= 0) ? get_string('free', 'app_subscribe') :
                format_float((float) $offer->monthlyrate, 2).' / '.get_string('month', 'app_subscribe');
            $head = $name.html_writer::div($rate, 'small text-muted');
            if (empty($offer->available)) {
                $head .= html_writer::div(get_string('unavailable', 'app_subscribe'), 'badge badge-secondary');
            }
            $table->head[] = $head;
            $table->align[] = 'center';
            $table->size[] = $colwidth;
        }

        // Rows grouped by item type, features first.
        $groups = ['feature' => [], 'service' => []];
        foreach ($planitems as $planitem) {
            $groups[$planitem->itemtype][] = $planitem;
        }

        $ncols = count($offers) + 1;
        foreach ($groups as $itemtype => $items) {
            if (empty($items)) {
                continue;
            }
            $cell = new \moogwai_backoffice\utilities\html_table_cell(
                html_writer::tag('strong', get_string($itemtype.'s', 'app_subscribe')));
            $cell->colspan = $ncols;
            $grouprow = new \moogwai_backoffice\utilities\html_table_row([$cell]);
            $grouprow->attributes['class'] = 'matrix-group table-active';
            $table->data[] = $grouprow;

            foreach ($items as $planitem) {
                $label = $this->format_name($planitem->name, $context);
                $label .= html_writer::div(s($planitem->shortname).' &middot; '.
                    get_string($planitem->itemvaluetype, 'app_subscribe'), 'small text-muted');
                $row = [$label];
                foreach ($offers as $offer) {
                    $row[] = $this->offeritem_cell($offer, $planitem, $canedit, $context);
                }
                $table->data[] = $row;
            }
        }

        return html_writer::table($table);
    }

    /**
     * Renders the value of a plan item in an offer, as an in place editable when $canedit.
     * Cells of pairs having no offer item yet carry the "offerid,planitemid" id : the record is created
     * by the in place editable callback on first edit (see app_subscribe_inplace_editable()).
     *
     * @param Offer $offer fully loaded offer
     * @param PlanItem $planitem
     * @param bool $canedit
     * @param object $context
     * @return string
     */
    protected function offeritem_cell($offer, $planitem, $canedit, $context) {
        static $pixiconok;
        static $pixiconnonok;
        if (is_null($pixiconok)) {
            $pixiconok = $this->output->pix_icon('i/valid', get_string('yes'), 'core');
            $pixiconnonok = $this->output->pix_icon('i/invalid', get_string('no'), 'core');
        }

        $valuetype = $planitem->itemvaluetype;
        try {
            $offeritem = $offer->get_item($planitem->id);
            $itemid = $offeritem->id;
            $value = $offeritem->get_value();
            $isset = true;
        } catch (Exception $ex) {
            $itemid = $offer->id.','.$planitem->id;
            $value = ($valuetype == 'string') ? '' : 0;
            $isset = false;
        }

        if ($valuetype == 'bool') {
            $display = ($value) ? $pixiconok : $pixiconnonok;
        } else if (!$isset || $value === '' || is_null($value)) {
            $display = html_writer::span('&ndash;', 'text-muted', ['title' => get_string('notset', 'app_subscribe')]);
        } else if ($valuetype == 'float') {
            $display = format_float($value, 2);
        } else if ($valuetype == 'int') {
            $display = (string)(int) $value;
        } else {
            $display = $this->format_name($value, $context);
        }

        if (!$canedit) {
            return $display;
        }

        $inplace = new inplace_editable('app_subscribe', 'offeritemvalue', $itemid, true, $display, $value,
            get_string('edit'), get_string('edit'));
        if ($valuetype == 'bool') {
            $inplace->set_type_select([0 => get_string('no'), 1 => get_string('yes')]);
        }
        return $this->output->render($inplace);
    }

    /**
     * Button to the plan matrix.
     * @param Plan $plan
     */
    public function matrix_button($plan) {
        $url = new moogwai_url('/app/subscribe/plan/matrix.php', ['planid' => $plan->id]);
        return html_writer::div($this->output->single_button($url, get_string('editmatrix', 'app_subscribe'), 'get'),
            'pull-right ml-2');
    }

    public function add_planitem_button($plan) {
        $url = new moogwai_url('/app/subscribe/plan/edit_plan_item.php', ['planid' => $plan->id]);
        $button = $this->output->single_button($url, get_string('newplanitem', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }

    /**
     * Prints PlanItem management table.
     */
    public function offers($offers, Plan $plan) {
        $filtermanager = filter_manager::instance();

        $context = context_plan::instance($plan->id);

        $strname = get_string('offername', 'app_subscribe');
        $strmonthlyrate = get_string('monthlyrate', 'app_subscribe');
        $strminengagement = get_string('minengagement', 'app_subscribe');
        $stryearlydiscount = get_string('yearlydiscount', 'app_subscribe');
        $strsubscribers = get_string('subscribers', 'app_subscribe');

        $table = new html_table();
        $table->width = '95%';
        $table->head = ['', $strname, $strmonthlyrate, $strminengagement, $stryearlydiscount, $strsubscribers, ''];

        foreach ($offers as $offer) {

            $row = [];

            $params = ['type' => 'checkbox', 'class' => 'selector', 'name' => 'sel'.$offer->id];
            $row[] = html_writer::tag('input', '', $params);

            $row[] = $this->format_name($offer->name, $context);

            $row[] = ((float) $offer->monthlyrate <= 0) ? get_string('free', 'app_subscribe') :
                format_float((float) $offer->monthlyrate, 2);

            $row[] = $offer->minengagement;

            $row[] = $offer->yearlydiscount.' %';

            $subscribers = Subscription::count_instances(['offerid' => $offer->id]);
            $row[] = $subscribers;

            $cmds = '';
            $menu = new action_menu();

            $baseparams = ['planid' => $plan->id, 'offerid' => $offer->id, 'sesskey' => sesskey()];
            if ($offer->available) {
                $hideurl = new moogwai_url('/app/subscribe/offers.php', $baseparams + ['what' => 'hide']);
                $pixicon = new pix_icon('t/hide', get_string('available', 'app_subscribe'), 'core');
                $menu->add(new action_menu_link($hideurl, $pixicon, get_string('hide'), ['class' => 'icon']));
            } else {
                $showurl = new moogwai_url('/app/subscribe/offers.php', $baseparams + ['what' => 'show']);
                $pixicon = new pix_icon('t/show', get_string('disabled', 'app_subscribe'), 'core');
                $menu->add(new action_menu_link($showurl, $pixicon, get_string('show'), ['class' => 'icon']));
            }

            $editurl = new moogwai_url('/app/subscribe/offer/edit_offer.php', ['planid' => $plan->id, 'offerid' => $offer->id]);
            $pixicon = new pix_icon('t/edit', get_string('edit'), 'core');
            $menu->add(new action_menu_link($editurl, $pixicon, get_string('edit'), ['class' => 'icon']));

            // Offers with active subscribers cannot be deleted.
            if (!$subscribers) {
                $params = ['planid' => $plan->id, 'what' => 'delete', 'offerid' => $offer->id];
                $deleteurl = new moogwai_url('/app/subscribe/offers.php', $params);
                $pixicon = new pix_icon('t/delete', get_string('delete'), 'core');
                $menu->add(new action_menu_link($deleteurl, $pixicon, get_string('delete'), ['class' => 'icon']));
            }

            $row[] = html_writer::div($this->render($menu));

            $table->add($row);
        }

        return html_writer::table($table);
    }

    public function add_offer_button($plan) {
        $url = new moogwai_url('/app/subscribe/offer/edit_offer.php', ['planid' => $plan->id]);
        $button = $this->output->single_button($url, get_string('newoffer', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }

    public function plan_header($plan) {
        $template = $plan->export_for_template($this);
        return $this->output->render_from_template('app_subscribe/plan_header', $template);
    }

    /**
     * Prints the subscriptions management table of a plan.
     * @param array $subscriptions array of Subscription
     * @param bool $canmanage if false, read only (app/subscribe:viewall).
     */
    public function subscriptions_table($subscriptions, $canmanage = true) {
        global $DB;

        $table = new html_table();
        $table->width = '95%';
        $table->head = [
            get_string('user'),
            get_string('offer', 'app_subscribe'),
            get_string('duration', 'app_subscribe'),
            get_string('startingdate', 'app_subscribe'),
            get_string('enddate', 'app_subscribe'),
            get_string('suspended', 'app_subscribe'),
            '',
        ];

        foreach ($subscriptions as $subscription) {
            $row = [];
            $user = $DB->get_record('user', ['id' => $subscription->userid], 'id,firstname,lastname');
            $row[] = ($user) ? html_writer::link(new moogwai_url('/user/profile.php', ['id' => $user->id]),
                $user->lastname.' '.$user->firstname) : get_string('unassignedseat', 'app_subscribe');
            $offer = $subscription->offer;
            $row[] = ($offer) ? $this->format_name($offer->name, $subscription->get_context()) : '';
            $row[] = $subscription->durationtime;
            $row[] = userdate($subscription->timestart);
            $row[] = ($subscription->timeend) ? userdate($subscription->timeend) : '-';
            $row[] = $canmanage ? $this->suspend_switch($subscription) :
                (($subscription->admin_suspended) ? get_string('yes') : get_string('no'));

            if ($canmanage) {
                $editurl = new moogwai_url('/app/subscribe/subscription/edit_subscription.php',
                    ['planid' => $subscription->planid, 'id' => $subscription->id]);
                $cmds = html_writer::link($editurl, $this->output->pix_icon('t/edit', get_string('edit'), 'core'));
                $deleteurl = new moogwai_url('/app/subscribe/subscription/subscriptions.php',
                    ['planid' => $subscription->planid, 'what' => 'delete', 'id' => $subscription->id]);
                $cmds .= ' '.html_writer::link($deleteurl, $this->output->pix_icon('t/delete', get_string('delete'), 'core'));
                $row[] = $cmds;
            } else {
                $row[] = '';
            }

            $table->add($row);
        }

        return html_writer::table($table);
    }

    /**
     * Switch suspending (on) or restoring (off) a subscription, handled by js/amd/src/suspend_switch.js.
     * @param object $subscription
     * @return string
     */
    protected function suspend_switch($subscription) {
        $suspended = !empty($subscription->admin_suspended);
        $id = 'suspend-switch-'.$subscription->id;
        $labelon = get_string('suspended', 'app_subscribe');
        $labeloff = get_string('active', 'app_subscribe');

        $attrs = [
            'type' => 'checkbox',
            'class' => 'custom-control-input js-suspend-switch',
            'id' => $id,
            'data-subscriptionid' => $subscription->id,
            'data-labelon' => $labelon,
            'data-labeloff' => $labeloff,
        ];
        if ($suspended) {
            $attrs['checked'] = 'checked';
        }
        $input = html_writer::tag('input', '', $attrs);
        $label = html_writer::tag('label', $suspended ? $labelon : $labeloff,
            ['class' => 'custom-control-label js-suspend-label', 'for' => $id]);
        return html_writer::tag('div', $input.$label, ['class' => 'custom-control custom-switch']);
    }

    public function subscribe_user_button($planid) {
        $url = new moogwai_url('/app/subscribe/subscription/edit_subscription.php', ['planid' => $planid]);
        $button = $this->output->single_button($url, get_string('subscribeuser', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }
}