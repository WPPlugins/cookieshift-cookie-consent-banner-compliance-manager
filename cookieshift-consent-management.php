<?php
/**
 * Plugin Name: CookieShift – Cookie Consent Banner & Compliance Manager
 * Plugin URI: https://cookieshift.com/
 * Description: Cookie consent banner and compliance manager for WordPress — customizable banners, script control, scanning, and consent analytics.
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: CookieShift
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cookieshift-consent-management
 * Domain Path: /languages
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COOKIESHIFT_VERSION', '2.0.0' );
define( 'COOKIESHIFT_PLUGIN_FILE', __FILE__ );
define( 'COOKIESHIFT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'COOKIESHIFT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'COOKIESHIFT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'COOKIESHIFT_OPTION_TOKEN', 'cookieshift_token' );
define( 'COOKIESHIFT_OPTION_SITE_ID', 'cookieshift_site_id' );
define( 'COOKIESHIFT_OPTION_CONNECTED', 'cookieshift_connected' );
define( 'COOKIESHIFT_OPTION_SITE_URL', 'cookieshift_site_url' );
define( 'COOKIESHIFT_OPTION_WORKSPACE_ID', 'cookieshift_workspace_id' );
define( 'COOKIESHIFT_OPTION_WORKSPACE_NAME', 'cookieshift_workspace_name' );
define( 'COOKIESHIFT_OPTION_INSTALL_ID', 'cookieshift_install_id' );
define( 'COOKIESHIFT_OPTION_CONNECTED_AT', 'cookieshift_connected_at' );
define( 'COOKIESHIFT_OPTION_HANDSHAKE_STATE', 'cookieshift_handshake_state' );
define( 'COOKIESHIFT_HANDSHAKE_STATE_TTL', 900 );
/** Admin menu slug — keep stable for existing installs/bookmarks. */
define( 'COOKIESHIFT_MENU_SLUG', 'cookieshift-consent-management' );
define( 'COOKIESHIFT_DASHBOARD_URL', 'https://cookieshift.com/dashboard' );
/**
 * Public script host (banner.js / cmp.js).
 * Prefer COOKIESHIFT_EMBED_ORIGIN; CS_EMBED_ORIGIN remains supported for existing wp-config overrides.
 */
if ( ! defined( 'COOKIESHIFT_EMBED_ORIGIN' ) ) {
	if ( defined( 'CS_EMBED_ORIGIN' ) ) {
		define( 'COOKIESHIFT_EMBED_ORIGIN', CS_EMBED_ORIGIN );
	} else {
		define( 'COOKIESHIFT_EMBED_ORIGIN', 'https://cookieshift.com' );
	}
}

require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-dashboard-view.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-prompts.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-plan-locks.php';

/**
 * One-time flag: redirect to the CookieShift admin dashboard after plugin activation.
 */
define( 'COOKIESHIFT_OPTION_ACTIVATION_REDIRECT', 'cookieshift_activation_redirect' );

/**
 * Plugin activation: ensure install id exists and schedule admin dashboard redirect.
 *
 * @return void
 */
function cookieshift_activate_plugin() {
	cookieshift_get_install_id();
	add_option( COOKIESHIFT_OPTION_ACTIVATION_REDIRECT, '1', '', false );
}
register_activation_hook( COOKIESHIFT_PLUGIN_FILE, 'cookieshift_activate_plugin' );

/**
 * Redirect administrators to the CookieShift plugin screen after activation.
 *
 * @return void
 */
