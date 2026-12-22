<?php
/**
 * Admin-only deactivation feedback and review prompt.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Record that consent activity exists, without touching consent collection.
 *
 * @param array<string, mixed> $analytics Analytics payload.
 * @return void
 */
function cookieshift_note_consent_activity( $analytics ) {
	if ( ! is_array( $analytics ) || empty( $analytics['success'] ) ) {
		return;
	}
	$count = isset( $analytics['totalDecisions'] ) ? (int) $analytics['totalDecisions'] : 0;
	if ( $count < 1 ) {
		$count = (int) ( $analytics['accepted'] ?? 0 ) + (int) ( $analytics['rejected'] ?? 0 ) + (int) ( $analytics['customized'] ?? 0 );
	}
	if ( $count < 1 ) {
		return;
	}
	$stored = (int) get_option( 'cookieshift_consent_record_count', 0 );
	if ( $count > $stored ) {
		update_option( 'cookieshift_consent_record_count', $count, false );
	}
	if ( ! get_option( 'cookieshift_consent_activity_started' ) ) {
		update_option( 'cookieshift_consent_activity_started', time(), false );
	}
}

/**
 * @return array{status: string, snooze_until: int}
 */
function cookieshift_get_review_prompt_state() {
	$state = get_option( 'cookieshift_review_prompt', array() );
	if ( ! is_array( $state ) ) {
		$state = array();
	}
	$status = isset( $state['status'] ) ? sanitize_key( (string) $state['status'] ) : 'pending';
	if ( ! in_array( $status, array( 'pending', 'snoozed', 'done', 'dismissed', 'shown' ), true ) ) {
		$status = 'pending';
	}
	return array(
		'status'       => $status,
		'snooze_until' => isset( $state['snooze_until'] ) ? (int) $state['snooze_until'] : 0,
	);
}

/**
 * @return bool
 */
function cookieshift_review_prompt_is_eligible() {
	if ( (int) get_option( 'cookieshift_consent_record_count', 0 ) < 5 ) {
		return false;
	}
	$state = cookieshift_get_review_prompt_state();
	if ( in_array( $state['status'], array( 'done', 'dismissed', 'shown' ), true ) ) {
		return false;
	}
	if ( 'snoozed' === $state['status'] && $state['snooze_until'] > time() ) {
		return false;
	}
	return true;
}

/**
 * @param string $status       pending|snoozed|done|dismissed.
 * @param int    $snooze_until Unix time.
 * @return void
 */
function cookieshift_update_review_prompt_state( $status, $snooze_until = 0 ) {
	update_option(
		'cookieshift_review_prompt',
		array(
			'status'       => $status,
			'snooze_until' => (int) $snooze_until,
		),
		false
	);
}

/**
 * Allowed deactivation reasons.
 *
 * @return array<string, string>
 */
