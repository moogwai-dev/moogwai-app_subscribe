<?php
// This file is part of Moogwai - private project
/**
 * Controller for offers.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\backoffice;

defined('MOOGWAI_INTERNAL') || die();

use app_subscribe\Offer;
use StdClass;
use moogwai_url;
use moogwai_backoffice\core\context\context_app;
use app_subscribe\context\context_offer;
use moogwai_backoffice\exceptions\CodingException;

// Note that other use cases are handled by the offer/offers.php script.

/**
 * An MVC controller for offers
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
class offer_controller {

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
            $this->data->id = optional_param('offerid', 0, PARAM_INT); // From URL context.
            $this->received = true;
            return;
        } else {
            $this->data = new StdClass();
        }

        switch ($cmd) {
            case 'deleteoffer':
                $this->data->offerid = required_param('offerid', PARAM_INT);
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

        if ($this->cmd == 'deleteoffer') {
            // If master offer, must delete all slaves.
            $theoffer = Offer::instance($this->data->offerid, true);
            $theoffer->delete();

            return new moogwai_url('/app/subscribe/offers.php', ['planid' => $theoffer->planid]);
        }

        if ($this->cmd == 'edit' || $this->cmd == 'add') {

            $offer = $this->data;

            $offer->descriptionformat = $offer->description_editor['format'];
            $offer->description = $offer->description_editor['text'];
            $offer->timemodified = time();
            // Currency amount, 2 decimals (the form validated the input).
            $offer->monthlyrate = round((float) ($offer->monthlyrate ?? 0), 2);

            if (empty($offer->id)) {
                // Creating new.
                $offer->timecreated = time();
                $offer->deleted = 0;
                $maxordering = $DB->get_field('app_subscribe_offer', 'MAX(ordering)', ['planid' => $offer->planid]);
                $offer->ordering = $maxordering + 1;
                $offer->id = $DB->insert_record('app_subscribe_offer', $offer);
                $rolechanged = false;
            } else {
                // Updating.
                $formerrole = $DB->get_field('app_subscribe_offer', 'rolename', ['id' => $offer->id]);
                $rolechanged = isset($offer->rolename) && $offer->rolename !== $formerrole;
                $DB->update_record('app_subscribe_offer', $offer);
            }

            // Process text fields from editors.
            if ($this->mform) {

                $context = context_offer::instance($offer->id);

                // When playing tests we do not have form.
                $draftideditor = file_get_submitted_draft_itemid('description_editor');
                $offer->description = file_save_draft_area_files($draftideditor, $context->id, 'app_subscribe', 'offerdescription',
                                                                $offer->id, ['subdirs' => true], $offer->description);
                $offer = file_postupdate_standard_editor($offer, 'description', $this->mform->editoroptions,
                                $context, 'app_subscribe', 'offerdescription', $offer->id);

                $DB->update_record('app_subscribe_offer', $offer);
            }

            if ($rolechanged) {
                // Seat holders switch to the new role.
                \app_subscribe\seat_manager::sync_offer((int) $offer->id);
            }

            return Offer::instance($offer);
        }
    }

    /**
     * Info about use cases. Experimental
     */
    public static function info() {
        return [
            'deleteoffer' => ['offerid' => 'ID of offer to delete'],
            'edit' => [
                'offerid' => 'Numeric ID for update',
                'name' => 'String',
                'description_editor' => 'Array of text,format,itemid',
                'enabled' => 'Boolean',
            ],
        ];
    }
}
