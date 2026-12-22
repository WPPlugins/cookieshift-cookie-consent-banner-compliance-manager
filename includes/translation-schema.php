<?php
/**
 * Centralized translation schema for CookieShift WordPress banner builder.
 *
 * Keys align with hosted banner.js / bannerTranslationDefaults so admin, preview,
 * saved config, and frontend runtime share one vocabulary.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixed runtime/system strings — never exposed in the translation editor.
 * Hosted banner.js supplies these; merchants must not edit them.
 *
 * @return string[]
 */
function cookieshift_translation_fixed_runtime_keys() {
	return array(
		'poweredBy',
		'noProvidersInCategory',
	);
}

/**
 * Flat translation string keys (per locale), excluding categoryContent.
 * Includes fixed runtime keys for defaults/runtime merge only.
 *
 * @return string[]
 */
function cookieshift_translation_flat_keys() {
	return array(
		// First-layer banner.
		'title',
		'subtitle',
		'generalBannerDescription',
		'accept',
		'reject',
		'customize',
		'save',
		'close',
		'revisit',
		'cookiePolicy',
		'manage',
		'later',
		'language',
		'back',
		// Preference center / categories.
		'alwaysOn',
		'showMore',
		'showLess',
		'modalTitle',
		'badgeVendorsLabel',
		'badgeCookiesLabel',
		'cookieColName',
		'cookieColType',
		'cookieColStorage',
		'cookieColDuration',
		'cookieColPurpose',
		'cookieColSource',
		'cookieColDomain',
		'linkPrivacy',
		'linkWebsite',
		'thisWebsite',
		'poweredBy',
		'noProvidersInCategory',
		'noCookiesForProvider',
		'consentDetails',
		'consentId',
		'consentDate',
		'copy',
		'copied',
		'copyFailed',
		'withdrawConsent',
		// Privacy rights / CCPA.
		'doNotSell',
		'doNotShare',
		'limitSensitive',
		'privacyRightsHeading',
		'privacyRightsIntro',
		'saleOfPersonalInfo',
		'saleOfPersonalInfoHelp',
		'targetedAds',
		'targetedAdsHelp',
		'profiling',
		'profilingHelp',
		'doNotSellHelp',
		'doNotShareHelp',
		'limitSensitiveHelp',
		'privacyOptOutActive',
		'privacyOptOutInactive',
		'optOutInstructions',
		'confirmPrivacyChoices',
		// Category short labels (fallback when categoryContent missing).
		'necessary',
		'analytics',
		'marketing',
		'preferences',
	);
}

/**
 * Keys editable in the Languages / Content admin UI (excludes fixed runtime strings).
 *
 * @return string[]
 */
function cookieshift_translation_editable_keys() {
	$fixed = array_fill_keys( cookieshift_translation_fixed_runtime_keys(), true );
	$out   = array();
	foreach ( cookieshift_translation_flat_keys() as $key ) {
		if ( isset( $fixed[ $key ] ) ) {
			continue;
		}
		$out[] = $key;
	}
	return $out;
}

/**
 * Admin editor sections for Languages / Content organization.
 *
 * @return array<string, array{label: string, keys: string[]}>
 */
function cookieshift_translation_admin_sections() {
	return array(
		'banner_buttons' => array(
			'label' => 'Banner copy',
			'keys'  => array(
				'title',
				'subtitle',
				'accept',
				'reject',
				'customize',
				'save',
				'close',
				'showMore',
				'showLess',
				'revisit',
				'cookiePolicy',
				'language',
				'later',
				'manage',
				'back',
			),
		),
		'preference'     => array(
			'label' => 'Preference Center Copy',
			'keys'  => array(
				'modalTitle',
				'alwaysOn',
				'badgeVendorsLabel',
				'badgeCookiesLabel',
				'withdrawConsent',
			),
		),
		'cookie_table'   => array(
			'label' => 'Cookie and Provider Details',
			'keys'  => array(
				'cookieColName',
				'cookieColType',
				'cookieColStorage',
				'cookieColDuration',
				'cookieColPurpose',
				'cookieColSource',
				'cookieColDomain',
				'noCookiesForProvider',
			),
		),
		'privacy'        => array(
			'label' => 'Privacy and Policy Links',
			'keys'  => array(
				'linkPrivacy',
				'linkWebsite',
				'thisWebsite',
				'doNotSell',
				'doNotShare',
				'privacyRightsHeading',
				'privacyRightsIntro',
				'optOutInstructions',
				'confirmPrivacyChoices',
			),
		),
		'accessibility'  => array(
			'label' => 'Accessibility Messages',
			'keys'  => array(
				'consentDetails',
				'consentId',
				'consentDate',
				'copy',
				'copied',
				'copyFailed',
				'privacyOptOutActive',
				'privacyOptOutInactive',
			),
		),
	);
}

