<?php
// This file is part of Moogwai - private project

namespace app_subscribe\output;

use stdclass;
use moogwai_backoffice\core\context\context_app;
use moogwai_filter\manager as filter_manager;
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
use moogwai_backoffice\exception\MoogwaiException;
use Exception;
use moogwai_backoffice\output\inplace_editable;

class backoffice_renderer extends plugin_renderer_base {

    public function plans($plans) {
        $filtermanager = filter_manager::instance();

        $strplan = get_string('plan', 'app_subscribe');
        $stritems = get_string('planitems', 'app_subscribe');
        $stroffers = get_string('offers', 'app_subscribe');

        $table = new html_table();
        $table->width = '95%';
        $table->head = ['', $strplan, $stritems, $stroffers, ''];
        $table->size = ['5%', '35%', '20%', '20%', '20%'];
        $table->align = ['center', 'left', 'center', 'center', 'right'];
        foreach ($plans as $plan) {
            $context = context_plan::instance($plan->id, MUST_EXIST);
            $row = [];

            $row[] = html_writer::tag('input', '', ['type' => 'checkbox', 'class' => 'selector', 'name' => 'sel'.$plan->id]);

            $name = $filtermanager->filter_string($plan->name, $context);
            // $frontlink = html_writer::link($subscribefronturl, $name);
            $frontlink = $name;

            $row[] = $frontlink;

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

            $cmds = '';
            $editurl = new moogwai_url('/app/subscribe/plan/edit_plan.php', ['planid' => $plan->id]);
            $pixicon = $this->output->pix_icon('t/edit', get_string('edit'), 'core');
            $cmds .= html_writer::link($editurl, $pixicon);

            $context = context_plan::instance($plan->id);
            $deleteurl = new moogwai_url('/admin/role/assign.php', ['contextid' => $context->id, 'return' => $plan->id]);
            $pixicon = $this->output->pix_icon('t/assignroles', get_string('roles'), 'core');
            $cmds .= ' '.html_writer::link($editurl, $pixicon);

            $deleteurl = new moogwai_url('/app/subscribe/plans.php', ['what' => 'delete', 'planid' => $plan->id]);
            $pixicon = $this->output->pix_icon('t/delete', get_string('delete'), 'core');
            $cmds .= ' '.html_writer::link($editurl, $pixicon);
            $row[] = $cmds;

            $table->add($row);
        }

        return html_writer::table($table);
    }

