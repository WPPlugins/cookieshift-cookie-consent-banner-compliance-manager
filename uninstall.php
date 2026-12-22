<?php
/**
 * Uninstall CookieShift – Cookie Consent Banner & Compliance Manager.
 *
 * @package CookieShift
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$cookieshift_options = array(
	'cookieshift_token',
	'cookieshift_site_id',
	'cookieshift_connected',
	'cookieshift_site_url',
	'cookieshift_workspace_id',
	'cookieshift_workspace_name',
	'cookieshift_install_id',
	'cookieshift_connected_at',
	'cookieshift_handshake_state',
	'cookieshift_local_banner_config',
	'cookieshift_local_cookies',
	'cookieshift_local_config_dirty',
	'cookieshift_local_synced_at',
	'cookieshift_plan_features',
	'cookieshift_activation_redirect',
);

foreach ( $cookieshift_options as $cookieshift_option ) {
	delete_option( $cookieshift_option );
}

global $wpdb;
if ( isset( $wpdb ) && isset( $wpdb->options ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of user transients.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( '_transient_cookieshift_admin_notice_' ) . '%'
		)
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of transient timeouts.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( '_transient_timeout_cookieshift_admin_notice_' ) . '%'
		)
	);
}
