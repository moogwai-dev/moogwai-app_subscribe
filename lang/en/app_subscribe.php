<?php

global $CFG;
require_once($CFG->dirroot.'/app/subscribe/lib.php');

$string['pluginname'] = 'Subscribe service';
$string['privacy:reason'] = 'The app subscribe does not store user related data';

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

$string['salesrolename'] = 'Sales manager';
$string['salesroledesc'] = 'Role in charge to manage subscription offers and monitor subscriptions';
$string['customerrolename'] = 'Customer';
$string['customerroledesc'] = 'Role for subscribers';

if ('pro' == app_subscribe_supports_feature()) {
    include($CFG->dirroot.'/app/subscribe/pro/lang/en/pro.php');
}

require(__DIR__.'/pro_additional_strings.php');