function cookieshift_maybe_redirect_after_activation() {
	if ( ! is_admin() || is_network_admin() ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( '1' !== (string) get_option( COOKIESHIFT_OPTION_ACTIVATION_REDIRECT, '' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- One-time post-activation redirect; no privileged action.
	if ( isset( $_GET['activate-multi'] ) ) {
		delete_option( COOKIESHIFT_OPTION_ACTIVATION_REDIRECT );
		return;
	}
	$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( COOKIESHIFT_MENU_SLUG === $page ) {
		delete_option( COOKIESHIFT_OPTION_ACTIVATION_REDIRECT );
		return;
	}
	delete_option( COOKIESHIFT_OPTION_ACTIVATION_REDIRECT );
	wp_safe_redirect( cookieshift_admin_plugin_page_url() );
	exit;
}
add_action( 'admin_init', 'cookieshift_maybe_redirect_after_activation' );


if ( ! function_exists( 'cookieshift_wp_connect_debug_enabled' ) ) {
	/**
	 * Whether WordPress connection lifecycle logs are emitted.
	 *
	 * @return bool
	 */
	function cookieshift_wp_connect_debug_enabled() {
		if ( ( defined( 'COOKIESHIFT_WP_CONNECT_DEBUG' ) && COOKIESHIFT_WP_CONNECT_DEBUG )
			|| ( defined( 'CS_WP_CONNECT_DEBUG' ) && CS_WP_CONNECT_DEBUG ) ) {
			return true;
		}
		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}
}

if ( ! function_exists( 'cookieshift_debug_log' ) ) {
	/**
	 * Debug logging helper (active when WP_DEBUG or COOKIESHIFT_WP_CONNECT_DEBUG is true).
	 *
	 * @param string $message Log message.
	 * @param array  $context Optional context; sensitive keys are redacted.
	 * @return void
	 */
	function cookieshift_debug_log( $message, $context = array() ) {
		if ( ! cookieshift_wp_connect_debug_enabled() ) {
			return;
		}
		$safe = array();
		foreach ( (array) $context as $k => $v ) {
			$key = (string) $k;
			if ( preg_match( '/token|secret|password|authorization|cookie/i', $key ) ) {
				$safe[ $key ] = '[REDACTED]';
				continue;
			}
			$safe[ $key ] = is_scalar( $v ) ? (string) $v : wp_json_encode( $v );
		}
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Emitted only when WP_DEBUG or COOKIESHIFT_WP_CONNECT_DEBUG is enabled; secrets redacted.
		error_log( '[cookieshift] ' . (string) $message . ' ' . wp_json_encode( $safe ) );
	}
}

if ( ! function_exists( 'cookieshift_lifecycle_log' ) ) {
	/**
	 * Structured connection lifecycle event (audit / troubleshooting).
	 *
	 * @param string $event   Event label (e.g. Connection Attempt, Token Save).
	 * @param array  $context Optional context payload.
	 * @return void
	 */
	function cookieshift_lifecycle_log( $event, $context = array() ) {
		cookieshift_debug_log( (string) $event, $context );
	}
}

if ( ! function_exists( 'cookieshift_install_url_diagnostic' ) ) {
	/**
	 * Compare home_url vs site_url for subdirectory install troubleshooting.
	 *
	 * @return array<string, string>
	 */
	function cookieshift_install_url_diagnostic() {
		$home = cookieshift_normalize_site_url( home_url( '/' ) );
		$site = cookieshift_normalize_site_url( site_url( '/' ) );
		return array(
			'home_url'             => $home,
			'site_url'             => $site,
			'home_domain_identity' => cookieshift_domain_identity_from_site_url( $home ),
			'site_domain_identity' => cookieshift_domain_identity_from_site_url( $site ),
			'urls_match'           => ( $home === $site ) ? 'yes' : 'no',
		);
	}
}

if ( ! function_exists( 'cookieshift_option_crypto_key' ) ) {
	/**
	 * Derive the option encryption key from WordPress salts.
	 *
	 * @return string 32-byte binary key.
	 */
	function cookieshift_option_crypto_key() {
		$material = wp_salt( 'auth' ) . '|' . wp_salt( 'secure_auth' ) . '|' . ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' );
		return hash( 'sha256', (string) $material, true );
	}
}

if ( ! function_exists( 'cookieshift_encrypt_option_value' ) ) {
	/**
	 * Encrypt a sensitive option value for storage.
	 *
	 * @param string $value Plaintext value.
	 * @return string Encrypted payload or plaintext fallback.
	 */
	function cookieshift_encrypt_option_value( $value ) {
		$plain = (string) $value;
		if ( '' === $plain ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'openssl_random_pseudo_bytes' ) ) {
			return $plain;
		}
		$iv = openssl_random_pseudo_bytes( 16 );
		if ( false === $iv || 16 !== strlen( $iv ) ) {
			return $plain;
		}
		$cipher = openssl_encrypt( $plain, 'AES-256-CBC', cookieshift_option_crypto_key(), OPENSSL_RAW_DATA, $iv );
		if ( false === $cipher ) {
			return $plain;
		}
		$payload = array(
			'v'    => 1,
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary IV encoding for AES payload, not code obfuscation.
			'iv'   => base64_encode( $iv ),
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary ciphertext encoding for AES payload.
			'data' => base64_encode( $cipher ),
		);
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- JSON envelope encoding for encrypted option storage.
		return 'enc:v1:' . base64_encode( wp_json_encode( $payload ) );
	}
}

if ( ! function_exists( 'cookieshift_decrypt_option_value' ) ) {
	/**
	 * Decrypt a sensitive option value from storage.
	 *
	 * @param string $value Stored option value.
	 * @return string|false Plaintext on success, false if not an encrypted payload.
	 */
	function cookieshift_decrypt_option_value( $value ) {
		$raw = (string) $value;
		if ( '' === $raw ) {
			return '';
		}
		$prefix = 'enc:v1:';
		if ( 0 !== strpos( $raw, $prefix ) ) {
			return false;
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return false;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decode encrypted option envelope.
		$json = base64_decode( substr( $raw, strlen( $prefix ) ), true );
		if ( false === $json ) {
			return false;
		}
		$payload = json_decode( $json, true );
		if ( ! is_array( $payload ) || empty( $payload['iv'] ) || empty( $payload['data'] ) ) {
			return false;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decode AES IV bytes.
		$iv = base64_decode( (string) $payload['iv'], true );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decode AES ciphertext bytes.
		$data = base64_decode( (string) $payload['data'], true );
		if ( false === $iv || false === $data ) {
			return false;
		}
		$plain = openssl_decrypt( $data, 'AES-256-CBC', cookieshift_option_crypto_key(), OPENSSL_RAW_DATA, $iv );
		return ( false === $plain ) ? false : (string) $plain;
	}
}

if ( ! function_exists( 'cookieshift_get_sensitive_option' ) ) {
	/**
	 * Read a sensitive option, decrypting when needed.
	 *
	 * @param string $option_name   Option name.
	 * @param string $default_value Default when missing.
	 * @return string
	 */
	function cookieshift_get_sensitive_option( $option_name, $default_value = '' ) {
		$raw = get_option( $option_name, $default_value );
		$raw = is_string( $raw ) ? $raw : (string) $raw;
		if ( '' === $raw ) {
			return '';
		}
		$decrypted = cookieshift_decrypt_option_value( $raw );
		if ( false !== $decrypted ) {
			return $decrypted;
		}
		// Lazy migration for existing plaintext installs.
		$encrypted = cookieshift_encrypt_option_value( $raw );
		if ( $encrypted !== $raw ) {
			update_option( $option_name, $encrypted, false );
		}
		return $raw;
	}
}

if ( ! function_exists( 'cookieshift_update_sensitive_option' ) ) {
	/**
	 * Persist a sensitive option value (encrypted at rest).
	 *
	 * @param string $option_name Option name.
	 * @param string $value       Plaintext value to encrypt.
	 * @param bool   $autoload    Whether to autoload the option.
	 * @return bool
	 */
	function cookieshift_update_sensitive_option( $option_name, $value, $autoload = false ) {
		return update_option( $option_name, cookieshift_encrypt_option_value( (string) $value ), $autoload );
	}
}

/**
 * Normalize full site URL identity (scheme + host + path).
 *
 * @param string $url Raw URL.
 * @return string
 */
function cookieshift_normalize_site_url( $url ) {
	$raw = trim( (string) $url );
	if ( '' === $raw ) {
		return '';
	}
	$parts = wp_parse_url( $raw );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		return '';
	}
	$scheme = ! empty( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : 'https';
	$host   = strtolower( (string) $parts['host'] );
	$path   = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
	$path   = preg_replace( '#/+#', '/', $path );
	$path   = '/' . ltrim( $path, '/' );
	$path   = rtrim( $path, '/' ) . '/';
	return $scheme . '://' . $host . $path;
}

/**
 * Builds canonical domain identity preserving subdirectory installs.
 * Example: https://example.com/test10/ -> example.com/test10
 *
 * @param string $site_url Normalized or raw site URL.
 * @return string
 */
function cookieshift_domain_identity_from_site_url( $site_url ) {
	$normalized = cookieshift_normalize_site_url( $site_url );
	if ( '' === $normalized ) {
		return '';
	}
	$parts = wp_parse_url( $normalized );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
		return '';
	}
	$host = strtolower( (string) $parts['host'] );
	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
	$path = preg_replace( '#/+#', '/', $path );
	$path = '/' . ltrim( $path, '/' );
	$path = rtrim( $path, '/' );
	return '' === $path ? $host : $host . $path;
}

/**
 * Stable per-install identifier sent to CookieShift for context-aware matching.
 *
 * @return string
 */
function cookieshift_get_install_id() {
	$id = trim( (string) get_option( COOKIESHIFT_OPTION_INSTALL_ID, '' ) );
	if ( '' !== $id ) {
		return $id;
	}
	if ( function_exists( 'wp_generate_uuid4' ) ) {
		$id = wp_generate_uuid4();
	} else {
		$id = wp_generate_password( 32, false, false );
	}
	update_option( COOKIESHIFT_OPTION_INSTALL_ID, $id, false );
	return $id;
}

/**
 * Builds the universal module connect URL (session-aware; no forced logout/login).
 *
 * @param string $intent Connect intent: existing or signup.
 * @return string
 */
function cookieshift_build_module_connect_url( $intent = 'existing' ) {
	$site_url = cookieshift_normalize_site_url( home_url( '/' ) );
	$domain   = cookieshift_domain_identity_from_site_url( $site_url );
	// One pending handshake per request. Both connect buttons render on the same
	// screen; generating a new state per href would overwrite the stored hash and
	// make the first button (Create New Account) fail callback validation.
	static $state = null;
	if ( null === $state ) {
		$state = cookieshift_generate_connect_state();
		cookieshift_persist_connect_state( $state );
	}
	$redirect_url = admin_url( 'admin-post.php?action=cookieshift_callback&mode=sync' );
	$params       = array(
		'platform'       => 'wordpress',
		'domain'         => $domain,
		'site_url'       => $site_url,
		'state'          => $state,
		'redirect_url'   => $redirect_url,
		'install_id'     => cookieshift_get_install_id(),
		'plugin_version' => COOKIESHIFT_VERSION,
		'module_version' => COOKIESHIFT_VERSION,
		'timestamp'      => time(),
		'intent'         => ( 'signup' === $intent ) ? 'signup' : 'existing',
	);
	cookieshift_lifecycle_log(
		'Connection Attempt',
		array_merge(
			cookieshift_install_url_diagnostic(),
			array(
				'domain'       => $domain,
				'site_url'     => $site_url,
				'redirect_url' => $redirect_url,
				'has_state'    => ! empty( $state ),
				'intent'       => $intent,
			)
		)
	);
	$dashboard  = untrailingslashit( (string) apply_filters( 'cookieshift_dashboard_origin', COOKIESHIFT_DASHBOARD_URL ) );
	$app_origin = preg_replace( '#/dashboard/?$#', '', $dashboard );
	return $app_origin . '/module/connect?' . http_build_query( $params );
}

/**
 * Builds the CookieShift connect URL with callback target.
 *
 * @return string
 */
function cookieshift_connect_url() {
	return cookieshift_build_module_connect_url( 'existing' );
}

/**
 * Hosted CookieShift app origin (no trailing slash, /dashboard suffix stripped).
 *
 * @return string
 */
function cookieshift_app_origin() {
	$dashboard = untrailingslashit( (string) apply_filters( 'cookieshift_dashboard_origin', COOKIESHIFT_DASHBOARD_URL ) );
	$origin    = preg_replace( '#/dashboard/?$#', '', $dashboard );
	if ( ! is_string( $origin ) || '' === $origin ) {
		$origin = $dashboard;
	}
	return untrailingslashit( $origin );
}

/**
 * Build a CookieShift hosted-app URL and append siteId when available.
 *
 * @param string $path    Path on the CookieShift app (e.g. /dashboard).
 * @param string $site_id Optional site UUID.
 * @return string
 */
function cookieshift_hosted_app_url( $path = '/dashboard', $site_id = '' ) {
	$path    = '/' . ltrim( (string) $path, '/' );
	$url     = cookieshift_app_origin() . $path;
	$site_id = sanitize_text_field( trim( (string) $site_id ) );
	if ( '' !== $site_id ) {
		$url = add_query_arg( 'siteId', $site_id, $url );
	}
	return $url;
}

/**
 * Admin URL for the CookieShift plugin dashboard screen.
 *
 * @param array<string, string> $query_args Optional query args.
 * @return string
 */
function cookieshift_admin_plugin_page_url( $query_args = array() ) {
	$url = admin_url( 'admin.php?page=' . COOKIESHIFT_MENU_SLUG );
	if ( ! empty( $query_args ) && is_array( $query_args ) ) {
		$url = add_query_arg( $query_args, $url );
	}
	return $url;
}


/**
 * Store a short-lived admin flash notice for the current user (connect errors).
 *
 * @param string $code Notice code.
 * @return void
 */
function cookieshift_set_admin_flash_notice( $code ) {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return;
	}
	set_transient(
		'cookieshift_admin_notice_' . $user_id,
		array(
			'code' => sanitize_key( (string) $code ),
		),
		120
	);
}

/**
 * Handles callback from CookieShift and stores token.
 *
 * Expected query: ?action=cookieshift_callback&token=abc123
 *
 * @return void
 */
function cookieshift_callback() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to connect CookieShift.', 'cookieshift-consent-management' ), esc_html__( 'Forbidden', 'cookieshift-consent-management' ), array( 'response' => 403 ) );
	}
	/*
	 * OAuth-style return from CookieShift. CSRF protection is cookieshift_validate_connect_state()
	 * (server-stored handshake), not a classic WP form nonce. Query args are read only after that check.
	 * Callback requires a logged-in administrator (admin_post, not nopriv).
	 */
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Handshake state validated below.
	$is_sync = isset( $_GET['mode'] ) && 'sync' === sanitize_text_field( wp_unslash( $_GET['mode'] ) );
	$state   = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
	if ( ! cookieshift_validate_connect_state( $state, true ) ) {
		cookieshift_lifecycle_log(
			'Connection Attempt',
			array_merge(
				cookieshift_install_url_diagnostic(),
				array(
					'phase'     => 'callback',
					'outcome'   => 'state_invalid',
					'has_state' => ! empty( $state ),
					'is_sync'   => $is_sync,
				)
			)
		);
		cookieshift_set_admin_flash_notice( 'invalid_state' );
		wp_safe_redirect( cookieshift_admin_plugin_page_url( array( 'connect_error' => 'invalid_state' ) ) );
		exit;
	}
	cookieshift_lifecycle_log(
		'OAuth Success',
		array_merge(
			cookieshift_install_url_diagnostic(),
			array(
				'outcome'      => 'state_valid',
				'has_token_qp' => isset( $_GET['token'] ),
				'has_site_qp'  => isset( $_GET['site_id'] ),
			)
		)
	);
	if ( isset( $_GET['token'] ) ) {
		$token = sanitize_text_field( wp_unslash( $_GET['token'] ) );

		if ( ! empty( $token ) ) {
			cookieshift_update_sensitive_option( COOKIESHIFT_OPTION_TOKEN, $token, false );
			cookieshift_lifecycle_log(
				'Token Save',
				array(
					'has_token' => true,
					'option'    => COOKIESHIFT_OPTION_TOKEN,
				)
			);
		}
	}
	if ( isset( $_GET['site_id'] ) ) {
		$site_id = sanitize_text_field( wp_unslash( $_GET['site_id'] ) );

		if ( ! empty( $site_id ) ) {
			update_option( COOKIESHIFT_OPTION_SITE_ID, $site_id, false );
			cookieshift_lifecycle_log(
				'Module Registration',
				array(
					'site_id' => $site_id,
					'option'  => COOKIESHIFT_OPTION_SITE_ID,
				)
			);
		}
	}
	if ( isset( $_GET['workspace_id'] ) ) {
		$workspace_id = sanitize_text_field( wp_unslash( $_GET['workspace_id'] ) );
		if ( ! empty( $workspace_id ) ) {
			update_option( COOKIESHIFT_OPTION_WORKSPACE_ID, $workspace_id, false );
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$current_site_url = cookieshift_normalize_site_url( home_url( '/' ) );
	if ( '' !== $current_site_url ) {
		update_option( COOKIESHIFT_OPTION_SITE_URL, $current_site_url, false );
	}
	$token            = trim( (string) cookieshift_get_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '' ) );
	$site_id          = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$is_now_connected = ( ! empty( $token ) && ! empty( $site_id ) );
	update_option( COOKIESHIFT_OPTION_CONNECTED, $is_now_connected ? '1' : '0', false );
	if ( $is_now_connected ) {
		update_option( COOKIESHIFT_OPTION_CONNECTED_AT, gmdate( 'c' ), false );
	}
	$stored_site_url = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_URL, '' ) );
	cookieshift_lifecycle_log(
		'Module Registration',
		array_merge(
			cookieshift_install_url_diagnostic(),
			array(
				'connected'       => ( '1' === (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) ),
				'has_token'       => ! empty( $token ),
				'has_site_id'     => ! empty( $site_id ),
				'stored_site_url' => $stored_site_url,
				'property_url'    => $stored_site_url,
			)
		)
	);

	if ( $is_sync ) {
		if ( $is_now_connected ) {
			$redirect_args = array( 'connected' => '1' );
		} else {
			cookieshift_set_admin_flash_notice( 'incomplete' );
			$redirect_args = array( 'connect_error' => 'incomplete' );
		}
		wp_safe_redirect( cookieshift_admin_plugin_page_url( $redirect_args ) );
		exit;
	}

	// Legacy non-sync callback: hand off to CookieShift dashboard.
	wp_safe_redirect( cookieshift_hosted_app_url( '/dashboard', $site_id ) );
	exit;
}
add_action( 'admin_post_cookieshift_callback', 'cookieshift_callback' );