    public function add_plan_button() {
        $url = new moogwai_url('/app/subscribe/plan/edit_plan.php');
        $button = $this->output->single_button($url, get_string('newplan', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }

    public function subscribes($subscribes) {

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

            $subscribefronturl = new moogwai_url('/app/subscribe/subscribe.php', ['id' => $subscribe->id]);
            $subscribebackurl = new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $subscribe->id]);
            $name = $filtermanager->filter_string($subscribe->name, $context);
            $frontlink = html_writer::link($subscribefronturl, $name);
            $pixicon = $this->output->pix_icon('e/layers', get_string('plans', 'app_subscribe'));
            $instancecontext = context_subscribe::instance($subscribe->id);
            $backlink = '';
            if (has_capability('app/subscribe:managesubscribe', $instancecontext)) {
                $backlink = ' '.html_writer::link($subscribebackurl, $pixicon);
            }
            $row[] = $frontlink.$backlink;

            if (!empty($subscribe->ownerid)) {
                $owner = $DB->get_record('user', ['id' => $subscribe->ownerid]);
                $userlink = html_writer::link($ownerurl, fullname($user));
            }
            $row[] = $userlink;

            $row[] = Plan::count_instances(['subscribeid' => $subscribe->id]);

            $cmds = '';
            $editurl = new moogwai_url('/app/subscribe/subscribe/edit_subscribe.php', ['subscribeid' => $subscribe->id]);
            $pixicon = $this->output->pix_icon('t/edit', get_string('edit'), 'core');
            $cmds .= html_writer::link($editurl, $pixicon);

            $context = context_subscribe::instance($subscribe->id);
            $deleteurl = new moogwai_url('/admin/role/assign.php', ['contextid' => $context->id, 'return' => $subscribe->id]);
            $pixicon = $this->output->pix_icon('t/assignroles', get_string('roles'), 'core');
            $cmds .= ' '.html_writer::link($editurl, $pixicon);

            $deleteurl = new moogwai_url('/app/subscribe/index.php', ['what' => 'delete', 'subscribeid' => $subscribe->id]);
            $pixicon = $this->output->pix_icon('t/delete', get_string('delete'), 'core');
            $cmds .= ' '.html_writer::link($editurl, $pixicon);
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

        $strtype = get_string('itemtype', 'app_subscribe');
        $strvaluetype = get_string('itemvaluetype', 'app_subscribe');
        $strname = get_string('itemname', 'app_subscribe');
        $stroffers = get_string('offers', 'app_subscribe');

        $offers = Offer::get_instances(['planid' => $plan->id]);

        $table = new html_table();
        $table->width = '95%';
        $table->head = ['', $strname, $strvaluetype, $strtype];
        $editable = true;
        foreach ($offers as $offer) {
            $name = $filtermanager->filter_string($offer->name);
            $inplace = new inplace_editable('app_subscribe', 'offername', $offer->id, $editable,
            $name, $offer->name, '', get_string('edit'));
            $table->head[] = $this->output->render($inplace);
        }
        $table->head[] = '';

        $table->size = ['5%', '15%', '10%', '10%'];
        $table->align = ['center', 'left', 'center', 'center'];
        foreach ($offers as $offer) {
            $table->size[] = ceil(60 / count($offers));
            $table->align[] = 'center';
        }
        $table->size[] = '20%';
        $table->align[] = 'right';

        static $pixiconok;
        static $pixiconnonok;

        if (is_null($pixiconok)) {
            $pixiconok = $this->output->pix_icon('i/valid', get_string('yes'), 'core');
            $pixiconnonok = $this->output->pix_icon('i/invalid', get_string('no'), 'core');
        }

        foreach ($planitems as $planitem) {

            $row = [];

            $params = ['type' => 'checkbox', 'class' => 'selector', 'name' => 'sel'.$planitem->id];
            $row[] = html_writer::tag('input', '', $params);

            $name = $filtermanager->filter_string($planitem->name, $context);

            $row[] = $name;

            $row[] = get_string($planitem->itemvaluetype, 'app_subscribe');

            $row[] = get_string($planitem->itemtype, 'app_subscribe');

            foreach ($offers as $offer) {
                try {
                    $value = $offer->get_value($planitem->id);
                    $offeritem = $offer->get_item($planitem->id);
                    $offeritemid = $offeritem->id;
                } catch (Exception $ex) {
                    $offeritemid = $offer->id.','.$planitem->id; // must create it for offer,planitem .
                    $value = ($planitem->itemvaluetype == 'bool') ? 1 : '';
                }

                $editable = true;
                if ($planitem->itemvaluetype != 'bool') {
                    $valuedisplay = $filtermanager->filter_string($value);
                } else {
                    $valuedisplay = ($value) ? $pixiconok : $pixiconnonok ;
                }
                $inplace = new inplace_editable('app_subscribe', 'offeritemvalue', $offeritemid, $editable,
                        $valuedisplay, $value, '', get_string('edit'));
                if ($planitem->itemvaluetype == 'bool') {
                    $options = [
                        0 => get_string('no'),
                        1 => get_string('yes'),
                    ];
                    $inplace->set_type_select($options);
                }
                $row[] = $this->output->render($inplace);
            }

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

        return html_writer::table($table);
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

            $params = ['type' => 'checkbox', 'class' => 'selector', 'name' => 'sel'.$planitem->id];
            $row[] = html_writer::tag('input', '', $params);

            $name = $filtermanager->filter_string($offer->name, $context);

            $row[] = $name;

            $row[] = $offer->monthlyrate;

            $row[] = $offer->minengagement;

            $row[] = $offer->yearlydiscount;

            $subscribers = Subscription::count_instances(['offerid' => $offer->id]);
            $row[] = $subscribers;

            $cmds = '';
            $menu = new action_menu();

            if ($offer->available) {
                $hideurl = new moogwai_url('/app/subscribe/plan/offers.php', ['what' => 'hide', 'offerid' => $offer->id]);
                $pixicon = new pix_icon('t/hide', get_string('available', 'app_subscribe'), 'core');
                $menu->add(new action_menu_link($hideurl, $pixicon, get_string('hide'), ['class' => 'icon']));
            } else {
                $showurl = new moogwai_url('/app/subscribe/plan/offers.php', ['what' => 'show', 'offerid' => $offer->id]);
                $pixicon = new pix_icon('t/show', get_string('disabled', 'app_subscribe'), 'core');
                $menu->add(new action_menu_link($showurl, $pixicon, get_string('show'), ['class' => 'icon']));
            }

            $editurl = new moogwai_url('/app/subscribe/plan/edit_offer.php', ['offerid' => $offer->id]);
            $pixicon = new pix_icon('t/edit', get_string('edit'), 'core');
            $menu->add(new action_menu_link($editurl, $pixicon, get_string('edit'), ['class' => 'icon']));

            if (!$subscribers) {
                $deleteurl = new moogwai_url('/app/subscribe/offers.php', ['what' => 'delete', 'offerid' => $offer->id]);
                $pixicon = new pix_icon('t/delete', get_string('delete'), 'core');
                $menu->add(new action_menu_link($deleteurl, $pixicon, get_string('delete'), ['class' => 'icon']));
            } else {
                $deleteurl = null;
                $pixicon = new pix_icon('t/delete', get_string('delete'), 'core');
                $menu->add(new action_menu_link($deleteurl, $pixicon, get_string('delete'), ['class' => 'icon shadowed']));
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

    public function subscribe_user_button($planid) {
        $url = new moogwai_url('/app/subscribe/subscription/edit_subscription.php', ['planid' => $planid]);
        $button = $this->output->single_button($url, get_string('subscribeuser', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }
}