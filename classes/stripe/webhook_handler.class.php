<?php
// This file is part of Moogwai - private project

/**
 * Stripe webhook handler of app_subscribe.
 *
 * A Stripe product matches a Subscribe offer by its code, which uses the same scheme as the shop product codes :
 * APPSUBSCRIBE_OFFER<offerid>_M<months>. The code is read from the metadata "subscribe_code" of the Stripe product,
 * or else from the lookup key of the Stripe price. Subscribe does the rest : seats are registered through the
 * web service function app_subscribe_subscribe (external::subscribe), so roles, caches and events are the same as
 * for a shop purchase.
 *
 * @package     app_subscribe
 */
namespace app_subscribe\stripe;

defined('MOOGWAI_INTERNAL') || die;

use Exception;
use app_subscribe\observer;
use app_subscribe\external\external;
use moogwai_backoffice\exceptions\MoogwaiException;
use moogwai_backoffice\session\manager as session_manager;
use moogwai_backoffice\utilities\text;

/**
 * @SuppressWarnings(PHPMD.ExitExpression)
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 */
class webhook_handler {

    /** @var string Stripe API version the handler is written for (line items expansion). */
    const API_VERSION = '2022-11-15';

    /** @var string[] events which register subscriptions. */
    const CHECKOUT_EVENTS = ['checkout.session.completed', 'checkout.session.async_payment_succeeded'];

    /**
     * Entry point : authenticates the call, dispatches the event and answers to Stripe.
     *
     * 400 : not a valid Stripe call. 500 : valid event we could not process (Stripe will retry and the failure
     * shows in the Stripe dashboard). 200 : processed, or not concerning us.
     *
     * @param string $payload the raw request body.
     * @param string $signature the Stripe-Signature header.
     */
    public function process(string $payload, string $signature) {
        try {
            $this->load_stripe();
            $secret = (string) get_config('app_subscribe', 'stripe_webhooksecret');
            if ($secret === '' || $signature === '') {
                $this->answer(400, 'Webhook secret not configured or signature missing');
            }
            \Stripe\Stripe::setApiKey((string) get_config('app_subscribe', 'stripe_apikey'));
            \Stripe\Stripe::setApiVersion(self::API_VERSION);
            $event = \Stripe\Webhook::constructEvent($payload, $signature, $secret);
        } catch (\UnexpectedValueException $e) {
            $this->answer(400, 'Invalid payload');
        } catch (\Stripe\Error\SignatureVerification $e) {
            $this->answer(400, 'Invalid signature');
        } catch (Exception $e) {
            $this->trace('[ERROR] '.$e->getMessage());
            $this->answer(500, 'Webhook configuration error');
        }

        if (!in_array($event->type, self::CHECKOUT_EVENTS)) {
            $this->answer(200, 'Event ignored');
        }

        try {
            $seats = $this->process_checkout($event->data->object);
            $this->answer(200, 'Processed, seats : '.implode(',', $seats));
        } catch (Exception $e) {
            $this->trace("[ERROR] {$event->id} ({$event->type}) : ".$e->getMessage());
            $this->answer(500, 'Processing failed');
        }
    }

    /**
     * Registers the subscriptions of a paid Checkout session.
     * @param object $session the Stripe Checkout session of the event.
     * @return int[] ids of the seats of the session.
     */
    protected function process_checkout($session): array {

        if (!in_array($session->payment_status, ['paid', 'no_payment_required'])) {
            // Delayed payment methods : the async_payment_succeeded event comes later.
            return [];
        }

        // The event does not carry the line items : fetch them, with their product.
        $session = \Stripe\Checkout\Session::retrieve([
            'id' => $session->id,
            'expand' => ['line_items', 'line_items.data.price.product'],
        ]);

        $transactionid = $this->get_transaction_id($session);
        $seatids = [];
        $buyerid = 0;

        foreach ($session->line_items->data as $line) {
            $code = $this->get_product_code($line);
            if (!preg_match(observer::PRODUCT_CODE_PATTERN, $code, $matches)) {
                // Not a Subscribe product.
                continue;
            }
            if (!$buyerid) {
                $this->set_service_user();
                $buyerid = $this->resolve_buyer($session);
            }
            $seatids = array_merge($seatids, $this->register_line((int) $matches[1], (int) $matches[2],
                max(1, (int) $line->quantity), $buyerid, $transactionid));
        }

        return $seatids;
    }

