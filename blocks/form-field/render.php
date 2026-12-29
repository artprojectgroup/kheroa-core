<?php
/**
 * Server render for kheroa-core/form-field.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var WP_Block            $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_name = sanitize_key( (string) ( $attributes['name'] ?? '' ) );
if ( '' === $kheroa_core_name ) {
	return;
}
$kheroa_core_type     = (string) ( $attributes['type'] ?? 'text' );
$kheroa_core_field    = 'kheroa_core_f_' . $kheroa_core_name;
$kheroa_core_id       = wp_unique_id( 'kheroa-core-field-' . $kheroa_core_name . '-' );
$kheroa_core_label    = (string) ( $attributes['label'] ?? '' );
$kheroa_core_holder   = (string) ( $attributes['placeholder'] ?? '' );
$kheroa_core_required = ! empty( $attributes['required'] );
$kheroa_core_req      = $kheroa_core_required ? ' required aria-required="true"' : '';
$kheroa_core_common   = ' id="' . esc_attr( $kheroa_core_id ) . '" name="' . esc_attr( $kheroa_core_field ) . '"' . $kheroa_core_req;
$kheroa_core_mark     = $kheroa_core_required ? ' <span class="wp-block-kheroa-core-form-field__required" aria-hidden="true">*</span>' : '';
// Placeholders are not labels: when there is no label, the placeholder becomes a visually hidden one.
$kheroa_core_text    = '' !== $kheroa_core_label ? $kheroa_core_label : $kheroa_core_holder;
$kheroa_core_hidden  = '' === $kheroa_core_label ? ' class="screen-reader-text"' : '';
$kheroa_core_auto    = array(
	'email' => 'email',
	'tel'   => 'tel',
	'url'   => 'url',
);
$kheroa_core_options = Kheroa_Core_Forms::options( $attributes );
$kheroa_core_limits  = static function () use ( $attributes ): string {
	$out = '';
	foreach ( array( 'min', 'max', 'step' ) as $key ) {
		$value = (string) ( $attributes[ $key ] ?? '' );
		if ( is_numeric( $value ) ) {
			$out .= ' ' . $key . '="' . esc_attr( $value ) . '"';
		}
	}
	return $out;
};

if ( 'hidden' === $kheroa_core_type ) {
	// The value is read from the saved block on submission, never from the request.
	printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $kheroa_core_field ), esc_attr( (string) ( $attributes['value'] ?? '' ) ) );
	return;
}

$kheroa_core_wrapper = get_block_wrapper_attributes( array( 'class' => 'is-type-' . $kheroa_core_type ) );

if ( in_array( $kheroa_core_type, array( 'radio', 'checkbox', 'rating' ), true ) ) {
	$kheroa_core_input     = 'checkbox' === $kheroa_core_type ? 'checkbox' : 'radio';
	$kheroa_core_name_attr = 'checkbox' === $kheroa_core_type ? $kheroa_core_field . '[]' : $kheroa_core_field;
	echo '<fieldset ' . $kheroa_core_wrapper . '><legend>' . esc_html( $kheroa_core_text ) . $kheroa_core_mark . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper escaped by WordPress; mark is static.
	if ( 'rating' === $kheroa_core_type ) {
		$kheroa_core_max = max( 2, min( 10, (int) ( is_numeric( $attributes['max'] ?? '' ) ? $attributes['max'] : 5 ) ) );
		echo '<span class="wp-block-kheroa-core-form-field__stars">';
		for ( $kheroa_core_i = $kheroa_core_max; $kheroa_core_i >= 1; $kheroa_core_i-- ) {
			$kheroa_core_oid = $kheroa_core_id . '-' . $kheroa_core_i;
			/* translators: 1: rating, 2: maximum. */
			$kheroa_core_alt = sprintf( __( '%1$d of %2$d', 'kheroa-core' ), $kheroa_core_i, $kheroa_core_max );
			echo '<input type="radio" id="' . esc_attr( $kheroa_core_oid ) . '" name="' . esc_attr( $kheroa_core_field ) . '" value="' . (int) $kheroa_core_i . '"' . ( $kheroa_core_required && $kheroa_core_max === $kheroa_core_i ? ' required' : '' ) . '><label for="' . esc_attr( $kheroa_core_oid ) . '" title="' . esc_attr( $kheroa_core_alt ) . '"><span class="screen-reader-text">' . esc_html( $kheroa_core_alt ) . '</span></label>';
		}
		echo '</span>';
	} else {
		$kheroa_core_images = array_map( 'trim', explode( "\n", (string) ( $attributes['images'] ?? '' ) ) );
		foreach ( $kheroa_core_options as $kheroa_core_i => $kheroa_core_option ) {
			$kheroa_core_oid   = $kheroa_core_id . '-' . $kheroa_core_i;
			$kheroa_core_image = ! empty( $kheroa_core_images[ $kheroa_core_i ] ) ? '<img src="' . esc_url( $kheroa_core_images[ $kheroa_core_i ] ) . '" alt="" loading="lazy" decoding="async">' : '';
			// Only the first radio carries "required"; checkboxes are checked on the server.
			$kheroa_core_flag = $kheroa_core_required && 'radio' === $kheroa_core_input && 0 === $kheroa_core_i ? ' required' : '';
			echo '<span class="wp-block-kheroa-core-form-field__option' . ( '' !== $kheroa_core_image ? ' has-image' : '' ) . '"><input type="' . $kheroa_core_input . '" id="' . esc_attr( $kheroa_core_oid ) . '" name="' . esc_attr( $kheroa_core_name_attr ) . '" value="' . esc_attr( $kheroa_core_option ) . '"' . $kheroa_core_flag . '><label for="' . esc_attr( $kheroa_core_oid ) . '">' . $kheroa_core_image . '<span>' . esc_html( $kheroa_core_option ) . '</span></label></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		}
	}
	echo '</fieldset>';
	return;
}

