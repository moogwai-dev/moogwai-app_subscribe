<?php
// This file is part of Moogwai - private project

namespace app_subscribe;

use moogwai_user\hook\extend_user_menu;
use stdClass;
use moogwai_url;

/**
 * Hook callbacks.
 *
 * @package    app_subscribe
 */
class hook_callbacks {

    /**
     * Adds the "My subscriptions" link to the user menu.
     *
     * @param extend_user_menu $hook
     */
    public static function extend_user_menu(extend_user_menu $hook): void {
        $item = new stdClass();
        $item->itemtype = 'link';
        $item->url = new moogwai_url('/app/subscribe/mysubscriptions.php');
        $item->title = get_string('mysubscriptions', 'app_subscribe');
        $item->titleidentifier = 'mysubscriptions,app_subscribe';
        $hook->add_navitem($item);
    }
}
