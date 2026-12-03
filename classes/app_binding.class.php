<?php
// This file is part of Moogwai - private project

/**
 * Binding between a subscribe instance and the app it serves.
 *
 * @package     app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use moogwai_backoffice\core\context\context;
use moogwai_backoffice\core\context\context_app;

/**
 * An app served by subscribe declares what it expects in a manifest : app/<plugin>/db/subscribe.php
 *
 * The manifest is the contract between the app (technical side) and subscribe (commercial side).
 * It defines two variables :
 *
 * $features = [
 *     // Key shared with the plan items (plan item shortname). Never rename a published key.
 *     'app_moodleload_maxsize' => [
 *         'valuetype' => 'int',          // 'bool', 'int', 'float' or 'string' (a list is a comma separated string).
 *         'default' => 0,                // Value the app applies when no seat gives the feature.
 *         'description' => 'Maximum size of a test, in users. -1 is unlimited.',
 *     ],
 * ];
 *
 * $roles = [
 *     // Role shortnames the app creates and maintains, offers can land on.
 *     'moodleload_baseuse',
 *     'moodleload_prouse',
 * ];
 *
 * The app may also define in its lib.php :
 *
 * function <component>_subscribe_get_context(stdClass $subscription) : ?context
 *
 * to choose where the offer role of a seat is assigned (ex : a team context). Default is the app context.
 */
class app_binding {

    /** @var string frankenstyle name of the app */
    protected $component;

    /** @var array declared features, indexed by key */
    protected $features = [];

    /** @var array declared role shortnames */
    protected $roles = [];

    /** @var bool true if the app ships a manifest */
    protected $hasmanifest = false;

    /**
     * Constructor. Use static factories.
     * @param string $component
     */
    protected function __construct(string $component) {
        global $CFG;

        $this->component = $component;

        $manifest = self::get_manifest_path($component);
        if ($manifest) {
            $this->hasmanifest = true;
            [$features, $roles] = self::read_manifest($manifest);
            foreach ($features as $key => $def) {
                $feature = new StdClass();
                $feature->key = $key;
                $feature->valuetype = $def['valuetype'] ?? 'bool';
                $feature->default = $def['default'] ?? null;
                $feature->description = $def['description'] ?? '';
                $this->features[$key] = $feature;
            }
            $this->roles = array_values(array_unique($roles));
        }
    }

    /**
     * Get the binding of an app.
     * @param string $component frankenstyle name ('app_moodleload') or short name ('moodleload').
     * @return app_binding|null null if the component is empty or the app is not installed.
     */
    public static function for_component(?string $component) {
        global $CFG;
        static $bindings = [];

        if (empty($component)) {
            return null;
        }
        if (strpos($component, 'app_') !== 0) {
            $component = 'app_'.$component;
        }
        if (!array_key_exists($component, $bindings)) {
            $plugin = substr($component, 4);
            if (!is_dir($CFG->dirroot.'/app/'.$plugin)) {
                debugging("app_subscribe : the bound app $component is not installed in code.");
                $bindings[$component] = null;
            } else {
                $bindings[$component] = new app_binding($component);
            }
        }
        return $bindings[$component];
    }

    /**
     * Get the binding of a subscribe instance.
     * @param int|object $subscribe a subscribe id or record.
     * @return app_binding|null null if the instance serves no app.
     */
    public static function for_subscribe($subscribe) {
        global $DB;

        if (is_numeric($subscribe)) {
            $component = $DB->get_field('app_subscribe', 'appcomponent', ['id' => $subscribe]);
        } else {
            $component = $subscribe->appcomponent ?? '';
        }
        return self::for_component($component);
    }

    /**
     * Get the binding of the subscribe instance a plan belongs to.
     * Note : a plan level override (bundles serving several apps) could be plugged here later.
     * @param int $planid
     * @return app_binding|null
     */
    public static function for_plan(int $planid) {
        global $DB;

        $sql = "
            SELECT
                s.appcomponent
            FROM
                {app_subscribe} s,
                {app_subscribe_plan} p
            WHERE
                p.subscribeid = s.id AND
                p.id = ?
        ";
        return self::for_component($DB->get_field_sql($sql, [$planid]));
    }

