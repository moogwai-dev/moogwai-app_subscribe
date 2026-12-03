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
        $rec = new StdClass();
        $rec->component = 'app_subscribe';
        $DB->insert_record('app', $rec);
    }
    $appcontext = context_app::instance('subscribe');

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

    // Create the plugin archetyped roles (subscriptionmanager, subscriber) if absent.
    app_subscribe_install_roles();

    $admin = get_admin();
    $now = time();

    // Create first default subscription of id 1, attached to shop of id 1.
    // Guard: only create if no subscribe instance exists yet (idempotent).
    if (!$DB->record_exists('app_subscribe', [])) {
        $instance = new StdClass();
        $instance->name = "(Default subscription)";
        $instance->ownerid = $admin->id;
        $instance->shopid = 1;
        $instance->timecreated = $now;
        $instance->timemodified = $now;
        $instance->ordering = 1;
        $instance->deleted = 0;
        $instance->contextid = $appcontext->id;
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
        $plan->deleted = 0;
        $plan->id = $DB->insert_record('app_subscribe_plan', $plan);

        // Create first plan item of id 1, attached to plan of id 1.
        $planitem = new StdClass();
        $planitem->shortname = 'samplefeature';
        $planitem->name = "(Sample feature)";
        $planitem->itemtype = 'feature';
        $planitem->itemvaluetype = 'int';
        $planitem->planid = $plan->id;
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
        $offeritem->stringvalue = '';
        $offeritem->floatvalue = 0;
        $offeritem->timemodified = $now;
        $offeritem->deleted = 0;
        $offeritem->id = $DB->insert_record('app_subscribe_offer_item', $offeritem);

    } // End idempotency guard.

    return true;
}

/**
 * Creates the roles bound to the archetypes declared in db/roles.php, if absent.
 *
 * At install, this runs before the plugin capabilities are registered : the core capability
 * installer then assigns archetype defaults (db/access.php) to these roles.
 * At upgrade, capabilities already registered are assigned here ; new ones are assigned
 * by the core capability updater right after the upgrade step.
 */
function app_subscribe_install_roles() {
    global $CFG, $DB;

    require_once($CFG->dirroot.'/app/subscribe/db/context.php');

    // Shortname (= archetype) => [lang key prefix, assignable context levels].
    $roles = [
        'subscriptionmanager' => ['manager', [CONTEXT_SYSTEM, CONTEXT_APP, CONTEXT_APP_SUBSCRIBE_INSTANCE,
            CONTEXT_APP_SUBSCRIBE_PLAN]],
        'subscriber' => ['subscriber', [CONTEXT_APP_SUBSCRIBE_PLAN, CONTEXT_APP_SUBSCRIBE_OFFER]],
    ];

    $systemcontext = get_system_context();

    foreach ($roles as $shortname => [$langprefix, $contextlevels]) {
        if ($role = $DB->get_record('role', ['shortname' => $shortname])) {
            // Role exists (possibly created without archetype by an older install) : fix archetype.
            if (empty($role->archetype)) {
                $DB->set_field('role', 'archetype', $shortname, ['id' => $role->id]);
            }
            $roleid = $role->id;
        } else {
            $name = get_string($langprefix.'rolename', 'app_subscribe');
            $description = get_string($langprefix.'roledesc', 'app_subscribe');
            // The archetype MUST be given : it binds the role to the capability defaults.
            $roleid = create_role($name, $shortname, $description, $shortname);
        }
        set_role_contextlevels($roleid, $contextlevels);

        // Assign archetype defaults for capabilities already known by the system.
        foreach (get_default_capabilities($shortname) as $capability => $permission) {
            if (get_capability_info($capability)) {
                assign_capability($capability, $permission, $roleid, $systemcontext->id);
            }
        }
        accesslib_clear_role_cache($roleid);
    }
}

function xmldb_app_subscribe_after_install() {
    global $CFG;

    // Register zabbix indicators if installed.
    if (is_dir($CFG->dirroot.'/report/zabbix')) {
        include_once($CFG->dirroot.'/report/zabbix/xlib.php');
        report_zabbix_register_plugin('app', 'subscribe');
    }
}