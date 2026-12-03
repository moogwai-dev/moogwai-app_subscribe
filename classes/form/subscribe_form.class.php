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
use app_subscribe\app_binding;
use app_subscribe\seat_manager;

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
            'context' => $appcontext,
        ];

        $mform =& $this->_form;

        // Adding title and description.
        $mform->addElement('html', $OUTPUT->heading(get_string($this->_customdata['what'].'subscribe', 'app_subscribe')));

        // Adding fieldset.
        $attributes = 'size="50" maxlength="255"';

        $mform->addElement('hidden', 'id'); // Subscribe app instance.
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'subscribeid');
        $mform->setType('subscribeid', PARAM_INT);

        $mform->addElement('text', 'name', get_string('name'), $attributes);
        $mform->addRule('name', null, 'required');
        $mform->setType('name', PARAM_RAW);

        // Associated shop instance.
        $mform->addElement('text', 'shopid', get_string('shop', 'app_subscribe'), $attributes);
        $mform->setType('shopid', PARAM_INT);

        // The app served : gives the plan item keys, the offer roles and the role context.
        $apps = ['' => get_string('noapp', 'app_subscribe')] + app_binding::get_bindable_apps();
        $current = $this->_customdata['appcomponent'] ?? '';
        if ($current !== '' && !array_key_exists($current, $apps)) {
            // Bound app without manifest any more : keep it visible.
            $apps[$current] = $current;
        }
        $mform->addElement('select', 'appcomponent', get_string('appcomponent', 'app_subscribe'), $apps);
        $mform->addHelpButton('appcomponent', 'appcomponent', 'app_subscribe');
        if (seat_manager::count_live_seats((int) ($this->_customdata['subscribeid'] ?? 0))) {
            // Changing the app would orphan the roles given and the keys read by the app.
            $mform->hardFreeze('appcomponent');
            $mform->addElement('static', 'appcomponentlocked', '', get_string('appcomponentlocked', 'app_subscribe'));
        }

        $mform->addElement('advcheckbox', 'autoassignbuyer', get_string('autoassignbuyer', 'app_subscribe'));
        $mform->addHelpButton('autoassignbuyer', 'autoassignbuyer', 'app_subscribe');
        $mform->setDefault('autoassignbuyer', 1);

        // Adding submit and reset button.
        $this->add_action_buttons();
    }

    /**
     * Feeds the form with existing data
     * @param array $defaults
     */
    public function set_data($defaults) {

        parent::set_data($defaults);
    }
}