/**
 * Allow safe rich HTML in banner description / long copy fields.
 *
 * @param mixed $html Raw HTML.
 * @return string
 */
function cookieshift_sanitize_banner_html( $html ) {
	$raw = is_string( $html ) ? $html : '';
	if ( '' === trim( $raw ) ) {
		return '';
	}
	if ( function_exists( 'wp_kses_post' ) ) {
		$clean = wp_kses_post( $raw );
	} elseif ( function_exists( 'wp_kses' ) ) {
		$clean = wp_kses(
			$raw,
			array(
				'p'          => array(),
				'br'         => array(),
				'a'          => array( 'href' => true, 'title' => true, 'rel' => true, 'target' => true ),
				'strong'     => array(),
				'b'          => array(),
				'em'         => array(),
				'i'          => array(),
				'ul'         => array(),
				'ol'         => array(),
				'li'         => array(),
				'blockquote' => array(),
				'span'       => array(),
			)
		);
	} else {
		$clean = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $raw ) : preg_replace( '/<[^>]+>/', '', $raw );
	}
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $clean, 0, 5000 );
	}
	return substr( $clean, 0, 5000 );
}

/**
 * Default English strings for every schema key.
 *
 * @return array<string, string>
 */
function cookieshift_translation_default_en_flat() {
	return array(
		'title'                   => 'We use cookies',
		'subtitle'                => 'Manage your consent preferences.',
		'generalBannerDescription' => '',
		'accept'                  => 'Accept All',
		'reject'                  => 'Reject All',
		'customize'               => 'Customize',
		'save'                    => 'Save preferences',
		'close'                   => 'Close',
		'revisit'                 => 'Privacy',
		'cookiePolicy'            => 'Cookie Policy',
		'manage'                  => 'Manage preferences',
		'later'                   => 'Later',
		'language'                => 'Language',
		'back'                    => 'Back',
		'alwaysOn'                => 'Always active',
		'showMore'                => 'Show more',
		'showLess'                => 'Show less',
		'modalTitle'              => 'Cookie preferences',
		'badgeVendorsLabel'       => 'Providers',
		'badgeCookiesLabel'       => 'Cookies',
		'cookieColName'           => 'Cookie',
		'cookieColType'           => 'Type',
		'cookieColStorage'        => 'Storage',
		'cookieColDuration'       => 'Duration',
		'cookieColPurpose'        => "What it's for",
		'cookieColSource'         => 'Source',
		'cookieColDomain'         => 'Domain',
		'linkPrivacy'             => 'Privacy',
		'linkWebsite'             => 'Website',
		'thisWebsite'             => 'This website',
		'poweredBy'               => 'Powered by CookieShift',
		'noProvidersInCategory'   => 'No providers are listed for this category in the current scan.',
		'noCookiesForProvider'    => 'No cookies listed for this provider.',
		'consentDetails'          => 'Consent Details',
		'consentId'               => 'Consent ID',
		'consentDate'             => 'Consent Date',
		'copy'                    => 'Copy',
		'copied'                  => 'Copied',
		'copyFailed'              => 'Copy failed',
		'withdrawConsent'         => 'Change your consent preferences',
		'doNotSell'               => 'Do Not Sell My Personal Information',
		'doNotShare'              => 'Do Not Share My Personal Information',
		'limitSensitive'          => 'Limit Use of Sensitive Personal Information',
		'privacyRightsHeading'    => 'Your privacy rights',
		'privacyRightsIntro'      => '',
		'saleOfPersonalInfo'      => 'Sale of personal information',
		'saleOfPersonalInfoHelp'  => 'Record that you do not want your personal information sold.',
		'targetedAds'             => 'Opt out of targeted advertising',
		'targetedAdsHelp'         => 'Opt out of targeted advertising.',
		'profiling'               => 'Opt out of profiling',
		'profilingHelp'           => 'Opt out of profiling in furtherance of decisions that produce legal or similarly significant effects.',
		'doNotSellHelp'           => 'Opt out of the sale of personal information.',
		'doNotShareHelp'          => 'Opt out of sharing personal information for cross-context behavioral advertising.',
		'limitSensitiveHelp'      => 'Limit use and disclosure of sensitive personal information.',
		'privacyOptOutActive'     => 'Opt-out status: active',
		'privacyOptOutInactive'   => 'Opt-out status: not requested',
		'optOutInstructions'      => 'You can opt out of the sale or sharing of personal information and manage cookie preferences.',
		'confirmPrivacyChoices'   => 'Save privacy choices',
		'necessary'               => 'Necessary',
		'analytics'               => 'Analytics',
		'marketing'               => 'Marketing',
		'preferences'             => 'Preferences',
	);
}