/**
 * Generate cryptographically strong state token for connect handshake.
 *
 * @return string
 */
function cookieshift_generate_connect_state() {
	try {
		return bin2hex( random_bytes( 32 ) );
	} catch ( Exception $e ) {
		return wp_generate_password( 64, false, false );
	}
}

/**
 * Persist hashed state with short TTL to reduce replay risk.
 *
 * @param string $state Connect handshake state token.
 * @return void
 */
function cookieshift_persist_connect_state( $state ) {
	$payload = array(
		'hash'      => hash( 'sha256', (string) $state ),
		'expiresAt' => time() + COOKIESHIFT_HANDSHAKE_STATE_TTL,
		'v'         => 1,
	);
	update_option( COOKIESHIFT_OPTION_HANDSHAKE_STATE, wp_json_encode( $payload ), false );
}

/**
 * Validate state using hash_equals semantics and expiry window.
 *
 * @param string $state              Connect handshake state token.
 * @param bool   $consume_on_success Whether to clear stored state after success.
 * @return bool
 */
function cookieshift_validate_connect_state( $state, $consume_on_success = false ) {
	$state = trim( (string) $state );
	if ( '' === $state ) {
		return false;
	}
	$stored = trim( (string) get_option( COOKIESHIFT_OPTION_HANDSHAKE_STATE, '' ) );
	if ( '' === $stored ) {
		return false;
	}
	$decoded = json_decode( $stored, true );
	if ( ! is_array( $decoded ) || empty( $decoded['hash'] ) ) {
		return false;
	}
	$expires_at = isset( $decoded['expiresAt'] ) ? (int) $decoded['expiresAt'] : 0;
	if ( $expires_at <= 0 || time() > $expires_at ) {
		return false;
	}
	$is_valid = hash_equals( (string) $decoded['hash'], hash( 'sha256', $state ) );
	if ( $is_valid && $consume_on_success ) {
		update_option( COOKIESHIFT_OPTION_HANDSHAKE_STATE, '', false );
	}
	return $is_valid;
}

/**
 * AJAX connection status endpoint for plugin page polling.
 *
 * @return void
 */
