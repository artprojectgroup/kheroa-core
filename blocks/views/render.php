<?php
/**
 * Server render for kheroa-core/views. Reads the counters Avada kept
 * (avada_post_views_count and the daily one); view.js adds the visit.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var WP_Block            $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_post = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
if ( ! $kheroa_core_post ) {
	return;
}
$kheroa_core_counts = Kheroa_Core_Blocks::views( $kheroa_core_post );
$kheroa_core_parts  = array();
foreach ( (array) $attributes['show'] as $kheroa_core_key ) {
	if ( ! isset( $kheroa_core_counts[ $kheroa_core_key ] ) ) {
		continue;
	}
	$kheroa_core_label   = 'today' === $kheroa_core_key ? __( 'Views today:', 'kheroa-core' ) : __( 'Total views:', 'kheroa-core' );
	$kheroa_core_parts[] = '<span class="kheroa-views__' . esc_attr( $kheroa_core_key ) . '">' . ( ! empty( $attributes['labels'] ) ? esc_html( $kheroa_core_label ) . ' ' : '' ) . '<span data-views="' . esc_attr( $kheroa_core_key ) . '">' . esc_html( number_format_i18n( $kheroa_core_counts[ $kheroa_core_key ] ) ) . '</span></span>';
}
printf(
	'<p %1$s>%2$s</p>',
	get_block_wrapper_attributes(
		array(
			'data-post'     => (string) $kheroa_core_post,
			'data-endpoint' => esc_url_raw( rest_url( 'kheroa-core/v1/views/' . $kheroa_core_post ) ),
		)
	), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	implode( esc_html( (string) $attributes['separator'] ), $kheroa_core_parts ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
