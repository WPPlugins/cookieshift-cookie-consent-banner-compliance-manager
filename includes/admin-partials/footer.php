<?php
/**
 * CookieShift admin plugin footer partial.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the admin plugin footer.
 *
 * @param array $args {
 *     @type string $docs_url    Documentation URL.
 *     @type string $support_url Support URL.
 *     @type string $privacy_url Privacy policy URL.
 * }
 * @return void
 */
function cookieshift_render_admin_footer( $args ) {
	if ( ! is_array( $args ) ) {
		return;
	}

	$docs_url    = isset( $args['docs_url'] ) ? (string) $args['docs_url'] : 'https://cookieshift.com/docs';
	$support_url = isset( $args['support_url'] ) ? (string) $args['support_url'] : 'https://cookieshift.com/help';
	$privacy_url = isset( $args['privacy_url'] ) ? (string) $args['privacy_url'] : 'https://cookieshift.com/legal/privacy';
	$changelog   = 'https://cookieshift.com/changelog';
	?>
		<footer class="cs-page-footer">
			<span class="cs-page-footer__brand"><?php esc_html_e( 'CookieShift for WordPress', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
			<nav class="cs-page-footer__links" aria-label="<?php esc_attr_e( 'CookieShift links', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>">
				<a href="<?php echo esc_url( $docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
				<a href="<?php echo esc_url( $support_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
				<a href="<?php echo esc_url( $changelog ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Changelog', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
				<a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
			</nav>
			<span class="cs-page-footer__version"><?php echo esc_html( 'v' . COOKIESHIFT_VERSION ); ?></span>
		</footer>
	<?php
}
