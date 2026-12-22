<?php
/**
 * Local (disconnected) banner configuration and cookie list for CookieShift WordPress.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COOKIESHIFT_OPTION_LOCAL_BANNER_CONFIG', 'cookieshift_local_banner_config' );
define( 'COOKIESHIFT_OPTION_LOCAL_COOKIES', 'cookieshift_local_cookies' );
define( 'COOKIESHIFT_OPTION_LOCAL_CONFIG_DIRTY', 'cookieshift_local_config_dirty' );
define( 'COOKIESHIFT_OPTION_LOCAL_SYNCED_AT', 'cookieshift_local_synced_at' );

/**
 * Canonical consent category slugs.
 *
 * @return string[]
 */
function cookieshift_local_category_slugs() {
	return array( 'necessary', 'analytics', 'marketing', 'preferences' );
}

/**
 * Default English category copy for the editor / runtime.
 *
 * @return array<string, array<string, string>>
 */
function cookieshift_local_default_category_content() {
	return array(
		'necessary'   => array(
			'title'             => 'Necessary',
			'description'       => 'These cookies are required for the site to function and cannot be switched off.',
			'alwaysActiveLabel' => 'Always active',
		),
		'analytics'   => array(
			'title'       => 'Analytics',
			'description' => 'These cookies help us understand how visitors use the site.',
		),
		'marketing'   => array(
			'title'       => 'Marketing',
			'description' => 'These cookies are used to deliver and measure advertising.',
		),
		'preferences' => array(
			'title'       => 'Preferences',
			'description' => 'These cookies remember choices such as language and region.',
		),
	);
}

/**
 * Normalize WordPress compliance mode to GDPR | CCPA | GLOBAL.
 *
 * @param mixed $mode Raw mode.
 * @return string
 */
function cookieshift_normalize_compliance_mode( $mode ) {
	$value = strtoupper( trim( (string) $mode ) );
	if ( 'GDPR' === $value || 'CCPA' === $value || 'GLOBAL' === $value ) {
		return $value;
	}
	if ( 'CPRA' === $value ) {
		return 'CCPA';
	}
	return 'GDPR';
}

/**
 * Jurisdiction profile for the shared banner renderer (mirrors CookieShift catalog).
 *
 * @param string $mode Compliance mode.
 * @param bool   $do_not_sell Whether Do Not Sell is enabled (used for GLOBAL).
 * @return array<string, mixed>
 */
function cookieshift_jurisdiction_profile_for_mode( $mode, $do_not_sell = false ) {
	$mode = cookieshift_normalize_compliance_mode( $mode );
	if ( 'CCPA' === $mode ) {
		return array(
			'id'           => 'CCPA',
			'label'        => 'CCPA',
			'engine'       => 'opt-out',
			'rights'       => array( 'doNotSell', 'doNotShare', 'gpc', 'dnt', 'saleOfPersonalInfo' ),
			'categories'   => array( 'necessary', 'analytics', 'marketing', 'preferences' ),
			'buttons'      => array(
				'accept'    => true,
				'reject'    => true,
				'customize' => true,
				'doNotSell' => true,
			),
			'specialRules' => array( 'do_not_sell_required', 'allow_by_default_except_opt_out' ),
		);
	}
	if ( 'GLOBAL' === $mode ) {
		$dns = (bool) $do_not_sell;
		return array(
			'id'           => 'GLOBAL',
			'label'        => 'Global Law',
			'engine'       => 'opt-in',
			'rights'       => $dns ? array( 'doNotSell', 'doNotShare', 'gpc', 'dnt' ) : array( 'dnt' ),
			'categories'   => array( 'necessary', 'analytics', 'marketing', 'preferences' ),
			'buttons'      => array(
				'accept'    => true,
				'reject'    => true,
				'customize' => true,
				'doNotSell' => $dns,
			),
			'specialRules' => array( 'block_non_essential_before_consent' ),
		);
	}
	return array(
		'id'           => 'GDPR',
		'label'        => 'GDPR',
		'engine'       => 'opt-in',
		'rights'       => array( 'dnt' ),
		'categories'   => array( 'necessary', 'analytics', 'marketing', 'preferences' ),
		'buttons'      => array(
			'accept'    => true,
			'reject'    => true,
			'customize' => true,
			'doNotSell' => false,
		),
		'specialRules' => array( 'block_non_essential_before_consent', 'explicit_opt_in_required' ),
	);
}

/**
 * Default local banner editor payload (aligned with CookieShift DEFAULT_CREATE_PAYLOAD).
 *
 * @return array<string, mixed>
 */
/**
 * Default button order matching hosted banner.js (Customize → Reject → Accept).
 *
 * @return string[]
 */
function cookieshift_default_banner_button_order() {
	return array( 'customize', 'reject', 'accept' );
}

/**
 * Normalize buttonOrder to a full permutation of accept/reject/customize.
 *
 * @param mixed $input Raw order.
 * @return string[]
 */
function cookieshift_normalize_banner_button_order( $input ) {
	$roles  = array( 'accept', 'reject', 'customize' );
	$seen   = array();
	$out    = array();
	$raw    = is_array( $input ) ? $input : array();
	foreach ( $raw as $item ) {
		$role = strtolower( trim( (string) $item ) );
		if ( 'manage' === $role ) {
			$role = 'customize';
		}
		if ( ! in_array( $role, $roles, true ) || isset( $seen[ $role ] ) ) {
			continue;
		}
		$seen[ $role ] = true;
		$out[]         = $role;
	}
	foreach ( cookieshift_default_banner_button_order() as $role ) {
		if ( ! isset( $seen[ $role ] ) ) {
			$out[] = $role;
		}
	}
	return $out;
}

/**
 * Ensure at least one primary consent action remains enabled.
 *
 * @param array<string, array<string, mixed>> $buttons Button map.
 * @return array<string, array<string, mixed>>
 */
function cookieshift_validate_banner_button_enabled( $buttons ) {
	$out = is_array( $buttons ) ? $buttons : array();
	foreach ( array( 'accept', 'reject', 'customize', 'save' ) as $role ) {
		if ( ! isset( $out[ $role ] ) || ! is_array( $out[ $role ] ) ) {
			$out[ $role ] = array();
		}
		if ( ! array_key_exists( 'enabled', $out[ $role ] ) ) {
			$out[ $role ]['enabled'] = true;
		} else {
			$out[ $role ]['enabled'] = ( false !== $out[ $role ]['enabled'] && '0' !== $out[ $role ]['enabled'] && 0 !== $out[ $role ]['enabled'] );
		}
	}
	$accept_on    = ! empty( $out['accept']['enabled'] );
	$customize_on = ! empty( $out['customize']['enabled'] );
	if ( ! $accept_on && ! $customize_on ) {
		// Keep the banner usable: force Accept back on.
		$out['accept']['enabled'] = true;
	}
	return $out;
}

/**
 * Sync privacy/cookie policy flags between bannerSettings and legalLinks.
 * Prefer explicit legalLinks when present; keep both sides identical for runtime + admin.
 *
 * @param array<string, mixed> $config Normalized config.
 * @return array<string, mixed>
 */
function cookieshift_sync_legal_links_with_banner_settings( $config ) {
	if ( ! is_array( $config ) ) {
		return $config;
	}
	$bs = isset( $config['bannerSettings'] ) && is_array( $config['bannerSettings'] ) ? $config['bannerSettings'] : array();
	$ll = isset( $config['legalLinks'] ) && is_array( $config['legalLinks'] ) ? $config['legalLinks'] : array();

	$privacy = isset( $ll['privacyPolicy'] ) && is_array( $ll['privacyPolicy'] ) ? $ll['privacyPolicy'] : array();
	$cookie  = isset( $ll['cookiePolicy'] ) && is_array( $ll['cookiePolicy'] ) ? $ll['cookiePolicy'] : array();

	$privacy_enabled = array_key_exists( 'enabled', $privacy )
		? ! empty( $privacy['enabled'] )
		: ! empty( $bs['showPrivacyLink'] );
	$privacy_url = '';
	if ( isset( $privacy['url'] ) && is_string( $privacy['url'] ) && '' !== trim( $privacy['url'] ) ) {
		$privacy_url = esc_url_raw( $privacy['url'] );
	} elseif ( isset( $bs['privacyLinkUrl'] ) ) {
		$privacy_url = esc_url_raw( (string) $bs['privacyLinkUrl'] );
	}
	$privacy_label = isset( $privacy['label'] ) && is_string( $privacy['label'] )
		? sanitize_text_field( $privacy['label'] )
		: 'Privacy';
	$page_id = 0;
	if ( isset( $privacy['pageId'] ) ) {
		$page_id = max( 0, (int) $privacy['pageId'] );
	} elseif ( isset( $bs['privacyPageId'] ) ) {
		$page_id = max( 0, (int) $bs['privacyPageId'] );
	}
	// Resolve WP page permalink when a page is selected.
	if ( $page_id > 0 && function_exists( 'get_permalink' ) ) {
		$permalink = get_permalink( $page_id );
		if ( is_string( $permalink ) && '' !== $permalink ) {
			$privacy_url = esc_url_raw( $permalink );
		}
	}

	$cookie_enabled = array_key_exists( 'enabled', $cookie )
		? ! empty( $cookie['enabled'] )
		: ! empty( $bs['showCookiePolicyLink'] );
	$cookie_url = '';
	if ( isset( $cookie['url'] ) && is_string( $cookie['url'] ) && '' !== trim( $cookie['url'] ) ) {
		$cookie_url = esc_url_raw( $cookie['url'] );
	} elseif ( isset( $bs['cookiePolicyUrl'] ) ) {
		$cookie_url = esc_url_raw( (string) $bs['cookiePolicyUrl'] );
	}
	$cookie_label = isset( $cookie['label'] ) && is_string( $cookie['label'] )
		? sanitize_text_field( $cookie['label'] )
		: 'Cookie Policy';

	$bs['showPrivacyLink']      = $privacy_enabled;
	$bs['privacyLinkUrl']       = $privacy_url;
	$bs['privacyPageId']        = $page_id;
	$bs['showCookiePolicyLink'] = $cookie_enabled;
	$bs['cookiePolicyUrl']      = $cookie_url;

	$ll['privacyPolicy'] = array(
		'enabled' => $privacy_enabled,
		'url'     => $privacy_url,
		'label'   => $privacy_label,
		'pageId'  => $page_id,
	);
	$ll['cookiePolicy']  = array(
		'enabled' => $cookie_enabled,
		'url'     => $cookie_url,
		'label'   => $cookie_label,
	);

	$config['bannerSettings'] = $bs;
	$config['legalLinks']     = $ll;
	return $config;
}

