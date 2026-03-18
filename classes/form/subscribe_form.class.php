<?php
// This file is part of Moogwai - private project
/**
 * Defines form to add or edit a subscription app instance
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
class subscribe_form extends moogwaiform {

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
            'context' => $context,
        ];

        $mform =& $this->_form;

        // Adding title and description.
        $mform->addElement('html', $OUTPUT->heading(get_string($this->_customdata['what'].'subscribe', 'app_subscribe')));

        // Adding fieldset.
        $attributes = 'size="50" maxlength="255"';

        $mform->addElement('hidden', 'id'); // Subscribe app instance.
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('name'), $attributes);
        $mform->addRule('name', null, 'required');
        $mform->setType('name', PARAM_TEXT);

        // Associated shop instance.
        $mform->addElement('text', 'shopid', get_string('shop', 'app_subscribe'), $attributes);
        $mform->setType('shopid', PARAM_TEXT);

        // Adding submit and reset button.
        $this->add_action_buttons();
    }

    /**
     * Feeds the form with existing data
     * @param array $defaults
     */
    public function set_data($defaults) {

        $context = get_system_context();

        parent::set_data($defaults);
    }
}
