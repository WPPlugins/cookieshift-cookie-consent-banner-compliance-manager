<?php
/**
 * CookieShift admin plugin header partial.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the admin plugin header (logo, badges, connection actions).
 *
 * Expected keys in $args (from cookieshift_render_admin_dashboard_view extract):
 * connection_status, is_connected, disconnect_url.
 *
 * @param array $args Header context.
 * @return void
 */
function cookieshift_render_admin_header( $args ) {
	if ( ! is_array( $args ) ) {
		return;
	}

	$connection_status = isset( $args['connection_status'] ) ? (string) $args['connection_status'] : 'disconnected';
	$disconnect_url    = isset( $args['disconnect_url'] ) ? (string) $args['disconnect_url'] : '';
	$logo_url          = plugins_url( 'assets/images/site-logo.svg', COOKIESHIFT_PLUGIN_FILE );
	?>
		<header class="cs-header">
			<div class="cs-header__main">
				<div class="cs-header__brand">
					<div class="cs-logo">
						<img
							class="cs-logo__img"
							src="<?php echo esc_url( $logo_url ); ?>"
							alt="<?php echo esc_attr__( 'CookieShift', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>"
							width="175"
							height="27"
							decoding="async"
						/>
					</div>
					<div class="cs-header__copy">
						<div class="cs-header__badges">
							<?php if ( 'connected' === $connection_status ) : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Connected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							<?php elseif ( 'needs_reconnect' === $connection_status ) : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Needs Reconnect', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							<?php elseif ( 'pending_verification' === $connection_status ) : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Pending Verification', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							<?php else : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Disconnected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							<?php endif; ?>
							<span class="cs-version-pill"><?php echo esc_html( 'v' . COOKIESHIFT_VERSION ); ?></span>
						</div>
						<span class="cs-header__subtitle"><?php esc_html_e( 'Cookie Consent Banner & Compliance Manager', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
					</div>
				</div>
			</div>
			<?php if ( 'connected' === $connection_status ) : ?>
				<div class="cs-header__actions">
					<span class="cs-header__status-label"><?php esc_html_e( 'Status:', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
					<span class="cs-status-pill cs-status-pill--connected"><?php esc_html_e( 'Connected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
					<a class="cs-btn cs-btn--secondary" data-cs-review="rate" href="<?php echo esc_url( cookieshift_wordpress_review_url() ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Opens the WordPress.org review page in a new tab', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>" aria-label="<?php esc_attr_e( 'Rate CookieShift on WordPress.org', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>"><?php esc_html_e( 'Rate Us', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
					<button type="button" class="cs-btn cs-btn--secondary" id="cookieshift-module-sync"><?php esc_html_e( 'Sync', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
					<a class="cs-btn cs-btn--ghost" href="<?php echo esc_url( $disconnect_url ); ?>"><?php esc_html_e( 'Disconnect', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
				</div>
			<?php elseif ( 'needs_reconnect' === $connection_status || 'pending_verification' === $connection_status ) : ?>
				<div class="cs-header__actions">
					<span class="cs-header__status-label"><?php esc_html_e( 'Status:', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
					<span class="cs-status-pill"><?php echo esc_html( 'needs_reconnect' === $connection_status ? __( 'Needs Reconnect', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Pending Verification', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></span>
					<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Reconnect', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
				</div>
			<?php endif; ?>
		</header>
	<?php
}