/**
 * Built-in Italian defaults for visitor-facing strings.
 * Used when locale is `it` and a merchant field is missing — never fall back to EN/FR.
 *
 * @return array<string, string>
 */
function cookieshift_translation_default_it_flat() {
	return array(
		'title'                   => 'Utilizziamo i cookie',
		'subtitle'                => 'Gestisci le tue preferenze di consenso.',
		'accept'                  => 'Accetta tutto',
		'reject'                  => 'Rifiuta tutto',
		'customize'               => 'Personalizza',
		'save'                    => 'Salva preferenze',
		'close'                   => 'Chiudi',
		'revisit'                 => 'Privacy',
		'cookiePolicy'            => 'Cookie policy',
		'manage'                  => 'Gestisci preferenze',
		'later'                   => 'Più tardi',
		'language'                => 'Lingua',
		'back'                    => 'Indietro',
		'alwaysOn'                => 'Sempre attivi',
		'showMore'                => 'Mostra di più',
		'showLess'                => 'Mostra di meno',
		'modalTitle'              => 'Preferenze cookie',
		'badgeVendorsLabel'       => 'Fornitori',
		'badgeCookiesLabel'       => 'Cookie',
		'cookieColName'           => 'Cookie',
		'cookieColType'           => 'Tipo',
		'cookieColStorage'        => 'Archiviazione',
		'cookieColDuration'       => 'Durata',
		'cookieColPurpose'        => 'A cosa serve',
		'cookieColSource'         => 'Origine',
		'cookieColDomain'         => 'Dominio',
		'linkPrivacy'             => 'Privacy',
		'linkWebsite'             => 'Sito web',
		'thisWebsite'             => 'Questo sito web',
		'poweredBy'               => 'Powered by CookieShift',
		'noProvidersInCategory'   => 'Nessun fornitore è elencato per questa categoria nella scansione attuale.',
		'noCookiesForProvider'    => 'Nessun cookie elencato per questo fornitore.',
		'consentDetails'          => 'Dettagli del consenso',
		'consentId'               => 'ID consenso',
		'consentDate'             => 'Data del consenso',
		'copy'                    => 'Copia',
		'copied'                  => 'Copiato',
		'copyFailed'              => 'Copia non riuscita',
		'withdrawConsent'         => 'Modifica le preferenze di consenso',
		'doNotSell'               => 'Non vendere le mie informazioni personali',
		'doNotShare'              => 'Non condividere le mie informazioni personali',
		'limitSensitive'          => 'Limitare l\'uso delle informazioni personali sensibili',
		'privacyRightsHeading'    => 'I tuoi diritti sulla privacy',
		'privacyRightsIntro'      => '',
		'saleOfPersonalInfo'      => 'Vendita di informazioni personali',
		'saleOfPersonalInfoHelp'  => 'Registra che non vuoi che le tue informazioni personali siano vendute.',
		'targetedAds'             => 'Rifiuta la pubblicità mirata',
		'targetedAdsHelp'         => 'Rifiuta la pubblicità mirata.',
		'profiling'               => 'Rifiuta la profilazione',
		'profilingHelp'           => 'Rifiuta la profilazione per decisioni con effetti giuridici o altrettanto significativi.',
		'doNotSellHelp'           => 'Rifiuta la vendita di informazioni personali.',
		'doNotShareHelp'          => 'Rifiuta la condivisione di informazioni personali per pubblicità comportamentale cross-context.',
		'limitSensitiveHelp'      => 'Limita l\'uso e la divulgazione delle informazioni personali sensibili.',
		'privacyOptOutActive'     => 'Stato di opt-out: attivo',
		'privacyOptOutInactive'   => 'Stato di opt-out: non richiesto',
		'optOutInstructions'      => 'Puoi rifiutare la vendita o la condivisione delle informazioni personali e gestire le preferenze sui cookie.',
		'confirmPrivacyChoices'   => 'Salva le scelte sulla privacy',
		'necessary'               => 'Necessari',
		'analytics'               => 'Analitici',
		'marketing'               => 'Marketing',
		'preferences'             => 'Preferenze',
	);
}

