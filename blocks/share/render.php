<?php
/**
 * Server render for kheroa-core/share: plain share links, no third-party scripts.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var WP_Block            $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_post  = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
$kheroa_core_url   = '' !== $attributes['url'] ? (string) $attributes['url'] : ( $kheroa_core_post ? (string) get_permalink( $kheroa_core_post ) : home_url( '/' ) );
$kheroa_core_title = '' !== $attributes['title'] ? (string) $attributes['title'] : ( $kheroa_core_post ? get_the_title( $kheroa_core_post ) : get_bloginfo( 'name' ) );
$kheroa_core_items = '';
foreach ( (array) $attributes['networks'] as $kheroa_core_net ) {
	$kheroa_core_net  = sanitize_key( (string) $kheroa_core_net );
	$kheroa_core_href = Kheroa_Core_Render::share_url( $kheroa_core_net, $kheroa_core_url, wp_strip_all_tags( $kheroa_core_title ), (string) $attributes['description'] );
	if ( '' === $kheroa_core_href ) {
		continue;
	}
	$kheroa_core_icon = Kheroa_Core_Icons::font_awesome( Kheroa_Core_Render::share_icon( $kheroa_core_net ) );
	if ( ! $kheroa_core_icon && in_array( $kheroa_core_net, array( 'x', 'twitter' ), true ) ) {
		// Font Awesome Free 5 has no X logo: Simple Icons path (CC0).
		$kheroa_core_icon = array(
			'set'     => 'brands',
			'name'    => 'x',
			'viewBox' => '0 0 24 24',
			'paths'   => array( 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z' ),
			'flip'    => false,
		);
	}
	$kheroa_core_icon = $kheroa_core_icon ? $kheroa_core_icon : Kheroa_Core_Icons::font_awesome( 'fa-share-alt fas' );
	$kheroa_core_name = 'x' === $kheroa_core_net ? 'X' : ucfirst( $kheroa_core_net );
	/* translators: %s: network name. */
	$kheroa_core_label  = 'email' === $kheroa_core_net ? __( 'Share by email', 'kheroa-core' ) : sprintf( __( 'Share on %s', 'kheroa-core' ), $kheroa_core_name );
	$kheroa_core_items .= '<li><a href="' . esc_url( $kheroa_core_href ) . '"' . ( 'email' === $kheroa_core_net ? '' : ' target="_blank" rel="noopener noreferrer"' ) . ' aria-label="' . esc_attr( $kheroa_core_label ) . '">' . ( $kheroa_core_icon ? Kheroa_Core_Icons::svg( $kheroa_core_icon ) : esc_html( $kheroa_core_name ) ) . '</a></li>';
}
if ( '' === $kheroa_core_items ) {
	return;
}
printf(
	'<div %1$s>%2$s<ul class="kheroa-share__list">%3$s</ul></div>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	'' !== $attributes['tagline'] ? '<p class="kheroa-share__tagline">' . esc_html( $attributes['tagline'] ) . '</p>' : '',
	$kheroa_core_items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