function cookieshift_ajax_connection_status() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}
	check_ajax_referer( 'cookieshift_admin', 'nonce' );
	$token     = trim( (string) cookieshift_get_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '' ) );
	$site_id   = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$connected = ( '1' === (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) ) && ! empty( $token ) && ! empty( $site_id );
	cookieshift_lifecycle_log(
		'Token Read',
		array_merge(
			cookieshift_install_url_diagnostic(),
			array(
				'connected' => $connected,
				'has_token' => ! empty( $token ),
				'site_id'   => $site_id,
			)
		)
	);
	wp_send_json_success(
		array(
			'connected' => $connected,
			'site_id'   => $site_id,
		)
	);
}
add_action( 'wp_ajax_cookieshift_connection_status', 'cookieshift_ajax_connection_status' );

/**
 * Trigger module sync via CookieShift API.
 *
 * @return void
 */
function cookieshift_ajax_module_sync() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}
	check_ajax_referer( 'cookieshift_admin', 'nonce' );
	$token   = trim( (string) cookieshift_get_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '' ) );
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	if ( '' === $token || '' === $site_id ) {
		wp_send_json_error( array( 'message' => 'not_connected' ), 400 );
	}
	$origin   = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$url      = $origin . '/api/module/sync/' . rawurlencode( $site_id );
	$response = wp_remote_post(
		$url,
		array(
			'timeout' => 15,
			'headers' => cookieshift_plugin_api_headers(),
		)
	);
	if ( is_wp_error( $response ) ) {
		wp_send_json_error( array( 'message' => $response->get_error_message() ), 500 );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = (string) wp_remote_retrieve_body( $response );
	$json = json_decode( $body, true );
	if ( 200 !== $code || ! is_array( $json ) ) {
		wp_send_json_error(
			array(
				'message' => 'sync_failed',
				'code'    => $code,
			),
			$code > 0 ? $code : 500
		);
	}
	cookieshift_capture_connection_entitlements( $json );
	wp_send_json_success( $json );
}
add_action( 'wp_ajax_cookieshift_module_sync', 'cookieshift_ajax_module_sync' );

/**
 * Registers plugin admin menu page.
 *
 * @return void
 */
function cookieshift_register_admin_menu() {
	add_menu_page(
		__( 'CookieShift – Cookie Consent Banner & Compliance Manager', 'cookieshift-consent-management' ),
		__( 'CookieShift', 'cookieshift-consent-management' ),
		'manage_options',
		COOKIESHIFT_MENU_SLUG,
		'cookieshift_render_admin_page',
		plugins_url( 'assets/cookieshift-icon-20.png', COOKIESHIFT_PLUGIN_FILE ),
		60
	);
}
add_action( 'admin_menu', 'cookieshift_register_admin_menu' );

/**
 * Admin styles for consent analytics cards (plugin page only).
 *
 * @param string $hook_suffix Current admin page hook suffix.
 * @return void
 */
