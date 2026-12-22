<?php
/**
 * Pro appearance locks for the WordPress banner editor.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Development-phase unlock for most banner builder features.
 *
 * Hover colours and Custom CSS stay gated by real plan entitlement even when
 * this returns true (see cookieshift_premium_feature_unlocked()).
 *
 * @return bool
 */
function cookieshift_parity_unlock_all() {
	$unlocked = true;
	if ( function_exists( 'apply_filters' ) ) {
		/**
		 * Filter whether CookieYes-parity development unlocks most banner features.
		 *
		 * @param bool $unlocked Default true during the parity phase.
		 */
		$unlocked = (bool) apply_filters( 'cookieshift_parity_unlock_all', $unlocked );
	}
	return $unlocked;
}

/**
 * Locked appearance keys. Values marked Pro in the CookieShift banner editor.
 *
 * @return array<string, array<string, mixed>>
 */
function cookieshift_pro_option_map() {
	return array(
		'layout'                 => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'modal',
			'default' => 'bar',
		),
		'width'                  => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'custom',
			'default' => null,
		),
		'customCss'              => array(
			'feature' => 'customCss',
			'deny'    => 'nonempty',
			'default' => '',
		),
		'hoverColors'            => array(
			'feature' => 'hoverColors',
			'deny'    => 'nonempty',
			'default' => '',
		),
		'stickyPreferenceFooter' => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'true',
			'default' => false,
		),
		'showBadge'              => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'true',
			'default' => false,
		),
		'displayStyle'           => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'nonempty',
			'default' => '',
		),
	);
}

/**
 * Remember plan and feature flags from a connection or sync payload.
 *
 * @param mixed $json Response body.
 * @return void
 */
function cookieshift_capture_connection_entitlements( $json ) {
	if ( ! is_array( $json ) ) {
		return;
	}
	$rows = array( $json );
	foreach ( array( 'policy', 'subscription', 'entitlements', 'connection', 'module', 'plan' ) as $key ) {
		if ( isset( $json[ $key ] ) && is_array( $json[ $key ] ) ) {
			$rows[] = $json[ $key ];
		}
	}
	$plan     = '';
	$features = null;
	foreach ( $rows as $row ) {
		foreach ( array( 'plan', 'planKey', 'plan_key' ) as $plan_key ) {
			if ( isset( $row[ $plan_key ] ) && is_string( $row[ $plan_key ] ) && '' !== trim( $row[ $plan_key ] ) ) {
				$plan = sanitize_key( $row[ $plan_key ] );
			}
		}
		if ( isset( $row['features'] ) && is_array( $row['features'] ) ) {
			$features = $row['features'];
		}
	}
	if ( '' === $plan && null === $features ) {
		return;
	}
	$clean = array();
	if ( is_array( $features ) ) {
		foreach ( $features as $key => $value ) {
			$clean[ sanitize_key( (string) $key ) ] = (bool) $value;
		}
	}
	update_option(
		'cookieshift_plan_features',
		array(
			'plan'     => $plan,
			'features' => $clean,
		),
		false
	);
}

/**
 * Real Pro entitlement from stored plan/features (ignores parity unlock).
 *
 * @return bool
 */
function cookieshift_has_pro_entitlement() {
	$snap = get_option( 'cookieshift_plan_features', array() );
	if ( ! is_array( $snap ) ) {
		return false;
	}
	$features = isset( $snap['features'] ) && is_array( $snap['features'] ) ? $snap['features'] : array();
	if ( array_key_exists( 'bannerAppearancePro', $features ) ) {
		return ! empty( $features['bannerAppearancePro'] );
	}
	$plan = isset( $snap['plan'] ) ? sanitize_key( (string) $snap['plan'] ) : '';
	return in_array( $plan, array( 'pro', 'business', 'agency', 'enterprise' ), true );
}

/**
 * Whether a named premium feature is unlocked.
 *
 * customCss and hoverColors always require real Pro entitlement.
 * Other appearance features may be unlocked by the parity phase flag.
 *
 * @param string $feature Feature key (customCss|hoverColors|bannerAppearancePro|…).
 * @return bool
 */
