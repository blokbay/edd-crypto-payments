<?php
/**
 * Easy Digital Downloads payment gateway "Crypto (Blokbay)": creates a Blokbay payment, sends the customer to the hosted payment page
 * and completes the order when the signed webhook payment.paid arrives (or when the customer returns and the API says paid).
 *
 * @package Blokbay_EDD
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gateway "blokbay".
 */
class Blokbay_EDD_Gateway {
	const ID       = 'blokbay';
	const META_ID  = '_blokbay_payment_id';
	const META_ALL = '_blokbay_payment_ids';
	const OPT      = 'blokbay_edd_';

	/**
	 * Single instance.
	 *
	 * @var Blokbay_EDD_Gateway|null
	 */
	private static $instance = null;

	/**
	 * Optional API client (tests).
	 *
	 * @var Blokbay_EDD_API|null
	 */
	public $api_override = null;

	/**
	 * Returns the single instance and registers the hooks once.
	 *
	 * @return Blokbay_EDD_Gateway
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	/**
	 * Hooks.
	 */
	private function hooks() {
		add_filter( 'edd_payment_gateways', array( $this, 'register_gateway' ) );
		add_filter( 'edd_enabled_payment_gateways', array( $this, 'hide_when_unavailable' ) );
		add_filter( 'edd_settings_sections_gateways', array( $this, 'settings_section' ) );
		add_filter( 'edd_settings_gateways', array( $this, 'settings_fields' ) );
		add_filter( 'edd_settings_sanitize', array( $this, 'sanitize_setting' ), 10, 2 );
		add_action( 'edd_' . self::OPT . 'connect', array( $this, 'connect_box' ) );
		add_action( 'edd_' . self::ID . '_cc_form', array( $this, 'checkout_description' ) );
		add_action( 'edd_gateway_' . self::ID, array( $this, 'process_purchase' ) );
		add_action( 'init', array( $this, 'listen_webhook' ) );
		add_action( 'template_redirect', array( $this, 'return_check' ), 5 );
		add_filter( 'edd_payment_details_transaction_id-' . self::ID, array( $this, 'transaction_id_text' ), 10, 2 );
	}

	/**
	 * Saved setting of this plugin.
	 *
	 * @param string $key      Setting name without prefix.
	 * @param string $fallback Value when the setting is not saved.
	 * @return string
	 */
	public static function option( $key, $fallback = '' ) {
		$value = edd_get_option( self::OPT . $key, $fallback );
		return is_scalar( $value ) ? (string) $value : (string) $fallback;
	}

	/**
	 * Default label shown at checkout.
	 *
	 * @return string
	 */
	private static function default_label() {
		return __( 'Pay with crypto', 'blokbay-crypto-payments-for-easy-digital-downloads' );
	}

	/**
	 * Default description shown at checkout.
	 *
	 * @return string
	 */
	private static function default_description() {
		return __( 'Pay in crypto: USDT, USDC, ETH, BTC or SOL, from your wallet or an exchange', 'blokbay-crypto-payments-for-easy-digital-downloads' );
	}