function cookieshift_enqueue_admin_analytics_assets( $hook_suffix ) {
	if ( 'toplevel_page_' . COOKIESHIFT_MENU_SLUG !== $hook_suffix ) {
		return;
	}
	wp_register_style(
		'cookieshift-admin-analytics',
		plugins_url( 'assets/admin-dashboard.css', COOKIESHIFT_PLUGIN_FILE ),
		array(),
		COOKIESHIFT_VERSION
	);
	wp_enqueue_style( 'cookieshift-admin-analytics' );
	wp_register_script(
		'cookieshift-admin-tabs',
		plugins_url( 'assets/admin-dashboard-tabs.js', COOKIESHIFT_PLUGIN_FILE ),
		array(),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-admin-tabs' );
	wp_register_script(
		'cookieshift-admin-dashboard',
		plugins_url( 'assets/admin-dashboard.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-admin-tabs' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-admin-dashboard' );
	wp_register_script(
		'cookieshift-admin-consent-setup',
		plugins_url( 'assets/admin-consent-setup.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-admin-tabs' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-admin-consent-setup' );
}
add_action( 'admin_enqueue_scripts', 'cookieshift_enqueue_admin_analytics_assets' );

/**
 * Headers for authenticated plugin API calls to CookieShift.
 *
 * @return array<string, string>
 */
function cookieshift_plugin_api_headers() {
	$token    = trim( (string) cookieshift_get_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '' ) );
	$site_url = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_URL, '' ) );
	if ( '' === $site_url ) {
		$site_url = cookieshift_normalize_site_url( home_url( '/' ) );
	}
	cookieshift_lifecycle_log(
		'Token Read',
		array_merge(
			cookieshift_install_url_diagnostic(),
			array(
				'has_token'    => ! empty( $token ),
				'site_url'     => $site_url,
				'property_url' => $site_url,
			)
		)
	);
	return array(
		'Accept'                        => 'application/json',
		'X-CookieShift-WP-Token'        => $token,
		'X-CookieShift-WP-Site-Url'     => $site_url,
		'X-CookieShift-Module-Token'    => $token,
		'X-CookieShift-Module-Site-Url' => $site_url,
	);
}

/**
 * Fetch module connection status from CookieShift API.
 *
 * @param string $site_id Site UUID.
 * @return array<string, mixed>|null
 */
function cookieshift_fetch_module_status( $site_id ) {
	$site_id = trim( (string) $site_id );
	if ( '' === $site_id ) {
		return null;
	}
	$origin   = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$url      = $origin . '/api/module/status/' . rawurlencode( $site_id );
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 12,
			'headers' => cookieshift_plugin_api_headers(),
		)
	);
	if ( is_wp_error( $response ) ) {
		return null;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = (string) wp_remote_retrieve_body( $response );
	$json = json_decode( $body, true );
	if ( 200 !== $code || ! is_array( $json ) ) {
		return null;
	}
	cookieshift_capture_connection_entitlements( $json );
	if ( ! empty( $json['workspaceName'] ) ) {
		update_option( COOKIESHIFT_OPTION_WORKSPACE_NAME, sanitize_text_field( (string) $json['workspaceName'] ), false );
	}
	if ( ! empty( $json['workspaceId'] ) ) {
		update_option( COOKIESHIFT_OPTION_WORKSPACE_ID, sanitize_text_field( (string) $json['workspaceId'] ), false );
	}
	return $json;
}

/**
 * Transient key for the last successful analytics payload.
 *
 * @param string $site_id Site UUID.
 * @return string
 */
function cookieshift_analytics_cache_key( $site_id ) {
	return 'cookieshift_an_' . md5( (string) $site_id );
}

/**
 * Today's counts from the trend series. Rate uses this same row, not the all-time rate.
 *
 * @param array<string, mixed>|null $analytics Analytics payload.
 * @return array{accepted: int, rejected: int, customized: int, total: int, rate: int, found: bool}
 */
function cookieshift_analytics_today( $analytics ) {
	$empty = array(
		'accepted'   => 0,
		'rejected'   => 0,
		'customized' => 0,
		'total'      => 0,
		'rate'       => 0,
		'found'      => false,
	);
	if ( ! is_array( $analytics ) ) {
		return $empty;
	}
	$local = wp_date( 'Y-m-d' );
	$utc   = gmdate( 'Y-m-d' );
	$row   = null;
	$utc_row = null;
	$trends  = isset( $analytics['trends'] ) && is_array( $analytics['trends'] ) ? $analytics['trends'] : array();
	foreach ( $trends as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$date = (string) ( $item['date'] ?? '' );
		if ( $date === $local ) {
			$row = $item;
			break;
		}
		if ( $date === $utc ) {
			$utc_row = $item;
		}
	}
	if ( ! is_array( $row ) ) {
		$row = $utc_row;
	}
	if ( ! is_array( $row ) ) {
		return $empty;
	}
	$accepted   = (int) ( $row['accepted'] ?? 0 );
	$rejected   = (int) ( $row['rejected'] ?? 0 );
	$customized = (int) ( $row['customized'] ?? 0 );
	$total      = isset( $row['total'] ) ? (int) $row['total'] : ( $accepted + $rejected + $customized );
	return array(
		'accepted'   => $accepted,
		'rejected'   => $rejected,
		'customized' => $customized,
		'total'      => $total,
		'rate'       => $total > 0 ? (int) round( ( $accepted / $total ) * 100 ) : 0,
		'found'      => true,
	);
}

/**
 * Fetch consent analytics from CookieShift API.
 * A timeout or error never becomes a zeroed payload.
 *
 * @param string $site_id Site UUID.
 * @return array<string, mixed>|null
 */
function cookieshift_fetch_plugin_analytics( $site_id ) {
	$site_id = trim( (string) $site_id );
	if ( '' === $site_id ) {
		return null;
	}
	$cache_key = cookieshift_analytics_cache_key( $site_id );
	$cached    = get_transient( $cache_key );
	$cached    = ( is_array( $cached ) && ! empty( $cached['success'] ) ) ? $cached : null;
	$origin    = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$url       = $origin . '/api/plugin/analytics/' . rawurlencode( $site_id ) . '?days=7';
	$response  = wp_remote_get(
		$url,
		array(
			'timeout' => 8,
			'headers' => cookieshift_plugin_api_headers(),
		)
	);
	$failed = is_wp_error( $response );
	$code   = $failed ? 0 : (int) wp_remote_retrieve_response_code( $response );
	$json   = $failed ? null : json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( $failed || 200 !== $code || ! is_array( $json ) || empty( $json['success'] ) || ! isset( $json['accepted'] ) ) {
		if ( is_array( $cached ) ) {
			$cached['cached'] = true;
			return $cached;
		}
		return array(
			'error' => __( 'Unable to load, retry', 'cookieshift-consent-management' ),
			'code'  => 401 === $code ? 401 : 502,
		);
	}
	set_transient( $cache_key, $json, 5 * MINUTE_IN_SECONDS );
	cookieshift_note_consent_activity( $json );
	return $json;
}

/**
 * Format ISO timestamp for admin display.
 *
 * @param string|null $iso ISO string.
 * @return string
 */
function cookieshift_format_admin_datetime( $iso ) {
	$raw = trim( (string) $iso );
	if ( '' === $raw ) {
		return '—';
	}
	$ts = strtotime( $raw );
	if ( false === $ts ) {
		return $raw;
	}
	return wp_date( 'M j, Y g:i a', $ts );
}

/**
 * Normalizes an optional trend value into badge-ready admin UI data.
 *
 * @param mixed $value Trend delta from API payload.
 * @return array<string, string>|null
 */
function cookieshift_get_admin_trend_badge( $value ) {
	if ( null === $value ) {
		return null;
	}
	$raw = is_string( $value ) ? trim( $value ) : $value;
	if ( '' === $raw ) {
		return null;
	}
	if ( is_numeric( $raw ) ) {
		$number    = (float) $raw;
		$formatted = abs( $number );
		$text      = floor( $formatted ) === $formatted ? (string) (int) $formatted : rtrim( rtrim( number_format( $formatted, 1, '.', '' ), '0' ), '.' );
		return array(
			'text'  => ( $number < 0 ? '↓ ' : '↑ ' ) . $text . '%',
			'class' => $number < 0 ? 'is-down' : 'is-up',
		);
	}
	$text = (string) $raw;
	if ( false === strpos( $text, '%' ) ) {
		$text .= '%';
	}
	return array(
		'text'  => $text,
		'class' => false !== strpos( $text, '-' ) ? 'is-down' : 'is-up',
	);
}

/**
 * Builds the inline CMP/embed notice data for the admin dashboard.
 *
 * @return array<string, string>|null
 */
function cookieshift_get_admin_embed_notice_data() {
	$connected = ( '1' === (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) );
	if ( ! $connected ) {
		return null;
	}
	if ( false === apply_filters( 'cookieshift_load_cmp_enforcement', true ) ) {
		return array(
			'tone'    => 'warning',
			'message' => __( 'CookieShift is in legacy banner-only mode (filter cookieshift_load_cmp_enforcement). Third-party prior-consent blocking may be limited. Use full CMP unless you are debugging.', 'cookieshift-consent-management' ),
			'pill'    => __( 'LEGACY MODE', 'cookieshift-consent-management' ),
		);
	}
	return array(
		'tone'    => 'success',
		'message' => __( 'Public sites load the full CookieShift CMP (cmp.js in the document head): consent UI plus script/network enforcement. Browser limitations still apply; review Implementation in the dashboard for tag order guidance.', 'cookieshift-consent-management' ),
		'pill'    => __( 'CMP ACTIVE', 'cookieshift-consent-management' ),
	);
}

/**
 * Builds the inline embed health notice data for the admin dashboard.
 *
 * @return array<string, string>|null
 */
function cookieshift_get_admin_health_notice_data() {
	$connected = ( '1' === (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) );
	if ( ! $connected ) {
		return null;
	}
	$site_id  = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$origin   = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$url      = $origin . '/api/embed/health' . ( '' !== $site_id ? '?siteId=' . rawurlencode( $site_id ) : '' );
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 5,
			'headers' => array( 'Accept' => 'application/json' ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return array(
			'tone'    => 'warning',
			'message' => __( 'CookieShift Module Health: unable to reach embed health endpoint. The banner may still load; this is an admin diagnostic only.', 'cookieshift-consent-management' ) . ' ' . $response->get_error_message(),
			'pill'    => __( 'STATUS: Attention required', 'cookieshift-consent-management' ),
			'detail'  => 'Plugin v' . COOKIESHIFT_VERSION,
		);
	}
	$body = (string) wp_remote_retrieve_body( $response );
	$json = json_decode( $body, true );
	$ok   = is_array( $json ) && ! empty( $json['ok'] );
	return array(
		'tone'    => $ok ? 'success' : 'warning',
		'message' => $ok
			? __( 'CookieShift Module Health: all checks passed (banner + cmp + config reachable). Connection verified over secure CookieShift proxies.', 'cookieshift-consent-management' )
			: __( 'CookieShift Module Health: one or more checks failed. Open the dashboard Implementation page for diagnostics.', 'cookieshift-consent-management' ),
		'pill'    => $ok ? __( 'STATUS: Connected ✓', 'cookieshift-consent-management' ) : __( 'STATUS: Degraded', 'cookieshift-consent-management' ),
		'detail'  => 'Plugin v' . COOKIESHIFT_VERSION,
	);
}

/**
 * Renders plugin admin UI.
 *
 * @return void
 */
function cookieshift_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$token    = trim( (string) cookieshift_get_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '' ) );
	$site_id  = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$site_url = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_URL, '' ) );
	if ( '' === $site_url ) {
		$site_url = cookieshift_normalize_site_url( home_url( '/' ) );
	}
	$site_identity = cookieshift_domain_identity_from_site_url( $site_url );
	if ( '' === $site_identity ) {
		$site_identity = $site_url;
	}
	$is_connected      = ( '1' === (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) ) && ! empty( $token ) && ! empty( $site_id );
	$connection_status = 'disconnected';
	if ( $is_connected ) {
		$connection_status = 'connected';
	} elseif ( ! empty( $site_id ) && empty( $token ) ) {
		$connection_status = 'needs_reconnect';
	} elseif ( ! empty( $site_id ) ) {
		$connection_status = 'needs_reconnect';
	}
	cookieshift_lifecycle_log(
		'Token Read',
		array_merge(
			cookieshift_install_url_diagnostic(),
			array(
				'phase'             => 'admin_page',
				'is_connected'      => $is_connected,
				'connection_status' => $connection_status,
				'has_token'         => ! empty( $token ),
				'has_site_id'       => ! empty( $site_id ),
				'stored_site_url'   => $site_url,
				'property_url'      => $site_url,
			)
		)
	);
	$module_status = ( $is_connected || 'needs_reconnect' === $connection_status ) ? cookieshift_fetch_module_status( $site_id ) : null;
	if ( is_array( $module_status ) ) {
		$remote_status = strtolower( (string) ( $module_status['connectionStatus'] ?? $module_status['health'] ?? $module_status['state'] ?? '' ) );
		if ( in_array( $remote_status, array( 'connected', 'disconnected', 'needs_reconnect', 'pending_verification' ), true ) ) {
			$connection_status = $remote_status;
			$is_connected      = ( 'connected' === $connection_status );
		} elseif ( in_array( $remote_status, array( 'needs_update', 'error' ), true ) ) {
			$connection_status = 'needs_reconnect';
			$is_connected      = false;
		}
	}
	$workspace_name = trim( (string) get_option( COOKIESHIFT_OPTION_WORKSPACE_NAME, '' ) );
	if ( '' === $workspace_name && is_array( $module_status ) && ! empty( $module_status['workspaceName'] ) ) {
		$workspace_name = (string) $module_status['workspaceName'];
	}
	$connected_at = trim( (string) get_option( COOKIESHIFT_OPTION_CONNECTED_AT, '' ) );
	if ( '' === $connected_at && is_array( $module_status ) && ! empty( $module_status['connectedAt'] ) ) {
		$connected_at = (string) $module_status['connectedAt'];
	}
	$last_sync_at  = is_array( $module_status ) && ! empty( $module_status['lastSyncAt'] ) ? (string) $module_status['lastSyncAt'] : '';
	$cached        = $is_connected ? get_transient( cookieshift_analytics_cache_key( $site_id ) ) : null;
	$analytics     = ( is_array( $cached ) && ! empty( $cached['success'] ) && ! isset( $cached['error'] ) ) ? $cached : null;
	$analytics_err = '';
	$has_analytics = $is_connected && is_array( $analytics );
	$dashboard_url  = cookieshift_hosted_app_url( '/dashboard', $site_id );
	$disconnect_url = esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cookieshift_disconnect' ), 'cookieshift_disconnect' ) );
	$pricing_url    = esc_url( 'https://cookieshift.com/pricing/?utm_source=wordpress&utm_medium=plugin&utm_campaign=pro_feature' );
	$docs_url       = esc_url( 'https://cookieshift.com/docs' );
	$support_url    = esc_url( 'https://cookieshift.com/help' );
	$privacy_url    = esc_url( 'https://cookieshift.com/legal/privacy' );
	$warning_notice = '';
	$notice_user    = get_current_user_id();
	$flash_notice   = $notice_user ? get_transient( 'cookieshift_admin_notice_' . $notice_user ) : false;
	if ( is_array( $flash_notice ) ) {
		delete_transient( 'cookieshift_admin_notice_' . $notice_user );
		$code = isset( $flash_notice['code'] ) ? (string) $flash_notice['code'] : '';
		if ( 'invalid_state' === $code ) {
			$warning_notice = __( 'Connection could not be verified. Please try connecting again.', 'cookieshift-consent-management' );
		} elseif ( 'incomplete' === $code ) {
			$warning_notice = __( 'Connection credentials were incomplete. Please try connecting again.', 'cookieshift-consent-management' );
		}
	}
	$workspace_id = trim( (string) get_option( COOKIESHIFT_OPTION_WORKSPACE_ID, '' ) );
	if ( '' === $workspace_id && is_array( $module_status ) && ! empty( $module_status['workspaceId'] ) ) {
		$workspace_id = (string) $module_status['workspaceId'];
	}
	$install_id    = cookieshift_get_install_id();
	$health_notice = $is_connected ? cookieshift_get_admin_health_notice_data() : null;
	$embed_notice  = $is_connected ? cookieshift_get_admin_embed_notice_data() : null;

	cookieshift_render_admin_dashboard_view(
		array(
			'connection_status' => $connection_status,
			'is_connected'      => $is_connected,
			'has_analytics'     => $has_analytics,
			'analytics'         => $analytics,
			'analytics_err'     => $analytics_err,
			'site_id'           => $site_id,
			'site_url'          => $site_url,
			'site_identity'     => $site_identity,
			'workspace_name'    => $workspace_name,
			'workspace_id'      => $workspace_id,
			'connected_at'      => $connected_at,
			'last_sync_at'      => $last_sync_at,
			'install_id'        => $install_id,
			'dashboard_url'     => $dashboard_url,
			'disconnect_url'    => $disconnect_url,
			'pricing_url'       => $pricing_url,
			'docs_url'          => $docs_url,
			'support_url'       => $support_url,
			'privacy_url'       => $privacy_url,
			'warning_notice'    => $warning_notice,
			'health_notice'     => $health_notice,
			'embed_notice'      => $embed_notice,
		)
	);

	$cookieshift_admin_js = wp_json_encode(
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'adminNonce'   => wp_create_nonce( 'cookieshift_admin' ),
			'restUrl'      => esc_url_raw( rest_url( 'cookieshift/v1/analytics' ) ),
			'restNonce'    => wp_create_nonce( 'wp_rest' ),
			'isConnected'  => (bool) $is_connected,
			'hasAnalytics' => (bool) $has_analytics,
			'today'        => wp_date( 'Y-m-d' ),
			'todayUtc'     => gmdate( 'Y-m-d' ),
			'i18n'         => array(
				'rate'            => __( 'Rate', 'cookieshift-consent-management' ),
				'noConsentEvents' => __( 'No consent events yet. Accept or reject cookies on your public site to populate analytics.', 'cookieshift-consent-management' ),
				'updated'         => __( 'Updated:', 'cookieshift-consent-management' ),
				'liveSync'        => __( 'Live sync', 'cookieshift-consent-management' ),
				'syncing'         => __( 'Syncing…', 'cookieshift-consent-management' ),
				'syncError'       => __( 'Sync error', 'cookieshift-consent-management' ),
			),
		)
	);
	if ( false !== $cookieshift_admin_js ) {
		wp_add_inline_script(
			'cookieshift-admin-dashboard',
			'window.cookieshiftAdmin = ' . $cookieshift_admin_js . ';',
			'before'
		);
	}
	$cookieshift_consent_js = wp_json_encode(
		array(
			'restUrl'     => esc_url_raw( rest_url( 'cookieshift/v1/banner-config' ) ),
			'restNonce'   => wp_create_nonce( 'wp_rest' ),
			'isConnected' => (bool) $is_connected,
			'planLocks'   => array(
				'locked'     => ! cookieshift_banner_pro_unlocked(),
				'plansTab'   => 'go-pro',
				'pricingUrl' => 'https://cookieshift.com/pricing/?utm_source=wordpress&utm_medium=plugin&utm_campaign=pro_feature',
			),
		)
	);
	if ( false !== $cookieshift_consent_js ) {
		wp_add_inline_script(
			'cookieshift-admin-consent-setup',
			'window.cookieshiftConsentSetup = ' . $cookieshift_consent_js . ';',
			'before'
		);
	}
}