function cookieshift_local_default_banner_config() {
	$category_content = cookieshift_local_default_category_content();
	$en_flat          = function_exists( 'cookieshift_translation_default_en_flat' )
		? cookieshift_translation_default_en_flat()
		: array(
			'title'     => 'We use cookies',
			'subtitle'  => 'Manage your consent preferences.',
			'accept'    => 'Accept All',
			'reject'    => 'Reject All',
			'customize' => 'Customize',
			'save'      => 'Save preferences',
			'close'     => 'Close',
			'revisit'   => 'Privacy',
		);
	$en_row           = $en_flat;
	$en_row['categoryContent'] = $category_content;
	if ( function_exists( 'cookieshift_normalize_locale_row' ) ) {
		$en_row = cookieshift_normalize_locale_row( $en_row, true );
	}
	return array(
		'bannerSettings'         => array(
			'layout'                           => 'bar',
			'position'                         => 'bottom',
			'contentLayout'                    => 'stacked',
			'width'                            => null,
			'themeColor'                       => '#2563eb',
			'backgroundColor'                  => '',
			'textColor'                        => '',
			'borderColor'                      => '',
			'acceptButtonBackground'           => '',
			'rejectButtonBackground'           => '',
			'customizeButtonBackground'        => '',
			'acceptButtonHoverBackground'      => '',
			'rejectButtonHoverBackground'      => '',
			'customizeButtonHoverBackground'   => '',
			'acceptButtonVariant'              => 'filled',
			'rejectButtonVariant'              => 'outline',
			'customizeButtonVariant'           => 'outline',
			'buttonOrder'                      => cookieshift_default_banner_button_order(),
			'buttons'                          => array(
				'accept'    => array(
					'textColor'      => '',
					'hoverTextColor' => '',
					'enabled'        => true,
					'action'         => 'accept_all',
				),
				'reject'    => array(
					'textColor'      => '',
					'hoverTextColor' => '',
					'enabled'        => true,
				),
				'customize' => array(
					'textColor'      => '',
					'hoverTextColor' => '',
					'enabled'        => true,
				),
				'save'      => array(
					'textColor'      => '',
					'hoverTextColor' => '',
					'enabled'        => true,
				),
			),
			// Preference side-panel CTAs (independent of first-layer banner buttons).
			'preferenceButtons'                => array(
				'accept' => array( 'enabled' => true ),
				'reject' => array( 'enabled' => true ),
				'save'   => array( 'enabled' => true ),
			),
			'buttonRadius'                     => 10,
			'fontFamily'                       => 'inherit',
			'fontSize'                         => 13,
			'contentPadding'                   => 12,
			'bannerBorderRadius'               => null,
			'bannerShadowPreset'               => 'soft',
			'overlayEnabled'                   => false,
			'overlayOpacity'                   => 0.45,
			'overlayColor'                     => '#000000',
			'showCloseButton'                  => false,
			'closeButtonMode'                  => 'icon',
			'showLogo'                         => false,
			'logoPosition'                     => 'left',
			'logoLayout'                       => 'above',
			'logoUrl'                          => '',
			'darkMode'                         => false,
			'preferencesPanel'                 => 'sidebar',
			'stickyPreferenceFooter'           => false,
			'customCss'                        => '',
			'showBadge'                        => false,
			'showLanguageSwitcher'             => false,
			'defaultLanguage'                  => 'en',
			'showPrivacyLink'                  => false,
			'privacyLinkUrl'                   => '',
			'privacyPageId'                    => 0,
			'showCookiePolicyLink'             => false,
			'cookiePolicyUrl'                  => '',
			'showRevisitButton'                => true,
			'reloadOnConsent'                  => false,
			'categoriesOnFirstLayer'           => false,
			'embedPlaceholders'                => true,
			'consentPolicyVersion'             => 1,
			'zIndex'                           => 2147483000,
			'activeLocales'                    => array(),
		),
		'translations'           => array(
			'en' => $en_row,
		),
		'preferenceCenter'       => array(
			'global' => array(
				'introHtml'         => 'We use cookies to help you navigate efficiently and perform certain functions. You can find detailed information about all cookies under each consent category below. Necessary cookies are always active. Optional cookies are used according to your consent choices.',
				'contentVisibility' => array(
					'categories' => array(
						'necessary'   => array( 'show' => true ),
						'analytics'   => array( 'show' => true ),
						'marketing'   => array( 'show' => true ),
						'preferences' => array( 'show' => true ),
					),
				),
			),
		),
		'legalLinks'             => array(
			'privacyPolicy' => array(
				'enabled' => false,
				'url'     => '',
				'label'   => 'Privacy',
			),
			'cookiePolicy'  => array(
				'enabled' => false,
				'url'     => '',
				'label'   => 'Cookie Policy',
			),
		),
		'complianceMode'         => 'GDPR',
		'strictMode'             => true,
		'doNotSellEnabled'       => false,
		'consentExpirationDays'  => 30,
		'integrations'           => array(
			'googleAnalytics'    => true,
			'gtm'                => true,
			'facebookPixel'      => true,
			'consentModeEnabled' => true,
		),
		'removedLocales'         => array(),
		'configVersion'          => 1,
		'categories'             => cookieshift_local_category_slugs(),
	);
}

/**
 * Whether the site is connected to CookieShift cloud.
 *
 * @return bool
 */
function cookieshift_is_site_connected() {
	$token   = trim( (string) cookieshift_get_sensitive_option( COOKIESHIFT_OPTION_TOKEN, '' ) );
	$site_id = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_ID, '' ) );
	return ( '1' === (string) get_option( COOKIESHIFT_OPTION_CONNECTED, '0' ) ) && '' !== $token && '' !== $site_id;
}

/**
 * Stable local site key for disconnected CMP storage isolation.
 *
 * @return string
 */
function cookieshift_local_site_key() {
	$install_id = cookieshift_get_install_id();
	return 'wp-local-' . preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $install_id );
}

/**
 * Ensure local banner config option exists.
 *
 * @return array<string, mixed>
 */
function cookieshift_ensure_local_banner_config() {
	$existing = get_option( COOKIESHIFT_OPTION_LOCAL_BANNER_CONFIG, null );
	if ( is_array( $existing ) && ! empty( $existing['bannerSettings'] ) ) {
		return cookieshift_normalize_local_banner_config( $existing );
	}
	$defaults = cookieshift_local_default_banner_config();
	update_option( COOKIESHIFT_OPTION_LOCAL_BANNER_CONFIG, $defaults, false );
	if ( false === get_option( COOKIESHIFT_OPTION_LOCAL_COOKIES, false ) ) {
		update_option( COOKIESHIFT_OPTION_LOCAL_COOKIES, array(), false );
	}
	return $defaults;
}

/**
 * Get local banner config (ensures defaults).
 *
 * @return array<string, mixed>
 */
function cookieshift_get_local_banner_config() {
	return cookieshift_ensure_local_banner_config();
}

/**
 * Normalize and sanitize an editor-shaped banner config payload.
 *
 * @param array<string, mixed> $payload Incoming payload.
 * @return array<string, mixed>
 */
/**
 * Free plan total language allowance (English + one additional).
 *
 * @return int
 */
function cookieshift_free_language_limit() {
	return 2;
}

/**
 * Normalize Accept/Okay button action semantics.
 * Label is independent of action — "Okay" does not imply Accept All.
 *
 * @param mixed $raw Incoming action.
 * @return string accept_all|necessary_only|dismiss
 */
function cookieshift_normalize_accept_button_action( $raw ) {
	$action  = strtolower( trim( (string) $raw ) );
	$allowed = array( 'accept_all', 'necessary_only', 'dismiss' );
	if ( ! in_array( $action, $allowed, true ) ) {
		return 'accept_all';
	}
	return $action;
}

/**
 * Normalize bannerSettings.buttons for Accept/Reject/Customize text + hover text.
 *
 * @param mixed $buttons Incoming buttons map.
 * @return array<string, array<string, mixed>>
 */
function cookieshift_normalize_banner_buttons( $buttons ) {
	$roles  = array( 'accept', 'reject', 'customize', 'save' );
	$out    = array();
	$source = is_array( $buttons ) ? $buttons : array();
	foreach ( $roles as $role ) {
		$row          = isset( $source[ $role ] ) && is_array( $source[ $role ] ) ? $source[ $role ] : array();
		$enabled      = ! array_key_exists( 'enabled', $row ) || ( false !== $row['enabled'] && '0' !== $row['enabled'] && 0 !== $row['enabled'] );
		$out[ $role ] = array(
			'textColor'      => isset( $row['textColor'] ) ? sanitize_hex_color_no_hash_safe( $row['textColor'] ) : '',
			'hoverTextColor' => isset( $row['hoverTextColor'] ) ? sanitize_hex_color_no_hash_safe( $row['hoverTextColor'] ) : '',
			'enabled'        => (bool) $enabled,
		);
		if ( 'accept' === $role ) {
			$out[ $role ]['action'] = cookieshift_normalize_accept_button_action(
				isset( $row['action'] ) ? $row['action'] : 'accept_all'
			);
		}
	}
	return cookieshift_validate_banner_button_enabled( $out );
}

/**
 * Normalize preference-panel button visibility (Reject / Accept / Save).
 * Missing map → null (runtime falls back to banner buttons.*.enabled for BC).
 *
 * @param mixed $buttons Incoming preferenceButtons map.
 * @return array<string, array{enabled: bool}>|null
 */
