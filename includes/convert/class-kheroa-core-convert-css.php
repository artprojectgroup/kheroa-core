<?php
/**
 * CSS of an element of a page builder → block settings.
 *
 * What a block has a setting for (colours, typography, spacing, borders,
 * shadow, background) becomes that setting, so it stays editable. The rest is
 * returned for the CSS of the page.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Styles of an element.
 */
class Kheroa_Core_Convert_Css {

	/**
	 * Logical property → physical one that the block settings use.
	 */
	private const LOGICAL = array(
		'padding-block-start'       => 'padding-top',
		'padding-block-end'         => 'padding-bottom',
		'padding-inline-start'      => 'padding-left',
		'padding-inline-end'        => 'padding-right',
		'margin-block-start'        => 'margin-top',
		'margin-block-end'          => 'margin-bottom',
		'margin-inline-start'       => 'margin-left',
		'margin-inline-end'         => 'margin-right',
		'border-start-start-radius' => 'border-top-left-radius',
		'border-start-end-radius'   => 'border-top-right-radius',
		'border-end-start-radius'   => 'border-bottom-left-radius',
		'border-end-end-radius'     => 'border-bottom-right-radius',
		'border-block-start-width'  => 'border-top-width',
		'border-block-end-width'    => 'border-bottom-width',
		'border-inline-start-width' => 'border-left-width',
		'border-inline-end-width'   => 'border-right-width',
		'inset-block-start'         => 'top',
		'inset-block-end'           => 'bottom',
	);

	/**
	 * A safe CSS colour, or empty.
	 *
	 * @param string $value Colour.
	 * @return string
	 */
	public static function color( string $value ): string {
		$value = trim( $value );
		return preg_match( '/^(#[0-9a-f]{3,8}|(?:rgb|hsl)a?\([\d.,\s%\/a-z]+\)|var\(--wp--preset--color--[a-z0-9-]+\)|transparent|currentcolor|[a-z]{3,20})$/i', $value ) ? $value : '';
	}

