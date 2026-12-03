<?php

global $CFG;
require_once($CFG->dirroot.'/app/subscribe/lib.php');

$string['pluginname'] = 'Subscribe service';

// Capabilities.
$string['subscribe:managesubscribe'] = 'Manage subscribe service instances';
$string['subscribe:manageplan'] = 'Manage plans, plan items and offers';
$string['subscribe:managesubscriptions'] = 'Manage user subscriptions';
$string['subscribe:viewall'] = 'View all plans, offers and subscriptions (read only)';
$string['subscribe:viewplan'] = 'View a subscription plan';
$string['subscribe:viewoffer'] = 'View a subscription offer';
$string['subscribe:applytooffer'] = 'Subscribe to an offer';

// Privacy.
$string['privacy:metadata:subscription'] = 'The subscriptions of users to the offers of subscription plans.';
$string['privacy:metadata:subscription:userid'] = 'The subscribing user.';
$string['privacy:metadata:subscription:planid'] = 'The plan subscribed to.';
$string['privacy:metadata:subscription:offerid'] = 'The offer chosen in the plan.';
$string['privacy:metadata:subscription:durationtime'] = 'The subscribed duration, in months.';
$string['privacy:metadata:subscription:timecreated'] = 'The time the subscription was first taken.';
$string['privacy:metadata:subscription:timemodified'] = 'The start time of the current subscription period.';
$string['privacy:metadata:subscription:admin_suspended'] = 'Whether the subscription has been suspended by an administrator.';
$string['privacy:metadata:subscription:shopbillitemid'] = 'The shop bill item that paid for the subscription (billing data is held by the shop).';
$string['privacy:metadata:subscription:deleted'] = 'Whether the subscription has been revoked.';
$string['privacy:metadata:history'] = 'The history of offer and duration changes of the user subscriptions.';
$string['privacy:metadata:history:subscriptionid'] = 'The subscription changed.';
$string['privacy:metadata:history:fromofferid'] = 'The previous offer.';
$string['privacy:metadata:history:fromdurationtime'] = 'The previous duration.';
$string['privacy:metadata:history:toofferid'] = 'The new offer.';
$string['privacy:metadata:history:todurationtime'] = 'The new duration.';
$string['privacy:metadata:history:timemodified'] = 'The time of the change.';
$string['privacy:metadata:subscribe'] = 'The subscribe service instances, and the user who created them.';
$string['privacy:metadata:subscribe:ownerid'] = 'The user who created the subscribe service instance.';
$string['privacy:metadata:subscribe:name'] = 'The name of the subscribe service instance.';
$string['privacy:metadata:subscribe:timecreated'] = 'The time the subscribe service instance was created.';

$string['addsubscribe'] = 'Add Subscribe instance';
$string['editsubscribe'] = 'Edit Subscribe instance';