function cookieshift_normalize_preference_buttons( $buttons ) {
	if ( null === $buttons || false === $buttons ) {
		return null;
	}
	if ( ! is_array( $buttons ) ) {
		return null;
	}
	// Empty array still means "explicitly provided" after merge — treat roles as defaults.
	$roles  = array( 'accept', 'reject', 'save' );
	$source = $buttons;
	$out    = array();
	$has_any = false;
	foreach ( $roles as $role ) {
		if ( isset( $source[ $role ] ) && is_array( $source[ $role ] ) && array_key_exists( 'enabled', $source[ $role ] ) ) {
			$has_any = true;
		}
	}
	if ( ! $has_any && empty( $source ) ) {
		return null;
	}
	foreach ( $roles as $role ) {
		$row     = isset( $source[ $role ] ) && is_array( $source[ $role ] ) ? $source[ $role ] : array();
		$enabled = ! array_key_exists( 'enabled', $row ) || ( false !== $row['enabled'] && '0' !== $row['enabled'] && 0 !== $row['enabled'] );
		$out[ $role ] = array( 'enabled' => (bool) $enabled );
	}
	// Keep the preference panel usable: at least Accept or Save must remain.
	if ( empty( $out['accept']['enabled'] ) && empty( $out['save']['enabled'] ) ) {
		$out['accept']['enabled'] = true;
	}
	return $out;
}

/**
 * Accept #RRGGBB or empty; never invent values.
 *
 * @param mixed $value Color value.
 * @return string
 */
function sanitize_hex_color_no_hash_safe( $value ) {
	$raw = is_string( $value ) ? trim( $value ) : '';
	if ( '' === $raw ) {
		return '';
	}
	if ( function_exists( 'sanitize_hex_color' ) ) {
		$hex = sanitize_hex_color( $raw );
		return is_string( $hex ) ? $hex : '';
	}
	return preg_match( '/^#[0-9a-fA-F]{6}$/', $raw ) ? $raw : '';
}

/**
 * Enforce Free language limit server-side (English + 1 additional unless Pro).
 *
 * @param array<string, mixed> $payload Normalized config.
 * @return array<string, mixed>
 */
function cookieshift_enforce_free_language_limit( $payload ) {
	if ( ! is_array( $payload ) ) {
		return $payload;
	}
	if ( function_exists( 'cookieshift_parity_unlock_all' ) && cookieshift_parity_unlock_all() ) {
		return $payload;
	}
	if ( cookieshift_banner_pro_unlocked() ) {
		return $payload;
	}
	$limit = cookieshift_free_language_limit();
	$translations = isset( $payload['translations'] ) && is_array( $payload['translations'] ) ? $payload['translations'] : array();
	$kept         = array();
	if ( isset( $translations['en'] ) && is_array( $translations['en'] ) ) {
		$kept['en'] = $translations['en'];
	} else {
		$defaults   = cookieshift_local_default_banner_config();
		$kept['en'] = $defaults['translations']['en'];
	}
	$extra_slots = max( 0, $limit - 1 );
	foreach ( $translations as $code => $row ) {
		$key = strtolower( (string) $code );
		if ( 'en' === $key || ! is_array( $row ) ) {
			continue;
		}
		if ( count( $kept ) - 1 >= $extra_slots ) {
			break;
		}
		if ( ! preg_match( '/^[a-z]{2}(-[a-z0-9]{2,8})?$/', $key ) ) {
			continue;
		}
		$kept[ $key ] = $row;
	}
	$payload['translations'] = $kept;

	$bs = isset( $payload['bannerSettings'] ) && is_array( $payload['bannerSettings'] ) ? $payload['bannerSettings'] : array();
	$active = isset( $bs['activeLocales'] ) && is_array( $bs['activeLocales'] ) ? $bs['activeLocales'] : array();
	$active_out = array();
	foreach ( $active as $code ) {
		$key = strtolower( trim( (string) $code ) );
		if ( 'en' === $key || ! isset( $kept[ $key ] ) ) {
			continue;
		}
		if ( count( $active_out ) >= $extra_slots ) {
			break;
		}
		$active_out[] = $key;
	}
	$bs['activeLocales'] = $active_out;

	$default = isset( $bs['defaultLanguage'] ) ? strtolower( trim( (string) $bs['defaultLanguage'] ) ) : 'en';
	if ( 'auto' === $default || 'default' === $default || '' === $default ) {
		$default = 'en';
	}
	if ( ! isset( $kept[ $default ] ) ) {
		$default = 'en';
	}
	$bs['defaultLanguage']     = $default;
	$payload['bannerSettings'] = $bs;
	return $payload;
}

