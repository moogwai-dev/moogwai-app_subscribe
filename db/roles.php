<?php
// This file is part of Moogwai - private project

/**
 * Role archetypes defined by the plugin. Read by get_role_archetypes(), also during install and upgrade.
 *
 * @package    app_subscribe
 */
defined('MOOGWAI_INTERNAL') || die();

// Keys and values must be identical : the role definition UI lists archetypes by value
// (see admin/classes/roles/form/preset_form.class.php). A value of 'user' would make the
// 'subscriber' archetype unselectable and duplicate the 'Authenticated user' entry.
// Archetypes do not inherit from each other : capabilities are granted per archetype in db/access.php.
$archetypes = [
    // Plan levels : generic archetypes shared by the applications of the platform. Each application plugs the
    // capability defaults of its own capabilities on them (db/access.php) and creates its own roles from them.
    'freeuser' => 'freeuser',
    'baseuser' => 'baseuser',
    'prouser' => 'prouser',
    'fulluser' => 'fulluser',
    'subscriptionmanager' => 'subscriptionmanager',
    'subscriber' => 'subscriber',
];