$string['available'] = 'Available';
$string['addsubscription'] = 'Add user subscription';
$string['editsubscription'] = 'Update user subscription';
$string['apparence'] = 'Apparence';
$string['backoffice'] = 'Backoffice';
$string['disabled'] = 'Disabled';
$string['gotobackoffice'] = 'Manage subscriptions services';
$string['services'] = 'Services';
$string['features'] = 'Features';
$string['subscribe'] = 'Subscribe !';
$string['subscribes'] = 'Subscribe instances';
$string['noinstances'] = 'No subscribe instances available';
$string['nosubscriptions'] = 'You have no subscription in this site.';
$string['seemore'] = 'See more !';
$string['noplans'] = 'No active plan available at the moment !';
$string['plan'] = 'Subscription plan';
$string['plans'] = 'Subscription plans';
$string['planitems'] = 'Plans items';
$string['newplan'] = 'New plan';
$string['addplan'] = 'Add plan';
$string['editplan'] = 'Edit plan';
$string['exportasyaml'] = 'Export as YAML';
$string['offer'] = 'Plan offer';
$string['offername'] = 'Offer name';
$string['offers'] = 'Offers';
$string['newoffer'] = 'New offer';
$string['addoffer'] = 'Add offer';
$string['editoffer'] = 'Update offer';
$string['planitem'] = 'Plan item';
$string['addplanitem'] = 'Add plan item';
$string['editplanitem'] = 'Edit plan item';
$string['go'] = 'Go';
$string['itemtype'] = 'Item type';
$string['itemvaluetype'] = 'Value type';
$string['itemname'] = 'Item name';
$string['feature'] = 'Feature';
$string['service'] = 'Service';
$string['noplanavailable'] = 'No plan available for subscriptions';
$string['newinstance'] = 'New subscribe service instance';
$string['newplanitem'] = 'New plan item';
$string['addplanitem'] = 'Add plan item';
$string['updateplanitem'] = 'Update plan item';
$string['enabled'] = 'Enabled';
$string['duration'] = 'Duration';
$string['startingdate'] = 'Starting date';
$string['managesubscriptions'] = 'Manage user subscriptions';
$string['subscriptions'] = 'Subscriptions';
$string['mysubscriptions'] = 'My subscriptions';
$string['shop'] = 'Attached shop instance';
$string['shortname'] = 'Short name';
$string['shortname_help'] = 'Shortname is required for web services. It has 16 char length max and should not contain spaces or special chars except \'_\'.';
$string['owner'] = 'Instance owner';
$string['subscribeinstance'] = 'Instance';
$string['offerbgcolor'] = 'Offer background color';
$string['offerbgcolor_desc'] = 'Choose a background color for offer ';
$string['offercolor'] = 'Offer text color';
$string['offercolor_desc'] = 'Choose a text color for offer ';
$string['int'] = 'Integer value';
$string['float'] = 'Decimal value';
$string['bool'] = 'True false value';
$string['string'] = 'Text value';
$string['suspended'] = 'Suspended';
$string['subscribeuser'] = 'Subscribe user';
$string['subscribers'] = 'Subscribers';
$string['todate'] = 'To ';
$string['fromdate'] = 'From ';
$string['minengagement'] = 'Minimum engagement time ';
$string['monthlyrate'] = 'Monthly rate ';
$string['yearlydiscountadmin'] = 'Yearly discount ';
$string['yearlydiscount'] = 'Gain {$a}% by subscribing a full year !';
$string['onemonthoption'] = 'One month';
$string['threemonthsoption'] = 'Three months';
$string['oneyearoption'] = 'One year';
$string['to'] = 'Up to ';
$string['freeoffertext'] = 'You are about to choose a free offer. This offer is indefinite in time, but your will free to delete your account at any time.';

$string['managerrolename'] = 'Subscription manager';
$string['managerroledesc'] = 'Role in charge to manage subscription offers and monitor subscriptions';
$string['subscriberrolename'] = 'Subscriber';
$string['subscriberroledesc'] = 'Role for subscribers';
$string['confirmdeletesubscribe'] = 'Do you really want to delete the subscribe instance "{$a}" ?';
$string['confirmdeleteplan'] = 'Do you really want to delete the plan "{$a}" ? Its items, offers and subscriptions will be deleted too.';
$string['errormonthlyrate'] = 'The monthly rate must be a positive amount (0 for a free offer).';
$string['errormonthlyratedecimals'] = 'The monthly rate accepts at most 2 decimals.';
$string['matrix'] = 'Plan matrix';
$string['matrix_desc'] = 'Each row is a plan item, each column an offer of the plan. Click a value to change it. Items and offers themselves are managed in their own pages.';
$string['matrixnooffers'] = 'This plan has no offer yet : add offers to fill the matrix.';
$string['matrixnoitems'] = 'This plan has no item yet : add plan items to fill the matrix.';
$string['editmatrix'] = 'Edit plan matrix';
$string['notset'] = 'Not set';
$string['free'] = 'Free';
$string['month'] = 'month';
$string['unavailable'] = 'Unavailable';
$string['planitemspasted'] = '{$a} plan item(s) pasted. Offer values must be set in this plan.';
$string['confirmdeleteplanitem'] = 'Do you really want to delete the plan item "{$a}" ?';
$string['confirmdeleteoffer'] = 'Do you really want to delete the offer "{$a}" ?';
$string['enddate'] = 'End date';
$string['active'] = 'Active';
$string['expired'] = 'Expired';