function cookieshift_normalize_local_banner_config( $payload ) {
	$defaults = cookieshift_local_default_banner_config();
	if ( ! is_array( $payload ) ) {
		return $defaults;
	}
	$out = $defaults;

	if ( isset( $payload['bannerSettings'] ) && is_array( $payload['bannerSettings'] ) ) {
		$merged_bs = array_merge( $defaults['bannerSettings'], $payload['bannerSettings'] );
		$merged_bs['buttons'] = cookieshift_normalize_banner_buttons(
			isset( $payload['bannerSettings']['buttons'] ) ? $payload['bannerSettings']['buttons'] : ( isset( $merged_bs['buttons'] ) ? $merged_bs['buttons'] : array() )
		);
		$merged_bs['buttonOrder'] = cookieshift_normalize_banner_button_order(
			isset( $payload['bannerSettings']['buttonOrder'] ) ? $payload['bannerSettings']['buttonOrder'] : ( isset( $merged_bs['buttonOrder'] ) ? $merged_bs['buttonOrder'] : array() )
		);
		// Preference-panel buttons: only persist when explicitly provided (BC for older configs).
		if ( array_key_exists( 'preferenceButtons', $payload['bannerSettings'] ) ) {
			$pref_btns = cookieshift_normalize_preference_buttons( $payload['bannerSettings']['preferenceButtons'] );
			if ( null === $pref_btns ) {
				unset( $merged_bs['preferenceButtons'] );
			} else {
				$merged_bs['preferenceButtons'] = $pref_btns;
			}
		} elseif ( ! isset( $payload['bannerSettings']['preferenceButtons'] ) ) {
			// Do not invent preferenceButtons from defaults during partial merges of old payloads.
			unset( $merged_bs['preferenceButtons'] );
		}
		foreach ( array(
			'acceptButtonHoverBackground',
			'rejectButtonHoverBackground',
			'customizeButtonHoverBackground',
			'themeColor',
			'backgroundColor',
			'textColor',
			'borderColor',
			'acceptButtonBackground',
			'rejectButtonBackground',
			'customizeButtonBackground',
			'overlayColor',
		) as $color_key ) {
			if ( isset( $merged_bs[ $color_key ] ) ) {
				$merged_bs[ $color_key ] = sanitize_hex_color_no_hash_safe( $merged_bs[ $color_key ] );
			}
		}
		$prefs = isset( $merged_bs['preferencesPanel'] ) ? strtolower( trim( (string) $merged_bs['preferencesPanel'] ) ) : 'sidebar';
		if ( ! in_array( $prefs, array( 'sidebar', 'modal', 'inline', 'pushdown' ), true ) ) {
			$prefs = 'sidebar';
		}
		$merged_bs['preferencesPanel'] = $prefs;
		$layout = isset( $merged_bs['layout'] ) ? strtolower( trim( (string) $merged_bs['layout'] ) ) : 'bar';
		if ( ! in_array( $layout, array( 'bar', 'modal', 'box', 'popup' ), true ) ) {
			$layout = 'bar';
		}
		// Free Modal/Box is banner.js "box" (corner float). Centered "modal"+backdrop is not used.
		if ( 'modal' === $layout ) {
			$layout = 'box';
		}
		if ( 'popup' === $layout ) {
			$layout = 'bar';
		}
		$merged_bs['layout'] = $layout;
		if ( 'box' === $layout ) {
			$merged_bs['overlayEnabled'] = false;
			$pos = isset( $merged_bs['position'] ) ? strtolower( trim( (string) $merged_bs['position'] ) ) : 'bottom-left';
			if ( ! in_array( $pos, array( 'bottom-left', 'bottom-right', 'top-left', 'top-right' ), true ) ) {
				$merged_bs['position'] = 'bottom-left';
			}
		}
		$opacity = isset( $merged_bs['overlayOpacity'] ) ? (float) $merged_bs['overlayOpacity'] : 0.45;
		if ( ! is_finite( $opacity ) ) {
			$opacity = 0.45;
		}
		$merged_bs['overlayOpacity'] = max( 0.05, min( 0.95, $opacity ) );
		$merged_bs['showCloseButton']        = ! empty( $merged_bs['showCloseButton'] );
		$merged_bs['reloadOnConsent']        = ! empty( $merged_bs['reloadOnConsent'] );
		$merged_bs['categoriesOnFirstLayer'] = ! empty( $merged_bs['categoriesOnFirstLayer'] );
		$merged_bs['embedPlaceholders']      = ! isset( $merged_bs['embedPlaceholders'] ) || ! empty( $merged_bs['embedPlaceholders'] );
		$merged_bs['stickyPreferenceFooter'] = ! empty( $merged_bs['stickyPreferenceFooter'] );
		$merged_bs['showBadge']              = ! empty( $merged_bs['showBadge'] );
		$merged_bs['showPrivacyLink']        = ! empty( $merged_bs['showPrivacyLink'] );
		$merged_bs['showCookiePolicyLink']   = ! empty( $merged_bs['showCookiePolicyLink'] );
		$merged_bs['showRevisitButton']      = ! isset( $merged_bs['showRevisitButton'] ) || ! empty( $merged_bs['showRevisitButton'] );
		$merged_bs['customCss']              = isset( $merged_bs['customCss'] ) ? sanitize_textarea_field( (string) $merged_bs['customCss'] ) : '';
		$merged_bs['logoUrl']                = isset( $merged_bs['logoUrl'] ) ? esc_url_raw( (string) $merged_bs['logoUrl'] ) : '';
		$merged_bs['privacyLinkUrl']         = isset( $merged_bs['privacyLinkUrl'] ) ? esc_url_raw( (string) $merged_bs['privacyLinkUrl'] ) : '';
		$merged_bs['privacyPageId']          = isset( $merged_bs['privacyPageId'] ) ? max( 0, (int) $merged_bs['privacyPageId'] ) : 0;
		$merged_bs['cookiePolicyUrl']        = isset( $merged_bs['cookiePolicyUrl'] ) ? esc_url_raw( (string) $merged_bs['cookiePolicyUrl'] ) : '';
		$close_mode = isset( $merged_bs['closeButtonMode'] ) ? strtolower( trim( (string) $merged_bs['closeButtonMode'] ) ) : 'icon';
		$merged_bs['closeButtonMode'] = in_array( $close_mode, array( 'icon', 'text', 'both' ), true ) ? $close_mode : 'icon';
		$shadow = isset( $merged_bs['bannerShadowPreset'] ) ? strtolower( trim( (string) $merged_bs['bannerShadowPreset'] ) ) : 'soft';
		$merged_bs['bannerShadowPreset'] = in_array( $shadow, array( 'none', 'soft', 'medium', 'strong' ), true ) ? $shadow : 'soft';
		$policy_ver = isset( $merged_bs['consentPolicyVersion'] ) ? (int) $merged_bs['consentPolicyVersion'] : 1;
		$merged_bs['consentPolicyVersion'] = max( 1, min( 9999, $policy_ver ) );
		$z_index = isset( $merged_bs['zIndex'] ) ? (int) $merged_bs['zIndex'] : 2147483000;
		$merged_bs['zIndex'] = max( 1, min( 2147483647, $z_index ) );
		$default_lang = isset( $merged_bs['defaultLanguage'] )
			? ( function_exists( 'cookieshift_normalize_banner_locale' )
				? cookieshift_normalize_banner_locale( $merged_bs['defaultLanguage'] )
				: strtolower( trim( (string) $merged_bs['defaultLanguage'] ) ) )
			: 'en';
		if ( '' === $default_lang || 'auto' === $default_lang || 'default' === $default_lang ) {
			$default_lang = 'en';
		}
		$merged_bs['defaultLanguage'] = $default_lang;
		if ( isset( $merged_bs['activeLocales'] ) && is_array( $merged_bs['activeLocales'] ) ) {
			$active_norm = array();
			foreach ( $merged_bs['activeLocales'] as $active_code ) {
				$active_key = function_exists( 'cookieshift_normalize_banner_locale' )
					? cookieshift_normalize_banner_locale( $active_code )
					: strtolower( trim( (string) $active_code ) );
				if ( '' === $active_key || 'en' === $active_key ) {
					continue;
				}
				if ( ! in_array( $active_key, $active_norm, true ) ) {
					$active_norm[] = $active_key;
				}
			}
			$merged_bs['activeLocales'] = $active_norm;
		}
		// Apply Pro scrubbers only when parity unlock is off.
		if ( function_exists( 'cookieshift_reset_locked_banner_settings' ) ) {
			$merged_bs = cookieshift_reset_locked_banner_settings( $merged_bs );
		}
		$out['bannerSettings'] = $merged_bs;
	}
	if ( isset( $payload['translations'] ) && is_array( $payload['translations'] ) ) {
		$normalized_tr = array();
		foreach ( $payload['translations'] as $code => $row ) {
			// Normalize it-IT / it_IT → it so runtime locale keys match saved rows.
			$key = function_exists( 'cookieshift_normalize_banner_locale' )
				? cookieshift_normalize_banner_locale( $code )
				: strtolower( trim( (string) $code ) );
			if ( '' === $key || ! preg_match( '/^[a-z]{2}(-[a-z0-9]{2,8})?$/', $key ) || ! is_array( $row ) ) {
				continue;
			}
			// Preserve merchant strings; fill only missing keys for EN.
			// Non-EN rows scrub accidental EN/FR system defaults so completeness stays honest.
			$normalized_tr[ $key ] = function_exists( 'cookieshift_normalize_locale_row' )
				? cookieshift_normalize_locale_row( $row, ( 'en' === $key ), $key )
				: $row;
		}
		if ( empty( $normalized_tr['en'] ) || ! is_array( $normalized_tr['en'] ) ) {
			$normalized_tr['en'] = $defaults['translations']['en'];
		}
		$out['translations'] = $normalized_tr;
	}
	// Do not invent preferenceCenter for older local configs that never saved one.
	if ( ! array_key_exists( 'preferenceCenter', $payload ) ) {
		unset( $out['preferenceCenter'] );
	} elseif ( is_array( $payload['preferenceCenter'] ) ) {
		$prev_pc     = isset( $defaults['preferenceCenter'] ) && is_array( $defaults['preferenceCenter'] ) ? $defaults['preferenceCenter'] : array();
		$prev_global = isset( $prev_pc['global'] ) && is_array( $prev_pc['global'] ) ? $prev_pc['global'] : array();
		$next_pc     = $payload['preferenceCenter'];
		$next_global = isset( $next_pc['global'] ) && is_array( $next_pc['global'] ) ? $next_pc['global'] : array();
		$global      = $prev_global;
		if ( array_key_exists( 'introHtml', $next_global ) ) {
			$intro_raw = (string) $next_global['introHtml'];
			$global['introHtml'] = function_exists( 'cookieshift_sanitize_banner_html' )
				? cookieshift_sanitize_banner_html( $intro_raw )
				: sanitize_textarea_field( $intro_raw );
			if ( function_exists( 'mb_substr' ) ) {
				$global['introHtml'] = mb_substr( $global['introHtml'], 0, 5000 );
			} else {
				$global['introHtml'] = substr( $global['introHtml'], 0, 5000 );
			}
		}
		if ( array_key_exists( 'contentVisibility', $next_global ) || isset( $next_pc['contentVisibility'] ) ) {
			$cv_raw = isset( $next_global['contentVisibility'] ) ? $next_global['contentVisibility'] : $next_pc['contentVisibility'];
			$global['contentVisibility'] = cookieshift_normalize_content_visibility( $cv_raw );
		} elseif ( ! isset( $global['contentVisibility'] ) ) {
			$global['contentVisibility'] = cookieshift_normalize_content_visibility( null );
		} else {
			$global['contentVisibility'] = cookieshift_normalize_content_visibility( $global['contentVisibility'] );
		}
		$out['preferenceCenter'] = array_merge( $prev_pc, $next_pc, array( 'global' => $global ) );
	}
	if ( isset( $payload['legalLinks'] ) && is_array( $payload['legalLinks'] ) ) {
		$out['legalLinks'] = array_merge( $defaults['legalLinks'], $payload['legalLinks'] );
		foreach ( array( 'privacyPolicy', 'cookiePolicy' ) as $link_key ) {
			if ( isset( $payload['legalLinks'][ $link_key ] ) && is_array( $payload['legalLinks'][ $link_key ] ) ) {
				$base = isset( $defaults['legalLinks'][ $link_key ] ) && is_array( $defaults['legalLinks'][ $link_key ] )
					? $defaults['legalLinks'][ $link_key ]
					: array( 'enabled' => false, 'url' => '', 'label' => '' );
				$out['legalLinks'][ $link_key ] = array_merge( $base, $payload['legalLinks'][ $link_key ] );
				$out['legalLinks'][ $link_key ]['enabled'] = ! empty( $out['legalLinks'][ $link_key ]['enabled'] );
				$out['legalLinks'][ $link_key ]['url']     = isset( $out['legalLinks'][ $link_key ]['url'] )
					? esc_url_raw( (string) $out['legalLinks'][ $link_key ]['url'] )
					: '';
				$out['legalLinks'][ $link_key ]['label']   = isset( $out['legalLinks'][ $link_key ]['label'] )
					? sanitize_text_field( (string) $out['legalLinks'][ $link_key ]['label'] )
					: '';
				if ( 'privacyPolicy' === $link_key ) {
					$out['legalLinks'][ $link_key ]['pageId'] = isset( $out['legalLinks'][ $link_key ]['pageId'] )
						? max( 0, (int) $out['legalLinks'][ $link_key ]['pageId'] )
						: 0;
				}
			}
		}
	}
	if ( isset( $payload['complianceMode'] ) ) {
		$out['complianceMode'] = cookieshift_normalize_compliance_mode( $payload['complianceMode'] );
	} else {
		$out['complianceMode'] = cookieshift_normalize_compliance_mode( isset( $out['complianceMode'] ) ? $out['complianceMode'] : 'GDPR' );
	}
	if ( array_key_exists( 'strictMode', $payload ) ) {
		$out['strictMode'] = (bool) $payload['strictMode'];
	}
	if ( array_key_exists( 'doNotSellEnabled', $payload ) ) {
		$out['doNotSellEnabled'] = (bool) $payload['doNotSellEnabled'];
	}
	// Mode-aware enforcement aligned with CookieShift jurisdiction profiles.
	if ( 'GDPR' === $out['complianceMode'] ) {
		$out['doNotSellEnabled'] = false;
	} elseif ( 'CCPA' === $out['complianceMode'] ) {
		$out['strictMode'] = false;
	}
	if ( isset( $payload['consentExpirationDays'] ) ) {
		$days = (int) $payload['consentExpirationDays'];
		$out['consentExpirationDays'] = max( 1, min( 365, $days ) );
	}
	if ( isset( $payload['integrations'] ) && is_array( $payload['integrations'] ) ) {
		$out['integrations'] = array_merge( $defaults['integrations'], $payload['integrations'] );
	}
	if ( isset( $payload['removedLocales'] ) && is_array( $payload['removedLocales'] ) ) {
		$out['removedLocales'] = array_values( array_map( 'strval', $payload['removedLocales'] ) );
	}
	if ( isset( $payload['configVersion'] ) ) {
		$out['configVersion'] = max( 1, (int) $payload['configVersion'] );
	}
	$out['categories'] = cookieshift_local_category_slugs();
	$out               = cookieshift_sync_legal_links_with_banner_settings( $out );
	return cookieshift_enforce_free_language_limit( $out );
}

/**
 * Save local banner config and mark dirty for cloud sync.
 *
 * @param array<string, mixed> $payload Editor payload.
 * @param bool                 $mark_dirty Whether to mark dirty for sync.
 * @return array<string, mixed>
 */
function cookieshift_save_local_banner_config( $payload, $mark_dirty = true ) {
	$normalized = cookieshift_normalize_local_banner_config( $payload );
	$prev       = get_option( COOKIESHIFT_OPTION_LOCAL_BANNER_CONFIG, array() );
	$version    = is_array( $prev ) && isset( $prev['configVersion'] ) ? (int) $prev['configVersion'] : 0;
	$normalized['configVersion'] = max( 1, $version + 1 );
	update_option( COOKIESHIFT_OPTION_LOCAL_BANNER_CONFIG, $normalized, false );
	if ( $mark_dirty ) {
		update_option( COOKIESHIFT_OPTION_LOCAL_CONFIG_DIRTY, '1', false );
	}
	return $normalized;
}

/**
 * Clear local dirty flag after successful cloud push.
 *
 * @return void
 */
function cookieshift_clear_local_config_dirty() {
	update_option( COOKIESHIFT_OPTION_LOCAL_CONFIG_DIRTY, '0', false );
	update_option( COOKIESHIFT_OPTION_LOCAL_SYNCED_AT, gmdate( 'c' ), false );
}

