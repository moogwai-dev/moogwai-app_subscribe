<?php
// This file is part of Moogwai - private project
/**
 * Controller for subscriptions (backoffice).
 *
 * @package     app_subscribe
 */
namespace app_subscribe\backoffice;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use moogwai_url;
use app_subscribe\Subscription;
use app_subscribe\seat_manager;
use app_subscribe\exceptions\SubscribeException;
use app_subscribe\context\context_offer;
use app_subscribe\event\subscription_created;
use app_subscribe\event\subscription_updated;
use moogwai_backoffice\exceptions\CodingException;

/**
 * An MVC controller for subscriptions
 * phpcs:disable moogwai.Commenting.ValidTags.Invalid
 */
class subscription_controller {

    /** @var string Action code */
    protected $cmd;

    /** @var object Action data */
    protected $data;

    /** @var bool Marks data has been received */
    protected $received;

    /** @var object May be unused. */
    protected $mform;

    /**
     * Receives all needed parameters from outside for each action case.
     * @param string $cmd the action keyword
     * @param array|object $data incoming parameters from form.
     * @param object $mform optionnaly the form that is receiving data.
     */
    public function receive($cmd, $data = [], $mform = null) {

        $this->cmd = $cmd;
        $this->mform = $mform;

        if (!empty($data)) {
            $this->data = (object)$data; // From form.
            $this->data->planid = required_param('planid', PARAM_INT); // From URL context.
            $this->data->id = optional_param('id', 0, PARAM_INT); // From URL context.
            $this->received = true;
            return;
        }

        $this->data = new StdClass();
        switch ($cmd) {
            case 'delete':
                $this->data->id = required_param('id', PARAM_INT);
                $this->data->planid = required_param('planid', PARAM_INT);
                break;
        }

        $this->received = true;
    }

    /**
     * Processes the action
     */
    public function process() {
        global $DB;

        if (!$this->received) {
            throw new CodingException('Data must be received in controller before operation. this is a programming error.');
        }

        if ($this->cmd == 'delete') {
            $subscription = Subscription::instance($this->data->id, true);
            $subscription->delete();
            return new moogwai_url('/app/subscribe/subscription/subscriptions.php', ['planid' => $this->data->planid]);
        }

        if ($this->cmd == 'edit') {
            $data = $this->data;

            // The offer must belong to the plan.
            $DB->get_record('app_subscribe_offer', ['id' => $data->offerid, 'planid' => $data->planid, 'deleted' => 0],
                'id', MUST_EXIST);

            $rec = new StdClass();
            $rec->userid = $data->userid;
            $rec->planid = $data->planid;
            $rec->offerid = $data->offerid;
            $rec->durationtime = (int) $data->durationtime;
            $rec->timemodified = time();
            // The form start date opens a period of durationtime months.
            $rec->timestart = (int) $data->timemodified;
            $rec->timeend = seat_manager::period_end($rec->timestart, $rec->durationtime);
            $rec->admin_suspended = empty($data->admin_suspended) ? 0 : 1;

            // A user holds an offer once for a given period. Adding is idempotent, editing cannot collide with another seat.
            $conflict = seat_manager::find_overlap((int) $rec->userid, (int) $rec->offerid, $rec->timestart, $rec->timeend,
                (int) $data->id);
            if ($conflict) {
                $identical = empty($data->id) && $conflict->timestart == $rec->timestart && $conflict->timeend == $rec->timeend;
                if ($identical) {
                    return Subscription::instance($conflict->id);
                }
                throw new SubscribeException('errorsubscriptionoverlap', 'app_subscribe');
            }

            $before = null;
            if (empty($data->id)) {
                $rec->ownerid = $rec->userid; // Seats given in the backoffice are owned by their beneficiary.
                $rec->timecreated = time();
                $rec->shopbillitemid = 0;
                $rec->deleted = 0;
                $rec->id = $DB->insert_record('app_subscribe_subscription', $rec);
                $eventclass = subscription_created::class;
            } else {
                $rec->id = $data->id;
                $before = $DB->get_record('app_subscribe_subscription', ['id' => $rec->id], '*', MUST_EXIST);
                $DB->update_record('app_subscribe_subscription', $rec);
                $eventclass = subscription_updated::class;
            }

            $event = $eventclass::create([
                'objectid' => $rec->id,
                'context' => context_offer::instance($rec->offerid),
                'relateduserid' => $rec->userid,
                'other' => ['offerid' => $rec->offerid, 'planid' => $rec->planid, 'duration' => $rec->durationtime],
            ]);
            $event->trigger();

            // Offer role, caches and seat events.
            seat_manager::on_seat_edited($before, $rec->id);

            return Subscription::instance($rec->id);
        }
    }
}
