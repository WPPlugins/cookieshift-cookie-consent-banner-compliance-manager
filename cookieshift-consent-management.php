<?php
/**
 * Plugin Name: CookieShift – Cookie Consent Banner & Compliance Manager
 * Plugin URI: https://cookieshift.com/
 * Description: Cookie consent banner and compliance manager for WordPress — customizable banners, script control, scanning, and consent analytics.
 * Version: 2.2.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: CookieShift
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cookieshift-cookie-consent-banner-compliance-manager
 * Domain Path: /languages
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Prevent fatal "Cannot redeclare cookieshift_*" when another CookieShift copy
 * (e.g. 2.1.0) is already loaded. WordPress loads the plugin being activated
 * while other active plugins remain in memory — 101 shared function names.
 */
if ( defined( 'COOKIESHIFT_PLUGIN_FILE' ) && COOKIESHIFT_PLUGIN_FILE !== __FILE__ ) {
	$cs_is_activation = (
		( isset( $_REQUEST['action'] ) && 'activate' === $_REQUEST['action'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		|| ( isset( $_REQUEST['action'] ) && 'activate-selected' === $_REQUEST['action'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	);
	if ( $cs_is_activation && function_exists( 'wp_die' ) ) {
		$active = defined( 'COOKIESHIFT_PLUGIN_BASENAME' ) ? COOKIESHIFT_PLUGIN_BASENAME : 'CookieShift';
		wp_die(
			esc_html(
				sprintf(
					/* translators: %s: active plugin basename */
					__( 'Another CookieShift plugin is already active (%s). Deactivate that copy first, then activate this version. Do not run two CookieShift installs at once.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
					$active
				)
			),
			esc_html__( 'CookieShift activation blocked', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			array( 'back_link' => true )
		);
	}
	if ( ! function_exists( 'cookieshift_duplicate_instance_notice' ) ) {
		/**
		 * Admin notice when a second CookieShift copy is present.
		 *
		 * @return void
		 */
		function cookieshift_duplicate_instance_notice() {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			$active = defined( 'COOKIESHIFT_PLUGIN_BASENAME' ) ? COOKIESHIFT_PLUGIN_BASENAME : 'CookieShift';
			echo '<div class="notice notice-error"><p>';
			echo esc_html(
				sprintf(
					/* translators: %s: active plugin basename */
					__( 'Another CookieShift plugin is already active (%s). Deactivate it before activating this copy to avoid a fatal error.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
					$active
				)
			);
			echo '</p></div>';
		}
	}
	add_action( 'admin_notices', 'cookieshift_duplicate_instance_notice' );
	return;
}

define( 'COOKIESHIFT_VERSION', '2.2.1' );
define( 'COOKIESHIFT_TEXT_DOMAIN', 'cookieshift-cookie-consent-banner-compliance-manager' );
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

require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-partials/icons.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-partials/color-field.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-partials/header.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-partials/nav.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-partials/footer.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-dashboard-view.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-prompts.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/admin-plan-locks.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/translation-schema.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/locale-runtime.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/local-banner-config.php';
require_once COOKIESHIFT_PLUGIN_DIR . 'includes/policy-generator.php';

/**
 * One-time flag: redirect to the CookieShift admin dashboard after plugin activation.
 */
define( 'COOKIESHIFT_OPTION_ACTIVATION_REDIRECT', 'cookieshift_activation_redirect' );

/**
 * Plugin activation: seed local banner config and schedule admin dashboard redirect.
 *
 * @return void
 */
function cookieshift_activate_plugin() {
	cookieshift_get_install_id();
	cookieshift_ensure_local_banner_config();
	add_option( COOKIESHIFT_OPTION_ACTIVATION_REDIRECT, '1', '', false );
}
register_activation_hook( COOKIESHIFT_PLUGIN_FILE, 'cookieshift_activate_plugin' );

/**
 * Ensure local banner config exists for already-installed plugins.
 *
 * @return void
 */
function cookieshift_maybe_seed_local_banner_config() {
	cookieshift_ensure_local_banner_config();
}
add_action( 'admin_init', 'cookieshift_maybe_seed_local_banner_config', 5 );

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
		wp_die( esc_html__( 'You do not have permission to connect CookieShift.', 'cookieshift-cookie-consent-banner-compliance-manager' ), esc_html__( 'Forbidden', 'cookieshift-cookie-consent-banner-compliance-manager' ), array( 'response' => 403 ) );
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
			$sync_result   = cookieshift_push_local_banner_config_to_cloud();
			$redirect_args = array( 'connected' => '1' );
			if ( is_wp_error( $sync_result ) ) {
				$redirect_args['local_sync'] = 'failed';
				cookieshift_set_admin_flash_notice( 'local_sync_failed' );
			} elseif ( true === $sync_result ) {
				$redirect_args['local_sync'] = 'pushed';
			}
		} else {
			cookieshift_set_admin_flash_notice( 'incomplete' );
			$redirect_args = array( 'connect_error' => 'incomplete' );
		}
		wp_safe_redirect( cookieshift_admin_plugin_page_url( $redirect_args ) );
		exit;
	}

	// Legacy non-sync callback: push local config then hand off to CookieShift dashboard.
	if ( $is_now_connected ) {
		cookieshift_push_local_banner_config_to_cloud();
	}
	wp_safe_redirect( cookieshift_hosted_app_url( '/dashboard', $site_id ) );
	exit;
}
add_action( 'admin_post_cookieshift_callback', 'cookieshift_callback' );

/**
 * Push local banner configuration to CookieShift after connect (local wins).
 *
 * @return true|false|WP_Error True if pushed, false if skipped, WP_Error on failure.
 */
function cookieshift_push_local_banner_config_to_cloud() {
	if ( ! cookieshift_is_site_connected() ) {
		return false;
	}
	if ( ! cookieshift_local_config_needs_sync() ) {
		return false;
	}
	$url = cookieshift_banner_config_upstream_url();
	if ( '' === $url ) {
		return new WP_Error( 'cookieshift_no_upstream', __( 'Missing CookieShift banner-config URL.', 'cookieshift-cookie-consent-banner-compliance-manager' ) );
	}
	$payload                 = cookieshift_local_config_as_editor_payload();
	$headers                 = cookieshift_plugin_api_headers();
	$headers['Content-Type'] = 'application/json';
	$response                = wp_remote_post(
		$url,
		array(
			'timeout' => 20,
			'headers' => $headers,
			'body'    => wp_json_encode( $payload ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( $code < 200 || $code >= 300 ) {
		$body = (string) wp_remote_retrieve_body( $response );
		return new WP_Error( 'cookieshift_sync_http', __( 'Local banner sync failed.', 'cookieshift-cookie-consent-banner-compliance-manager' ), array( 'status' => $code, 'body' => $body ) );
	}
	$json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( is_array( $json ) ) {
		cookieshift_capture_connection_entitlements( $json );
		$mirrored = cookieshift_present_local_banner_config_from_cloud( $json );
		if ( is_array( $mirrored ) ) {
			cookieshift_save_local_banner_config( $mirrored, false );
		}
	}
	cookieshift_clear_local_config_dirty();
	return true;
}

/**
 * Map a cloud banner-config response into a local editor payload for mirroring.
 *
 * @param array<string, mixed> $json Cloud JSON.
 * @return array<string, mixed>|null
 */
function cookieshift_present_local_banner_config_from_cloud( $json ) {
	if ( ! is_array( $json ) ) {
		return null;
	}
	$src = isset( $json['config'] ) && is_array( $json['config'] ) ? $json['config'] : $json;
	if ( empty( $src['bannerSettings'] ) || ! is_array( $src['bannerSettings'] ) ) {
		return null;
	}
	return array(
		'bannerSettings'        => $src['bannerSettings'],
		'translations'          => isset( $src['translations'] ) && is_array( $src['translations'] ) ? $src['translations'] : array(),
		'legalLinks'            => isset( $src['legalLinks'] ) && is_array( $src['legalLinks'] ) ? $src['legalLinks'] : array(),
		'complianceMode'        => isset( $src['complianceMode'] ) ? $src['complianceMode'] : 'GDPR',
		'strictMode'            => ! isset( $src['strictMode'] ) || ! empty( $src['strictMode'] ),
		'doNotSellEnabled'      => ! empty( $src['doNotSellEnabled'] ),
		'consentExpirationDays' => isset( $src['consentExpirationDays'] ) ? (int) $src['consentExpirationDays'] : 30,
		'integrations'          => isset( $src['integrations'] ) && is_array( $src['integrations'] ) ? $src['integrations'] : array(),
		'removedLocales'        => array(),
		'configVersion'         => isset( $src['configVersion'] ) ? (int) $src['configVersion'] : 1,
	);
}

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
		__( 'CookieShift – Cookie Consent Banner & Compliance Manager', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		__( 'CookieShift', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
	// Consent Setup: local when disconnected, CookieShift backend when connected.
	// Native wp_editor for banner message (Visual / Text).
	if ( function_exists( 'wp_enqueue_editor' ) ) {
		wp_enqueue_editor();
	}
	wp_enqueue_script( 'jquery' );
	wp_register_script(
		'cookieshift-admin-consent-setup',
		plugins_url( 'assets/admin-consent-setup.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-admin-tabs', 'jquery', 'editor' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-admin-consent-setup' );
	wp_register_script(
		'cookieshift-admin-cookie-manager',
		plugins_url( 'assets/admin-cookie-manager.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-admin-tabs' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-admin-cookie-manager' );
	wp_register_script(
		'cookieshift-admin-policy-generator',
		plugins_url( 'assets/admin-policy-generator.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-admin-tabs' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-admin-policy-generator' );
	$cookieshift_policy_js = wp_json_encode(
		array(
			'restUrl'   => esc_url_raw( rest_url( 'cookieshift/v1/policy-draft' ) ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'i18n'      => array(
				'generated' => __( 'Draft generated. Review and edit before publishing.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'copied'    => __( 'Copied to clipboard.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'error'     => __( 'Unable to generate policy draft.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'empty'     => __( 'Generate a draft first.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			),
		)
	);
	if ( false !== $cookieshift_policy_js ) {
		wp_add_inline_script(
			'cookieshift-admin-policy-generator',
			'window.cookieshiftPolicyGenerator = ' . $cookieshift_policy_js . ';',
			'before'
		);
	}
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
			'error' => __( 'Unable to load, retry', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
			'message' => __( 'CookieShift is in legacy banner-only mode (filter cookieshift_load_cmp_enforcement). Third-party prior-consent blocking may be limited. Use full CMP unless you are debugging.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			'pill'    => __( 'LEGACY MODE', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		);
	}
	return array(
		'tone'    => 'success',
		'message' => __( 'Public sites load the full CookieShift CMP (cmp.js in the document head): consent UI plus script/network enforcement. Browser limitations still apply; review Implementation in the dashboard for tag order guidance.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'pill'    => __( 'CMP ACTIVE', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
			'message' => __( 'CookieShift Module Health: unable to reach embed health endpoint. The banner may still load; this is an admin diagnostic only.', 'cookieshift-cookie-consent-banner-compliance-manager' ) . ' ' . $response->get_error_message(),
			'pill'    => __( 'STATUS: Attention required', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			'detail'  => 'Plugin v' . COOKIESHIFT_VERSION,
		);
	}
	$body = (string) wp_remote_retrieve_body( $response );
	$json = json_decode( $body, true );
	$ok   = is_array( $json ) && ! empty( $json['ok'] );
	return array(
		'tone'    => $ok ? 'success' : 'warning',
		'message' => $ok
			? __( 'CookieShift Module Health: all checks passed (banner + cmp + config reachable). Connection verified over secure CookieShift proxies.', 'cookieshift-cookie-consent-banner-compliance-manager' )
			: __( 'CookieShift Module Health: one or more checks failed. Open the dashboard Implementation page for diagnostics.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'pill'    => $ok ? __( 'STATUS: Connected ✓', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'STATUS: Degraded', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
			$warning_notice = __( 'Connection could not be verified. Please try connecting again.', 'cookieshift-cookie-consent-banner-compliance-manager' );
		} elseif ( 'incomplete' === $code ) {
			$warning_notice = __( 'Connection credentials were incomplete. Please try connecting again.', 'cookieshift-cookie-consent-banner-compliance-manager' );
		} elseif ( 'local_sync_failed' === $code ) {
			$warning_notice = __( 'Connected, but local banner sync failed — open the CookieShift dashboard to review your banner configuration.', 'cookieshift-cookie-consent-banner-compliance-manager' );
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
				'rate'            => __( 'Rate', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'noConsentEvents' => __( 'No consent events yet. Accept or reject cookies on your public site to populate analytics.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'updated'         => __( 'Updated:', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'liveSync'        => __( 'Live sync', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'syncing'         => __( 'Syncing…', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'syncError'       => __( 'Sync error', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
			'restUrl'             => esc_url_raw( rest_url( 'cookieshift/v1/banner-config' ) ),
			'privacyPagesUrl'     => esc_url_raw( rest_url( 'cookieshift/v1/privacy-pages' ) ),
			'restNonce'           => wp_create_nonce( 'wp_rest' ),
			'isConnected'         => (bool) $is_connected,
			'connectUrl'          => cookieshift_connect_url(),
			// Live Preview loads the same hosted banner.js renderer as the storefront.
			'siteId'              => '' !== (string) $site_id ? (string) $site_id : cookieshift_local_site_key(),
			'origin'              => untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) ),
			'scriptVersion'       => COOKIESHIFT_VERSION,
			'privacyBridgeUrl'    => esc_url_raw( plugins_url( 'assets/privacy-link-bridge.js', COOKIESHIFT_PLUGIN_FILE ) ),
			'themeBridgeUrl'         => esc_url_raw( plugins_url( 'assets/banner-theme-bridge.js', COOKIESHIFT_PLUGIN_FILE ) ),
			'prefButtonsBridgeUrl'   => esc_url_raw( plugins_url( 'assets/preference-buttons-bridge.js', COOKIESHIFT_PLUGIN_FILE ) ),
			'acceptActionBridgeUrl'  => esc_url_raw( plugins_url( 'assets/accept-action-bridge.js', COOKIESHIFT_PLUGIN_FILE ) ),
			'bannerUiCssUrl'         => esc_url_raw( add_query_arg( 'ver', COOKIESHIFT_VERSION, plugins_url( 'assets/banner-ui.css', COOKIESHIFT_PLUGIN_FILE ) ) ),
			'bannerUiCss'            => function_exists( 'cookieshift_banner_ui_css_contents' ) ? cookieshift_banner_ui_css_contents() : '',
			'bannerFontCss'          => function_exists( 'cookieshift_banner_ui_font_face_css' ) ? cookieshift_banner_ui_font_face_css() : '',
			'bannerUiPolishVer'      => COOKIESHIFT_VERSION,
			'translationKeys'     => function_exists( 'cookieshift_translation_editable_keys' )
				? cookieshift_translation_editable_keys()
				: ( function_exists( 'cookieshift_translation_flat_keys' ) ? cookieshift_translation_flat_keys() : array() ),
			'translationDefaults' => function_exists( 'cookieshift_translation_default_en_flat' ) ? cookieshift_translation_default_en_flat() : array(),
			'fixedTranslationKeys'=> function_exists( 'cookieshift_translation_fixed_runtime_keys' ) ? cookieshift_translation_fixed_runtime_keys() : array( 'poweredBy', 'noProvidersInCategory' ),
			'wpLocale'            => function_exists( 'cookieshift_resolve_wordpress_content_locale' ) ? cookieshift_resolve_wordpress_content_locale() : '',
			'effectiveLiveLocale' => function_exists( 'cookieshift_resolve_effective_banner_locale' ) ? cookieshift_resolve_effective_banner_locale() : '',
			'planLocks'           => array(
				'locked'          => ! cookieshift_banner_pro_unlocked(),
				'hoverLocked'     => ! cookieshift_premium_feature_unlocked( 'hoverColors' ),
				'customCssLocked' => ! cookieshift_premium_feature_unlocked( 'customCss' ),
				'plansTab'        => 'go-pro',
				'pricingUrl'      => 'https://cookieshift.com/pricing/?utm_source=wordpress&utm_medium=plugin&utm_campaign=pro_feature',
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
	$cs_banner_cfg_for_cookies = function_exists( 'cookieshift_get_local_banner_config' ) ? cookieshift_get_local_banner_config() : array();
	$cs_bs_for_cookies         = isset( $cs_banner_cfg_for_cookies['bannerSettings'] ) && is_array( $cs_banner_cfg_for_cookies['bannerSettings'] )
		? $cs_banner_cfg_for_cookies['bannerSettings']
		: array();
	$cs_active_locales         = isset( $cs_bs_for_cookies['activeLocales'] ) && is_array( $cs_bs_for_cookies['activeLocales'] )
		? $cs_bs_for_cookies['activeLocales']
		: array();
	$cs_locale_labels          = array();
	foreach ( $cs_active_locales as $cs_loc ) {
		$cs_loc_key = function_exists( 'cookieshift_normalize_banner_locale' )
			? cookieshift_normalize_banner_locale( $cs_loc )
			: strtolower( trim( (string) $cs_loc ) );
		if ( '' === $cs_loc_key || 'en' === $cs_loc_key ) {
			continue;
		}
		$cs_locale_labels[ $cs_loc_key ] = strtoupper( $cs_loc_key );
	}
	$cookieshift_cookie_mgr_js = wp_json_encode(
		array(
			'restUrl'            => esc_url_raw( rest_url( 'cookieshift/v1/local-cookies' ) ),
			'restNonce'          => wp_create_nonce( 'wp_rest' ),
			'isConnected'        => (bool) $is_connected,
			'connectUrl'         => cookieshift_connect_url(),
			'scannerUrl'         => cookieshift_hosted_app_url( '/scanner/start', $site_id ),
			'categories'         => cookieshift_local_category_slugs(),
			'translationLocales' => array_values( array_keys( $cs_locale_labels ) ),
			'localeLabels'       => $cs_locale_labels,
			'i18n'               => array(
				'add'              => __( 'Add Cookie', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'edit'             => __( 'Edit Cookie', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'save'             => __( 'Save Changes', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'cancel'           => __( 'Cancel', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'delete'           => __( 'Delete', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'confirmDel'       => __( 'Delete this cookie?', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'empty'            => __( 'No cookies in this category yet.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'saved'            => __( 'Cookie saved.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'deleted'          => __( 'Cookie deleted.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'error'            => __( 'Unable to update cookies.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'scanOpen'         => __( 'Opening CookieShift scanner…', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'descTranslations'    => __( 'Description', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'nameTranslation'     => __( 'Cookie name', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'durationTranslation' => __( 'Duration', 'cookieshift-cookie-consent-banner-compliance-manager' ),
				'editingLocale'       => __( 'Editing translations for', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			),
		)
	);
	if ( false !== $cookieshift_cookie_mgr_js ) {
		wp_add_inline_script(
			'cookieshift-admin-cookie-manager',
			'window.cookieshiftCookieManager = ' . $cookieshift_cookie_mgr_js . ';',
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
		wp_die( esc_html__( 'You do not have permission to disconnect CookieShift.', 'cookieshift-cookie-consent-banner-compliance-manager' ), esc_html__( 'Forbidden', 'cookieshift-cookie-consent-banner-compliance-manager' ), array( 'response' => 403 ) );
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
 * Raw contents of assets/banner-ui.css for inline injection (Preview + post-mount).
 *
 * @return string
 */
function cookieshift_banner_ui_css_contents() {
	$path = trailingslashit( (string) plugin_dir_path( COOKIESHIFT_PLUGIN_FILE ) ) . 'assets/banner-ui.css';
	if ( ! is_readable( $path ) ) {
		return '';
	}
	$css = file_get_contents( $path );
	return is_string( $css ) ? $css : '';
}

/**
 * Localize polish CSS payload for banner-theme-bridge.js (live + Preview).
 *
 * @return array{cssUrl:string,cssText:string,fontCss:string}
 */
function cookieshift_banner_ui_localize_payload() {
	return array(
		'cssUrl'  => esc_url_raw( add_query_arg( 'ver', COOKIESHIFT_VERSION, plugins_url( 'assets/banner-ui.css', COOKIESHIFT_PLUGIN_FILE ) ) ),
		'cssText' => function_exists( 'cookieshift_banner_ui_css_contents' ) ? cookieshift_banner_ui_css_contents() : '',
		'fontCss' => function_exists( 'cookieshift_banner_ui_font_face_css' ) ? cookieshift_banner_ui_font_face_css() : '',
	);
}

/**
 * Absolute @font-face CSS for Instrument Sans (live site + Preview iframe).
 *
 * @return string
 */
function cookieshift_banner_ui_font_face_css() {
	$base = trailingslashit( plugins_url( 'assets/fonts/instrument-sans', COOKIESHIFT_PLUGIN_FILE ) );
	$faces = array(
		array( 400, 'instrument-sans-latin-400-normal.woff2', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ),
		array( 400, 'instrument-sans-latin-ext-400-normal.woff2', 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF' ),
		array( 500, 'instrument-sans-latin-500-normal.woff2', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ),
		array( 500, 'instrument-sans-latin-ext-500-normal.woff2', 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF' ),
		array( 600, 'instrument-sans-latin-600-normal.woff2', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ),
		array( 600, 'instrument-sans-latin-ext-600-normal.woff2', 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF' ),
		array( 700, 'instrument-sans-latin-700-normal.woff2', 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD' ),
		array( 700, 'instrument-sans-latin-ext-700-normal.woff2', 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF' ),
	);
	$css = '';
	foreach ( $faces as $face ) {
		$css .= '@font-face{font-family:"Instrument Sans";font-style:normal;font-weight:' . (int) $face[0] . ';font-display:swap;src:url("' . esc_url_raw( $base . $face[1] ) . '") format("woff2");unicode-range:' . $face[2] . ';}';
	}
	return $css;
}

/**
 * Enqueue scoped banner/panel polish CSS + self-hosted Instrument Sans.
 *
 * @return void
 */
function cookieshift_enqueue_banner_ui_styles() {
	wp_register_style(
		'cookieshift-banner-ui',
		plugins_url( 'assets/banner-ui.css', COOKIESHIFT_PLUGIN_FILE ),
		array(),
		COOKIESHIFT_VERSION
	);
	wp_enqueue_style( 'cookieshift-banner-ui' );
	$font_css = cookieshift_banner_ui_font_face_css();
	if ( '' !== $font_css ) {
		wp_add_inline_style( 'cookieshift-banner-ui', $font_css );
	}
}

/**
 * Legacy: banner.js only (UI, limited third-party blocking). Use only when filter disables CMP.
 *
 * @return void
 */
function cookieshift_enqueue_frontend_banner_only() {
	cookieshift_ensure_local_banner_config();
	$connected = cookieshift_is_site_connected();
	$site_id   = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	if ( ! $connected || '' === $site_id ) {
		$site_id = cookieshift_local_site_key();
	}
	cookieshift_enqueue_banner_ui_styles();
	$origin = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$src    = $origin . '/banner.js?v=' . rawurlencode( COOKIESHIFT_VERSION );
	wp_register_script( 'cookieshift-banner', $src, array(), COOKIESHIFT_VERSION, false );
	wp_enqueue_script( 'cookieshift-banner' );
	$locale_js = cookieshift_frontend_locale_bootstrap_js( $site_id );
	if ( '' !== $locale_js ) {
		wp_add_inline_script( 'cookieshift-banner', $locale_js, 'before' );
	}
	if ( ! $connected ) {
		$local_js = cookieshift_frontend_local_config_bootstrap_js();
		if ( '' !== $local_js ) {
			wp_add_inline_script( 'cookieshift-banner', $local_js, 'before' );
		}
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
	wp_register_script(
		'cookieshift-privacy-link-bridge',
		plugins_url( 'assets/privacy-link-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-banner' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-privacy-link-bridge' );
	wp_register_script(
		'cookieshift-banner-theme-bridge',
		plugins_url( 'assets/banner-theme-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-banner' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-banner-theme-bridge' );
	wp_localize_script(
		'cookieshift-banner-theme-bridge',
		'cookieshiftBannerUi',
		cookieshift_banner_ui_localize_payload()
	);
	wp_register_script(
		'cookieshift-preference-buttons-bridge',
		plugins_url( 'assets/preference-buttons-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-banner' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-preference-buttons-bridge' );
	wp_register_script(
		'cookieshift-accept-action-bridge',
		plugins_url( 'assets/accept-action-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-banner' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-accept-action-bridge' );
}

/**
 * Tiny synchronous head guard: convert Google Maps API <script> tags to
 * type=text/plain during HTML parse so they cannot execute before cmp.js.
 * Full activation remains owned by hosted cmp.js after preferences consent.
 *
 * @return string
 */
function cookieshift_frontend_early_maps_guard_js() {
	// Avoid the substring " src" in this payload — script_loader_tag must never
	// rewrite inline before-script bodies (see cookieshift_filter_script_loader_tag).
	return <<<'JS'
(function(){try{if(window.__CS_EARLY_MAPS_GUARD__)return;window.__CS_EARLY_MAPS_GUARD__=1;function isMaps(u){u=String(u||"").toLowerCase();return u.indexOf("maps.googleapis.com/maps/api/js")!==-1||u.indexOf("maps.google.com/maps/api/js")!==-1;}function prefsOk(){try{if(window.CMP_CONSENT&&window.CMP_CONSENT.preferences===true)return true;if(window.CMP&&typeof window.CMP.canRun==="function"&&window.CMP.canRun("preferences"))return true;}catch(e){}return false;}function stop(){try{if(window.__CS_EARLY_MAPS_GUARD_MO__){window.__CS_EARLY_MAPS_GUARD_MO__.disconnect();window.__CS_EARLY_MAPS_GUARD_MO__=null;}}catch(e){}}function mark(el){if(!el||el.tagName!=="SCRIPT")return;if(prefsOk()){stop();return;}if(el.getAttribute("data-cmp-early-deferred")==="1")return;if(el.getAttribute("data-cmp-activated")==="1"||el.getAttribute("data-cmp-executed")==="1"||el.getAttribute("data-cmp-placeholder-activated")==="1")return;var mapHref=el.getAttribute("src")||"";if(!isMaps(mapHref))return;try{var t=el.type||el.getAttribute("type")||"text/javascript";if(String(t).toLowerCase()!=="text/plain")el.setAttribute("data-cmp-original-type",t);el.type="text/plain";el.setAttribute("data-cmp-blocked","1");el.setAttribute("data-cmp-early-deferred","1");el.setAttribute("data-category","preferences");el.setAttribute("data-cmp-category","preferences");}catch(e){}}function scan(){try{if(prefsOk()){stop();return;}var list=document.getElementsByTagName("script");for(var i=0;i<list.length;i++)mark(list[i]);}catch(e){}}scan();if(typeof MutationObserver==="undefined")return;try{var mo=new MutationObserver(function(muts){if(prefsOk()){stop();return;}for(var i=0;i<muts.length;i++){var m=muts[i];if(!m.addedNodes)continue;for(var j=0;j<m.addedNodes.length;j++){var n=m.addedNodes[j];if(!n)continue;if(n.tagName==="SCRIPT")mark(n);else if(n.querySelectorAll){var nested=n.querySelectorAll("script");for(var k=0;k<nested.length;k++)mark(nested[k]);}}}});mo.observe(document.documentElement,{childList:true,subtree:true});window.__CS_EARLY_MAPS_GUARD_MO__=mo;try{window.addEventListener("cmp_google_maps_ready",stop);document.addEventListener("cmp_consent_updated",function(){if(prefsOk())stop();});}catch(e3){}}catch(e2){}}catch(e0){}})();
JS;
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
	cookieshift_ensure_local_banner_config();
	$connected = cookieshift_is_site_connected();
	$site_id   = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	if ( ! $connected || '' === $site_id ) {
		$site_id = cookieshift_local_site_key();
	}
	if ( false === apply_filters( 'cookieshift_load_cmp_enforcement', true ) ) {
		cookieshift_enqueue_frontend_banner_only();
		return;
	}
	cookieshift_enqueue_banner_ui_styles();
	$origin = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$cmp    = $origin . '/cmp.js?v=' . rawurlencode( COOKIESHIFT_VERSION );
	$debug  = ( defined( 'WP_DEBUG' ) && WP_DEBUG );
	wp_register_script( 'cookieshift-cmp', $cmp, array(), COOKIESHIFT_VERSION, false );
	wp_enqueue_script( 'cookieshift-cmp' );
	wp_register_script(
		'cookieshift-privacy-link-bridge',
		plugins_url( 'assets/privacy-link-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-cmp' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-privacy-link-bridge' );
	wp_register_script(
		'cookieshift-banner-theme-bridge',
		plugins_url( 'assets/banner-theme-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-cmp' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-banner-theme-bridge' );
	wp_localize_script(
		'cookieshift-banner-theme-bridge',
		'cookieshiftBannerUi',
		cookieshift_banner_ui_localize_payload()
	);
	wp_register_script(
		'cookieshift-preference-buttons-bridge',
		plugins_url( 'assets/preference-buttons-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-cmp' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-preference-buttons-bridge' );
	wp_register_script(
		'cookieshift-accept-action-bridge',
		plugins_url( 'assets/accept-action-bridge.js', COOKIESHIFT_PLUGIN_FILE ),
		array( 'cookieshift-cmp' ),
		COOKIESHIFT_VERSION,
		true
	);
	wp_enqueue_script( 'cookieshift-accept-action-bridge' );
	// Synchronous head bootstrap: neutralize Maps API tags during HTML parse even
	// if the external cmp.js handle is deferred by a theme/optimizer.
	$early_js = cookieshift_frontend_early_maps_guard_js();
	if ( '' !== $early_js ) {
		wp_add_inline_script( 'cookieshift-cmp', $early_js, 'before' );
	}
	$locale_js = cookieshift_frontend_locale_bootstrap_js( $site_id );
	if ( '' !== $locale_js ) {
		wp_add_inline_script( 'cookieshift-cmp', $locale_js, 'before' );
	}
	if ( ! $connected ) {
		$local_js = cookieshift_frontend_local_config_bootstrap_js();
		if ( '' !== $local_js ) {
			wp_add_inline_script( 'cookieshift-cmp', $local_js, 'before' );
		}
	}
	$pro_lock_js = cookieshift_frontend_pro_lock_js();
	if ( '' !== $pro_lock_js ) {
		wp_add_inline_script( 'cookieshift-cmp', $pro_lock_js, 'before' );
	}
	// CMP must run synchronously in <head> (no defer/async) so the early script
	// guard can block Maps/trackers before they execute. Defer lets footer Maps
	// API tags run during parse, then consent reactivation double-loads them.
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
 * Inline bootstrap: serve local banner config to hosted cmp.js while disconnected.
 *
 * @return string
 */
function cookieshift_frontend_local_config_bootstrap_js() {
	$public_url = esc_url_raw( rest_url( 'cookieshift/v1/public-config' ) );
	$site_key   = cookieshift_local_site_key();
	$runtime   = cookieshift_build_local_runtime_payload();
	$payload   = array(
		'success' => true,
		'siteId'  => $site_key,
		'banner'  => $runtime,
	);
	$payload['config'] = $payload['banner'];
	$script_rules      = isset( $runtime['scriptRules'] ) && is_array( $runtime['scriptRules'] ) ? $runtime['scriptRules'] : array();
	$json              = wp_json_encode( $payload );
	$rules_json        = wp_json_encode( $script_rules );
	if ( false === $json || false === $rules_json ) {
		return '';
	}
	$public_js = wp_json_encode( $public_url );
	$site_js   = wp_json_encode( $site_key );
	// Local bootstrap feeds hosted cmp/banner.js. Also re-sync Privacy Center nav badges
	// from preferenceCenterView.cookieCount because hosted banner treats numeric 0 as falsy
	// (Number(0) || (required ? 1 : 0)) and incorrectly shows Necessary = 1 when empty.
	// Script URL patterns from Cookie Manager are merged into CMP script rules.
	return '(function(){var LOCAL=' . $json . ';var PUBLIC=' . $public_js . ';var SITE=' . $site_js . ';var LOCAL_RULES=' . $rules_json . ';'
		. 'try{if(!window.__COOKIESHIFT_LOCAL_CONFIG__){window.__COOKIESHIFT_LOCAL_CONFIG__=LOCAL;}}catch(e){}'
		. 'try{window.CMP_SCRIPT_RULES=(Array.isArray(window.CMP_SCRIPT_RULES)?window.CMP_SCRIPT_RULES:[]).concat(LOCAL_RULES||[]); }catch(e){}'
		. 'var csBadgeTimer=null;'
		. 'function csLocalPrefCounts(){'
		. 'var out={};'
		. 'try{'
		. 'var cats=((LOCAL.banner||LOCAL.config||{}).preferenceCenterView||{}).categories||[];'
		. 'for(var i=0;i<cats.length;i++){var c=cats[i]||{};var k=String(c.slug||c.id||"");if(k)out[k]=Number(c.cookieCount)||0;}'
		. '}catch(e){}'
		. 'return out;'
		. '}'
		. 'function csSyncPrefBadges(){'
		. 'var counts=csLocalPrefCounts();'
		. 'var items=document.querySelectorAll("[data-pref-item]");'
		. 'if(!items.length)return;'
		. 'for(var i=0;i<items.length;i++){'
		. 'var key=String(items[i].getAttribute("data-pref-item")||"");'
		. 'if(!Object.prototype.hasOwnProperty.call(counts,key))continue;'
		. 'var badge=items[i].querySelector(".cookieshift-premium-pref-nav-badge");'
		. 'if(badge&&badge.textContent!==String(counts[key]))badge.textContent=String(counts[key]);'
		. '}'
		. '}'
		. 'function csQueueBadgeSync(){if(csBadgeTimer)return;csBadgeTimer=setTimeout(function(){csBadgeTimer=null;csSyncPrefBadges();},50);}'
		. 'try{'
		. 'if(window.MutationObserver){'
		. 'var mo=new MutationObserver(function(muts){'
		. 'for(var i=0;i<muts.length;i++){'
		. 'var m=muts[i];'
		. 'if(m.addedNodes&&m.addedNodes.length){csQueueBadgeSync();return;}'
		. '}'
		. '});'
		. 'mo.observe(document.documentElement,{childList:true,subtree:true});'
		. '}'
		. 'document.addEventListener("DOMContentLoaded",csQueueBadgeSync);'
		. '}catch(e){}'
		. 'var orig=window.fetch;if(typeof orig!=="function")return;'
		. 'window.fetch=function(input,init){'
		. 'var url="";try{url=typeof input==="string"?input:(input&&input.url)||"";}catch(e){url="";}'
		. 'url=String(url||"");'
		. 'var isConfig=/\\/api\\/config(\\/|\\?|$)/i.test(url)||/\\/api\\/config\\/by-url/i.test(url)||(PUBLIC&&url.indexOf(PUBLIC)===0);'
		. 'var isScripts=/\\/api\\/scripts\\/control\\/public/i.test(url);'
		. 'if(isScripts){'
		. 'return orig.apply(this,arguments).then(function(res){'
		. 'return res.json().then(function(data){'
		. 'var rules=Array.isArray(data&&data.rules)?data.rules.slice():[];'
		. 'var merged=LOCAL_RULES.concat(rules);'
		. 'try{window.CMP_SCRIPT_RULES=merged;}catch(e2){}'
		. 'var out=Object.assign({},data||{},{rules:merged,success:true});'
		. 'return new Response(JSON.stringify(out),{status:200,headers:{"Content-Type":"application/json"}});'
		. '}).catch(function(){'
		. 'return new Response(JSON.stringify({success:true,rules:LOCAL_RULES}),{status:200,headers:{"Content-Type":"application/json"}});'
		. '});'
		. '}).catch(function(){'
		. 'return Promise.resolve(new Response(JSON.stringify({success:true,rules:LOCAL_RULES}),{status:200,headers:{"Content-Type":"application/json"}}));'
		. '});'
		. '}'
		. 'if(!isConfig)return orig.apply(this,arguments);'
		. 'return Promise.resolve(LOCAL).then(function(data){'
		. 'return new Response(JSON.stringify(data),{status:200,headers:{"Content-Type":"application/json"}});'
		. '});'
		. '};'
		. '})();';
}

/**
 * Add required data attributes / crossorigin to CookieShift embed scripts.
 *
 * @param string $tag    Script HTML tag.
 * @param string $handle Script handle.
 * @param string $src    Script source URL.
 * @return string
 */
function cookieshift_filter_script_loader_tag( $tag, $handle, $src ) {
	$src_l = strtolower( (string) $src );
	// Server-side placeholder for Google Maps API so parser-inserted tags cannot
	// execute before CMP (MutationObserver is too late for classic parser scripts).
	if (
		false !== strpos( $src_l, 'maps.googleapis.com/maps/api/js' )
		|| false !== strpos( $src_l, 'maps.google.com/maps/api/js' )
	) {
		if ( false === stripos( $tag, 'data-cmp-blocked' ) && false === stripos( $tag, "type='text/plain'" ) && false === stripos( $tag, 'type="text/plain"' ) ) {
			$tag = preg_replace( '/\stype=(["\'])(.*?)\1/i', '', $tag, 1 );
			$tag = str_replace(
				'<script ',
				'<script type="text/plain" data-cmp-blocked="1" data-cmp-early-deferred="1" data-category="preferences" data-cmp-category="preferences" data-cmp-original-type="text/javascript" ',
				$tag
			);
		}
		return $tag;
	}

	if ( 'cookieshift-cmp' !== $handle && 'cookieshift-banner' !== $handle ) {
		return $tag;
	}
	// Inline / before-extra tags have no external src. Never rewrite their bodies
	// (naive " src" replacement previously corrupted `var src=...` in the Maps guard).
	if ( '' === trim( (string) $src ) ) {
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
	// Mutate only the first opening <script ...> tag's src= attribute.
	// Never touch script body text (e.g. getAttribute("src") / var mapHref=...).
	$updated = preg_replace_callback(
		'/<script\b[^>]*>/i',
		static function ( $m ) use ( $attrs ) {
			$open = $m[0];
			if ( false !== strpos( $open, 'crossorigin=' ) ) {
				return $open;
			}
			if ( ! preg_match( '/\ssrc=/i', $open ) ) {
				return $open;
			}
			return preg_replace( '/\ssrc=/i', $attrs . ' src=', $open, 1 );
		},
		$tag,
		1
	);
	return is_string( $updated ) && '' !== $updated ? $updated : $tag;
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
	register_rest_route(
		'cookieshift/v1',
		'/public-config',
		array(
			'methods'             => 'GET',
			'callback'            => 'cookieshift_rest_public_config',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		'cookieshift/v1',
		'/local-cookies',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'cookieshift_rest_local_cookies_list',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'cookieshift_rest_local_cookies_save',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => 'cookieshift_rest_local_cookies_delete',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
			),
		)
	);
	register_rest_route(
		'cookieshift/v1',
		'/policy-draft',
		array(
			'methods'             => 'POST',
			'callback'            => 'cookieshift_rest_policy_draft',
			'permission_callback' => function () {
				return current_user_can( 'manage_options' );
			},
		)
	);
	register_rest_route(
		'cookieshift/v1',
		'/privacy-pages',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'cookieshift_rest_privacy_pages_list',
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'cookieshift_rest_privacy_pages_create',
				'permission_callback' => function () {
					return current_user_can( 'publish_pages' );
				},
			),
		)
	);
}
add_action( 'rest_api_init', 'cookieshift_register_plugin_rest_routes' );

/**
 * Serialize a WP page for the privacy-policy picker.
 *
 * @param WP_Post $post Page post.
 * @return array<string, mixed>
 */
function cookieshift_privacy_page_payload( $post ) {
	$status = get_post_status( $post );
	$url    = get_permalink( $post );
	return array(
		'id'        => (int) $post->ID,
		'title'     => get_the_title( $post ),
		'status'    => is_string( $status ) ? $status : '',
		'url'       => is_string( $url ) ? $url : '',
		'editUrl'   => get_edit_post_link( $post->ID, 'raw' ),
		'public'    => 'publish' === $status,
		'isPrivacy' => (int) get_option( 'wp_page_for_privacy_policy', 0 ) === (int) $post->ID,
	);
}

/**
 * REST: GET /wp-json/cookieshift/v1/privacy-pages
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_privacy_pages_list( $request ) {
	unset( $request );
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$out = array();
	foreach ( $pages as $page ) {
		$out[] = cookieshift_privacy_page_payload( $page );
	}
	$wp_privacy_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	return rest_ensure_response(
		array(
			'success'           => true,
			'pages'             => $out,
			'wpPrivacyPageId'   => $wp_privacy_id,
		)
	);
}

/**
 * REST: POST /wp-json/cookieshift/v1/privacy-pages
 * Creates a Privacy Policy page once (or returns the existing CookieShift-marked page).
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function cookieshift_rest_privacy_pages_create( $request ) {
	$existing_id = (int) get_option( 'cookieshift_privacy_policy_page_id', 0 );
	if ( $existing_id > 0 ) {
		$existing = get_post( $existing_id );
		if ( $existing instanceof WP_Post && 'page' === $existing->post_type && 'trash' !== $existing->post_status ) {
			return rest_ensure_response(
				array(
					'success' => true,
					'created' => false,
					'page'    => cookieshift_privacy_page_payload( $existing ),
				)
			);
		}
	}
	$wp_privacy_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	if ( $wp_privacy_id > 0 ) {
		$wp_privacy = get_post( $wp_privacy_id );
		if ( $wp_privacy instanceof WP_Post && 'page' === $wp_privacy->post_type && 'trash' !== $wp_privacy->post_status ) {
			update_option( 'cookieshift_privacy_policy_page_id', (int) $wp_privacy->ID, false );
			return rest_ensure_response(
				array(
					'success' => true,
					'created' => false,
					'page'    => cookieshift_privacy_page_payload( $wp_privacy ),
				)
			);
		}
	}
	$title   = sanitize_text_field( (string) $request->get_param( 'title' ) );
	if ( '' === $title ) {
		$title = __( 'Privacy Policy', 'cookieshift-cookie-consent-banner-compliance-manager' );
	}
	$content = "<!-- wp:paragraph -->\n<p>" . esc_html__( 'Describe how your website uses cookies and personal data. Edit this page with the WordPress block editor.', 'cookieshift-cookie-consent-banner-compliance-manager' ) . "</p>\n<!-- /wp:paragraph -->";
	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => $title,
			'post_content' => $content,
		),
		true
	);
	if ( is_wp_error( $page_id ) ) {
		return $page_id;
	}
	update_option( 'cookieshift_privacy_policy_page_id', (int) $page_id, false );
	if ( ! $wp_privacy_id ) {
		update_option( 'wp_page_for_privacy_policy', (int) $page_id );
	}
	$page = get_post( (int) $page_id );
	return rest_ensure_response(
		array(
			'success' => true,
			'created' => true,
			'page'    => $page instanceof WP_Post ? cookieshift_privacy_page_payload( $page ) : null,
		)
	);
}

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
				'message' => __( 'Site is not connected to CookieShift.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
				'message' => __( 'Unable to load analytics from CookieShift.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
				'message' => __( 'CookieShift returned an unexpected response.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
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
	if ( ! cookieshift_is_site_connected() ) {
		return new WP_REST_Response( cookieshift_present_local_banner_config(), 200 );
	}
	$url = cookieshift_banner_config_upstream_url();
	if ( '' === $url ) {
		return new WP_REST_Response( cookieshift_present_local_banner_config(), 200 );
	}
	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 15,
			'headers' => cookieshift_plugin_api_headers(),
		)
	);
	$proxied = cookieshift_proxy_banner_config_response( $response );
	$data    = $proxied->get_data();
	if ( is_array( $data ) && ! empty( $data['success'] ) ) {
		$mirrored = cookieshift_present_local_banner_config_from_cloud( $data );
		if ( is_array( $mirrored ) ) {
			cookieshift_save_local_banner_config( $mirrored, false );
		}
	}
	return $proxied;
}

/**
 * REST: POST /wp-json/cookieshift/v1/banner-config
 * Connected: forwards to CookieShift. Disconnected: saves locally.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_banner_config_save( $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = array();
	}
	unset( $params['siteId'], $params['site_id'], $params['configVersion'] );
	$params = cookieshift_apply_pro_locks_to_config_body( $params );

	if ( ! cookieshift_is_site_connected() ) {
		$saved = cookieshift_save_local_banner_config( $params, true );
		$out   = cookieshift_present_local_banner_config( $saved );
		$out['message'] = __( 'Configuration saved successfully.', 'cookieshift-cookie-consent-banner-compliance-manager' );
		return new WP_REST_Response( $out, 200 );
	}

	$url = cookieshift_banner_config_upstream_url();
	if ( '' === $url ) {
		$saved = cookieshift_save_local_banner_config( $params, true );
		$out   = cookieshift_present_local_banner_config( $saved );
		$out['message'] = __( 'Configuration saved successfully.', 'cookieshift-cookie-consent-banner-compliance-manager' );
		return new WP_REST_Response( $out, 200 );
	}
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
	$proxied = cookieshift_proxy_banner_config_response( $response );
	$data    = $proxied->get_data();
	if ( is_array( $data ) && ( empty( $data['success'] ) && $proxied->get_status() >= 400 ) ) {
		return $proxied;
	}
	if ( is_array( $data ) ) {
		$mirrored = cookieshift_present_local_banner_config_from_cloud( $data );
		if ( is_array( $mirrored ) ) {
			cookieshift_save_local_banner_config( $mirrored, false );
			cookieshift_clear_local_config_dirty();
		} else {
			cookieshift_save_local_banner_config( $params, false );
			cookieshift_clear_local_config_dirty();
		}
	}
	return $proxied;
}

/**
 * REST: POST /wp-json/cookieshift/v1/policy-draft
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_policy_draft( $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = array();
	}
	$type = isset( $params['type'] ) ? sanitize_key( (string) $params['type'] ) : 'privacy';
	$args = array(
		'siteName'     => isset( $params['siteName'] ) ? sanitize_text_field( (string) $params['siteName'] ) : '',
		'companyName'  => isset( $params['companyName'] ) ? sanitize_text_field( (string) $params['companyName'] ) : '',
		'siteUrl'      => isset( $params['siteUrl'] ) ? esc_url_raw( (string) $params['siteUrl'] ) : '',
		'contactEmail' => isset( $params['contactEmail'] ) ? sanitize_email( (string) $params['contactEmail'] ) : '',
		'updated'      => isset( $params['updated'] ) ? sanitize_text_field( (string) $params['updated'] ) : gmdate( 'Y-m-d' ),
	);
	$html = ( 'cookie' === $type )
		? cookieshift_generate_cookie_policy_draft( $args )
		: cookieshift_generate_privacy_policy_draft( $args );
	return new WP_REST_Response(
		array(
			'success' => true,
			'type'    => ( 'cookie' === $type ) ? 'cookie' : 'privacy',
			'html'    => $html,
		),
		200
	);
}

/**
 * Public runtime config for disconnected CMP (no secrets).
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_public_config( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	unset( $request );
	// Connected sites use CookieShift cloud config via cmp.js — local public config is disconnected-only.
	if ( cookieshift_is_site_connected() ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Site is connected to CookieShift. Banner configuration is managed in the CookieShift web app.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			),
			409
		);
	}
	$runtime = cookieshift_build_local_runtime_payload();
	return new WP_REST_Response(
		array(
			'success' => true,
			'siteId'  => cookieshift_local_site_key(),
			'banner'  => $runtime,
			'config'  => $runtime,
		),
		200
	);
}

/**
 * REST: list local cookies.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_local_cookies_list( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	unset( $request );
	return new WP_REST_Response(
		array(
			'success'    => true,
			'cookies'    => cookieshift_get_local_cookies(),
			'categories' => cookieshift_local_category_slugs(),
		),
		200
	);
}

/**
 * REST: upsert local cookie (body) or replace list (body.cookies array).
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_local_cookies_save( $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		$params = array();
	}
	if ( isset( $params['cookies'] ) && is_array( $params['cookies'] ) ) {
		$cookies = cookieshift_save_local_cookies( $params['cookies'] );
		return new WP_REST_Response(
			array(
				'success' => true,
				'cookies' => $cookies,
				'message' => __( 'Configuration saved successfully.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			),
			200
		);
	}
	$saved = cookieshift_upsert_local_cookie( $params );
	if ( ! $saved ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Cookie name is required.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			),
			400
		);
	}
	return new WP_REST_Response(
		array(
			'success' => true,
			'cookie'  => $saved,
			'cookies' => cookieshift_get_local_cookies(),
		),
		200
	);
}

/**
 * REST: delete local cookie by id (?id= or JSON body).
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cookieshift_rest_local_cookies_delete( $request ) {
	$id = sanitize_text_field( (string) $request->get_param( 'id' ) );
	if ( '' === $id ) {
		$body = $request->get_json_params();
		if ( is_array( $body ) && isset( $body['id'] ) ) {
			$id = sanitize_text_field( (string) $body['id'] );
		}
	}
	if ( '' === $id || ! cookieshift_delete_local_cookie( $id ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => __( 'Cookie not found.', 'cookieshift-cookie-consent-banner-compliance-manager' ),
			),
			404
		);
	}
	return new WP_REST_Response(
		array(
			'success' => true,
			'cookies' => cookieshift_get_local_cookies(),
		),
		200
	);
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