    /**
     * Get the apps a subscribe instance can be bound to : the apps shipping a manifest (app/<x>/db/subscribe.php).
     * The apps are searched on disk, so an app is offered even if its record is missing in the app table (it is then
     * flagged, as its context can not be resolved).
     * @return array component => app name.
     */
    public static function get_bindable_apps(): array {
        global $CFG, $DB;

        $registered = $DB->get_records('app', [], '', 'component, id');
        $apps = [];
        foreach (glob($CFG->dirroot.'/app/*/db/subscribe.php') as $path) {
            $component = 'app_'.basename(dirname(dirname($path)));
            if ($component == 'app_subscribe') {
                continue;
            }
            $name = get_string_manager()->string_exists('pluginname', $component) ?
                get_string('pluginname', $component) : $component;
            if (!isset($registered[$component])) {
                $name .= ' ('.get_string('appnotregistered', 'app_subscribe').')';
            }
            $apps[$component] = $name;
        }
        asort($apps);
        return $apps;
    }

    /**
     * Path of the manifest of an app, or false.
     * @param string $component
     * @return string|false
     */
    protected static function get_manifest_path(string $component) {
        global $CFG;

        $path = $CFG->dirroot.'/app/'.preg_replace('/^app_/', '', $component).'/db/subscribe.php';
        return is_readable($path) ? $path : false;
    }

    /**
     * Reads a manifest in an isolated scope.
     * @param string $path
     * @return array [features, roles]
     */
    protected static function read_manifest(string $path): array {
        $features = [];
        $roles = [];
        include($path);
        return [(array) $features, (array) $roles];
    }

    /**
     * @return string the frankenstyle name of the app.
     */
    public function get_component(): string {
        return $this->component;
    }

    /**
     * @return bool
     */
    public function has_manifest(): bool {
        return $this->hasmanifest;
    }

    /**
     * Features declared by the app.
     * @return array of objects (key, valuetype, default, description), indexed by key.
     */
    public function get_features(): array {
        return $this->features;
    }

    /**
     * Get one declared feature.
     * @param string $key
     * @return object|null
     */
    public function get_feature(string $key) {
        return $this->features[$key] ?? null;
    }

    /**
     * Roles declared by the app, with their existence state in the site.
     * @return array of objects (shortname, roleid, name, exists, contextlevels), indexed by shortname.
     */
    public function get_roles(): array {
        global $DB;

        $roles = [];
        foreach ($this->roles as $shortname) {
            $role = new StdClass();
            $role->shortname = $shortname;
            $role->roleid = 0;
            $role->name = $shortname;
            $role->exists = false;
            $role->contextlevels = [];
            if ($rec = $DB->get_record('role', ['shortname' => $shortname])) {
                $role->roleid = $rec->id;
                $role->name = role_get_name($rec);
                $role->exists = true;
                $role->contextlevels = get_role_contextlevels($rec->id);
            }
            $roles[$shortname] = $role;
        }
        return $roles;
    }

    /**
     * Menu of the declared roles that exist in the site, for offer forms.
     * @return array shortname => role name.
     */
    public function get_roles_menu(): array {
        $menu = [];
        foreach ($this->get_roles() as $role) {
            if ($role->exists) {
                $menu[$role->shortname] = $role->name;
            }
        }
        return $menu;
    }

    /**
     * Tells if a role shortname is declared by the app.
     * @param string $shortname
     * @return bool
     */
    public function declares_role(string $shortname): bool {
        return in_array($shortname, $this->roles);
    }

    /**
     * The context where the offer role of a seat is assigned.
     * Delegated to the app (team contexts...), defaults to the app context.
     * @param object $subscription a seat record.
     * @return context|null
     */
    public function resolve_context($subscription) {
        $context = component_callback($this->component, 'subscribe_get_context', [$subscription], null);
        if ($context instanceof context) {
            return $context;
        }
        return context_app::instance($this->component, IGNORE_MISSING) ?: null;
    }
}
