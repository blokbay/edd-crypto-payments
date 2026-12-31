<?php
/**
 * Plugin Name:       Blokbay Crypto Payments for Easy Digital Downloads – Decentralized USDT & USDC
 * Plugin URI:        https://blokbay.com/crypto-payment-gateway
 * Description:       Decentralized Crypto Payment Gateway. Accept USDT, USDC, ETH, BTC and SOL in Easy Digital Downloads. Funds go from the buyer directly to your wallet. 1% per payment, no monthly fee.
 * Version:           1.2.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Requires Plugins:  easy-digital-downloads
 * Author:            Blokbay
 * Author URI:        https://blokbay.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       blokbay-crypto-payments-for-easy-digital-downloads
 * Domain Path:       /languages
 *
 * @package Blokbay_EDD
 */

defined( 'ABSPATH' ) || exit;

define( 'BLOKBAY_EDD_VERSION', '1.2.0' );
define( 'BLOKBAY_EDD_FILE', __FILE__ );

/**
 * Loads the gateway once Easy Digital Downloads is available.
 */
function blokbay_edd_init() {
	if ( ! function_exists( 'EDD' ) || ! function_exists( 'edd_get_order' ) ) {
		return;
	}
	require_once __DIR__ . '/includes/class-blokbay-edd-api.php';
	require_once __DIR__ . '/includes/class-blokbay-edd-connect.php';
	require_once __DIR__ . '/includes/class-blokbay-edd-gateway.php';
	Blokbay_EDD_Gateway::instance();
	Blokbay_EDD_Connect::init(
		array(
			'capability'   => 'manage_shop_settings',
			'settings_url' => admin_url( 'edit.php?post_type=download&page=edd-settings&tab=gateways&section=blokbay' ),
			'webhook_url'  => Blokbay_EDD_Gateway::webhook_url(),
			'get'          => array( 'Blokbay_EDD_Gateway', 'connection_settings' ),
			'save'         => array( 'Blokbay_EDD_Gateway', 'save_connection' ),
		)
	);
	require_once __DIR__ . '/includes/class-blokbay-edd-chat.php';
	Blokbay_EDD_Chat::init( __FILE__, BLOKBAY_EDD_VERSION );
}
add_action( 'plugins_loaded', 'blokbay_edd_init', 20 );

/**
 * One line under the settings of the plugin, with the link to the settings of the optional chat button.
 */
function blokbay_edd_chat_row() {
	if ( ! current_user_can( Blokbay_EDD_Chat::CAPABILITY ) ) {
		return;
	}
	echo '<p id="blokbay-chat-row"><strong>' . esc_html__( 'Chat button', 'blokbay-crypto-payments-for-easy-digital-downloads' ) . ':</strong> ' . esc_html__( 'Give your customers a private way to write to you. It is optional and off until you turn it on.', 'blokbay-crypto-payments-for-easy-digital-downloads' ) . ' <a href="' . esc_url( Blokbay_EDD_Chat::settings_url() ) . '">' . esc_html__( 'Set up the chat button', 'blokbay-crypto-payments-for-easy-digital-downloads' ) . '</a></p>';
}

/**
 * Adds a "Settings" link on the Plugins screen.
 *
 * @param array $links Action links.
 * @return array
 */
function blokbay_edd_action_links( $links ) {
	$url = admin_url( 'edit.php?post_type=download&page=edd-settings&tab=gateways&section=blokbay' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'blokbay-crypto-payments-for-easy-digital-downloads' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'blokbay_edd_action_links' );
