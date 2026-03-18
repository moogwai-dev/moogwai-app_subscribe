<?php
// This file is part of Moogwai - private project

/**
 * Plugin post install sequence
 *
 * @package   app_subscribe
 */

use moogwai_backoffice\core\context\context_app;

/**
 * Post install function.
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(ExcessiveMethodLength)
 */
function xmldb_app_subscribe_install() {
    global $DB, $CFG;

    $dbman = $DB->get_manager();

    // Register app in app table.
    if (!$oldrec = $DB->get_record('app', ['component' => 'app_subscribe'])) {
        $rec = new stdClass;
        $rec->component = 'app_subscribe';
        $DB->insert_record('app', $rec);
    }
    context_app::instance('subscribe');

    /*
     * This table cannot be handled by install.xml because it is shared
     * with other plugins that may need their own flow control definition.
     */

    /*
     * maybe later.
    $flowcodes = [
    ];

    foreach ($flowcodes as $fc) {
        $DB->insert_record('flow_control', (object)$fc);
    }
    */

    // Create the sales manager role if absent.
    // Usually it should be there, installed by app_shop.
    if (!$DB->record_exists('role', ['shortname' => 'sales'])) {
        $rolestr = get_string('salesrolename', 'app_subscribe');
        $roledesc = get_string('salesrole_desc', 'app_subscribe');
        $salesroleid = create_role($rolestr, 'sales', str_replace("'", "\\'", $roledesc), '');
        set_role_contextlevels($salesroleid, [CONTEXT_SYSTEM]);
    }

    // Create the customer role if absent.
    // Usually it should be there, installed by app_shop.
    if (!$DB->record_exists('role', ['shortname' => 'customer'])) {
        $rolestr = get_string('customerrolename', 'app_subscribe');
        $roledesc = get_string('customerrole_desc', 'app_subscribe');
        $customerroleid = create_role($rolestr, 'customer', str_replace("'", "\\'", $roledesc), '');
        set_role_contextlevels($customerroleid, [CONTEXT_SYSTEM]);
        // Probably will dynamic apps add role finer contextlevels within their own internal levels
    }

    $admin = get_admin();
    $now = time();

    // Create first default subscription of id 1, attached to shop of id 1.
    $instance = new StdClass();
    $instance->name = "(Default subscription)";
    $instance->ownerid = $admin->id;
    $instance->shopid = 1;
    $instance->timecreated = $now; 
    $instance->timemodified = $now; 
    $instance->ordering = 1;
    $instance->deleted = 0;
    $instance->contextid = SYSCONTEXTID;
    $instance->id = $DB->insert_record('app_subscribe', $instance);

    // Create first plan of id 1, attached to shop of id 1.
    $plan = new StdClass();
    $plan->name = "(Default plan)";
    $plan->description = "(Default plan for default subscribe service)";
    $plan->subscribeid = $instance->id;
    $plan->timecreated = $now; 
    $plan->timemodified = $now; 
    $plan->enabled = 1;
    $plan->ordering = 1;
    $plan->id = $DB->insert_record('app_subscribe_plan', $plan);

    // Create first plan item of id 1, attached to plan of id 1.
    $planitem = new StdClass();
    $planitem->name = "(Sample feature)";
    $planitem->itemtype = 'feature';
    $planitem->itemvaluetype = 'int';
    $planitem->planid = $instance->id;
    $planitem->timecreated = $now; 
    $planitem->timemodified = $now; 
    $planitem->ordering = 1;
    $planitem->id = $DB->insert_record('app_subscribe_plan_item', $planitem);

    // Create first offer of id 1, attached to plan of id 1.
    $offer = new StdClass();
    $offer->name = "(Default offer)";
    $offer->description = "(Default offer for default subscribe service)";
    $offer->planid = $plan->id;
    $offer->monthlyrate = 0; // Free offer
    $offer->minengagement = 12; // 12 month
    $offer->yearlydiscount = 0;
    $offer->available = 1;
    $offer->timecreated = $now; 
    $offer->timemodified = $now; 
    $offer->ordering = 1;
    $offer->id = $DB->insert_record('app_subscribe_offer', $offer);

    // Create first offer item of id 1, attached to planitem of id 1.
    $offeritem = new StdClass();
    $offeritem->planitemid = $planitem->id;
    $offeritem->offerid = $offer->id;
    $offeritem->intvalue = 1;
    $offeritem->stringvalue = 1;
    $offeritem->timemodified = $now; 
    $offeritem->ordering = 1;
    $offeritem->id = $DB->insert_record('app_subscribe_offer_item', $offeritem);

    return true;
}

function xmldb_app_subscribe_after_install() {
    global $CFG;

    // Register zabbix indicators if installed.
    if (is_dir($CFG->dirroot.'/report/zabbix')) {
        include_once($CFG->dirroot.'/report/zabbix/xlib.php');
        report_zabbix_register_plugin('app', 'subscribe');
    }
}