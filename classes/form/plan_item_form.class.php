<?php
// This file is part of Moogwai - private project
/**
 * Defines form to add or edit a subscription offer
 *
 * @package     app_subscribe
 */
namespace app_subscribe\form;

// Security.

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\form\moogwaiform;
use moogwai_backoffice\core\context\context_app;

/**
 * A form to edit offer offers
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
class plan_item_form extends moogwaiform {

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
        $mform->addElement('html', $OUTPUT->heading(get_string($this->_customdata['what'].'planitem', 'app_subscribe')));

        // Adding fieldset.
        $attributes = 'size="50" maxlength="255"';
        $shortattributes = 'size="16" maxlength="128"';

        $mform->addElement('text', 'name', get_string('name'), $attributes);
        $mform->addRule('name', null, 'required');
        $mform->setType('name', PARAM_RAW);

        $mform->addElement('text', 'shortname', get_string('shortname', 'app_subscribe'), $shortattributes);
        $mform->addHelpButton('shortname', 'shortname', 'app_subscribe');
        $mform->setType('shortname', PARAM_TEXT);
        $mform->addRule('shortname', null, 'required');

        $options = [
            'feature' => get_string('feature', 'app_subscribe'),
            'service' => get_string('service', 'app_subscribe'),
        ];
        $mform->addElement('select', 'itemtype', get_string('itemtype', 'app_subscribe'), $options);
        $mform->addRule('itemtype', null, 'required');

        $options = [
            'bool' => get_string('bool', 'app_subscribe'),
            'int' => get_string('int', 'app_subscribe'),
            'float' => get_string('float', 'app_subscribe'),
            'string' => get_string('string', 'app_subscribe'),
        ];
        $mform->addElement('select', 'itemvaluetype', get_string('itemvaluetype', 'app_subscribe'), $options);
        $mform->addRule('itemvaluetype', null, 'required');

        // Adding submit and reset button.
        $this->add_action_buttons();
    }

}
