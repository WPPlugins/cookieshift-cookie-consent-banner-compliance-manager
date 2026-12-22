<?php
/**
 * Minimal WordPress stubs for CookieShift local config unit tests.
 *
 * These functions intentionally mirror WordPress core names so production
 * plugin code can run under `php tests/test-local-banner-parity.php` without
 * a full WordPress bootstrap. Plugin Check may warn about non-prefixed stub
 * names; renaming them would break the offline harness.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$GLOBALS['cookieshift_test_options'] = array();

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * Test stub for WordPress wp_strip_all_tags().
	 *
	 * @param mixed $string        Raw HTML.
	 * @param bool  $remove_breaks Collapse whitespace.
	 * @return string
	 */
	function wp_strip_all_tags( $string, $remove_breaks = false ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		$string = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $string );
		$string = preg_replace( '/<[^>]+>/', '', (string) $string );
		if ( $remove_breaks ) {
			$string = preg_replace( '/[\r\n\t ]+/', ' ', $string );
		}
		return trim( $string );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * @param mixed $str Raw value.
	 * @return string
	 */
	function sanitize_text_field( $str ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		return trim( wp_strip_all_tags( (string) $str ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	/**
	 * @param mixed $str Raw value.
	 * @return string
	 */
	function sanitize_textarea_field( $str ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		return trim( (string) $str );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * @param mixed $key Raw key.
	 * @return string
	 */
	function sanitize_key( $key ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		$key = strtolower( (string) $key );
		return preg_replace( '/[^a-z0-9_\-]/', '', $key );
	}
}
if ( ! function_exists( 'sanitize_hex_color' ) ) {
	/**
	 * @param mixed $color Raw color.
	 * @return string
	 */
	function sanitize_hex_color( $color ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		$color = trim( (string) $color );
		return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color ) ? $color : '';
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	/**
	 * @param mixed $url Raw URL.
	 * @return string
	 */
	function esc_url_raw( $url ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		return $url;
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	/**
	 * @param mixed $text Raw text.
	 * @return string
	 */
	function esc_html( $text ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'wp_generate_password' ) ) {
	/**
	 * @param int  $length  Length.
	 * @param bool $special Unused in stub.
	 * @return string
	 */
	function wp_generate_password( $length = 12, $special = true ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		unset( $special );
		$seed = function_exists( 'random_bytes' ) ? bin2hex( random_bytes( 8 ) ) : uniqid( '', true );
		return substr( md5( $seed ), 0, (int) $length );
	}
}
if ( ! function_exists( 'get_option' ) ) {
	/**
	 * @param string $key     Option key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	function get_option( $key, $default = false ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		return array_key_exists( $key, $GLOBALS['cookieshift_test_options'] )
			? $GLOBALS['cookieshift_test_options'][ $key ]
			: $default;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	/**
	 * @param string $key      Option key.
	 * @param mixed  $value    Value.
	 * @param mixed  $autoload Unused.
	 * @return bool
	 */
	function update_option( $key, $value, $autoload = true ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		unset( $autoload );
		$GLOBALS['cookieshift_test_options'][ $key ] = $value;
		return true;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * @param string $tag   Hook.
	 * @param mixed  $value Value.
	 * @return mixed
	 */
	function apply_filters( $tag, $value ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		unset( $tag );
		return $value;
	}
}
if ( ! function_exists( 'cookieshift_get_sensitive_option' ) ) {
	/**
	 * @param string $option_name   Option.
	 * @param mixed  $default_value Default.
	 * @return mixed
	 */
	function cookieshift_get_sensitive_option( $option_name, $default_value = '' ) {
		return get_option( $option_name, $default_value );
	}
}
if ( ! function_exists( 'cookieshift_get_install_id' ) ) {
	/**
	 * @return string
	 */
	function cookieshift_get_install_id() {
		return 'test-install';
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	/**
	 * @param mixed $data    Data.
	 * @param int   $options Options.
	 * @param int   $depth   Depth.
	 * @return string|false
	 */
	function wp_json_encode( $data, $options = 0, $depth = 512 ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		return json_encode( $data, $options, $depth ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- CLI stub only.
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	/**
	 * @param mixed $data Raw HTML.
	 * @return string
	 */
	function wp_kses_post( $data ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		$allowed = array( 'p', 'br', 'a', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'blockquote', 'span' );
		$pattern = '/<\/?((?!' . implode( '|', $allowed ) . ')\w+)(\s[^>]*)?>/i';
		return preg_replace( $pattern, '', (string) $data );
	}
}
if ( ! function_exists( 'get_locale' ) ) {
	/**
	 * @return string
	 */
	function get_locale() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		return isset( $GLOBALS['cookieshift_test_wp_locale'] )
			? $GLOBALS['cookieshift_test_wp_locale']
			: 'en_US';
	}
}
if ( ! function_exists( 'determine_locale' ) ) {
	/**
	 * @return string
	 */
	function determine_locale() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- WP core API stub for CLI tests.
		return get_locale();
	}
}

require_once dirname( __DIR__ ) . '/includes/admin-plan-locks.php';
require_once dirname( __DIR__ ) . '/includes/translation-schema.php';
require_once dirname( __DIR__ ) . '/includes/locale-runtime.php';
require_once dirname( __DIR__ ) . '/includes/local-banner-config.php';