/**
 * Whether local config should be pushed on connect.
 *
 * @return bool
 */
function cookieshift_local_config_needs_sync() {
	if ( '1' === (string) get_option( COOKIESHIFT_OPTION_LOCAL_CONFIG_DIRTY, '0' ) ) {
		return true;
	}
	$local = get_option( COOKIESHIFT_OPTION_LOCAL_BANNER_CONFIG, null );
	if ( ! is_array( $local ) || empty( $local['bannerSettings'] ) ) {
		return false;
	}
	$defaults = cookieshift_local_default_banner_config();
	$local_en = isset( $local['translations']['en']['title'] ) ? (string) $local['translations']['en']['title'] : '';
	$def_en   = (string) $defaults['translations']['en']['title'];
	if ( $local_en !== $def_en ) {
		return true;
	}
	$local_bs = is_array( $local['bannerSettings'] ) ? $local['bannerSettings'] : array();
	$def_bs   = $defaults['bannerSettings'];
	foreach ( array( 'themeColor', 'layout', 'position', 'contentLayout' ) as $key ) {
		$lv = isset( $local_bs[ $key ] ) ? $local_bs[ $key ] : null;
		$dv = isset( $def_bs[ $key ] ) ? $def_bs[ $key ] : null;
		if ( (string) $lv !== (string) $dv ) {
			return true;
		}
	}
	return false;
}

/**
 * Get local cookie records.
 *
 * @return array<int, array<string, string>>
 */
function cookieshift_get_local_cookies() {
	$cookies = get_option( COOKIESHIFT_OPTION_LOCAL_COOKIES, array() );
	if ( ! is_array( $cookies ) ) {
		return array();
	}
	$out = array();
	foreach ( $cookies as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$normalized = cookieshift_normalize_local_cookie( $row );
		if ( $normalized ) {
			$out[] = $normalized;
		}
	}
	return $out;
}

/**
 * Sanitize a Script URL Pattern (domain or URL fragment). Never executed as code.
 *
 * @param mixed $raw Raw pattern.
 * @return string
 */
function cookieshift_sanitize_script_url_pattern( $raw ) {
	$pattern = trim( (string) $raw );
	if ( '' === $pattern ) {
		return '';
	}
	// Strip schemes and path noise for safer storage while allowing domain fragments.
	$pattern = preg_replace( '#^(https?:)?//#i', '', $pattern );
	$pattern = preg_replace( '/[<>"\'\\\\]/', '', $pattern );
	$pattern = sanitize_text_field( (string) $pattern );
	if ( strlen( $pattern ) > 250 ) {
		$pattern = substr( $pattern, 0, 250 );
	}
	return $pattern;
}

/**
 * Normalize per-locale cookie string maps (no duplicate cookie rows).
 *
 * @param mixed  $raw         Raw map.
 * @param string $field_type  textarea|text.
 * @return array<string, string>
 */
function cookieshift_normalize_cookie_locale_map( $raw, $field_type = 'textarea' ) {
	$out = array();
	if ( ! is_array( $raw ) ) {
		return $out;
	}
	foreach ( $raw as $locale => $text ) {
		$code = function_exists( 'cookieshift_normalize_banner_locale' )
			? cookieshift_normalize_banner_locale( $locale )
			: strtolower( trim( (string) $locale ) );
		if ( '' === $code || 'en' === $code ) {
			continue;
		}
		$out[ $code ] = ( 'text' === $field_type )
			? sanitize_text_field( (string) $text )
			: sanitize_textarea_field( (string) $text );
	}
	return $out;
}

/**
 * Normalize per-locale cookie description translations (no duplicate cookie rows).
 *
 * @param mixed $raw Raw map.
 * @return array<string, string>
 */
function cookieshift_normalize_cookie_description_translations( $raw ) {
	return cookieshift_normalize_cookie_locale_map( $raw, 'textarea' );
}

/**
 * Normalize a single cookie record.
 *
 * @param array<string, mixed> $row Raw row.
 * @return array<string, mixed>|null
 */
function cookieshift_normalize_local_cookie( $row ) {
	$name = isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : '';
	if ( '' === $name ) {
		return null;
	}
	$category = isset( $row['category'] ) ? strtolower( sanitize_text_field( (string) $row['category'] ) ) : 'necessary';
	if ( ! in_array( $category, cookieshift_local_category_slugs(), true ) ) {
		$category = 'necessary';
	}
	$id = isset( $row['id'] ) ? sanitize_text_field( (string) $row['id'] ) : '';
	if ( '' === $id ) {
		$id = 'ck_' . substr( md5( $name . '|' . ( isset( $row['domain'] ) ? (string) $row['domain'] : '' ) . '|' . wp_generate_password( 8, false ) ), 0, 12 );
	}
	$translations = array();
	if ( isset( $row['descriptionTranslations'] ) ) {
		$translations = cookieshift_normalize_cookie_description_translations( $row['descriptionTranslations'] );
	} elseif ( isset( $row['translations'] ) && is_array( $row['translations'] ) ) {
		// Legacy alias used by some cloud-shaped rows.
		$translations = cookieshift_normalize_cookie_description_translations( $row['translations'] );
	}
	$name_translations = isset( $row['nameTranslations'] )
		? cookieshift_normalize_cookie_locale_map( $row['nameTranslations'], 'text' )
		: array();
	$duration_translations = isset( $row['durationTranslations'] )
		? cookieshift_normalize_cookie_locale_map( $row['durationTranslations'], 'text' )
		: array();
	return array(
		'id'                      => $id,
		'name'                    => $name,
		'domain'                  => isset( $row['domain'] ) ? sanitize_text_field( (string) $row['domain'] ) : '',
		'duration'                => isset( $row['duration'] ) ? sanitize_text_field( (string) $row['duration'] ) : '',
		'category'                => $category,
		'description'             => isset( $row['description'] ) ? sanitize_textarea_field( (string) $row['description'] ) : '',
		'descriptionTranslations' => $translations,
		'nameTranslations'        => $name_translations,
		'durationTranslations'    => $duration_translations,
		'scriptUrlPattern'        => isset( $row['scriptUrlPattern'] )
			? cookieshift_sanitize_script_url_pattern( $row['scriptUrlPattern'] )
			: ( isset( $row['sourceUrl'] ) ? cookieshift_sanitize_script_url_pattern( $row['sourceUrl'] ) : '' ),
	);
}

/**
 * Save full local cookie list.
 *
 * @param array<int, array<string, mixed>> $cookies Cookie rows.
 * @return array<int, array<string, string>>
 */
function cookieshift_save_local_cookies( $cookies ) {
	$out = array();
	if ( is_array( $cookies ) ) {
		foreach ( $cookies as $row ) {
			$normalized = cookieshift_normalize_local_cookie( is_array( $row ) ? $row : array() );
			if ( $normalized ) {
				$out[] = $normalized;
			}
		}
	}
	update_option( COOKIESHIFT_OPTION_LOCAL_COOKIES, $out, false );
	return $out;
}

/**
 * Upsert a local cookie by id (or create).
 *
 * @param array<string, mixed> $row Cookie fields.
 * @return array<string, string>|null
 */
function cookieshift_upsert_local_cookie( $row ) {
	$normalized = cookieshift_normalize_local_cookie( $row );
	if ( ! $normalized ) {
		return null;
	}
	$cookies = cookieshift_get_local_cookies();
	$found   = false;
	foreach ( $cookies as $i => $existing ) {
		if ( $existing['id'] === $normalized['id'] ) {
			$cookies[ $i ] = $normalized;
			$found         = true;
			break;
		}
	}
	if ( ! $found ) {
		$cookies[] = $normalized;
	}
	cookieshift_save_local_cookies( $cookies );
	return $normalized;
}

/**
 * Delete a local cookie by id.
 *
 * @param string $id Cookie id.
 * @return bool
 */
function cookieshift_delete_local_cookie( $id ) {
	$id = sanitize_text_field( (string) $id );
	if ( '' === $id ) {
		return false;
	}
	$cookies = cookieshift_get_local_cookies();
	$next    = array();
	$removed = false;
	foreach ( $cookies as $row ) {
		if ( $row['id'] === $id ) {
			$removed = true;
			continue;
		}
		$next[] = $row;
	}
	if ( $removed ) {
		cookieshift_save_local_cookies( $next );
	}
	return $removed;
}

/**
 * Canonical cookie description key (name@@domain), matching CookieShift cloud.
 *
 * @param string $name   Cookie name.
 * @param string $domain Cookie domain.
 * @return string
 */
function cookieshift_local_cookie_description_key( $name, $domain ) {
	$n = strtolower( trim( (string) $name ) );
	$d = strtolower( trim( (string) $domain ) );
	$d = ltrim( $d, '.' );
	if ( '—' === $d || '-' === $d ) {
		$d = '';
	}
	if ( '' === $n ) {
		return '';
	}
	return $n . '@@' . $d;
}

/**
 * Normalize preference-center contentVisibility (category show flags).
 * Necessary is always shown. Optional categories default to enabled/show=true.
 *
 * @param mixed $raw Raw visibility map.
 * @return array{categories: array<string, array{show: bool}>}
 */
function cookieshift_normalize_content_visibility( $raw ) {
	$defaults = array(
		'necessary'   => array( 'show' => true ),
		'analytics'   => array( 'show' => true ),
		'marketing'   => array( 'show' => true ),
		'preferences' => array( 'show' => true ),
	);
	$cats_in = array();
	if ( is_array( $raw ) ) {
		if ( isset( $raw['categories'] ) && is_array( $raw['categories'] ) ) {
			$cats_in = $raw['categories'];
		} else {
			$cats_in = $raw;
		}
	}
	$out = array();
	foreach ( cookieshift_local_category_slugs() as $slug ) {
		$show = true;
		if ( isset( $cats_in[ $slug ] ) ) {
			$row = $cats_in[ $slug ];
			if ( is_array( $row ) && array_key_exists( 'show', $row ) ) {
				$show = ! ( false === $row['show'] || 0 === $row['show'] || '0' === $row['show'] || 'false' === $row['show'] );
			} elseif ( is_bool( $row ) || is_int( $row ) || is_string( $row ) ) {
				$show = ! ( false === $row || 0 === $row || '0' === $row || 'false' === $row );
			}
		} elseif ( isset( $defaults[ $slug ]['show'] ) ) {
			$show = (bool) $defaults[ $slug ]['show'];
		}
		if ( 'necessary' === $slug ) {
			$show = true;
		}
		$out[ $slug ] = array( 'show' => $show );
	}
	return array( 'categories' => $out );
}

