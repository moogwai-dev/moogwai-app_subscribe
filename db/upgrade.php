<?php
// This file is part of Moogwai - private project

/**
 * app_subscribe upgrade steps.
 *
 * @package   app_subscribe
 */

defined('MOOGWAI_INTERNAL') || die();

/**
 * Upgrade function.
 * @param int $oldversion
 */
function xmldb_app_subscribe_upgrade($oldversion) {
    global $CFG, $DB;

    $dbman = $DB->get_manager();

    // 2026101401 : schema fixes (wrongly typed foreign keys, missing time fields) and archetyped roles.
    if ($oldversion < 2026101401) {

        // Foreign keys were declared as CHAR(2) or CHAR(255) : convert to INT(10).
        // Indexes must be dropped before changing the field type, then rebuilt.
        $fkfixes = [
            ['app_subscribe_plan', 'subscribeid', 'id', 'ix_subscribeid'],
            ['app_subscribe_plan_item', 'planid', 'id', 'ix_planid'],
            ['app_subscribe_history', 'subscriptionid', 'id', 'ix_subscription_id'],
        ];
        foreach ($fkfixes as [$tablename, $fieldname, $previous, $indexname]) {
            $table = new xmldb_table($tablename);
            $index = new xmldb_index($indexname, XMLDB_INDEX_NOTUNIQUE, [$fieldname]);
            if ($dbman->index_exists($table, $index)) {
                $dbman->drop_index($table, $index);
            }

            // Sanitize values before the type change (non numeric content would make the ALTER fail).
            $DB->execute("UPDATE {{$tablename}} SET {$fieldname} = '0' WHERE {$fieldname} = '' OR {$fieldname} IS NULL");

            $field = new xmldb_field($fieldname, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', $previous);
            $dbman->change_field_type($table, $field);
            $dbman->change_field_default($table, $field);

            $dbman->add_index($table, $index);
        }

        // Add timecreated and timemodified to app_subscribe (set by the controller, silently dropped until now).
        $table = new xmldb_table('app_subscribe');
        $field = new xmldb_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'deleted');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timecreated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $now = time();
        $DB->execute("UPDATE {app_subscribe} SET timecreated = ?, timemodified = ? WHERE timecreated = 0", [$now, $now]);

        // Give app_subscribe.deleted a default as the other tables.
        $field = new xmldb_field('deleted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'ordering');
        $dbman->change_field_default($table, $field);

        // Plan item shortname is now required (it is the key used by xlib.php) : fill empty ones.
        $DB->execute("UPDATE {app_subscribe_plan_item} SET shortname = ".$DB->sql_concat("'item'", 'id')." WHERE shortname = ''");

        // Create (or fix) the archetyped roles.
        require_once($CFG->dirroot.'/app/subscribe/db/install.php');
        app_subscribe_install_roles();

        upgrade_plugin_savepoint(true, 2026101401, 'app', 'subscribe');
    }

    // 2026101500 : monthly rates (and float matrix values) are currency amounts : 2 decimals.
    // Declared as NUMBER(10) without decimals, the decimal part was truncated.
    if ($oldversion < 2026101500) {
        $table = new xmldb_table('app_subscribe_offer');
        $field = new xmldb_field('monthlyrate', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', 'description');
        $dbman->change_field_precision($table, $field);
        $dbman->change_field_default($table, $field);

        $table = new xmldb_table('app_subscribe_offer_item');
        $field = new xmldb_field('floatvalue', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', 'stringvalue');
        $dbman->change_field_precision($table, $field);
        $dbman->change_field_default($table, $field);

        upgrade_plugin_savepoint(true, 2026101500, 'app', 'subscribe');
    }

    // 2026102000 : app binding, offer roles and seats.
    // - app_subscribe.appcomponent : the app served by the instance (manifest, roles, context).
    // - app_subscribe.autoassignbuyer : first unassigned seat of a purchase goes to the buyer.
    // - app_subscribe_offer.rolename : the app role a subscriber lands on.
    // - app_subscribe_subscription becomes a seat : ownerid (payer), userid may be 0 (pool),
    //   explicit validity period (timestart, timeend) instead of timemodified + durationtime.
    if ($oldversion < 2026102000) {
        $table = new xmldb_table('app_subscribe');
        $field = new xmldb_field('appcomponent', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null, 'ordering');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('autoassignbuyer', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'appcomponent');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('app_subscribe_offer');
        $field = new xmldb_field('rolename', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null, 'available');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('app_subscribe_subscription');
        // The default cannot be changed while an index covers the field : drop it, then rebuild it.
        $index = new xmldb_index('ix_uniqueuserplan', XMLDB_INDEX_NOTUNIQUE, ['userid', 'planid']);
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }
        $field = new xmldb_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $dbman->change_field_default($table, $field);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        $field = new xmldb_field('ownerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'userid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            // Existing subscriptions were bought by their beneficiary.
            $DB->execute("UPDATE {app_subscribe_subscription} SET ownerid = userid");
        }
        $field = new xmldb_field('timestart', XMLDB_TYPE_INTEGER, '11', null, XMLDB_NOTNULL, null, '0', 'timemodified');
        $addedperiod = false;
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            $addedperiod = true;
        }
        $field = new xmldb_field('timeend', XMLDB_TYPE_INTEGER, '11', null, XMLDB_NOTNULL, null, '0', 'timestart');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
            $addedperiod = true;
        }
        if ($addedperiod) {
            // The period was implicit : timemodified + durationtime months (calendar aware, so computed in PHP).
            $rs = $DB->get_recordset('app_subscribe_subscription', null, '', 'id, timemodified, durationtime');
            foreach ($rs as $sub) {
                $start = (int) $sub->timemodified;
                $end = ($sub->durationtime > 0) ? strtotime('+'.((int) $sub->durationtime).' months', $start) : 0;
                $DB->update_record('app_subscribe_subscription', (object) ['id' => $sub->id, 'timestart' => $start,
                    'timeend' => $end]);
            }
            $rs->close();
        }

        $index = new xmldb_index('ix_owner', XMLDB_INDEX_NOTUNIQUE, ['ownerid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        $index = new xmldb_index('ix_billitem', XMLDB_INDEX_NOTUNIQUE, ['shopbillitemid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026102000, 'app', 'subscribe');
    }

    if ($oldversion < 2026102700) {
        // Id of the transaction a subscription comes from (shop or external service).
        $table = new xmldb_table('app_subscribe_subscription');
        $field = new xmldb_field('transactionid', XMLDB_TYPE_CHAR, '48', null, XMLDB_NOTNULL, null, '', 'shopbillitemid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('ix_transaction', XMLDB_INDEX_NOTUNIQUE, ['transactionid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026102700, 'app', 'subscribe');
    }

    return true;
}
