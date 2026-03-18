<?php
// This file is part of Moogwai - private project

namespace app_subscribe\output;

use moogwai_backoffice\core\output\plugin_renderer_base;
use moogwai_url;

class renderer extends plugin_renderer_base {

    public function plans($plans) {
        $template = new StdClass;

        foreach ($plans as $plan) {
            $plantpl = $plan->get_record();
            $planurl = new moogwai_url('app_subscribe/plan.php', ['id' => $plan->id]);
            $plantpl->seemorebutton = $this->output->single_button($planurl);
            $template->plans[] = $plantpl;
        }

        return $this->output->render_from_template('app_subscribe/plans', $template);
    }

    public function plan($plan) {

        $template = $plan->export_for_template($this);
        return $this->output->render_from_template('app_subscribe/plan', $template);
    }

    public function add_plan_button() {
        $url = new moogwai_url('/app/subscribe/plan/edit_plan.php');
        $button = $this->output->single_button($url, get_string('newplan', 'app_subscribe'));
        $str = '<div class="pull-right">';
        $str .= $button;
        $str .= '</div>';
        return $str;
    }
}