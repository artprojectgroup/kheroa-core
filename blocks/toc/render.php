<?php
/**
 * Server render for kheroa-core/toc: links to the headings of the current post.
 * Headings without an anchor get one in Kheroa_Core_Blocks::heading_ids().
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
$kheroa_core_levels   = array_map( 'intval', (array) $attributes['levels'] );
$kheroa_core_headings = Kheroa_Core_Blocks::headings( (string) get_post_field( 'post_content', $kheroa_core_post ), $kheroa_core_levels );
if ( ! $kheroa_core_headings ) {
	return;
}
$kheroa_core_tag  = ! empty( $attributes['ordered'] ) ? 'ol' : 'ul';
$kheroa_core_min  = min( array_column( $kheroa_core_headings, 'level' ) );
$kheroa_core_html = '';
foreach ( $kheroa_core_headings as $kheroa_core_h ) {
	$kheroa_core_html .= '<li class="kheroa-toc__level-' . ( $kheroa_core_h['level'] - $kheroa_core_min ) . '"><a href="#' . esc_attr( $kheroa_core_h['id'] ) . '">' . esc_html( $kheroa_core_h['text'] ) . '</a></li>';
}
printf(
	'<nav %1$s aria-label="%2$s"><%3$s class="kheroa-toc__list">%4$s</%3$s></nav>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	esc_attr__( 'Table of contents', 'kheroa-core' ),
	$kheroa_core_tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ul or ol.
	$kheroa_core_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
