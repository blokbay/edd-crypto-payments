<?php
/**
 * Removes the settings of this plugin when it is deleted. Orders, their notes and the other Easy Digital Downloads settings stay untouched.
 *
 * @package Blokbay_EDD
 * @license GPL-2.0-or-later
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Removes the blokbay_edd_* keys and the "blokbay" gateway from the Easy Digital Downloads settings of the current site.
 */
function blokbay_edd_uninstall_site() {
	$settings = get_option( 'edd_settings' );
	if ( ! is_array( $settings ) ) {
		return;
	}
	foreach ( array_keys( $settings ) as $key ) {
		if ( 0 === strpos( (string) $key, 'blokbay_edd_' ) ) {
			unset( $settings[ $key ] );
		}
	}
	if ( isset( $settings['gateways'] ) && is_array( $settings['gateways'] ) ) {
		unset( $settings['gateways']['blokbay'] );
	}
	if ( isset( $settings['default_gateway'] ) && 'blokbay' === $settings['default_gateway'] ) {
		unset( $settings['default_gateway'] );
	}
	update_option( 'edd_settings', $settings );
	foreach ( array( 'blokbay_edd_connected', 'blokbay_edd_webhook_ok', 'blokbay_edd_coins' ) as $name ) {
		delete_option( $name );
	}
	delete_transient( 'blokbay_edd_connect_status' );
	delete_transient( 'blokbay_edd_account' );
}

if ( is_multisite() ) {
	$blokbay_edd_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $blokbay_edd_site_ids as $blokbay_edd_site_id ) {
		switch_to_blog( (int) $blokbay_edd_site_id );
		blokbay_edd_uninstall_site();
		restore_current_blog();
	}
} else {
	blokbay_edd_uninstall_site();
}

require_once __DIR__ . '/includes/class-blokbay-edd-chat.php';
Blokbay_EDD_Chat::uninstall( WP_UNINSTALL_PLUGIN );