echo '<div ' . $kheroa_core_wrapper . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes().
if ( 'consent' === $kheroa_core_type ) {
	$kheroa_core_desc = (string) ( $attributes['description'] ?? '' );
	if ( '' === trim( wp_strip_all_tags( $kheroa_core_desc ) ) && '' === $kheroa_core_label ) {
		$kheroa_core_desc = Kheroa_Core_Forms::privacy_consent_text();
	}
	echo '<input type="checkbox" value="1"' . $kheroa_core_common . '> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	echo '<label for="' . esc_attr( $kheroa_core_id ) . '">' . wp_kses_post( '' !== $kheroa_core_desc ? $kheroa_core_desc : $kheroa_core_text ) . $kheroa_core_mark . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $kheroa_core_mark is static markup.
} else {
	echo '<label for="' . esc_attr( $kheroa_core_id ) . '"' . $kheroa_core_hidden . '>' . esc_html( $kheroa_core_text ) . ( '' === $kheroa_core_label ? '' : $kheroa_core_mark ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static attribute and markup.
	// Without a visible label the placeholder carries the required mark, as Avada forms do.
	$kheroa_core_ph = '' !== $kheroa_core_holder ? ' placeholder="' . esc_attr( $kheroa_core_holder . ( $kheroa_core_required && '' === $kheroa_core_label ? ' *' : '' ) ) . '"' : '';
	if ( 'textarea' === $kheroa_core_type ) {
		echo '<textarea rows="' . esc_attr( (string) max( 2, (int) ( $attributes['rows'] ?? 4 ) ) ) . '"' . $kheroa_core_common . $kheroa_core_ph . ' maxlength="5000"></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	} elseif ( 'select' === $kheroa_core_type ) {
		echo '<select' . $kheroa_core_common . '><option value="">' . esc_html( '' !== $kheroa_core_holder ? $kheroa_core_holder : __( 'Choose an option', 'kheroa-core' ) ) . '</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
		foreach ( $kheroa_core_options as $kheroa_core_option ) {
			echo '<option value="' . esc_attr( $kheroa_core_option ) . '">' . esc_html( $kheroa_core_option ) . '</option>';
		}
		echo '</select>';
	} elseif ( 'range' === $kheroa_core_type ) {
		$kheroa_core_value = is_numeric( $attributes['value'] ?? '' ) ? (string) $attributes['value'] : '';
		echo '<span class="wp-block-kheroa-core-form-field__range"><input type="range"' . $kheroa_core_common . $kheroa_core_limits() . ( '' !== $kheroa_core_value ? ' value="' . esc_attr( $kheroa_core_value ) . '"' : '' ) . ' oninput="this.nextElementSibling.value=this.value"><output for="' . esc_attr( $kheroa_core_id ) . '">' . esc_html( $kheroa_core_value ) . '</output></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	} elseif ( 'file' === $kheroa_core_type ) {
		$kheroa_core_accept = implode( ',', array_map( static fn( $e ) => '.' . $e, Kheroa_Core_Forms::extensions( $attributes ) ) );
		$kheroa_core_size   = Kheroa_Core_Forms::max_size( $attributes );
		/* translators: 1: allowed extensions, 2: maximum size in MB. */
		$kheroa_core_help = sprintf( __( 'Allowed: %1$s. Maximum %2$s MB.', 'kheroa-core' ), str_replace( ',', ', ', $kheroa_core_accept ), number_format_i18n( $kheroa_core_size / MB_IN_BYTES, 1 ) );
		echo '<input type="file"' . $kheroa_core_common . ' accept="' . esc_attr( $kheroa_core_accept ) . '" aria-describedby="' . esc_attr( $kheroa_core_id ) . '-help"><small id="' . esc_attr( $kheroa_core_id ) . '-help">' . esc_html( $kheroa_core_help ) . '</small>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	} else {
		$kheroa_core_input = in_array( $kheroa_core_type, array( 'email', 'tel', 'url', 'number', 'date', 'time', 'password' ), true ) ? $kheroa_core_type : 'text';
		$kheroa_core_ac    = isset( $kheroa_core_auto[ $kheroa_core_input ] ) ? ' autocomplete="' . $kheroa_core_auto[ $kheroa_core_input ] . '"' : ( 'password' === $kheroa_core_input ? ' autocomplete="off"' : '' );
		if ( 'text' === $kheroa_core_input && preg_match( '/^(nombre|name|full_?name|your-name)$/', $kheroa_core_name ) ) {
			$kheroa_core_ac = ' autocomplete="name"';
		}
		$kheroa_core_extra = 'number' === $kheroa_core_input ? $kheroa_core_limits() : ( in_array( $kheroa_core_input, array( 'date', 'time' ), true ) ? '' : ' maxlength="5000"' );
		echo '<input type="' . esc_attr( $kheroa_core_input ) . '"' . $kheroa_core_common . $kheroa_core_ph . $kheroa_core_ac . $kheroa_core_extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
	}
}
echo '</div>';