function cookieshift_premium_feature_unlocked( $feature ) {
	$feature = sanitize_key( (string) $feature );
	$always_gated = array( 'customcss', 'hovercolors' );
	if ( in_array( $feature, $always_gated, true ) ) {
		return cookieshift_has_pro_entitlement();
	}
	if ( function_exists( 'cookieshift_parity_unlock_all' ) && cookieshift_parity_unlock_all() ) {
		return true;
	}
	return cookieshift_has_pro_entitlement();
}

/**
 * Whether general bannerAppearancePro controls are unlocked (layout modal, custom width, etc.).
 *
 * @return bool
 */
function cookieshift_banner_pro_unlocked() {
	return cookieshift_premium_feature_unlocked( 'bannerAppearancePro' );
}

/**
 * Whether a stored width is the Pro custom width control.
 *
 * @param mixed $width Width value.
 * @return bool
 */
function cookieshift_width_is_custom( $width ) {
	if ( null === $width || false === $width ) {
		return false;
	}
	$raw = strtolower( trim( (string) $width ) );
	if ( '' === $raw || 'auto' === $raw || '100%' === $raw ) {
		return false;
	}
	$px = (int) preg_replace( '/px$/', '', $raw );
	return ! in_array( $px, array( 480, 640, 800 ), true );
}

/**
 * Strip hover colour customisation (Free cannot set these).
 *
 * @param array<string, mixed> $settings Banner settings.
 * @return array<string, mixed>
 */
function cookieshift_clear_hover_color_settings( $settings ) {
	if ( ! is_array( $settings ) ) {
		return $settings;
	}
	foreach ( array(
		'acceptButtonHoverBackground',
		'rejectButtonHoverBackground',
		'customizeButtonHoverBackground',
	) as $key ) {
		$settings[ $key ] = '';
	}
	if ( isset( $settings['buttons'] ) && is_array( $settings['buttons'] ) ) {
		foreach ( array( 'accept', 'reject', 'customize' ) as $role ) {
			if ( isset( $settings['buttons'][ $role ] ) && is_array( $settings['buttons'][ $role ] ) ) {
				$settings['buttons'][ $role ]['hoverTextColor'] = '';
			}
		}
	}
	return $settings;
}

/**
 * Reset locked banner settings to their free defaults.
 *
 * @param array<string, mixed> $settings Banner settings.
 * @return array<string, mixed>
 */
function cookieshift_reset_locked_banner_settings( $settings ) {
	if ( ! is_array( $settings ) ) {
		return $settings;
	}
	$map = cookieshift_pro_option_map();

	// Always-gated premium features (even during parity unlock).
	if ( ! cookieshift_premium_feature_unlocked( 'customCss' ) ) {
		$settings['customCss'] = (string) $map['customCss']['default'];
	}
	if ( ! cookieshift_premium_feature_unlocked( 'hoverColors' ) ) {
		$settings = cookieshift_clear_hover_color_settings( $settings );
	}

	if ( cookieshift_banner_pro_unlocked() ) {
		return $settings;
	}

	if ( isset( $settings['layout'] ) ) {
		$layout_lock = strtolower( (string) $settings['layout'] );
		if ( 'modal' === $layout_lock || 'popup' === $layout_lock || 'box' === $layout_lock ) {
			$settings['layout'] = (string) $map['layout']['default'];
		}
	}
	if ( cookieshift_width_is_custom( $settings['width'] ?? null ) ) {
		$settings['width'] = $map['width']['default'];
	}
	if ( isset( $settings['displayStyle'] ) && '' !== trim( (string) $settings['displayStyle'] ) ) {
		$settings['displayStyle'] = (string) $map['displayStyle']['default'];
	}
	foreach ( array( 'stickyPreferenceFooter', 'showBadge' ) as $key ) {
		if ( ! empty( $settings[ $key ] ) ) {
			$settings[ $key ] = (bool) $map[ $key ]['default'];
		}
	}
	if ( isset( $settings['badge'] ) && is_array( $settings['badge'] ) ) {
		$settings['badge']['enabled'] = false;
	}
	return $settings;
}

