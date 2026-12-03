<?php
// This file is part of Moogwai - private project

/**
 * Stripe webhook entry point of app_subscribe.
 *
 * Stripe-dedicated alternative to the generic web service entry point : it authenticates Stripe by its
 * signature (no token), then registers the subscriptions through the app_subscribe_subscribe web service function.
 * Declare https://<site>/app/subscribe/stripe/webhook.php as an endpoint in the Stripe dashboard, for the events
 * checkout.session.completed and checkout.session.async_payment_succeeded.
 *
 * @package    app_subscribe
 */

// No debug output in the answer, no session : Stripe is the only caller.
define('NO_DEBUG_DISPLAY', true);
define('WS_SERVER', true);

require('../../../config.php');

use app_subscribe\stripe\webhook_handler;

$handler = new webhook_handler();
$handler->process(file_get_contents('php://input'), $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