/**
 * Built-in French defaults (for FR locale only — never used as silent fallback for Italian).
 *
 * @return array<string, string>
 */
function cookieshift_translation_default_fr_flat() {
	return array(
		'title'      => 'Nous utilisons des cookies',
		'subtitle'   => 'Gérez vos préférences de consentement.',
		'accept'     => 'Tout accepter',
		'reject'     => 'Tout refuser',
		'customize'  => 'Personnaliser',
		'save'       => 'Enregistrer les préférences',
		'close'      => 'Fermer',
		'modalTitle' => 'Préférences de cookies',
		'alwaysOn'   => 'Toujours actif',
		'language'   => 'Langue',
		'necessary'  => 'Nécessaires',
		'analytics'  => 'Analytique',
		'marketing'  => 'Marketing',
		'preferences'=> 'Préférences',
	);
}

/**
 * Locale-specific built-in flat defaults.
 *
 * @param string $locale Normalized locale (en, it, fr, …).
 * @return array<string, string>
 */
function cookieshift_translation_default_flat_for_locale( $locale ) {
	$locale = function_exists( 'cookieshift_normalize_banner_locale' )
		? cookieshift_normalize_banner_locale( $locale )
		: strtolower( trim( (string) $locale ) );
	if ( 'it' === $locale ) {
		return cookieshift_translation_default_it_flat();
	}
	if ( 'fr' === $locale ) {
		return array_merge( cookieshift_translation_default_en_flat(), cookieshift_translation_default_fr_flat() );
	}
	return cookieshift_translation_default_en_flat();
}

/**
 * Default Italian category copy.
 *
 * @return array<string, array<string, string>>
 */
function cookieshift_translation_default_it_category_content() {
	return array(
		'necessary'   => array(
			'title'             => 'Necessari',
			'description'       => 'Questi cookie sono necessari per il corretto funzionamento del sito e non possono essere disattivati.',
			'alwaysActiveLabel' => 'Sempre attivi',
		),
		'analytics'   => array(
			'title'             => 'Analitici',
			'description'       => 'Questi cookie ci aiutano a capire come i visitatori utilizzano il sito.',
			'alwaysActiveLabel' => '',
		),
		'marketing'   => array(
			'title'             => 'Marketing',
			'description'       => 'Questi cookie vengono utilizzati per fornire e misurare la pubblicità.',
			'alwaysActiveLabel' => '',
		),
		'preferences' => array(
			'title'             => 'Preferenze',
			'description'       => 'Questi cookie memorizzano scelte come lingua e regione.',
			'alwaysActiveLabel' => '',
		),
	);
}

/**
 * Known foreign system-default strings that must not remain in another locale row.
 * Exact-match only — repairs accidental FR/EN paste into Italian (and similar) editors.
 *
 * @return array<string, string[]> Map of field key => foreign values to scrub.
 */
function cookieshift_translation_foreign_system_defaults() {
	$en = cookieshift_translation_default_en_flat();
	$fr = cookieshift_translation_default_fr_flat();
	$out = array();
	foreach ( array_keys( $en ) as $key ) {
		$vals = array();
		if ( isset( $en[ $key ] ) && '' !== trim( (string) $en[ $key ] ) ) {
			$vals[] = trim( (string) $en[ $key ] );
		}
		if ( isset( $fr[ $key ] ) && '' !== trim( (string) $fr[ $key ] ) ) {
			$vals[] = trim( (string) $fr[ $key ] );
		}
		// Extra FR variants seen in production (idrocamservice.com Italian row).
		if ( 'reject' === $key ) {
			$vals[] = 'Tout rejeter';
		}
		if ( 'title' === $key ) {
			$vals[] = 'Nous utilisons des cookies';
		}
		$out[ $key ] = array_values( array_unique( $vals ) );
	}
	return $out;
}

/**
 * Scrub accidental cross-language system defaults from a locale row and fill gaps
 * with that locale's built-in defaults (never another language).
 *
 * @param array<string, mixed> $row    Locale row.
 * @param string               $locale Target locale.
 * @return array<string, mixed>
 */
