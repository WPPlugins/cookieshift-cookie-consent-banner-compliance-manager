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
	$today_row         = ! empty( $trends ) ? $trends[ count( $trends ) - 1 ] : array();
	$today_accepted    = (int) ( $today_row['accepted'] ?? $accepted );
	$today_rejected    = (int) ( $today_row['rejected'] ?? $rejected );
	$today_custom      = (int) ( $today_row['customized'] ?? $customized );
	$today_total       = (int) ( $today_row['total'] ?? ( $today_accepted + $today_rejected + $today_custom ) );
	$today_rate        = $today_total > 0 ? round( ( $today_accepted / $today_total ) * 100 ) : round( $rate );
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
							<span class="cs-overview-card__value" data-metric="cookieCount"><?php echo esc_html( (string) $cookie_count ); ?> <?php esc_html_e( 'detected', 'cookieshift-consent-management' ); ?></span>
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
						<?php if ( $analytics_err ) : ?>
							<div class="cs-panel-warning"><?php echo esc_html( $analytics_err ); ?></div>
						<?php elseif ( $has_analytics ) : ?>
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
										<span class="cs-today-summary__value cs-today-summary__value--rate" data-metric="consentRate"><?php echo esc_html( (string) $today_rate ); ?>%</span>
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
												<strong data-donut-total><?php echo esc_html( (string) $total_submits ); ?></strong>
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
						<?php else : ?>
							<div class="cs-loading-state"><?php esc_html_e( 'Loading analytics…', 'cookieshift-consent-management' ); ?></div>
						<?php endif; ?>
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
