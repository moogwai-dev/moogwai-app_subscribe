<?php
// This file is part of Moogwai - private project
/**
 * Controller for plans.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\backoffice;

defined('MOOGWAI_INTERNAL') || die();

use app_subscribe\Plan;
use StdClass;
use moogwai_url;
use moogwai_backoffice\core\context\context_app;
use app_subscribe\context\context_plan;
use moogwai_backoffice\exceptions\CodingException;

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
class plan_controller {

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
            if (empty($this->data->subscribeid)) {
                $this->data->subscribeid = required_param('subscribeid', PARAM_INT); // From URL context.
            }
            $this->data->id = optional_param('planid', 0, PARAM_INT); // From URL context.
            $this->received = true;
            return;
        } else {
            $this->data = new StdClass();
        }

        switch ($cmd) {
            case 'deleteplan':
                $this->data->planid = required_param('planid', PARAM_INT);
                break;
            case 'edit':
                // Get all data from $data attribute.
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

        if ($this->cmd == 'deleteplan') {
            // If master plan, must delete all slaves.
            $theplan = Plan::instance($this->data->planid, true);
            $theplan->delete();

            return new moogwai_url('/app/subscribe/plans.php', ['subscribeid' => $theplan->subscribeid]);
        }

        if ($this->cmd == 'edit' || $this->cmd == 'add') {
            $plan = $this->data;

            $plan->descriptionformat = $plan->description_editor['format'];
            $plan->description = $plan->description_editor['text'];
            $plan->enabled = empty($plan->enabled) ? 0 : 1;
            $plan->timemodified = time();

            if (empty($plan->id)) {
                // Creating new.
                $plan->timecreated = time();
                $plan->deleted = 0;
                $maxordering = $DB->get_field_sql('SELECT MAX(ordering) FROM {app_subscribe_plan} WHERE subscribeid = ?',
                    [$plan->subscribeid]);
                $plan->ordering = (int) $maxordering + 1;
                $plan->id = $DB->insert_record('app_subscribe_plan', $plan);
            } else {
                // Updating.
                // We need to release all old slaves if this plan changes from master to standalone.
                $DB->update_record('app_subscribe_plan', $plan);
            }

            // Process text fields from editors.
            if ($this->mform) {

                $context = context_plan::instance($plan->id);

                // When playing tests we do not have form.
                $draftideditor = file_get_submitted_draft_itemid('description_editor');
                $plan->description = file_save_draft_area_files($draftideditor, $context->id, 'app_subscribe', 'plandescription',
                                                                $plan->id, ['subdirs' => true], $plan->description);
                $plan = file_postupdate_standard_editor($plan, 'description', $this->mform->editoroptions,
                                $context, 'app_subscribe', 'plandescription', $plan->id);

                $DB->update_record('app_subscribe_plan', $plan);
            }

            return Plan::instance($plan);
        }
    }

    /**
     * Info about use cases. Experimental
     */
    public static function info() {
        return [
            'deleteplan' => ['planid' => 'ID of plan to delete'],
            'edit' => [
                'planid' => 'Numeric ID for update',
                'name' => 'String',
                'description_editor' => 'Array of text,format,itemid',
                'enabled' => 'Boolean',
            ],
        ];
    }
}
