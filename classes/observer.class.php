<?php
// This file is part of Moogwai - private project

/**
 * Events.
 *
 * @package    app_subscribe
 */
namespace app_subscribe;

defined('MOOGWAI_INTERNAL') || die();

use app_shop\event\item_purchased;
use app_shop\BillItem;
use app_shop\Customer;
use app_subscribe\Subscription;
use app_subscribe\context\context_offer;
use app_subscribe\event\subscription_created;
use app_subscribe\event\subscription_updated;

class observer {

    /**
     * Some item has been purchased in the app_shop serving this subscribe plan provider instance.
     * So first check it is for us, than validate a subscription record for the user.
     */
    public function on_item_purchased(item_purchased $event) {

        // Get an offer that matches the Offer name shame : APPSUBSCRIBE_OFFER(\d+)_M(1|3|12)
        $billitem = new BillItem($event->other->id); // Full featured Bill Item
        $productcode = $billitem->catalogitem->code ?? '';
        if (preg_match('/APPSUBSCRIBE_OFFER(\d+)_M(1|3|12)/', $productcode, $matches)) {
            $offer = Offer::instance($matches[1]);
            $duration = Offer::instance($matches[2]);
            $customer = new Customer($billitem->bill->customerid);
            $user = $DB->get_record('user', ['id' => $customer->hasaccount]);

            if (!$subscription = Subscription::instance_by_plan($offer->planid)) {
                // We have an offer and no previous subscription in the plan, so subscribe for user.
                $subscription = new Subscription();
                $subscription->userid = $user->id;
                $subscription->planid = $offer->planid;
                $subscription->timecreated = time();
            }

            $subscription->offerid = $offer->id;
            $subscription->durationtime = $duration;
            $subscription->timemodified = time(); // Base of the subscription validity
            $subscription->admin_suspended = 0;
            $subscription->shopbillitemid = $billitem->id;
            $subscription->deleted = 0;

            $subscriptionid = $subscription->save();

            $context = context_offer::instance($offer->id);
            $eventparams = [
                'objectid' => $subscriptionid,
                'context' => $context,
                'other' => $subscription
            ];
            $event = subscription_created::create($eventparams);
            $event->trigger();
        }

    }
}