    /**
     * Registers the seats of one line, through the web service function. Seats are not registered twice when
     * Stripe replays the event (unassigned seats are not idempotent in Subscribe, so they are counted here).
     *
     * @param int $offerid the Subscribe offer.
     * @param int $months duration of the seats.
     * @param int $quantity number of seats bought.
     * @param int $buyerid the payer.
     * @param string $transactionid the Stripe transaction.
     * @return int[] seat ids.
     */
    protected function register_line(int $offerid, int $months, int $quantity, int $buyerid, string $transactionid): array {
        global $DB;

        $offer = $DB->get_record('app_subscribe_offer', ['id' => $offerid, 'deleted' => 0]);
        if (!$offer) {
            throw new MoogwaiException("Stripe product points to unknown offer $offerid");
        }

        $key = ['offerid' => $offerid, 'transactionid' => $transactionid, 'deleted' => 0];
        $seatids = array_keys($DB->get_records('app_subscribe_subscription', $key, 'id', 'id'));
        $left = $quantity - count($seatids);
        if ($left <= 0) {
            return $seatids;
        }

        // The first seat goes to the buyer when the subscription service asks so.
        $plan = $DB->get_record('app_subscribe_plan', ['id' => $offer->planid], 'id, subscribeid', MUST_EXIST);
        $autoassign = $DB->get_field('app_subscribe', 'autoassignbuyer', ['id' => $plan->subscribeid]);
        $buyerhasone = $DB->record_exists('app_subscribe_subscription', $key + ['userid' => $buyerid]);
        if ($autoassign && !$buyerhasone) {
            $seatids[] = $this->subscribe($buyerid, $buyerid, $offerid, $months, $transactionid);
            $left--;
        }
        // The others go to the pool of the buyer.
        for (; $left > 0; $left--) {
            $seatids[] = $this->subscribe(0, $buyerid, $offerid, $months, $transactionid);
        }

        return array_unique($seatids);
    }

    /**
     * Calls the web service function app_subscribe_subscribe.
     * @return int the seat id.
     */
    protected function subscribe(int $userid, int $ownerid, int $offerid, int $months, string $transactionid): int {
        $result = external::subscribe($userid, $ownerid, $offerid, 0, 0, $months, $transactionid);
        $this->trace("[$transactionid] offer $offerid, user $userid : seat {$result['seatid']} {$result['status']}");
        return (int) $result['seatid'];
    }

