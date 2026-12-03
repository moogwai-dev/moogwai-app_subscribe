<?php
// This file is part of Moogwai - private project

/**
 * Event seat_revoked.
 *
 * @package    app_subscribe
 */

namespace app_subscribe\event;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\event\base;
use moogwai_backoffice\exceptions\CodingException;

/**
 * A seat (a subscription row) has been taken back from user 'relateduserid'.
 *
 * Apps observe this event to refresh what they derive from the seat (caches...).
 * Offer roles are already handled by subscribe when the event is fired.
 *
 * objectid : the seat (app_subscribe_subscription id)
 * relateduserid : the beneficiary
 * other : offerid, planid, subscribeid, appcomponent (may be empty)
 */
class seat_revoked extends base {

    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['objecttable'] = 'app_subscribe_subscription';
    }

    /**
     * Returns description of what happened.
     * @return string
     */
    public function get_description() {
        return "The seat '$this->objectid' has been taken back from user '$this->relateduserid'";
    }

    /**
     * Validates custom data.
     */
    protected function validate_data() {
        if (empty($this->data['relateduserid'])) {
            throw new CodingException("seat_revoked needs a 'relateduserid'.");
        }
        if (empty($this->data['other']['offerid']) || empty($this->data['other']['planid'])) {
            throw new CodingException("seat_revoked needs 'offerid' and 'planid' in 'other'.");
        }
    }
}
