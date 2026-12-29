<?php
/**
 * Server render for kheroa-core/hotspots. Each point is a button that opens a
 * native popover; no script is needed.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_id  = (int) $attributes['imageId'];
$kheroa_core_img = $kheroa_core_id && wp_attachment_is_image( $kheroa_core_id )
	? wp_get_attachment_image( $kheroa_core_id, 'large', false, array( 'alt' => (string) $attributes['imageAlt'] ) )
	: ( '' !== $attributes['imageUrl'] ? '<img src="' . esc_url( $attributes['imageUrl'] ) . '" alt="' . esc_attr( $attributes['imageAlt'] ) . '" loading="lazy" decoding="async">' : '' );
if ( '' === $kheroa_core_img ) {
	return;
}
$kheroa_core_uid    = wp_unique_id( 'kheroa-hs-' );
$kheroa_core_points = '';
foreach ( (array) $attributes['points'] as $kheroa_core_i => $kheroa_core_p ) {
	$kheroa_core_p     = (array) $kheroa_core_p;
	$kheroa_core_x     = max( 0, min( 100, (float) ( $kheroa_core_p['x'] ?? 50 ) ) );
	$kheroa_core_y     = max( 0, min( 100, (float) ( $kheroa_core_p['y'] ?? 50 ) ) );
	$kheroa_core_title = (string) ( $kheroa_core_p['title'] ?? '' );
	$kheroa_core_text  = (string) ( $kheroa_core_p['text'] ?? '' );
	$kheroa_core_label = (string) ( $kheroa_core_p['label'] ?? '' );
	$kheroa_core_link  = (string) ( $kheroa_core_p['link'] ?? '' );
	$kheroa_core_name  = '' !== $kheroa_core_title ? $kheroa_core_title : ( '' !== $kheroa_core_label ? $kheroa_core_label : sprintf( /* translators: %d: point number. */ __( 'Point %d', 'kheroa-core' ), $kheroa_core_i + 1 ) );
	$kheroa_core_pos   = 'left:' . $kheroa_core_x . '%;top:' . $kheroa_core_y . '%';
	$kheroa_core_mark  = '' !== $kheroa_core_label ? esc_html( $kheroa_core_label ) : '+';
	if ( '' === $kheroa_core_text && '' !== $kheroa_core_link ) {
		$kheroa_core_points .= '<a class="kheroa-hs__point" style="' . esc_attr( $kheroa_core_pos ) . '" href="' . esc_url( $kheroa_core_link ) . '"' . ( '_blank' === ( $kheroa_core_p['target'] ?? '' ) ? ' target="_blank" rel="noopener"' : '' ) . ' aria-label="' . esc_attr( $kheroa_core_name ) . '">' . $kheroa_core_mark . '</a>';
		continue;
	}
	$kheroa_core_pid     = $kheroa_core_uid . '-' . $kheroa_core_i;
	$kheroa_core_points .= '<button type="button" class="kheroa-hs__point" style="' . esc_attr( $kheroa_core_pos . ';anchor-name:--' . $kheroa_core_pid ) . '" popovertarget="' . esc_attr( $kheroa_core_pid ) . '" aria-label="' . esc_attr( $kheroa_core_name ) . '">' . $kheroa_core_mark . '</button>';
	$kheroa_core_points .= '<div class="kheroa-hs__popover" id="' . esc_attr( $kheroa_core_pid ) . '" popover style="' . esc_attr( 'position-anchor:--' . $kheroa_core_pid ) . '">'
		. ( '' !== $kheroa_core_title ? '<p class="kheroa-hs__title">' . esc_html( $kheroa_core_title ) . '</p>' : '' )
		. ( '' !== $kheroa_core_text ? '<div class="kheroa-hs__text">' . wp_kses_post( wpautop( $kheroa_core_text ) ) . '</div>' : '' )
		. ( '' !== $kheroa_core_link ? '<p><a href="' . esc_url( $kheroa_core_link ) . '">' . esc_html( (string) ( $kheroa_core_p['linkText'] ?? __( 'More', 'kheroa-core' ) ) ) . '</a></p>' : '' )
		. '</div>';
}
printf(
	'<div %1$s><div class="kheroa-hs__stage">%2$s%3$s</div></div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$kheroa_core_img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaping.
	$kheroa_core_points // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