/**
 * Disconnects plugin from CookieShift and clears local credentials.
 *
 * @return void
 */
function cookieshift_disconnect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to disconnect CookieShift.', 'cookieshift-consent-management' ), esc_html__( 'Forbidden', 'cookieshift-consent-management' ), array( 'response' => 403 ) );
	}
	check_admin_referer( 'cookieshift_disconnect' );
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$token   = trim( (string) cookieshift_get_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '' ) );
	if ( '' !== $site_id && '' !== $token ) {
		$origin = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
		$url    = $origin . '/api/module/disconnect/' . rawurlencode( $site_id );
		wp_remote_post(
			$url,
			array(
				'timeout' => 8,
				'headers' => array(
					'Content-Type'               => 'application/json',
					'X-CookieShift-WP-Token'     => $token,
					'X-CookieShift-Module-Token' => $token,
				),
				'body'    => wp_json_encode( array( 'siteId' => $site_id ) ),
			)
		);
	}

	// Keep site_id / site_url so the plugin can reconnect to the same property.
	delete_option( COOKIESHIFT_OPTION_TOKEN );
	cookieshift_update_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '', false );
	delete_option( COOKIESHIFT_OPTION_HANDSHAKE_STATE );
	update_option( COOKIESHIFT_OPTION_CONNECTED, '0', false );
	cookieshift_lifecycle_log(
		'Module Disconnect',
		array(
			'site_id'            => $site_id,
			'kept_for_reconnect' => true,
		)
	);

	wp_safe_redirect(
		cookieshift_admin_plugin_page_url( array( 'disconnected' => '1' ) )
	);
	exit;
}
add_action( 'admin_post_cookieshift_disconnect', 'cookieshift_disconnect' );

/**
 * Normalize a locale/language tag to a CookieShift banner locale code.
 *
 * @param mixed $raw Raw locale (e.g. fr_FR, fr-FR, fr).
 * @return string Normalized code or empty string.
 */
