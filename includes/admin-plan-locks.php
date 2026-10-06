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
 * Locked appearance keys. Values marked Pro in the CookieShift banner editor.
 *
 * @return array<string, array<string, mixed>>
 */
function cookieshift_pro_option_map() {
	return array(
		'layout'                  => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'modal',
			'default' => 'bar',
		),
		'width'                   => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'custom',
			'default' => null,
		),
		'customCss'               => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'nonempty',
			'default' => '',
		),
		'stickyPreferenceFooter'  => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'true',
			'default' => false,
		),
		'showBadge'               => array(
			'feature' => 'bannerAppearancePro',
			'deny'    => 'true',
			'default' => false,
		),
		'displayStyle'            => array(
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
 * Whether bannerAppearancePro is included for this connection.
 *
 * @return bool
 */
function cookieshift_banner_pro_unlocked() {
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
 * Reset locked banner settings to their free defaults.
 *
 * @param array<string, mixed> $settings Banner settings.
 * @return array<string, mixed>
 */
function cookieshift_reset_locked_banner_settings( $settings ) {
	if ( cookieshift_banner_pro_unlocked() || ! is_array( $settings ) ) {
		return $settings;
	}
	$map = cookieshift_pro_option_map();
	if ( isset( $settings['layout'] ) && 'modal' === strtolower( (string) $settings['layout'] ) ) {
		$settings['layout'] = (string) $map['layout']['default'];
	}
	if ( cookieshift_width_is_custom( $settings['width'] ?? null ) ) {
		$settings['width'] = $map['width']['default'];
	}
	foreach ( array( 'customCss', 'displayStyle' ) as $key ) {
		if ( isset( $settings[ $key ] ) && '' !== trim( (string) $settings[ $key ] ) ) {
			$settings[ $key ] = (string) $map[ $key ]['default'];
		}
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
	if ( cookieshift_banner_pro_unlocked() || ! is_array( $body ) ) {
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
	return $body;
}

/**
 * Frontend guard: Modal layout falls back to Bar when Pro is locked.
 *
 * @return string
 */
function cookieshift_frontend_pro_lock_js() {
	if ( cookieshift_banner_pro_unlocked() ) {
		return '';
	}
	return '(function(){var presets=[480,640,800];function customWidth(w){if(w==null||w===false)return false;var raw=String(w).trim().toLowerCase();if(!raw||raw==="auto"||raw==="100%")return false;var px=parseInt(raw.replace(/px$/,""),10);return presets.indexOf(px)===-1;}function scrub(bs){if(!bs||typeof bs!=="object")return;if(String(bs.layout||"").toLowerCase()==="modal")bs.layout="bar";if(customWidth(bs.width))bs.width=null;if(bs.customCss)bs.customCss="";if(bs.displayStyle)bs.displayStyle="";if(bs.stickyPreferenceFooter)bs.stickyPreferenceFooter=false;if(bs.showBadge)bs.showBadge=false;if(bs.badge&&typeof bs.badge==="object")bs.badge.enabled=false;}function walk(node,depth){if(!node||typeof node!=="object"||depth>5)return;scrub(node.bannerSettings);scrub(node.ui);["config","preview","runtimePayload","banner"].forEach(function(key){if(node[key])walk(node[key],depth+1);});}var orig=window.fetch;if(typeof orig!=="function")return;window.fetch=function(input,init){var url=typeof input==="string"?input:(input&&input.url)||"";return orig.apply(this,arguments).then(function(res){if(String(url).indexOf("/api/config")===-1)return res;return res.clone().json().then(function(data){walk(data,0);return new Response(JSON.stringify(data),{status:res.status,statusText:res.statusText,headers:{"Content-Type":"application/json"}});},function(){return res;});});};})();';
}
