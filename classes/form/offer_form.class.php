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
use app_subscribe\context\context_offer;
use app_subscribe\app_binding;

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
class offer_form extends moogwaiform {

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
        $mform->addElement('html', $OUTPUT->heading(get_string($this->_customdata['what'].'offer', 'app_subscribe')));

        // Adding fieldset.
        $attributes = 'size="50" maxlength="255"';
        $shortattributes = 'size="6" maxlength="6"';

        $mform->addElement('text', 'name', get_string('name'), $attributes);
        $mform->addRule('name', null, 'required');
        $mform->setType('name', PARAM_RAW);

        $label = get_string('description');
        $mform->addElement('editor', 'description_editor', $label, '', $this->editoroptions);
        $mform->addHelpButton('description_editor', 'description');
        $mform->addRule('description_editor', null, 'required');

        $mform->addElement('text', 'monthlyrate', get_string('monthlyrate', 'app_subscribe'), $shortattributes);
        $mform->addRule('monthlyrate', null, 'required');
        // Currency amount : localised decimal, 2 digits after the decimal separator (validated below).
        $mform->setType('monthlyrate', PARAM_LOCALISEDFLOAT);

        $mform->addElement('text', 'minengagement', get_string('minengagement', 'app_subscribe'), $shortattributes);
        $mform->addRule('minengagement', null, 'required');
        $mform->setType('minengagement', PARAM_INT);

        $mform->addElement('text', 'yearlydiscount', get_string('yearlydiscount', 'app_subscribe'), $shortattributes);
        $mform->setType('yearlydiscount', PARAM_INT);

        $mform->addElement('advcheckbox', 'available', get_string('available', 'app_subscribe'));

        // The app role subscribers land on. Only roles declared by the app manifest are proposed.
        $binding = app_binding::for_plan((int) ($this->_customdata['planid'] ?? 0));
        if ($binding) {
            $roles = ['' => get_string('norole', 'app_subscribe')] + $binding->get_roles_menu();
            $current = $this->_customdata['rolename'] ?? '';
            if ($current !== '' && !array_key_exists($current, $roles)) {
                $roles[$current] = get_string('missingrole', 'app_subscribe', $current);
            }
            $mform->addElement('select', 'rolename', get_string('offerrole', 'app_subscribe'), $roles);
            $mform->addHelpButton('rolename', 'offerrole', 'app_subscribe');
        } else {
            // No app served : the field stays visible so that the missing binding is explained, and the role
            // already stored is kept.
            $planid = (int) ($this->_customdata['planid'] ?? 0);
            $subscribeid = (int) $DB->get_field('app_subscribe_plan', 'subscribeid', ['id' => $planid]);
            $editurl = new \moogwai_url('/app/subscribe/subscribe/edit_subscribe.php', ['subscribeid' => $subscribeid]);
            $message = get_string('offerrolenoapp', 'app_subscribe', $editurl->out());
            $mform->addElement('static', 'rolenameinfo', get_string('offerrole', 'app_subscribe'), $message);
            $mform->addElement('hidden', 'rolename', '');
            $mform->setType('rolename', PARAM_ALPHANUMEXT);
        }

        // Adding submit and reset button.
        $this->add_action_buttons();
    }

    /**
     * Feeds the form with existing data
     * @param array $defaults
     */
    public function set_data($defaults) {

        // Files are stored in the offer context (see offer_controller and pluginfile).
        $offerid = $defaults->id ?? 0;
        $context = $this->editoroptions['context'];

        $defaults = file_prepare_standard_editor($defaults, 'description', $this->editoroptions, $context, 'app_subscribe',
                                                 'offerdescription', $offerid);

        // Display the stored amount as a localised 2 decimals value (matches PARAM_LOCALISEDFLOAT).
        if (isset($defaults->monthlyrate) && $defaults->monthlyrate !== '') {
            $defaults->monthlyrate = format_float((float) $defaults->monthlyrate, 2);
        }

        parent::set_data($defaults);
    }

    /**
     * Validates the monthly rate : a positive amount with at most 2 decimals.
     * @param array $data
     * @param array $files
     * @return array errors
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $rate = unformat_float($data['monthlyrate'] ?? '', true);
        if ($rate === false || is_null($rate)) {
            $errors['monthlyrate'] = get_string('errormonthlyrate', 'app_subscribe');
        } else if ($rate < 0) {
            $errors['monthlyrate'] = get_string('errormonthlyrate', 'app_subscribe');
        } else if (abs(round($rate, 2) - $rate) > 0.0000001) {
            $errors['monthlyrate'] = get_string('errormonthlyratedecimals', 'app_subscribe');
        }

        // An offer can not be published on a role that does not exist or is not declared by the app.
        $rolename = $data['rolename'] ?? '';
        if ($rolename !== '' && !empty($data['available'])) {
            $binding = app_binding::for_plan((int) ($this->_customdata['planid'] ?? 0));
            $menu = $binding ? $binding->get_roles_menu() : [];
            if (!array_key_exists($rolename, $menu)) {
                $errors['rolename'] = get_string('errorofferrole', 'app_subscribe', $rolename);
            }
        }

        return $errors;
    }
}