	/**
	 * CSS declarations of a string.
	 *
	 * @param string $css Declarations.
	 * @return array<string,string> Property → value.
	 */
	public static function declarations( string $css ): array {
		$out = array();
		foreach ( self::split( $css, ';' ) as $declaration ) {
			$parts = explode( ':', $declaration, 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$property = strtolower( trim( $parts[0] ) );
			$value    = trim( str_ireplace( '!important', '', $parts[1] ) );
			$property = self::LOGICAL[ $property ] ?? $property;
			if ( '' === $property || '' === $value || preg_match( '/[{}<>\\\\]|expression\(|javascript:/i', $value ) ) {
				continue;
			}
			$out[ $property ] = $value;
		}
		return $out;
	}

	/**
	 * Split a string by a character that is not inside parentheses or quotes.
	 *
	 * @param string $value     Value.
	 * @param string $separator One character.
	 * @return string[] Trimmed, without empty parts.
	 */
	public static function split( string $value, string $separator ): array {
		$out   = array();
		$depth = 0;
		$quote = '';
		$part  = '';
		foreach ( str_split( $value ) as $char ) {
			if ( '' !== $quote ) {
				$quote = $char === $quote ? '' : $quote;
			} elseif ( '"' === $char || "'" === $char ) {
				$quote = $char;
			} elseif ( '(' === $char ) {
				++$depth;
			} elseif ( ')' === $char ) {
				--$depth;
			} elseif ( $char === $separator && 0 === $depth ) {
				$out[] = trim( $part );
				$part  = '';
				continue;
			}
			$part .= $char;
		}
		$out[] = trim( $part );
		return array_values( array_filter( $out, static fn( $p ) => '' !== $p ) );
	}

	/**
	 * The four sides of a CSS shorthand.
	 *
	 * @param string $value Shorthand.
	 * @return array{0:string,1:string,2:string,3:string} Top, right, bottom and left.
	 */
	public static function sides( string $value ): array {
		$p = self::split( $value, ' ' );
		$p = $p ? $p : array( '' );
		return array( $p[0], $p[1] ?? $p[0], $p[2] ?? $p[0], $p[3] ?? ( $p[1] ?? $p[0] ) );
	}

	/**
	 * Write shorthands side by side, so a later rule can change one of them.
	 *
	 * @param array<string,string> $css Declarations.
	 * @return array<string,string>
	 */
	public static function expand( array $css ): array {
		$out   = array();
		$sides = array( 'top', 'right', 'bottom', 'left' );
		foreach ( $css as $property => $value ) {
			if ( 'padding' === $property || 'margin' === $property ) {
				foreach ( self::sides( $value ) as $i => $side ) {
					$out[ $property . '-' . $sides[ $i ] ] = $side;
				}
			} elseif ( 'border-width' === $property || ( in_array( $property, array( 'border-style', 'border-color' ), true ) && 1 < count( self::split( $value, ' ' ) ) ) ) {
				foreach ( self::sides( $value ) as $i => $side ) {
					$out[ 'border-' . $sides[ $i ] . substr( $property, 6 ) ] = $side;
				}
			} elseif ( 'border-radius' === $property ) {
				foreach ( self::sides( $value ) as $i => $side ) {
					$out[ 'border-' . array( 'top-left', 'top-right', 'bottom-right', 'bottom-left' )[ $i ] . '-radius' ] = $side;
				}
			} else {
				$out[ $property ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Join the sides again, for shorter CSS.
	 *
	 * @param array<string,string> $css Declarations.
	 * @return array<string,string>
	 */
	public static function collapse( array $css ): array {
		$groups = array(
			'padding'       => array( 'padding-top', 'padding-right', 'padding-bottom', 'padding-left' ),
			'margin'        => array( 'margin-top', 'margin-right', 'margin-bottom', 'margin-left' ),
			'border-width'  => array( 'border-top-width', 'border-right-width', 'border-bottom-width', 'border-left-width' ),
			'border-radius' => array( 'border-top-left-radius', 'border-top-right-radius', 'border-bottom-right-radius', 'border-bottom-left-radius' ),
		);
		foreach ( $groups as $shorthand => $properties ) {
			$values = array_intersect_key( $css, array_flip( $properties ) );
			if ( 4 === count( $values ) ) {
				$css               = array_diff_key( $css, $values );
				$all               = array_map( static fn( $p ) => $values[ $p ], $properties );
				$css[ $shorthand ] = 1 === count( array_unique( $all ) ) ? $all[0] : implode( ' ', $all );
			}
		}
		return $css;
	}

	/**
	 * Whether the installed WordPress has a block setting.
	 *
	 * @param string   $block Block name.
	 * @param string[] $path  Support path.
	 * @return bool
	 */
	private static function supports( string $block, array $path ): bool {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( $block );
		if ( ! $type ) {
			return false;
		}
		$value = $type->supports;
		foreach ( $path as $key ) {
			if ( ! is_array( $value ) ) {
				return false;
			}
			$found = $value[ $key ] ?? null;
			if ( null === $found && 'color' === $path[0] && in_array( $key, array( 'text', 'background' ), true ) ) {
				// Text and background are on unless the block turns them off.
				$found = true;
			}
			if ( null === $found ) {
				return false;
			}
			$value = $found;
		}
		return false !== $value;
	}

	/**
	 * A side of spacing the block has a setting for.
	 *
	 * @param string $block Block name.
	 * @param string $kind  margin|padding.
	 * @param string $side  Side.
	 * @return bool
	 */
	private static function side( string $block, string $kind, string $side ): bool {
		$type  = WP_Block_Type_Registry::get_instance()->get_registered( $block );
		$value = $type ? ( $type->supports['spacing'][ $kind ] ?? false ) : false;
		if ( is_array( $value ) ) {
			$axis = in_array( $side, array( 'top', 'bottom' ), true ) ? 'vertical' : 'horizontal';
			return in_array( $side, $value, true ) || in_array( $axis, $value, true );
		}
		return (bool) $value;
	}

	/**
	 * Colours in rgb() and rgba() as hexadecimal: WordPress removes the former
	 * from the blocks when the user cannot save unfiltered HTML.
	 *
	 * @param string $value CSS value.
	 * @return string
	 */
	public static function hex( string $value ): string {
		if ( ! str_contains( $value, 'rgb' ) ) {
			return $value;
		}
		return (string) preg_replace_callback(
			'/rgba?\(\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*(?:[,\/]\s*(\d*\.?\d+)(%?)\s*)?\)/i',
			static function ( array $m ): string {
				$hex = sprintf( '#%02X%02X%02X', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
				if ( ! isset( $m[4] ) ) {
					return $hex;
				}
				$alpha = min( 1, (float) $m[4] / ( '%' === $m[5] ? 100 : 1 ) );
				return 1.0 === (float) $alpha ? $hex : $hex . sprintf( '%02X', (int) round( $alpha * 255 ) );
			},
			$value
		);
	}

	/**
	 * Background with a veil on top.
	 *
	 * A group has only one background, so two plain colours are mixed into the one that is seen.
	 *
	 * @param array<string,string> $css  Declarations.
	 * @param string               $veil Colour or gradient of the veil.
	 * @return array<string,string> Declarations.
	 */
	public static function veil( array $css, string $veil ): array {
		$color = self::color( $veil );
		$image = $css['background-image'] ?? '';
		$under = $css['background-color'] ?? '';
		if ( '' === $color ) {
			$css['background-image'] = $veil . ( '' === $image ? '' : ',' . $image );
			return $css;
		}
		if ( '' !== $image ) {
			$css['background-image'] = 'linear-gradient(' . $color . ',' . $color . '),' . $image;
			return $css;
		}
		$top  = self::channels( $color );
		$base = self::channels( $under );
		if ( $top && $base ) {
			$alpha = $top[3] + $base[3] * ( 1 - $top[3] );
			$mixed = array();
			foreach ( array( 0, 1, 2 ) as $i ) {
				$mixed[] = $alpha > 0 ? (int) round( ( $top[ $i ] * $top[3] + $base[ $i ] * $base[3] * ( 1 - $top[3] ) ) / $alpha ) : 0;
			}
			$color = self::hex( 'rgba(' . implode( ',', $mixed ) . ',' . round( $alpha, 3 ) . ')' );
		} elseif ( '' !== $under ) {
			$css['background-image'] = 'linear-gradient(' . $color . ',' . $color . '),linear-gradient(' . $under . ',' . $under . ')';
			return $css;
		}
		$css['background-color'] = $color;
		return $css;
	}

	/**
	 * Red, green, blue and opacity of a colour.
	 *
	 * @param string $color Colour.
	 * @return array<int,float> Four numbers, or empty if it is not a plain colour.
	 */
	private static function channels( string $color ): array {
		$hex = ltrim( self::hex( $color ), '#' );
		if ( preg_match( '/^[0-9a-f]{3,4}$/i', $hex ) ) {
			$hex = (string) preg_replace( '/./', '$0$0', $hex );
		}
		if ( ! preg_match( '/^([0-9a-f]{6}|[0-9a-f]{8})$/i', $hex ) ) {
			return array();
		}
		$parts    = array_map( 'hexdec', str_split( $hex, 2 ) );
		$parts[3] = ( $parts[3] ?? 255 ) / 255;
		return $parts;
	}

	/**
	 * Turn declarations into settings of a block.
	 *
	 * @param array<string,string> $css   Declarations for desktop.
	 * @param string               $block Block name.
	 * @return array{0:array<string,mixed>,1:array<string,string>} Block attributes, and what has no setting.
	 */
	public static function attributes( array $css, string $block ): array {
		$css = array_map( array( __CLASS__, 'hex' ), $css );
		$css = self::expand( $css );
		Kheroa_Core_Convert_Families::see( $css );
		$attrs = array();
		$rest  = array();
		// Without a style there is no border, whatever its width.
		if ( isset( $css['border-style'] ) && in_array( $css['border-style'], array( 'none', '' ), true ) ) {
			$css = array_filter( $css, static fn( $p ) => ! preg_match( '/^border-(?:(?:top|right|bottom|left)-)?(?:width|color|style)$/', $p ), ARRAY_FILTER_USE_KEY );
		}
		foreach ( $css as $property => $value ) {
			$done = true;
			if ( preg_match( '/^(margin|padding)-(top|right|bottom|left)$/', $property, $m ) ) {
				$done = self::side( $block, $m[1], $m[2] );
				if ( $done ) {
					$attrs['style']['spacing'][ $m[1] ][ $m[2] ] = $value;
				}
			} elseif ( 'color' === $property || 'background-color' === $property || 'border-color' === $property ) {
				$done = self::set_color( $attrs, $property, $value, $block );
			} elseif ( 'background-image' === $property ) {
				$done = self::set_background( $attrs, $value, $css, $block );
			} elseif ( in_array( $property, array( 'background-position', 'background-size', 'background-repeat', 'background-attachment' ), true ) ) {
				// Saved with the image when there is one; builders also leave them without it.
				$done = isset( $attrs['style']['background'] ) || ! isset( $css['background-image'] );
			} elseif ( 'font-family' === $property ) {
				$family = Kheroa_Core_Convert_Families::family( $value );
				$done   = '' !== $family && self::supports( $block, array( 'typography', '__experimentalFontFamily' ) );
				if ( $done ) {
					$attrs['fontFamily'] = Kheroa_Core_Convert_Families::slug( $family );
				}
			} elseif ( isset( self::TYPOGRAPHY[ $property ] ) ) {
				list( $name, $support ) = self::TYPOGRAPHY[ $property ];
				$done                   = self::supports( $block, array( 'typography', $support ) );
				if ( $done ) {
					$attrs['style']['typography'][ $name ] = $value;
				}
			} elseif ( 'text-align' === $property ) {
				$align = array(
					'start' => 'left',
					'end'   => 'right',
				)[ $value ] ?? $value;
				$done  = in_array( $align, array( 'left', 'center', 'right' ), true ) && in_array( $block, array( 'core/heading', 'core/paragraph', 'core/post-title', 'core/post-excerpt', 'core/query-title', 'core/site-title', 'core/site-tagline' ), true );
				if ( $done && 'left' !== $align ) {
					$attrs[ 'core/paragraph' === $block ? 'align' : 'textAlign' ] = $align;
				}
			} elseif ( preg_match( '/^border-(top|bottom)-(left|right)-radius$/', $property, $m ) ) {
				$done = self::supports( $block, array( '__experimentalBorder', 'radius' ) );
				if ( $done ) {
					$attrs['style']['border']['radius'][ $m[1] . ucfirst( $m[2] ) ] = $value;
				}
			} elseif ( preg_match( '/^border-(top|right|bottom|left)-(width|color|style)$/', $property, $m ) ) {
				$done = self::supports( $block, array( '__experimentalBorder', $m[2] ) );
				if ( $done ) {
					$attrs['style']['border'][ $m[1] ][ $m[2] ] = 'color' === $m[2] ? self::preset( $value ) : $value;
				}
			} elseif ( 'border-style' === $property ) {
				$done = self::supports( $block, array( '__experimentalBorder', 'style' ) );
				if ( $done ) {
					$attrs['style']['border']['style'] = $value;
				}
			} elseif ( 'box-shadow' === $property ) {
				$done = self::supports( $block, array( 'shadow' ) );
				if ( $done ) {
					$attrs['style']['shadow'] = $value;
				}
			} elseif ( 'min-height' === $property ) {
				$done = self::supports( $block, array( 'dimensions', 'minHeight' ) );
				if ( $done ) {
					$attrs['style']['dimensions']['minHeight'] = $value;
				}
			} else {
				$done = false;
			}
			if ( ! $done ) {
				$rest[ $property ] = $value;
			}
		}
		return array( self::tidy( $attrs ), $rest );
	}

	/**
	 * CSS property → name in style.typography and block support.
	 */
	private const TYPOGRAPHY = array(
		'font-size'       => array( 'fontSize', 'fontSize' ),
		'font-weight'     => array( 'fontWeight', '__experimentalFontWeight' ),
		'font-style'      => array( 'fontStyle', '__experimentalFontStyle' ),
		'line-height'     => array( 'lineHeight', 'lineHeight' ),
		'letter-spacing'  => array( 'letterSpacing', '__experimentalLetterSpacing' ),
		'text-transform'  => array( 'textTransform', '__experimentalTextTransform' ),
		'text-decoration' => array( 'textDecoration', '__experimentalTextDecoration' ),
	);

	/**
	 * A colour in the form saved inside block styles.
	 *
	 * @param string $value Colour.
	 * @return string
	 */
	private static function preset( string $value ): string {
		return preg_match( '/^var\(--wp--preset--color--([a-z0-9-]+)\)$/', $value, $m ) ? 'var:preset|color|' . $m[1] : $value;
	}

	/**
	 * Set a colour: a preset when it is a global one.
	 *
	 * @param array<string,mixed> $attrs    Block attributes, changed.
	 * @param string              $property CSS property.
	 * @param string              $value    Colour.
	 * @param string              $block    Block name.
	 * @return bool Whether the block has the setting.
	 */
	private static function set_color( array &$attrs, string $property, string $value, string $block ): bool {
		if ( '' === self::color( $value ) ) {
			return false;
		}
		$map                             = array(
			'color'            => array( 'textColor', array( 'color', 'text' ), array( 'color', 'text' ) ),
			'background-color' => array( 'backgroundColor', array( 'color', 'background' ), array( 'color', 'background' ) ),
			'border-color'     => array( 'borderColor', array( '__experimentalBorder', 'color' ), array( 'border', 'color' ) ),
		);
		list( $name, $support, $target ) = $map[ $property ];
		if ( ! self::supports( $block, $support ) ) {
			return false;
		}
		if ( 'transparent' === $value && 'background-color' === $property ) {
			return 'core/button' !== $block ? true : self::put( $attrs, $target, $value );
		}
		if ( preg_match( '/^var\(--wp--preset--color--([a-z0-9-]+)\)$/', $value, $m ) ) {
			$attrs[ $name ] = $m[1];
			return true;
		}
		return self::put( $attrs, $target, $value );
	}

	/**
	 * Set a style value.
	 *
	 * @param array<string,mixed> $attrs Block attributes, changed.
	 * @param string[]            $path  Two keys inside "style".
	 * @param string              $value Value.
	 * @return bool
	 */
	private static function put( array &$attrs, array $path, string $value ): bool {
		$attrs['style'][ $path[0] ][ $path[1] ] = $value;
		return true;
	}

	/**
	 * Set a background image or gradient.
	 *
	 * @param array<string,mixed>  $attrs Block attributes, changed.
	 * @param string               $value background-image value.
	 * @param array<string,string> $css   All the declarations.
	 * @param string               $block Block name.
	 * @return bool Whether the block has the setting.
	 */
	private static function set_background( array &$attrs, string $value, array $css, string $block ): bool {
		if ( preg_match( '/^(?:repeating-)?(?:linear|radial|conic)-gradient\(/', $value ) ) {
			// One gradient only, without presets inside: the editor would not read it back.
			if ( 1 !== count( self::split( $value, ',' ) ) || ! self::supports( $block, array( 'color', 'gradients' ) ) ) {
				return false;
			}
			return self::put( $attrs, array( 'color', 'gradient' ), $value );
		}
		if ( ! preg_match( '/^url\(\s*["\']?([^"\')]+)["\']?\s*\)$/', $value, $m ) ) {
			return 'none' === $value;
		}
		if ( ! self::supports( $block, array( 'background', 'backgroundImage' ) ) ) {
			return false;
		}
		$url                          = esc_url_raw( $m[1] );
		$id                           = attachment_url_to_postid( $url );
		$attrs['style']['background'] = array_filter(
			array(
				'backgroundImage'      => array_filter(
					array(
						'url'    => $url,
						'id'     => $id,
						'source' => 'file',
					)
				),
				'backgroundSize'       => $css['background-size'] ?? 'auto',
				'backgroundPosition'   => $css['background-position'] ?? '',
				'backgroundRepeat'     => $css['background-repeat'] ?? '',
				'backgroundAttachment' => $css['background-attachment'] ?? '',
			)
		);
		return true;
	}

	/**
	 * Same value on every side → one value, as the editor saves it.
	 *
	 * @param array<string,mixed> $attrs Block attributes.
	 * @return array<string,mixed>
	 */
	private static function tidy( array $attrs ): array {
		$border = $attrs['style']['border'] ?? null;
		if ( is_array( $border ) ) {
			if ( isset( $border['radius'] ) ) {
				$corners = $border['radius'] + array_fill_keys( array( 'topLeft', 'topRight', 'bottomRight', 'bottomLeft' ), '0px' );
				if ( 1 === count( array_unique( $corners ) ) ) {
					$corners = reset( $corners );
				}
				$border['radius'] = $corners;
				if ( in_array( $corners, array( '0', '0px' ), true ) && empty( $attrs['className'] ) ) {
					$border['radius'] = '0px';
				}
			}
			$sides = array_intersect_key( $border, array_flip( array( 'top', 'right', 'bottom', 'left' ) ) );
			if ( $sides ) {
				$border = array_diff_key( $border, $sides );
				if ( 4 === count( $sides ) && 1 === count( array_unique( array_map( 'wp_json_encode', $sides ) ) ) ) {
					$border += reset( $sides );
				} else {
					// Split sides need their own style and colour: the block has no shared ones.
					$shared = array_filter(
						array(
							'style' => $border['style'] ?? '',
							'color' => isset( $attrs['borderColor'] ) ? 'var:preset|color|' . $attrs['borderColor'] : ( $border['color'] ?? '' ),
						)
					);
					foreach ( $sides as $side => $values ) {
						if ( preg_match( '/^0(px|em|rem|%)?$/', (string) ( $values['width'] ?? '' ) ) ) {
							$border[ $side ] = array( 'width' => '0px' );
							continue;
						}
						$border[ $side ] = $values + $shared;
					}
					unset( $border['style'], $border['color'], $attrs['borderColor'] );
				}
			}
			$attrs['style']['border'] = $border;
		}
		return $attrs;
	}

	/**
	 * CSS rule, or empty.
	 *
	 * @param string               $selector  Selector.
	 * @param array<string,string> $css       Declarations.
	 * @param bool                 $important Whether it has to win over the block settings, saved inline.
	 * @return string
	 */
	public static function rule( string $selector, array $css, bool $important = false ): string {
		$out = '';
		Kheroa_Core_Convert_Families::see( $css );
		foreach ( self::collapse( $css ) as $property => $value ) {
			$out .= $property . ':' . $value . ( $important ? '!important' : '' ) . ';';
		}
		return '' !== $out ? $selector . '{' . rtrim( $out, ';' ) . '}' : '';
	}

	/**
	 * Add two lengths.
	 *
	 * @param string ...$values Lengths.
	 * @return string
	 */
	public static function sum( string ...$values ): string {
		$total = 0.0;
		$unit  = '';
		$other = array();
		foreach ( $values as $value ) {
			$value = trim( $value );
			if ( '' === $value || preg_match( '/^-?0+(\.0+)?[a-z%]*$/', $value ) ) {
				continue;
			}
			if ( preg_match( '/^(-?[\d.]+)([a-z%]+)$/', $value, $m ) && ( '' === $unit || $unit === $m[2] ) ) {
				$total += (float) $m[1];
				$unit   = $m[2];
			} else {
				$other[] = str_starts_with( $value, 'calc(' ) ? substr( $value, 4 ) : $value;
			}
		}
		$base = '' === $unit ? '0px' : round( $total, 4 ) . $unit;
		if ( ! $other ) {
			return $base;
		}
		return 1 === count( $other ) && '' === $unit ? ( str_starts_with( $other[0], '(' ) ? 'calc' : '' ) . $other[0] : 'calc(' . implode( ' + ', array_merge( array( $base ), $other ) ) . ')';
	}
}
