<?php
// This file is part of Moogwai - private project

/**
 * Controller for plans.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\backoffice;

defined('MOOGWAI_INTERNAL') || die();

use app_subscribe\PlanItem;
use StdClass;
use moogwai_url;
use moogwai_backoffice\core\context\context_app;
use moogwai_backoffice\exceptions\CodingException;
use app_subscribe\context\context_plan;

// Note that other use cases are handled by the plan/plans.php script.

/**
 * An MVC controller for plans
 * phpcs:disable moogwai.Commenting.ValidTags.Invalid
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)
 * @SuppressWarnings(PHPMD.ExcessivePublicCount)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 * @SuppressWarnings(PHPMD.TooManyMethods)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class plan_item_controller {

    /**
     * @var string Action code
     */
    protected $cmd;

    /**
     * @var object Action data
     */
    protected $data;

    /**
     * @var bool Marks data has been received
     */
    protected $received;

    /**
     * @var object May be unused.
     */
    protected $mform;

    /**
     * Receives all needed parameters from outside for each action case.
     * @param string $cmd the action keyword
     * @param array $data incoming parameters from form when directly available, otherwise the
     * function should get them from request
     * @param object $mform optionnaly the form that is receiving data.
     * @todo : revise the $mform presence.
     */
    public function receive($cmd, $data = [], $mform = null) {

        $this->cmd = $cmd;
        $this->mform = $mform;

        if (!empty($data)) {
            $this->data = (object)$data; // From form.
            $this->data->planid = required_param('planid', PARAM_INT); // From URL context.
            $this->data->id = optional_param('planitemid', 0, PARAM_INT); // From URL context.
            $this->received = true;
            return;
        } else {
            $this->data = new StdClass();
        }

        switch ($cmd) {
            case 'delete':
                $this->data->planitemid = required_param('planitemid', PARAM_INT);
                $this->data->planid = required_param('planid', PARAM_INT);
                break;

            case 'paste':
                // Pastes the plan items registered in the session clipboard (generic core_copy / core_move).
                $this->data->component = required_param('component', PARAM_COMPONENT);
                $this->data->entity = required_param('entity', PARAM_ALPHANUMEXT);
                $this->data->planid = required_param('planid', PARAM_INT);
                break;

            case 'groupdelete':
                $this->data->component = required_param('component', PARAM_COMPONENT);
                $this->data->entity = required_param('entity', PARAM_ALPHANUMEXT);
                $this->data->ids = required_param('ids', PARAM_SEQUENCE);
                $this->data->planid = required_param('planid', PARAM_INT);
                break;
        }

        $this->received = true;
    }

    /**
     * Processes the action
     * @param string $cmd
     */
    public function process() {
        global $DB;

        if (!$this->received) {
            throw new CodingException('Data must be received in controller before operation. this is a programming error.');
        }

        if ($this->cmd == 'delete') {
            // If master plan, must delete all slaves.
            $theplanitem = PlanItem::instance($this->data->planitemid);
            $theplanitem->delete();

            return new moogwai_url('/app/subscribe/planitems.php', ['planid' => $this->data->planid]);
        }

        if ($this->cmd == 'paste') {
            return $this->paste();
        }

        if ($this->cmd == 'groupdelete') {
            if ($this->data->component == 'app_subscribe' && $this->data->entity == 'planitem') {
                foreach (explode(',', $this->data->ids) as $id) {
                    // The checkall box may send a 0.
                    if (empty($id)) {
                        continue;
                    }
                    // Only items of the current plan can be deleted from this page.
                    $params = ['id' => $id, 'planid' => $this->data->planid, 'deleted' => 0];
                    if ($DB->record_exists('app_subscribe_plan_item', $params)) {
                        PlanItem::instance($id, true)->delete();
                    }
                }
            }
            return new moogwai_url('/app/subscribe/planitems.php', ['planid' => $this->data->planid]);
        }

        if ($this->cmd == 'edit' || $this->cmd == 'add') {

            $planitem = $this->data;

            $planitem->timemodified = time();

            if (empty($planitem->id)) {
                // Creating new.
                $planitem->timecreated = time();
                $planitem->deleted = 0;
                $ordering = $DB->get_field('app_subscribe_plan_item', 'MAX(ordering)', ['planid' => $planitem->planid]);
                $planitem->ordering = $ordering + 1;
                $planitem->id = $DB->insert_record('app_subscribe_plan_item', $planitem);
            } else {
                // Updating.
                // We need to release all old slaves if this plan changes from master to standalone.
                $DB->update_record('app_subscribe_plan_item', $planitem);
            }

            // Process text fields from editors.
            if ($this->mform) {
            }

            return PlanItem::instance($planitem);
        }
    }

    /**
     * Pastes the clipboard plan items into the current plan.
     * Copy duplicates the items, move duplicates then deletes the originals.
     * The clipboard is cleared after a move (the originals are gone), kept after a copy.
     * @return moogwai_url the return url.
     */
    protected function paste() {
        global $DB, $SESSION;

        $returnurl = new moogwai_url('/app/subscribe/planitems.php', ['planid' => $this->data->planid]);

        if ($this->data->component != 'app_subscribe' || $this->data->entity != 'planitem') {
            return $returnurl;
        }
        if (empty($SESSION->clipboard['app_subscribe']['planitem'])) {
            return $returnurl;
        }
        $clipboard = $SESSION->clipboard['app_subscribe']['planitem'];
        if (is_null($clipboard->ids)) {
            throw new CodingException("Ids should be set in clipboard");
        }

        $done = 0;
        foreach (explode(',', $clipboard->ids) as $id) {
            $id = (int) $id;
            // The checkall box may send a 0.
            if (empty($id)) {
                continue;
            }
            $sourcerec = $DB->get_record('app_subscribe_plan_item', ['id' => $id, 'deleted' => 0]);
            if (!$sourcerec) {
                // Deleted since copied.
                continue;
            }
            // The user must be able to manage the source plan too (clipboard ids come from the client).
            require_capability('app/subscribe:manageplan', context_plan::instance($sourcerec->planid));

            if ($clipboard->action == 'move' && $sourcerec->planid == $this->data->planid) {
                // Moving into the same plan is a no-op.
                continue;
            }

            $from = PlanItem::instance($id, true);
            $from->duplicate(['planid' => $this->data->planid]);
            if ($clipboard->action == 'move') {
                $from->delete();
            }
            $done++;
        }

        if ($clipboard->action == 'move') {
            unset($SESSION->clipboard['app_subscribe']['planitem']);
        }

        \moogwai_backoffice\core\notification::success(get_string('planitemspasted', 'app_subscribe', $done));

        return $returnurl;
    }

    /**
     * Info about use cases. Experimental
     */
    public static function info() {
        return [
            'deleteplanitem' => ['planid' => 'ID of plan to delete'],
            'edit' => [
                'planitemid' => 'Numeric ID for update',
                'planid' => 'ID of owning Plan',
                'shortname' => 'String',
                'name' => 'String',
                'itemtype' => 'One of feature,service',
                'itemvaluetype' => 'One of bool,string,int,float',
            ],
            'add' => [
                'planid' => 'Numeric ID for update',
                'shortname' => 'String',
                'name' => 'String',
                'itemtype' => 'One of feature,service',
                'itemvaluetype' => 'One of bool,string,int,float',
            ],
        ];
    }
}
