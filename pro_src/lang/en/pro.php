<?php
// This file is part of Moogwai - private project

defined('MOOGWAI_INTERNAL') || die();

$string['activationoption'] = 'Activation option';
$string['emulatecommunity'] = '<a name="getsupportlicense"></a>Emulate the community version.';
$string['emulatecommunity_desc'] = 'Switches the code to the community version. The result will be more compatible, but some features will not be available anymore.';
$string['getlicensekey'] = 'Get support license key';
$string['getlicensekey_desc'] = 'In some case, integrators (or administrators) can self-register the support license of the pro part of this plugin.
<br><a href="{$a}">Goto register form</a>';
$string['licensestatus'] = 'Pro license status';
$string['licensekey'] = 'Pro license key';
$string['licensekey_desc'] = 'Input here the product license key you got from your provider';
$string['licenseprovider'] = 'Pro License provider';
$string['licenseprovider_desc'] = 'Input here your provider key';
$string['partnerkey'] = 'Distributor Partner Key';
$string['provider'] = 'Support provider';
$string['specificprosettings'] = 'Specific pro settings';
$string['errorjson'] = 'Error : Json response was empty or not parsable.';
$string['errorresponse'] = 'Error : Provider response is valid but remote error : {$a}';
$string['errornokeygenerated'] = 'Error : No key generated';
$string['erroremptydistributorkey'] = 'Distributor key is empty';
$string['erroremptyprovider'] = 'Provider is empty';
$string['errornodistributorkey'] = 'No distributor key provided';
$string['errornooptions'] = 'Error : No activation options found.';
$string['options'] = 'Activation options';
$string['noproaccess'] = 'This is the "pro" zone. "Pro" zone is NOT activated.';
$string['start'] = 'Distributor identification';
$string['continue'] = 'Continue';
$string['activate'] = 'Activate';
$string['chooseoption'] = 'Choose an option...';

$string['provider_help'] = 'Support provider ID. This ID identifies the support provider provinding level3 support and mid/long term continuity warranty.';
$string['partnerkey_help'] = 'The partner key has been given to the technical staff responsible of the plugin\'s installation and activation.';

$string['emptysupportlicensemessage'] = '<div class="licensing">-- Pro licensed version --<br/>This plugin is being used in "pro" version
without support license key for demonstration. It will have limited features.</div>';

$string['emulatecommunity_desc'] = 'If enabled, the plugin will behave as the public community version.
This will increase compatibility with other implementations but will loose features !';

$string['activationoption_help'] = 'This plugin may have several activation options such as license duration, renew product, etc. Choose the best fit to your situation.';

// Include pro side additional specific strings.
include(__DIR__.'/pro_additional_strings.php');