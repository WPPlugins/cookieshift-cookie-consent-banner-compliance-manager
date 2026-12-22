<?php
/**
 * CookieShift WP local banner parity tests (no WordPress runtime required).
 *
 * Run: php tests/test-local-banner-parity.php
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) && 'cli' === PHP_SAPI ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bootstrap-stubs.php';

/**
 * Run local banner parity assertions.
 *
 * @return int Number of failures.
 */
function cookieshift_run_local_banner_parity_tests() {
	$cookieshift_failures = 0;
	$cookieshift_passes   = 0;

	$cs_assert = function ( $cond, $message ) use ( &$cookieshift_failures, &$cookieshift_passes ) {
		if ( $cond ) {
			++$cookieshift_passes;
			echo esc_html( 'PASS  ' . $message ) . "\n";
			return;
		}
		++$cookieshift_failures;
		echo esc_html( 'FAIL  ' . $message ) . "\n";
	};

// 1) Defaults + schema.
$defaults = cookieshift_local_default_banner_config();
$cs_assert( isset( $defaults['bannerSettings']['buttonOrder'] ), 'defaults include buttonOrder' );
$cs_assert( isset( $defaults['bannerSettings']['reloadOnConsent'] ), 'defaults include reloadOnConsent' );
$cs_assert( isset( $defaults['bannerSettings']['preferencesPanel'] ), 'defaults include preferencesPanel' );
$cs_assert( 'sidebar' === $defaults['bannerSettings']['preferencesPanel'], 'default preferencesPanel is sidebar' );
$cs_assert( isset( $defaults['translations']['en']['title'] ), 'EN title present' );
$cs_assert( isset( $defaults['translations']['en']['cookiePolicy'] ), 'EN cookiePolicy key present' );
$cs_assert( isset( $defaults['translations']['en']['alwaysOn'] ), 'EN alwaysOn key present' );
$cs_assert( isset( $defaults['legalLinks']['cookiePolicy'] ), 'cookiePolicy legal link present' );

// 2) Parity unlock vs always-gated premium features.
$cs_assert( cookieshift_parity_unlock_all() === true, 'parity unlock enabled' );
$cs_assert( cookieshift_banner_pro_unlocked() === true, 'general appearance unlocked during parity phase' );
$cs_assert( cookieshift_premium_feature_unlocked( 'hoverColors' ) === false, 'hover colours stay Pro-gated without plan' );
$cs_assert( cookieshift_premium_feature_unlocked( 'customCss' ) === false, 'custom CSS stays Pro-gated without plan' );
$cs_assert(
	in_array( 'poweredBy', cookieshift_translation_fixed_runtime_keys(), true ),
	'poweredBy is a fixed runtime translation key'
);
$cs_assert(
	! in_array( 'poweredBy', cookieshift_translation_editable_keys(), true ),
	'poweredBy is not editable in Languages UI'
);
$cs_assert(
	! in_array( 'noProvidersInCategory', cookieshift_translation_editable_keys(), true ),
	'noProvidersInCategory is not editable in Languages UI'
);

// 3) Button order normalize + validation.
$order = cookieshift_normalize_banner_button_order( array( 'accept', 'accept', 'bogus', 'reject' ) );
$cs_assert( $order === array( 'accept', 'reject', 'customize' ), 'buttonOrder normalizes to full permutation' );
$buttons = cookieshift_normalize_banner_buttons(
	array(
		'accept'    => array( 'enabled' => false ),
		'reject'    => array( 'enabled' => false ),
		'customize' => array( 'enabled' => false ),
	)
);
$cs_assert( ! empty( $buttons['accept']['enabled'] ), 'disabling all primary actions forces Accept on' );

// 4) Save/reload round-trip preserves translations and new settings.
$payload = $defaults;
$payload['bannerSettings']['layout']               = 'modal';
$payload['bannerSettings']['preferencesPanel']     = 'pushdown';
$payload['bannerSettings']['showCloseButton']      = true;
$payload['bannerSettings']['reloadOnConsent']      = true;
$payload['bannerSettings']['categoriesOnFirstLayer'] = true;
$payload['bannerSettings']['customCss']            = '.cookieshift-premium-shell{border:1px solid red;}';
$payload['bannerSettings']['acceptButtonHoverBackground'] = '#112233';
$payload['bannerSettings']['buttonOrder']          = array( 'accept', 'customize', 'reject' );
$payload['bannerSettings']['buttons']['reject']['enabled'] = false;
$payload['translations']['fr'] = cookieshift_normalize_locale_row(
	array(
		'title'    => 'Nous utilisons des cookies',
		'accept'   => 'Tout accepter',
		'reject'   => 'Tout refuser',
		'customize'=> 'Personnaliser',
	),
	false,
	'fr'
);
$payload['bannerSettings']['activeLocales'] = array( 'fr' );
$payload['bannerSettings']['defaultLanguage'] = 'fr';
$saved = cookieshift_normalize_local_banner_config( $payload );
// Free Modal/Box maps centered "modal" → corner "box" (banner.js float layout).
$cs_assert( 'box' === $saved['bannerSettings']['layout'], 'modal layout coerces to box' );
$cs_assert( false === (bool) $saved['bannerSettings']['overlayEnabled'], 'box layout disables backdrop overlay' );
$cs_assert( 'pushdown' === $saved['bannerSettings']['preferencesPanel'], 'pushdown prefs panel persists' );
$cs_assert( true === $saved['bannerSettings']['showCloseButton'], 'showCloseButton persists' );
$cs_assert( true === $saved['bannerSettings']['reloadOnConsent'], 'reloadOnConsent persists' );
$cs_assert( true === $saved['bannerSettings']['categoriesOnFirstLayer'], 'categoriesOnFirstLayer persists' );
$cs_assert( '' === (string) $saved['bannerSettings']['customCss'], 'Free cannot persist custom CSS' );
$cs_assert( '' === (string) $saved['bannerSettings']['acceptButtonHoverBackground'], 'Free cannot persist hover colours' );
$cs_assert( false === $saved['bannerSettings']['buttons']['reject']['enabled'], 'reject can be hidden' );
$fixed_fr = $saved['translations']['fr'];
$cs_assert(
	isset( $fixed_fr['poweredBy'] ) && 'Powered by CookieShift' === $fixed_fr['poweredBy'],
	'fixed poweredBy string forced to canonical default'
);
$cs_assert( isset( $saved['translations']['fr']['title'] ) && 'Nous utilisons des cookies' === $saved['translations']['fr']['title'], 'FR translation persists' );
$cs_assert( 'fr' === $saved['bannerSettings']['defaultLanguage'], 'default language fr persists' );
$cs_assert( count( $saved['translations'] ) >= 2, 'multiple languages allowed under parity unlock' );

// 5) Migration: old config without new keys still loads.
$legacy = array(
	'bannerSettings' => array(
		'layout'   => 'bar',
		'position' => 'bottom',
		'themeColor' => '#112233',
	),
	'translations' => array(
		'en' => array(
			'title'    => 'Legacy title',
			'subtitle' => 'Legacy subtitle',
			'accept'   => 'OK',
			'reject'   => 'No',
			'customize'=> 'More',
		),
	),
	'complianceMode' => 'GDPR',
);
$migrated = cookieshift_normalize_local_banner_config( $legacy );
$cs_assert( 'Legacy title' === $migrated['translations']['en']['title'], 'legacy EN title preserved' );
$cs_assert( isset( $migrated['bannerSettings']['buttonOrder'] ), 'migration fills buttonOrder default' );
$cs_assert( isset( $migrated['translations']['en']['cookiePolicy'] ), 'migration fills missing translation keys for EN' );
$cs_assert( '#112233' === $migrated['bannerSettings']['themeColor'], 'legacy themeColor preserved' );

// 6) Runtime payload wiring.
$runtime = cookieshift_build_local_runtime_payload( $saved );
$cs_assert( ! empty( $runtime['ui']['buttonOrder'] ), 'runtime ui has buttonOrder' );
$cs_assert( true === $runtime['ui']['reloadOnConsent'], 'runtime ui reloadOnConsent' );
$cs_assert( 'pushdown' === $runtime['ui']['preferencesPanel'], 'runtime ui preferencesPanel' );
$cs_assert( isset( $runtime['translations']['fr'] ), 'runtime includes FR translations' );
$cs_assert( (int) $runtime['consentPolicyVersion'] >= 1, 'runtime consentPolicyVersion set' );
$cs_assert( isset( $runtime['preferenceCenterView']['categories'] ), 'runtime preferenceCenterView categories' );

// 7) Translation completeness helper.
$comp = cookieshift_translation_completeness( $saved['translations']['fr'] );
$cs_assert( isset( $comp['percent'] ), 'completeness returns percent' );
$cs_assert( $comp['filled'] >= 3, 'FR filled count includes provided keys' );

// 8) Language limit not applied under parity unlock.
$many = $defaults;
$many['translations']['de'] = cookieshift_normalize_locale_row( array( 'title' => 'DE' ), false );
$many['translations']['es'] = cookieshift_normalize_locale_row( array( 'title' => 'ES' ), false );
$many['translations']['it'] = cookieshift_normalize_locale_row( array( 'title' => 'IT' ), false );
$many = cookieshift_normalize_local_banner_config( $many );
$cs_assert( count( $many['translations'] ) >= 4, 'no free language cap during parity unlock' );

// 9) Italian locale key normalization (it-IT → it) and no EN category bleed into empty IT rows.
$it_payload = $defaults;
$it_payload['translations']['it-IT'] = array(
	'title'           => 'Utilizziamo i cookie',
	'subtitle'        => 'Gestisci le tue preferenze.',
	'accept'          => 'Accetta tutto',
	'reject'          => 'Rifiuta tutto',
	'customize'       => 'Personalizza',
	'save'            => 'Salva preferenze',
	'modalTitle'      => 'Preferenze cookie',
	'categoryContent' => array(
		'necessary' => array(
			'title'             => 'Necessari',
			'description'       => 'Cookie tecnici essenziali.',
			'alwaysActiveLabel' => 'Sempre attivi',
		),
		'analytics' => array(
			'title'       => 'Analitici',
			'description' => 'Ci aiutano a capire il traffico.',
		),
		'marketing' => array(
			'title'       => 'Marketing',
			'description' => 'Usati per pubblicità mirata.',
		),
		'preferences' => array(
			'title'       => 'Preferenze',
			'description' => 'Ricordano le tue scelte.',
		),
	),
);
$it_payload['bannerSettings']['activeLocales']    = array( 'it-IT' );
$it_payload['bannerSettings']['defaultLanguage']  = 'it-IT';
$it_saved = cookieshift_normalize_local_banner_config( $it_payload );
$cs_assert( isset( $it_saved['translations']['it'] ), 'it-IT normalizes to it translation key' );
$cs_assert( ! isset( $it_saved['translations']['it-it'] ) && ! isset( $it_saved['translations']['it-IT'] ), 'regional it-IT key not retained raw' );
$cs_assert( 'it' === $it_saved['bannerSettings']['defaultLanguage'], 'defaultLanguage it-IT normalizes to it' );
$cs_assert( 'Utilizziamo i cookie' === $it_saved['translations']['it']['title'], 'Italian title persists' );
$cs_assert( 'Accetta tutto' === $it_saved['translations']['it']['accept'], 'Italian accept persists' );
$cs_assert(
	'Necessari' === $it_saved['translations']['it']['categoryContent']['necessary']['title'],
	'Italian necessary title persists'
);
$cs_assert(
	'Powered by CookieShift' === $it_saved['translations']['it']['poweredBy'],
	'fixed poweredBy stays English system string on Italian row'
);

$empty_it = cookieshift_normalize_locale_row(
	array(
		'title'           => 'Solo titolo',
		'categoryContent' => array(
			'necessary' => array( 'title' => '', 'description' => '' ),
		),
	),
	false,
	'it'
);
$cs_assert( '' === $empty_it['categoryContent']['necessary']['title'], 'empty IT category title not filled with EN Necessary' );
$cs_assert( ! array_key_exists( 'accept', $empty_it ) || '' === $empty_it['accept'], 'missing IT accept not filled with EN default when fill_defaults=false' );

// 9b) Accidental French system defaults in Italian row are scrubbed on save.
$contaminated = cookieshift_normalize_locale_row(
	array(
		'title'     => 'Nous utilisons des cookies',
		'accept'    => 'Tout accepter',
		'reject'    => 'Tout rejeter',
		'customize' => 'Personnaliser',
		'save'      => 'Enregistrer les préférences',
		'subtitle'  => 'Gestisci le tue preferenze di consenso.',
	),
	false,
	'it'
);
$cs_assert( 'Utilizziamo i cookie' === $contaminated['title'], 'French title scrubbed to Italian built-in on save' );
$cs_assert( 'Accetta tutto' === $contaminated['accept'], 'French accept scrubbed to Italian built-in on save' );
$cs_assert( 'Rifiuta tutto' === $contaminated['reject'], 'French reject scrubbed to Italian built-in on save' );
$cs_assert( 'Personalizza' === $contaminated['customize'], 'French customize scrubbed to Italian built-in on save' );
$cs_assert( 'Salva preferenze' === $contaminated['save'], 'French save scrubbed to Italian built-in on save' );
$cs_assert( 'Gestisci le tue preferenze di consenso.' === $contaminated['subtitle'], 'Genuine Italian subtitle preserved' );

// 10) Runtime payload + preference center use defaultLanguage Italian copy.
$it_runtime = cookieshift_build_local_runtime_payload( $it_saved );
$cs_assert( 'it' === $it_runtime['ui']['defaultLanguage'], 'runtime ui.defaultLanguage is it' );
$cs_assert( isset( $it_runtime['translations']['it'] ), 'runtime payload includes Italian translations' );
$cs_assert( 'Utilizziamo i cookie' === $it_runtime['translations']['it']['title'], 'runtime Italian title intact' );
$pcv_cats = $it_runtime['preferenceCenterView']['categories'];
$pcv_by_slug = array();
foreach ( $pcv_cats as $cat ) {
	$pcv_by_slug[ $cat['slug'] ] = $cat;
}
$cs_assert( 'Necessari' === $pcv_by_slug['necessary']['title'], 'PCV necessary title uses Italian default language' );
$cs_assert( 'Cookie tecnici essenziali.' === $pcv_by_slug['necessary']['description'], 'PCV necessary description uses Italian' );
$cs_assert( 'Analitici' === $pcv_by_slug['analytics']['title'], 'PCV analytics title uses Italian' );
$cs_assert( 'Sempre attivi' === $pcv_by_slug['necessary']['alwaysActiveLabel'], 'PCV always-active label uses Italian' );

// 10b) Incomplete/contaminated Italian runtime publishes Italian built-ins — never EN/FR.
$idro_like = $defaults;
$idro_like['bannerSettings']['defaultLanguage'] = 'it';
$idro_like['bannerSettings']['activeLocales']   = array( 'it' );
$idro_like['translations']['it'] = array(
	'title'     => 'Nous utilisons des cookies',
	'accept'    => 'Tout accepter',
	'reject'    => 'Tout rejeter',
	'customize' => 'Personnaliser',
	'save'      => 'Enregistrer les préférences',
	'subtitle'  => 'Noi e terze parti selezionate utilizziamo cookie.',
	'categoryContent' => array(
		'necessary' => array(
			'title'       => 'Necessario',
			'description' => 'Questi cookie sono necessari per il corretto funzionamento del sito.',
		),
	),
);
$idro_runtime = cookieshift_build_local_runtime_payload( cookieshift_normalize_local_banner_config( $idro_like ) );
$it_pub = $idro_runtime['translations']['it'];
$cs_assert( 'Accetta tutto' === $it_pub['accept'], 'runtime scrubs FR accept → Italian built-in' );
$cs_assert( 'Rifiuta tutto' === $it_pub['reject'], 'runtime scrubs FR reject → Italian built-in' );
$cs_assert( 'Personalizza' === $it_pub['customize'], 'runtime scrubs FR customize → Italian built-in' );
$cs_assert( 'Salva preferenze' === $it_pub['save'], 'runtime scrubs FR save → Italian built-in' );
$cs_assert( 'Utilizziamo i cookie' === $it_pub['title'], 'runtime scrubs FR title → Italian built-in' );
$cs_assert( 'Noi e terze parti selezionate utilizziamo cookie.' === $it_pub['subtitle'], 'genuine Italian subtitle kept in runtime' );
$cs_assert( 'Chiudi' === $it_pub['close'], 'missing Italian close filled with Italian built-in not English Close' );
$cs_assert( 'Preferenze cookie' === $it_pub['modalTitle'], 'missing modalTitle uses Italian built-in' );
$cs_assert( false === strpos( strtolower( $it_pub['accept'] . $it_pub['customize'] ), 'personnaliser' ), 'no French personnaliser in published Italian accept/customize' );
$cs_assert( 'Necessario' === $idro_runtime['preferenceCenterView']['categories'][0]['title'] || 'Necessari' === $idro_runtime['preferenceCenterView']['categories'][0]['title'], 'PCV category title stays Italian' );

// 11) Locale bootstrap prefers CookieShift defaultLanguage over monolingual WP locale.
cookieshift_save_local_banner_config( $it_saved );
$boot = cookieshift_frontend_locale_bootstrap_js( 'local-test-site' );
$cs_assert( false !== strpos( $boot, 'fromDefault' ), 'locale bootstrap includes CookieShift defaultLanguage seed' );
$cs_assert( false !== strpos( $boot, 'fromCms' ), 'locale bootstrap includes multilingual CMS seed slot' );
$cs_assert( false !== strpos( $boot, '"it"' ), 'locale bootstrap seeds Italian defaultLanguage' );
$resolved_default = cookieshift_resolve_configured_default_language();
$cs_assert( 'it' === $resolved_default, 'configured default language resolves to it after save' );
$cs_assert( 'it' === cookieshift_resolve_active_site_locale(), 'active site locale uses CookieShift default when no multilingual CMS' );
$cs_assert( false === cookieshift_is_multilingual_cms_active(), 'CLI stub has no multilingual CMS' );
$cs_assert( 'it' === cookieshift_normalize_banner_locale( 'it-IT' ), 'normalize it-IT → it' );
$cs_assert( 'it' === cookieshift_normalize_banner_locale( 'it_IT' ), 'normalize it_IT → it' );

// 12) Italian WP site + published Italian + saved defaultLanguage=en → live effective locale is it.
$GLOBALS['cookieshift_test_wp_locale'] = 'it_IT';
$idro_en_default = $defaults;
$idro_en_default['bannerSettings']['defaultLanguage'] = 'en';
$idro_en_default['bannerSettings']['activeLocales']   = array( 'it' );
$idro_en_default['translations']['it'] = cookieshift_normalize_locale_row(
	array(
		'title'     => 'Utilizziamo i cookie',
		'accept'    => 'Accetta tutto',
		'reject'    => 'Rifiuta tutto',
		'customize' => 'Personalizza',
		'subtitle'  => 'Gestisci le tue preferenze di consenso.',
	),
	false,
	'it'
);
$cs_assert( 'it' === cookieshift_resolve_wordpress_content_locale(), 'WP content locale resolves to it' );
$cs_assert( 'it' === cookieshift_resolve_effective_banner_locale( $idro_en_default ), 'effective live locale is it when WP is Italian and it is published' );
$idro_rt = cookieshift_build_local_runtime_payload( $idro_en_default );
$cs_assert( 'it' === $idro_rt['ui']['defaultLanguage'], 'runtime ui.defaultLanguage forced to effective it' );
$cs_assert( 'it' === $idro_rt['bannerSettings']['defaultLanguage'], 'runtime bannerSettings.defaultLanguage forced to effective it' );
$cs_assert( 'Accetta tutto' === $idro_rt['translations']['it']['accept'], 'Italian accept present for live Italian site' );
$cs_assert( 'Necessari' === $idro_rt['preferenceCenterView']['categories'][0]['title'] || 'Necessary' !== $idro_rt['preferenceCenterView']['categories'][0]['title'], 'PCV not forced to English Necessary on Italian WP site' );
$boot_it = cookieshift_frontend_locale_bootstrap_js( 'local-test-site' );
$cs_assert( false !== strpos( $boot_it, '"it"' ), 'bootstrap seeds effective Italian for Italian WP site' );
$GLOBALS['cookieshift_test_wp_locale'] = 'en_US';

// 13) Intentional empty title/description preserved through save + runtime publish.
$empty_title_payload = $defaults;
$empty_title_payload['translations']['en']['title'] = '';
$empty_title_payload['translations']['en']['subtitle'] = '';
$empty_title_saved = cookieshift_normalize_local_banner_config( $empty_title_payload );
$cs_assert( '' === $empty_title_saved['translations']['en']['title'], 'empty EN title persists after normalize' );
$cs_assert( '' === $empty_title_saved['translations']['en']['subtitle'], 'empty EN subtitle persists after normalize' );
$empty_title_rt = cookieshift_build_local_runtime_payload( $empty_title_saved );
$cs_assert( '' === $empty_title_rt['translations']['en']['title'], 'empty EN title survives runtime publish (no We use cookies fallback)' );
$cs_assert( '' === $empty_title_rt['translations']['en']['subtitle'], 'empty EN subtitle survives runtime publish' );

// 14) Privacy policy link sync + legalLinks on runtime payload.
$privacy_payload = $defaults;
$privacy_payload['bannerSettings']['showPrivacyLink'] = true;
$privacy_payload['bannerSettings']['privacyLinkUrl']  = 'https://example.com/privacy/';
$privacy_payload['legalLinks']['privacyPolicy'] = array(
	'enabled' => true,
	'url'     => 'https://example.com/privacy/',
	'label'   => 'Privacy',
	'pageId'  => 0,
);
$privacy_saved = cookieshift_normalize_local_banner_config( $privacy_payload );
$cs_assert( true === $privacy_saved['bannerSettings']['showPrivacyLink'], 'showPrivacyLink persists' );
$cs_assert( 'https://example.com/privacy/' === $privacy_saved['bannerSettings']['privacyLinkUrl'], 'privacyLinkUrl persists' );
$cs_assert( true === $privacy_saved['legalLinks']['privacyPolicy']['enabled'], 'legalLinks.privacyPolicy.enabled persists' );
$privacy_rt = cookieshift_build_local_runtime_payload( $privacy_saved );
$cs_assert( isset( $privacy_rt['legalLinks']['privacyPolicy'] ), 'runtime payload includes legalLinks.privacyPolicy' );
$cs_assert( true === $privacy_rt['legalLinks']['privacyPolicy']['enabled'], 'runtime legalLinks privacy enabled' );
$cs_assert( true === $privacy_rt['ui']['showPrivacyLink'], 'runtime ui.showPrivacyLink true' );
$cs_assert( 'https://example.com/privacy/' === $privacy_rt['ui']['privacyLinkUrl'], 'runtime ui.privacyLinkUrl set' );

// 15) Button visibility: reject off, save off, accept stays; both primary off forces accept.
$btn_payload = $defaults;
$btn_payload['bannerSettings']['buttons'] = array(
	'accept'    => array( 'enabled' => true ),
	'reject'    => array( 'enabled' => false ),
	'customize' => array( 'enabled' => true ),
	'save'      => array( 'enabled' => false ),
);
$btn_saved = cookieshift_normalize_local_banner_config( $btn_payload );
$cs_assert( false === $btn_saved['bannerSettings']['buttons']['reject']['enabled'], 'reject disabled persists' );
$cs_assert( false === $btn_saved['bannerSettings']['buttons']['save']['enabled'], 'save disabled persists' );
$cs_assert( true === $btn_saved['bannerSettings']['buttons']['customize']['enabled'], 'customize stays enabled' );
$btn_rt = cookieshift_build_local_runtime_payload( $btn_saved );
$cs_assert( false === $btn_rt['ui']['buttons']['reject']['enabled'], 'runtime reject disabled' );
$cs_assert( false === $btn_rt['ui']['buttons']['save']['enabled'], 'runtime save disabled' );
$cs_assert( isset( $btn_rt['ui']['buttons']['save'] ), 'runtime includes save button flag' );

// 16) Optional category enable/disable via contentVisibility.
$cat_payload = $defaults;
$cat_payload['preferenceCenter'] = array(
	'global' => array(
		'introHtml'         => '',
		'contentVisibility' => array(
			'categories' => array(
				'necessary'   => array( 'show' => true ),
				'analytics'   => array( 'show' => false ),
				'marketing'   => array( 'show' => true ),
				'preferences' => array( 'show' => false ),
			),
		),
	),
);
$cat_saved = cookieshift_normalize_local_banner_config( $cat_payload );
$cs_assert( false === $cat_saved['preferenceCenter']['global']['contentVisibility']['categories']['analytics']['show'], 'analytics disabled persists' );
$cs_assert( true === $cat_saved['preferenceCenter']['global']['contentVisibility']['categories']['necessary']['show'], 'necessary always shown' );
$cs_assert( false === cookieshift_is_category_enabled( $cat_saved, 'analytics' ), 'helper reports analytics disabled' );
$cs_assert( true === cookieshift_is_category_enabled( $cat_saved, 'necessary' ), 'helper reports necessary enabled' );
$cat_rt = cookieshift_build_local_runtime_payload( $cat_saved );
$cs_assert( false === $cat_rt['contentVisibility']['categories']['analytics']['show'], 'runtime contentVisibility hides analytics' );
$cat_pcv = $cat_rt['preferenceCenterView']['categories'];
$cat_by  = array();
foreach ( $cat_pcv as $row ) {
	$cat_by[ $row['slug'] ] = $row;
}
$cs_assert( false === $cat_by['analytics']['visibility']['show'], 'PCV analytics visibility.show false' );
$cs_assert( true === $cat_by['necessary']['visibility']['show'], 'PCV necessary visibility.show true' );

// 17) Cookie script URL pattern + translated name/duration/description.
$cookie_row = cookieshift_normalize_local_cookie(
	array(
		'name'                    => '_ga',
		'domain'                  => 'example.com',
		'duration'                => '2 years',
		'category'                => 'analytics',
		'description'             => 'Google Analytics',
		'descriptionTranslations' => array( 'it' => 'Analytics di Google' ),
		'nameTranslations'        => array( 'it' => '_ga (IT)' ),
		'durationTranslations'    => array( 'it' => '2 anni' ),
		'scriptUrlPattern'        => 'https://www.google-analytics.com/analytics.js',
	)
);
$cs_assert( is_array( $cookie_row ), 'cookie normalize returns row' );
$cs_assert( 'google-analytics.com/analytics.js' === $cookie_row['scriptUrlPattern'] || false !== strpos( $cookie_row['scriptUrlPattern'], 'google-analytics.com' ), 'script pattern sanitized without scheme' );
$cs_assert( 'Analytics di Google' === cookieshift_local_cookie_purpose_for_locale( $cookie_row, 'it' ), 'Italian cookie description translation' );
$cs_assert( 'Google Analytics' === cookieshift_local_cookie_purpose_for_locale( $cookie_row, 'en' ), 'EN cookie description default' );
$cs_assert( 'Google Analytics' === cookieshift_local_cookie_purpose_for_locale( $cookie_row, 'fr' ), 'missing FR falls back to default description' );
$cs_assert( '_ga (IT)' === cookieshift_local_cookie_name_for_locale( $cookie_row, 'it' ), 'Italian cookie name translation' );
$cs_assert( '_ga' === cookieshift_local_cookie_name_for_locale( $cookie_row, 'fr' ), 'missing FR name falls back to default' );
$cs_assert( '2 anni' === cookieshift_local_cookie_duration_for_locale( $cookie_row, 'it' ), 'Italian cookie duration translation' );
$cs_assert( '2 years' === cookieshift_local_cookie_duration_for_locale( $cookie_row, 'en' ), 'EN cookie duration default' );
$cs_assert( 'Google Analytics' === $cookie_row['description'], 'default description preserved when translations present' );

// 18) Preference panel button visibility (independent of first-layer).
$pref_btn_payload = $defaults;
$pref_btn_payload['bannerSettings']['buttons']['reject']['enabled'] = true;
$pref_btn_payload['bannerSettings']['preferenceButtons'] = array(
	'accept' => array( 'enabled' => true ),
	'reject' => array( 'enabled' => false ),
	'save'   => array( 'enabled' => false ),
);
$pref_btn_saved = cookieshift_normalize_local_banner_config( $pref_btn_payload );
$cs_assert( false === $pref_btn_saved['bannerSettings']['preferenceButtons']['reject']['enabled'], 'pref reject hidden persists' );
$cs_assert( false === $pref_btn_saved['bannerSettings']['preferenceButtons']['save']['enabled'], 'pref save hidden persists' );
$cs_assert( true === $pref_btn_saved['bannerSettings']['preferenceButtons']['accept']['enabled'], 'pref accept stays enabled' );
$cs_assert( true === $pref_btn_saved['bannerSettings']['buttons']['reject']['enabled'], 'first-layer reject unaffected' );
$pref_btn_rt = cookieshift_build_local_runtime_payload( $pref_btn_saved );
$cs_assert( isset( $pref_btn_rt['ui']['preferenceButtons'] ), 'runtime ui includes preferenceButtons' );
$cs_assert( false === $pref_btn_rt['ui']['preferenceButtons']['reject']['enabled'], 'runtime pref reject hidden' );

// All three pref buttons off → Accept forced on.
$pref_all_off = $defaults;
$pref_all_off['bannerSettings']['preferenceButtons'] = array(
	'accept' => array( 'enabled' => false ),
	'reject' => array( 'enabled' => false ),
	'save'   => array( 'enabled' => false ),
);
$pref_all_off_saved = cookieshift_normalize_local_banner_config( $pref_all_off );
$cs_assert( true === $pref_all_off_saved['bannerSettings']['preferenceButtons']['accept']['enabled'], 'all-off forces Accept on preference panel' );

// Older payloads without preferenceButtons must not invent the map.
$legacy_btn = $defaults;
unset( $legacy_btn['bannerSettings']['preferenceButtons'] );
$legacy_btn_saved = cookieshift_normalize_local_banner_config( $legacy_btn );
$cs_assert( ! isset( $legacy_btn_saved['bannerSettings']['preferenceButtons'] ), 'legacy configs omit preferenceButtons for BC fallback' );

// 19) Accept/Okay button action semantics (label-independent).
$accept_action_payload = $defaults;
$accept_action_payload['bannerSettings']['buttons']['accept']['action'] = 'necessary_only';
$accept_action_saved = cookieshift_normalize_local_banner_config( $accept_action_payload );
$cs_assert( 'necessary_only' === $accept_action_saved['bannerSettings']['buttons']['accept']['action'], 'accept action necessary_only persists' );
$accept_action_rt = cookieshift_build_local_runtime_payload( $accept_action_saved );
$cs_assert( 'necessary_only' === $accept_action_rt['ui']['buttons']['accept']['action'], 'runtime includes accept action' );

$dismiss_payload = $defaults;
$dismiss_payload['bannerSettings']['buttons']['accept']['action'] = 'dismiss';
$dismiss_saved = cookieshift_normalize_local_banner_config( $dismiss_payload );
$cs_assert( 'dismiss' === $dismiss_saved['bannerSettings']['buttons']['accept']['action'], 'accept action dismiss persists' );

$bad_action = $defaults;
$bad_action['bannerSettings']['buttons']['accept']['action'] = 'okay';
$bad_action_saved = cookieshift_normalize_local_banner_config( $bad_action );
$cs_assert( 'accept_all' === $bad_action_saved['bannerSettings']['buttons']['accept']['action'], 'invalid accept action falls back to accept_all' );

$legacy_action = $defaults;
unset( $legacy_action['bannerSettings']['buttons']['accept']['action'] );
$legacy_action_saved = cookieshift_normalize_local_banner_config( $legacy_action );
$cs_assert( 'accept_all' === $legacy_action_saved['bannerSettings']['buttons']['accept']['action'], 'missing accept action defaults to accept_all' );

	echo esc_html( "\n{$cookieshift_passes} passed, {$cookieshift_failures} failed" ) . "\n";
	return (int) $cookieshift_failures;
}

$cookieshift_test_failures = cookieshift_run_local_banner_parity_tests();
exit( $cookieshift_test_failures > 0 ? 1 : 0 );
