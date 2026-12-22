<?php
/**
 * CookieShift admin main navigation partial.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the primary 7-tab (or fewer when connected) admin navigation.
 *
 * @param array $args {
 *     @type bool  $is_connected Whether the site is connected to CookieShift cloud.
 *     @type array $valid_tabs   Tab ids allowed for hash routing (optional; derived if empty).
 * }
 * @return void
 */
function cookieshift_render_admin_nav( $args ) {
	if ( ! is_array( $args ) ) {
		return;
	}

	$is_connected = ! empty( $args['is_connected'] );
	$valid_tabs   = isset( $args['valid_tabs'] ) && is_array( $args['valid_tabs'] ) ? $args['valid_tabs'] : array();

	if ( empty( $valid_tabs ) ) {
		$valid_tabs = array( 'dashboard', 'consent-log', 'policies', 'go-pro', 'site-details' );
		if ( ! $is_connected ) {
			$valid_tabs = array( 'dashboard', 'consent-log', 'consent-setup', 'cookie-manager', 'policies', 'go-pro', 'site-details' );
		}
	}

	?>
			<nav
				class="cs-tabs"
				id="cookieshift-tabs"
				role="tablist"
				aria-label="<?php esc_attr_e( 'CookieShift dashboard sections', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>"
				data-cs-valid-tabs="<?php echo esc_attr( wp_json_encode( $valid_tabs ) ); ?>"
				data-cs-connected="<?php echo $is_connected ? '1' : '0'; ?>"
			>
				<button type="button" class="cs-tabs__btn is-active" role="tab" id="cs-tab-btn-dashboard" aria-selected="true" aria-controls="cs-tab-dashboard" data-tab="dashboard">
					<span class="cs-tabs__label"><?php esc_html_e( 'Dashboard', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-consent-log" aria-selected="false" aria-controls="cs-tab-consent-log" data-tab="consent-log">
					<span class="cs-tabs__label"><?php esc_html_e( 'Consent Log', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
				</button>
				<?php if ( ! $is_connected ) : ?>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-consent-setup" aria-selected="false" aria-controls="cs-tab-consent-setup" data-tab="consent-setup">
					<span class="cs-tabs__label"><?php esc_html_e( 'Consent Setup', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-cookie-manager" aria-selected="false" aria-controls="cs-tab-cookie-manager" data-tab="cookie-manager">
					<span class="cs-tabs__label"><?php esc_html_e( 'Cookie Manager', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
				</button>
				<?php endif; ?>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-policies" aria-selected="false" aria-controls="cs-tab-policies" data-tab="policies">
					<span class="cs-tabs__label"><?php esc_html_e( 'Policies', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-go-pro" aria-selected="false" aria-controls="cs-tab-go-pro" data-tab="go-pro">
					<span class="cs-tabs__label"><?php esc_html_e( 'Plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-site-details" aria-selected="false" aria-controls="cs-tab-site-details" data-tab="site-details">
					<span class="cs-tabs__label"><?php esc_html_e( 'Site Details', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
				</button>
			</nav>
	<?php
}
