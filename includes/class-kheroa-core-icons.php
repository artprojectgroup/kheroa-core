<?php
/**
 * Icons as inline SVG and as CSS masks, without icon fonts.
 *
 * The Icon block stores the drawing (viewBox and paths) in the block itself.
 * Core buttons and lists cannot hold an SVG, so they get a class (for example
 * kheroa-icon-fa-solid-angle-right) and css() prints one small rule per icon in
 * use, painting it with a CSS mask. The class survives editing and shows in
 * the editor and on the frontend.
 *
 * The kheroa- prefix of these classes is saved in posts: never rename it.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Font Awesome Free data, SVG markup and icon classes.
 */
class Kheroa_Core_Icons {

	/**
	 * Font Awesome data, loaded on first use.
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $fa = null;

	/**
	 * What Font Awesome 6 changes, only read for the names that are not in the other file.
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $fa6 = null;

	/**
	 * Icons collected during the current conversion: class → SVG.
	 *
	 * @var array<string,string>
	 */
	private static array $pending = array();

	/**
	 * Font Awesome icon from its classes, such as "fa-check fas".
	 *
	 * @param string $value Classes.
	 * @return array<string,mixed>|null
	 */
	public static function font_awesome( string $value ): ?array {
		if ( null === self::$fa ) {
			self::$fa = (array) json_decode( (string) file_get_contents( KHEROA_CORE_DIR . '/data/fontawesome.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
		}
		$style = str_contains( $value, 'fab' ) ? 'brands' : ( str_contains( $value, 'far' ) ? 'regular' : 'solid' );
		if ( ! preg_match( '/(?:^|\s)fa-([a-z0-9-]+)/', $value, $m ) ) {
			return null;
		}
		foreach ( array( $style, 'solid', 'regular', 'brands' ) as $set ) {
			$glyph = self::$fa['sets'][ $set ][ $m[1] ] ?? null;
			if ( $glyph ) {
				return array(
					'set'     => 'fa-' . $set,
					'name'    => $m[1],
					'viewBox' => '0 -448 ' . (int) $glyph[0] . ' 512',
					'paths'   => array( (string) $glyph[1] ),
					'flip'    => true,
				);
			}
		}
		return self::font_awesome_6( $m[1], $style );
	}

	/**
	 * Icon that Font Awesome 6 added or that got a new name in it.
	 *
	 * @param string $name  Name without its prefix.
	 * @param string $style solid, regular or brands.
	 * @return array<string,mixed>|null
	 */
	private static function font_awesome_6( string $name, string $style ): ?array {
		self::$fa6 ??= (array) json_decode( (string) file_get_contents( KHEROA_CORE_DIR . '/data/fa6-icons.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.

		$own = self::$fa6['alias'][ $name ] ?? '';
		foreach ( array( $style, 'solid', 'regular', 'brands' ) as $set ) {
			foreach ( array_filter( array( $name, $own ) ) as $one ) {
				if ( isset( self::$fa['sets'][ $set ][ $one ] ) ) {
					return self::font_awesome( 'fa' . $set[0] . ' fa-' . $one );
				}
				$glyph = self::$fa6['sets'][ $set ][ $one ] ?? null;
				if ( $glyph ) {
					return array(
						'set'     => 'custom',
						'name'    => $name,
						'viewBox' => (string) $glyph[0],
						'paths'   => array( (string) $glyph[1] ),
						'flip'    => false,
					);
				}
			}
		}
		return null;
	}

	/**
	 * Inline SVG markup for a resolved icon.
	 *
	 * @param array<string,mixed> $icon  Resolved icon.
	 * @param string              $label Accessible label; empty for decorative icons.
	 * @return string
	 */
	public static function svg( array $icon, string $label = '' ): string {
		$paths = '';
		foreach ( (array) ( $icon['paths'] ?? array() ) as $d ) {
			$paths .= '<path d="' . esc_attr( (string) $d ) . '"' . ( ! empty( $icon['flip'] ) ? ' transform="scale(1 -1)"' : '' ) . '/>';
		}
		$a11y = '' === $label ? ' aria-hidden="true" focusable="false"' : ' role="img" aria-label="' . esc_attr( $label ) . '"';
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . esc_attr( (string) $icon['viewBox'] ) . '" width="1em" height="1em" fill="currentColor"' . $a11y . '>' . $paths . '</svg>';
	}

	/**
	 * Class for an icon placed before or after a button label or list item.
	 *
	 * @param array<string,mixed> $icon     Resolved icon (font_awesome() shape).
	 * @param string              $position before|after.
	 * @return string Space-separated classes.
	 */
	public static function icon_class( array $icon, string $position ): string {
		$class                   = 'kheroa-icon-' . sanitize_html_class( $icon['set'] . '-' . $icon['name'] );
		self::$pending[ $class ] = self::svg( $icon );
		return 'has-kheroa-icon has-kheroa-icon-' . ( 'before' === $position ? 'before' : 'after' ) . ' ' . $class;
	}

	/**
	 * Icon inside a text. The invisible character keeps the span when the text is edited.
	 *
	 * @param array<string,mixed> $icon  Resolved icon.
	 * @param string              $style Inline style.
	 * @return string
	 */
	public static function inline( array $icon, string $style = '' ): string {
		$class = explode( ' ', self::icon_class( $icon, 'before' ) );
		return '<span class="kheroa-inline-icon ' . esc_attr( (string) end( $class ) ) . '"' . ( '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>&#8288;</span>';
	}

	/**
	 * Store the collected icons so their CSS is printed (called when writing).
	 *
	 * @return void
	 */
	public static function persist(): void {
		Kheroa_Core_Imported::add( 'icons', self::$pending );
		self::$pending = array();
	}

	/**
	 * CSS for a set of icon classes.
	 *
	 * @param array<string,string> $icons Class → SVG.
	 * @return string
	 */
	public static function css( array $icons ): string {
		if ( ! $icons ) {
			return '';
		}
		$css = '.has-kheroa-icon .wp-block-button__link{display:inline-flex;align-items:center;gap:.5em}'
			. '.has-kheroa-icon-before .wp-block-button__link::before,.has-kheroa-icon-after .wp-block-button__link::after,ul.has-kheroa-icon>li::before,.kheroa-inline-icon::before{content:"";flex:none;inline-size:1em;block-size:1em;background:currentColor;-webkit-mask:var(--kheroa-icon) center/contain no-repeat;mask:var(--kheroa-icon) center/contain no-repeat}'
			. 'ul.has-kheroa-icon{list-style:none;padding-inline-start:0}ul.has-kheroa-icon>li{display:flex;gap:.6em;align-items:baseline}ul.has-kheroa-icon>li::before{transform:translateY(.15em)}'
			. '.kheroa-inline-icon::before{display:inline-block;vertical-align:-.125em}';
		foreach ( $icons as $class => $svg ) {
			$svg  = str_replace( array( ' aria-hidden="true"', ' focusable="false"', ' width="1em" height="1em"', ' fill="currentColor"' ), '', (string) $svg );
			$css .= '.' . sanitize_html_class( $class ) . '{--kheroa-icon:url("data:image/svg+xml,' . rawurlencode( $svg ) . '")}';
		}
		return $css;
	}
}
