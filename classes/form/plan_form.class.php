<?php
// This file is part of Moogwai - private project
/**
 * Defines form to add or edit a subscription plan
 *
 * @package     app_subscribe
 */
namespace app_subscribe\form;

// Security.

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\form\moogwaiform;
use moogwai_backoffice\core\context\context_app;
use app_subscribe\context\context_plan;

/**
 * A form to edit plan instances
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
class plan_form extends moogwaiform {

    /** @var options for text editors */
    public $editoroptions;

    /**
     * Standard definition
     */
    public function definition() {
        global $OUTPUT, $DB, $CFG;

        $appcontext = context_app::instance('subscribe');
        $config = get_config('app_subscribe');

        $maxfiles = 99;                // TODO: add some setting.
        $maxbytes = $appcontext->maxbytes; // TODO: add some setting.
        $this->editoroptions = [
            'trusttext' => true,
            'subdirs' => false,
            'maxfiles' => $maxfiles,
            'maxbytes' => $maxbytes,
            // The editor context MUST be the one files are prepared with in set_data().
            // Callers give it as customdata (plan/offer context when editing, parent context when adding).
            'context' => $this->_customdata['context'] ?? $appcontext,
        ];

        $mform =& $this->_form;

        // Adding title and description.
        $mform->addElement('html', $OUTPUT->heading(get_string($this->_customdata['what'].'plan', 'app_subscribe')));

        // Adding fieldset.
        $attributes = 'size="50" maxlength="255"';

        $mform->addElement('hidden', 'subscribeid'); // Subscribe app instance.
        $mform->setType('subscribeid', PARAM_INT);

        $mform->addElement('hidden', 'planid');
        $mform->setType('planid', PARAM_INT);

        $mform->addElement('text', 'name', get_string('name'), $attributes);
        $mform->addRule('name', null, 'required');
        $mform->setType('name', PARAM_RAW);

        $label = get_string('description');
        $mform->addElement('editor', 'description_editor', $label, '', $this->editoroptions);
        $mform->addHelpButton('description_editor', 'description');
        $mform->addRule('description_editor', null, 'required');

        $mform->addElement('advcheckbox', 'enabled', get_string('enabled', 'app_subscribe'));
        $mform->setDefault('enabled', 1);

        // Adding submit and reset button.
        $this->add_action_buttons();
    }

    /**
     * Feeds the form with existing data
     * @param array $defaults
     */
    public function set_data($defaults) {

        // Files are stored in the plan context (see plan_controller and pluginfile).
        $planid = $defaults->planid ?? ($defaults->id ?? 0);
        $context = $this->editoroptions['context'];

        $defaults = file_prepare_standard_editor($defaults, 'description', $this->editoroptions, $context, 'app_subscribe',
                                                 'plandescription', $planid);

        parent::set_data($defaults);
    }
}
