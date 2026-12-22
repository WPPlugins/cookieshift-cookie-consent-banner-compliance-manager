<?php
/**
 * Consent Setup color field (swatch + hex) partial.
 *
 * @package CookieShift
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a color field with a real color picker and synced hex text.
 *
 * The hex text input has no name attribute (not submitted). The color input
 * keeps the existing name / data-* attributes used by admin-consent-setup.js.
 *
 * @param array $args {
 *     @type string $name          Input name (required).
 *     @type string $label         Visible label.
 *     @type string $value         Default hex value.
 *     @type string $id            Optional input id.
 *     @type bool   $omit          Whether to set data-omit="1".
 *     @type string $pro_field     Optional data-cs-pro-field value.
 *     @type string $label_class   Optional extra class on the label text.
 * }
 * @return void
 */
function cookieshift_render_color_field( $args ) {
	if ( ! is_array( $args ) || empty( $args['name'] ) ) {
		return;
	}

	$name       = (string) $args['name'];
	$label      = isset( $args['label'] ) ? (string) $args['label'] : $name;
	$value      = isset( $args['value'] ) ? (string) $args['value'] : '#000000';
	$id         = isset( $args['id'] ) ? (string) $args['id'] : '';
	$omit       = ! empty( $args['omit'] );
	$pro_field  = isset( $args['pro_field'] ) ? (string) $args['pro_field'] : '';
	$label_class = isset( $args['label_class'] ) ? (string) $args['label_class'] : 'cs-color-field__label';

	if ( ! preg_match( '/^#[0-9A-Fa-f]{6}$/', $value ) ) {
		$value = '#000000';
	}

	$hex_display = strtoupper( $value );
	$input_id    = '' !== $id ? $id : 'cs-color-' . sanitize_key( $name );
	$hex_id      = $input_id . '-hex';
	?>
	<label class="cs-color-field" for="<?php echo esc_attr( $input_id ); ?>">
		<span class="<?php echo esc_attr( $label_class ); ?>"><?php echo esc_html( $label ); ?></span>
		<span class="cs-color-field__control">
			<input
				type="color"
				class="cs-color-field__picker"
				id="<?php echo esc_attr( $input_id ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				<?php echo $omit ? ' data-omit="1"' : ''; ?>
				<?php echo '' !== $pro_field ? ' data-cs-pro-field="' . esc_attr( $pro_field ) . '"' : ''; ?>
			/>
			<input
				type="text"
				class="cs-color-field__hex"
				id="<?php echo esc_attr( $hex_id ); ?>"
				value="<?php echo esc_attr( $hex_display ); ?>"
				maxlength="7"
				spellcheck="false"
				autocomplete="off"
				aria-label="<?php echo esc_attr( sprintf( /* translators: %s: color field label */ __( '%s hex value', 'cookieshift-cookie-consent-banner-compliance-manager' ), $label ) ); ?>"
				data-cs-color-hex-for="<?php echo esc_attr( $name ); ?>"
			/>
		</span>
	</label>
	<?php
}