function cookieshift_translation_apply_strict_locale_defaults( $row, $locale ) {
	$locale = function_exists( 'cookieshift_normalize_banner_locale' )
		? cookieshift_normalize_banner_locale( $locale )
		: strtolower( trim( (string) $locale ) );
	if ( '' === $locale ) {
		$locale = 'en';
	}
	$src      = is_array( $row ) ? $row : array();
	$defaults = cookieshift_translation_default_flat_for_locale( $locale );
	$fixed    = array_fill_keys( cookieshift_translation_fixed_runtime_keys(), true );
	$foreign = ( 'en' === $locale ) ? array() : cookieshift_translation_foreign_system_defaults();
	if ( ! empty( $foreign ) ) {
		$own_vals = array_map( 'strval', array_values( $defaults ) );
		foreach ( $foreign as $fkey => $fvals ) {
			$foreign[ $fkey ] = array_values(
				array_filter(
					$fvals,
					function ( $v ) use ( $own_vals ) {
						return ! in_array( $v, $own_vals, true );
					}
				)
			);
		}
	}
	$out = array();
	foreach ( cookieshift_translation_flat_keys() as $key ) {
		if ( isset( $fixed[ $key ] ) ) {
			$out[ $key ] = isset( $defaults[ $key ] ) ? $defaults[ $key ] : ( isset( cookieshift_translation_default_en_flat()[ $key ] ) ? cookieshift_translation_default_en_flat()[ $key ] : '' );
			continue;
		}
		// Missing key → locale built-in. Explicit empty string is intentional — never restore defaults.
		if ( ! array_key_exists( $key, $src ) || ! is_string( $src[ $key ] ) ) {
			$out[ $key ] = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
			continue;
		}
		$raw = (string) $src[ $key ];
		if ( ( 'subtitle' === $key || 'generalBannerDescription' === $key ) && function_exists( 'cookieshift_sanitize_banner_html' ) ) {
			$raw = cookieshift_sanitize_banner_html( $raw );
		}
		$val = trim( wp_strip_all_tags( $raw ) );
		if ( '' === $val ) {
			$out[ $key ] = '';
			continue;
		}
		if ( isset( $foreign[ $key ] ) && in_array( $val, $foreign[ $key ], true ) ) {
			// Accidental EN/FR system default pasted into this locale — replace with locale built-in.
			$out[ $key ] = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
			continue;
		}
		$out[ $key ] = $raw;
	}
	// Preserve forward-compatible unknown string keys (non-empty only).
	foreach ( $src as $key => $value ) {
		if ( isset( $fixed[ $key ] ) || isset( $out[ $key ] ) ) {
			continue;
		}
		if ( is_string( $key ) && is_string( $value ) && 'categoryContent' !== $key && 'cookieDescriptions' !== $key ) {
			$out[ $key ] = $value;
		}
	}
	$slugs = function_exists( 'cookieshift_local_category_slugs' )
		? cookieshift_local_category_slugs()
		: array( 'necessary', 'analytics', 'marketing', 'preferences' );
	$cc_src = isset( $src['categoryContent'] ) && is_array( $src['categoryContent'] ) ? $src['categoryContent'] : array();
	$cc_def = ( 'it' === $locale )
		? cookieshift_translation_default_it_category_content()
		: ( function_exists( 'cookieshift_local_default_category_content' ) ? cookieshift_local_default_category_content() : array() );
	$cc_out = array();
	foreach ( $slugs as $slug ) {
		$item = isset( $cc_src[ $slug ] ) && is_array( $cc_src[ $slug ] ) ? $cc_src[ $slug ] : array();
		$def  = isset( $cc_def[ $slug ] ) && is_array( $cc_def[ $slug ] ) ? $cc_def[ $slug ] : array();
		$has_title  = array_key_exists( 'title', $item ) && is_string( $item['title'] );
		$has_desc   = array_key_exists( 'description', $item ) && is_string( $item['description'] );
		$has_always = array_key_exists( 'alwaysActiveLabel', $item ) && is_string( $item['alwaysActiveLabel'] );
		$title      = $has_title ? trim( $item['title'] ) : null;
		$desc       = $has_desc ? trim( $item['description'] ) : null;
		$always     = $has_always ? trim( $item['alwaysActiveLabel'] ) : null;
		// Scrub EN category titles accidentally left in non-EN rows (treat as missing → locale default).
		if ( 'en' !== $locale ) {
			$en_cat  = function_exists( 'cookieshift_local_default_category_content' ) ? cookieshift_local_default_category_content() : array();
			$en_item = isset( $en_cat[ $slug ] ) ? $en_cat[ $slug ] : array();
			if ( null !== $title && '' !== $title && isset( $en_item['title'] ) && $title === $en_item['title'] ) {
				$title = null;
			}
			if ( null !== $always && '' !== $always && isset( $en_item['alwaysActiveLabel'] ) && $always === $en_item['alwaysActiveLabel'] ) {
				$always = null;
			}
		}
		$has_legal = array_key_exists( 'legalDescription', $item ) && is_string( $item['legalDescription'] );
		$legal     = $has_legal ? trim( $item['legalDescription'] ) : null;
		$desc_out  = null !== $desc
			? ( '' !== $desc ? (string) $item['description'] : '' )
			: ( isset( $def['description'] ) ? (string) $def['description'] : '' );
		$legal_out = null !== $legal
			? ( '' !== $legal ? (string) $item['legalDescription'] : '' )
			: '';
		if ( function_exists( 'cookieshift_sanitize_banner_html' ) ) {
			$desc_out  = cookieshift_sanitize_banner_html( $desc_out );
			$legal_out = cookieshift_sanitize_banner_html( $legal_out );
		}
		$cc_out[ $slug ] = array(
			// Explicit empty strings stay empty; only missing keys receive locale defaults.
			'title'             => null !== $title
				? ( '' !== $title ? (string) $item['title'] : '' )
				: ( isset( $def['title'] ) ? (string) $def['title'] : ucfirst( $slug ) ),
			'description'       => $desc_out,
			'legalDescription'  => $legal_out,
			'alwaysActiveLabel' => null !== $always
				? ( '' !== $always ? (string) $item['alwaysActiveLabel'] : '' )
				: ( isset( $def['alwaysActiveLabel'] ) ? (string) $def['alwaysActiveLabel'] : '' ),
			'toggleLabel'       => isset( $item['toggleLabel'] ) && is_string( $item['toggleLabel'] ) ? $item['toggleLabel'] : '',
		);
	}
	$out['categoryContent'] = $cc_out;
	if ( isset( $src['cookieDescriptions'] ) && is_array( $src['cookieDescriptions'] ) ) {
		$out['cookieDescriptions'] = $src['cookieDescriptions'];
	}
	return $out;
}