/**
 * Whether an optional consent category is enabled (visible) in config.
 *
 * @param array<string, mixed> $config Local banner config.
 * @param string               $slug   Category slug.
 * @return bool
 */
function cookieshift_is_category_enabled( $config, $slug ) {
	$slug = strtolower( trim( (string) $slug ) );
	if ( 'necessary' === $slug ) {
		return true;
	}
	$vis = cookieshift_resolve_content_visibility( $config );
	return ! empty( $vis['categories'][ $slug ]['show'] );
}

/**
 * Resolve contentVisibility from preferenceCenter (with safe defaults).
 *
 * @param array<string, mixed> $config Local banner config.
 * @return array{categories: array<string, array{show: bool}>}
 */
function cookieshift_resolve_content_visibility( $config ) {
	$pc     = isset( $config['preferenceCenter'] ) && is_array( $config['preferenceCenter'] ) ? $config['preferenceCenter'] : array();
	$global = isset( $pc['global'] ) && is_array( $pc['global'] ) ? $pc['global'] : array();
	$raw    = null;
	if ( isset( $global['contentVisibility'] ) ) {
		$raw = $global['contentVisibility'];
	} elseif ( isset( $pc['contentVisibility'] ) ) {
		$raw = $pc['contentVisibility'];
	}
	return cookieshift_normalize_content_visibility( $raw );
}

/**
 * Build CMP script rules from local Cookie Manager Script URL Pattern fields.
 *
 * @return array<int, array<string, mixed>>
 */
function cookieshift_build_local_script_rules() {
	$rules = array();
	foreach ( cookieshift_get_local_cookies() as $cookie ) {
		$pattern = isset( $cookie['scriptUrlPattern'] ) ? trim( (string) $cookie['scriptUrlPattern'] ) : '';
		if ( '' === $pattern ) {
			continue;
		}
		$category = isset( $cookie['category'] ) ? strtolower( (string) $cookie['category'] ) : 'necessary';
		if ( ! in_array( $category, cookieshift_local_category_slugs(), true ) ) {
			$category = 'necessary';
		}
		$rules[] = array(
			'id'        => 'local-' . ( isset( $cookie['id'] ) ? (string) $cookie['id'] : md5( $pattern ) ),
			'pattern'   => $pattern,
			'matchType' => 'contains',
			'category'  => $category,
			'enabled'   => true,
			'source'    => 'wordpress-cookie-manager',
		);
	}
	return $rules;
}

/**
 * Resolve a cookie field for a locale with default-language fallback.
 *
 * @param array<string, mixed> $cookie     Cookie row.
 * @param string               $locale     Locale code.
 * @param string               $field      Default field name (name|duration|description).
 * @param string               $map_field  Translation map field.
 * @return string
 */
function cookieshift_local_cookie_field_for_locale( $cookie, $locale, $field, $map_field ) {
	$locale = function_exists( 'cookieshift_normalize_banner_locale' )
		? cookieshift_normalize_banner_locale( $locale )
		: strtolower( trim( (string) $locale ) );
	$default = isset( $cookie[ $field ] ) ? (string) $cookie[ $field ] : '';
	if ( '' === $locale || 'en' === $locale ) {
		return $default;
	}
	$map = isset( $cookie[ $map_field ] ) && is_array( $cookie[ $map_field ] )
		? $cookie[ $map_field ]
		: array();
	if ( isset( $map[ $locale ] ) && '' !== trim( (string) $map[ $locale ] ) ) {
		return (string) $map[ $locale ];
	}
	return $default;
}

/**
 * @param array<string, mixed> $cookie Cookie row.
 * @param string               $locale Locale code.
 * @return string
 */
function cookieshift_local_cookie_purpose_for_locale( $cookie, $locale ) {
	return cookieshift_local_cookie_field_for_locale( $cookie, $locale, 'description', 'descriptionTranslations' );
}

/**
 * @param array<string, mixed> $cookie Cookie row.
 * @param string               $locale Locale code.
 * @return string
 */
function cookieshift_local_cookie_name_for_locale( $cookie, $locale ) {
	return cookieshift_local_cookie_field_for_locale( $cookie, $locale, 'name', 'nameTranslations' );
}

/**
 * @param array<string, mixed> $cookie Cookie row.
 * @param string               $locale Locale code.
 * @return string
 */
function cookieshift_local_cookie_duration_for_locale( $cookie, $locale ) {
	return cookieshift_local_cookie_field_for_locale( $cookie, $locale, 'duration', 'durationTranslations' );
}

/**
 * Pick category content for a locale with per-field English fallback.
 *
 * @param array<string, mixed> $config Local banner config.
 * @param string               $locale Normalized locale (e.g. it).
 * @return array<string, array<string, string>>
 */
function cookieshift_local_category_content_for_locale( $config, $locale ) {
	$locale = function_exists( 'cookieshift_normalize_banner_locale' )
		? cookieshift_normalize_banner_locale( $locale )
		: strtolower( trim( (string) $locale ) );
	if ( '' === $locale ) {
		$locale = 'en';
	}
	$translations = isset( $config['translations'] ) && is_array( $config['translations'] ) ? $config['translations'] : array();
	// Same-locale built-ins only — never silently substitute English/French category copy.
	$locale_defaults = ( 'it' === $locale && function_exists( 'cookieshift_translation_default_it_category_content' ) )
		? cookieshift_translation_default_it_category_content()
		: cookieshift_local_default_category_content();
	$loc_row = isset( $translations[ $locale ] ) && is_array( $translations[ $locale ] )
		? $translations[ $locale ]
		: array();
	$loc_cc = isset( $loc_row['categoryContent'] ) && is_array( $loc_row['categoryContent'] )
		? $loc_row['categoryContent']
		: array();
	$out = array();
	foreach ( cookieshift_local_category_slugs() as $slug ) {
		$def_item = isset( $locale_defaults[ $slug ] ) && is_array( $locale_defaults[ $slug ] ) ? $locale_defaults[ $slug ] : array();
		$loc_item = isset( $loc_cc[ $slug ] ) && is_array( $loc_cc[ $slug ] ) ? $loc_cc[ $slug ] : array();
		$title    = isset( $loc_item['title'] ) ? trim( (string) $loc_item['title'] ) : '';
		$desc     = isset( $loc_item['description'] ) ? trim( (string) $loc_item['description'] ) : '';
		$always   = isset( $loc_item['alwaysActiveLabel'] ) ? trim( (string) $loc_item['alwaysActiveLabel'] ) : '';
		if ( '' === $title ) {
			$title = isset( $def_item['title'] ) ? (string) $def_item['title'] : ucfirst( $slug );
		}
		if ( '' === $desc ) {
			$desc = isset( $def_item['description'] ) ? (string) $def_item['description'] : '';
		}
		if ( '' === $always ) {
			$always = isset( $def_item['alwaysActiveLabel'] ) ? (string) $def_item['alwaysActiveLabel'] : '';
		}
		if ( '' === $always && 'necessary' === $slug ) {
			$always = ( 'it' === $locale ) ? 'Sempre attivi' : 'Always active';
		}
		$out[ $slug ] = array(
			'title'             => $title,
			'description'       => $desc,
			'alwaysActiveLabel' => $always,
		);
	}
	return $out;
}

/**
 * Build preferenceCenterView categories from local Cookie Manager cookies + translations.
 *
 * Shape aligns with cloud buildPreferenceCenterView so hosted banner.js can render
 * dynamic cookieCount/vendorCount badges and per-cookie purpose text.
 *
 * Category titles/descriptions use the configured defaultLanguage (with EN field fallback)
 * so the published frontend matches the admin language selection — not always English.
 *
 * @param array<string, mixed> $config Local banner config.
 * @return array{version: int, categories: array<int, array<string, mixed>>, global: array<string, mixed>}
 */
