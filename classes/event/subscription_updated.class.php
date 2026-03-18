<?php
// This file is part of Moogwai - private project

/**
 * This file contains an event for when a subscription is updated.
 *
 * @package    app_subscribe
 */

namespace app_subscribe\event;

use moogwai_backoffice\core\event\base;
use moogwai_backoffice\exceptions\CodingException;
use app_subscribe\Subscription;

/**
 * Event for when a subscription is updated.
 */
class subscrition_updated extends base {

    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'w';
        $this->data['objecttable'] = 'app_subscribe_subscription';
    }

    /**
     * Returns description of what happened.
     *
     * @return string
     */
    public function get_description() {
        $mess = "the subscription '$this->objectid' instance of user '$this->userid' has been updated";
        return $mess;
    }

    /**
     * Let developers validate their custom data (such as $this->data['other'], contextlevel, etc.).
     *
     * Throw CodingException or debugging() notice in case of any problems.
     */
    protected function validate_data() {
        if (empty($this->data['other'])) {
            throw new CodingException("subscription_updated needs a subscription as argument for 'other'.");
        }
        if (!$this->data['other'] instanceof Subscription) {
            throw new CodingException("other Should be a Subscription object.");
        }
    }
}
