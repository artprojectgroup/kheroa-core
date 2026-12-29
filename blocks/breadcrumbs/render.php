<?php
/**
 * Server render for kheroa-core/breadcrumbs.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

if ( is_front_page() ) {
	return;
}
$kheroa_core_items = array( array( '' !== $attributes['homeLabel'] ? (string) $attributes['homeLabel'] : __( 'Home', 'kheroa-core' ), home_url( '/' ) ) );
if ( is_singular() ) {
	$kheroa_core_post = get_queried_object();
	if ( 'post' === $kheroa_core_post->post_type ) {
		$kheroa_core_cats = get_the_category( $kheroa_core_post->ID );
		if ( $kheroa_core_cats ) {
			$kheroa_core_items[] = array( $kheroa_core_cats[0]->name, get_category_link( $kheroa_core_cats[0] ) );
		}
	} elseif ( 'page' !== $kheroa_core_post->post_type ) {
		$kheroa_core_type = get_post_type_object( $kheroa_core_post->post_type );
		if ( $kheroa_core_type && $kheroa_core_type->has_archive ) {
			$kheroa_core_items[] = array( $kheroa_core_type->labels->name, get_post_type_archive_link( $kheroa_core_post->post_type ) );
		}
	}
	foreach ( array_reverse( get_post_ancestors( $kheroa_core_post ) ) as $kheroa_core_parent ) {
		$kheroa_core_items[] = array( get_the_title( $kheroa_core_parent ), get_permalink( $kheroa_core_parent ) );
	}
	$kheroa_core_items[] = array( get_the_title( $kheroa_core_post ), '' );
} elseif ( is_category() || is_tag() || is_tax() ) {
	$kheroa_core_term = get_queried_object();
	foreach ( array_reverse( get_ancestors( $kheroa_core_term->term_id, $kheroa_core_term->taxonomy, 'taxonomy' ) ) as $kheroa_core_parent ) {
		$kheroa_core_items[] = array( get_term( $kheroa_core_parent )->name, get_term_link( $kheroa_core_parent ) );
	}
	$kheroa_core_items[] = array( $kheroa_core_term->name, '' );
} elseif ( is_search() ) {
	/* translators: %s: search terms. */
	$kheroa_core_items[] = array( sprintf( __( 'Search results for “%s”', 'kheroa-core' ), get_search_query() ), '' );
} elseif ( is_404() ) {
	$kheroa_core_items[] = array( __( 'Page not found', 'kheroa-core' ), '' );
} else {
	$kheroa_core_items[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
}
$kheroa_core_html = '';
foreach ( $kheroa_core_items as $kheroa_core_item ) {
	$kheroa_core_html .= '' !== $kheroa_core_item[1] && ! is_wp_error( $kheroa_core_item[1] )
		? '<li><a href="' . esc_url( $kheroa_core_item[1] ) . '">' . esc_html( $kheroa_core_item[0] ) . '</a></li>'
		: '<li><span aria-current="page">' . esc_html( $kheroa_core_item[0] ) . '</span></li>';
}
printf(
	'<nav %1$s aria-label="%2$s"><ol>%3$s</ol></nav>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	esc_attr__( 'Breadcrumbs', 'kheroa-core' ),
	$kheroa_core_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
