<?php
// This file is part of Moogwai - private project

namespace app_subscribe\output;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use moogwai_url;
use moogwai_backoffice\core\output\plugin_renderer_base;
use moogwai_backoffice\utilities\html_table;
use moogwai_backoffice\utilities\html_writer;
use moogwai_filter\manager as filter_manager;
use app_subscribe\Offer;

/**
 * Front office renderer.
 */
class renderer extends plugin_renderer_base {

    /**
     * Renders plans.
     * @param array $plans array of Plan
     */
    public function plans($plans) {
        $template = new StdClass();
        $filtermanager = filter_manager::instance();

        foreach ($plans as $plan) {
            $plantpl = clone($plan->get_record());
            $plantpl->name = $plan->get_name();
            $plantpl->description = $filtermanager->filter_text($plantpl->description, $plan->get_context());
            $planurl = new moogwai_url('/app/subscribe/plan.php', ['planid' => $plan->id]);
            $plantpl->seemorebutton = $this->output->single_button($planurl, get_string('seemore', 'app_subscribe'), 'get');
            $template->plans[] = $plantpl;
        }

        return $this->output->render_from_template('app_subscribe/plans', $template);
    }

    /**
     * Renders a single plan.
     * @param Plan $plan
     */
    public function plan($plan) {
        $template = $plan->export_for_template($this);
        return $this->output->render_from_template('app_subscribe/plan', $template);
    }

    /**
     * Renders a single offer.
     * @param Offer $offer
     */
    public function render_offer(Offer $offer) {
        $template = $offer->export_for_template($this);
        return $this->output->render_from_template('app_subscribe/offer', $template);
    }

    /**
     * Button to add a plan.
     * @param int $subscribeid
     */
    public function add_plan_button($subscribeid = 0) {
        $url = new moogwai_url('/app/subscribe/plan/edit_plan.php', ['subscribeid' => $subscribeid]);
        $button = $this->output->single_button($url, get_string('newplan', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }

    /**
     * Renders the subscriptions of the current user.
     * @param array $subscriptions array of Subscription
     */
    public function my_subscriptions($subscriptions) {
        $table = new html_table();
        $table->width = '95%';
        $table->head = [
            get_string('plan', 'app_subscribe'),
            get_string('offer', 'app_subscribe'),
            get_string('startingdate', 'app_subscribe'),
            get_string('enddate', 'app_subscribe'),
            '',
        ];

        $now = time();
        foreach ($subscriptions as $subscription) {
            $tpl = $subscription->export_for_template($this);
            $end = (int) $subscription->timeend;
            $status = ($subscription->admin_suspended) ? get_string('suspended', 'app_subscribe') :
                ((!$end || $end > $now) ? get_string('active', 'app_subscribe') : get_string('expired', 'app_subscribe'));
            $table->add([
                $tpl->planname,
                $tpl->offername,
                userdate($subscription->timestart),
                ($end) ? userdate($end) : '-',
                $status,
            ]);
        }

        return html_writer::table($table);
    }
}