function cookieshift_build_local_preference_center_view( $config ) {
	$bs = isset( $config['bannerSettings'] ) && is_array( $config['bannerSettings'] ) ? $config['bannerSettings'] : array();
	// Prefer effective live locale (WP site language when published) so PCV matches the banner.
	$locale = function_exists( 'cookieshift_resolve_effective_banner_locale' )
		? cookieshift_resolve_effective_banner_locale( $config )
		: ( isset( $bs['defaultLanguage'] ) ? (string) $bs['defaultLanguage'] : 'en' );
	$locale = function_exists( 'cookieshift_normalize_banner_locale' )
		? cookieshift_normalize_banner_locale( $locale )
		: strtolower( trim( $locale ) );
	if ( '' === $locale ) {
		$locale = 'en';
	}
	$cat_copy = cookieshift_local_category_content_for_locale( $config, $locale );
	$vis      = cookieshift_resolve_content_visibility( $config );
	$cookies  = cookieshift_get_local_cookies();
	$by_cat   = array();
	foreach ( cookieshift_local_category_slugs() as $slug ) {
		$by_cat[ $slug ] = array();
	}
	foreach ( $cookies as $cookie ) {
		$slug = isset( $cookie['category'] ) ? strtolower( (string) $cookie['category'] ) : '';
		if ( ! isset( $by_cat[ $slug ] ) ) {
			// Unknown slug was already normalized on save; skip rather than invent Necessary rows.
			continue;
		}
		$name        = cookieshift_local_cookie_name_for_locale( $cookie, $locale );
		$domain      = (string) $cookie['domain'];
		$duration    = cookieshift_local_cookie_duration_for_locale( $cookie, $locale );
		$description = cookieshift_local_cookie_purpose_for_locale( $cookie, $locale );
		$desc_key    = cookieshift_local_cookie_description_key(
			isset( $cookie['name'] ) ? (string) $cookie['name'] : $name,
			$domain
		);
		$pattern     = isset( $cookie['scriptUrlPattern'] ) ? (string) $cookie['scriptUrlPattern'] : '';
		$by_cat[ $slug ][] = array(
			'id'          => (string) $cookie['id'],
			'name'        => $name,
			'domain'      => $domain,
			'duration'    => $duration,
			'retention'   => $duration,
			// Hosted banner.js reads purpose for "What's it for"; keep description for compatibility.
			'purpose'     => $description,
			'description' => $description,
			'descKey'     => $desc_key,
			'cookieKey'   => $desc_key,
			'type'        => 'HTTP cookie',
			'storageType' => 'Cookie',
			'provider'    => '',
			'sourceUrl'   => $pattern,
			'scriptUrlPattern' => $pattern,
		);
	}
	$categories = array();
	foreach ( cookieshift_local_category_slugs() as $slug ) {
		$meta         = isset( $cat_copy[ $slug ] ) && is_array( $cat_copy[ $slug ] ) ? $cat_copy[ $slug ] : array();
		$cookie_rows  = $by_cat[ $slug ];
		$cookie_count = count( $cookie_rows );
		$show         = ! empty( $vis['categories'][ $slug ]['show'] );
		if ( 'necessary' === $slug ) {
			$show = true;
		}
		$services     = array();
		if ( $cookie_count > 0 ) {
			$services[] = array(
				'id'          => 'local-' . $slug,
				'name'        => isset( $meta['title'] ) ? (string) $meta['title'] : ucfirst( $slug ),
				'provider'    => '',
				'description' => '',
				'cookies'     => $cookie_rows,
			);
		}
		$categories[] = array(
			'id'                => $slug,
			'slug'              => $slug,
			'title'             => isset( $meta['title'] ) ? (string) $meta['title'] : ucfirst( $slug ),
			'description'       => isset( $meta['description'] ) ? (string) $meta['description'] : '',
			'alwaysActiveLabel' => isset( $meta['alwaysActiveLabel'] ) ? (string) $meta['alwaysActiveLabel'] : ( 'necessary' === $slug ? 'Always active' : '' ),
			'required'          => ( 'necessary' === $slug ),
			'defaultEnabled'    => ( 'necessary' === $slug ),
			// Dynamic counts from Cookie Manager rows — never invent a default Necessary cookie.
			'vendorCount'       => count( $services ),
			'cookieCount'       => $cookie_count,
			'services'          => $services,
			'visibility'        => array( 'show' => $show ),
			'enabled'           => $show,
		);
	}
	$pc         = isset( $config['preferenceCenter'] ) && is_array( $config['preferenceCenter'] ) ? $config['preferenceCenter'] : array();
	$pc_global  = isset( $pc['global'] ) && is_array( $pc['global'] ) ? $pc['global'] : array();
	$intro_html = array_key_exists( 'introHtml', $pc_global ) ? (string) $pc_global['introHtml'] : '';

	return array(
		'version'           => 1,
		'categories'        => $categories,
		'contentVisibility' => $vis,
		'global'            => array(
			'introHtml'         => $intro_html,
			'contentVisibility' => $vis,
		),
	);
}

/**
 * Build CMP runtime banner payload from local editor config.
 *
 * @param array<string, mixed>|null $config Optional config; defaults to stored local.
 * @return array<string, mixed>
 */
function cookieshift_build_local_runtime_payload( $config = null ) {
	$config = is_array( $config ) ? cookieshift_normalize_local_banner_config( $config ) : cookieshift_get_local_banner_config();
	$bs     = is_array( $config['bannerSettings'] ) ? $config['bannerSettings'] : array();
	$site_key = cookieshift_local_site_key();

	$theme = isset( $bs['themeColor'] ) && '' !== (string) $bs['themeColor'] ? (string) $bs['themeColor'] : '#2563eb';
	$ui    = array(
		'layout'                         => isset( $bs['layout'] ) ? (string) $bs['layout'] : 'bar',
		'position'                       => isset( $bs['position'] ) ? (string) $bs['position'] : 'bottom',
		'themeColor'                     => $theme,
		'preferenceHighlightColor'       => $theme,
		'darkMode'                       => ! empty( $bs['darkMode'] ),
		'fontFamily'                     => isset( $bs['fontFamily'] ) ? (string) $bs['fontFamily'] : 'inherit',
		'fontSize'                       => isset( $bs['fontSize'] ) ? (int) $bs['fontSize'] : 13,
		'buttonRadius'                   => isset( $bs['buttonRadius'] ) ? (int) $bs['buttonRadius'] : 10,
		'showLogo'                       => ! empty( $bs['showLogo'] ),
		'logoDataUrl'                    => isset( $bs['logoUrl'] ) ? (string) $bs['logoUrl'] : '',
		'logoPosition'                   => isset( $bs['logoPosition'] ) ? (string) $bs['logoPosition'] : 'left',
		'logoLayout'                     => isset( $bs['logoLayout'] ) ? (string) $bs['logoLayout'] : 'above',
		'contentLayout'                  => isset( $bs['contentLayout'] ) ? (string) $bs['contentLayout'] : 'stacked',
		'backgroundColor'                => isset( $bs['backgroundColor'] ) ? (string) $bs['backgroundColor'] : '',
		'textColor'                      => isset( $bs['textColor'] ) ? (string) $bs['textColor'] : '',
		'borderColor'                    => isset( $bs['borderColor'] ) ? (string) $bs['borderColor'] : '',
		'acceptButtonBackground'         => isset( $bs['acceptButtonBackground'] ) ? (string) $bs['acceptButtonBackground'] : '',
		'rejectButtonBackground'         => isset( $bs['rejectButtonBackground'] ) ? (string) $bs['rejectButtonBackground'] : '',
		'customizeButtonBackground'      => isset( $bs['customizeButtonBackground'] ) ? (string) $bs['customizeButtonBackground'] : '',
		'acceptButtonHoverBackground'    => isset( $bs['acceptButtonHoverBackground'] ) ? (string) $bs['acceptButtonHoverBackground'] : '',
		'rejectButtonHoverBackground'    => isset( $bs['rejectButtonHoverBackground'] ) ? (string) $bs['rejectButtonHoverBackground'] : '',
		'customizeButtonHoverBackground' => isset( $bs['customizeButtonHoverBackground'] ) ? (string) $bs['customizeButtonHoverBackground'] : '',
		'buttons'                        => cookieshift_normalize_banner_buttons( isset( $bs['buttons'] ) ? $bs['buttons'] : array() ),
		'buttonOrder'                    => cookieshift_normalize_banner_button_order( isset( $bs['buttonOrder'] ) ? $bs['buttonOrder'] : array() ),
		'acceptButtonVariant'            => isset( $bs['acceptButtonVariant'] ) ? (string) $bs['acceptButtonVariant'] : 'filled',
		'rejectButtonVariant'            => isset( $bs['rejectButtonVariant'] ) ? (string) $bs['rejectButtonVariant'] : 'outline',
		'customizeButtonVariant'         => isset( $bs['customizeButtonVariant'] ) ? (string) $bs['customizeButtonVariant'] : 'outline',
		'contentPadding'                 => isset( $bs['contentPadding'] ) ? (int) $bs['contentPadding'] : 12,
		'bannerBorderRadius'             => isset( $bs['bannerBorderRadius'] ) ? $bs['bannerBorderRadius'] : null,
		'bannerShadowPreset'             => isset( $bs['bannerShadowPreset'] ) ? (string) $bs['bannerShadowPreset'] : 'soft',
		'overlayEnabled'                 => ! isset( $bs['overlayEnabled'] ) || ! empty( $bs['overlayEnabled'] ),
		'overlayOpacity'                 => isset( $bs['overlayOpacity'] ) ? (float) $bs['overlayOpacity'] : 0.45,
		'overlayColor'                   => isset( $bs['overlayColor'] ) ? (string) $bs['overlayColor'] : '#000000',
		'showCloseButton'                => ! empty( $bs['showCloseButton'] ),
		'closeButtonMode'                => isset( $bs['closeButtonMode'] ) ? (string) $bs['closeButtonMode'] : 'icon',
		'preferencesPanel'               => isset( $bs['preferencesPanel'] ) ? (string) $bs['preferencesPanel'] : 'sidebar',
		'stickyPreferenceFooter'         => ! empty( $bs['stickyPreferenceFooter'] ),
		'customCss'                      => isset( $bs['customCss'] ) ? (string) $bs['customCss'] : '',
		'showBadge'                      => ! empty( $bs['showBadge'] ),
		'showLanguageSwitcher'           => ! empty( $bs['showLanguageSwitcher'] ),
		// Effective live locale: WP site language when published (e.g. it-IT site → it),
		// otherwise saved defaultLanguage. Keeps CMP defaultLanguage SSOT aligned with the site.
		'defaultLanguage'                => function_exists( 'cookieshift_resolve_effective_banner_locale' )
			? cookieshift_resolve_effective_banner_locale( $config )
			: ( isset( $bs['defaultLanguage'] ) ? (string) $bs['defaultLanguage'] : 'en' ),
		'showPrivacyLink'                => ! empty( $bs['showPrivacyLink'] ),
		'privacyLinkUrl'                 => isset( $bs['privacyLinkUrl'] ) ? (string) $bs['privacyLinkUrl'] : '',
		'privacyPageId'                  => isset( $bs['privacyPageId'] ) ? max( 0, (int) $bs['privacyPageId'] ) : 0,
		'showCookiePolicyLink'           => ! empty( $bs['showCookiePolicyLink'] ),
		'cookiePolicyUrl'                => isset( $bs['cookiePolicyUrl'] ) ? (string) $bs['cookiePolicyUrl'] : '',
		'showRevisitButton'              => ! isset( $bs['showRevisitButton'] ) || ! empty( $bs['showRevisitButton'] ),
		'reloadOnConsent'                => ! empty( $bs['reloadOnConsent'] ),
		'categoriesOnFirstLayer'         => ! empty( $bs['categoriesOnFirstLayer'] ),
		'embedPlaceholders'              => ! isset( $bs['embedPlaceholders'] ) || ! empty( $bs['embedPlaceholders'] ),
		'zIndex'                         => isset( $bs['zIndex'] ) ? (int) $bs['zIndex'] : 2147483000,
		'width'                          => isset( $bs['width'] ) ? $bs['width'] : null,
		'activeLocales'                  => isset( $bs['activeLocales'] ) && is_array( $bs['activeLocales'] ) ? $bs['activeLocales'] : array(),
	);
	if ( isset( $bs['preferenceButtons'] ) && is_array( $bs['preferenceButtons'] ) ) {
		$pref_buttons = cookieshift_normalize_preference_buttons( $bs['preferenceButtons'] );
		if ( null !== $pref_buttons ) {
			$ui['preferenceButtons'] = $pref_buttons;
			$bs['preferenceButtons'] = $pref_buttons;
		}
	}

	$translations = isset( $config['translations'] ) && is_array( $config['translations'] ) ? $config['translations'] : array();
	if ( ! isset( $translations['en'] ) || ! is_array( $translations['en'] ) ) {
		$translations['en'] = array();
	}
	// Publish complete same-locale rows: missing fields get that locale's built-ins only
	// (never silent EN/FR fallback). Scrubs accidental foreign system defaults.
	if ( function_exists( 'cookieshift_translation_apply_strict_locale_defaults' ) ) {
		foreach ( $translations as $tr_code => $tr_row ) {
			$tr_key = function_exists( 'cookieshift_normalize_banner_locale' )
				? cookieshift_normalize_banner_locale( $tr_code )
				: strtolower( trim( (string) $tr_code ) );
			if ( '' === $tr_key || ! is_array( $tr_row ) ) {
				continue;
			}
			$translations[ $tr_key ] = cookieshift_translation_apply_strict_locale_defaults( $tr_row, $tr_key );
			if ( $tr_key !== $tr_code ) {
				unset( $translations[ $tr_code ] );
			}
		}
	}
	// Seed cookieDescriptions from Cookie Manager (default + per-locale translations).
	$local_cookies = cookieshift_get_local_cookies();
	$locale_keys   = array_keys( $translations );
	if ( ! in_array( 'en', $locale_keys, true ) ) {
		$locale_keys[] = 'en';
	}
	foreach ( $locale_keys as $tr_code ) {
		$tr_key = function_exists( 'cookieshift_normalize_banner_locale' )
			? cookieshift_normalize_banner_locale( $tr_code )
			: strtolower( trim( (string) $tr_code ) );
		if ( '' === $tr_key ) {
			continue;
		}
		if ( ! isset( $translations[ $tr_key ] ) || ! is_array( $translations[ $tr_key ] ) ) {
			$translations[ $tr_key ] = array();
		}
		$cookie_descriptions = isset( $translations[ $tr_key ]['cookieDescriptions'] ) && is_array( $translations[ $tr_key ]['cookieDescriptions'] )
			? $translations[ $tr_key ]['cookieDescriptions']
			: array();
		foreach ( $local_cookies as $cookie_row ) {
			$desc_key = cookieshift_local_cookie_description_key( $cookie_row['name'], $cookie_row['domain'] );
			if ( '' === $desc_key ) {
				continue;
			}
			$purpose = trim( cookieshift_local_cookie_purpose_for_locale( $cookie_row, $tr_key ) );
			if ( '' !== $purpose ) {
				$cookie_descriptions[ $desc_key ] = $purpose;
			}
		}
		$translations[ $tr_key ]['cookieDescriptions'] = $cookie_descriptions;
	}

	$pcv = cookieshift_build_local_preference_center_view( $config );
	$vis = cookieshift_resolve_content_visibility( $config );

	// Ensure preferenceCenter carries contentVisibility for CMP/banner hide + consent gate.
	$pc_out = isset( $config['preferenceCenter'] ) && is_array( $config['preferenceCenter'] )
		? $config['preferenceCenter']
		: array();
	$pc_global_out = isset( $pc_out['global'] ) && is_array( $pc_out['global'] ) ? $pc_out['global'] : array();
	$pc_global_out['contentVisibility'] = $vis;
	$pc_out['global']                   = $pc_global_out;
	$pc_out['contentVisibility']        = $vis;

	$compliance_mode   = cookieshift_normalize_compliance_mode( isset( $config['complianceMode'] ) ? $config['complianceMode'] : 'GDPR' );
	$do_not_sell       = ! empty( $config['doNotSellEnabled'] );
	$strict_mode       = ! isset( $config['strictMode'] ) || ! empty( $config['strictMode'] );
	if ( 'GDPR' === $compliance_mode ) {
		$do_not_sell = false;
	} elseif ( 'CCPA' === $compliance_mode ) {
		$strict_mode = false;
	}
	$jurisdiction_profile = cookieshift_jurisdiction_profile_for_mode( $compliance_mode, $do_not_sell );

	$consent_policy_version = isset( $bs['consentPolicyVersion'] ) ? (int) $bs['consentPolicyVersion'] : 1;
	if ( $consent_policy_version < 1 ) {
		$consent_policy_version = 1;
	}

	// Keep bannerSettings.defaultLanguage in sync with ui.defaultLanguage (effective live locale).
	$effective_lang = isset( $ui['defaultLanguage'] ) ? (string) $ui['defaultLanguage'] : 'en';
	$bs['defaultLanguage'] = $effective_lang;

	return array(
		'siteId'                => $site_key,
		'configVersion'         => isset( $config['configVersion'] ) ? (int) $config['configVersion'] : 1,
		'consentPolicyVersion'  => $consent_policy_version,
		'consentExpirationDays' => isset( $config['consentExpirationDays'] ) ? (int) $config['consentExpirationDays'] : 30,
		'complianceMode'        => $compliance_mode,
		'activeLawId'           => $compliance_mode,
		'strictMode'            => $strict_mode,
		'doNotSellEnabled'      => $do_not_sell,
		'jurisdictionProfile'   => $jurisdiction_profile,
		'lawConfig'             => array(
			'law'          => $compliance_mode,
			'mode'         => isset( $jurisdiction_profile['engine'] ) ? (string) $jurisdiction_profile['engine'] : 'opt-in',
			'specialRules' => isset( $jurisdiction_profile['specialRules'] ) && is_array( $jurisdiction_profile['specialRules'] )
				? $jurisdiction_profile['specialRules']
				: array(),
		),
		'categories'            => cookieshift_local_category_slugs(),
		'contentVisibility'     => $vis,
		'bannerSettings'        => $bs,
		'translations'          => $translations,
		'integrations'          => isset( $config['integrations'] ) && is_array( $config['integrations'] ) ? $config['integrations'] : array(),
		'ui'                    => $ui,
		'legalLinks'            => isset( $config['legalLinks'] ) && is_array( $config['legalLinks'] )
			? $config['legalLinks']
			: array(
				'privacyPolicy' => array(
					'enabled' => ! empty( $bs['showPrivacyLink'] ),
					'url'     => isset( $bs['privacyLinkUrl'] ) ? (string) $bs['privacyLinkUrl'] : '',
					'label'   => 'Privacy',
					'pageId'  => isset( $bs['privacyPageId'] ) ? max( 0, (int) $bs['privacyPageId'] ) : 0,
				),
				'cookiePolicy'  => array(
					'enabled' => ! empty( $bs['showCookiePolicyLink'] ),
					'url'     => isset( $bs['cookiePolicyUrl'] ) ? (string) $bs['cookiePolicyUrl'] : '',
					'label'   => 'Cookie Policy',
				),
			),
		'preferenceCenterView'  => $pcv,
		'preferenceCenter'      => $pc_out,
		'scriptRules'           => cookieshift_build_local_script_rules(),
		'preferenceInventory'   => array(
			'disclosureEnabled'      => true,
			'maxCookiesPerService'   => 40,
			'maxServicesPerCategory' => 25,
			'maxTotalCookies'        => 220,
		),
	);
}