/**
 * Human labels for translation keys in the admin editor.
 *
 * @return array<string, string>
 */
function cookieshift_translation_key_labels() {
	return array(
		'title'                 => 'Banner title',
		'subtitle'              => 'Banner description',
		'generalBannerDescription' => 'General / extended HTML',
		'accept'                => 'Accept all button',
		'reject'                => 'Reject all button',
		'customize'             => 'Customize button',
		'save'                  => 'Save preferences button',
		'close'                 => 'Close button',
		'revisit'               => 'Revisit / privacy link text',
		'cookiePolicy'          => 'Cookie policy text',
		'manage'                => 'Manage preferences',
		'later'                 => 'Later / dismiss',
		'language'              => 'Language label',
		'back'                  => 'Back button',
		'alwaysOn'              => 'Always active label',
		'showMore'              => 'Show more',
		'showLess'              => 'Show less',
		'modalTitle'            => 'Preference center title',
		'badgeVendorsLabel'     => 'Provider count label',
		'badgeCookiesLabel'     => 'Cookie count label',
		'cookieColName'         => 'Cookie name column',
		'cookieColType'         => 'Cookie type column',
		'cookieColStorage'      => 'Storage column',
		'cookieColDuration'     => 'Duration column',
		'cookieColPurpose'      => 'Purpose column',
		'cookieColSource'       => 'Source column',
		'cookieColDomain'       => 'Domain column',
		'linkPrivacy'           => 'Privacy policy link text',
		'linkWebsite'           => 'Website link text',
		'thisWebsite'           => 'This website label',
		'poweredBy'             => 'Powered-by text',
		'noProvidersInCategory' => 'Empty provider message',
		'noCookiesForProvider'  => 'Empty cookie message',
		'consentDetails'        => 'Consent details heading',
		'consentId'             => 'Consent ID label',
		'consentDate'           => 'Consent date label',
		'copy'                  => 'Copy label',
		'copied'                => 'Copied confirmation',
		'copyFailed'            => 'Copy failed message',
		'withdrawConsent'       => 'Withdraw / change consent',
		'doNotSell'             => 'Do Not Sell label',
		'doNotShare'            => 'Do Not Share label',
		'limitSensitive'        => 'Limit sensitive use label',
		'privacyRightsHeading'  => 'Privacy rights heading',
		'privacyRightsIntro'    => 'Privacy rights intro',
		'optOutInstructions'    => 'Opt-out instructions',
		'confirmPrivacyChoices' => 'Save privacy choices',
		'necessary'             => 'Necessary short label',
		'analytics'             => 'Analytics short label',
		'marketing'             => 'Marketing short label',
		'preferences'           => 'Preferences short label',
	);
}