/**
 * Apply locks to a banner-config request or response body.
 *
 * @param array<string, mixed> $body Payload.
 * @return array<string, mixed>
 */
function cookieshift_apply_pro_locks_to_config_body( $body ) {
	if ( ! is_array( $body ) ) {
		return $body;
	}
	if ( isset( $body['bannerSettings'] ) && is_array( $body['bannerSettings'] ) ) {
		$body['bannerSettings'] = cookieshift_reset_locked_banner_settings( $body['bannerSettings'] );
	}
	foreach ( array( 'config', 'preview' ) as $key ) {
		if ( isset( $body[ $key ] ) && is_array( $body[ $key ] ) && isset( $body[ $key ]['bannerSettings'] ) && is_array( $body[ $key ]['bannerSettings'] ) ) {
			$body[ $key ]['bannerSettings'] = cookieshift_reset_locked_banner_settings( $body[ $key ]['bannerSettings'] );
		}
	}
	if ( function_exists( 'cookieshift_enforce_free_language_limit' ) ) {
		$body = cookieshift_enforce_free_language_limit( $body );
	}
	return $body;
}

/**
 * Frontend guard: scrub Pro-only fields when locked.
 *
 * @return string
 */
function cookieshift_frontend_pro_lock_js() {
	$scrub_css   = ! cookieshift_premium_feature_unlocked( 'customCss' );
	$scrub_hover = ! cookieshift_premium_feature_unlocked( 'hoverColors' );
	$scrub_rest  = ! cookieshift_banner_pro_unlocked();
	if ( ! $scrub_css && ! $scrub_hover && ! $scrub_rest ) {
		return '';
	}
	$flags = wp_json_encode(
		array(
			'css'   => $scrub_css,
			'hover' => $scrub_hover,
			'rest'  => $scrub_rest,
		)
	);
	if ( false === $flags ) {
		$flags = '{"css":true,"hover":true,"rest":true}';
	}
	return '(function(){var F=' . $flags . ';var presets=[480,640,800];function customWidth(w){if(w==null||w===false)return false;var raw=String(w).trim().toLowerCase();if(!raw||raw==="auto"||raw==="100%")return false;var px=parseInt(raw.replace(/px$/,""),10);return presets.indexOf(px)===-1;}function scrub(bs){if(!bs||typeof bs!=="object")return;if(F.rest){var layout=String(bs.layout||"").toLowerCase();if(layout==="modal"||layout==="popup"||layout==="box")bs.layout="bar";if(customWidth(bs.width))bs.width=null;if(bs.displayStyle)bs.displayStyle="";if(bs.stickyPreferenceFooter)bs.stickyPreferenceFooter=false;if(bs.showBadge)bs.showBadge=false;if(bs.badge&&typeof bs.badge==="object")bs.badge.enabled=false;}if(F.css)bs.customCss="";if(F.hover){bs.acceptButtonHoverBackground="";bs.rejectButtonHoverBackground="";bs.customizeButtonHoverBackground="";if(bs.buttons&&typeof bs.buttons==="object"){["accept","reject","customize"].forEach(function(r){if(bs.buttons[r]&&typeof bs.buttons[r]==="object")bs.buttons[r].hoverTextColor="";});}}}function walk(node,depth){if(!node||typeof node!=="object"||depth>5)return;scrub(node.bannerSettings);scrub(node.ui);["config","preview","runtimePayload","banner"].forEach(function(key){if(node[key])walk(node[key],depth+1);});}var orig=window.fetch;if(typeof orig!=="function")return;window.fetch=function(input,init){var url=typeof input==="string"?input:(input&&input.url)||"";return orig.apply(this,arguments).then(function(res){if(String(url).indexOf("/api/config")===-1)return res;return res.clone().json().then(function(data){walk(data,0);return new Response(JSON.stringify(data),{status:res.status,statusText:res.statusText,headers:{"Content-Type":"application/json"}});},function(){return res;});});};})();';
}