function cookieshift_deactivation_reasons() {
	return array(
		'no_longer_needed' => __( 'I no longer need a cookie consent plugin', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'technical_issues' => __( 'I had technical issues', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'difficult'        => __( 'CookieShift is difficult to configure', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'another_plugin'   => __( 'I found another plugin', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'missing_feature'  => __( 'CookieShift is missing a feature I need', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'temporary'        => __( 'I am temporarily disabling it', 'cookieshift-cookie-consent-banner-compliance-manager' ),
		'other'            => __( 'Other', 'cookieshift-cookie-consent-banner-compliance-manager' ),
	);
}

/**
 * @param string $hook_suffix Admin hook.
 * @return void
 */
function cookieshift_enqueue_deactivation_prompt( $hook ) {
	if ( 'plugins.php' !== $hook || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$GLOBALS['cookieshift_plugins_screen'] = true;
	wp_enqueue_style(
		'cookieshift-deactivate',
		plugins_url( 'assets/cs-deactivate.css', COOKIESHIFT_PLUGIN_FILE ),
		array(),
		COOKIESHIFT_VERSION
	);
	wp_enqueue_script(
		'cookieshift-deactivate',
		plugins_url( 'assets/cs-deactivate.js', COOKIESHIFT_PLUGIN_FILE ),
		array(),
		COOKIESHIFT_VERSION,
		true
	);
	wp_localize_script(
		'cookieshift-deactivate',
		'cookieshiftDeactivate',
		array(
			'plugin'  => COOKIESHIFT_PLUGIN_BASENAME,
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'cookieshift_deactivate_feedback' ),
			'detail'  => array( 'technical_issues', 'another_plugin', 'missing_feature', 'other' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'cookieshift_enqueue_deactivation_prompt' );

/**
 * @return void
 */
function cookieshift_print_deactivation_modal() {
	if ( empty( $GLOBALS['cookieshift_plugins_screen'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$reasons = cookieshift_deactivation_reasons();
	?>
	<div class="cs-deactivate" id="cs-deactivate" hidden>
		<div class="cs-deactivate-dialog" role="dialog" aria-modal="true" aria-labelledby="cs-deactivate-title">
			<h2 class="cs-deactivate-title" id="cs-deactivate-title"><?php esc_html_e( 'Why are you deactivating CookieShift?', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
			<form class="cs-deactivate-form" id="cs-deactivate-form">
				<div class="cs-deactivate-options">
					<?php foreach ( $reasons as $value => $label ) : ?>
						<label class="cs-deactivate-option">
							<input type="radio" name="cs_deactivate_reason" value="<?php echo esc_attr( $value ); ?>">
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<label class="cs-deactivate-note" id="cs-deactivate-note" hidden>
					<span class="screen-reader-text"><?php esc_html_e( 'Optional feedback', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></span>
					<textarea class="cs-deactivate-text" name="cs_deactivate_message" rows="3" maxlength="1000" placeholder="<?php esc_attr_e( 'Optional details', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?>"></textarea>
				</label>
				<div class="cs-deactivate-actions">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Deactivate Plugin', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
					<button type="button" class="button" data-cs-deactivate-skip="1"><?php esc_html_e( 'Skip', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
					<button type="button" class="button" data-cs-deactivate-cancel="1"><?php esc_html_e( 'Cancel', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
				</div>
			</form>
		</div>
	</div>
	<?php
}
add_action( 'admin_footer', 'cookieshift_print_deactivation_modal', 1 );

/**
 * @return void
 */
function cookieshift_ajax_deactivation_feedback() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}
	check_ajax_referer( 'cookieshift_deactivate_feedback', 'nonce' );
	$allowed = array_keys( cookieshift_deactivation_reasons() );
	$reason  = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
	if ( ! in_array( $reason, $allowed, true ) ) {
		$reason = '';
	}
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	if ( strlen( $message ) > 1000 ) {
		$message = substr( $message, 0, 1000 );
	}
	update_option(
		'cookieshift_deactivation_feedback',
		array(
			'reason'  => $reason,
			'message' => $message,
			'time'    => time(),
		),
		false
	);
	cookieshift_post_wp_feedback( 'deactivation', $reason, $message );
	wp_send_json_success();
}
add_action( 'wp_ajax_cookieshift_deactivation_feedback', 'cookieshift_ajax_deactivation_feedback' );

/**
 * @param string $hook_suffix Admin hook.
 * @return void
 */
function cookieshift_enqueue_review_prompt( $hook_suffix ) {
	if ( 'toplevel_page_' . COOKIESHIFT_MENU_SLUG !== $hook_suffix || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_style(
		'cookieshift-review',
		plugins_url( 'assets/cs-review.css', COOKIESHIFT_PLUGIN_FILE ),
		array(),
		COOKIESHIFT_VERSION
	);
	wp_enqueue_script(
		'cookieshift-review',
		plugins_url( 'assets/cs-review.js', COOKIESHIFT_PLUGIN_FILE ),
		array(),
		COOKIESHIFT_VERSION,
		true
	);
	wp_localize_script(
		'cookieshift-review',
		'cookieshiftReview',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'cookieshift_review_prompt' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'cookieshift_enqueue_review_prompt' );

/**
 * WordPress.org review form for this plugin.
 *
 * @return string
 */
function cookieshift_wordpress_review_url() {
	return 'https://wordpress.org/support/plugin/cookieshift-cookie-consent-banner-compliance-manager/reviews/#new-post';
}

/**
 * Rating popup after 5 recorded consents. Shown once to administrators.
 *
 * @return void
 */
function cookieshift_render_rating_popup() {
	if ( ! current_user_can( 'manage_options' ) || ! cookieshift_review_prompt_is_eligible() ) {
		return;
	}
	cookieshift_update_review_prompt_state( 'shown', 0 );
	$review_url = cookieshift_wordpress_review_url();
	?>
	<div class="cs-review" id="cs-review" role="presentation">
		<div class="cs-review-dialog" role="dialog" aria-modal="true" aria-labelledby="cs-review-title">
			<h2 class="cs-review-title" id="cs-review-title"><?php esc_html_e( 'Enjoying CookieShift? ⭐', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></h2>
			<p class="cs-review-copy"><?php esc_html_e( "If CookieShift is helping you manage cookie consent, we'd love to hear from you.", 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></p>
			<div class="cs-review-actions">
				<a class="button button-primary" data-cs-review="rate" href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Rate CookieShift', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></a>
				<button type="button" class="button" data-cs-review="dismiss"><?php esc_html_e( 'Not now', 'cookieshift-cookie-consent-banner-compliance-manager' ); ?></button>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Forward optional plugin feedback. Non-blocking and limited to the site URL.
 *
 * @param string $event   deactivation|review_click|review_dismiss.
 * @param string $reason  Reason key.
 * @param string $message Optional note.
 * @return void
 */
function cookieshift_post_wp_feedback( $event, $reason, $message ) {
	$allowed = array( 'deactivation', 'review_click', 'review_dismiss' );
	$event   = sanitize_key( (string) $event );
	if ( ! in_array( $event, $allowed, true ) ) {
		return;
	}
	$site_url = trim( (string) get_option( COOKIESHIFT_OPTION_SITE_URL, '' ) );
	if ( '' === $site_url ) {
		$site_url = cookieshift_normalize_site_url( home_url( '/' ) );
	}
	$origin  = untrailingslashit( (string) apply_filters( 'cookieshift_embed_origin', COOKIESHIFT_EMBED_ORIGIN ) );
	$headers = cookieshift_plugin_api_headers();
	$headers['Content-Type'] = 'application/json';
	wp_remote_post(
		$origin . '/api/wp-feedback',
		array(
			'timeout'  => 2,
			'blocking' => false,
			'headers'  => $headers,
			'body'     => wp_json_encode(
				array(
					'site_url'       => $site_url,
					'plugin_version' => COOKIESHIFT_VERSION,
					'wp_version'     => get_bloginfo( 'version' ),
					'reason'         => sanitize_key( (string) $reason ),
					'message'        => sanitize_textarea_field( (string) $message ),
					'event'          => $event,
					'created_at'     => gmdate( 'c' ),
				)
			),
		)
	);
}

/**
 * @return void
 */
function cookieshift_ajax_review_prompt() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
	}
	check_ajax_referer( 'cookieshift_review_prompt', 'nonce' );
	$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
	if ( 'rate' === $choice ) {
		cookieshift_update_review_prompt_state( 'done', 0 );
		cookieshift_post_wp_feedback( 'review_click', 'rate', '' );
	} elseif ( 'later' === $choice ) {
		cookieshift_update_review_prompt_state( 'snoozed', time() + ( 14 * DAY_IN_SECONDS ) );
	} elseif ( 'dismiss' === $choice ) {
		cookieshift_update_review_prompt_state( 'dismissed', 0 );
		cookieshift_post_wp_feedback( 'review_dismiss', 'dismiss', '' );
	} else {
		wp_send_json_error( array( 'message' => 'invalid' ), 400 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_cookieshift_review_prompt', 'cookieshift_ajax_review_prompt' );