$string['cachedef_pro'] = 'Caches some pro related options and data';

// App binding, offer roles and seats.
$string['cachedef_uservalues'] = 'Plan item values each user is entitled to';
$string['syncseatstask'] = 'Seats and offer roles reconciliation';
$string['privacy:metadata:subscription:ownerid'] = 'The user who paid for the seat and can (re)assign it.';
$string['privacy:metadata:subscription:timestart'] = 'The start of the current validity period of the seat.';
$string['privacy:metadata:subscription:timeend'] = 'The end of the current validity period of the seat.';

$string['noapp'] = 'None (services out of Moogwai)';
$string['appcomponent'] = 'Served app';
$string['appcomponent_help'] = 'The app this subscription service sells. The app declares in its manifest (db/subscribe.php)
the plan item keys it reads and the roles offers can land on. Only installed apps shipping a manifest are proposed.';
$string['appcomponentlocked'] = 'The served app can not be changed while seats are live.';
$string['autoassignbuyer'] = 'Give the first seat to the buyer';
$string['autoassignbuyer_help'] = 'If enabled, the first seat of a purchase that is not given to a designated participant
is assigned to the buyer. Other seats stay unassigned, and the buyer assigns them from the "My seats" page.';

$string['offerrole'] = 'Role given';
$string['offerrole_help'] = 'The app role subscribers to this offer land on, in the context of the app. Only roles declared
by the app manifest and existing in the site are proposed.';
$string['norole'] = 'No role (values only)';
$string['missingrole'] = '{$a} (missing role)';
$string['errorofferrole'] = 'The role {$a} does not exist or is not declared by the app : the offer can not be made available.';

$string['errorseatnotfree'] = 'This seat is already assigned.';
$string['errorseatuser'] = 'This user does not exist.';
$string['errorseatalreadyinplan'] = 'This user already holds a live seat in this plan.';
$string['errorseatusernotfound'] = 'No single account found for "{$a}".';

$string['coverage'] = 'App coverage';
$string['coveragenoapp'] = 'This subscription service serves no app.';
$string['coverageapp'] = 'Served app : {$a}';
$string['coveragenomanifest'] = 'The app {$a} ships no manifest (db/subscribe.php) : no key nor role is declared yet.';
$string['coveragefeatures'] = 'Plan item keys';
$string['coveragedeclared'] = 'Declared by the app';
$string['coverageok'] = 'Implemented and sold';
$string['coveragetypemismatch'] = 'Value type differs from the app declaration';
$string['coveragenotsold'] = 'Implemented, in no plan';
$string['coveragenotimplemented'] = 'Sold, not implemented by the app';
$string['coverageservice'] = 'Service (out of the app)';
$string['importfeaturesinto'] = 'Add the declared keys missing in plan';
$string['importfeatures'] = 'Import';
$string['featuresimported'] = '{$a} plan item(s) imported. Review their public labels.';
$string['coverageroles'] = 'Offer roles';
$string['coverageroleexists'] = 'Exists';
$string['coveragerolemissing'] = 'Not created by the app';
$string['coverageappcontext'] = 'Assignable in app context';
$string['coveragerolecontext'] = 'The role is not allowed at app context level';
$string['coverageoffers'] = 'Offers to review';
$string['coverageofferwithoutrole'] = 'no role given';
$string['coverageofferroleundeclared'] = 'role {$a} is not declared by the app';

