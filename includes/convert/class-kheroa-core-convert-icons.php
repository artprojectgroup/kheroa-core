<?php
/**
 * Icons of a page builder as inline SVG.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Icon settings → drawing for the Icon block.
 */
class Kheroa_Core_Convert_Icons {

	/**
	 * Font Awesome 4 name → class in version 5, read once.
	 *
	 * @var array<string,string>|null
	 */
	private static ?array $old = null;

	/**
	 * Drawing of an icon setting.
	 *
	 * @param mixed $icon  Icon setting: value and library, or a class name in old versions.
	 * @return array<string,mixed>|null Kheroa_Core_Icons::font_awesome() shape.
	 */
	public static function resolve( $icon ): ?array {
		$value = is_array( $icon ) ? ( $icon['value'] ?? '' ) : $icon;
		if ( is_array( $value ) ) {
			return self::svg( $value );
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return null;
		}
		if ( preg_match( '/^fa fa-([a-z0-9-]+)$/', $value, $m ) ) {
			// Icons saved with Font Awesome 4, some of them with another name since then.
			self::$old ??= (array) json_decode( (string) file_get_contents( __DIR__ . '/../../data/fa4-icons.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
			$value       = self::$old[ $m[1] ] ?? $value;
		}
		$found = Kheroa_Core_Icons::font_awesome( $value );
		if ( ! $found && preg_match( '/\bfa-([a-z0-9-]+)-o\b/', $value, $m ) ) {
			// Font Awesome 4 outlined icons.
			$found = Kheroa_Core_Icons::font_awesome( 'far fa-' . $m[1] );
		}
		if ( ! $found && preg_match( '/\bfa-([a-z0-9-]+)/', $value, $m ) ) {
			$renamed = array(
				'map-marker'       => 'map-marker-alt',
				'mobile'           => 'mobile-alt',
				'phone'            => 'phone-alt',
				'facebook'         => 'facebook-f',
				'google-plus'      => 'google-plus-g',
				'linkedin'         => 'linkedin-in',
				'pencil'           => 'pencil-alt',
				'trash'            => 'trash-alt',
				'money'            => 'money-bill-alt',
				'cutlery'          => 'utensils',
				'file-text'        => 'file-alt',
				'long-arrow-right' => 'long-arrow-alt-right',
				'long-arrow-left'  => 'long-arrow-alt-left',
				'close'            => 'times',
				'dashboard'        => 'tachometer-alt',
				'shield'           => 'shield-alt',
				'bar-chart'        => 'chart-bar',
				'line-chart'       => 'chart-line',
				'pie-chart'        => 'chart-pie',
				'area-chart'       => 'chart-area',
			);
			$found   = isset( $renamed[ $m[1] ] ) ? Kheroa_Core_Icons::font_awesome( ( str_contains( $value, 'fab' ) ? 'fab' : 'fas' ) . ' fa-' . $renamed[ $m[1] ] ) : null;
		}
		return $found;
	}

	/**
	 * Drawing of an uploaded SVG, when it is made of plain paths.
	 *
	 * @param array<string,mixed> $value Media: id and url.
	 * @return array<string,mixed>|null
	 */
	private static function svg( array $value ): ?array {
		$id   = (int) ( $value['id'] ?? 0 );
		$file = $id ? (string) get_attached_file( $id ) : '';
		$text = '' !== $file && is_readable( $file ) && str_ends_with( strtolower( $file ), '.svg' ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local upload.
		return self::parse( $text, 'icon-' . $id );
	}

	/**
	 * Drawing of SVG markup.
	 *
	 * @param string $markup SVG.
	 * @param string $name   Icon name.
	 * @return array<string,mixed>|null Null when it needs more than paths of one colour.
	 */
	public static function parse( string $markup, string $name ): ?array {
		if ( '' === $markup || preg_match( '/<(?:text|image|use|linearGradient|radialGradient|mask|clipPath|style|foreignObject|script)\b|\btransform=/i', $markup ) ) {
			return null;
		}
		preg_match_all( '/\bfill="(#[0-9a-f]{3,6}|[a-z]+)"/i', $markup, $fills );
		if ( 1 < count( array_diff( array_unique( array_map( 'strtolower', $fills[1] ) ), array( 'none', 'currentcolor' ) ) ) || preg_match( '/\bstroke="(?!none)/i', $markup ) ) {
			return null;
		}
		$html = new WP_HTML_Tag_Processor( $markup );
		$box  = '';
		$path = array();
		while ( $html->next_tag() ) {
			$number = static fn( string $a ): float => (float) $html->get_attribute( $a );
			switch ( strtolower( (string) $html->get_tag() ) ) {
				case 'svg':
					$box = (string) $html->get_attribute( 'viewbox' );
					$box = '' !== $box ? $box : '0 0 ' . $number( 'width' ) . ' ' . $number( 'height' );
					break;
				case 'path':
					$path[] = (string) $html->get_attribute( 'd' );
					break;
				case 'rect':
					$path[] = sprintf( 'M%s %sh%sv%sh-%sz', $number( 'x' ), $number( 'y' ), $number( 'width' ), $number( 'height' ), $number( 'width' ) );
					break;
				case 'circle':
				case 'ellipse':
					$rx     = $html->get_attribute( 'r' ) ? $number( 'r' ) : $number( 'rx' );
					$ry     = $html->get_attribute( 'r' ) ? $rx : $number( 'ry' );
					$path[] = sprintf( 'M%s %sa%s %s 0 1 0 %s 0a%s %s 0 1 0 -%s 0z', $number( 'cx' ) - $rx, $number( 'cy' ), $rx, $ry, 2 * $rx, $rx, $ry, 2 * $rx );
					break;
				case 'polygon':
					$path[] = 'M' . trim( (string) $html->get_attribute( 'points' ) ) . 'z';
					break;
				case 'line':
				case 'polyline':
					return null;
			}
		}
		$path = array_values( array_filter( $path, static fn( $d ) => 1 === preg_match( '/^[\sMmLlHhVvCcSsQqTtAaZz0-9eE.,+-]+$/', $d ) ) );
		if ( ! $path || ! preg_match( '/^-?[\d.]+[\s,]+-?[\d.]+[\s,]+[\d.]+[\s,]+[\d.]+$/', trim( $box ) ) ) {
			return null;
		}
		return array(
			'set'     => 'custom',
			'name'    => sanitize_title( $name ),
			'viewBox' => trim( $box ),
			'paths'   => $path,
			'flip'    => false,
		);
	}
}
