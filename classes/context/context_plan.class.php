<?php
// This file is part of Moogwai - private project

namespace app_subscribe\context;

defined('MOOGWAI_INTERNAL') || die();

require_once($CFG->dirroot.'/app/subscribe/db/access.php');
require_once($CFG->dirroot.'/app/subscribe/db/context.php');

use StdClass;
use moogwai_url;
use moogwai_backoffice\exceptions\CodingException;
use moogwai_backoffice\core\context\context;
use moogwai_backoffice\core\context\context_helper;

/**
 * User context class
 *
 * @package   core_access
 */
class context_plan extends context {

    // Do not use 'contextlevel' as context uses it to access internal _contextlevel.
    protected $localcontextlevel;

    /**
     * Please use context_user::instance($userid) if you need the instance of context.
     * Alternatively if you know only the context id use context::instance_by_id($contextid)
     *
     * @param stdClass $record
     */
    protected function __construct(stdClass $record) {
        parent::__construct($record);

        $this->localcontextlevel = context_helper::get_context_level('app_subscribe', 'plan');

        if ($record->contextlevel != $this->localcontextlevel->contextlevel) {
            throw new CodingException('Invalid $record->contextlevel in context_subscribeconstructor.');
        }
    }

    /**
     * Returns human readable context level name.
     *
     * @static
     * @return string the human readable context level name.
     */
    public static function get_level_name() {
        return get_string('plan', 'app_subscribe');
    }

    /**
     * Returns human readable context identifier.
     *
     * @param boolean $withprefix whether to prefix the name of the context with User
     * @param boolean $short does not apply to user context
     * @param boolean $escape does not apply to user context
     * @return string the human readable context name.
     */
    public function get_context_name($withprefix = true, $short = false, $escape = true) {
        global $DB;

        $name = '';
        if ($plan = $DB->get_record('app_subscribe_plan', ['id' => $this->_instanceid])) {
            if ($withprefix){
                $name = get_string('plan', 'app_subscribe').': ';
            }
            $name .= $store->name;
        }
        return $name;
    }

    /**
     * Returns the most relevant URL for this context.
     *
     * @return moogwai_url
     */
    public function get_view_base_url() {

        $url = new moogwai_url('/app/subscribe/plan/info.php');
        return $url->out().'?id=';
    }

    /**
     * Returns the most relevant URL for this context.
     *
     * @return moogwai_url
     */
    public function get_url() {

        $url = new moogwai_url('/app/subscribe/plan/info.php', ['id' => $this->_instanceid]);
        return $url;
    }

    /**
     * Returns array of relevant context capability records.
     *
     * @param string $sort
     * @return array
     */
    public function get_capabilities(string $sort = self::DEFAULT_CAPABILITY_SORT) {
        global $DB;

        $extracaps = array('app/subscribe:viewall');
        list($extra, $params) = $DB->get_in_or_equal($extracaps, SQL_PARAMS_NAMED, 'cap');

        return $DB->get_records_select('capabilities', "contextlevel = :level OR name {$extra}",
            $params + ['level' => $this->localcontextlevel->contextlevel], $sort);
    }

    /**
     * Returns user context instance.
     *
     * @static
     * @param int $planid id from {app_subscribe_plan} table
     * @param int $strictness
     * @return context_user context instance
     */
    public static function instance($planid, $strictness = IGNORE_MISSING) {
        global $DB;

        if ($planid == 0) {
            throw new CodingException("Null instance id given ");
        }

        $contextlevel = context_helper::get_context_level('app_subscribe', 'plan');

        if ($context = context::cache_get($contextlevel->contextlevel, $planid)) {
            return $context;
        }

        if (!$record = $DB->get_record('context', ['contextlevel' => $contextlevel->contextlevel, 'instanceid' => $planid])) {
            // Context record does not exist, find instance to build it.
            if ($plan = $DB->get_record('app_subscribe_plan', ['id' => $planid, 'deleted' => 0], $strictness)) {
                $subscribe = $DB->get_record('app_subscribe', ['id' => $plan->subscribeid, 'deleted' => 0], $strictness);
                $parentcontext = $DB->get_record('context', ['contextlevel' => CONTEXT_APP_SUBSCRIBE_INSTANCE, 'instanceid' => $subscribe->id]);
                $record = context::insert_context_record($contextlevel->contextlevel, $planid, $parentcontext->path);
            }
        }

        if ($record) {
            $context = new context_plan($record);
            context::cache_add($context);
            return $context;
        }

        throw new CodingException("Unresolved context {$contextlevel->contextlevel}|{$planid}");
    }

    /**
     * Create missing context instances at plan context level
     * @static
     */
    protected static function create_level_instances() {
        global $DB;

        $contextlevel = context_helper::get_context_level('app_subscribe', 'plan');

        $sql = "
            SELECT
                ".$contextlevel->contextlevel.",
                p.id,
                p.subscribeid as parentid
            FROM
                {app_subscribe_plan} p
            WHERE
                u.deleted = 0 AND
            NOT EXISTS (
                SELECT
                    'x'
                FROM
                    {context} cx
                WHERE
                    p.id = cx.instanceid AND
                    cx.contextlevel = ".$contextlevel->contextlevel."
                )
        ";
        $contextdata = $DB->get_recordset_sql($sql);

        foreach ($contextdata as $context) {
            $parentcontext = $DB->get_record('context', ['contextlevel' => CONTEXT_APP_SUBSCRIBE_INSTANCE, 'instanceid' => $context->parentid]);
            context::insert_context_record($contextlevel->contextlevel, $context->id, $parentcontext->path);
        }
        $contextdata->close();
    }

    /**
     * Returns sql necessary for purging of stale context instances.
     *
     * @static
     * @return string cleanup SQL
     */
    public static function get_cleanup_sql() {

        $contextlevel = context_helper::get_context_level('app_subscribe', 'plan');

        $sql = "
            SELECT
                c.*
            FROM
                {context} c
            LEFT OUTER JOIN
                {app_subscribe_plan} p
            ON
                (c.instanceid = p.id AND
                p.deleted = 0)
            WHERE
                p.id IS NULL AND
                c.contextlevel = ".$contextlevel->contextlevel."
               ";

        return $sql;
    }

    /**
     * Rebuild context paths and depths at plan context level.
     *
     * @static
     * @param bool $force
     */
    protected static function build_paths($force) {
        global $DB;

        $contextlevel = context_helper::get_context_level('app_subscribe', 'plan');

        // First update normal plans.
        $path = $DB->sql_concat('?', 'id');
        $pathstart = '/' . SYSCONTEXTID . '/';
        $params = array($pathstart);

        if ($force) {
            $where = "depth <> 3 OR path IS NULL OR path <> ({$path})";
            $params[] = $pathstart;
        } else {
            $where = "depth = 0 OR path IS NULL";
        }

        $sql = "
            UPDATE
                {context}
            SET
                depth = 3,
                path = {$path}
            WHERE
                contextlevel = ".$contextlevel->contextlevel."
            AND
                ($where)
        ";
        $DB->execute($sql, $params);
    }
}