$string['myseats'] = 'My seats';
$string['noseats'] = 'You have bought no seat.';
$string['myseats_help'] = 'The seats you bought. Give an unassigned seat by entering the username or email of an existing
account. Releasing a seat takes it back at once from its holder, and makes it available for someone else.';
$string['beneficiary'] = 'Holder';
$string['unassignedseat'] = 'Unassigned seat';
$string['seatwho'] = 'Username or email';
$string['assignseat'] = 'Give seat';
$string['releaseseat'] = 'Release';
$string['confirmreleaseseat'] = 'Take this seat back from {$a} ? The access given by the seat stops at once.';
$string['confirmdeletesubscription'] = 'Do you really want to delete the subscription of {$a}? The seat and the access it gives will be removed.';
$string['seatassigned'] = 'The seat has been given.';
$string['seatreleased'] = 'The seat is free again.';
$string['offerrolenoapp'] = 'This subscription service serves no app yet. <a href="{$a}">Choose the served app</a> to give the offer a role.';
$string['appnotregistered'] = 'not registered in the app table';
$string['errorseatoffer'] = 'This offer does not exist.';
$string['errorseatowner'] = 'The owner user does not exist.';
$string['errorseatperiod'] = 'The end of the period must be after its start.';
$string['subscribeservice'] = 'Subscribe registration API';

$string['errorsubscriptionoverlap'] = 'This user already has a subscription to this offer on an overlapping period. Edit the existing subscription to change its dates.';

$string['stripe'] = 'Stripe endpoint';
$string['stripe_desc'] = 'Endpoint for Stripe webhooks : /app/subscribe/stripe/webhook.php. A Stripe checkout is processed when its product has the metadata "subscribe_code" (or its price the lookup key) set to the code of a Subscribe offer : APPSUBSCRIBE_OFFER&lt;offerid&gt;_M&lt;months&gt;.';
$string['stripe_apikey'] = 'Stripe API secret key';
$string['stripe_apikey_desc'] = 'Secret key (sk_...) used to read the checkout line items.';
$string['stripe_webhooksecret'] = 'Webhook signing secret';
$string['stripe_webhooksecret_desc'] = 'Signing secret (whsec_...) of the Stripe webhook endpoint.';
$string['stripe_serviceuser'] = 'Service user (username)';
$string['stripe_serviceuser_desc'] = 'Account the endpoint runs as. It needs the capability app/subscribe:managesubscriptions in the plans (e.g. a subscription manager).';
$string['stripe_createusers'] = 'Create missing accounts';
$string['stripe_createusers_desc'] = 'A paid checkout whose buyer email matches no account creates the account (manual authentication, password change forced at first login, standard new account mail). Without it, such checkouts fail until the account exists.';

// Notifications.
$string['messageprovider:seatassigned'] = 'A subscription seat has been given to me';
$string['messageprovider:seatrevoked'] = 'A subscription seat has been taken back';
$string['messageprovider:seatexpired'] = 'A subscription has ended';
$string['messageprovider:seatexpiring'] = 'A subscription ends soon';
$string['notifications'] = 'Notifications';
$string['expiryreminderdays'] = 'Expiry reminder (days)';
$string['expiryreminderdays_desc'] = 'Holders and owners are warned this number of days before the end of a subscription. Default 7. Set 0 to disable.';
$string['seatassigned_subject'] = 'A subscription has been given to you : {$a->offer}';
$string['seatassigned_body'] = 'You have been given a seat for the offer "{$a->offer}". It is valid until {$a->date}.';
$string['seatrevoked_subject'] = 'Your subscription has been withdrawn : {$a->offer}';
$string['seatrevoked_body'] = 'Your seat for the offer "{$a->offer}" has been withdrawn.';
$string['seatexpired_subject'] = 'Your subscription has ended : {$a->offer}';
$string['seatexpired_body'] = 'Your subscription to the offer "{$a->offer}" ended on {$a->date}.';
$string['seatexpired_owner_subject'] = 'A subscription you hold has ended : {$a->offer}';
$string['seatexpired_owner_body'] = 'The seat held by {$a->user} for the offer "{$a->offer}" ended on {$a->date}.';
$string['seatexpiring_subject'] = 'Your subscription ends soon : {$a->offer}';
$string['seatexpiring_body'] = 'Your subscription to the offer "{$a->offer}" ends on {$a->date}.';
$string['seatexpiring_owner_subject'] = 'A subscription you hold ends soon : {$a->offer}';
$string['seatexpiring_owner_body'] = 'The seat held by {$a->user} for the offer "{$a->offer}" ends on {$a->date}.';
$string['seatunassigned'] = 'nobody (unassigned seat)';
