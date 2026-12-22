<?php
/**
 * CookieShift WordPress admin dashboard view (presentation only).
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the CookieShift WordPress admin dashboard (presentation only).
 *
 * @param array $cookieshift_admin Dashboard view arguments from cookieshift_render_admin_page().
 * @return void
 */
function cookieshift_render_admin_dashboard_view( $cookieshift_admin ) {
	if ( ! is_array( $cookieshift_admin ) ) {
		return;
	}

	// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Locals scoped to this function for the template.
	extract( $cookieshift_admin, EXTR_SKIP );

	if ( ! isset( $connection_status ) ) {
		$connection_status = ! empty( $is_connected ) ? 'connected' : 'disconnected';
	}

	$accepted        = $has_analytics ? (int) ( $analytics['accepted'] ?? 0 ) : 0;
	$rejected        = $has_analytics ? (int) ( $analytics['rejected'] ?? 0 ) : 0;
	$customized      = $has_analytics ? (int) ( $analytics['customized'] ?? 0 ) : 0;
	$rate            = $has_analytics ? (float) ( $analytics['consentRate'] ?? 0 ) : 0;
	$visitors        = $has_analytics ? (int) ( $analytics['visitors']['uniqueLast30Days'] ?? 0 ) : 0;
	$scan            = $has_analytics && is_array( $analytics['scan'] ?? null ) ? $analytics['scan'] : array();
	$trends          = $has_analytics && is_array( $analytics['trends'] ?? null ) ? $analytics['trends'] : array();
	$scan_score_raw  = $scan['score'] ?? ( $scan['complianceScore'] ?? null );
	$scan_score_text = ( null !== $scan_score_raw && '' !== $scan_score_raw ) ? (string) (int) round( (float) $scan_score_raw ) : '—';
	$total_submits   = $accepted + $rejected + $customized;
	$cookie_count    = (int) ( $scan['cookiesDetected'] ?? 0 );
	$scan_status     = strtolower( (string) ( $scan['status'] ?? 'idle' ) );
	$has_scan        = ! empty( $scan['lastScanAt'] ) || ( 'idle' !== $scan_status && '' !== $scan_status );
	$compliance_ok   = ( null !== $scan_score_raw && (float) $scan_score_raw >= 70 ) || ( $has_scan && $cookie_count > 0 );
	$today            = $has_analytics ? cookieshift_analytics_today( $analytics ) : null;
	$today_accepted   = is_array( $today ) ? (string) $today['accepted'] : '—';
	$today_rejected   = is_array( $today ) ? (string) $today['rejected'] : '—';
	$today_custom     = is_array( $today ) ? (string) $today['customized'] : '—';
	$today_rate       = is_array( $today ) ? (string) $today['rate'] : '—';
	$breakdown_total  = is_array( $today ) ? (string) $today['total'] : '—';
	$nav_site_id       = isset( $site_id ) ? trim( (string) $site_id ) : '';
	$banner_config_url = esc_url( cookieshift_hosted_app_url( '/dashboard/configuration/banner', $nav_site_id ) );
	$scanner_url       = esc_url( cookieshift_hosted_app_url( '/scanner/start', $nav_site_id ) );
	$reports_url       = esc_url( cookieshift_hosted_app_url( '/dashboard/reports/compliance', $nav_site_id ) );
	$consent_logs_url  = esc_url( cookieshift_hosted_app_url( '/consent-logs', $nav_site_id ) );
	?>
<div class="wrap cookieshift-admin cookieshift-admin-wrap">
	<div class="cs-shell">
		<?php
		cookieshift_render_admin_header(
			array(
				'connection_status' => $connection_status,
				'is_connected'      => $is_connected,
				'disconnect_url'    => $disconnect_url,
			)
		);
		?>

		<?php cookieshift_render_rating_popup(); ?>

		<?php if ( '' !== $warning_notice ) : ?>
			<div class="cs-warning-notice" role="alert"><?php echo esc_html( $warning_notice ); ?></div>
		<?php endif; ?>

		<?php if ( $is_connected ) : ?>
			<div class="cs-success-notice" id="cookieshift-success-notice" data-notice-key="cs-wp-connected-notice">
				<button type="button" class="cs-success-notice__dismiss" id="cookieshift-dismiss-notice" aria-label="<?php esc_attr_e( 'Dismiss notice', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
				</button>
				<div class="cs-success-notice__icon" aria-hidden="true">
					<span class="dashicons dashicons-yes-alt"></span>
				</div>
				<div class="cs-success-notice__body">
					<p class="cs-success-notice__title"><?php esc_html_e( 'Website connected successfully', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
					<p class="cs-success-notice__text"><?php esc_html_e( 'Your website is connected to CookieShift. The consent banner can load on public pages.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
					<div class="cs-success-notice__actions">
						<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Dashboard', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
					</div>
				</div>
			</div>
		<?php endif; ?>

			<?php
			// Connected sites manage banner + cookies in the CookieShift cloud dashboard.
			// Use authoritative $is_connected (token + connected flag + optional remote status), not Site ID alone.
			$cs_valid_tabs = array( 'dashboard', 'consent-log', 'policies', 'go-pro', 'site-details' );
			if ( ! $is_connected ) {
				$cs_valid_tabs = array( 'dashboard', 'consent-log', 'consent-setup', 'cookie-manager', 'policies', 'go-pro', 'site-details' );
			}
			cookieshift_render_admin_nav(
				array(
					'is_connected' => $is_connected,
					'valid_tabs'   => $cs_valid_tabs,
				)
			);
			?>

			<div class="cs-tab-panels">
				<!-- TAB 1: Dashboard -->
				<?php
				$local_cookie_count   = count( cookieshift_get_local_cookies() );
				$banner_setup_done    = ( '1' === (string) get_option( COOKIESHIFT_OPTION_LOCAL_CONFIG_DIRTY, '0' ) )
					|| ( '' !== (string) get_option( COOKIESHIFT_OPTION_LOCAL_SYNCED_AT, '' ) );
				$cookies_managed_done = $local_cookie_count > 0;
				$domain_display       = '' !== (string) $site_identity ? (string) $site_identity : __( 'WordPress site', 'cookieshift-cookie-consent-banner-compliance-manager' );
				?>
				<div class="cs-tab-panel is-active" id="cs-tab-dashboard" role="tabpanel" aria-labelledby="cs-tab-btn-dashboard" data-tab-panel="dashboard">
					<div class="cs-dashboard">

					<?php if ( 'needs_reconnect' === $connection_status ) : ?>
						<section class="cs-dashboard__hero" aria-label="<?php esc_attr_e( 'Connection', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
							<article class="cs-card cs-connect-card cs-connect-card--hero">
								<header class="cs-connect-card__header">
									<h2 class="cs-connect-card__title"><?php esc_html_e( 'Reconnect your CookieShift property', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
									<p class="cs-connect-card__text"><?php esc_html_e( 'This site was linked before. Reconnect to restore the existing property — you will not create a duplicate website.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</header>
								<footer class="cs-connect-actions">
									<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Reconnect Existing Property', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
									</a>
								</footer>
							</article>
						</section>
					<?php elseif ( 'pending_verification' === $connection_status ) : ?>
						<section class="cs-dashboard__hero" aria-label="<?php esc_attr_e( 'Connection', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
							<article class="cs-card cs-connect-card cs-connect-card--hero">
								<header class="cs-connect-card__header">
									<h2 class="cs-connect-card__title"><?php esc_html_e( 'Pending Verification', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
									<p class="cs-connect-card__text"><?php esc_html_e( 'Your property is registered. Finish verification in CookieShift, or reconnect the plugin if needed.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</header>
								<footer class="cs-connect-actions">
									<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Continue Connection', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
									</a>
									<a class="cs-btn cs-btn--secondary" href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Open Dashboard', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
									</a>
								</footer>
							</article>
						</section>
					<?php elseif ( ! $is_connected ) : ?>
						<section class="cs-dashboard__hero" aria-label="<?php esc_attr_e( 'Connection', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
							<article class="cs-card cs-connect-card cs-connect-card--hero">
								<header class="cs-connect-card__header">
									<h2 class="cs-connect-card__title"><?php esc_html_e( 'Connect your website to CookieShift', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
									<p class="cs-connect-card__text"><?php esc_html_e( 'Optional: connect for cloud consent logs, scanning, and workspace sync. You can configure the banner locally without an account.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</header>
								<footer class="cs-connect-actions">
									<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_build_module_connect_url( 'signup' ) ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Create New CookieShift Account', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
									</a>
									<a class="cs-btn cs-btn--secondary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Connect Existing Account', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
									</a>
								</footer>
							</article>
						</section>
					<?php endif; ?>

					<section class="cs-card cs-checklist" aria-labelledby="cs-getting-started-title">
						<header class="cs-checklist__header">
							<h2 id="cs-getting-started-title" class="cs-checklist__title"><?php esc_html_e( 'Getting Started', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
						</header>
						<div class="cs-steps">
							<div class="cs-step cs-step--done">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'check_circle', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Plugin Installed', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'CookieShift is active on your WordPress site.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
							</div>
							<div class="cs-step cs-step--done">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'check_circle', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Banner Active', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php echo esc_html( $is_connected ? __( 'The live banner uses your CookieShift site configuration.', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'The consent banner is live on your website.', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></p>
								</div>
								<?php if ( $is_connected ) : ?>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $banner_config_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Customize Banner', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
								<?php else : ?>
								<button type="button" class="cs-step__action cs-btn cs-btn--secondary" data-cs-open-tab="consent-setup"><?php esc_html_e( 'Customize', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
								<?php endif; ?>
							</div>
							<?php if ( ! $is_connected ) : ?>
							<div class="cs-step <?php echo esc_attr( $banner_setup_done ? 'cs-step--done' : 'cs-step--pending' ); ?>">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( $banner_setup_done ? 'check_circle' : 'radio_button_unchecked', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Customize Banner', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Match your brand and privacy requirements in Consent Setup.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
								<button type="button" class="cs-step__action cs-btn cs-btn--secondary" data-cs-open-tab="consent-setup"><?php echo esc_html( $banner_setup_done ? __( 'Edit', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Customize', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></button>
							</div>
							<div class="cs-step <?php echo esc_attr( $cookies_managed_done ? 'cs-step--done' : 'cs-step--pending' ); ?>">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( $cookies_managed_done ? 'check_circle' : 'radio_button_unchecked', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Cookie Manager', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Manually add and organize cookies by category.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
								<button type="button" class="cs-step__action cs-btn cs-btn--secondary" data-cs-open-tab="cookie-manager"><?php esc_html_e( 'Manage', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
							</div>
							<div class="cs-step cs-step--pending">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'radio_button_unchecked', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Connect to CookieShift', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Optional cloud sync for consent logs, scanning, and workspace features.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Connect', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
							</div>
							<?php else : ?>
							<div class="cs-step cs-step--done">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'check_circle', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Connected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Banner configuration and cookie scanning are managed in your CookieShift dashboard.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Dashboard', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
							</div>
							<div class="cs-step <?php echo esc_attr( $has_scan ? 'cs-step--done' : 'cs-step--pending' ); ?>">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( $has_scan ? 'check_circle' : 'radio_button_unchecked', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Scan Website', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Discover cookies and trackers on your site.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $scanner_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $has_scan ? __( 'View scan', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Scan', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></a>
							</div>
							<div class="cs-step <?php echo esc_attr( $compliance_ok ? 'cs-step--done' : 'cs-step--pending' ); ?>">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( $compliance_ok ? 'check_circle' : 'radio_button_unchecked', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Review Compliance Report', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Check your compliance status and recommendations.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $reports_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $compliance_ok ? __( 'Open report', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Review', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></a>
							</div>
							<?php endif; ?>
							<div class="cs-step cs-step--pending">
								<div class="cs-step__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'radio_button_unchecked', array( 'size' => 20 ) ); ?></div>
								<div class="cs-step__body">
									<p class="cs-step__label"><?php esc_html_e( 'Plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Compare Free, Essential, Pro, and Agency features.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
								</div>
								<button type="button" class="cs-step__action cs-btn cs-btn--secondary" data-cs-open-tab="go-pro"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
							</div>
						</div>
					</section>

					<?php if ( $is_connected ) : ?>
					<section class="cs-dashboard__hero" aria-label="<?php esc_attr_e( 'Banner configuration', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
						<article class="cs-card cs-connect-card cs-connect-card--hero">
							<header class="cs-connect-card__header">
								<h2 class="cs-connect-card__title"><?php esc_html_e( 'Banner configuration', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
								<p class="cs-connect-card__text"><?php esc_html_e( 'Your live banner uses CookieShift cloud configuration. Customize the banner and manage cookies in your CookieShift dashboard.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							</header>
							<footer class="cs-connect-actions">
								<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( $banner_config_url ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Customize Banner', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
								</a>
								<a class="cs-btn cs-btn--secondary" href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Open Dashboard', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
								</a>
							</footer>
						</article>
					</section>
					<?php endif; ?>

					<section class="cs-overview-cards" aria-label="<?php esc_attr_e( 'Status overview', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
						<article class="cs-card cs-overview-card">
							<header class="cs-overview-card__header">
								<div class="cs-overview-card__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'language', array( 'size' => 22 ) ); ?></div>
								<span class="cs-overview-card__label"><?php esc_html_e( 'Website', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							</header>
							<div class="cs-overview-card__body">
								<h3 class="cs-overview-card__value"><?php echo esc_html( $is_connected ? __( 'Connected', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Local', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></h3>
								<p class="cs-overview-card__sub"><?php echo esc_html( $domain_display ); ?></p>
							</div>
						</article>
						<article class="cs-card cs-overview-card">
							<header class="cs-overview-card__header">
								<div class="cs-overview-card__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'shield', array( 'size' => 22 ) ); ?></div>
								<span class="cs-overview-card__label"><?php esc_html_e( 'Banner', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							</header>
							<div class="cs-overview-card__body">
								<h3 class="cs-overview-card__value"><?php esc_html_e( 'Active', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
								<p class="cs-overview-card__sub"><?php esc_html_e( 'Consent banner active', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							</div>
						</article>
						<article class="cs-card cs-overview-card">
							<header class="cs-overview-card__header">
								<div class="cs-overview-card__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'search', array( 'size' => 22 ) ); ?></div>
								<span class="cs-overview-card__label"><?php esc_html_e( 'Cookies', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							</header>
							<div class="cs-overview-card__body">
								<h3 class="cs-overview-card__value" data-metric="cookieCount"><?php echo esc_html( $has_analytics ? ( (string) $cookie_count . ' ' . __( 'detected', 'cookieshift-cookie-consent-banner-compliance-manager' ) ) : ( (string) $local_cookie_count . ' ' . __( 'managed', 'cookieshift-cookie-consent-banner-compliance-manager' ) ) ); ?></h3>
								<p class="cs-overview-card__sub">
									<?php if ( $has_analytics ) : ?>
										<?php esc_html_e( 'Last Scan', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?> · <span data-metric="lastScanAt"><?php echo esc_html( cookieshift_format_admin_datetime( $scan['lastScanAt'] ?? '' ) ); ?></span>
									<?php else : ?>
										<?php esc_html_e( 'Cookie Manager', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
									<?php endif; ?>
								</p>
							</div>
						</article>
						<article class="cs-card cs-overview-card">
							<header class="cs-overview-card__header">
								<div class="cs-overview-card__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'verified', array( 'size' => 22 ) ); ?></div>
								<span class="cs-overview-card__label"><?php esc_html_e( 'Compliance', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							</header>
							<div class="cs-overview-card__body">
								<h3 class="cs-overview-card__value"><?php echo esc_html( $is_connected ? ( $compliance_ok ? __( 'Healthy', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Review', 'cookieshift-cookie-consent-banner-compliance-manager' ) ) : __( 'Local', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></h3>
								<p class="cs-overview-card__sub"><?php echo esc_html( $is_connected ? ( $compliance_ok ? __( 'No Critical Issues', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Action Recommended', 'cookieshift-cookie-consent-banner-compliance-manager' ) ) : __( 'Configure in Consent Setup', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></p>
							</div>
						</article>
					</section>

					</div>
				</div>

				<!-- TAB 2: Consent Log -->
				<div class="cs-tab-panel" id="cs-tab-consent-log" role="tabpanel" aria-labelledby="cs-tab-btn-consent-log" data-tab-panel="consent-log" hidden>
					<?php if ( ! $is_connected ) : ?>
						<div class="cs-card cs-connect-card">
							<h2><?php esc_html_e( 'Consent Log', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
							<p><?php esc_html_e( 'No cloud consent records are available while the site is disconnected.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<p><?php esc_html_e( 'Connect your website to CookieShift to sync and review cloud consent activity.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<div class="cs-connect-actions">
								<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Connect Existing Account', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
								</a>
							</div>
						</div>
					<?php else : ?>
					<div class="cookieshift-analytics-panel" id="cookieshift-analytics-panel" data-site-id="<?php echo esc_attr( $site_id ); ?>">
						<p class="cs-panel-status" id="cookieshift-analytics-status" <?php echo $has_analytics ? 'hidden' : ''; ?>><?php esc_html_e( 'Loading consent activity…', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
						<div class="cs-panel-warning" id="cookieshift-analytics-error" hidden>
							<p><?php esc_html_e( 'Unable to load, retry', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<button type="button" class="button" id="cookieshift-analytics-retry"><?php esc_html_e( 'Retry', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
						</div>
						<?php if ( $analytics_err ) : ?>
							<div class="cs-panel-warning"><?php echo esc_html( $analytics_err ); ?></div>
						<?php endif; ?>
							<div class="cs-card">
								<h2 class="cs-card__title cs-card__title--divider"><?php esc_html_e( "Today's Summary", 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
								<div class="cs-today-summary">
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Accepted', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
										<span class="cs-today-summary__value" data-metric="accepted"><?php echo esc_html( (string) $today_accepted ); ?></span>
									</div>
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Rejected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
										<span class="cs-today-summary__value" data-metric="rejected"><?php echo esc_html( (string) $today_rejected ); ?></span>
									</div>
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Custom', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
										<span class="cs-today-summary__value" data-metric="customized"><?php echo esc_html( (string) $today_custom ); ?></span>
									</div>
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Rate', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
										<span class="cs-today-summary__value cs-today-summary__value--rate" data-metric="consentRate"><?php echo esc_html( is_array( $today ) ? $today_rate . '%' : '—' ); ?></span>
									</div>
								</div>
							</div>

							<span class="cs-sr-only" data-metric="visitors"><?php echo esc_html( (string) $visitors ); ?></span>
							<span class="cs-sr-only" data-metric="scanStatus"><?php echo esc_html( (string) ( $scan['status'] ?? '—' ) ); ?></span>
							<span class="cs-sr-only" data-metric="scanScore"><?php echo esc_html( $scan_score_text ); ?></span>
							<span class="cs-sr-only" data-metric="lastConsentAt"><?php echo esc_html( cookieshift_format_admin_datetime( $analytics['lastConsentAt'] ?? '' ) ); ?></span>
							<span class="cs-sr-only" data-metric="lastUpdated"><?php esc_html_e( 'Updated:', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?> <?php echo esc_html( cookieshift_format_admin_datetime( $analytics['lastUpdated'] ?? '' ) ); ?></span>
							<span class="cs-sr-only" data-metric="acceptedTrend" hidden></span>
							<span class="cs-sr-only" data-metric="rejectedTrend" hidden></span>
							<span class="cs-sr-only" data-metric="customTrend" hidden></span>
							<span class="cs-sr-only" data-metric="rateTrend" hidden></span>

							<div class="cs-charts-row">
								<div class="cs-card cs-chart-card">
									<div class="cs-card-header">
										<div>
											<h3><?php esc_html_e( 'Consent Trend', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
											<p><?php esc_html_e( 'Daily consent interactions', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
										</div>
										<span class="cs-chart-period"><?php esc_html_e( 'Last 7 Days', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
									</div>
									<div class="cs-trend-chart-wrap">
										<div class="cs-trend-chart" id="cookieshift-trend-chart" aria-live="polite"></div>
									</div>
								</div>

								<div class="cs-card cs-donut-card">
									<div class="cs-card-header">
										<div>
											<h3><?php esc_html_e( 'Consent Breakdown', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
											<p><?php esc_html_e( 'Accepted, rejected, and customized', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
										</div>
									</div>
									<div class="cs-donut-layout">
										<div class="cs-donut-figure">
											<svg id="cookieshift-breakdown-chart" viewBox="0 0 120 120" aria-hidden="true">
												<circle cx="60" cy="60" r="42" stroke="#eceff6" stroke-width="12" fill="none"></circle>
												<circle cx="60" cy="60" r="42" stroke="#16a34a" stroke-width="12" fill="none" stroke-linecap="round" data-segment="accepted"></circle>
												<circle cx="60" cy="60" r="42" stroke="#ef4444" stroke-width="12" fill="none" stroke-linecap="round" data-segment="rejected"></circle>
												<circle cx="60" cy="60" r="42" stroke="#f59e0b" stroke-width="12" fill="none" stroke-linecap="round" data-segment="customized"></circle>
											</svg>
											<div class="cs-donut-center">
												<span><?php esc_html_e( 'Total', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												<strong data-donut-total><?php echo esc_html( $breakdown_total ); ?></strong>
											</div>
										</div>
										<div class="cs-donut-legend">
											<div class="cs-donut-legend__item" data-legend="accepted">
												<span class="cs-dot cs-dot--accepted" aria-hidden="true"></span>
												<span><?php esc_html_e( 'Accepted', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												<strong class="cs-donut-legend__value"></strong>
											</div>
											<div class="cs-donut-legend__item" data-legend="rejected">
												<span class="cs-dot cs-dot--rejected" aria-hidden="true"></span>
												<span><?php esc_html_e( 'Rejected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												<strong class="cs-donut-legend__value"></strong>
											</div>
											<div class="cs-donut-legend__item" data-legend="customized">
												<span class="cs-dot cs-dot--customized" aria-hidden="true"></span>
												<span><?php esc_html_e( 'Customized', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												<strong class="cs-donut-legend__value"></strong>
											</div>
										</div>
									</div>
								</div>
							</div>

							<div class="cs-card cs-ledger-card">
								<div class="cs-ledger-head">
									<div>
										<h3><?php esc_html_e( 'Consent Log', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
										<p><?php esc_html_e( 'Recent consent activity from your website', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									</div>
									<a class="cs-btn cs-btn--secondary" href="<?php echo esc_url( $consent_logs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Consent Log', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
								</div>
								<div class="cs-ledger-toolbar">
									<span class="cs-ledger-filter"><?php esc_html_e( 'Last 7 days', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
									<div class="cs-ledger-tools">
										<label class="cs-search-wrap" for="cookieshift-ledger-search">
											<span class="dashicons dashicons-search" aria-hidden="true"></span>
											<input type="search" class="cs-search" id="cookieshift-ledger-search" placeholder="<?php esc_attr_e( 'Search…', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
										</label>
										<button type="button" class="cs-icon-button" id="cookieshift-download-ledger" aria-label="<?php esc_attr_e( 'Download CSV', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
											<span class="dashicons dashicons-download" aria-hidden="true"></span>
										</button>
									</div>
								</div>
								<div class="cs-ledger-table-wrap">
									<table class="cs-ledger-table">
										<thead>
											<tr>
												<th><?php esc_html_e( 'Date', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Total', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Accepted', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Rejected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Custom', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Rate', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
											</tr>
										</thead>
										<tbody id="cookieshift-trend-body">
											<?php if ( empty( $trends ) ) : ?>
												<tr><td colspan="6"><?php esc_html_e( 'No consent events yet. Accept or reject cookies on your public site to populate analytics.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $trends as $row ) : ?>
													<?php
													$row_total      = (int) ( $row['total'] ?? 0 );
													$row_accepted   = (int) ( $row['accepted'] ?? 0 );
													$row_rejected   = (int) ( $row['rejected'] ?? 0 );
													$row_customized = (int) ( $row['customized'] ?? 0 );
													$row_rate_text  = $row_total > 0 ? (string) round( ( $row_accepted / $row_total ) * 100 ) . '%' : '—';
													?>
													<tr>
														<td><?php echo esc_html( (string) ( $row['date'] ?? '' ) ); ?></td>
														<td><?php echo esc_html( (string) $row_total ); ?></td>
														<td class="cs-cell--accepted"><?php echo esc_html( (string) $row_accepted ); ?></td>
														<td class="cs-cell--rejected"><?php echo esc_html( (string) $row_rejected ); ?></td>
														<td class="cs-cell--customized"><?php echo esc_html( (string) $row_customized ); ?></td>
														<td><span class="cs-rate-pill"><?php echo esc_html( $row_rate_text ); ?></span></td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<div class="cs-score-ring cs-sr-only" data-score-ring>
								<svg viewBox="0 0 120 120" aria-hidden="true">
									<circle cx="60" cy="60" r="46" stroke="#eceff6" stroke-width="10" fill="none"></circle>
									<circle cx="60" cy="60" r="46" stroke="#2563eb" stroke-width="10" fill="none" stroke-linecap="round" data-scan-ring-progress></circle>
								</svg>
							</div>
					</div>
					<?php endif; ?>
				</div>

				<!-- TAB: Consent Setup (local when disconnected; CookieShift backend when connected) -->
				<div class="cs-tab-panel" id="cs-tab-consent-setup" role="tabpanel" aria-labelledby="cs-tab-btn-consent-setup" data-tab-panel="consent-setup" hidden>
					<div class="cs-consent" id="cookieshift-consent-setup" data-preview-on="1">
						<div class="cs-consent__status" id="cookieshift-consent-status" role="status"></div>
						<div class="cs-consent__layout">
							<div class="cs-consent__editor">
								<div class="cs-card cs-consent__toolbar-card">
									<div class="cs-consent__head">
										<div class="cs-consent__head-copy">
											<h2 class="cs-card__title"><?php esc_html_e( 'Consent Setup', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
											<p class="cs-consent__lede"><?php echo esc_html( $is_connected ? __( 'Edit your CookieShift site configuration. Changes are saved to CookieShift when you click Save Changes.', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Customize the default banner. Connect CookieShift later to sync this configuration to the cloud.', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></p>
										</div>
										<span class="cs-version-pill" id="cookieshift-consent-version"><?php esc_html_e( 'Loading…', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
									</div>
									<nav class="cs-subtabs" id="cookieshift-consent-sections" role="tablist" aria-label="<?php esc_attr_e( 'Consent Setup sections', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
										<button type="button" class="cs-subtabs__btn is-active" role="tab" aria-selected="true" data-cs-section="appearance"><?php esc_html_e( 'Appearance', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
										<button type="button" class="cs-subtabs__btn" role="tab" aria-selected="false" data-cs-section="content"><?php esc_html_e( 'Content', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
										<button type="button" class="cs-subtabs__btn" role="tab" aria-selected="false" data-cs-section="compliance"><?php esc_html_e( 'Compliance', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
										<button type="button" class="cs-subtabs__btn" role="tab" aria-selected="false" data-cs-section="languages"><?php esc_html_e( 'Languages', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
									</nav>
									<div class="cs-consent__toolbar-actions">
										<label class="cs-preview-toggle">
											<input type="checkbox" id="cookieshift-preview-toggle" checked>
											<span><?php esc_html_e( 'Preview', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
										</label>
									</div>
								</div>

								<iframe
									class="cs-preview-overlay-frame"
									id="cookieshift-preview-frame"
									title="<?php echo esc_attr__( 'CookieShift banner preview', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>"
									sandbox="allow-scripts allow-same-origin"
									hidden
								></iframe>

								<form id="cookieshift-consent-form" class="cs-consent__form" novalidate>
									<div class="cs-subpanel is-active" data-cs-panel="appearance">
										<div class="cs-card cs-accordion is-open">
											<button type="button" class="cs-accordion__trigger" aria-expanded="true" aria-controls="cs-acc-layout">
												<span class="cs-accordion__icon cs-accordion__icon--layout" aria-hidden="true"><?php cookieshift_admin_icon_e( 'dashboard', array( 'size' => 22 ) ); ?></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Layout & Positioning', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Banner shape, placement, and surface', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<span class="cs-accordion__chevron" aria-hidden="true"><?php cookieshift_admin_icon_e( 'expand_more', array( 'size' => 20 ) ); ?></span>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-layout">
												<div class="cs-accordion__body">
													<div class="cs-field-group">
														<p class="cs-group-label"><?php esc_html_e( 'Display Layout', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-choice-row cs-option-cards" data-choice="layout">
															<label class="cs-option-card"><input type="radio" name="layout" value="bar"><span class="cs-option-card__title"><?php esc_html_e( 'Bar', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Full-width banner along an edge', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-option-card" data-cs-pro="layout"><input type="radio" name="layout" value="box"><span class="cs-option-card__title"><?php esc_html_e( 'Modal / Box', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Floating card over the page', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-pro-mark" hidden><svg class="cs-pro-mark__icon" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.4"/></svg><span class="cs-pro-badge"><?php esc_html_e( 'Pro', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></span></label>
														</div>
													</div>
													<div class="cs-field-group">
														<p class="cs-group-label"><?php esc_html_e( 'Position On Screen', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-choice-row cs-pills" id="cookieshift-position-bar" data-choice="position-bar">
															<label class="cs-pill"><input type="radio" name="position" value="bottom"><span><?php esc_html_e( 'Bottom', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-pill"><input type="radio" name="position" value="top"><span><?php esc_html_e( 'Top', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														</div>
														<div class="cs-choice-row cs-pills" id="cookieshift-position-modal" data-choice="position-modal" hidden>
															<label class="cs-pill"><input type="radio" name="position" value="bottom-left"><span><?php esc_html_e( 'Bottom Left', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-pill"><input type="radio" name="position" value="bottom-right"><span><?php esc_html_e( 'Bottom Right', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-pill"><input type="radio" name="position" value="top-left"><span><?php esc_html_e( 'Top Left', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-pill"><input type="radio" name="position" value="top-right"><span><?php esc_html_e( 'Top Right', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														</div>
													</div>
													<div class="cs-field-group">
														<p class="cs-group-label"><?php esc_html_e( 'Content layout', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-choice-row cs-option-cards">
															<label class="cs-option-card"><input type="radio" name="contentLayout" value="stacked"><span class="cs-option-card__title"><?php esc_html_e( 'Stacked / Centered', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Text and buttons stacked', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-option-card"><input type="radio" name="contentLayout" value="row"><span class="cs-option-card__title"><?php esc_html_e( 'Row / Horizontal', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Text and actions in one row', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														</div>
													</div>
													<div class="cs-field-grid cs-field-grid--2">
														<div class="cs-field-stack">
															<label for="cookieshift-width-preset"><?php esc_html_e( 'Width', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<div class="cs-field-inline">
																<select id="cookieshift-width-preset" name="widthPreset">
																	<option value="auto"><?php esc_html_e( 'Auto', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																	<option value="480">480</option>
																	<option value="640">640</option>
																	<option value="800">800</option>
																	<option value="custom"><?php esc_html_e( 'Custom', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																</select>
																<span class="cs-pro-mark" data-cs-pro="width" hidden><svg class="cs-pro-mark__icon" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.4"/></svg><span class="cs-pro-badge"><?php esc_html_e( 'Pro', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></span>
															</div>
															<input type="number" id="cookieshift-width-custom" name="widthCustom" min="200" max="3000" step="1" hidden placeholder="480">
														</div>
														<div class="cs-field-stack">
															<p class="cs-group-label"><?php esc_html_e( 'Theme', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
															<div class="cs-choice-row cs-segment">
																<label class="cs-segment__opt"><input type="radio" name="darkMode" value="0"><span><?php esc_html_e( 'Light', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
																<label class="cs-segment__opt"><input type="radio" name="darkMode" value="1"><span><?php esc_html_e( 'Dark', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															</div>
														</div>
													</div>
													<div class="cs-field-grid cs-field-grid--3">
														<div class="cs-field-stack">
															<label for="cookieshift-banner-radius"><?php esc_html_e( 'Banner border radius', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="number" id="cookieshift-banner-radius" name="bannerBorderRadius" min="0" max="48" step="1" value="12">
														</div>
														<div class="cs-field-stack">
															<label for="cookieshift-content-padding"><?php esc_html_e( 'Content padding', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="number" id="cookieshift-content-padding" name="contentPadding" min="0" max="64" step="1" value="12">
														</div>
														<div class="cs-field-stack">
															<label for="cookieshift-font-size"><?php esc_html_e( 'Description / Content font size', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="number" id="cookieshift-font-size" name="fontSize" min="10" max="24" step="1" value="13">
														</div>
													</div>
													<div class="cs-field-grid cs-field-grid--2">
														<div class="cs-field-stack">
															<label for="cookieshift-title-font-size"><?php esc_html_e( 'Heading / Title font size', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="number" id="cookieshift-title-font-size" name="titleFontSize" min="12" max="32" step="1" value="17">
														</div>
														<div class="cs-field-stack">
															<label for="cookieshift-button-font-size"><?php esc_html_e( 'Button font size', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="number" id="cookieshift-button-font-size" name="buttonFontSize" min="10" max="22" step="1" value="13">
														</div>
													</div>
													<div class="cs-field-grid cs-field-grid--2 cs-field-grid--close">
														<div class="cs-field-stack">
															<p class="cs-group-label"><?php esc_html_e( 'Close & revisit', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
															<div class="cs-choice-row cs-choice-row--inline">
																<label class="cs-check"><input type="checkbox" name="showCloseButton" value="1"> <span><?php esc_html_e( 'Show close button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
																<label class="cs-check"><input type="checkbox" name="showRevisitButton" value="1" checked> <span><?php esc_html_e( 'Show revisit consent button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															</div>
														</div>
														<div class="cs-field-stack">
															<label for="cookieshift-close-mode"><?php esc_html_e( 'Close button style', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<select id="cookieshift-close-mode" name="closeButtonMode">
																<option value="icon"><?php esc_html_e( 'Icon', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																<option value="text"><?php esc_html_e( 'Text', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																<option value="both"><?php esc_html_e( 'Icon and text', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
															</select>
														</div>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-colors">
												<span class="cs-accordion__icon cs-accordion__icon--colors" aria-hidden="true"><?php cookieshift_admin_icon_e( 'palette', array( 'size' => 22 ) ); ?></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Colors & Styling', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Theme, background, text, and buttons', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<span class="cs-accordion__chevron" aria-hidden="true"><?php cookieshift_admin_icon_e( 'expand_more', array( 'size' => 20 ) ); ?></span>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-colors">
												<div class="cs-accordion__body">
													<div class="cs-color-grid cs-color-grid--base">
														<?php
														cookieshift_render_color_field( array( 'name' => 'themeColor', 'label' => __( 'Theme / Primary', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#2563eb' ) );
														cookieshift_render_color_field( array( 'name' => 'backgroundColor', 'label' => __( 'Background', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#ffffff' ) );
														cookieshift_render_color_field( array( 'name' => 'textColor', 'label' => __( 'Text', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#111827' ) );
														cookieshift_render_color_field( array( 'name' => 'borderColor', 'label' => __( 'Border', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#e5e7eb' ) );
														?>
													</div>
													<div class="cs-btn-color-group">
														<strong class="cs-btn-color-group__title"><?php esc_html_e( 'Accept button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></strong>
														<div class="cs-color-grid cs-color-grid--buttons">
															<?php
															cookieshift_render_color_field( array( 'name' => 'acceptButtonBackground', 'label' => __( 'Background', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#2563eb', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'acceptButtonTextColor', 'label' => __( 'Text', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#ffffff', 'omit' => true, 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															?>
														</div>
													</div>
													<div class="cs-btn-color-group">
														<strong class="cs-btn-color-group__title"><?php esc_html_e( 'Reject button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></strong>
														<div class="cs-color-grid cs-color-grid--buttons">
															<?php
															cookieshift_render_color_field( array( 'name' => 'rejectButtonBackground', 'label' => __( 'Background', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#ffffff', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'rejectButtonTextColor', 'label' => __( 'Text', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#111827', 'omit' => true, 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															?>
														</div>
													</div>
													<div class="cs-btn-color-group">
														<strong class="cs-btn-color-group__title"><?php esc_html_e( 'Customize button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></strong>
														<div class="cs-color-grid cs-color-grid--buttons">
															<?php
															cookieshift_render_color_field( array( 'name' => 'customizeButtonBackground', 'label' => __( 'Background', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#ffffff', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'customizeButtonTextColor', 'label' => __( 'Text', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#111827', 'omit' => true, 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															?>
														</div>
													</div>
													<div class="cs-btn-color-group cs-pro-feature" data-cs-pro="hoverColors">
														<strong class="cs-btn-color-group__title">
															<?php esc_html_e( 'Hover colours', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>
															<span class="cs-pro-mark"><svg class="cs-pro-mark__icon" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.4"/></svg><span class="cs-pro-badge"><?php esc_html_e( 'Pro', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></span>
														</strong>
														<p class="cs-field-hint"><?php esc_html_e( 'Customize button hover backgrounds and text colours with CookieShift Pro.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-color-grid cs-color-grid--buttons cs-pro-locked-fields">
															<?php
															cookieshift_render_color_field( array( 'name' => 'acceptButtonHoverBackground', 'label' => __( 'Accept hover bg', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#1d4ed8', 'omit' => true, 'pro_field' => 'hoverColors', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'acceptButtonHoverTextColor', 'label' => __( 'Accept hover text', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#ffffff', 'omit' => true, 'pro_field' => 'hoverColors', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'rejectButtonHoverBackground', 'label' => __( 'Reject hover bg', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#f3f4f6', 'omit' => true, 'pro_field' => 'hoverColors', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'rejectButtonHoverTextColor', 'label' => __( 'Reject hover text', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#111827', 'omit' => true, 'pro_field' => 'hoverColors', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'customizeButtonHoverBackground', 'label' => __( 'Customize hover bg', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#f3f4f6', 'omit' => true, 'pro_field' => 'hoverColors', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															cookieshift_render_color_field( array( 'name' => 'customizeButtonHoverTextColor', 'label' => __( 'Customize hover text', 'cookieshift-cookie-consent-banner-compliance-manager' ), 'value' => '#111827', 'omit' => true, 'pro_field' => 'hoverColors', 'label_class' => 'cs-color-field__label cs-color-field__label--sm' ) );
															?>
														</div>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-buttons">
												<span class="cs-accordion__icon cs-accordion__icon--buttons" aria-hidden="true"><?php cookieshift_admin_icon_e( 'smart_button', array( 'size' => 22 ) ); ?></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Buttons & Call To Actions', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Variants and corner radius', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<span class="cs-accordion__chevron" aria-hidden="true"><?php cookieshift_admin_icon_e( 'expand_more', array( 'size' => 20 ) ); ?></span>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-buttons">
												<div class="cs-accordion__body">
													<div class="cs-field-grid cs-field-grid--2">
														<div class="cs-field-stack">
															<p class="cs-group-label"><?php esc_html_e( 'First-layer banner buttons', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
															<div class="cs-choice-row cs-choice-row--stack">
																<label class="cs-check"><input type="checkbox" name="btnAcceptEnabled" value="1" checked> <span><?php esc_html_e( 'Show Accept / Okay button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
																<label class="cs-check"><input type="checkbox" name="btnRejectEnabled" value="1" checked> <span><?php esc_html_e( 'Show Reject All', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
																<label class="cs-check"><input type="checkbox" name="btnCustomizeEnabled" value="1" checked> <span><?php esc_html_e( 'Show Customize', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															</div>
														</div>
														<div class="cs-field-stack">
															<label for="cookieshift-accept-action"><?php esc_html_e( 'Accept / Okay button action', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<select id="cookieshift-accept-action" name="acceptButtonAction">
																<option value="accept_all"><?php esc_html_e( 'Accept All — grant all enabled optional categories', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																<option value="necessary_only"><?php esc_html_e( 'Necessary only — do not grant optional consent', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																<option value="dismiss"><?php esc_html_e( 'Dismiss — close banner without writing optional consent', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
															</select>
															<p class="cs-field-hint"><?php esc_html_e( 'The button label (for example “Okay”) is separate from this action. Changing the label does not change consent behavior.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
															<p class="cs-field-hint"><?php esc_html_e( 'At least Accept/Okay or Customize must stay enabled on the first-layer banner so visitors can complete consent.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
															<p class="cs-field-hint cs-field-warn" id="cookieshift-button-visibility-warn" hidden><?php esc_html_e( 'This combination leaves visitors without a valid consent path. Accept All has been kept enabled.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														</div>
													</div>
													<div class="cs-field-group cs-field-group--divided">
														<p class="cs-group-label"><?php esc_html_e( 'Preference panel buttons', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-choice-row cs-choice-row--inline">
															<label class="cs-check"><input type="checkbox" name="btnPrefRejectEnabled" value="1" checked> <span><?php esc_html_e( 'Show Reject All button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-check"><input type="checkbox" name="btnPrefAcceptEnabled" value="1" checked> <span><?php esc_html_e( 'Show Accept All button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
															<label class="cs-check"><input type="checkbox" name="btnPrefSaveEnabled" value="1" checked> <span><?php esc_html_e( 'Show Save Preferences button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														</div>
														<p class="cs-field-hint"><?php esc_html_e( 'Controls the preference side panel only. Uses the same labels configured under Content (for example Accept All can display as “Okay”). Hiding Reject All or Save Preferences creates a simpler panel — it does not provide a Reject All choice or granular save when those buttons are hidden.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<p class="cs-field-hint cs-field-warn" id="cookieshift-pref-button-visibility-warn" hidden><?php esc_html_e( 'The preference panel needs at least Accept All or Save Preferences. Accept All has been kept enabled.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
													<div class="cs-field-grid cs-field-grid--2 cs-field-group--divided">
														<div class="cs-field-stack">
															<p class="cs-group-label"><?php esc_html_e( 'Button order', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
															<ul class="cs-button-order" id="cookieshift-button-order" aria-label="<?php esc_attr_e( 'Banner button order', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
																<li data-role="customize"><span><?php esc_html_e( 'Customize', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-button-order__actions"><button type="button" data-order-up aria-label="<?php esc_attr_e( 'Move up', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">↑</button><button type="button" data-order-down aria-label="<?php esc_attr_e( 'Move down', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">↓</button></span></li>
																<li data-role="reject"><span><?php esc_html_e( 'Reject all', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-button-order__actions"><button type="button" data-order-up aria-label="<?php esc_attr_e( 'Move up', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">↑</button><button type="button" data-order-down aria-label="<?php esc_attr_e( 'Move down', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">↓</button></span></li>
																<li data-role="accept"><span><?php esc_html_e( 'Accept all', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span><span class="cs-button-order__actions"><button type="button" data-order-up aria-label="<?php esc_attr_e( 'Move up', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">↑</button><button type="button" data-order-down aria-label="<?php esc_attr_e( 'Move down', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">↓</button></span></li>
															</ul>
															<input type="hidden" name="buttonOrder" id="cookieshift-button-order-value" value="customize,reject,accept">
														</div>
														<div class="cs-field-grid cs-field-grid--2 cs-field-grid--variants">
															<div class="cs-field-stack">
																<label for="cookieshift-accept-variant"><?php esc_html_e( 'Accept variant', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
																<select id="cookieshift-accept-variant" name="acceptButtonVariant">
																	<option value="filled"><?php esc_html_e( 'Filled', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																	<option value="outline"><?php esc_html_e( 'Outline', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																	<option value="ghost"><?php esc_html_e( 'Ghost / Text', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																</select>
															</div>
															<div class="cs-field-stack">
																<label for="cookieshift-reject-variant"><?php esc_html_e( 'Reject variant', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
																<select id="cookieshift-reject-variant" name="rejectButtonVariant">
																	<option value="filled"><?php esc_html_e( 'Filled', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																	<option value="outline" selected><?php esc_html_e( 'Outline', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																	<option value="ghost"><?php esc_html_e( 'Ghost / Text', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																</select>
															</div>
															<div class="cs-field-stack">
																<label for="cookieshift-customize-variant"><?php esc_html_e( 'Customize variant', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
																<select id="cookieshift-customize-variant" name="customizeButtonVariant">
																	<option value="filled"><?php esc_html_e( 'Filled', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																	<option value="outline" selected><?php esc_html_e( 'Outline', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																	<option value="ghost"><?php esc_html_e( 'Ghost / Text', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
																</select>
															</div>
															<div class="cs-field-stack">
																<label for="cookieshift-button-radius"><?php esc_html_e( 'Button radius', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
																<input type="number" id="cookieshift-button-radius" name="buttonRadius" min="0" max="30" step="1" value="10">
															</div>
														</div>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-prefs">
												<span class="cs-accordion__icon cs-accordion__icon--prefs" aria-hidden="true"><?php cookieshift_admin_icon_e( 'tune', array( 'size' => 22 ) ); ?></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Preference Panel', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'How visitors manage categories', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<span class="cs-accordion__chevron" aria-hidden="true"><?php cookieshift_admin_icon_e( 'expand_more', array( 'size' => 20 ) ); ?></span>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-prefs">
												<div class="cs-accordion__body">
													<div class="cs-choice-row cs-pills">
														<label class="cs-pill"><input type="radio" name="preferencesPanel" value="sidebar"><span><?php esc_html_e( 'Sidebar', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="preferencesPanel" value="modal"><span><?php esc_html_e( 'Modal', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="preferencesPanel" value="inline"><span><?php esc_html_e( 'Inline', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="preferencesPanel" value="pushdown"><span><?php esc_html_e( 'Top pushdown', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
													</div>
													<div class="cs-choice-row cs-choice-row--stack">
														<label class="cs-check"><input type="checkbox" name="stickyPreferenceFooter" value="1"> <span><?php esc_html_e( 'Sticky preference footer actions', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<label class="cs-check"><input type="checkbox" name="categoriesOnFirstLayer" value="1"> <span><?php esc_html_e( 'Show category toggles on the first-layer banner', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion cs-pro-feature" data-cs-pro="customCss">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-css">
												<span class="cs-accordion__icon cs-accordion__icon--css" aria-hidden="true"><?php cookieshift_admin_icon_e( 'code', array( 'size' => 22 ) ); ?></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Custom CSS', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?> <span class="cs-pro-mark"><svg class="cs-pro-mark__icon" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.4"/></svg><span class="cs-pro-badge"><?php esc_html_e( 'Pro', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></span></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Advanced styling applied to the live banner', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<span class="cs-accordion__chevron" aria-hidden="true"><?php cookieshift_admin_icon_e( 'expand_more', array( 'size' => 20 ) ); ?></span>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-css">
												<div class="cs-accordion__body">
													<p class="cs-field-hint cs-pro-locked-hint" id="cookieshift-custom-css-lock-hint"><?php esc_html_e( 'Custom CSS is available on CookieShift Pro. Upgrade to add your own banner styles.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													<div class="cs-field-row cs-pro-locked-fields">
														<label for="cookieshift-custom-css"><?php esc_html_e( 'Custom CSS', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cookieshift-custom-css" name="customCss" rows="6" maxlength="20000" placeholder=".cookieshift-premium-shell { }" data-cs-pro-field="customCss"></textarea>
														<span class="cs-field-hint"><?php esc_html_e( 'Only banner-scoped selectors are recommended. Invalid CSS is ignored by the browser.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													</div>
												</div>
											</div>
										</div>

									</div>

									<div class="cs-subpanel" data-cs-panel="content" hidden>
										<div class="cs-card cs-accordion is-open" data-cs-content-acc="banner-copy">
											<button type="button" class="cs-accordion__trigger" aria-expanded="true" aria-controls="cs-acc-content-banner-copy">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Banner copy', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Title, description, and primary actions', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-content-banner-copy">
												<div class="cs-accordion__body">
													<div class="cs-field-inline-hint">
														<div class="cs-field-stack">
															<label for="cs-copy-title"><?php esc_html_e( 'Banner title', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-title" name="copyTitle" maxlength="500">
														</div>
														<p class="cs-field-hint"><?php esc_html_e( 'Leave empty to hide the title on the banner.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs_copy_subtitle"><?php esc_html_e( 'Banner message', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<p class="cs-field-hint"><?php esc_html_e( 'Use the WordPress editor for formatted text, links, and lists. Leave empty to hide the message.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-wp-editor" id="cookieshift-banner-message-editor">
															<?php
															wp_editor(
																'',
																'cs_copy_subtitle',
																array(
																	'textarea_name' => 'copySubtitle',
																	'textarea_rows' => 8,
																	'media_buttons' => false,
																	'drag_drop_upload' => false,
																	'teeny'         => false,
																	'quicktags'     => true,
																	'tinymce'       => array(
																		'toolbar1'      => 'formatselect,bold,italic,underline,bullist,numlist,link,unlink,blockquote,undo,redo,removeformat',
																		'toolbar2'      => '',
																		'wordpress_adv_hidden' => true,
																		'content_css'   => false,
																		'resize'        => true,
																		'menubar'       => false,
																		'branding'      => false,
																		'statusbar'     => true,
																	),
																	'editor_class'  => 'cookieshift-banner-message',
																	'editor_height' => 160,
																)
															);
															?>
														</div>
													</div>
													<div class="cs-field-grid cs-field-grid--3">
														<div class="cs-field-stack">
															<label for="cs-copy-accept"><?php esc_html_e( 'Accept / Okay button label', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-accept" name="copyAccept" maxlength="500" placeholder="<?php esc_attr_e( 'Accept All', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-reject"><?php esc_html_e( 'Reject All button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-reject" name="copyReject" maxlength="500">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-customize"><?php esc_html_e( 'Customize button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-customize" name="copyCustomize" maxlength="500">
														</div>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion" data-cs-content-acc="prefs">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-content-prefs">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Preference Center Copy', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Title and overview description', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-content-prefs">
												<div class="cs-accordion__body">
													<div class="cs-field-stack">
														<label for="cs-copy-modal-title"><?php esc_html_e( 'Preference Center title', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<input type="text" id="cs-copy-modal-title" name="copyModalTitle" maxlength="500">
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-copy-pref-intro"><?php esc_html_e( 'Preference Center description', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-copy-pref-intro" name="copyPrefIntro" rows="4" maxlength="5000" data-cs-rich="1" placeholder="<?php echo esc_attr__( 'We use cookies to help you navigate efficiently and perform certain functions. You can find detailed information about all cookies under each consent category below. Necessary cookies are always active. Optional cookies are used according to your consent choices.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>"></textarea>
														<p class="cs-field-hint"><?php esc_html_e( 'Shown inside the preference center. Supports basic HTML (paragraphs, links, lists). Does not replace the first-layer banner description.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion" data-cs-content-acc="panel-labels">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-content-panel-labels">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Action & panel labels', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Secondary buttons and preference panel chrome', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-content-panel-labels">
												<div class="cs-accordion__body">
													<div class="cs-field-grid cs-field-grid--3">
														<div class="cs-field-stack">
															<label for="cs-copy-save"><?php esc_html_e( 'Save Preferences button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-save" name="copySave" maxlength="500">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-close"><?php esc_html_e( 'Close button', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-close" name="copyClose" maxlength="500">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-back"><?php esc_html_e( 'Back', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-back" name="copyBack" maxlength="500">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-manage"><?php esc_html_e( 'Manage preferences', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-manage" name="copyManage" maxlength="500">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-later"><?php esc_html_e( 'Later', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-later" name="copyLater" maxlength="500">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-show-more"><?php esc_html_e( 'Show more label', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-show-more" name="copyShowMore" maxlength="120">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-show-less"><?php esc_html_e( 'Show less label', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-show-less" name="copyShowLess" maxlength="120">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-always-on"><?php esc_html_e( 'Always active', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-always-on" name="copyAlwaysOn" maxlength="80">
															<p class="cs-field-hint"><?php esc_html_e( 'Also used as the Necessary category always-active label unless overridden below.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-this-website"><?php esc_html_e( 'This website', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-this-website" name="copyThisWebsite" maxlength="200">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-do-not-sell"><?php esc_html_e( 'Do not sell', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-do-not-sell" name="copyDoNotSell" maxlength="500">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-consent-details"><?php esc_html_e( 'Consent Details', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-consent-details" name="copyConsentDetails" maxlength="200">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-consent-id"><?php esc_html_e( 'Consent ID', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-consent-id" name="copyConsentId" maxlength="120">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-consent-date"><?php esc_html_e( 'Consent Date', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-consent-date" name="copyConsentDate" maxlength="120">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-copy"><?php esc_html_e( 'Copy', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-copy" name="copyCopy" maxlength="80">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-copied"><?php esc_html_e( 'Copied', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-copied" name="copyCopied" maxlength="80">
														</div>
														<div class="cs-field-stack">
															<label for="cs-copy-copy-failed"><?php esc_html_e( 'Copy failed', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-copy-failed" name="copyCopyFailed" maxlength="120">
														</div>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion" data-cs-content-acc="legal-links">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-content-legal-links">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Legal Links', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Privacy policy, cookie policy, and language switcher', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-content-legal-links">
												<div class="cs-accordion__body">
													<label class="cs-check"><input type="checkbox" name="showPrivacyLink" value="1"> <span><?php esc_html_e( 'Show privacy policy link', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
													<div id="cookieshift-privacy-fields" hidden>
														<div class="cs-field-stack">
															<label for="cookieshift-privacy-page"><?php esc_html_e( 'Privacy policy WordPress page', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<select id="cookieshift-privacy-page" name="privacyPageId">
																<option value="0"><?php esc_html_e( '— Custom URL / none —', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
															</select>
															<p class="cs-field-hint"><?php esc_html_e( 'Select an existing WordPress page. Its permalink becomes the privacy policy URL. Edit the page with the normal WordPress block editor.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														</div>
														<div class="cs-choice-row cs-choice-row--inline">
															<button type="button" class="button" id="cookieshift-privacy-create-page"><?php esc_html_e( 'Create Privacy Policy page', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
															<a class="button" id="cookieshift-privacy-edit-page" href="#" target="_blank" rel="noopener noreferrer" hidden><?php esc_html_e( 'Edit in WordPress editor', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
														</div>
														<p class="cs-field-hint cs-field-warn" id="cookieshift-privacy-page-warn" hidden><?php esc_html_e( 'The selected page is not publicly published. Visitors may not be able to open the privacy policy link.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-field-stack cs-field-stack--url">
															<label for="cookieshift-privacy-url"><?php esc_html_e( 'Privacy policy URL', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="url" id="cookieshift-privacy-url" name="privacyLinkUrl" maxlength="500" placeholder="https://">
														</div>
														<p class="cs-field-hint cs-field-warn" id="cookieshift-privacy-url-warn" hidden><?php esc_html_e( 'Privacy policy link is enabled but the URL is missing or invalid. Add a valid https:// URL or select a published WordPress page.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
														<div class="cs-field-stack">
															<label for="cs-copy-revisit"><?php esc_html_e( 'Privacy link text', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
															<input type="text" id="cs-copy-revisit" name="copyRevisit" maxlength="500">
														</div>
													</div>
													<label class="cs-check"><input type="checkbox" name="showCookiePolicyLink" value="1"> <span><?php esc_html_e( 'Show cookie policy link', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
													<div id="cookieshift-cookie-policy-fields" hidden>
														<div class="cs-field-grid cs-field-grid--2">
															<div class="cs-field-stack cs-field-stack--url">
																<label for="cookieshift-cookie-policy-url"><?php esc_html_e( 'Cookie policy URL', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
																<input type="url" id="cookieshift-cookie-policy-url" name="cookiePolicyUrl" maxlength="500" placeholder="https://">
															</div>
															<div class="cs-field-stack">
																<label for="cs-copy-cookie-policy"><?php esc_html_e( 'Cookie policy text', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
																<input type="text" id="cs-copy-cookie-policy" name="copyCookiePolicy" maxlength="500">
															</div>
														</div>
													</div>
													<div class="cs-field-inline-hint">
														<label class="cs-check"><input type="checkbox" name="showLanguageSwitcher" value="1"> <span><?php esc_html_e( 'Show language switcher', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<p class="cs-field-hint"><?php esc_html_e( 'Let visitors manually change the banner language. Auto-detection and translations still apply when hidden.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion" data-cs-content-acc="legal-copy">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-content-legal-copy">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Legal & extended copy', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Optional extended disclosures', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-content-legal-copy">
												<div class="cs-accordion__body">
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-copy-general-banner"><?php esc_html_e( 'General / extended HTML', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-copy-general-banner" name="copyGeneralBannerDescription" rows="4" maxlength="5000" data-cs-rich="1" placeholder="<?php echo esc_attr( '<p>' . __( 'Optional HTML…', 'cookieshift-cookie-consent-banner-compliance-manager' ) . '</p>' ); ?>"></textarea>
														<p class="cs-field-hint"><?php esc_html_e( 'Optional extended disclosure HTML stored with the English locale. Preference Center description above is the dedicated preference-center intro.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion" data-cat="necessary" data-cs-content-acc="necessary">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-cat-necessary">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Necessary', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><span class="cs-lock-toggle" aria-disabled="true"><?php esc_html_e( 'Always active', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-cat-necessary">
												<div class="cs-accordion__body">
													<div class="cs-field-stack">
														<label for="cs-cat-necessary-title"><?php esc_html_e( 'Title', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<input type="text" id="cs-cat-necessary-title" name="catNecessaryTitle" maxlength="200">
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-necessary-desc"><?php esc_html_e( 'Description', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-necessary-desc" name="catNecessaryDescription" rows="3" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-necessary-legal"><?php esc_html_e( 'Legal / helper', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-necessary-legal" name="catNecessaryLegal" rows="2" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
													<div class="cs-field-stack">
														<label for="cs-cat-necessary-always"><?php esc_html_e( 'Always active label', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<input type="text" id="cs-cat-necessary-always" name="catNecessaryAlways" maxlength="80">
													</div>
												</div>
											</div>
										</div>
										<div class="cs-card cs-accordion" data-cat="analytics" data-cs-content-acc="analytics">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-cat-analytics">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Analytics', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Optional category', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-cat-analytics">
												<div class="cs-accordion__body">
													<div class="cs-field-inline-hint">
														<label class="cs-check"><input type="checkbox" name="catAnalyticsEnabled" value="1" checked> <span><?php esc_html_e( 'Enable Analytics category', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<p class="cs-field-hint"><?php esc_html_e( 'When disabled, Analytics is hidden from the banner and preference center and cannot receive consent.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
													<div class="cs-field-stack">
														<label for="cs-cat-analytics-title"><?php esc_html_e( 'Title', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<input type="text" id="cs-cat-analytics-title" name="catAnalyticsTitle" maxlength="200">
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-analytics-desc"><?php esc_html_e( 'Description', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-analytics-desc" name="catAnalyticsDescription" rows="3" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-analytics-legal"><?php esc_html_e( 'Legal / helper', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-analytics-legal" name="catAnalyticsLegal" rows="2" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
												</div>
											</div>
										</div>
										<div class="cs-card cs-accordion" data-cat="marketing" data-cs-content-acc="marketing">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-cat-marketing">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Marketing', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Optional category', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-cat-marketing">
												<div class="cs-accordion__body">
													<div class="cs-field-inline-hint">
														<label class="cs-check"><input type="checkbox" name="catMarketingEnabled" value="1" checked> <span><?php esc_html_e( 'Enable Marketing category', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<p class="cs-field-hint"><?php esc_html_e( 'When disabled, Marketing is hidden from the banner and preference center and cannot receive consent.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
													<div class="cs-field-stack">
														<label for="cs-cat-marketing-title"><?php esc_html_e( 'Title', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<input type="text" id="cs-cat-marketing-title" name="catMarketingTitle" maxlength="200">
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-marketing-desc"><?php esc_html_e( 'Description', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-marketing-desc" name="catMarketingDescription" rows="3" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-marketing-legal"><?php esc_html_e( 'Legal / helper', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-marketing-legal" name="catMarketingLegal" rows="2" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
												</div>
											</div>
										</div>
										<div class="cs-card cs-accordion" data-cat="preferences" data-cs-content-acc="preferences">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-cat-preferences">
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Preferences', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Optional category', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-cat-preferences">
												<div class="cs-accordion__body">
													<div class="cs-field-inline-hint">
														<label class="cs-check"><input type="checkbox" name="catPreferencesEnabled" value="1" checked> <span><?php esc_html_e( 'Enable Preferences category', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
														<p class="cs-field-hint"><?php esc_html_e( 'When disabled, Preferences is hidden from the banner and preference center and cannot receive consent.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
													<div class="cs-field-stack">
														<label for="cs-cat-preferences-title"><?php esc_html_e( 'Title', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<input type="text" id="cs-cat-preferences-title" name="catPreferencesTitle" maxlength="200">
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-preferences-desc"><?php esc_html_e( 'Description', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-preferences-desc" name="catPreferencesDescription" rows="3" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
													<div class="cs-field-stack cs-field-stack--full">
														<label for="cs-cat-preferences-legal"><?php esc_html_e( 'Legal / helper', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<textarea id="cs-cat-preferences-legal" name="catPreferencesLegal" rows="2" maxlength="5000" data-cs-rich="1"></textarea>
													</div>
												</div>
											</div>
										</div>
									</div>

									<div class="cs-subpanel" data-cs-panel="languages" hidden>
										<div class="cs-card">
											<h3><?php esc_html_e( 'Languages', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
											<p class="cs-consent__lede"><?php esc_html_e( 'Add languages, set a default, and translate every visitor-facing string. On monolingual WordPress sites, the live banner follows the WordPress site language when that language is enabled (for example Italian on an it-IT site).', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
											<p class="cs-field-hint"><?php esc_html_e( 'Translate banner labels, preference centre copy, and category titles/descriptions here. Translate individual cookie names, durations, and descriptions in Cookie Manager (per cookie → Translations). Missing translations fall back to the default language.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
											<p class="cs-field-hint" id="cookieshift-live-locale-hint" aria-live="polite"></p>
											<div class="cs-field-row">
												<label for="cookieshift-default-language"><?php esc_html_e( 'Default language', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
												<select id="cookieshift-default-language" name="defaultLanguage">
													<option value="en"><?php esc_html_e( 'English', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
												</select>
											</div>
											<div class="cs-field-row">
												<label for="cookieshift-preview-language"><?php esc_html_e( 'Preview language', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
												<select id="cookieshift-preview-language" name="previewLanguage">
													<option value="en"><?php esc_html_e( 'English', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
												</select>
												<span class="cs-field-hint"><?php esc_html_e( 'Preview should match the live visitor language. Changing Default language and saving updates the live banner.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
											</div>
											<div class="cs-lang-add">
												<label class="screen-reader-text" for="cookieshift-new-lang"><?php esc_html_e( 'Language code', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
												<input type="text" id="cookieshift-new-lang" maxlength="12" placeholder="<?php esc_attr_e( 'Language code (e.g. fr)', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
												<button type="button" class="cs-btn cs-btn--secondary" id="cookieshift-add-lang"><?php esc_html_e( 'Add Language', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
											</div>
											<table class="cs-lang-table">
												<thead>
													<tr>
														<th><?php esc_html_e( 'Language', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
														<th><?php esc_html_e( 'Code', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
														<th><?php esc_html_e( 'Default', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
														<th><?php esc_html_e( 'Completion', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
														<th><?php esc_html_e( 'Edit Content', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
														<th><?php esc_html_e( 'Delete', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
													</tr>
												</thead>
												<tbody id="cookieshift-lang-rows"></tbody>
											</table>
											<div id="cookieshift-lang-editor" hidden>
												<div class="cs-lang-editor__head">
													<h3 id="cookieshift-lang-editor-title"></h3>
													<div class="cs-lang-editor__actions">
														<button type="button" class="cs-btn cs-btn--ghost" id="cookieshift-lang-copy-en"><?php esc_html_e( 'Copy from English', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
														<button type="button" class="cs-btn cs-btn--ghost" id="cookieshift-lang-reset"><?php esc_html_e( 'Reset this language', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
													</div>
												</div>
												<p class="cs-lang-completion" id="cookieshift-lang-completion" aria-live="polite"></p>
												<div class="cs-lang-accordion-group" id="cookieshift-lang-accordion">
												<?php
												$cs_tr_sections = function_exists( 'cookieshift_translation_admin_sections' ) ? cookieshift_translation_admin_sections() : array();
												$cs_tr_labels   = function_exists( 'cookieshift_translation_key_labels' ) ? cookieshift_translation_key_labels() : array();
												$cs_lang_first  = true;
												foreach ( $cs_tr_sections as $section_id => $section ) :
													$section_label = isset( $section['label'] ) ? (string) $section['label'] : $section_id;
													$section_keys  = isset( $section['keys'] ) && is_array( $section['keys'] ) ? $section['keys'] : array();
													$panel_id      = 'cs-acc-lang-' . preg_replace( '/[^a-z0-9_-]/i', '', (string) $section_id );
													$is_open       = $cs_lang_first;
													$cs_lang_first = false;
													?>
												<div class="cs-card cs-accordion<?php echo $is_open ? ' is-open' : ''; ?>" data-cs-lang-acc="<?php echo esc_attr( $section_id ); ?>">
													<button type="button" class="cs-accordion__trigger" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
														<span class="cs-accordion__text">
															<span class="cs-accordion__title"><?php echo esc_html( $section_label ); ?></span>
														</span>
														<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
													</button>
													<div class="cs-accordion__panel" id="<?php echo esc_attr( $panel_id ); ?>">
														<div class="cs-accordion__body">
														<?php foreach ( $section_keys as $tr_key ) :
															$tr_label = isset( $cs_tr_labels[ $tr_key ] ) ? $cs_tr_labels[ $tr_key ] : $tr_key;
															$field_id = 'cs-lang-' . preg_replace( '/[^a-z0-9_-]/i', '', (string) $tr_key );
															$is_long  = in_array( $tr_key, array( 'subtitle', 'privacyRightsIntro', 'optOutInstructions', 'noProvidersInCategory', 'noCookiesForProvider' ), true );
															$is_rich  = in_array( $tr_key, array( 'subtitle', 'privacyRightsIntro', 'optOutInstructions' ), true );
															?>
														<div class="cs-field-row<?php echo $is_rich ? ' cs-field-row--editor' : ''; ?>">
															<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $tr_label ); ?></label>
															<?php if ( $is_long ) : ?>
															<textarea id="<?php echo esc_attr( $field_id ); ?>" data-lang-key="<?php echo esc_attr( $tr_key ); ?>" rows="3" maxlength="5000"<?php echo $is_rich ? ' data-cs-rich="1"' : ''; ?>></textarea>
															<?php else : ?>
															<input type="text" id="<?php echo esc_attr( $field_id ); ?>" data-lang-key="<?php echo esc_attr( $tr_key ); ?>" maxlength="500">
															<?php endif; ?>
														</div>
														<?php endforeach; ?>
														</div>
													</div>
												</div>
												<?php endforeach; ?>
												<?php
												$cs_lang_cats = array(
													'necessary'   => __( 'Necessary', 'cookieshift-cookie-consent-banner-compliance-manager' ),
													'analytics'   => __( 'Analytics', 'cookieshift-cookie-consent-banner-compliance-manager' ),
													'marketing'   => __( 'Marketing', 'cookieshift-cookie-consent-banner-compliance-manager' ),
													'preferences' => __( 'Preferences', 'cookieshift-cookie-consent-banner-compliance-manager' ),
												);
												foreach ( $cs_lang_cats as $cat_slug => $cat_label ) :
													$panel_id = 'cs-acc-lang-cat-' . $cat_slug;
													?>
												<div class="cs-card cs-accordion" data-cs-lang-acc="cat-<?php echo esc_attr( $cat_slug ); ?>">
													<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
														<span class="cs-accordion__text">
															<span class="cs-accordion__title"><?php echo esc_html( $cat_label ); ?></span>
														</span>
														<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
													</button>
													<div class="cs-accordion__panel" id="<?php echo esc_attr( $panel_id ); ?>">
														<div class="cs-accordion__body">
															<div class="cs-field-row"><label for="cs-lang-<?php echo esc_attr( $cat_slug ); ?>-title"><?php echo esc_html( sprintf( /* translators: %s: category name */ __( '%s title', 'cookieshift-cookie-consent-banner-compliance-manager' ), $cat_label ) ); ?></label><input type="text" id="cs-lang-<?php echo esc_attr( $cat_slug ); ?>-title" data-lang-cat="<?php echo esc_attr( $cat_slug ); ?>" data-lang-field="title" maxlength="200"></div>
															<div class="cs-field-row cs-field-row--editor"><label for="cs-lang-<?php echo esc_attr( $cat_slug ); ?>-desc"><?php echo esc_html( sprintf( /* translators: %s: category name */ __( '%s description', 'cookieshift-cookie-consent-banner-compliance-manager' ), $cat_label ) ); ?></label><textarea id="cs-lang-<?php echo esc_attr( $cat_slug ); ?>-desc" data-lang-cat="<?php echo esc_attr( $cat_slug ); ?>" data-lang-field="description" rows="3" maxlength="2000" data-cs-rich="1"></textarea></div>
															<?php if ( 'necessary' === $cat_slug ) : ?>
															<div class="cs-field-row"><label for="cs-lang-necessary-always"><?php esc_html_e( 'Necessary always-active label', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label><input type="text" id="cs-lang-necessary-always" data-lang-cat="necessary" data-lang-field="alwaysActiveLabel" maxlength="80"></div>
															<?php endif; ?>
														</div>
													</div>
												</div>
												<?php endforeach; ?>
												</div>
											</div>
										</div>
										<?php if ( ! cookieshift_banner_pro_unlocked() ) : ?>
										<div class="cs-info-panel cs-info-panel--info cs-languages-pro" id="cookieshift-languages-pro">
											<div class="cs-info-panel__header">
												<span class="dashicons dashicons-translation" aria-hidden="true"></span>
												<strong><?php esc_html_e( 'Need more languages?', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></strong>
											</div>
											<p class="cs-info-panel__message"><?php esc_html_e( 'Add additional languages, automatic language selection and geo-targeted localization with CookieShift Pro.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
											<div class="cs-compliance-pro__actions">
												<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Explore Pro', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
											</div>
										</div>
										<?php endif; ?>
									</div>

									<div class="cs-subpanel" data-cs-panel="compliance" hidden>
										<div class="cs-card cs-compliance-card">
											<div class="cs-compliance-block">
												<div class="cs-field-stack">
													<label for="cookieshift-compliance-mode"><?php esc_html_e( 'Compliance mode', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
													<select id="cookieshift-compliance-mode" name="complianceMode">
														<option value="GDPR"><?php esc_html_e( 'GDPR', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
														<option value="CCPA"><?php esc_html_e( 'CCPA', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
														<option value="GLOBAL"><?php esc_html_e( 'Global Law', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></option>
													</select>
												</div>
												<p class="cs-field-hint cs-compliance-hint" id="cookieshift-compliance-hint" aria-live="polite"></p>
											</div>
											<div class="cs-compliance-block cs-compliance-block--divided" data-cs-compliance-show="GDPR,GLOBAL">
												<div class="cs-field-inline-hint">
													<label class="cs-check"><input type="checkbox" name="strictMode" value="1" checked> <span><?php esc_html_e( 'Strict mode', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
													<p class="cs-field-hint"><?php esc_html_e( 'Block non-essential cookies until the visitor makes a choice.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
												</div>
											</div>
											<div class="cs-compliance-block cs-compliance-block--divided" data-cs-compliance-show="CCPA,GLOBAL">
												<div class="cs-field-inline-hint">
													<label class="cs-check"><input type="checkbox" name="doNotSellEnabled" value="1"> <span><?php esc_html_e( 'Do Not Sell / Share', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
													<p class="cs-field-hint"><?php esc_html_e( 'Show privacy-choice / opt-out actions in the banner and Privacy Center.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
												</div>
											</div>
											<div class="cs-compliance-block cs-compliance-block--divided" data-cs-compliance-show="GDPR,CCPA,GLOBAL">
												<div class="cs-field-grid cs-field-grid--2">
													<div class="cs-field-stack">
														<label for="cookieshift-expiration" id="cookieshift-expiration-label"><?php esc_html_e( 'Consent expiration', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<select id="cookieshift-expiration" name="consentExpirationDays">
															<option value="30">30</option>
															<option value="90">90</option>
															<option value="180">180</option>
															<option value="365">365</option>
														</select>
													</div>
													<div class="cs-field-stack">
														<label for="cookieshift-policy-version"><?php esc_html_e( 'Consent policy version', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
														<input type="number" id="cookieshift-policy-version" name="consentPolicyVersion" min="1" max="9999" step="1" value="1">
														<p class="cs-field-hint"><?php esc_html_e( 'Increase this after material policy changes to re-prompt visitors who already consented.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
													</div>
												</div>
											</div>
											<div class="cs-compliance-block cs-compliance-block--divided">
												<p class="cs-group-label"><?php esc_html_e( 'Consent behavior', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
												<div class="cs-field-inline-hint">
													<label class="cs-check"><input type="checkbox" name="reloadOnConsent" value="1"> <span><?php esc_html_e( 'Reload the page after consent', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
													<p class="cs-field-hint"><?php esc_html_e( 'Useful when scripts need a full page refresh to start after consent.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
												</div>
												<label class="cs-check"><input type="checkbox" name="embedPlaceholders" value="1" checked> <span><?php esc_html_e( 'Show placeholders for blocked embeds', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span></label>
											</div>
										</div>
										<?php if ( ! cookieshift_banner_pro_unlocked() ) : ?>
										<div class="cs-info-panel cs-info-panel--info cs-compliance-pro">
											<div class="cs-info-panel__header">
												<span class="dashicons dashicons-lock" aria-hidden="true"></span>
												<strong><?php esc_html_e( 'Need more law-specific configurations?', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></strong>
											</div>
											<p class="cs-info-panel__message"><?php esc_html_e( 'Explore additional privacy laws and advanced compliance settings with CookieShift Pro.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
											<div class="cs-compliance-pro__actions">
												<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Explore Pro', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
											</div>
										</div>
										<?php endif; ?>
									</div>

									<div class="cs-subpanel" data-cs-panel="integrations" hidden>
										<?php /* Hidden panel retained for backward-compatible field presence; controls live under Compliance. */ ?>
									</div>
								</form>

								<div class="cs-card cs-consent__savebar">
									<div class="cs-consent__savebar-status">
										<p class="cs-consent__unsaved" id="cookieshift-consent-unsaved" hidden><span class="cs-unsaved-dot" aria-hidden="true"></span><?php esc_html_e( 'Unsaved changes detected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
										<p class="cs-consent__notice" id="cookieshift-consent-notice" hidden></p>
									</div>
									<button type="button" class="cs-btn cs-btn--primary" id="cookieshift-consent-save"><span class="cs-btn__icon" aria-hidden="true"><?php cookieshift_admin_icon_e( 'check', array( 'size' => 16 ) ); ?></span><?php esc_html_e( 'Save Changes', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- TAB: Cookie Manager (local manual cookies; scan uses CookieShift when connected) -->
				<div class="cs-tab-panel" id="cs-tab-cookie-manager" role="tabpanel" aria-labelledby="cs-tab-btn-cookie-manager" data-tab-panel="cookie-manager" hidden>
					<div class="cs-cookie-manager" id="cookieshift-cookie-manager">
						<div class="cs-cookie-manager__head">
							<div>
								<h2 class="cs-card__title"><?php esc_html_e( 'Cookie Manager', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
								<p class="cs-consent__lede"><?php echo esc_html( $is_connected ? __( 'Manually manage cookies by category. Use Scan Website to discover cookies with CookieShift.', 'cookieshift-cookie-consent-banner-compliance-manager' ) : __( 'Manually manage cookies by category. Changes are stored locally on this WordPress site.', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></p>
							</div>
							<div class="cs-cookie-manager__actions">
								<button type="button" class="cs-btn cs-btn--secondary" id="cookieshift-cookie-scan"><?php esc_html_e( 'Scan Website', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
								<button type="button" class="cs-btn cs-btn--primary" id="cookieshift-cookie-add"><?php esc_html_e( 'Add Cookie', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
							</div>
						</div>
						<div class="cs-cookie-manager__layout">
							<aside class="cs-cookie-manager__cats" aria-label="<?php esc_attr_e( 'Cookie categories', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
								<?php
								$cat_labels = array(
									'necessary'   => __( 'Necessary', 'cookieshift-cookie-consent-banner-compliance-manager' ),
									'analytics'   => __( 'Analytics', 'cookieshift-cookie-consent-banner-compliance-manager' ),
									'marketing'   => __( 'Marketing', 'cookieshift-cookie-consent-banner-compliance-manager' ),
									'preferences' => __( 'Preferences', 'cookieshift-cookie-consent-banner-compliance-manager' ),
								);
								$first_cat = true;
								foreach ( $cat_labels as $slug => $label ) :
									?>
									<button type="button" class="cs-cookie-cat<?php echo $first_cat ? ' is-active' : ''; ?>" data-cs-cookie-cat="<?php echo esc_attr( $slug ); ?>">
										<span class="cs-cookie-cat__label"><?php echo esc_html( $label ); ?></span>
										<span class="cs-cookie-cat__count" data-cs-cookie-count="<?php echo esc_attr( $slug ); ?>">0</span>
									</button>
									<?php
									$first_cat = false;
								endforeach;
								?>
							</aside>
							<div class="cs-card cs-cookie-manager__list">
								<div class="cs-cookie-manager__list-head">
									<h3 id="cookieshift-cookie-cat-title"><?php esc_html_e( 'Necessary', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
									<p class="cs-panel-status" id="cookieshift-cookie-status" role="status"></p>
								</div>
								<div class="cs-cookie-table-wrap">
									<table class="cs-cookie-table" id="cookieshift-cookie-table">
										<thead>
											<tr>
												<th><?php esc_html_e( 'Name', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Domain', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Duration', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Description', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
												<th><?php esc_html_e( 'Actions', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></th>
											</tr>
										</thead>
										<tbody id="cookieshift-cookie-tbody">
											<tr class="cs-cookie-empty"><td colspan="5"><?php esc_html_e( 'No cookies in this category yet.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></td></tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>

					<div class="cs-modal" id="cookieshift-cookie-modal" hidden>
						<div class="cs-modal__backdrop" data-cs-cookie-modal-close></div>
						<div class="cs-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="cookieshift-cookie-modal-title">
							<button type="button" class="cs-modal__close" data-cs-cookie-modal-close aria-label="<?php esc_attr_e( 'Close', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
								<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
							</button>
							<h3 id="cookieshift-cookie-modal-title"><?php esc_html_e( 'Add Cookie', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
							<form id="cookieshift-cookie-form" class="cs-cookie-form" novalidate>
								<input type="hidden" name="id" id="cookieshift-cookie-id" value="">
								<div class="cs-field-row">
									<label for="cookieshift-cookie-name"><?php esc_html_e( 'Cookie ID / Name', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
									<input type="text" id="cookieshift-cookie-name" name="name" required maxlength="200">
								</div>
								<div class="cs-field-row">
									<label for="cookieshift-cookie-domain"><?php esc_html_e( 'Domain', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
									<input type="text" id="cookieshift-cookie-domain" name="domain" maxlength="200" placeholder="<?php echo esc_attr( wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ); ?>">
								</div>
								<div class="cs-field-row">
									<label for="cookieshift-cookie-duration"><?php esc_html_e( 'Duration', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
									<input type="text" id="cookieshift-cookie-duration" name="duration" maxlength="100" placeholder="<?php esc_attr_e( 'e.g. 1 year, Session', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
								</div>
								<div class="cs-field-row">
									<label for="cookieshift-cookie-category"><?php esc_html_e( 'Category', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
									<select id="cookieshift-cookie-category" name="category">
										<?php foreach ( $cat_labels as $slug => $label ) : ?>
											<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="cs-field-row cs-field-row--stack">
									<label for="cookieshift-cookie-description"><?php esc_html_e( 'Description (default language)', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
									<textarea id="cookieshift-cookie-description" name="description" rows="3" maxlength="1000"></textarea>
									<span class="cs-field-hint"><?php esc_html_e( 'Default-language values are preserved when you edit other languages.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
								</div>
								<div id="cookieshift-cookie-translations" class="cs-cookie-desc-translations" hidden>
									<p class="cs-group-label"><?php esc_html_e( 'Translations', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
									<div class="cs-field-row">
										<label for="cookieshift-cookie-translation-locale"><?php esc_html_e( 'Language', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
										<select id="cookieshift-cookie-translation-locale"></select>
									</div>
									<div id="cookieshift-cookie-translation-fields"></div>
								</div>
								<details class="cs-advanced-block cs-advanced-block--compact">
									<summary>
										<span class="cs-advanced-block__title"><?php esc_html_e( 'Advanced options', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
									</summary>
									<div class="cs-advanced-block__body">
										<div class="cs-field-row cs-field-row--stack">
											<label for="cookieshift-cookie-script-pattern"><?php esc_html_e( 'Script URL Pattern', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
											<input type="text" id="cookieshift-cookie-script-pattern" name="scriptUrlPattern" maxlength="250" placeholder="google-analytics.com" autocomplete="off">
											<span class="cs-field-hint"><?php esc_html_e( 'URL pattern used to identify and block the third-party script that sets this cookie.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
										</div>
									</div>
								</details>
								<div class="cs-modal__actions">
									<button type="button" class="cs-btn cs-btn--ghost" data-cs-cookie-modal-close><?php esc_html_e( 'Cancel', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
									<button type="submit" class="cs-btn cs-btn--primary" id="cookieshift-cookie-save"><?php esc_html_e( 'Save Changes', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
								</div>
							</form>
						</div>
					</div>

					<div class="cs-modal" id="cookieshift-cookie-scan-modal" hidden>
						<div class="cs-modal__backdrop" data-cs-cookie-scan-close></div>
						<div class="cs-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="cookieshift-cookie-scan-title">
							<button type="button" class="cs-modal__close" data-cs-cookie-scan-close aria-label="<?php esc_attr_e( 'Close', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
								<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
							</button>
							<h3 id="cookieshift-cookie-scan-title"><?php esc_html_e( 'Connect to CookieShift to scan your website', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
							<p><?php esc_html_e( 'Website scanning is available when your site is connected to CookieShift. Connect your site to automatically discover cookies and trackers.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<div class="cs-modal__actions">
								<button type="button" class="cs-btn cs-btn--ghost" data-cs-cookie-scan-close><?php esc_html_e( 'Cancel', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
								<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Login / Connect CookieShift', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
							</div>
						</div>
					</div>
				</div>

				<!-- TAB: Policies (draft generator) -->
				<div class="cs-tab-panel" id="cs-tab-policies" role="tabpanel" aria-labelledby="cs-tab-btn-policies" data-tab-panel="policies" hidden>
					<div class="cs-card" id="cookieshift-policy-generator">
						<div class="cs-card__header">
							<div>
								<h2 class="cs-card__title"><?php esc_html_e( 'Policy drafts', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
								<p class="cs-consent__lede"><?php esc_html_e( 'Generate editable Privacy Policy and Cookie Policy drafts from your site details and Cookie Manager inventory. Review with counsel before publishing — CookieShift does not provide legal advice.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							</div>
						</div>
						<div class="cs-policy-grid">
							<div class="cs-field-row">
								<label for="cookieshift-policy-company"><?php esc_html_e( 'Company / organization name', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
								<input type="text" id="cookieshift-policy-company" maxlength="200" value="<?php echo esc_attr( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?>">
							</div>
							<div class="cs-field-row">
								<label for="cookieshift-policy-site-name"><?php esc_html_e( 'Website name', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
								<input type="text" id="cookieshift-policy-site-name" maxlength="200" value="<?php echo esc_attr( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?>">
							</div>
							<div class="cs-field-row">
								<label for="cookieshift-policy-site-url"><?php esc_html_e( 'Website URL', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
								<input type="url" id="cookieshift-policy-site-url" maxlength="500" value="<?php echo esc_attr( home_url( '/' ) ); ?>">
							</div>
							<div class="cs-field-row">
								<label for="cookieshift-policy-contact"><?php esc_html_e( 'Privacy contact email', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
								<input type="email" id="cookieshift-policy-contact" maxlength="200" value="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>">
							</div>
							<div class="cs-field-row">
								<label for="cookieshift-policy-updated"><?php esc_html_e( 'Last updated date', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
								<input type="date" id="cookieshift-policy-updated" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
							</div>
						</div>
						<div class="cs-modal__actions" style="justify-content:flex-start;margin:16px 0;">
							<button type="button" class="cs-btn cs-btn--primary" id="cookieshift-policy-gen-privacy"><?php esc_html_e( 'Generate Privacy Policy draft', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
							<button type="button" class="cs-btn cs-btn--ghost" id="cookieshift-policy-gen-cookie"><?php esc_html_e( 'Generate Cookie Policy draft', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
						</div>
						<p class="cs-field-hint" id="cookieshift-policy-status" aria-live="polite"></p>
						<div class="cs-field-row cs-field-row--stack">
							<label for="cookieshift-policy-output"><?php esc_html_e( 'Editable draft', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></label>
							<textarea id="cookieshift-policy-output" rows="18" class="cs-policy-output" placeholder="<?php esc_attr_e( 'Generated policy HTML will appear here for review and editing.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>"></textarea>
						</div>
						<div class="cs-modal__actions" style="justify-content:flex-start;margin-top:12px;">
							<button type="button" class="cs-btn cs-btn--ghost" id="cookieshift-policy-copy"><?php esc_html_e( 'Copy draft', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
						</div>
					</div>
				</div>

				<!-- TAB 3: Go Pro -->
				<div class="cs-tab-panel" id="cs-tab-go-pro" role="tabpanel" aria-labelledby="cs-tab-btn-go-pro" data-tab-panel="go-pro" hidden>
					<div class="cs-pro-banner">
						<div class="cs-pro-banner__content">
							<h2><?php esc_html_e( 'CookieShift plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
							<ul class="cs-pro-banner__features">
								<li><?php esc_html_e( 'Larger scan page limits', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></li>
								<li><?php esc_html_e( 'Scheduled scans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></li>
								<li><?php esc_html_e( 'More AI analysis tokens', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></li>
								<li><?php esc_html_e( 'Additional websites on Agency', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></li>
							</ul>
						</div>
						<a class="cs-btn cs-btn--primary cs-pro-banner__cta" href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
					</div>

					<div class="cs-features-grid">
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-search"></span></div>
							<h4><?php esc_html_e( 'Larger scan limits', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h4>
							<p><?php esc_html_e( 'Increase pages per scan and monthly scan allowance on paid CookieShift plans.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-clipboard"></span></div>
							<h4><?php esc_html_e( 'Additional websites', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h4>
							<p><?php esc_html_e( 'Free and Essential include 1 website. Agency allows unlimited domains.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-location"></span></div>
							<h4><?php esc_html_e( 'Geo Targeting', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h4>
							<p><?php esc_html_e( 'Show the right banner for each visitor region.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-list-view"></span></div>
							<h4><?php esc_html_e( 'Scheduled Scans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h4>
							<p><?php esc_html_e( 'Run recurring CookieShift scans on Essential and higher plans.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-admin-generic"></span></div>
							<h4><?php esc_html_e( 'Advanced Rules', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h4>
							<p><?php esc_html_e( 'Fine-tune consent behavior with powerful controls.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-translation"></span></div>
							<h4><?php esc_html_e( 'Bring Your Own AI', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h4>
							<p><?php esc_html_e( 'Connect your own AI provider on Pro and higher plans to help analyze cookies.', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
						</div>
					</div>
				</div>

				<!-- TAB 4: Site Details -->
				<div class="cs-tab-panel" id="cs-tab-site-details" role="tabpanel" aria-labelledby="cs-tab-btn-site-details" data-tab-panel="site-details" hidden>
					<div class="cs-details-grid">
						<div class="cs-card cs-detail-card">
							<h3 class="cs-detail-card__title"><?php esc_html_e( 'Connection', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
							<dl class="cs-detail-list">
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Site ID', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd>
										<?php if ( $is_connected && '' !== $site_id ) : ?>
											<code id="cookieshift-site-id"><?php echo esc_html( $site_id ); ?></code>
											<button type="button" class="cs-copy-button cs-icon-button" id="cookieshift-copy-site-id" aria-label="<?php esc_attr_e( 'Copy site ID', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
												<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
											</button>
										<?php else : ?>
											<span><?php esc_html_e( 'Not connected', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
										<?php endif; ?>
									</dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Workspace', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd><?php echo esc_html( $is_connected && '' !== $workspace_name ? $workspace_name : __( 'Not connected', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Version', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd><?php echo esc_html( COOKIESHIFT_VERSION ); ?></dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Connection Date', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd><?php echo esc_html( $is_connected ? cookieshift_format_admin_datetime( $connected_at ) : __( 'Not connected', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Last Sync', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd id="cookieshift-last-sync"><?php echo esc_html( $is_connected ? cookieshift_format_admin_datetime( $last_sync_at ) : __( 'Not connected', 'cookieshift-cookie-consent-banner-compliance-manager' ) ); ?></dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Banner', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd><?php esc_html_e( 'Active', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dd>
								</div>
							</dl>
						</div>

						<div class="cs-card cs-detail-card">
							<h3 class="cs-detail-card__title"><?php esc_html_e( 'Technical', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h3>
							<dl class="cs-detail-list">
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Internal Identifier', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd><code><?php echo esc_html( $install_id ); ?></code></dd>
								</div>
								<?php if ( $is_connected && '' !== $workspace_id ) : ?>
									<div class="cs-detail-list__row">
										<dt><?php esc_html_e( 'Workspace ID', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
										<dd><code><?php echo esc_html( $workspace_id ); ?></code></dd>
									</div>
								<?php endif; ?>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Property URL', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></dt>
									<dd><?php echo esc_html( '' !== $site_url ? $site_url : home_url( '/' ) ); ?></dd>
								</div>
							</dl>
						</div>
					</div>

					<?php if ( is_array( $health_notice ) ) : ?>
						<div class="cs-info-panel cs-info-panel--success" role="status">
							<div class="cs-info-panel__header">
								<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
								<strong><?php esc_html_e( 'Module Health', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></strong>
								<?php if ( ! empty( $health_notice['pill'] ) ) : ?>
									<span class="cs-info-panel__pill"><?php echo esc_html( (string) $health_notice['pill'] ); ?></span>
								<?php endif; ?>
							</div>
							<p class="cs-info-panel__message"><?php echo esc_html( (string) ( $health_notice['message'] ?? '' ) ); ?></p>
							<?php if ( ! empty( $health_notice['detail'] ) ) : ?>
								<p class="cs-info-panel__detail"><?php echo esc_html( (string) $health_notice['detail'] ); ?></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( is_array( $embed_notice ) ) : ?>
						<div class="cs-info-panel cs-info-panel--<?php echo 'warning' === ( $embed_notice['tone'] ?? '' ) ? 'warning' : 'info'; ?>" role="status">
							<div class="cs-info-panel__header">
								<span class="dashicons dashicons-info" aria-hidden="true"></span>
								<strong><?php esc_html_e( 'Embed Mode', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></strong>
								<?php if ( ! empty( $embed_notice['pill'] ) ) : ?>
									<span class="cs-info-panel__pill"><?php echo esc_html( (string) $embed_notice['pill'] ); ?></span>
								<?php endif; ?>
							</div>
							<p class="cs-info-panel__message"><?php echo esc_html( (string) ( $embed_notice['message'] ?? '' ) ); ?></p>
						</div>
					<?php endif; ?>

					<?php if ( $is_connected ) : ?>
					<div class="cs-card cs-sync-actions">
						<div class="cs-sync-actions__inner">
							<span class="cs-live-pill cookieshift-sync-pill" id="cookieshift-sync-pill"><?php esc_html_e( 'Live sync', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
							<button type="button" class="cs-btn cs-btn--secondary cs-refresh-button" id="cookieshift-refresh-analytics"><?php esc_html_e( 'Refresh Analytics', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
						</div>
					</div>
					<?php endif; ?>
				</div>
			</div>

		<?php
		cookieshift_render_admin_footer(
			array(
				'docs_url'    => $docs_url,
				'support_url' => $support_url,
				'privacy_url' => $privacy_url,
			)
		);
		?>
	</div>
</div>
	<?php
}