/**
 * Present local config in the same shape as the cloud banner-config editor response.
 *
 * @param array<string, mixed>|null $config Optional config.
 * @return array<string, mixed>
 */
function cookieshift_present_local_banner_config( $config = null ) {
	$config  = is_array( $config ) ? cookieshift_normalize_local_banner_config( $config ) : cookieshift_get_local_banner_config();
	$runtime = cookieshift_build_local_runtime_payload( $config );
	$view    = array(
		'success'               => true,
		'siteId'                => cookieshift_local_site_key(),
		'configVersion'         => isset( $config['configVersion'] ) ? (int) $config['configVersion'] : 1,
		'bannerSettings'        => $config['bannerSettings'],
		'translations'          => $config['translations'],
		'preferenceCenter'      => isset( $config['preferenceCenter'] ) && is_array( $config['preferenceCenter'] )
			? $config['preferenceCenter']
			: array(),
		'legalLinks'            => $config['legalLinks'],
		'complianceMode'        => $config['complianceMode'],
		'strictMode'            => $config['strictMode'],
		'doNotSellEnabled'      => $config['doNotSellEnabled'],
		'consentExpirationDays' => $config['consentExpirationDays'],
		'integrations'          => $config['integrations'],
		'preview'               => $runtime,
		'banner'                => $runtime,
		'config'                => null,
		'version'               => isset( $config['configVersion'] ) ? (int) $config['configVersion'] : 1,
		'local'                 => true,
	);
	$view['config'] = array(
		'success'               => true,
		'siteId'                => $view['siteId'],
		'configVersion'         => $view['configVersion'],
		'bannerSettings'        => $view['bannerSettings'],
		'translations'          => $view['translations'],
		'preferenceCenter'      => $view['preferenceCenter'],
		'legalLinks'            => $view['legalLinks'],
		'complianceMode'        => $view['complianceMode'],
		'strictMode'            => $view['strictMode'],
		'doNotSellEnabled'      => $view['doNotSellEnabled'],
		'consentExpirationDays' => $view['consentExpirationDays'],
		'integrations'          => $view['integrations'],
	);
	return $view;
}

/**
 * Editor payload suitable for POST to cloud wordpress banner-config.
 *
 * @param array<string, mixed>|null $config Optional.
 * @return array<string, mixed>
 */
function cookieshift_local_config_as_editor_payload( $config = null ) {
	$config = is_array( $config ) ? cookieshift_normalize_local_banner_config( $config ) : cookieshift_get_local_banner_config();
	return array(
		'bannerSettings'        => $config['bannerSettings'],
		'translations'          => $config['translations'],
		'preferenceCenter'      => isset( $config['preferenceCenter'] ) && is_array( $config['preferenceCenter'] )
			? $config['preferenceCenter']
			: array(),
		'legalLinks'            => $config['legalLinks'],
		'complianceMode'        => $config['complianceMode'],
		'strictMode'            => $config['strictMode'],
		'doNotSellEnabled'      => $config['doNotSellEnabled'],
		'consentExpirationDays' => $config['consentExpirationDays'],
		'integrations'          => $config['integrations'],
		'removedLocales'        => isset( $config['removedLocales'] ) ? $config['removedLocales'] : array(),
	);
}
