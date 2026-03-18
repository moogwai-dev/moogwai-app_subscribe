<?php
// This file is part of Moogwai - private project

/**
 * This file contains an event for when a subscription is deleted.
 *
 * @package    app_subscribe
 */

namespace app_subscribe\event;

use moogwai_backoffice\core\event\base;
use moogwai_backoffice\exceptions\CodingException;

/**
 * Event for when a subscription is revoked.
 */
class subscription_deleted extends base {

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
        $mess = "The subscription '$this->objectid' has been revoked by '$this->userid'";
        return $mess;
    }
}