    /**
     * Runs as the configured service user, as a web service call would do with its token : the capability
     * app/subscribe:managesubscriptions is checked by the function itself.
     */
    protected function set_service_user() {
        global $DB;

        $username = (string) get_config('app_subscribe', 'stripe_serviceuser');
        $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0, 'suspended' => 0]);
        if ($username === '' || !$user) {
            throw new MoogwaiException('Stripe service user is not configured');
        }
        session_manager::set_user($user);
    }

    /**
     * The payer : the user id put by the front in client_reference_id when it created the Checkout session,
     * else the user having the email of the Stripe customer. Stripe having validated the payment, a buyer without
     * account gets one (setting stripe_createusers).
     * @return int user id.
     */
    protected function resolve_buyer($session): int {
        global $DB;

        $ref = (string) $session->client_reference_id;
        if (ctype_digit($ref) && $DB->record_exists('user', ['id' => (int) $ref, 'deleted' => 0])) {
            return (int) $ref;
        }

        $email = text::strtolower(trim((string) ($session->customer_details->email ?? '')));
        if ($email === '') {
            throw new MoogwaiException("No buyer email in session {$session->id}");
        }

        $users = $this->get_users_by_email($email);
        if (count($users) == 1) {
            return (int) key($users);
        }
        if (count($users) > 1) {
            throw new MoogwaiException("Ambiguous buyer : several accounts have the email of session {$session->id}");
        }
        if ((string) get_config('app_subscribe', 'stripe_createusers') === '0') {
            throw new MoogwaiException("Unknown buyer of session {$session->id} and account creation is off");
        }
        return $this->create_buyer($session, $email);
    }

    /**
     * Not deleted accounts having an email.
     * @param string $email lowercase email.
     * @return array records (id only) indexed by id.
     */
    protected function get_users_by_email(string $email): array {
        global $DB;

        return $DB->get_records_select('user', 'LOWER(email) = :email AND deleted = 0', ['email' => $email], 'id', 'id');
    }

    /**
     * Creates the account of a buyer. The account is a standard manual one : the buyer receives the standard new
     * account mail, is forced to change the password at the first login, and to complete the profile when the names
     * could not be captured (an account without first or last name is "not fully set up").
     *
     * @param object $session the Stripe Checkout session.
     * @param string $email lowercase email of the buyer.
     * @return int the new user id.
     */
    protected function create_buyer($session, string $email): int {
        global $CFG, $DB;

        require_once($CFG->dirroot.'/user/lib.php');

        list($firstname, $lastname) = $this->get_buyer_names($session, $email);
        $user = (object) [
            'username' => $this->make_username($email),
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'email' => $email,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'country' => (string) ($session->customer_details->address->country ?? ''),
            'password' => generate_password(),
        ];
        $lang = clean_param(substr((string) ($session->locale ?? ''), 0, 2), PARAM_LANG);
        if ($lang) {
            $user->lang = $lang;
        }

        try {
            $userid = user_create_user($user, true, true);
        } catch (Exception $e) {
            // A concurrent delivery of the same event may have created the account.
            $users = $this->get_users_by_email($email);
            if (count($users) == 1) {
                return (int) key($users);
            }
            throw $e;
        }

        $created = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
        set_user_preference('auth_forcepasswordchange', 1, $created);
        $this->trace("Account {$created->username} ($userid) created for session {$session->id}");

        try {
            // Standard new account mail : identifier and first password.
            setnew_password_and_mail($created);
        } catch (Exception $e) {
            // The account exists and the seat is going to be registered : the buyer can use "forgotten password".
            $this->trace("[ERROR] Welcome mail failed for user $userid : ".$e->getMessage());
        }

        return (int) $userid;
    }

    /**
     * First and last name of the buyer : the custom fields "firstname" and "lastname" of the Checkout session
     * when the Payment Link collects them, else the customer name given at payment (first word / the rest), else
     * the part of the email before "@" as first name.
     * @return string[] firstname, lastname.
     */
    protected function get_buyer_names($session, string $email): array {

        $first = '';
        $last = '';
        foreach (($session->custom_fields ?? []) as $field) {
            $value = trim((string) ($field->text->value ?? ''));
            if (($field->key ?? '') === 'firstname') {
                $first = $value;
            } else if (($field->key ?? '') === 'lastname') {
                $last = $value;
            }
        }

        $name = trim((string) ($session->customer_details->name ?? ''));
        if ($name !== '' && ($first === '' || $last === '')) {
            $parts = preg_split('/\s+/', $name, 2);
            if ($first === '' && $last === '') {
                $first = $parts[0];
                $last = $parts[1] ?? '';
            } else if ($first === '') {
                $first = $parts[0];
            } else {
                $last = $name;
            }
        }
        if ($first === '') {
            $first = strstr($email, '@', true) ?: $email;
        }

        return [$first, $last];
    }

    /**
     * A free username : the email, as usernames are lowercase emails here, numbered if taken.
     */
    protected function make_username(string $email): string {
        global $CFG, $DB;

        $base = clean_param($email, PARAM_USERNAME);
        if ($base === '') {
            $base = 'stripe'.substr(md5($email), 0, 8);
        }
        $username = $base;
        for ($i = 1; $DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id]); $i++) {
            $username = $base.$i;
        }
        return $username;
    }

    /**
     * The code of the Subscribe offer a Stripe line stands for.
     */
    protected function get_product_code($line): string {
        $price = $line->price ?? null;
        if (!$price) {
            return '';
        }
        $product = $price->product ?? null;
        $code = is_object($product) ? (string) ($product->metadata->subscribe_code ?? '') : '';
        return $code !== '' ? $code : (string) ($price->lookup_key ?? '');
    }

    /**
     * The transaction id stored on seats (48 chars max) : the Stripe payment intent, or invoice, or a hash of the session.
     */
    protected function get_transaction_id($session): string {
        $id = (string) ($session->payment_intent ?: $session->invoice);
        return substr($id !== '' ? $id : 'stripe_'.md5($session->id), 0, 48);
    }

    /**
     * Loads the Stripe library bundled with the shop Stripe paymode.
     */
    protected function load_stripe() {
        global $CFG;

        $init = $CFG->dirroot.'/app/shop/paymodes/stripe/extralib/stripe-php/init.php';
        if (!file_exists($init)) {
            throw new MoogwaiException('Stripe library not found (shoppaymode_stripe)');
        }
        require_once($init);
    }

    /**
     * Answers to Stripe and stops.
     */
    protected function answer(int $code, string $message) {
        http_response_code($code);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        exit;
    }

    /**
     * Traces in the PHP error log.
     */
    protected function trace(string $message) {
        error_log('[app_subscribe/stripe] '.$message);
    }
}
