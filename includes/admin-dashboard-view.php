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
	$domain_short    = $site_identity;
	if ( strlen( $domain_short ) > 28 ) {
		$domain_short = substr( $domain_short, 0, 25 ) . '…';
	}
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
<div class="wrap cookieshift-admin-wrap">
	<div class="cs-shell">
		<header class="cs-header">
			<div class="cs-header__main">
				<div class="cs-header__brand">
					<h1 class="screen-reader-text"><?php esc_html_e( 'CookieShift', 'cookieshift-consent-management' ); ?></h1>
					<div class="cs-logo">
						<img
							class="cs-logo__img"
							src="<?php echo esc_url( plugins_url( 'assets/images/site-logo.svg', COOKIESHIFT_PLUGIN_FILE ) ); ?>"
							alt="<?php echo esc_attr__( 'CookieShift', 'cookieshift-consent-management' ); ?>"
							width="175"
							height="27"
							decoding="async"
						/>
					</div>
					<div class="cs-header__copy">
						<span class="cs-header__subtitle"><?php esc_html_e( 'Cookie Consent Banner & Compliance Manager', 'cookieshift-consent-management' ); ?></span>
						<div class="cs-header__badges">
							<?php if ( 'connected' === $connection_status ) : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Connected', 'cookieshift-consent-management' ); ?></span>
							<?php elseif ( 'needs_reconnect' === $connection_status ) : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Needs Reconnect', 'cookieshift-consent-management' ); ?></span>
							<?php elseif ( 'pending_verification' === $connection_status ) : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Pending Verification', 'cookieshift-consent-management' ); ?></span>
							<?php else : ?>
								<span class="cs-header__badge"><?php esc_html_e( 'Disconnected', 'cookieshift-consent-management' ); ?></span>
							<?php endif; ?>
							<span class="cs-version-pill"><?php echo esc_html( 'v' . COOKIESHIFT_VERSION ); ?></span>
						</div>
					</div>
				</div>
			</div>
			<?php if ( 'connected' === $connection_status ) : ?>
				<div class="cs-header__actions">
					<span class="cs-header__status-label"><?php esc_html_e( 'Status:', 'cookieshift-consent-management' ); ?></span>
					<span class="cs-status-pill cs-status-pill--connected"><?php esc_html_e( 'Connected', 'cookieshift-consent-management' ); ?></span>
					<a class="cs-btn cs-btn--secondary" data-cs-review="rate" href="<?php echo esc_url( cookieshift_wordpress_review_url() ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Opens the WordPress.org review page in a new tab', 'cookieshift-consent-management' ); ?>" aria-label="<?php esc_attr_e( 'Rate CookieShift on WordPress.org', 'cookieshift-consent-management' ); ?>"><?php esc_html_e( 'Rate Us', 'cookieshift-consent-management' ); ?></a>
					<button type="button" class="cs-btn cs-btn--secondary" id="cookieshift-module-sync"><?php esc_html_e( 'Sync', 'cookieshift-consent-management' ); ?></button>
					<a class="cs-btn cs-btn--ghost" href="<?php echo esc_url( $disconnect_url ); ?>"><?php esc_html_e( 'Disconnect', 'cookieshift-consent-management' ); ?></a>
				</div>
			<?php elseif ( 'needs_reconnect' === $connection_status || 'pending_verification' === $connection_status ) : ?>
				<div class="cs-header__actions">
					<span class="cs-header__status-label"><?php esc_html_e( 'Status:', 'cookieshift-consent-management' ); ?></span>
					<span class="cs-status-pill"><?php echo esc_html( 'needs_reconnect' === $connection_status ? __( 'Needs Reconnect', 'cookieshift-consent-management' ) : __( 'Pending Verification', 'cookieshift-consent-management' ) ); ?></span>
					<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Reconnect', 'cookieshift-consent-management' ); ?></a>
				</div>
			<?php endif; ?>
		</header>

		<?php cookieshift_render_rating_popup(); ?>

		<?php if ( '' !== $warning_notice ) : ?>
			<div class="cs-warning-notice" role="alert"><?php echo esc_html( $warning_notice ); ?></div>
		<?php endif; ?>

		<?php if ( 'needs_reconnect' === $connection_status ) : ?>
			<div class="cs-card cs-connect-card">
				<h2><?php esc_html_e( 'Reconnect your CookieShift property', 'cookieshift-consent-management' ); ?></h2>
				<p><?php esc_html_e( 'This site was linked before. Reconnect to restore the existing property — you will not create a duplicate website.', 'cookieshift-consent-management' ); ?></p>
				<div class="cs-connect-actions">
					<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Reconnect Existing Property', 'cookieshift-consent-management' ); ?>
					</a>
				</div>
			</div>
		<?php elseif ( 'pending_verification' === $connection_status ) : ?>
			<div class="cs-card cs-connect-card">
				<h2><?php esc_html_e( 'Pending Verification', 'cookieshift-consent-management' ); ?></h2>
				<p><?php esc_html_e( 'Your property is registered. Finish verification in CookieShift, or reconnect the plugin if needed.', 'cookieshift-consent-management' ); ?></p>
				<div class="cs-connect-actions">
					<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Continue Connection', 'cookieshift-consent-management' ); ?>
					</a>
					<a class="cs-btn cs-btn--secondary" href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Open Dashboard', 'cookieshift-consent-management' ); ?>
					</a>
				</div>
			</div>
		<?php elseif ( ! $is_connected ) : ?>
			<div class="cs-card cs-connect-card">
				<h2><?php esc_html_e( 'CookieShift WordPress Integration', 'cookieshift-consent-management' ); ?></h2>
				<p><?php esc_html_e( 'Connect your WordPress site to CookieShift. If you already have an account, we will match this install URL to your existing property automatically.', 'cookieshift-consent-management' ); ?></p>
				<div class="cs-connect-actions">
					<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( cookieshift_build_module_connect_url( 'signup' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Create New CookieShift Account', 'cookieshift-consent-management' ); ?>
					</a>
					<a class="cs-btn cs-btn--secondary" href="<?php echo esc_url( cookieshift_connect_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Connect Existing Account', 'cookieshift-consent-management' ); ?>
					</a>
				</div>
			</div>
		<?php else : ?>
			<div class="cs-success-notice" id="cookieshift-success-notice" data-notice-key="cs-wp-connected-notice">
				<button type="button" class="cs-success-notice__dismiss" id="cookieshift-dismiss-notice" aria-label="<?php esc_attr_e( 'Dismiss notice', 'cookieshift-consent-management' ); ?>">
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
				</button>
				<div class="cs-success-notice__icon" aria-hidden="true">
					<span class="dashicons dashicons-yes-alt"></span>
				</div>
				<div class="cs-success-notice__body">
					<p class="cs-success-notice__title"><?php esc_html_e( 'Website connected successfully', 'cookieshift-consent-management' ); ?></p>
					<p class="cs-success-notice__text"><?php esc_html_e( 'Your website is connected to CookieShift. The consent banner can load on public pages.', 'cookieshift-consent-management' ); ?></p>
					<div class="cs-success-notice__actions">
						<a class="cs-btn cs-btn--primary" href="<?php echo esc_url( $dashboard_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Dashboard', 'cookieshift-consent-management' ); ?></a>
					</div>
				</div>
			</div>

			<nav class="cs-tabs" id="cookieshift-tabs" role="tablist" aria-label="<?php esc_attr_e( 'CookieShift dashboard sections', 'cookieshift-consent-management' ); ?>">
				<button type="button" class="cs-tabs__btn is-active" role="tab" id="cs-tab-btn-dashboard" aria-selected="true" aria-controls="cs-tab-dashboard" data-tab="dashboard">
					<?php esc_html_e( 'Dashboard', 'cookieshift-consent-management' ); ?>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-consent-log" aria-selected="false" aria-controls="cs-tab-consent-log" data-tab="consent-log">
					<?php esc_html_e( 'Consent Log', 'cookieshift-consent-management' ); ?>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-consent-setup" aria-selected="false" aria-controls="cs-tab-consent-setup" data-tab="consent-setup">
					<?php esc_html_e( 'Consent Setup', 'cookieshift-consent-management' ); ?>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-go-pro" aria-selected="false" aria-controls="cs-tab-go-pro" data-tab="go-pro">
					<?php esc_html_e( 'Plans', 'cookieshift-consent-management' ); ?>
				</button>
				<button type="button" class="cs-tabs__btn" role="tab" id="cs-tab-btn-site-details" aria-selected="false" aria-controls="cs-tab-site-details" data-tab="site-details">
					<?php esc_html_e( 'Site Details', 'cookieshift-consent-management' ); ?>
				</button>
			</nav>

			<div class="cs-tab-panels">
				<!-- TAB 1: Dashboard -->
				<div class="cs-tab-panel is-active" id="cs-tab-dashboard" role="tabpanel" aria-labelledby="cs-tab-btn-dashboard" data-tab-panel="dashboard">
					<div class="cs-card">
						<h2 class="cs-card__title"><?php esc_html_e( 'Getting Started', 'cookieshift-consent-management' ); ?></h2>
						<div class="cs-steps">
							<div class="cs-step cs-step--done">
								<div class="cs-step__icon" aria-hidden="true">✓</div>
								<div>
									<p class="cs-step__label"><?php esc_html_e( 'Plugin Installed', 'cookieshift-consent-management' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'CookieShift is active on your WordPress site.', 'cookieshift-consent-management' ); ?></p>
								</div>
								<span></span>
							</div>
							<div class="cs-step cs-step--done">
								<div class="cs-step__icon" aria-hidden="true">✓</div>
								<div>
									<p class="cs-step__label"><?php esc_html_e( 'Connected', 'cookieshift-consent-management' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Your site is linked to your CookieShift workspace.', 'cookieshift-consent-management' ); ?></p>
								</div>
								<span></span>
							</div>
							<div class="cs-step cs-step--done">
								<div class="cs-step__icon" aria-hidden="true">✓</div>
								<div>
									<p class="cs-step__label"><?php esc_html_e( 'Banner Active', 'cookieshift-consent-management' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'The consent banner is live on your website.', 'cookieshift-consent-management' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $banner_config_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Customize', 'cookieshift-consent-management' ); ?></a>
							</div>
							<div class="cs-step <?php echo esc_attr( $has_scan ? 'cs-step--done' : 'cs-step--pending' ); ?>">
								<div class="cs-step__icon" aria-hidden="true"><?php echo esc_html( $has_scan ? '✓' : '○' ); ?></div>
								<div>
									<p class="cs-step__label"><?php esc_html_e( 'Scan Website', 'cookieshift-consent-management' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Discover cookies and trackers on your site.', 'cookieshift-consent-management' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $scanner_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Scan', 'cookieshift-consent-management' ); ?></a>
							</div>
							<div class="cs-step <?php echo esc_attr( $compliance_ok ? 'cs-step--done' : 'cs-step--pending' ); ?>">
								<div class="cs-step__icon" aria-hidden="true"><?php echo esc_html( $compliance_ok ? '✓' : '○' ); ?></div>
								<div>
									<p class="cs-step__label"><?php esc_html_e( 'Review Compliance Report', 'cookieshift-consent-management' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Check your compliance status and recommendations.', 'cookieshift-consent-management' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $reports_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Review', 'cookieshift-consent-management' ); ?></a>
							</div>
							<div class="cs-step cs-step--pending">
								<div class="cs-step__icon" aria-hidden="true">○</div>
								<div>
									<p class="cs-step__label"><?php esc_html_e( 'Customize Banner', 'cookieshift-consent-management' ); ?></p>
									<p class="cs-step__desc"><?php esc_html_e( 'Match your brand and privacy requirements.', 'cookieshift-consent-management' ); ?></p>
								</div>
								<a class="cs-step__action cs-btn cs-btn--secondary" href="<?php echo esc_url( $banner_config_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Edit', 'cookieshift-consent-management' ); ?></a>
							</div>
						</div>
					</div>

					<div class="cs-overview-cards">
						<div class="cs-card cs-overview-card">
							<div class="cs-overview-card__icon"><span class="dashicons dashicons-admin-site-alt3"></span></div>
							<span class="cs-overview-card__label"><?php esc_html_e( 'Website', 'cookieshift-consent-management' ); ?></span>
							<span class="cs-overview-card__value"><?php esc_html_e( 'Connected', 'cookieshift-consent-management' ); ?></span>
							<span class="cs-overview-card__sub"><?php echo esc_html( $domain_short ); ?></span>
						</div>
						<div class="cs-card cs-overview-card">
							<div class="cs-overview-card__icon"><span class="dashicons dashicons-shield"></span></div>
							<span class="cs-overview-card__label"><?php esc_html_e( 'Banner', 'cookieshift-consent-management' ); ?></span>
							<span class="cs-overview-card__value"><?php esc_html_e( 'Active', 'cookieshift-consent-management' ); ?></span>
							<span class="cs-overview-card__sub"><?php esc_html_e( 'Consent banner active', 'cookieshift-consent-management' ); ?></span>
						</div>
						<div class="cs-card cs-overview-card">
							<div class="cs-overview-card__icon"><span class="dashicons dashicons-search"></span></div>
							<span class="cs-overview-card__label"><?php esc_html_e( 'Cookies', 'cookieshift-consent-management' ); ?></span>
							<span class="cs-overview-card__value" data-metric="cookieCount"><?php echo esc_html( $has_analytics ? ( (string) $cookie_count . ' ' . __( 'detected', 'cookieshift-consent-management' ) ) : '—' ); ?></span>
							<span class="cs-overview-card__sub"><?php esc_html_e( 'Last Scan', 'cookieshift-consent-management' ); ?> · <span data-metric="lastScanAt"><?php echo esc_html( cookieshift_format_admin_datetime( $scan['lastScanAt'] ?? '' ) ); ?></span></span>
						</div>
						<div class="cs-card cs-overview-card">
							<div class="cs-overview-card__icon"><span class="dashicons dashicons-yes-alt"></span></div>
							<span class="cs-overview-card__label"><?php esc_html_e( 'Compliance', 'cookieshift-consent-management' ); ?></span>
							<span class="cs-overview-card__value"><?php echo esc_html( $compliance_ok ? __( 'Healthy', 'cookieshift-consent-management' ) : __( 'Review', 'cookieshift-consent-management' ) ); ?></span>
							<span class="cs-overview-card__sub"><?php echo esc_html( $compliance_ok ? __( 'No Critical Issues', 'cookieshift-consent-management' ) : __( 'Action Recommended', 'cookieshift-consent-management' ) ); ?></span>
						</div>
					</div>
				</div>

				<!-- TAB 2: Consent Log -->
				<div class="cs-tab-panel" id="cs-tab-consent-log" role="tabpanel" aria-labelledby="cs-tab-btn-consent-log" data-tab-panel="consent-log" hidden>
					<div class="cookieshift-analytics-panel" id="cookieshift-analytics-panel" data-site-id="<?php echo esc_attr( $site_id ); ?>">
						<p class="cs-panel-status" id="cookieshift-analytics-status" <?php echo $has_analytics ? 'hidden' : ''; ?>><?php esc_html_e( 'Loading consent activity…', 'cookieshift-consent-management' ); ?></p>
						<div class="cs-panel-warning" id="cookieshift-analytics-error" hidden>
							<p><?php esc_html_e( 'Unable to load, retry', 'cookieshift-consent-management' ); ?></p>
							<button type="button" class="button" id="cookieshift-analytics-retry"><?php esc_html_e( 'Retry', 'cookieshift-consent-management' ); ?></button>
						</div>
						<?php if ( $analytics_err ) : ?>
							<div class="cs-panel-warning"><?php echo esc_html( $analytics_err ); ?></div>
						<?php endif; ?>
							<div class="cs-card">
								<h2 class="cs-card__title cs-card__title--divider"><?php esc_html_e( "Today's Summary", 'cookieshift-consent-management' ); ?></h2>
								<div class="cs-today-summary">
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Accepted', 'cookieshift-consent-management' ); ?></span>
										<span class="cs-today-summary__value" data-metric="accepted"><?php echo esc_html( (string) $today_accepted ); ?></span>
									</div>
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Rejected', 'cookieshift-consent-management' ); ?></span>
										<span class="cs-today-summary__value" data-metric="rejected"><?php echo esc_html( (string) $today_rejected ); ?></span>
									</div>
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Custom', 'cookieshift-consent-management' ); ?></span>
										<span class="cs-today-summary__value" data-metric="customized"><?php echo esc_html( (string) $today_custom ); ?></span>
									</div>
									<div class="cs-today-summary__item">
										<span class="cs-today-summary__label"><?php esc_html_e( 'Rate', 'cookieshift-consent-management' ); ?></span>
										<span class="cs-today-summary__value cs-today-summary__value--rate" data-metric="consentRate"><?php echo esc_html( is_array( $today ) ? $today_rate . '%' : '—' ); ?></span>
									</div>
								</div>
							</div>

							<span class="cs-sr-only" data-metric="visitors"><?php echo esc_html( (string) $visitors ); ?></span>
							<span class="cs-sr-only" data-metric="scanStatus"><?php echo esc_html( (string) ( $scan['status'] ?? '—' ) ); ?></span>
							<span class="cs-sr-only" data-metric="scanScore"><?php echo esc_html( $scan_score_text ); ?></span>
							<span class="cs-sr-only" data-metric="lastConsentAt"><?php echo esc_html( cookieshift_format_admin_datetime( $analytics['lastConsentAt'] ?? '' ) ); ?></span>
							<span class="cs-sr-only" data-metric="lastUpdated"><?php esc_html_e( 'Updated:', 'cookieshift-consent-management' ); ?> <?php echo esc_html( cookieshift_format_admin_datetime( $analytics['lastUpdated'] ?? '' ) ); ?></span>
							<span class="cs-sr-only" data-metric="acceptedTrend" hidden></span>
							<span class="cs-sr-only" data-metric="rejectedTrend" hidden></span>
							<span class="cs-sr-only" data-metric="customTrend" hidden></span>
							<span class="cs-sr-only" data-metric="rateTrend" hidden></span>

							<div class="cs-charts-row">
								<div class="cs-card cs-chart-card">
									<div class="cs-card-header">
										<div>
											<h3><?php esc_html_e( 'Consent Trend', 'cookieshift-consent-management' ); ?></h3>
											<p><?php esc_html_e( 'Daily consent interactions', 'cookieshift-consent-management' ); ?></p>
										</div>
										<span class="cs-chart-period"><?php esc_html_e( 'Last 7 Days', 'cookieshift-consent-management' ); ?></span>
									</div>
									<div class="cs-trend-chart-wrap">
										<div class="cs-trend-chart" id="cookieshift-trend-chart" aria-live="polite"></div>
									</div>
								</div>

								<div class="cs-card cs-donut-card">
									<div class="cs-card-header">
										<div>
											<h3><?php esc_html_e( 'Consent Breakdown', 'cookieshift-consent-management' ); ?></h3>
											<p><?php esc_html_e( 'Accepted, rejected, and customized', 'cookieshift-consent-management' ); ?></p>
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
												<span><?php esc_html_e( 'Total', 'cookieshift-consent-management' ); ?></span>
												<strong data-donut-total><?php echo esc_html( $breakdown_total ); ?></strong>
											</div>
										</div>
										<div class="cs-donut-legend">
											<div class="cs-donut-legend__item" data-legend="accepted">
												<span class="cs-dot cs-dot--accepted" aria-hidden="true"></span>
												<span><?php esc_html_e( 'Accepted', 'cookieshift-consent-management' ); ?></span>
												<strong class="cs-donut-legend__value"></strong>
											</div>
											<div class="cs-donut-legend__item" data-legend="rejected">
												<span class="cs-dot cs-dot--rejected" aria-hidden="true"></span>
												<span><?php esc_html_e( 'Rejected', 'cookieshift-consent-management' ); ?></span>
												<strong class="cs-donut-legend__value"></strong>
											</div>
											<div class="cs-donut-legend__item" data-legend="customized">
												<span class="cs-dot cs-dot--customized" aria-hidden="true"></span>
												<span><?php esc_html_e( 'Customized', 'cookieshift-consent-management' ); ?></span>
												<strong class="cs-donut-legend__value"></strong>
											</div>
										</div>
									</div>
								</div>
							</div>

							<div class="cs-card cs-ledger-card">
								<div class="cs-ledger-head">
									<div>
										<h3><?php esc_html_e( 'Consent Log', 'cookieshift-consent-management' ); ?></h3>
										<p><?php esc_html_e( 'Recent consent activity from your website', 'cookieshift-consent-management' ); ?></p>
									</div>
									<a class="cs-btn cs-btn--secondary" href="<?php echo esc_url( $consent_logs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Consent Log', 'cookieshift-consent-management' ); ?></a>
								</div>
								<div class="cs-ledger-toolbar">
									<span class="cs-ledger-filter"><?php esc_html_e( 'Last 7 days', 'cookieshift-consent-management' ); ?></span>
									<div class="cs-ledger-tools">
										<label class="cs-search-wrap" for="cookieshift-ledger-search">
											<span class="dashicons dashicons-search" aria-hidden="true"></span>
											<input type="search" class="cs-search" id="cookieshift-ledger-search" placeholder="<?php esc_attr_e( 'Search…', 'cookieshift-consent-management' ); ?>">
										</label>
										<button type="button" class="cs-icon-button" id="cookieshift-download-ledger" aria-label="<?php esc_attr_e( 'Download CSV', 'cookieshift-consent-management' ); ?>">
											<span class="dashicons dashicons-download" aria-hidden="true"></span>
										</button>
									</div>
								</div>
								<div class="cs-ledger-table-wrap">
									<table class="cs-ledger-table">
										<thead>
											<tr>
												<th><?php esc_html_e( 'Date', 'cookieshift-consent-management' ); ?></th>
												<th><?php esc_html_e( 'Total', 'cookieshift-consent-management' ); ?></th>
												<th><?php esc_html_e( 'Accepted', 'cookieshift-consent-management' ); ?></th>
												<th><?php esc_html_e( 'Rejected', 'cookieshift-consent-management' ); ?></th>
												<th><?php esc_html_e( 'Custom', 'cookieshift-consent-management' ); ?></th>
												<th><?php esc_html_e( 'Rate', 'cookieshift-consent-management' ); ?></th>
											</tr>
										</thead>
										<tbody id="cookieshift-trend-body">
											<?php if ( empty( $trends ) ) : ?>
												<tr><td colspan="6"><?php esc_html_e( 'No consent events yet. Accept or reject cookies on your public site to populate analytics.', 'cookieshift-consent-management' ); ?></td></tr>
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
									<circle cx="60" cy="60" r="46" stroke="#2562ff" stroke-width="10" fill="none" stroke-linecap="round" data-scan-ring-progress></circle>
								</svg>
							</div>
					</div>
				</div>

				<!-- TAB: Consent Setup -->
				<div class="cs-tab-panel" id="cs-tab-consent-setup" role="tabpanel" aria-labelledby="cs-tab-btn-consent-setup" data-tab-panel="consent-setup" hidden>
					<div class="cs-consent" id="cookieshift-consent-setup">
						<div class="cs-consent__status" id="cookieshift-consent-status" role="status"></div>
						<div class="cs-consent__layout">
							<div class="cs-consent__editor">
								<div class="cs-card">
									<div class="cs-consent__head">
										<div>
											<h2 class="cs-card__title"><?php esc_html_e( 'Consent Setup', 'cookieshift-consent-management' ); ?></h2>
											<p class="cs-consent__lede"><?php esc_html_e( 'Edit the live CookieShift banner. Changes are saved to CookieShift when you click Save Changes.', 'cookieshift-consent-management' ); ?></p>
										</div>
										<span class="cs-version-pill" id="cookieshift-consent-version"><?php esc_html_e( 'Loading…', 'cookieshift-consent-management' ); ?></span>
									</div>
									<nav class="cs-subtabs" id="cookieshift-consent-sections" aria-label="<?php esc_attr_e( 'Consent Setup sections', 'cookieshift-consent-management' ); ?>">
										<button type="button" class="cs-subtabs__btn is-active" data-cs-section="appearance"><?php esc_html_e( 'Appearance', 'cookieshift-consent-management' ); ?></button>
										<button type="button" class="cs-subtabs__btn" data-cs-section="content"><?php esc_html_e( 'Content', 'cookieshift-consent-management' ); ?></button>
										<button type="button" class="cs-subtabs__btn" data-cs-section="compliance"><?php esc_html_e( 'Compliance', 'cookieshift-consent-management' ); ?></button>
										<button type="button" class="cs-subtabs__btn" data-cs-section="languages"><?php esc_html_e( 'Languages', 'cookieshift-consent-management' ); ?></button>
									</nav>
								</div>

								<form id="cookieshift-consent-form" class="cs-consent__form" novalidate>
									<div class="cs-subpanel is-active" data-cs-panel="appearance">
										<div class="cs-card cs-accordion is-open">
											<button type="button" class="cs-accordion__trigger" aria-expanded="true" aria-controls="cs-acc-layout">
												<span class="cs-accordion__icon cs-accordion__icon--layout" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="6" rx="1.5"/><rect x="3" y="14" width="8" height="6" rx="1.5"/><rect x="13" y="14" width="8" height="6" rx="1.5"/></svg></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Layout & Positioning', 'cookieshift-consent-management' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Banner shape, placement, and surface', 'cookieshift-consent-management' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-layout">
												<div class="cs-accordion__body">
													<p class="cs-group-label"><?php esc_html_e( 'Display Layout', 'cookieshift-consent-management' ); ?></p>
													<div class="cs-choice-row cs-option-cards" data-choice="layout">
														<label class="cs-option-card"><input type="radio" name="layout" value="bar"><span class="cs-option-card__title"><?php esc_html_e( 'Bar', 'cookieshift-consent-management' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Full-width banner along an edge', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-option-card" data-cs-pro="layout"><input type="radio" name="layout" value="modal"><span class="cs-option-card__title"><?php esc_html_e( 'Modal', 'cookieshift-consent-management' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Floating card over the page', 'cookieshift-consent-management' ); ?></span><span class="cs-pro-mark" hidden><svg class="cs-pro-mark__icon" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.4"/></svg><span class="cs-pro-badge"><?php esc_html_e( 'Pro', 'cookieshift-consent-management' ); ?></span></span></label>
													</div>
													<p class="cs-group-label"><?php esc_html_e( 'Position On Screen', 'cookieshift-consent-management' ); ?></p>
													<div class="cs-choice-row cs-pills" id="cookieshift-position-bar" data-choice="position-bar">
														<label class="cs-pill"><input type="radio" name="position" value="bottom"><span><?php esc_html_e( 'Bottom', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="position" value="top"><span><?php esc_html_e( 'Top', 'cookieshift-consent-management' ); ?></span></label>
													</div>
													<div class="cs-choice-row cs-pills" id="cookieshift-position-modal" data-choice="position-modal" hidden>
														<label class="cs-pill"><input type="radio" name="position" value="center"><span><?php esc_html_e( 'Center', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="position" value="bottom-left"><span><?php esc_html_e( 'Bottom Left', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="position" value="bottom-right"><span><?php esc_html_e( 'Bottom Right', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="position" value="top-left"><span><?php esc_html_e( 'Top Left', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="position" value="top-right"><span><?php esc_html_e( 'Top Right', 'cookieshift-consent-management' ); ?></span></label>
													</div>
													<p class="cs-group-label"><?php esc_html_e( 'Content layout', 'cookieshift-consent-management' ); ?></p>
													<div class="cs-choice-row cs-option-cards">
														<label class="cs-option-card"><input type="radio" name="contentLayout" value="stacked"><span class="cs-option-card__title"><?php esc_html_e( 'Stacked / Centered', 'cookieshift-consent-management' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Text and buttons stacked', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-option-card"><input type="radio" name="contentLayout" value="row"><span class="cs-option-card__title"><?php esc_html_e( 'Row / Horizontal', 'cookieshift-consent-management' ); ?></span><span class="cs-option-card__help"><?php esc_html_e( 'Text and actions in one row', 'cookieshift-consent-management' ); ?></span></label>
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-width-preset"><?php esc_html_e( 'Width', 'cookieshift-consent-management' ); ?></label>
														<select id="cookieshift-width-preset" name="widthPreset">
															<option value="auto"><?php esc_html_e( 'Auto', 'cookieshift-consent-management' ); ?></option>
															<option value="480">480</option>
															<option value="640">640</option>
															<option value="800">800</option>
															<option value="custom"><?php esc_html_e( 'Custom', 'cookieshift-consent-management' ); ?></option>
														</select>
														<span class="cs-pro-mark" data-cs-pro="width" hidden><svg class="cs-pro-mark__icon" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><rect x="3" y="7" width="10" height="7" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M5 7V5a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.4"/></svg><span class="cs-pro-badge"><?php esc_html_e( 'Pro', 'cookieshift-consent-management' ); ?></span></span>
														<input type="number" id="cookieshift-width-custom" name="widthCustom" min="200" max="3000" step="1" hidden placeholder="480">
													</div>
													<p class="cs-group-label"><?php esc_html_e( 'Surface Theme', 'cookieshift-consent-management' ); ?></p>
													<div class="cs-choice-row cs-segment">
														<label class="cs-segment__opt"><input type="radio" name="darkMode" value="0"><span><?php esc_html_e( 'Light', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-segment__opt"><input type="radio" name="darkMode" value="1"><span><?php esc_html_e( 'Dark', 'cookieshift-consent-management' ); ?></span></label>
													</div>
													<p class="cs-group-label"><?php esc_html_e( 'Backdrop Overlay', 'cookieshift-consent-management' ); ?></p>
													<div class="cs-choice-row cs-segment cs-segment--blue">
														<label class="cs-segment__opt"><input type="radio" name="overlayEnabled" value="1"><span><?php esc_html_e( 'On', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-segment__opt"><input type="radio" name="overlayEnabled" value="0"><span><?php esc_html_e( 'Off', 'cookieshift-consent-management' ); ?></span></label>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-colors">
												<span class="cs-accordion__icon cs-accordion__icon--colors" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="8"/><circle cx="8.5" cy="10" r="1.2" fill="currentColor" stroke="none"/><circle cx="12" cy="8" r="1.2" fill="currentColor" stroke="none"/><circle cx="15.5" cy="10.5" r="1.2" fill="currentColor" stroke="none"/></svg></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Colors & Styling', 'cookieshift-consent-management' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Theme, background, text, and buttons', 'cookieshift-consent-management' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-colors">
												<div class="cs-accordion__body">
													<div class="cs-color-grid">
														<label><?php esc_html_e( 'Theme / Primary', 'cookieshift-consent-management' ); ?><input type="color" name="themeColor" value="#2562ff"></label>
														<label><?php esc_html_e( 'Background', 'cookieshift-consent-management' ); ?><input type="color" name="backgroundColor" value="#ffffff"></label>
														<label><?php esc_html_e( 'Text', 'cookieshift-consent-management' ); ?><input type="color" name="textColor" value="#111827"></label>
														<label><?php esc_html_e( 'Border', 'cookieshift-consent-management' ); ?><input type="color" name="borderColor" value="#e5e7eb"></label>
														<label><?php esc_html_e( 'Accept button', 'cookieshift-consent-management' ); ?><input type="color" name="acceptButtonBackground" value="#2562ff"></label>
														<label><?php esc_html_e( 'Reject button', 'cookieshift-consent-management' ); ?><input type="color" name="rejectButtonBackground" value="#ffffff"></label>
														<label><?php esc_html_e( 'Customize button', 'cookieshift-consent-management' ); ?><input type="color" name="customizeButtonBackground" value="#ffffff"></label>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-type">
												<span class="cs-accordion__icon cs-accordion__icon--type" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 6h16M12 6v12M8 18h8"/></svg></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Typography', 'cookieshift-consent-management' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Font family and size', 'cookieshift-consent-management' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-type">
												<div class="cs-accordion__body">
													<div class="cs-field-row">
														<label for="cookieshift-font-family"><?php esc_html_e( 'Font family', 'cookieshift-consent-management' ); ?></label>
														<input type="text" id="cookieshift-font-family" name="fontFamily" value="inherit">
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-font-size"><?php esc_html_e( 'Font size', 'cookieshift-consent-management' ); ?></label>
														<input type="number" id="cookieshift-font-size" name="fontSize" min="8" max="30" step="1" value="13">
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-buttons">
												<span class="cs-accordion__icon cs-accordion__icon--buttons" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="8" width="18" height="8" rx="2"/><path stroke-linecap="round" d="M8 12h.01M12 12h4"/></svg></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Buttons & Call To Actions', 'cookieshift-consent-management' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Variants and corner radius', 'cookieshift-consent-management' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-buttons">
												<div class="cs-accordion__body">
													<div class="cs-field-row">
														<label for="cookieshift-accept-variant"><?php esc_html_e( 'Accept variant', 'cookieshift-consent-management' ); ?></label>
														<select id="cookieshift-accept-variant" name="acceptButtonVariant">
															<option value="filled"><?php esc_html_e( 'Filled', 'cookieshift-consent-management' ); ?></option>
															<option value="outline"><?php esc_html_e( 'Outline', 'cookieshift-consent-management' ); ?></option>
															<option value="ghost"><?php esc_html_e( 'Ghost', 'cookieshift-consent-management' ); ?></option>
														</select>
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-reject-variant"><?php esc_html_e( 'Reject variant', 'cookieshift-consent-management' ); ?></label>
														<select id="cookieshift-reject-variant" name="rejectButtonVariant">
															<option value="filled"><?php esc_html_e( 'Filled', 'cookieshift-consent-management' ); ?></option>
															<option value="outline" selected><?php esc_html_e( 'Outline', 'cookieshift-consent-management' ); ?></option>
															<option value="ghost"><?php esc_html_e( 'Ghost', 'cookieshift-consent-management' ); ?></option>
														</select>
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-customize-variant"><?php esc_html_e( 'Customize variant', 'cookieshift-consent-management' ); ?></label>
														<select id="cookieshift-customize-variant" name="customizeButtonVariant">
															<option value="filled"><?php esc_html_e( 'Filled', 'cookieshift-consent-management' ); ?></option>
															<option value="outline" selected><?php esc_html_e( 'Outline', 'cookieshift-consent-management' ); ?></option>
															<option value="ghost"><?php esc_html_e( 'Ghost', 'cookieshift-consent-management' ); ?></option>
														</select>
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-button-radius"><?php esc_html_e( 'Button radius', 'cookieshift-consent-management' ); ?></label>
														<input type="number" id="cookieshift-button-radius" name="buttonRadius" min="0" max="30" step="1" value="10">
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-prefs">
												<span class="cs-accordion__icon cs-accordion__icon--prefs" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="1.6" fill="currentColor"/><circle cx="14" cy="12" r="1.6" fill="currentColor"/><circle cx="10" cy="17" r="1.6" fill="currentColor"/></svg></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Preference Panel', 'cookieshift-consent-management' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'How visitors manage categories', 'cookieshift-consent-management' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-prefs">
												<div class="cs-accordion__body">
													<div class="cs-choice-row cs-pills">
														<label class="cs-pill"><input type="radio" name="preferencesPanel" value="sidebar"><span><?php esc_html_e( 'Sidebar', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="preferencesPanel" value="modal"><span><?php esc_html_e( 'Modal', 'cookieshift-consent-management' ); ?></span></label>
														<label class="cs-pill"><input type="radio" name="preferencesPanel" value="inline"><span><?php esc_html_e( 'Inline', 'cookieshift-consent-management' ); ?></span></label>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-brand">
												<span class="cs-accordion__icon cs-accordion__icon--brand" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path stroke-linecap="round" d="M21 16l-5-4-9 7"/></svg></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Brand & Logo', 'cookieshift-consent-management' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Logo visibility and placement', 'cookieshift-consent-management' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-brand">
												<div class="cs-accordion__body">
													<div class="cs-choice-row">
														<label><input type="checkbox" name="showLogo" value="1"> <?php esc_html_e( 'Show logo', 'cookieshift-consent-management' ); ?></label>
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-logo-position"><?php esc_html_e( 'Logo position', 'cookieshift-consent-management' ); ?></label>
														<select id="cookieshift-logo-position" name="logoPosition">
															<option value="left"><?php esc_html_e( 'Left', 'cookieshift-consent-management' ); ?></option>
															<option value="center"><?php esc_html_e( 'Center', 'cookieshift-consent-management' ); ?></option>
															<option value="right"><?php esc_html_e( 'Right', 'cookieshift-consent-management' ); ?></option>
														</select>
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-logo-layout"><?php esc_html_e( 'Logo layout', 'cookieshift-consent-management' ); ?></label>
														<select id="cookieshift-logo-layout" name="logoLayout">
															<option value="above"><?php esc_html_e( 'Above', 'cookieshift-consent-management' ); ?></option>
															<option value="inline"><?php esc_html_e( 'Inline', 'cookieshift-consent-management' ); ?></option>
														</select>
													</div>
												</div>
											</div>
										</div>

										<div class="cs-card cs-accordion">
											<button type="button" class="cs-accordion__trigger" aria-expanded="false" aria-controls="cs-acc-advanced">
												<span class="cs-accordion__icon cs-accordion__icon--advanced" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M18.4 5.6L17 7M7 17l-1.4 1.4"/></svg></span>
												<span class="cs-accordion__text">
													<span class="cs-accordion__title"><?php esc_html_e( 'Advanced Settings', 'cookieshift-consent-management' ); ?></span>
													<span class="cs-accordion__sub"><?php esc_html_e( 'Padding and banner radius', 'cookieshift-consent-management' ); ?></span>
												</span>
												<svg class="cs-accordion__chevron" viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 7.5L10 12.5L15 7.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
											</button>
											<div class="cs-accordion__panel" id="cs-acc-advanced">
												<div class="cs-accordion__body">
													<div class="cs-field-row">
														<label for="cookieshift-content-padding"><?php esc_html_e( 'Content padding', 'cookieshift-consent-management' ); ?></label>
														<input type="number" id="cookieshift-content-padding" name="contentPadding" min="8" max="40" step="1" value="12">
													</div>
													<div class="cs-field-row">
														<label for="cookieshift-banner-radius"><?php esc_html_e( 'Banner border radius', 'cookieshift-consent-management' ); ?></label>
														<input type="number" id="cookieshift-banner-radius" name="bannerBorderRadius" min="0" max="32" step="1" value="0">
													</div>
												</div>
											</div>
										</div>
									</div>

									<div class="cs-subpanel" data-cs-panel="content" hidden>
										<div class="cs-card">
											<h3><?php esc_html_e( 'English content', 'cookieshift-consent-management' ); ?></h3>
											<div class="cs-field-row"><label for="cs-copy-title"><?php esc_html_e( 'Banner title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-copy-title" name="copyTitle" maxlength="500"></div>
											<div class="cs-field-row"><label for="cs-copy-subtitle"><?php esc_html_e( 'Banner description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-copy-subtitle" name="copySubtitle" rows="3" maxlength="500"></textarea></div>
											<div class="cs-field-row"><label for="cs-copy-accept"><?php esc_html_e( 'Accept button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-copy-accept" name="copyAccept" maxlength="500"></div>
											<div class="cs-field-row"><label for="cs-copy-reject"><?php esc_html_e( 'Reject button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-copy-reject" name="copyReject" maxlength="500"></div>
											<div class="cs-field-row"><label for="cs-copy-customize"><?php esc_html_e( 'Customize button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-copy-customize" name="copyCustomize" maxlength="500"></div>
											<div class="cs-field-row"><label for="cs-copy-save"><?php esc_html_e( 'Save button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-copy-save" name="copySave" maxlength="500"></div>
											<div class="cs-field-row"><label for="cs-copy-close"><?php esc_html_e( 'Close button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-copy-close" name="copyClose" maxlength="500"></div>
											<div class="cs-choice-row">
												<label><input type="checkbox" name="showPrivacyLink" value="1"> <?php esc_html_e( 'Show privacy link', 'cookieshift-consent-management' ); ?></label>
											</div>
											<div id="cookieshift-privacy-fields" hidden>
												<div class="cs-field-row"><label for="cookieshift-privacy-url"><?php esc_html_e( 'Link URL', 'cookieshift-consent-management' ); ?></label><input type="url" id="cookieshift-privacy-url" name="privacyLinkUrl" maxlength="500" placeholder="https://"></div>
												<div class="cs-field-row"><label for="cs-copy-revisit"><?php esc_html_e( 'Link text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-copy-revisit" name="copyRevisit" maxlength="500"></div>
											</div>
											<div class="cs-choice-row">
												<label><input type="checkbox" name="showLanguageSwitcher" value="1" checked> <?php esc_html_e( 'Show language switcher', 'cookieshift-consent-management' ); ?></label>
											</div>
										</div>
										<div class="cs-card" data-cat="necessary">
											<h3><?php esc_html_e( 'Necessary', 'cookieshift-consent-management' ); ?></h3>
											<div class="cs-field-row"><label for="cs-cat-necessary-title"><?php esc_html_e( 'Title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-cat-necessary-title" name="catNecessaryTitle" maxlength="200"></div>
											<div class="cs-field-row"><label for="cs-cat-necessary-desc"><?php esc_html_e( 'Description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-cat-necessary-desc" name="catNecessaryDescription" rows="2" maxlength="1000"></textarea></div>
											<div class="cs-field-row"><label for="cs-cat-necessary-always"><?php esc_html_e( 'Always active', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-cat-necessary-always" name="catNecessaryAlways" maxlength="80"></div>
											<div class="cs-choice-row"><span class="cs-lock-toggle" aria-disabled="true"><?php esc_html_e( 'Always active', 'cookieshift-consent-management' ); ?></span></div>
										</div>
										<div class="cs-card" data-cat="analytics">
											<h3><?php esc_html_e( 'Analytics', 'cookieshift-consent-management' ); ?></h3>
											<div class="cs-field-row"><label for="cs-cat-analytics-title"><?php esc_html_e( 'Title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-cat-analytics-title" name="catAnalyticsTitle" maxlength="200"></div>
											<div class="cs-field-row"><label for="cs-cat-analytics-desc"><?php esc_html_e( 'Description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-cat-analytics-desc" name="catAnalyticsDescription" rows="2" maxlength="1000"></textarea></div>
										</div>
										<div class="cs-card" data-cat="marketing">
											<h3><?php esc_html_e( 'Marketing', 'cookieshift-consent-management' ); ?></h3>
											<div class="cs-field-row"><label for="cs-cat-marketing-title"><?php esc_html_e( 'Title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-cat-marketing-title" name="catMarketingTitle" maxlength="200"></div>
											<div class="cs-field-row"><label for="cs-cat-marketing-desc"><?php esc_html_e( 'Description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-cat-marketing-desc" name="catMarketingDescription" rows="2" maxlength="1000"></textarea></div>
										</div>
										<div class="cs-card" data-cat="preferences">
											<h3><?php esc_html_e( 'Preference', 'cookieshift-consent-management' ); ?></h3>
											<div class="cs-field-row"><label for="cs-cat-preferences-title"><?php esc_html_e( 'Title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-cat-preferences-title" name="catPreferencesTitle" maxlength="200"></div>
											<div class="cs-field-row"><label for="cs-cat-preferences-desc"><?php esc_html_e( 'Description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-cat-preferences-desc" name="catPreferencesDescription" rows="2" maxlength="1000"></textarea></div>
										</div>
									</div>

									<div class="cs-subpanel" data-cs-panel="languages" hidden>
										<div class="cs-card">
											<h3><?php esc_html_e( 'Languages', 'cookieshift-consent-management' ); ?></h3>
											<p class="cs-consent__lede"><?php esc_html_e( 'Add languages and edit their banner text. English content stays on the Content tab.', 'cookieshift-consent-management' ); ?></p>
											<div class="cs-field-row">
												<label for="cookieshift-default-language"><?php esc_html_e( 'Default language', 'cookieshift-consent-management' ); ?></label>
												<input type="text" id="cookieshift-default-language" name="defaultLanguage" value="auto" maxlength="12">
											</div>
											<div class="cs-lang-add">
												<label class="screen-reader-text" for="cookieshift-new-lang"><?php esc_html_e( 'Language code', 'cookieshift-consent-management' ); ?></label>
												<input type="text" id="cookieshift-new-lang" maxlength="12" placeholder="<?php esc_attr_e( 'Language code', 'cookieshift-consent-management' ); ?>">
												<button type="button" class="cs-btn cs-btn--secondary" id="cookieshift-add-lang"><?php esc_html_e( 'Add Language', 'cookieshift-consent-management' ); ?></button>
											</div>
											<table class="cs-lang-table">
												<thead>
													<tr>
														<th><?php esc_html_e( 'Language', 'cookieshift-consent-management' ); ?></th>
														<th><?php esc_html_e( 'Code', 'cookieshift-consent-management' ); ?></th>
														<th><?php esc_html_e( 'Default', 'cookieshift-consent-management' ); ?></th>
														<th><?php esc_html_e( 'Edit Content', 'cookieshift-consent-management' ); ?></th>
														<th><?php esc_html_e( 'Delete', 'cookieshift-consent-management' ); ?></th>
													</tr>
												</thead>
												<tbody id="cookieshift-lang-rows"></tbody>
											</table>
											<div id="cookieshift-lang-editor" hidden>
												<h3 id="cookieshift-lang-editor-title"></h3>
												<div class="cs-field-row"><label for="cs-lang-title"><?php esc_html_e( 'Banner title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-title" data-lang-key="title" maxlength="500"></div>
												<div class="cs-field-row"><label for="cs-lang-subtitle"><?php esc_html_e( 'Banner description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-lang-subtitle" data-lang-key="subtitle" rows="3" maxlength="500"></textarea></div>
												<div class="cs-field-row"><label for="cs-lang-accept"><?php esc_html_e( 'Accept button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-accept" data-lang-key="accept" maxlength="500"></div>
												<div class="cs-field-row"><label for="cs-lang-reject"><?php esc_html_e( 'Reject button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-reject" data-lang-key="reject" maxlength="500"></div>
												<div class="cs-field-row"><label for="cs-lang-customize"><?php esc_html_e( 'Customize button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-customize" data-lang-key="customize" maxlength="500"></div>
												<div class="cs-field-row"><label for="cs-lang-save"><?php esc_html_e( 'Save button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-save" data-lang-key="save" maxlength="500"></div>
												<div class="cs-field-row"><label for="cs-lang-close"><?php esc_html_e( 'Close button text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-close" data-lang-key="close" maxlength="500"></div>
												<div class="cs-field-row"><label for="cs-lang-privacy"><?php esc_html_e( 'Privacy text', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-privacy" data-lang-key="revisit" maxlength="500"></div>
												<div class="cs-field-row"><label for="cs-lang-necessary-title"><?php esc_html_e( 'Necessary title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-necessary-title" data-lang-cat="necessary" data-lang-field="title" maxlength="200"></div>
												<div class="cs-field-row"><label for="cs-lang-necessary-desc"><?php esc_html_e( 'Necessary description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-lang-necessary-desc" data-lang-cat="necessary" data-lang-field="description" rows="2" maxlength="1000"></textarea></div>
												<div class="cs-field-row"><label for="cs-lang-analytics-title"><?php esc_html_e( 'Analytics title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-analytics-title" data-lang-cat="analytics" data-lang-field="title" maxlength="200"></div>
												<div class="cs-field-row"><label for="cs-lang-analytics-desc"><?php esc_html_e( 'Analytics description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-lang-analytics-desc" data-lang-cat="analytics" data-lang-field="description" rows="2" maxlength="1000"></textarea></div>
												<div class="cs-field-row"><label for="cs-lang-marketing-title"><?php esc_html_e( 'Marketing title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-marketing-title" data-lang-cat="marketing" data-lang-field="title" maxlength="200"></div>
												<div class="cs-field-row"><label for="cs-lang-marketing-desc"><?php esc_html_e( 'Marketing description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-lang-marketing-desc" data-lang-cat="marketing" data-lang-field="description" rows="2" maxlength="1000"></textarea></div>
												<div class="cs-field-row"><label for="cs-lang-preferences-title"><?php esc_html_e( 'Preference title', 'cookieshift-consent-management' ); ?></label><input type="text" id="cs-lang-preferences-title" data-lang-cat="preferences" data-lang-field="title" maxlength="200"></div>
												<div class="cs-field-row"><label for="cs-lang-preferences-desc"><?php esc_html_e( 'Preference description', 'cookieshift-consent-management' ); ?></label><textarea id="cs-lang-preferences-desc" data-lang-cat="preferences" data-lang-field="description" rows="2" maxlength="1000"></textarea></div>
											</div>
										</div>
									</div>

									<div class="cs-subpanel" data-cs-panel="compliance" hidden>
										<div class="cs-card">
											<div class="cs-field-row">
												<label for="cookieshift-compliance-mode"><?php esc_html_e( 'Compliance mode', 'cookieshift-consent-management' ); ?></label>
												<select id="cookieshift-compliance-mode" name="complianceMode">
													<?php
													$cookieshift_modes = array( 'GDPR', 'UK_GDPR', 'CCPA', 'CPRA', 'LGPD', 'DPDP', 'PIPEDA', 'POPIA', 'APPI', 'VCDPA', 'CPA', 'CTDPA', 'UCPA', 'TDPSA', 'FDBR', 'EPRIVACY' );
													foreach ( $cookieshift_modes as $cookieshift_mode ) {
														echo '<option value="' . esc_attr( $cookieshift_mode ) . '">' . esc_html( $cookieshift_mode ) . '</option>';
													}
													?>
												</select>
											</div>
											<div class="cs-choice-row">
												<label><input type="checkbox" name="strictMode" value="1" checked> <?php esc_html_e( 'Strict mode', 'cookieshift-consent-management' ); ?></label>
											</div>
											<div class="cs-choice-row">
												<label><input type="checkbox" name="doNotSellEnabled" value="1"> <?php esc_html_e( 'Do Not Sell', 'cookieshift-consent-management' ); ?></label>
											</div>
											<div class="cs-field-row">
												<label for="cookieshift-expiration"><?php esc_html_e( 'Consent expiration', 'cookieshift-consent-management' ); ?></label>
												<select id="cookieshift-expiration" name="consentExpirationDays">
													<option value="30">30</option>
													<option value="90">90</option>
													<option value="180">180</option>
													<option value="365">365</option>
												</select>
											</div>
										</div>
									</div>

									<div class="cs-subpanel" data-cs-panel="integrations" hidden>
										<?php /* Retained so existing integration settings still save. Not shown in Consent Setup tabs. */ ?>
										<div class="cs-card">
											<div class="cs-choice-row cs-choice-row--stack">
												<label><input type="checkbox" name="googleAnalytics" value="1" checked> <?php esc_html_e( 'Google Analytics', 'cookieshift-consent-management' ); ?></label>
												<label><input type="checkbox" name="gtm" value="1" checked> <?php esc_html_e( 'Google Tag Manager', 'cookieshift-consent-management' ); ?></label>
												<label><input type="checkbox" name="facebookPixel" value="1" checked> <?php esc_html_e( 'Facebook Pixel', 'cookieshift-consent-management' ); ?></label>
												<label><input type="checkbox" name="consentModeEnabled" value="1" checked> <?php esc_html_e( 'Google Consent Mode', 'cookieshift-consent-management' ); ?></label>
											</div>
										</div>
									</div>
								</form>

								<div class="cs-card cs-consent__savebar">
									<p class="cs-consent__unsaved" id="cookieshift-consent-unsaved" hidden><span class="cs-unsaved-dot" aria-hidden="true"></span><?php esc_html_e( 'Unsaved changes detected', 'cookieshift-consent-management' ); ?></p>
									<p class="cs-consent__notice" id="cookieshift-consent-notice" hidden></p>
									<button type="button" class="cs-btn cs-btn--primary" id="cookieshift-consent-save"><svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path d="M4.5 10.5l3.5 3.5 7.5-8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><?php esc_html_e( 'Save Changes', 'cookieshift-consent-management' ); ?></button>
								</div>
							</div>

							<aside class="cs-consent__preview">
								<div class="cs-card">
									<div class="cs-consent__preview-head">
										<h3><?php esc_html_e( 'Live preview', 'cookieshift-consent-management' ); ?></h3>
										<div class="cs-subtabs" id="cookieshift-preview-devices" aria-label="<?php esc_attr_e( 'Preview size', 'cookieshift-consent-management' ); ?>">
											<button type="button" class="cs-subtabs__btn is-active" data-cs-device="desktop"><?php esc_html_e( 'Desktop', 'cookieshift-consent-management' ); ?></button>
											<button type="button" class="cs-subtabs__btn" data-cs-device="tablet"><?php esc_html_e( 'Tablet', 'cookieshift-consent-management' ); ?></button>
											<button type="button" class="cs-subtabs__btn" data-cs-device="mobile"><?php esc_html_e( 'Mobile', 'cookieshift-consent-management' ); ?></button>
										</div>
									</div>
									<div class="cs-preview-stage" id="cookieshift-preview-stage" data-device="desktop">
										<div class="cs-preview-frame" id="cookieshift-preview-frame"></div>
									</div>
								</div>
							</aside>
						</div>
					</div>
				</div>

				<!-- TAB 3: Go Pro -->
				<div class="cs-tab-panel" id="cs-tab-go-pro" role="tabpanel" aria-labelledby="cs-tab-btn-go-pro" data-tab-panel="go-pro" hidden>
					<div class="cs-pro-banner">
						<div class="cs-pro-banner__content">
							<h2><?php esc_html_e( 'CookieShift plans', 'cookieshift-consent-management' ); ?></h2>
							<ul class="cs-pro-banner__features">
								<li><?php esc_html_e( 'Larger scan page limits', 'cookieshift-consent-management' ); ?></li>
								<li><?php esc_html_e( 'Scheduled scans', 'cookieshift-consent-management' ); ?></li>
								<li><?php esc_html_e( 'More AI analysis tokens', 'cookieshift-consent-management' ); ?></li>
								<li><?php esc_html_e( 'Additional websites on Agency', 'cookieshift-consent-management' ); ?></li>
							</ul>
						</div>
						<a class="cs-btn cs-btn--primary cs-pro-banner__cta" href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
					</div>

					<div class="cs-features-grid">
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-search"></span></div>
							<h4><?php esc_html_e( 'Larger scan limits', 'cookieshift-consent-management' ); ?></h4>
							<p><?php esc_html_e( 'Increase pages per scan and monthly scan allowance on paid CookieShift plans.', 'cookieshift-consent-management' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-clipboard"></span></div>
							<h4><?php esc_html_e( 'Additional websites', 'cookieshift-consent-management' ); ?></h4>
							<p><?php esc_html_e( 'Free and Essential include 1 website. Agency allows unlimited domains.', 'cookieshift-consent-management' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-location"></span></div>
							<h4><?php esc_html_e( 'Geo Targeting', 'cookieshift-consent-management' ); ?></h4>
							<p><?php esc_html_e( 'Show the right banner for each visitor region.', 'cookieshift-consent-management' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-list-view"></span></div>
							<h4><?php esc_html_e( 'Scheduled Scans', 'cookieshift-consent-management' ); ?></h4>
							<p><?php esc_html_e( 'Run recurring CookieShift scans on Essential and higher plans.', 'cookieshift-consent-management' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-admin-generic"></span></div>
							<h4><?php esc_html_e( 'Advanced Rules', 'cookieshift-consent-management' ); ?></h4>
							<p><?php esc_html_e( 'Fine-tune consent behavior with powerful controls.', 'cookieshift-consent-management' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
						</div>
						<div class="cs-feature-card cs-card">
							<div class="cs-feature-card__icon"><span class="dashicons dashicons-translation"></span></div>
							<h4><?php esc_html_e( 'Bring Your Own AI', 'cookieshift-consent-management' ); ?></h4>
							<p><?php esc_html_e( 'Connect your own AI provider on Pro and higher plans to help analyze cookies.', 'cookieshift-consent-management' ); ?></p>
							<a href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
						</div>
					</div>
				</div>

				<!-- TAB 4: Site Details -->
				<div class="cs-tab-panel" id="cs-tab-site-details" role="tabpanel" aria-labelledby="cs-tab-btn-site-details" data-tab-panel="site-details" hidden>
					<div class="cs-details-grid">
						<div class="cs-card cs-detail-card">
							<h3 class="cs-detail-card__title"><?php esc_html_e( 'Connection', 'cookieshift-consent-management' ); ?></h3>
							<dl class="cs-detail-list">
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Site ID', 'cookieshift-consent-management' ); ?></dt>
									<dd>
										<code id="cookieshift-site-id"><?php echo esc_html( $site_id ); ?></code>
										<button type="button" class="cs-copy-button cs-icon-button" id="cookieshift-copy-site-id" aria-label="<?php esc_attr_e( 'Copy site ID', 'cookieshift-consent-management' ); ?>">
											<span class="dashicons dashicons-admin-page" aria-hidden="true"></span>
										</button>
									</dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Workspace', 'cookieshift-consent-management' ); ?></dt>
									<dd><?php echo esc_html( '' !== $workspace_name ? $workspace_name : '—' ); ?></dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Version', 'cookieshift-consent-management' ); ?></dt>
									<dd><?php echo esc_html( COOKIESHIFT_VERSION ); ?></dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Connection Date', 'cookieshift-consent-management' ); ?></dt>
									<dd><?php echo esc_html( cookieshift_format_admin_datetime( $connected_at ) ); ?></dd>
								</div>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Last Sync', 'cookieshift-consent-management' ); ?></dt>
									<dd id="cookieshift-last-sync"><?php echo esc_html( cookieshift_format_admin_datetime( $last_sync_at ) ); ?></dd>
								</div>
							</dl>
						</div>

						<div class="cs-card cs-detail-card">
							<h3 class="cs-detail-card__title"><?php esc_html_e( 'Technical', 'cookieshift-consent-management' ); ?></h3>
							<dl class="cs-detail-list">
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Internal Identifier', 'cookieshift-consent-management' ); ?></dt>
									<dd><code><?php echo esc_html( $install_id ); ?></code></dd>
								</div>
								<?php if ( '' !== $workspace_id ) : ?>
									<div class="cs-detail-list__row">
										<dt><?php esc_html_e( 'Workspace ID', 'cookieshift-consent-management' ); ?></dt>
										<dd><code><?php echo esc_html( $workspace_id ); ?></code></dd>
									</div>
								<?php endif; ?>
								<div class="cs-detail-list__row">
									<dt><?php esc_html_e( 'Property URL', 'cookieshift-consent-management' ); ?></dt>
									<dd><?php echo esc_html( $site_url ); ?></dd>
								</div>
							</dl>
						</div>
					</div>

					<?php if ( is_array( $health_notice ) ) : ?>
						<div class="cs-info-panel cs-info-panel--success" role="status">
							<div class="cs-info-panel__header">
								<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
								<strong><?php esc_html_e( 'Module Health', 'cookieshift-consent-management' ); ?></strong>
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
								<strong><?php esc_html_e( 'Embed Mode', 'cookieshift-consent-management' ); ?></strong>
								<?php if ( ! empty( $embed_notice['pill'] ) ) : ?>
									<span class="cs-info-panel__pill"><?php echo esc_html( (string) $embed_notice['pill'] ); ?></span>
								<?php endif; ?>
							</div>
							<p class="cs-info-panel__message"><?php echo esc_html( (string) ( $embed_notice['message'] ?? '' ) ); ?></p>
						</div>
					<?php endif; ?>

					<div class="cs-card cs-sync-actions">
						<div class="cs-sync-actions__inner">
							<span class="cs-live-pill cookieshift-sync-pill" id="cookieshift-sync-pill"><?php esc_html_e( 'Live sync', 'cookieshift-consent-management' ); ?></span>
							<button type="button" class="cs-btn cs-btn--secondary cs-refresh-button" id="cookieshift-refresh-analytics"><?php esc_html_e( 'Refresh Analytics', 'cookieshift-consent-management' ); ?></button>
						</div>
					</div>
				</div>
			</div>

		<?php endif; ?>

		<?php if ( 'connected' !== $connection_status ) : ?>
			<div class="cs-pro-banner cs-pro-banner--page">
				<div class="cs-pro-banner__content">
					<h2><?php esc_html_e( 'CookieShift plans', 'cookieshift-consent-management' ); ?></h2>
					<ul class="cs-pro-banner__features">
						<li><?php esc_html_e( 'Larger scan page limits', 'cookieshift-consent-management' ); ?></li>
						<li><?php esc_html_e( 'Scheduled scans', 'cookieshift-consent-management' ); ?></li>
						<li><?php esc_html_e( 'More AI analysis tokens', 'cookieshift-consent-management' ); ?></li>
						<li><?php esc_html_e( 'Additional websites on Agency', 'cookieshift-consent-management' ); ?></li>
					</ul>
				</div>
				<a class="cs-btn cs-btn--primary cs-pro-banner__cta" href="<?php echo esc_url( $pricing_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View plans', 'cookieshift-consent-management' ); ?></a>
			</div>
		<?php endif; ?>

		<footer class="cs-page-footer">
			<p class="cs-page-footer__brand"><?php esc_html_e( 'CookieShift for WordPress', 'cookieshift-consent-management' ); ?></p>
			<nav class="cs-page-footer__links" aria-label="<?php esc_attr_e( 'CookieShift links', 'cookieshift-consent-management' ); ?>">
				<a href="<?php echo esc_url( $docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'cookieshift-consent-management' ); ?></a>
				<a href="<?php echo esc_url( $support_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'cookieshift-consent-management' ); ?></a>
				<a href="<?php echo esc_url( 'https://cookieshift.com/changelog' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Changelog', 'cookieshift-consent-management' ); ?></a>
				<a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy', 'cookieshift-consent-management' ); ?></a>
			</nav>
			<span class="cs-page-footer__version"><?php echo esc_html( 'v' . COOKIESHIFT_VERSION ); ?></span>
		</footer>
	</div>
</div>
	<?php
}