function cookieshift_normalize_banner_locale( $raw ) {
	$s = strtolower( str_replace( '_', '-', trim( (string) $raw ) ) );
	if ( '' === $s || 'auto' === $s || 'default' === $s ) {
		return '';
	}
	// Keep CookieShift regional catalog codes; otherwise use the ISO language base (fr_FR → fr).
	$known_regional = array( 'zh-tw', 'pt-br', 'es-mx', 'es-ar', 'fr-ca' );
	if ( in_array( $s, $known_regional, true ) ) {
		return $s;
	}
	if ( preg_match( '/^[a-z]{2}$/', $s ) ) {
		return $s;
	}
	$parts = explode( '-', $s );
	$base  = isset( $parts[0] ) ? $parts[0] : '';
	return preg_match( '/^[a-z]{2}$/', $base ) ? $base : '';
}

/**
 * Resolve the active WordPress/site language for CookieShift banner content.
 * Prefers Polylang / WPML when present, otherwise the current WP locale.
 *
 * @return string Normalized locale code (e.g. fr), or empty to keep CookieShift defaults.
 */
function cookieshift_resolve_active_site_locale() {
	$raw = '';
	if ( function_exists( 'pll_current_language' ) ) {
		$pll = pll_current_language( 'slug' );
		if ( is_string( $pll ) && '' !== $pll ) {
			$raw = $pll;
		}
	}
	if ( '' === $raw ) {
		$wpml = apply_filters( 'wpml_current_language', null );
		if ( is_string( $wpml ) && '' !== $wpml && 'all' !== $wpml ) {
			$raw = $wpml;
		}
	}
	if ( '' === $raw && defined( 'ICL_LANGUAGE_CODE' ) ) {
		$icl = ICL_LANGUAGE_CODE;
		if ( is_string( $icl ) && '' !== $icl && 'all' !== $icl ) {
			$raw = $icl;
		}
	}
	if ( '' === $raw ) {
		$raw = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	}
	$normalized = cookieshift_normalize_banner_locale( $raw );
	/**
	 * Filter the active site locale seeded into CookieShift's locale override.
	 *
	 * @param string $normalized Normalized banner locale (e.g. fr).
	 * @param string $raw        Raw detected locale/language code.
	 */
	return (string) apply_filters( 'cookieshift_active_site_locale', $normalized, $raw );
}

/**
 * Inline JS that seeds cmp.js's existing locale override (localStorage key cookieshift:locale:{siteId}).
 * Falls back to document.documentElement.lang when PHP could not resolve a locale.
 *
 * @param string $site_id CookieShift site id.
 * @return string
 */
function cookieshift_frontend_locale_bootstrap_js( $site_id ) {
	$site_id = trim( (string) $site_id );
	if ( '' === $site_id ) {
		return '';
	}
	$locale  = cookieshift_resolve_active_site_locale();
	$site_js = wp_json_encode( $site_id );
	$loc_js  = wp_json_encode( $locale );
	if ( false === $site_js || false === $loc_js ) {
		return '';
	}
	return '(function(){var siteId=' . $site_js . ';var fromCms=' . $loc_js . ';function norm(raw){var s=String(raw||"").trim().toLowerCase().replace(/_/g,"-");if(!s||s==="auto"||s==="default")return"";var regional=["zh-tw","pt-br","es-mx","es-ar","fr-ca"];if(regional.indexOf(s)>=0)return s;if(/^[a-z]{2}$/.test(s))return s;var b=s.split("-")[0];return /^[a-z]{2}$/.test(b)?b:"";}var code=norm(fromCms);if(!code){try{code=norm(document.documentElement&&document.documentElement.lang);}catch(e){code="";}}if(!siteId||!code)return;try{localStorage.setItem("cookieshift:locale:"+siteId,code);}catch(e){}})();';
}

/**
 * Legacy: banner.js only (UI, limited third-party blocking). Use only when filter disables CMP.
 *
 * @return void
 */
function cookieshift_enqueue_frontend_banner_only() {
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$origin  = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$src     = $origin . '/banner.js?v=' . rawurlencode( COOKIESHIFT_VERSION );
	wp_register_script( 'cookieshift-banner', $src, array(), COOKIESHIFT_VERSION, false );
	wp_enqueue_script( 'cookieshift-banner' );
	$locale_js = cookieshift_frontend_locale_bootstrap_js( $site_id );
	if ( '' !== $locale_js ) {
		wp_add_inline_script( 'cookieshift-banner', $locale_js, 'before' );
	}
	$pro_lock_js = cookieshift_frontend_pro_lock_js();
	if ( '' !== $pro_lock_js ) {
		wp_add_inline_script( 'cookieshift-banner', $pro_lock_js, 'before' );
	}
	if ( '' !== $site_id ) {
		wp_script_add_data( 'cookieshift-banner', 'cookieshift_site_id', $site_id );
	}
	wp_script_add_data( 'cookieshift-banner', 'cookieshift_api', $origin );
	wp_script_add_data( 'cookieshift-banner', 'cookieshift_mode', 'banner' );
	wp_script_add_data( 'cookieshift-banner', 'strategy', 'async' );
}

/**
 * Enqueue CookieShift CMP (consent UI + enforcement) in the document head.
 * Set `add_filter( 'cookieshift_load_cmp_enforcement', '__return_false' );` to fall back to banner.js only.
 *
 * @return void
 */
function cookieshift_enqueue_frontend_cmp_script() {
	if ( is_admin() ) {
		return;
	}
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	if ( false === apply_filters( 'cookieshift_load_cmp_enforcement', true ) ) {
		cookieshift_enqueue_frontend_banner_only();
		return;
	}
	$origin = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$cmp    = $origin . '/cmp.js?v=' . rawurlencode( COOKIESHIFT_VERSION );
	$debug  = ( defined( 'WP_DEBUG' ) && WP_DEBUG );
	wp_register_script( 'cookieshift-cmp', $cmp, array(), COOKIESHIFT_VERSION, false );
	wp_enqueue_script( 'cookieshift-cmp' );
	$locale_js = cookieshift_frontend_locale_bootstrap_js( $site_id );
	if ( '' !== $locale_js ) {
		wp_add_inline_script( 'cookieshift-cmp', $locale_js, 'before' );
	}
	$pro_lock_js = cookieshift_frontend_pro_lock_js();
	if ( '' !== $pro_lock_js ) {
		wp_add_inline_script( 'cookieshift-cmp', $pro_lock_js, 'before' );
	}
	wp_script_add_data( 'cookieshift-cmp', 'strategy', 'defer' );
	if ( '' !== $site_id ) {
		wp_script_add_data( 'cookieshift-cmp', 'cookieshift_site_id', $site_id );
	}
	wp_script_add_data( 'cookieshift-cmp', 'cookieshift_api', $origin );
	wp_script_add_data( 'cookieshift-cmp', 'cookieshift_mode', 'cmp' );
	if ( $debug ) {
		wp_script_add_data( 'cookieshift-cmp', 'cookieshift_debug', '1' );
	}
}
add_action( 'wp_enqueue_scripts', 'cookieshift_enqueue_frontend_cmp_script', 1 );

/**
 * Add required data attributes / crossorigin to CookieShift embed scripts.
 *
 * @param string $tag    Script HTML tag.
 * @param string $handle Script handle.
 * @param string $src    Script source URL.
 * @return string
 */
