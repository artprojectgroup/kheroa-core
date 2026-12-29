<?php
/**
 * Server render for kheroa-core/rating.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_max    = max( 1, min( 10, (int) $attributes['max'] ) );
$kheroa_core_rating = max( 0, min( $kheroa_core_max, (float) $attributes['rating'] ) );
$kheroa_core_star   = 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z';
$kheroa_core_stars  = '';
for ( $kheroa_core_i = 0; $kheroa_core_i < $kheroa_core_max; $kheroa_core_i++ ) {
	$kheroa_core_fill   = max( 0, min( 1, $kheroa_core_rating - $kheroa_core_i ) ) * 100;
	$kheroa_core_stars .= '<span class="kheroa-rating__star" style="--kheroa-fill:' . round( $kheroa_core_fill ) . '%"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $kheroa_core_star . '"/></svg></span>';
}
/* translators: 1: rating, 2: maximum. */
$kheroa_core_text = sprintf( __( '%1$s out of %2$s', 'kheroa-core' ), number_format_i18n( $kheroa_core_rating, floor( $kheroa_core_rating ) === $kheroa_core_rating ? 0 : 1 ), number_format_i18n( $kheroa_core_max ) );
printf(
	'<p %1$s role="img" aria-label="%2$s">%3$s%4$s</p>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	esc_attr( $kheroa_core_text ),
	$kheroa_core_stars, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup.
	! empty( $attributes['showText'] ) ? '<span class="kheroa-rating__text" aria-hidden="true">' . esc_html( $kheroa_core_text ) . '</span>' : ''
);
