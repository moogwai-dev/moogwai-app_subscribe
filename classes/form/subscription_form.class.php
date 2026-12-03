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
class subscription_form extends moogwaiform {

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
        $mform->addElement('html', $OUTPUT->heading(get_string($this->_customdata['what'].'subscription', 'app_subscribe')));

        // Adding fieldset.
        $attributes = 'size="50" maxlength="255"';

        $mform->addElement('hidden', 'id'); // Subscribe app instance.
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'planid'); // Subscribe plan instance.
        $mform->setType('planid', PARAM_INT);

        // User
        $users = [];
        $userrecs = $DB->get_records('user', ['deleted' => 0, 'suspended' => 0], 'lastname,firstname', 'id,firstname,lastname');
        foreach ($userrecs as $u) {
            $users[$u->id] = $u->lastname.' '.$u->firstname;
        }
        $mform->addElement('searchableselector', 'userid', get_string('user'), $users);

        // Associated offer.
        $choice = $this->_customdata['offers'];
        $mform->addElement('select', 'offerid', get_string('offer', 'app_subscribe'), $choice);

        $durations = [
            '1' => get_string('onemonthoption', 'app_subscribe'),
            '3' => get_string('threemonthsoption', 'app_subscribe'),
            '12' => get_string('oneyearoption', 'app_subscribe'),
        ];
        $mform->addElement('select', 'durationtime', get_string('duration', 'app_subscribe'), $durations);

        $mform->addElement('date_time_selector', 'timemodified', get_string('startingdate', 'app_subscribe'));

        $mform->addElement('advcheckbox', 'admin_suspended', get_string('suspended', 'app_subscribe'), 0);

        // Adding submit and reset button.
        $this->add_action_buttons();
    }

    /**
     * Refuses a second subscription of a user to an offer on an overlapping period.
     * Re-adding exactly the same subscription is accepted : the controller then does nothing (idempotence).
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $start = (int) $data['timemodified'];
        $end = seat_manager::period_end($start, (int) $data['durationtime']);
        $id = (int) ($data['id'] ?? 0);
        $conflict = seat_manager::find_overlap((int) $data['userid'], (int) $data['offerid'], $start, $end, $id);
        if ($conflict) {
            $identical = !$id && $conflict->timestart == $start && $conflict->timeend == $end;
            if (!$identical) {
                $errors['timemodified'] = get_string('errorsubscriptionoverlap', 'app_subscribe');
            }
        }

        return $errors;
    }

    /**
     * Feeds the form with existing data
     * @param array $defaults
     */
    public function set_data($defaults) {

        parent::set_data($defaults);
    }
}
