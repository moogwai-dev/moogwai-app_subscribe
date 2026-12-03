# Serving an app with app_subscribe

## Chain

```
shop (eventbased handler, product code APPSUBSCRIBE_OFFER<offerid>_M<months>, quantity = seats)
  └─ \shophandler_eventbased\event\item_purchased   (bill item id, code, quantity, buyer, beneficiaries user ids)
       └─ app_subscribe observer → seat_manager::provision_purchase()
            ├─ one seat per beneficiary (renews/switches a live seat of the same plan instead of doubling it)
            ├─ remaining seats unassigned (pool), first one to the buyer if "autoassignbuyer"
            ├─ offer role assigned in the app context (component app_subscribe, itemid = seat id)
            └─ \app_subscribe\event\seat_assigned / seat_revoked   (apps observe these for their own caches)
shop product deleted → \shophandler_eventbased\event\product_deleted → seats of the bill item revoked
```

A seat is a row of `app_subscribe_subscription`: `ownerid` (payer), `userid` (holder, 0 = unassigned),
`offerid`/`planid`, `timestart`/`timeend`. A user holds at most one live seat per plan. Add-on plans
of an app carry their own keys.

## What the app provides

### 1. A manifest: `app/<plugin>/db/subscribe.php`

```php
<?php
defined('MOOGWAI_INTERNAL') || die();

// Keys shared with the plan items (plan item shortname). Never rename a published key: deprecate it.
$features = [
    'app_moodleload_maxsize' => [
        'valuetype' => 'int',           // bool | int | float | string (a list is a comma separated string, 64 chars max)
        'default' => 0,                 // what the app applies when no seat gives the key
        'description' => 'Maximum test size, in simulated users. -1 is unlimited.',
    ],
];

// Roles the app creates and maintains (capabilities), that offers can land on.
// Only "allow" permissions: roles of add-on plans add up.
$roles = [
    'moodleload_baseuse',
    'moodleload_prouse',
];
```

The roles must exist (created by the app install/upgrade) and be assignable at `CONTEXT_APP` level.

### 2. Optionally, the role context: in `app/<plugin>/lib.php`

```php
function app_<plugin>_subscribe_get_context(stdClass $seat) {
    return null; // null : the app context (default). Return a team context for collaborative apps.
}
```

## What the app reads

```php
use app_subscribe\entitlements;

has_capability('app/<plugin>:something', context_app::instance('<plugin>'));      // features carried by the offer role
entitlements::has_feature($USER->id, 'app_<plugin>_option');                       // bool
entitlements::get_value($USER->id, 'app_<plugin>_maxsize', 0);                    // int / float / string
entitlements::get_list($USER->id, 'app_<plugin>_connectors');                     // list options
entitlements::within_limit($USER->id, 'app_<plugin>_maxtests', $counted, 1);       // quota, -1 = unlimited
```

The app counts its own consumption. Values are cached per user and purged on seat changes; the
scheduled task `\app_subscribe\task\sync_seats_task` (hourly) handles expirations and repairs roles.

## Backoffice

- Subscription service: choose the served app (frozen while seats are live), buyer auto assignment.
- Offer: role given (declared roles only; an offer can not be made available on a missing role).
- App coverage page (icon on the services list): keys sold but not implemented, keys implemented but
  in no plan, type mismatches, roles missing; imports the declared keys into a plan.
- My seats (`/app/subscribe/myseats.php`): owners give unassigned seats and release assigned ones.

## Registering subscriptions from outside (web service)

External services (marketing front ends, other billing solutions) register subscriptions with the web
service function `app_subscribe_subscribe` (service "Subscribe registration API", disabled by default,
restricted users, capability `app/subscribe:managesubscriptions` in the plan context).

| Parameter | |
|---|---|
| `userid` | subscriber (seat holder). 0 : unassigned seat |
| `ownerid` | payer (0 : the subscriber) |
| `offerid` | the offer. The plan is deduced from it |
| `timestart` / `timeend` | explicit period (0 : start now / computed from `duration`) |
| `duration` | months, when no end is given (0 : no end) |
| `transactionid` | id of the transaction in the calling system, stored on the seat (48 chars max, empty : none) |

Returns `seatid`, `status` (`created`, `renewed`, `switched`, `existing`), `planid`, `offerid`, `userid`,
`timestart`, `timeend`, `transactionid`. A subscriber holding a live seat in the plan has it renewed or switched; replaying
a call with the same transaction id, subscriber and offer returns the existing seat. Roles, caches and `seat_assigned`
events are handled exactly as for shop purchases : both go through `seat_manager::register_seat()`.

## Registering subscriptions from Stripe (webhook endpoint)

`/app/subscribe/stripe/webhook.php` is a Stripe-dedicated entry point, alternative to the generic web service
endpoint. Stripe is authenticated by its signature (no token); the seats are then registered through the web service
function `app_subscribe_subscribe` (`external::subscribe`), run as a configured service user.

Setup : in the plugin settings, give the Stripe secret API key, the webhook signing secret and the service user
(username, needs `app/subscribe:managesubscriptions` in the plans). In the Stripe dashboard, add the endpoint for
`checkout.session.completed` and `checkout.session.async_payment_succeeded`.

Matching : a Checkout line is processed when the metadata `subscribe_code` of its Stripe product (or the lookup key
of its price) is a shop-like offer code `APPSUBSCRIBE_OFFER<offerid>_M<months>`. Other lines are ignored. Quantity = seats.

Buyer : `client_reference_id` of the Checkout session when it is a user id, else the user having the customer email.
A buyer without account gets one (setting `stripe_createusers`, on by default) : username = email, names from the Payment Link custom fields
`firstname` / `lastname` or from the customer name, manual auth, password change forced at first login, standard new account mail.
Missing names leave the profile incomplete, so the first login goes through the profile form.
First seat to the buyer when the subscription service has `autoassignbuyer`, the others to the buyer's pool.

Replays : the Stripe payment intent (or invoice) id is the seat `transactionid`; a replayed event creates no new seat.
Answers : 400 invalid signature, 500 valid event that could not be processed (Stripe retries), 200 otherwise.
Not handled yet : renewals (`invoice.paid`), cancellations and refunds.
