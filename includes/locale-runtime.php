<?php
/**
 * CookieShift locale normalization and frontend bootstrap helpers.
 *
 * Shared by the main plugin bootstrap and offline unit tests so Italian (and other)
 * defaultLanguage selections resolve identically in admin, preview, and live banner.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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
 * Whether a multilingual CMS plugin is actively providing a page language.
 * Used so monolingual WP installs do not override CookieShift defaultLanguage with get_locale().
 *
 * @return bool
 */
function cookieshift_is_multilingual_cms_active() {
	if ( function_exists( 'pll_current_language' ) ) {
		$pll = pll_current_language( 'slug' );
		if ( is_string( $pll ) && '' !== $pll ) {
			return true;
		}
	}
	$wpml = apply_filters( 'wpml_current_language', null );
	if ( is_string( $wpml ) && '' !== $wpml && 'all' !== $wpml ) {
		return true;
	}
	if ( defined( 'ICL_LANGUAGE_CODE' ) ) {
		$icl = ICL_LANGUAGE_CODE;
		if ( is_string( $icl ) && '' !== $icl && 'all' !== $icl ) {
			return true;
		}
	}
	return (bool) apply_filters( 'cookieshift_is_multilingual_cms_active', false );
}

/**
 * Resolve multilingual CMS page language (Polylang / WPML only).
 * Does not fall back to get_locale() — that overrode CookieShift defaultLanguage on EN WP sites.
 *
 * @return string Normalized locale code (e.g. fr), or empty when no multilingual CMS language.
 */
function cookieshift_resolve_multilingual_cms_locale() {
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
	return cookieshift_normalize_banner_locale( $raw );
}

/**
 * Resolve the active WordPress/site language for CookieShift banner content.
 * Prefers Polylang / WPML when present, otherwise CookieShift defaultLanguage, else WP locale.
 *
 * @return string Normalized locale code (e.g. fr), or empty to keep CookieShift defaults.
 */