	/**
	 * Adds the gateway to the Easy Digital Downloads list.
	 *
	 * @param array $gateways Gateways.
	 * @return array
	 */
	public function register_gateway( $gateways ) {
		$label                = self::option( 'checkout_label' );
		$gateways[ self::ID ] = array(
			'admin_label'    => __( 'Crypto (Blokbay)', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
			'checkout_label' => '' !== $label ? $label : self::default_label(),
			'supports'       => array(),
		);
		return $gateways;
	}

	/**
	 * True when the store currency is accepted by Blokbay and the secret key is saved.
	 *
	 * @return bool
	 */
	public static function available() {
		return '' !== self::option( 'secret_key' ) && Blokbay_EDD_API::supported( edd_get_currency() );
	}

	/**
	 * Hides the method at checkout when it cannot work (store currency not accepted or keys missing).
	 *
	 * @param array $gateways Enabled gateways.
	 * @return array
	 */
	public function hide_when_unavailable( $gateways ) {
		if ( is_array( $gateways ) && isset( $gateways[ self::ID ] ) && ! is_admin() && ! self::available() ) {
			unset( $gateways[ self::ID ] );
		}
		return $gateways;
	}

	/**
	 * Settings section under Downloads > Settings > Payments.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public function settings_section( $sections ) {
		$sections[ self::ID ] = __( 'Crypto (Blokbay)', 'blokbay-crypto-payments-for-easy-digital-downloads' );
		return $sections;
	}

	/**
	 * Settings fields.
	 *
	 * @param array $settings Gateway settings.
	 * @return array
	 */
	public function settings_fields( $settings ) {
		$currency = edd_get_currency();
		$intro    = __( 'Accept USDT, USDC, ETH, BTC and SOL, paid from a wallet or an exchange. Funds go directly to your wallet. 1% per payment, no fixed costs. Create your keys in the Blokbay dashboard, "Payments on your site": https://blokbay.com/dashboard/gateway', 'blokbay-crypto-payments-for-easy-digital-downloads' );
		if ( ! Blokbay_EDD_API::supported( $currency ) ) {
			/* translators: 1: store currency, 2: list of accepted currencies. */
			$intro .= ' ' . sprintf( __( 'Blokbay accepts prices in %2$s. This store works in %1$s, so the crypto payment method stays hidden at checkout.', 'blokbay-crypto-payments-for-easy-digital-downloads' ), $currency, implode( ', ', array_keys( Blokbay_EDD_API::CURRENCIES ) ) );
		}
		$settings[ self::ID ] = array(
			self::OPT . 'header'         => array(
				'id'   => self::OPT . 'header',
				'name' => '<strong>' . esc_html__( 'Crypto (Blokbay)', 'blokbay-crypto-payments-for-easy-digital-downloads' ) . '</strong>',
				'desc' => esc_html( $intro ),
				'type' => 'descriptive_text',
			),
			self::OPT . 'connect'        => array(
				'id'   => self::OPT . 'connect',
				'name' => '',
				'type' => 'hook',
			),
			self::OPT . 'checkout_label' => array(
				'id'   => self::OPT . 'checkout_label',
				'name' => __( 'Title', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'desc' => __( 'Name of the payment method at checkout.', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'type' => 'text',
				'std'  => self::default_label(),
			),
			self::OPT . 'description'    => array(
				'id'   => self::OPT . 'description',
				'name' => __( 'Description', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'type' => 'text',
				'std'  => self::default_description(),
			),
			self::OPT . 'advanced'       => array(
				'id'   => self::OPT . 'advanced',
				'name' => '<strong>' . esc_html( Blokbay_EDD_Connect::advanced_title() ) . '</strong>',
				'desc' => esc_html( Blokbay_EDD_Connect::advanced_note() ),
				'type' => 'descriptive_text',
			),
			self::OPT . 'secret_key'     => array(
				'id'   => self::OPT . 'secret_key',
				'name' => __( 'Secret key', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'desc' => __( 'sk_live_... from Blokbay, Payments on your site.', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'type' => 'password',
			),
			self::OPT . 'public_key'     => array(
				'id'   => self::OPT . 'public_key',
				'name' => __( 'Public key', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'desc' => __( 'pk_live_... (checked on every webhook).', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'type' => 'text',
			),
			self::OPT . 'webhook_secret' => array(
				'id'   => self::OPT . 'webhook_secret',
				'name' => __( 'Webhook signing secret', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				/* translators: %s: webhook address of this store, to paste in the Blokbay dashboard. */
				'desc' => sprintf( esc_html__( 'whsec_... In Blokbay set the webhook URL to: %s', 'blokbay-crypto-payments-for-easy-digital-downloads' ), '<code>' . esc_html( self::webhook_url() ) . '</code>' ),
				'type' => 'password',
			),
			self::OPT . 'base_url'       => array(
				'id'   => self::OPT . 'base_url',
				'name' => __( 'API address', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'desc' => __( 'Leave as it is.', 'blokbay-crypto-payments-for-easy-digital-downloads' ),
				'type' => 'text',
				'std'  => Blokbay_EDD_API::DEFAULT_BASE,
			),
		);
		return $settings;
	}

	/**
	 * Keys and API address for the one-click connection (Blokbay_EDD_Connect).
	 *
	 * @return array
	 */
	public static function connection_settings() {
		return array(
			'secret_key'     => self::option( 'secret_key' ),
			'public_key'     => self::option( 'public_key' ),
			'webhook_secret' => self::option( 'webhook_secret' ),
			'base_url'       => self::option( 'base_url', Blokbay_EDD_API::DEFAULT_BASE ),
		);
	}

	/**
	 * Saves the keys received from the one-click connection and turns the payment method on.
	 *
	 * @param array $keys secret_key, public_key, webhook_secret.
	 */
	public static function save_connection( array $keys ) {
		foreach ( array( 'secret_key', 'public_key', 'webhook_secret' ) as $name ) {
			if ( isset( $keys[ $name ] ) ) {
				edd_update_option( self::OPT . $name, Blokbay_EDD_API::clean_key( $keys[ $name ] ) );
			}
		}
		$gateways = edd_get_option( 'gateways', array() );
		$gateways = is_array( $gateways ) ? $gateways : array();
		if ( empty( $gateways[ self::ID ] ) ) {
			$gateways[ self::ID ] = '1';
			edd_update_option( 'gateways', $gateways );
		}
	}

	/**
	 * Connection box and status panel of the settings page (row of type "hook"). The remote calls happen only here, when an
	 * administrator opens this settings section.
	 */
	public function connect_box() {
		echo Blokbay_EDD_Connect::settings_top( $this->api() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built and escaped piece by piece in Blokbay_EDD_Connect (it contains form fields, which wp_kses_post would remove).
		blokbay_edd_chat_row();
	}

	/**
	 * Sanitizes the settings of this plugin on save: keys keep only the characters of a Blokbay key, the API address stays on https.
	 *
	 * @param mixed  $value Value (already sanitized by its type).
	 * @param string $key   Setting id.
	 * @return mixed
	 */
	public function sanitize_setting( $value, $key ) {
		switch ( $key ) {
			case self::OPT . 'secret_key':
			case self::OPT . 'public_key':
			case self::OPT . 'webhook_secret':
				return Blokbay_EDD_API::clean_key( is_scalar( $value ) ? wp_unslash( (string) $value ) : '' );
			case self::OPT . 'base_url':
				return Blokbay_EDD_API::clean_base_url( is_scalar( $value ) ? wp_unslash( (string) $value ) : '' );
			case self::OPT . 'checkout_label':
			case self::OPT . 'description':
				return substr( sanitize_text_field( is_scalar( $value ) ? wp_unslash( (string) $value ) : '' ), 0, 200 );
		}
		return $value;
	}

	/**
	 * Description shown at checkout instead of the card form (the customer pays on the Blokbay page).
	 */
	public function checkout_description() {
		$text = self::option( 'description' );
		if ( '' === $text ) {
			$text = self::default_description();
		}
		// Only the coins the Blokbay account can really receive (Bitcoin and SOL need their own address).
		$text = Blokbay_EDD_Connect::only_my_coins( $text );
		echo '<fieldset id="edd_cc_fields" class="edd-blokbay-description"><p>' . esc_html( $text ) . '</p></fieldset>';
	}

	/**
	 * Webhook address of this store.
	 *
	 * @return string
	 */
	public static function webhook_url() {
		return add_query_arg( 'edd-listener', self::ID, home_url( '/' ) );
	}

	/**
	 * API client with the saved secret key.
	 *
	 * @return Blokbay_EDD_API
	 */
	public function api() {
		if ( $this->api_override ) {
			return $this->api_override;
		}
		return new Blokbay_EDD_API( self::option( 'secret_key' ), self::option( 'base_url', Blokbay_EDD_API::DEFAULT_BASE ) );
	}

	/**
	 * Creates the pending order and the Blokbay payment, then sends the customer to the payment page.
	 *
	 * @param array $purchase_data Purchase data from the checkout.
	 */
	public function process_purchase( $purchase_data ) {
		if ( ! isset( $purchase_data['gateway_nonce'] ) || ! wp_verify_nonce( $purchase_data['gateway_nonce'], 'edd-gateway' ) ) {
			wp_die( esc_html__( 'Nonce verification has failed', 'blokbay-crypto-payments-for-easy-digital-downloads' ), esc_html__( 'Error', 'blokbay-crypto-payments-for-easy-digital-downloads' ), array( 'response' => 403 ) );
		}
		$currency = strtoupper( (string) edd_get_currency() );
		if ( ! self::available() ) {
			edd_set_error( 'blokbay_unavailable', __( 'Crypto payments are not available for orders in this currency.', 'blokbay-crypto-payments-for-easy-digital-downloads' ) );
			edd_send_back_to_checkout( array( 'payment-mode' => self::ID ) );
			return;
		}
		$payment_data = array(
			'price'        => $purchase_data['price'],
			'date'         => isset( $purchase_data['date'] ) ? $purchase_data['date'] : '',
			'user_email'   => $purchase_data['user_email'],
			'purchase_key' => $purchase_data['purchase_key'],
			'currency'     => $currency,
			'downloads'    => $purchase_data['downloads'],
			'user_info'    => $purchase_data['user_info'],
			'cart_details' => $purchase_data['cart_details'],
			'gateway'      => self::ID,
			'status'       => 'pending',
		);
		$order_id     = function_exists( 'edd_build_order' ) ? edd_build_order( $payment_data ) : edd_insert_payment( $payment_data );
		if ( ! $order_id ) {
			edd_record_gateway_error( __( 'Payment Error', 'blokbay-crypto-payments-for-easy-digital-downloads' ), __( 'The order could not be created before sending the customer to Blokbay.', 'blokbay-crypto-payments-for-easy-digital-downloads' ) );
			edd_send_back_to_checkout( array( 'payment-mode' => self::ID ) );
			return;
		}
		// Easy Digital Downloads 3.7.2+: an order whose discount uses could not be claimed is refused before the customer pays.
		if ( class_exists( '\EDD\Discounts\OrderValidation' ) && method_exists( '\EDD\Discounts\OrderValidation', 'refuse_unclaimed' ) && \EDD\Discounts\OrderValidation::refuse_unclaimed( $order_id ) ) {
			edd_send_back_to_checkout( array( 'payment-mode' => self::ID ) );
			return;
		}
		$order = edd_get_order( $order_id );
		EDD()->session->set( 'edd_resume_payment', $order_id );
		$redirect = $order ? $this->start_payment( $order ) : '';
		if ( '' === $redirect ) {
			edd_update_payment_status( $order_id, 'failed' );
			edd_set_error( 'blokbay_error', __( 'The crypto payment could not be created. Please try again or choose another method.', 'blokbay-crypto-payments-for-easy-digital-downloads' ) );
			edd_send_back_to_checkout( array( 'payment-mode' => self::ID ) );
			return;
		}
		$host = wp_parse_url( $redirect, PHP_URL_HOST );
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) use ( $host ) {
				$hosts[] = $host;
				return $hosts;
			}
		);
		edd_redirect( $redirect );
	}

	/**
	 * Fields sent to the Blokbay API for an order.
	 *
	 * @param object $order Easy Digital Downloads order.
	 * @return array
	 */
	public function payment_fields( $order ) {
		$currency = strtoupper( (string) $order->currency );
		$return   = array(
			'payment-confirmation' => self::ID,
			'payment-id'           => (int) $order->id,
		);
		if ( method_exists( $order, 'get_receipt_hash' ) ) {
			$return['order'] = $order->get_receipt_hash();
			$return['id']    = (int) $order->id;
		}
		$success = function_exists( 'edd_get_confirmation_page_uri' ) ? edd_get_confirmation_page_uri() : edd_get_success_page_uri();
		$number  = function_exists( 'edd_get_payment_number' ) ? edd_get_payment_number( $order->id ) : $order->id;
		return array(
			'amount'         => Blokbay_EDD_API::amount( $order->total, $currency ),
			'currency'       => $currency,
			'reference'      => (string) (int) $order->id,
			/* translators: %s: order number. */
			'description'    => substr( sprintf( __( 'Order %s', 'blokbay-crypto-payments-for-easy-digital-downloads' ), $number ), 0, 200 ),
			'customer_email' => sanitize_email( (string) $order->email ),
			'url_success'    => add_query_arg( $return, $success ),
			'url_cancel'     => edd_get_failed_transaction_uri( '?payment-id=' . (int) $order->id ),
		);
	}

	/**
	 * Creates (or reuses) the Blokbay payment of an order and returns the payment page address, or an empty string.
	 *
	 * @param object $order Easy Digital Downloads order.
	 * @return string
	 */
	public function start_payment( $order ) {
		$fields = $this->payment_fields( $order );
		// Same order, same amount and currency: the same payment (safe retries). The purchase key is random, so the key is unique per store.
		$key = 'edd-' . (int) $order->id . '-' . preg_replace( '/[^A-Za-z0-9]/', '', (string) $order->payment_key ) . '-' . $fields['amount'] . '-' . $fields['currency'];
		$api = $this->api();
		$res = Blokbay_EDD_API::clean_payment( $api->create_payment( $fields, $key ) );
		// A payment of another order is never used; an expired payment is replaced by a new one.
		if ( ( ! empty( $res['id'] ) && ! Blokbay_EDD_API::matches( $res, $fields ) ) || ( isset( $res['status'] ) && 'expired' === $res['status'] ) ) {
			$res = Blokbay_EDD_API::clean_payment( $api->create_payment( $fields, $key . '-' . time() ) );
		}
		$pay_url = Blokbay_EDD_API::payment_page_url( isset( $res['url'] ) ? $res['url'] : '', self::option( 'base_url', Blokbay_EDD_API::DEFAULT_BASE ) );
		if ( empty( $res['id'] ) || '' === $pay_url || ! Blokbay_EDD_API::matches( $res, $fields ) ) {
			edd_record_gateway_error( __( 'Payment Error', 'blokbay-crypto-payments-for-easy-digital-downloads' ), __( 'Blokbay did not create the payment. Check the keys in the settings.', 'blokbay-crypto-payments-for-easy-digital-downloads' ), (int) $order->id );
			return '';
		}
		$known = (array) edd_get_order_meta( $order->id, self::META_ALL, false );
		if ( ! in_array( $res['id'], $known, true ) ) {
			edd_add_order_meta( $order->id, self::META_ALL, $res['id'] );
			edd_insert_payment_note( $order->id, __( 'Waiting for the crypto payment (Blokbay).', 'blokbay-crypto-payments-for-easy-digital-downloads' ) . ' ' . $res['id'] );
		}
		edd_update_order_meta( $order->id, self::META_ID, $res['id'] );
		return $pay_url;
	}

	/**
	 * Webhook endpoint: https://your-site/?edd-listener=blokbay. It is authenticated by the HMAC signature, not by a nonce:
	 * the request comes from the Blokbay server, not from a logged-in user.
	 */
	public function listen_webhook() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- server-to-server request authenticated by its HMAC signature.
		if ( ! isset( $_GET['edd-listener'] ) || self::ID !== sanitize_key( wp_unslash( $_GET['edd-listener'] ) ) ) {
			return;
		}
		list( $code, $msg ) = $this->handle_webhook( Blokbay_EDD_API::raw_body(), Blokbay_EDD_API::signature_header() );
		status_header( $code );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html( $msg );
		exit;
	}

	/**
	 * Checks and applies a webhook event.
	 *
	 * @param string   $raw    Raw body.
	 * @param string   $header Blokbay-Signature header.
	 * @param int|null $now    Current time (tests).
	 * @return array{0: int, 1: string} HTTP code and message.
	 */
	public function handle_webhook( $raw, $header, $now = null ) {
		if ( ! Blokbay_EDD_API::verify_signature( $raw, $header, self::option( 'webhook_secret' ), $now ) ) {
			return array( 400, 'bad signature' );
		}
		$ev = Blokbay_EDD_API::decode_event( $raw );
		if ( null === $ev ) {
			return array( 400, 'bad payload' );
		}
		$pk = self::option( 'public_key' );
		if ( '' !== $pk && ! hash_equals( $pk, $ev['account'] ) ) {
			return array( 400, 'other account' );
		}
		Blokbay_EDD_Connect::webhook_seen();
		if ( 'ping' === $ev['type'] ) {
			return array( 200, 'pong' );
		}
		$p = $ev['payment'];
		if ( empty( $p['id'] ) ) {
			return array( 400, 'no payment' );
		}
		$order = $this->find_order( $p );
		if ( ! $order ) {
			return array( 200, 'unknown payment' ); // Not an order of this store (payment link, other site): nothing to do.
		}
		// An older payment of the same order (expired, then paid late) counts only when it is paid: its expiry must not fail the order
		// while a newer payment is open.
		if ( (string) edd_get_order_meta( $order->id, self::META_ID, true ) !== $p['id'] && ( ! isset( $p['status'] ) || 'paid' !== $p['status'] ) ) {
			return array( 200, 'old payment' );
		}
		return $this->apply_payment( $order, $p );
	}

	/**
	 * Order of this store that holds this Blokbay payment: the reference is the order id, and the payment id must be one the plugin
	 * created for that order (orders of other sites using the same Blokbay account are never touched).
	 *
	 * @param array $p Blokbay payment (clean_payment()).
	 * @return object|null
	 */
	public function find_order( array $p ) {
		if ( empty( $p['id'] ) || empty( $p['reference'] ) || ! ctype_digit( (string) $p['reference'] ) ) {
			return null;
		}
		$order = edd_get_order( (int) $p['reference'] );
		if ( ! $order || self::ID !== $order->gateway ) {
			return null;
		}
		$known = (array) edd_get_order_meta( $order->id, self::META_ALL, false );
		return in_array( $p['id'], $known, true ) ? $order : null;
	}

	/**
	 * Same rules for the webhook and for the check when the customer returns.
	 *
	 * @param object $order Easy Digital Downloads order.
	 * @param array  $p     Blokbay payment (clean_payment()).
	 * @return array{0: int, 1: string}
	 */
	public function apply_payment( $order, array $p ) {
		$status = isset( $p['status'] ) ? $p['status'] : '';
		if ( 'paid' === $status ) {
			$currency = strtoupper( (string) $order->currency );
			$amount   = isset( $p['amount'] ) ? $p['amount'] : '';
			if ( Blokbay_EDD_API::amount( $order->total, $currency ) !== $amount || ( isset( $p['currency'] ) ? $p['currency'] : '' ) !== $currency ) {
				edd_insert_payment_note( $order->id, __( 'Blokbay: amount does not match the order, check it in the Blokbay dashboard.', 'blokbay-crypto-payments-for-easy-digital-downloads' ) );
				return array( 200, 'amount mismatch' );
			}
			if ( in_array( $order->status, array( 'complete', 'publish', 'refunded', 'partially_refunded', 'revoked' ), true ) ) {
				return array( 200, 'already paid' );
			}
			$tx = isset( $p['tx'] ) ? $p['tx'] : '';
			/* translators: 1: coin (USDT, USDC, ETH, BTC, SOL), 2: network, 3: transaction hash. */
			edd_insert_payment_note( $order->id, sprintf( __( 'Blokbay: paid in %1$s on %2$s. Transaction %3$s', 'blokbay-crypto-payments-for-easy-digital-downloads' ), isset( $p['coin'] ) ? $p['coin'] : '', isset( $p['network'] ) ? $p['network'] : '', $tx ) );
			if ( '' !== $tx ) {
				edd_set_payment_transaction_id( $order->id, $tx );
			}
			edd_update_payment_status( $order->id, 'complete' );
			return array( 200, 'paid' );
		}
		if ( 'expired' === $status && 'pending' === $order->status ) {
			edd_insert_payment_note( $order->id, __( 'Blokbay: the crypto payment was not made in time.', 'blokbay-crypto-payments-for-easy-digital-downloads' ) );
			edd_update_payment_status( $order->id, 'failed' );
			return array( 200, 'expired' );
		}
		return array( 200, 'ok' );
	}

	/**
	 * When the customer comes back to the confirmation page and the webhook is late, asks the API for the status of the payment
	 * (from the server, with the secret key). The order is identified by its id and by the receipt hash of the return address.
	 */
	public function return_check() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- return from the payment page; only reads the status from the API.
		if ( ! isset( $_GET['payment-confirmation'], $_GET['payment-id'] ) || self::ID !== sanitize_key( wp_unslash( $_GET['payment-confirmation'] ) ) ) {
			return;
		}
		$order = edd_get_order( absint( wp_unslash( $_GET['payment-id'] ) ) );
		$hash  = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( ! $order || self::ID !== $order->gateway || 'pending' !== $order->status ) {
			return;
		}
		if ( method_exists( $order, 'is_receipt_hash_valid' ) ) {
			if ( ! $order->is_receipt_hash_valid( $hash ) ) {
				return;
			}
		} else {
			$session = edd_get_purchase_session();
			if ( empty( $session['purchase_key'] ) || ! hash_equals( (string) $order->payment_key, (string) $session['purchase_key'] ) ) {
				return;
			}
		}
		$id = (string) edd_get_order_meta( $order->id, self::META_ID, true );
		if ( ! Blokbay_EDD_API::valid_payment_id( $id ) ) {
			return;
		}
		$p = Blokbay_EDD_API::clean_payment( $this->api()->get_payment( $id ) );
		if ( isset( $p['id'] ) && $p['id'] === $id ) {
			$this->apply_payment( $order, $p );
		}
	}

	/**
	 * Transaction id in the order details: the blockchain transaction hash, as plain text.
	 *
	 * @param string $transaction_id Transaction id.
	 * @param int    $order_id       Order id.
	 * @return string
	 */
	public function transaction_id_text( $transaction_id, $order_id ) {
		unset( $order_id );
		return esc_html( (string) $transaction_id );
	}
}
