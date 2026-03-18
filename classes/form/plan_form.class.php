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
            'context' => $appcontext,
        ];

        $mform =& $this->_form;

        // Adding title and description.
        $mform->addElement('html', $OUTPUT->heading(get_string($this->_customdata['what'].'plan', 'app_subscribe')));

        // Adding fieldset.
        $attributes = 'size="50" maxlength="255"';

        $mform->addElement('hidden', 'id'); // Subscribe app instance.
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'planid');
        $mform->setType('planid', PARAM_INT);

        $mform->addElement('text', 'name', get_string('name'), $attributes);
        $mform->addRule('name', null, 'required');
        $mform->setType('name', PARAM_TEXT);

        $label = get_string('description');
        $mform->addElement('editor', 'description_editor', $label, '', $this->editoroptions);
        $mform->addHelpButton('description_editor', 'description');
        $mform->addRule('description_editor', null, 'required');

        $mform->addElement('checkbox', 'enabled', get_string('enabled', 'app_subscribe'));

        // Adding submit and reset button.
        $this->add_action_buttons();
    }

    /**
     * Feeds the form with existing data
     * @param array $defaults
     */
    public function set_data($defaults) {

        $appcontext = context_app::instance('subscribe');

        $defaults = file_prepare_standard_editor($defaults, 'description', $this->editoroptions, $appcontext, 'app_subscribe',
                                                 'plandescription', $defaults->catalogid);

        parent::set_data($defaults);
    }
}