function cookieshift_resolve_active_site_locale() {
	$cms_locale = cookieshift_resolve_multilingual_cms_locale();
	if ( '' !== $cms_locale ) {
		/**
		 * Filter the active site locale seeded into CookieShift's locale override.
		 *
		 * @param string $normalized Normalized banner locale (e.g. fr).
		 * @param string $raw        Raw detected locale/language code.
		 */
		return (string) apply_filters( 'cookieshift_active_site_locale', $cms_locale, $cms_locale );
	}

	$default = '';
	if ( function_exists( 'cookieshift_get_local_banner_config' ) ) {
		$config  = cookieshift_get_local_banner_config();
		$bs      = isset( $config['bannerSettings'] ) && is_array( $config['bannerSettings'] ) ? $config['bannerSettings'] : array();
		$default = isset( $bs['defaultLanguage'] ) ? cookieshift_normalize_banner_locale( $bs['defaultLanguage'] ) : '';
	}
	if ( '' !== $default ) {
		/**
		 * Filter the active site locale seeded into CookieShift's locale override.
		 *
		 * @param string $normalized Normalized banner locale (e.g. fr).
		 * @param string $raw        Raw detected locale/language code.
		 */
		return (string) apply_filters( 'cookieshift_active_site_locale', $default, $default );
	}

	$raw        = function_exists( 'determine_locale' ) ? determine_locale() : ( function_exists( 'get_locale' ) ? get_locale() : 'en_US' );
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
 * CookieShift defaultLanguage from the published local (or connected) banner config.
 *
 * @param array<string, mixed>|null $config Optional config.
 * @return string Normalized locale (e.g. it) or empty.
 */
function cookieshift_resolve_configured_default_language( $config = null ) {
	if ( null === $config ) {
		if ( ! function_exists( 'cookieshift_get_local_banner_config' ) ) {
			return '';
		}
		$config = cookieshift_get_local_banner_config();
	}
	if ( ! is_array( $config ) ) {
		return '';
	}
	$bs   = isset( $config['bannerSettings'] ) && is_array( $config['bannerSettings'] ) ? $config['bannerSettings'] : array();
	$code = isset( $bs['defaultLanguage'] ) ? cookieshift_normalize_banner_locale( $bs['defaultLanguage'] ) : '';
	if ( '' === $code || 'auto' === $code || 'default' === $code ) {
		return '';
	}
	return $code;
}

/**
 * WordPress content language (site locale), normalized to a CookieShift banner code.
 *
 * @return string e.g. it, or empty.
 */
function cookieshift_resolve_wordpress_content_locale() {
	$raw = '';
	if ( function_exists( 'determine_locale' ) ) {
		$raw = determine_locale();
	} elseif ( function_exists( 'get_locale' ) ) {
		$raw = get_locale();
	}
	return cookieshift_normalize_banner_locale( $raw );
}

/**
 * Whether a locale is published in the banner config (translations or activeLocales).
 *
 * @param array<string, mixed> $config Local banner config.
 * @param string               $locale Normalized locale.
 * @return bool
 */
function cookieshift_locale_is_published( $config, $locale ) {
	$locale = cookieshift_normalize_banner_locale( $locale );
	if ( '' === $locale ) {
		return false;
	}
	if ( 'en' === $locale ) {
		return true;
	}
	$tr = isset( $config['translations'] ) && is_array( $config['translations'] ) ? $config['translations'] : array();
	if ( isset( $tr[ $locale ] ) && is_array( $tr[ $locale ] ) ) {
		return true;
	}
	$bs     = isset( $config['bannerSettings'] ) && is_array( $config['bannerSettings'] ) ? $config['bannerSettings'] : array();
	$active = isset( $bs['activeLocales'] ) && is_array( $bs['activeLocales'] ) ? $bs['activeLocales'] : array();
	foreach ( $active as $code ) {
		if ( cookieshift_normalize_banner_locale( $code ) === $locale ) {
			return true;
		}
	}
	return false;
}

/**
 * Effective visitor banner language for the live WordPress front end.
 *
 * Priority:
 * 1. Multilingual CMS page language (Polylang / WPML) when that locale is published
 * 2. WordPress site content language when that locale is published (monolingual IT site → Italian)
 * 3. CookieShift defaultLanguage
 * 4. English
 *
 * This keeps an Italian WordPress site from serving English just because install default
 * left defaultLanguage=en while Italian translations are enabled.
 *
 * @param array<string, mixed>|null $config Optional config.
 * @return string Normalized locale.
 */
function cookieshift_resolve_effective_banner_locale( $config = null ) {
	if ( null === $config ) {
		$config = function_exists( 'cookieshift_get_local_banner_config' ) ? cookieshift_get_local_banner_config() : array();
	}
	if ( ! is_array( $config ) ) {
		$config = array();
	}

	$cms = cookieshift_resolve_multilingual_cms_locale();
	if ( '' !== $cms && cookieshift_locale_is_published( $config, $cms ) ) {
		return $cms;
	}

	$wp = cookieshift_resolve_wordpress_content_locale();
	// Monolingual non-English WordPress sites (e.g. it-IT) must serve that language when published,
	// even if install left defaultLanguage=en. Do not let WP English override an explicit non-EN default.
	if ( '' !== $wp && 'en' !== $wp && cookieshift_locale_is_published( $config, $wp ) ) {
		return $wp;
	}

	$default = cookieshift_resolve_configured_default_language( $config );
	if ( '' !== $default && cookieshift_locale_is_published( $config, $default ) ) {
		return $default;
	}

	if ( '' !== $wp && cookieshift_locale_is_published( $config, $wp ) ) {
		return $wp;
	}

	return 'en';
}

/**
 * Inline JS that seeds cmp.js's existing locale override (localStorage key cookieshift:locale:{siteId}).
 *
 * Priority (live WordPress front end):
 * 1. Client-side site translators
 * 2. CookieShift user language-switcher choice
 * 3. Effective banner locale (WP site language when published, else defaultLanguage)
 * 4. Multilingual CMS page language
 * 5. html[lang]
 *
 * @param string $site_id CookieShift site id.
 * @return string
 */
function cookieshift_frontend_locale_bootstrap_js( $site_id ) {
	$site_id = trim( (string) $site_id );
	if ( '' === $site_id ) {
		return '';
	}
	$config     = function_exists( 'cookieshift_get_local_banner_config' ) ? cookieshift_get_local_banner_config() : array();
	$cms_locale = cookieshift_resolve_multilingual_cms_locale();
	$effective  = cookieshift_resolve_effective_banner_locale( $config );
	$site_js    = function_exists( 'wp_json_encode' ) ? wp_json_encode( $site_id ) : json_encode( $site_id );
	$cms_js     = function_exists( 'wp_json_encode' ) ? wp_json_encode( $cms_locale ) : json_encode( $cms_locale );
	$def_js     = function_exists( 'wp_json_encode' ) ? wp_json_encode( $effective ) : json_encode( $effective );
	if ( false === $site_js || false === $cms_js || false === $def_js ) {
		return '';
	}
	// Keep compact: this string is inlined before cmp.js on every front-end page.
	// fromDefault carries the effective live locale (WP site language when published).
	return '(function(){var siteId=' . $site_js . ';var fromCms=' . $cms_js . ';var fromDefault=' . $def_js . ';function norm(raw){var s=String(raw||"").trim().toLowerCase().replace(/_/g,"-");if(!s||s==="auto"||s==="default")return"";var regional=["zh-tw","pt-br","es-mx","es-ar","fr-ca"];if(regional.indexOf(s)>=0)return s;if(/^[a-z]{2}$/.test(s))return s;var b=s.split("-")[0];return /^[a-z]{2}$/.test(b)?b:"";}function readTranslatorLocale(){try{var parts=String(document.cookie||"").split(";");for(var i=0;i<parts.length;i++){var p=parts[i].replace(/^\\s+/,"");var eq=p.indexOf("=");if(eq<0)continue;var name=p.slice(0,eq);var val=p.slice(eq+1);if(/translator-dropdown/i.test(name)&&/-to$/i.test(name)){var c=norm(decodeURIComponent(val));if(c)return c;}}}catch(e){}return"";}function readUserLocale(){try{return norm(localStorage.getItem("cookieshift:locale:user:"+siteId)||"");}catch(e){return"";}}function apply(code,refresh){code=norm(code);if(!siteId||!code)return;try{var key="cookieshift:locale:"+siteId;var prev="";try{prev=String(localStorage.getItem(key)||"");}catch(e0){}localStorage.setItem(key,code);if(refresh&&prev!==code&&window.CookieShift&&typeof window.CookieShift.refreshConfig==="function"){try{window.CookieShift.refreshConfig();}catch(e1){}}}catch(e2){}}var userSel=readUserLocale();var code=readTranslatorLocale()||userSel||norm(fromDefault)||norm(fromCms);if(!code){try{code=norm(document.documentElement&&document.documentElement.lang);}catch(e3){code="";}}if(code)apply(code,false);function fromTranslatorUi(el){try{for(var d=0;el&&d<6;d++,el=el.parentElement){var cls=el.className?String(el.className):"";var m=cls.match(/translator-dropdown-language-([a-z]{2}(?:-[a-z]{2})?)/i);if(m)return norm(m[1]);var cur=cls.match(/translator-dropdown-current-language/i);if(cur){var t=String(el.textContent||"").trim().toLowerCase();var map={english:"en",italian:"it",french:"fr",german:"de",spanish:"es",russian:"ru",arabic:"ar"};if(map[t])return map[t];var c2=norm(t);if(c2)return c2;}}}catch(e4){}return"";}document.addEventListener("click",function(ev){var picked=fromTranslatorUi(ev.target);if(picked){apply(picked,true);setTimeout(function(){var c=readTranslatorLocale();if(c)apply(c,true);},50);setTimeout(function(){var c=readTranslatorLocale();if(c)apply(c,true);},400);}},true);function watchTranslator(){try{var node=document.querySelector(".translator-dropdown-current-language");if(!node||typeof MutationObserver==="undefined")return;var last=readTranslatorLocale()||String(node.textContent||"");var mo=new MutationObserver(function(){var c=readTranslatorLocale()||fromTranslatorUi(node);if(c&&c!==last){last=c;apply(c,true);}});mo.observe(node,{childList:true,characterData:true,subtree:true});}catch(e5){}}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",watchTranslator);else watchTranslator();})();';
}