/**
 * Merge merchant locale row with schema defaults without overwriting saved strings.
 *
 * @param array<string, mixed>|null $row Existing locale row.
 * @param bool                      $fill_defaults Whether to fill missing keys with EN defaults.
 * @return array<string, mixed>
 */
function cookieshift_normalize_locale_row( $row, $fill_defaults = true, $locale = 'en' ) {
	$locale   = function_exists( 'cookieshift_normalize_banner_locale' )
		? cookieshift_normalize_banner_locale( $locale )
		: strtolower( trim( (string) $locale ) );
	if ( '' === $locale ) {
		$locale = 'en';
	}
	$defaults = cookieshift_translation_default_en_flat();
	$fixed    = array_fill_keys( cookieshift_translation_fixed_runtime_keys(), true );
	$src      = is_array( $row ) ? $row : array();
	$foreign = ( $fill_defaults || 'en' === $locale ) ? array() : cookieshift_translation_foreign_system_defaults();
	if ( ! empty( $foreign ) ) {
		// Never treat this locale's own built-ins as foreign (e.g. FR defaults are valid for `fr`).
		$own_vals = array_map( 'strval', array_values( cookieshift_translation_default_flat_for_locale( $locale ) ) );
		foreach ( $foreign as $fkey => $fvals ) {
			$foreign[ $fkey ] = array_values(
				array_filter(
					$fvals,
					function ( $v ) use ( $own_vals ) {
						return ! in_array( $v, $own_vals, true );
					}
				)
			);
		}
	}
	$out = array();
	foreach ( cookieshift_translation_flat_keys() as $key ) {
		if ( isset( $fixed[ $key ] ) ) {
			// Fixed runtime strings always use the canonical English default.
			$out[ $key ] = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
			continue;
		}
		if ( isset( $src[ $key ] ) && is_string( $src[ $key ] ) ) {
			$raw_val = $src[ $key ];
			// Banner message supports limited HTML from wp_editor.
			if ( 'subtitle' === $key && function_exists( 'cookieshift_sanitize_banner_html' ) ) {
				$raw_val = cookieshift_sanitize_banner_html( $raw_val );
			}
			$val = trim( wp_strip_all_tags( $raw_val ) );
			// Scrub accidental EN/FR system defaults pasted into a non-EN locale editor.
			// Replace with this locale's built-in (not "") so intentional empty strings stay distinct.
			if ( '' !== $val && isset( $foreign[ $key ] ) && in_array( $val, $foreign[ $key ], true ) ) {
				$locale_defs = cookieshift_translation_default_flat_for_locale( $locale );
				$out[ $key ] = isset( $locale_defs[ $key ] ) ? (string) $locale_defs[ $key ] : '';
			} else {
				$out[ $key ] = $raw_val;
			}
		} elseif ( $fill_defaults ) {
			$out[ $key ] = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		}
		// fill_defaults=false: omit missing keys so runtime can fill locale built-ins
		// while still preserving intentional empty strings that were explicitly saved.
	}
	// Preserve unknown keys (forward compatibility) without dropping them.
	foreach ( $src as $key => $value ) {
		if ( isset( $fixed[ $key ] ) ) {
			continue;
		}
		if ( is_string( $key ) && is_string( $value ) && ! array_key_exists( $key, $out ) && 'categoryContent' !== $key && 'cookieDescriptions' !== $key ) {
			$out[ $key ] = $value;
		}
	}
	$cat_defaults = function_exists( 'cookieshift_local_default_category_content' )
		? cookieshift_local_default_category_content()
		: array();
	$cc_src = isset( $src['categoryContent'] ) && is_array( $src['categoryContent'] ) ? $src['categoryContent'] : array();
	$cc_out = array();
	$slugs  = function_exists( 'cookieshift_local_category_slugs' )
		? cookieshift_local_category_slugs()
		: array( 'necessary', 'analytics', 'marketing', 'preferences' );
	foreach ( $slugs as $slug ) {
		$item = isset( $cc_src[ $slug ] ) && is_array( $cc_src[ $slug ] ) ? $cc_src[ $slug ] : array();
		$def  = isset( $cat_defaults[ $slug ] ) && is_array( $cat_defaults[ $slug ] ) ? $cat_defaults[ $slug ] : array();
		// Non-EN rows must not silently inherit English category defaults — that mixes EN/IT
		// on the live banner when only some Italian fields were filled.
		if ( $fill_defaults ) {
			// Preserve intentional empty strings; fill only when the key is absent.
			$desc = array_key_exists( 'description', $item ) && is_string( $item['description'] )
				? $item['description']
				: ( isset( $def['description'] ) ? (string) $def['description'] : '' );
			$legal = array_key_exists( 'legalDescription', $item ) && is_string( $item['legalDescription'] )
				? $item['legalDescription']
				: '';
			if ( function_exists( 'cookieshift_sanitize_banner_html' ) ) {
				$desc  = cookieshift_sanitize_banner_html( $desc );
				$legal = cookieshift_sanitize_banner_html( $legal );
			}
			$cc_out[ $slug ] = array(
				'title'             => array_key_exists( 'title', $item ) && is_string( $item['title'] )
					? $item['title']
					: ( isset( $def['title'] ) ? (string) $def['title'] : ucfirst( $slug ) ),
				'description'       => $desc,
				'legalDescription'  => $legal,
				'alwaysActiveLabel' => array_key_exists( 'alwaysActiveLabel', $item ) && is_string( $item['alwaysActiveLabel'] )
					? $item['alwaysActiveLabel']
					: ( isset( $def['alwaysActiveLabel'] ) ? (string) $def['alwaysActiveLabel'] : '' ),
				'toggleLabel'       => isset( $item['toggleLabel'] ) && is_string( $item['toggleLabel'] )
					? $item['toggleLabel']
					: '',
			);
		} else {
			$desc = isset( $item['description'] ) && is_string( $item['description'] ) ? $item['description'] : '';
			$legal = isset( $item['legalDescription'] ) && is_string( $item['legalDescription'] ) ? $item['legalDescription'] : '';
			if ( function_exists( 'cookieshift_sanitize_banner_html' ) ) {
				$desc  = cookieshift_sanitize_banner_html( $desc );
				$legal = cookieshift_sanitize_banner_html( $legal );
			}
			$cc_out[ $slug ] = array(
				'title'             => isset( $item['title'] ) && is_string( $item['title'] ) ? $item['title'] : '',
				'description'       => $desc,
				'legalDescription'  => $legal,
				'alwaysActiveLabel' => isset( $item['alwaysActiveLabel'] ) && is_string( $item['alwaysActiveLabel'] )
					? $item['alwaysActiveLabel']
					: '',
				'toggleLabel'       => isset( $item['toggleLabel'] ) && is_string( $item['toggleLabel'] )
					? $item['toggleLabel']
					: '',
			);
		}
	}
	$out['categoryContent'] = $cc_out;
	if ( isset( $src['cookieDescriptions'] ) && is_array( $src['cookieDescriptions'] ) ) {
		$out['cookieDescriptions'] = $src['cookieDescriptions'];
	}
	return $out;
}

/**
 * Compute translation completeness for a locale vs required keys.
 *
 * @param array<string, mixed> $row Locale row.
 * @return array{total: int, filled: int, missing: string[], percent: int}
 */
function cookieshift_translation_completeness( $row ) {
	$keys    = function_exists( 'cookieshift_translation_editable_keys' )
		? cookieshift_translation_editable_keys()
		: cookieshift_translation_flat_keys();
	$filled  = 0;
	$missing = array();
	$src     = is_array( $row ) ? $row : array();
	foreach ( $keys as $key ) {
		$val = isset( $src[ $key ] ) ? trim( (string) $src[ $key ] ) : '';
		if ( '' !== $val ) {
			++$filled;
		} else {
			$missing[] = $key;
		}
	}
	$total = count( $keys );
	return array(
		'total'   => $total,
		'filled'  => $filled,
		'missing' => $missing,
		'percent' => $total > 0 ? (int) round( ( $filled / $total ) * 100 ) : 100,
	);
}
