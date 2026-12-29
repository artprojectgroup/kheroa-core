<?php
/**
 * Server render for kheroa-core/ticker.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_type  = post_type_exists( (string) $attributes['postType'] ) ? (string) $attributes['postType'] : 'post';
$kheroa_core_posts = get_posts(
	array(
		'post_type'           => $kheroa_core_type,
		'posts_per_page'      => max( 1, min( 20, (int) $attributes['number'] ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
if ( ! $kheroa_core_posts ) {
	return;
}
$kheroa_core_items = '';
foreach ( $kheroa_core_posts as $kheroa_core_post ) {
	$kheroa_core_items .= '<li><a href="' . esc_url( get_permalink( $kheroa_core_post ) ) . '">' . esc_html( get_the_title( $kheroa_core_post ) ) . '</a>' . ( ! empty( $attributes['showDate'] ) ? ' <time datetime="' . esc_attr( get_the_date( 'c', $kheroa_core_post ) ) . '">' . esc_html( get_the_date( '', $kheroa_core_post ) ) . '</time>' : '' ) . '</li>';
}
printf(
	'<div %1$s>%2$s<div class="kheroa-ticker__track"><ul class="kheroa-ticker__list">%3$s</ul><ul class="kheroa-ticker__list" aria-hidden="true">%3$s</ul></div></div>',
	get_block_wrapper_attributes( array( 'style' => '--kheroa-ticker-speed:' . max( 5, min( 300, (int) $attributes['speed'] ) ) . 's' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	'' !== $attributes['title'] ? '<p class="kheroa-ticker__title">' . esc_html( $attributes['title'] ) . '</p>' : '',
	$kheroa_core_items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
