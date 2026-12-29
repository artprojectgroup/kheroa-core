<?php
/**
 * Server render for kheroa-core/chart: an SVG drawing plus the data table, so
 * the numbers are readable without the image.
 *
 * @package KheroaCore
 * @since 0.1.0
 *
 * @var array<string,mixed> $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$kheroa_core_labels   = array_map( 'strval', (array) $attributes['labels'] );
$kheroa_core_datasets = array_values( array_filter( array_map( static fn( $d ) => (array) $d, (array) $attributes['datasets'] ), static fn( $d ) => ! empty( $d['values'] ) ) );
if ( ! $kheroa_core_datasets ) {
	return;
}
$kheroa_core_svg    = Kheroa_Core_Render::chart_svg( (string) $attributes['type'], $kheroa_core_labels, $kheroa_core_datasets );
$kheroa_core_pie    = in_array( $attributes['type'], array( 'pie', 'doughnut', 'polarArea' ), true );
$kheroa_core_legend = '';
if ( 'off' !== $attributes['legend'] ) {
	$kheroa_core_items = $kheroa_core_pie ? $kheroa_core_labels : array_map( static fn( $d ) => (string) ( $d['label'] ?? '' ), $kheroa_core_datasets );
	foreach ( $kheroa_core_items as $kheroa_core_i => $kheroa_core_item ) {
		$kheroa_core_color   = Kheroa_Core_Render::color( (string) ( $kheroa_core_pie ? ( $kheroa_core_datasets[0]['colors'][ $kheroa_core_i ] ?? '' ) : ( $kheroa_core_datasets[ $kheroa_core_i ]['colors'][0] ?? '' ) ) );
		$kheroa_core_legend .= '<li><span style="background:' . esc_attr( '' !== $kheroa_core_color ? $kheroa_core_color : Kheroa_Core_Render::series_color( $kheroa_core_i ) ) . '"></span>' . esc_html( $kheroa_core_item ) . '</li>';
	}
	$kheroa_core_legend = '<ul class="kheroa-chart__legend" aria-hidden="true">' . $kheroa_core_legend . '</ul>';
}
$kheroa_core_table = '<thead><tr><th scope="col">' . esc_html( (string) $attributes['xLabel'] ) . '</th>';
foreach ( $kheroa_core_datasets as $kheroa_core_d ) {
	$kheroa_core_table .= '<th scope="col">' . esc_html( (string) ( $kheroa_core_d['label'] ?? '' ) ) . '</th>';
}
$kheroa_core_table .= '</tr></thead><tbody>';
foreach ( $kheroa_core_labels as $kheroa_core_i => $kheroa_core_label ) {
	$kheroa_core_table .= '<tr><th scope="row">' . esc_html( $kheroa_core_label ) . '</th>';
	foreach ( $kheroa_core_datasets as $kheroa_core_d ) {
		$kheroa_core_table .= '<td>' . esc_html( (string) ( $kheroa_core_d['values'][ $kheroa_core_i ] ?? '' ) ) . '</td>';
	}
	$kheroa_core_table .= '</tr>';
}
$kheroa_core_title = (string) $attributes['title'];
printf(
	'<figure %1$s>%2$s%3$s<div class="kheroa-chart__plot">%4$s</div>%5$s<table class="kheroa-chart__data">%6$s</tbody></table></figure>',
	get_block_wrapper_attributes( array( 'class' => 'is-' . sanitize_html_class( (string) $attributes['type'] ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	'' !== $kheroa_core_title ? '<figcaption class="kheroa-chart__title">' . esc_html( $kheroa_core_title ) . '</figcaption>' : '',
	'top' === $attributes['legend'] ? $kheroa_core_legend : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$kheroa_core_svg, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaping.
	'top' !== $attributes['legend'] ? $kheroa_core_legend : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$kheroa_core_table // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
);
