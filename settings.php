<?php
// This file is part of Moogwai - private project

/**
 * Standard settings for app subscribe.
 *
 * @package   app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\admin\pages\setting_page;
use moogwai_backoffice\core\admin\setting\{heading, config_text, config_select};
use moogwai_backoffice\core\admin\setting\{config_stored_file, config_checkbox};
use app_subscribe_pro\pro_manager;

if ($hassiteconfig) {

    $settings = new setting_page('appsettingsubscribe', get_string('pluginname', 'app_subscribe'));
    $ADMIN->add('appplugins', $settings);

    $str = get_string('gotobackoffice', 'app_subscribe');
    $subscribeurl = new moogwai_url('/app/subscribe/index.php');
    $content = "<a href=\"".$subscribeurl."\">$str</a><br/>";
    $str = get_string('managesubscriptions', 'app_subscribe');
    $subscriptionsurl = new moogwai_url('/app/subscribe/subscription/subscriptions.php');
    $content .= "<a href=\"".$subscriptionsurl."\">$str</a>";
    $settings->add(new heading('backoffice', get_string('backoffice', 'app_subscribe'), $content));

    $settings->add(new heading('apparence', get_string('apparence', 'app_subscribe'), ''));

    $defaultbgvalue[1] = '#C0D7E9';
    $defaultbgvalue[2] = '#77A8D0';
    $defaultbgvalue[3] = '#4E8EC2';
    $defaultbgvalue[4] = '#356C99';

    $defaultvalue[1] = '#000000';
    $defaultvalue[2] = '#ffffff';
    $defaultvalue[3] = '#ffffff';
    $defaultvalue[4] = '#ffffff';

    for ($i = 1; $i <= 4 ; $i++) {
        $key = 'app_subscribe/offer'.$i.'bgcolor';
        $label = get_string('offerbgcolor', 'app_subscribe');
        $desc = get_string('offerbgcolor_desc', 'app_subscribe')." $i";
        $default = $defaultbgvalue[$i];;
        $settings->add(new config_text($key, $label, $desc, $default));

        $key = 'app_subscribe/offer'.$i.'color';
        $label = get_string('offercolor', 'app_subscribe');
        $desc = get_string('offercolor_desc', 'app_subscribe')." $i";
        $default = $defaultvalue[$i];
        $settings->add(new config_text($key, $label, $desc, $default));
    }

    $settings->add(new heading('notifhdr', get_string('notifications', 'app_subscribe'), ''));
    $settings->add(new config_text('app_subscribe/expiryreminderdays', get_string('expiryreminderdays', 'app_subscribe'),
        get_string('expiryreminderdays_desc', 'app_subscribe'), 7));

    $settings->add(new heading('stripehdr', get_string('stripe', 'app_subscribe'), get_string('stripe_desc', 'app_subscribe')));

    $key = 'app_subscribe/stripe_apikey';
    $settings->add(new config_text($key, get_string('stripe_apikey', 'app_subscribe'), get_string('stripe_apikey_desc', 'app_subscribe'), ''));

    $key = 'app_subscribe/stripe_webhooksecret';
    $settings->add(new config_text($key, get_string('stripe_webhooksecret', 'app_subscribe'), get_string('stripe_webhooksecret_desc', 'app_subscribe'), ''));

    $key = 'app_subscribe/stripe_createusers';
    $settings->add(new config_checkbox($key, get_string('stripe_createusers', 'app_subscribe'), get_string('stripe_createusers_desc', 'app_subscribe'), 1));

    $key = 'app_subscribe/stripe_serviceuser';
    $settings->add(new config_text($key, get_string('stripe_serviceuser', 'app_subscribe'), get_string('stripe_serviceuser_desc', 'app_subscribe'), ''));

    /*
    if (app_subscribe_supports_feature('emulate/community') == 'pro') {
        $promanager = pro_manager::instance();
        $promanager->add_settings($ADMIN, $settings);
    } else {
        $label = get_string('plugindist', 'app_subscribe');
        $desc = get_string('plugindist_desc', 'app_subscribe');
        $settings->add(new heading('plugindisthdr', $label, $desc));
    }
    */
}
