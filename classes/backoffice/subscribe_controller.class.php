<?php
// This file is part of Moogwai - private project
/**
 * Controller for plans.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\backoffice;

defined('MOOGWAI_INTERNAL') || die();

use app_subscribe\Subscribe;
use StdClass;
use moogwai_url;
use moogwai_backoffice\core\context\context_app;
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
class subscribe_controller {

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
            $this->data = (object)$data;
            $this->received = true;
            return;
        } else {
            $this->data = new StdClass;
        }

        switch ($cmd) {
            case 'deleteplan':
                $this->data->subscribeid = required_param('subscribeid', PARAM_INT);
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
        global $DB, $USER;

        if (!$this->received) {
            throw new CodingException('Data must be received in controller before operation. this is a programming error.');
        }

        if ($this->cmd == 'deleteplan') {
            // If master plan, must delete all slaves.
            $instance = Subscribe::instance($this->data->subscribeid);
            $instance->delete();

            return new moogwai_url('/app/subscribe/index.php');
        }

        if ($this->cmd == 'edit') {
            $subscribe = $this->data;

            $context = context_app::instance('subscribe');

            $plan->timemodified = time();
            $subscribe->id = $subscribe->subscribeid;
            unset($subscribe->subscribeid);

            if (empty($subscribe->id)) {
                // Creating new.
                $subscribe->timecreated = time();
                $subscribe->ownerid = $USER->id;
                $subscribe->id = $DB->insert_record('app_subscribe', $subscribe);
            } else {
                // Updating.
                // We need to release all old slaves if this plan changes from master to standalone.
                $DB->update_record('app_subscribe', $subscribe);
            }

            return Subscribe::instance($subscribe);
        }
    }

    /**
     * Info about use cases. Experimental
     */
    public static function info() {
        return [
            'deletesubscribe' => ['subscribeid' => 'ID of subscribe service to delete'],
            'edit' => [
                'name' => 'String',
            ],
        ];
    }
}