function cookieshift_filter_script_loader_tag( $tag, $handle, $src ) {
	unset( $src );
	if ( 'cookieshift-cmp' !== $handle && 'cookieshift-banner' !== $handle ) {
		return $tag;
	}
	$site_id  = wp_scripts()->get_data( $handle, 'cookieshift_site_id' );
	$api      = wp_scripts()->get_data( $handle, 'cookieshift_api' );
	$debug    = wp_scripts()->get_data( $handle, 'cookieshift_debug' );
	$strategy = wp_scripts()->get_data( $handle, 'strategy' );
	$attrs    = ' crossorigin="anonymous"';
	if ( $site_id ) {
		$attrs .= ' data-site-id="' . esc_attr( (string) $site_id ) . '"';
	}
	if ( $api ) {
		$attrs .= ' data-api="' . esc_attr( (string) $api ) . '"';
	}
	if ( $debug ) {
		$attrs .= ' data-debug="1"';
	}
	if ( 'async' === $strategy && false === strpos( $tag, ' async' ) ) {
		$attrs .= ' async';
	}
	if ( 'defer' === $strategy && false === strpos( $tag, ' defer' ) ) {
		$attrs .= ' defer';
	}
	if ( false === strpos( $tag, ' crossorigin=' ) ) {
		return str_replace( ' src', $attrs . ' src', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'cookieshift_filter_script_loader_tag', 10, 3 );

/**
 * Admin notice: clarify enforcement mode on the plugin screen.
 *
 * @return void
 */
function cookieshift_admin_embed_notice() {
	$notice = cookieshift_get_admin_embed_notice_data();
	if ( ! is_array( $notice ) ) {
		return;
	}
	if ( 'warning' === ( $notice['tone'] ?? '' ) ) {
		echo '<div class="notice notice-warning"><p>';
		echo esc_html( (string) $notice['message'] );
		echo '</p></div>';
		return;
	}
	echo '<div class="notice notice-success"><p>';
	echo esc_html( (string) $notice['message'] );
	echo '</p></div>';
}

/**
 * REST endpoint: proxies the CookieShift /api/embed/health probe so site owners
 * can confirm banner reachability + config sync from inside wp-admin without
 * exposing browser-side requests to a third-party origin.
 *
 * Route: GET /wp-json/cookieshift/v1/health
 * Auth: capability `manage_options` (admin-only).
 *
 * @return void
 */
function cookieshift_register_plugin_rest_routes() {
	register_rest_route(
		'cookieshift/v1',
		'/health',
		array(
			'methods'             => 'GET',
			'callback'            => 'cookieshift_rest_health_callback',
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		)
	);
	register_rest_route(
		'cookieshift/v1',
		'/analytics',
		array(
			'methods'             => 'GET',
			'callback'            => 'cookieshift_rest_analytics_callback',
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		)
	);
	register_rest_route(
		'cookieshift/v1',
		'/banner-config',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'cookieshift_rest_banner_config_read',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'cookieshift_rest_banner_config_save',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			),
		)
	);
}
add_action( 'rest_api_init', 'cookieshift_register_plugin_rest_routes' );

/**
 * REST callback: GET /wp-json/cookieshift/v1/health
 * Calls the upstream /api/embed/health endpoint and returns its JSON payload.
 *
 * @param WP_REST_Request $request REST request object.
 * @return WP_REST_Response
 */
function cookieshift_rest_health_callback( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	unset( $request );
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$origin  = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$url     = $origin . '/api/embed/health';
	if ( '' !== $site_id ) {
		$url .= '?siteId=' . rawurlencode( $site_id );
	}
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 8,
			'headers' => array(
				'Accept' => 'application/json',
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_REST_Response(
			array(
				'success'      => false,
				'plugin'       => COOKIESHIFT_VERSION,
				'siteId'       => $site_id,
				'upstream_url' => $url,
				'error'        => $response->get_error_message(),
			),
			502
		);
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = (string) wp_remote_retrieve_body( $response );
	$json = json_decode( $body, true );
	return new WP_REST_Response(
		array(
			'success'      => 200 === $code,
			'plugin'       => COOKIESHIFT_VERSION,
			'siteId'       => $site_id,
			'upstream_url' => $url,
			'upstream'     => is_array( $json ) ? $json : array( 'raw' => $body ),
		),
		200 === $code ? 200 : 502
	);
}

/**
 * REST callback: GET /wp-json/cookieshift/v1/analytics
 * Proxies CookieShift plugin analytics for wp-admin refresh (token stays server-side).
 *
 * @param WP_REST_Request $request REST request object.
 * @return WP_REST_Response
 */
function cookieshift_rest_analytics_callback( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	unset( $request );
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	if ( '' === $site_id || '1' !== (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Site is not connected to CookieShift.', 'cookieshift-consent-management' ),
			),
			400
		);
	}
	$data = cookieshift_fetch_plugin_analytics( $site_id );
	if ( is_array( $data ) && ! empty( $data['error'] ) ) {
		$code = isset( $data['code'] ) ? (int) $data['code'] : 502;
		if ( $code < 400 || $code > 599 ) {
			$code = 502;
		}
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => (string) $data['error'],
				'code'    => $code,
			),
			$code
		);
	}
	if ( ! is_array( $data ) || empty( $data['success'] ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Unable to load analytics from CookieShift.', 'cookieshift-consent-management' ),
			),
			502
		);
	}
	return new WP_REST_Response( $data, 200 );
}

/**
 * Upstream WordPress banner-config URL for the stored site only.
 *
 * @return string
 */
function cookieshift_banner_config_upstream_url() {
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	$origin  = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	if ( '' === $site_id ) {
		return '';
	}
	return $origin . '/api/wordpress/banner-config/' . rawurlencode( $site_id );
}

/**
 * Proxy a CookieShift banner-config response into the WordPress REST API.
 * The browser never supplies the site id or module token.
 *
 * @param array|WP_Error $response HTTP response.
 * @return WP_REST_Response
 */
function cookieshift_proxy_banner_config_response( $response ) {
	if ( is_wp_error( $response ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => $response->get_error_message(),
			),
			502
		);
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = (string) wp_remote_retrieve_body( $response );
	$json = json_decode( $body, true );
	if ( ! is_array( $json ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'CookieShift returned an unexpected response.', 'cookieshift-consent-management' ),
			),
			502
		);
	}
	$status = ( $code >= 200 && $code < 300 ) ? 200 : ( ( $code >= 400 && $code <= 599 ) ? $code : 502 );
	if ( $status >= 200 && $status < 300 ) {
		cookieshift_capture_connection_entitlements( $json );
		$json = cookieshift_apply_pro_locks_to_config_body( $json );
	}
	return new WP_REST_Response( $json, $status );
}

/**
 * REST: GET /wp-json/cookieshift/v1/banner-config
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_banner_config_read( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	unset( $request );
	if ( '1' !== (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Site is not connected to CookieShift.', 'cookieshift-consent-management' ),
			),
			400
		);
	}
	$url = cookieshift_banner_config_upstream_url();
	if ( '' === $url ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Site is not connected to CookieShift.', 'cookieshift-consent-management' ),
			),
			400
		);
	}
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 15,
			'headers' => cookieshift_plugin_api_headers(),
		)
	);
	return cookieshift_proxy_banner_config_response( $response );
}

/**
 * REST: POST /wp-json/cookieshift/v1/banner-config
 * Forwards the editor payload. Site id stays the stored option.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_banner_config_save( $request ) {
	if ( '1' !== (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Site is not connected to CookieShift.', 'cookieshift-consent-management' ),
			),
			400
		);
	}
	$url = cookieshift_banner_config_upstream_url();
	if ( '' === $url ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Site is not connected to CookieShift.', 'cookieshift-consent-management' ),
			),
			400
		);
	}
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = array();
	}
	unset( $params['siteId'], $params['site_id'], $params['configVersion'] );
	$params                  = cookieshift_apply_pro_locks_to_config_body( $params );
	$headers                 = cookieshift_plugin_api_headers();
	$headers['Content-Type'] = 'application/json';
	$response                = wp_remote_post(
		$url,
		array(
			'timeout' => 20,
			'headers' => $headers,
			'body'    => wp_json_encode( $params ),
		)
	);
	return cookieshift_proxy_banner_config_response( $response );
}

/**
 * Admin notice: surface module health (cmp.js reachable, config found) on the
 * plugin screen. Only shown when the site is connected so we never make a
 * stray outbound request from unconfigured installs.
 *
 * @return void
 */
function cookieshift_admin_health_notice() {
	$notice = cookieshift_get_admin_health_notice_data();
	if ( ! is_array( $notice ) ) {
		return;
	}
	if ( 'warning' === ( $notice['tone'] ?? '' ) ) {
		echo '<div class="notice notice-warning"><p>';
		echo esc_html( (string) $notice['message'] );
		echo '</p></div>';
		return;
	}
	echo '<div class="notice notice-success"><p>';
	echo esc_html( (string) $notice['message'] );
	echo '</p></div>';
}
