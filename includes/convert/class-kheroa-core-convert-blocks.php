<?php
/**
 * Builders for core block arrays with the exact markup their save() returns.
 *
 * serialize_blocks() writes innerContent verbatim, so each builder reproduces
 * the static HTML the editor expects. Any change here is checked by the block
 * validation test (tests/validate) against @wordpress/block-library.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Static helpers that return parsed-block arrays.
 */
class Kheroa_Core_Convert_Blocks {

	/**
	 * Generic block array.
	 *
	 * @param string              $name  Block name.
	 * @param array<string,mixed> $attrs Attributes.
	 * @param array<int,array>    $inner Inner blocks.
	 * @param string              $open  Markup before inner blocks.
	 * @param string              $close Markup after inner blocks.
	 * @return array<string,mixed>
	 */
	public static function make( string $name, array $attrs = array(), array $inner = array(), string $open = '', string $close = '' ): array {
		$content = array( $open );
		foreach ( $inner as $unused ) {
			$content[] = null;
		}
		$content[] = $close;
		if ( ! $inner ) {
			$content = array( $open . $close );
		}
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array_values( $inner ),
			'innerHTML'    => $open . $close,
			'innerContent' => array_values( self::non_empty( array_filter( $content, static fn( $c ) => null === $c || '' !== $c ), array( '' ) ) ),
		);
	}

	/**
	 * Class and style attributes produced by colour, spacing and border supports.
	 *
	 * @param array<string,mixed> $attrs   Block attributes.
	 * @param array<int,string>   $classes Base classes.
	 * @return string Attribute string starting with a space, or empty.
	 */
	public static function support_attrs( array $attrs, array $classes ): string {
		if ( ! empty( $attrs['align'] ) && 'center' !== $attrs['align'] && in_array( $attrs['align'], array( 'wide', 'full' ), true ) ) {
			$classes[] = 'align' . $attrs['align'];
		}
		if ( ! empty( $attrs['textColor'] ) ) {
			$classes[] = 'has-' . $attrs['textColor'] . '-color';
			$classes[] = 'has-text-color';
		}
		if ( ! empty( $attrs['backgroundColor'] ) ) {
			$classes[] = 'has-' . $attrs['backgroundColor'] . '-background-color';
			$classes[] = 'has-background';
		}
		if ( ! empty( $attrs['style']['color']['text'] ) && empty( $attrs['textColor'] ) ) {
			$classes[] = 'has-text-color';
		}
		if ( ( ! empty( $attrs['style']['color']['background'] ) || ! empty( $attrs['style']['color']['gradient'] ) ) && empty( $attrs['backgroundColor'] ) ) {
			$classes[] = 'has-background';
		}
		if ( ! empty( $attrs['fontSize'] ) ) {
			$classes[] = 'has-' . $attrs['fontSize'] . '-font-size';
		}
		if ( ! empty( $attrs['fontFamily'] ) ) {
			$classes[] = 'has-' . $attrs['fontFamily'] . '-font-family';
		}
		if ( ! empty( $attrs['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}
		if ( ! empty( $attrs['borderColor'] ) ) {
			$classes[] = 'has-border-color';
			$classes[] = 'has-' . $attrs['borderColor'] . '-border-color';
		} elseif ( ! empty( $attrs['style']['border']['color'] ) ) {
			$classes[] = 'has-border-color';
		}
		if ( ! empty( $attrs['className'] ) ) {
			$classes[] = $attrs['className'];
		}
		$out = $classes ? ' class="' . esc_attr( implode( ' ', array_unique( $classes ) ) ) . '"' : '';
		$css = self::style_css( $attrs['style'] ?? array() );
		if ( '' !== $css ) {
			$out .= ' style="' . esc_attr( $css ) . '"';
		}
		if ( ! empty( $attrs['anchor'] ) ) {
			$out = ' id="' . esc_attr( $attrs['anchor'] ) . '"' . $out;
		}
		return $out;
	}

	/**
	 * Inline CSS for the style attribute, using the same engine as the editor.
	 *
	 * @param array<string,mixed> $style Block style attribute.
	 * @return string
	 */
	public static function style_css( array $style ): string {
		// Background images are added at render time, not saved in the markup.
		unset( $style['background'] );
		if ( ! $style ) {
			return '';
		}
		// Build from declarations: the PHP engine drops the "css" string when a
		// value contains parentheses (rgba(), clamp()), the editor does not.
		$styles = wp_style_engine_get_styles( $style );
		$css    = array();
		foreach ( (array) ( $styles['declarations'] ?? array() ) as $property => $value ) {
			$css[] = $property . ':' . $value;
		}
		return implode( ';', $css );
	}

	/**
	 * core/group.
	 *
	 * @param array<int,array>    $inner Inner blocks.
	 * @param array<string,mixed> $attrs Attributes.
	 * @return array<string,mixed>
	 */
	public static function group( array $inner, array $attrs = array() ): array {
		$tag  = $attrs['tagName'] ?? 'div';
		$open = '<' . $tag . self::support_attrs( $attrs, array( 'wp-block-group' ) ) . '>';
		return self::make( 'core/group', $attrs, $inner, $open, '</' . $tag . '>' );
	}

	/**
	 * core/columns.
	 *
	 * @param array<int,array>    $columns Column blocks.
	 * @param array<string,mixed> $attrs   Attributes.
	 * @return array<string,mixed>
	 */
	public static function columns( array $columns, array $attrs = array() ): array {
		$classes = array( 'wp-block-columns' );
		if ( ! empty( $attrs['verticalAlignment'] ) ) {
			$classes[] = 'are-vertically-aligned-' . $attrs['verticalAlignment'];
		}
		if ( isset( $attrs['isStackedOnMobile'] ) && false === $attrs['isStackedOnMobile'] ) {
			$classes[] = 'is-not-stacked-on-mobile';
		}
		return self::make( 'core/columns', $attrs, $columns, '<div' . self::support_attrs( $attrs, $classes ) . '>', '</div>' );
	}

	/**
	 * core/column.
	 *
	 * @param array<int,array>    $inner Inner blocks.
	 * @param array<string,mixed> $attrs Attributes (width as "66.66%").
	 * @return array<string,mixed>
	 */
	public static function column( array $inner, array $attrs = array() ): array {
		$classes = array( 'wp-block-column' );
		if ( ! empty( $attrs['verticalAlignment'] ) ) {
			$classes[] = 'is-vertically-aligned-' . $attrs['verticalAlignment'];
		}
		$markup = self::support_attrs( $attrs, $classes );
		if ( ! empty( $attrs['width'] ) ) {
			$basis  = 'flex-basis:' . $attrs['width'];
			$markup = str_contains( $markup, ' style="' ) ? str_replace( ' style="', ' style="' . esc_attr( $basis ) . ';', $markup ) : $markup . ' style="' . esc_attr( $basis ) . '"';
		}
		return self::make( 'core/column', $attrs, $inner, '<div' . $markup . '>', '</div>' );
	}

	/**
	 * core/paragraph.
	 *
	 * @param string              $html  Inner HTML.
	 * @param array<string,mixed> $attrs Attributes.
	 * @return array<string,mixed>
	 */
	public static function paragraph( string $html, array $attrs = array() ): array {
		$classes = array();
		if ( ! empty( $attrs['align'] ) ) {
			$classes[] = 'has-text-align-' . $attrs['align'];
		}
		if ( ! empty( $attrs['dropCap'] ) ) {
			$classes[] = 'has-drop-cap';
		}
		$support = $attrs;
		unset( $support['align'] );
		return self::make( 'core/paragraph', $attrs, array(), '<p' . self::support_attrs( $support, $classes ) . '>' . $html . '</p>' );
	}

	/**
	 * core/heading.
	 *
	 * @param string              $html  Inner HTML.
	 * @param int                 $level 1–6.
	 * @param array<string,mixed> $attrs Attributes.
	 * @return array<string,mixed>
	 */
	public static function heading( string $html, int $level = 2, array $attrs = array() ): array {
		$level = max( 1, min( 6, $level ) );
		if ( 2 !== $level ) {
			$attrs = array( 'level' => $level ) + $attrs;
		}
		$classes = array( 'wp-block-heading' );
		if ( ! empty( $attrs['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attrs['textAlign'];
		}
		return self::make( 'core/heading', $attrs, array(), '<h' . $level . self::support_attrs( $attrs, $classes ) . '>' . $html . '</h' . $level . '>' );
	}

	/**
	 * core/list with core/list-item children.
	 *
	 * @param array<int,array{html:string,children:array,className?:string}> $items Items (children = nested list blocks).
	 * @param bool                                                           $ordered Ordered list.
	 * @param array<string,mixed>                                            $attrs   Attributes.
	 * @return array<string,mixed>
	 */
	public static function list_block( array $items, bool $ordered = false, array $attrs = array() ): array {
		$inner = array();
		foreach ( $items as $item ) {
			$class   = (string) ( $item['className'] ?? '' );
			$inner[] = self::make( 'core/list-item', '' !== $class ? array( 'className' => $class ) : array(), $item['children'], '<li' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . $item['html'], '</li>' );
		}
		if ( $ordered ) {
			$attrs = array( 'ordered' => true ) + $attrs;
		}
		$tag = $ordered ? 'ol' : 'ul';
		return self::make( 'core/list', $attrs, $inner, '<' . $tag . self::support_attrs( $attrs, array( 'wp-block-list' ) ) . '>', '</' . $tag . '>' );
	}

	/**
	 * core/quote.
	 *
	 * @param array<int,array> $inner Inner blocks.
	 * @param string           $cite  Citation HTML.
	 * @return array<string,mixed>
	 */
	public static function quote( array $inner, string $cite = '' ): array {
		$close = ( '' !== $cite ? '<cite>' . $cite . '</cite>' : '' ) . '</blockquote>';
		return self::make( 'core/quote', array(), $inner, '<blockquote class="wp-block-quote">', $close );
	}

	/**
	 * core/image.
	 *
	 * @param array<string,mixed> $img Keys: id, url, alt, href, target, align, lightbox, caption, className, size, width, height, aspectRatio, scale, style, borderColor, anchor.
	 * @return array<string,mixed>
	 */
	public static function image( array $img ): array {
		$attrs = array();
		if ( ! empty( $img['lightbox'] ) ) {
			$attrs['lightbox'] = array( 'enabled' => true );
		}
		if ( ! empty( $img['id'] ) ) {
			$attrs['id'] = (int) $img['id'];
		}
		$size                     = ! empty( $img['size'] ) ? (string) $img['size'] : 'full';
		$attrs['sizeSlug']        = $size;
		$attrs['linkDestination'] = ! empty( $img['href'] ) ? 'custom' : 'none';
		if ( ! empty( $img['target'] ) ) {
			$attrs['linkTarget'] = $img['target'];
		}
		if ( ! empty( $img['align'] ) ) {
			$attrs['align'] = $img['align'];
		}
		if ( ! empty( $img['className'] ) ) {
			$attrs['className'] = $img['className'];
		}
		$classes = array( 'wp-block-image', 'size-' . $size );
		if ( ! empty( $img['align'] ) ) {
			$classes[] = 'align' . $img['align'];
		}
		// Sizes and borders go on the img tag, margins on the figure.
		$styles = array();
		foreach ( array( 'width', 'height', 'aspectRatio', 'scale' ) as $key ) {
			if ( ! empty( $img[ $key ] ) ) {
				$attrs[ $key ] = $img[ $key ];
			}
		}
		$style  = (array) ( $img['style'] ?? array() );
		$figure = isset( $style['spacing'] ) ? self::style_css( array( 'spacing' => $style['spacing'] ) ) : '';
		$border = self::style_css(
			array_intersect_key(
				$style,
				array(
					'border' => 1,
					'shadow' => 1,
				)
			)
		);
		if ( $style ) {
			$attrs['style'] = $style;
		}
		if ( ! empty( $img['borderColor'] ) ) {
			$attrs['borderColor'] = $img['borderColor'];
		}
		$styles[] = $border;
		$styles[] = ! empty( $img['aspectRatio'] ) ? 'aspect-ratio:' . $img['aspectRatio'] : '';
		$styles[] = ! empty( $img['scale'] ) ? 'object-fit:' . $img['scale'] : '';
		$styles[] = ! empty( $img['width'] ) ? 'width:' . $img['width'] : '';
		$styles[] = ! empty( $img['height'] ) ? 'height:' . $img['height'] : '';
		$styles   = implode( ';', array_filter( $styles ) );
		if ( ! empty( $img['width'] ) || ! empty( $img['height'] ) ) {
			$classes[] = 'is-resized';
		}
		if ( isset( $style['border'] ) || ! empty( $img['borderColor'] ) ) {
			$classes[] = 'has-custom-border';
		}
		if ( ! empty( $img['className'] ) ) {
			$classes[] = $img['className'];
		}
		$img_class = array();
		if ( ! empty( $img['borderColor'] ) ) {
			$img_class[] = 'has-border-color';
			$img_class[] = 'has-' . $img['borderColor'] . '-border-color';
		} elseif ( ! empty( $style['border']['color'] ) ) {
			$img_class[] = 'has-border-color';
		}
		if ( ! empty( $img['id'] ) ) {
			$img_class[] = 'wp-image-' . (int) $img['id'];
		}
		if ( ! empty( $img['anchor'] ) ) {
			$attrs['anchor'] = $img['anchor'];
		}
		$tag = '<img src="' . esc_url( (string) $img['url'] ) . '" alt="' . esc_attr( (string) ( $img['alt'] ?? '' ) ) . '"' . ( $img_class ? ' class="' . esc_attr( implode( ' ', $img_class ) ) . '"' : '' ) . ( '' !== $styles ? ' style="' . esc_attr( $styles ) . '"' : '' ) . '/>';
		if ( ! empty( $img['href'] ) ) {
			$rel = ! empty( $img['target'] ) && '_blank' === $img['target'] ? ' rel="noreferrer noopener"' : '';
			$tag = '<a href="' . esc_url( (string) $img['href'] ) . '"' . ( ! empty( $img['target'] ) ? ' target="' . esc_attr( $img['target'] ) . '"' : '' ) . $rel . '>' . $tag . '</a>';
			if ( $rel ) {
				$attrs['rel'] = 'noreferrer noopener';
			}
		}
		if ( ! empty( $img['caption'] ) ) {
			$tag .= '<figcaption class="wp-element-caption">' . $img['caption'] . '</figcaption>';
		}
		return self::make( 'core/image', $attrs, array(), '<figure' . ( ! empty( $img['anchor'] ) ? ' id="' . esc_attr( $img['anchor'] ) . '"' : '' ) . ' class="' . esc_attr( implode( ' ', $classes ) ) . '"' . ( '' !== $figure ? ' style="' . esc_attr( $figure ) . '"' : '' ) . '>' . $tag . '</figure>' );
	}

	/**
	 * core/gallery with nested images.
	 *
	 * @param array<int,array>    $images  core/image blocks.
	 * @param int                 $columns Columns (0 = default).
	 * @param array<string,mixed> $attrs   Extra attributes.
	 * @return array<string,mixed>
	 */
	public static function gallery( array $images, int $columns = 0, array $attrs = array() ): array {
		$attrs   = ( $columns ? array( 'columns' => $columns ) : array() ) + $attrs + array( 'linkTo' => 'none' );
		$classes = array( 'wp-block-gallery', 'has-nested-images', $columns ? 'columns-' . $columns : 'columns-default', 'is-cropped' );
		return self::make( 'core/gallery', $attrs, $images, '<figure' . self::support_attrs( array_diff_key( $attrs, array( 'columns' => 1 ) ), $classes ) . '>', '</figure>' );
	}

	/**
	 * core/separator.
	 *
	 * @param array<string,mixed> $attrs Attributes.
	 * @return array<string,mixed>
	 */
	public static function separator( array $attrs = array() ): array {
		$classes = array( 'wp-block-separator', 'has-alpha-channel-opacity' );
		$support = $attrs;
		// The separator paints its line with currentColor too, so a colour adds has-text-color.
		if ( ! empty( $attrs['backgroundColor'] ) || ! empty( $attrs['style']['color']['background'] ) ) {
			$classes[] = 'has-text-color';
		}
		if ( ! empty( $attrs['backgroundColor'] ) ) {
			$classes[] = 'has-' . $attrs['backgroundColor'] . '-color';
		}
		if ( ! empty( $attrs['style']['color']['background'] ) ) {
			$support['style']['color']['text'] = $attrs['style']['color']['background'];
		}
		return self::make( 'core/separator', $attrs, array(), '<hr' . self::support_attrs( $support, $classes ) . '/>' );
	}

	/**
	 * core/spacer.
	 *
	 * @param string $height CSS height.
	 * @return array<string,mixed>
	 */
	public static function spacer( string $height ): array {
		return self::make( 'core/spacer', array( 'height' => $height ), array(), '<div style="height:' . esc_attr( $height ) . '" aria-hidden="true" class="wp-block-spacer"></div>' );
	}

	/**
	 * core/buttons wrapper.
	 *
	 * @param array<int,array>    $buttons core/button blocks.
	 * @param array<string,mixed> $attrs   Attributes (layout for alignment).
	 * @return array<string,mixed>
	 */
	public static function buttons( array $buttons, array $attrs = array() ): array {
		return self::make( 'core/buttons', $attrs, $buttons, '<div' . self::support_attrs( $attrs, array( 'wp-block-buttons' ) ) . '>', '</div>' );
	}

	/**
	 * core/button.
	 *
	 * @param string              $text  Inner HTML.
	 * @param string              $url   Link.
	 * @param string              $target Link target.
	 * @param array<string,mixed> $attrs Colour attributes and className.
	 * @return array<string,mixed>
	 */
	public static function button( string $text, string $url, string $target = '', array $attrs = array() ): array {
		$block_attrs = array();
		if ( '' !== $target ) {
			$block_attrs['linkTarget'] = $target;
		}
		if ( '_blank' === $target ) {
			$block_attrs['rel'] = 'noreferrer noopener';
		}
		$block_attrs += $attrs;
		$wrapper      = array( 'wp-block-button' );
		$link_attr    = $attrs;
		$link_base    = array( 'wp-block-button__link', 'wp-element-button' );
		if ( ! empty( $attrs['style']['typography']['fontSize'] ) || ! empty( $attrs['fontSize'] ) ) {
			$link_base[] = 'has-custom-font-size';
		}
		if ( ! empty( $attrs['className'] ) ) {
			$wrapper[] = $attrs['className'];
			unset( $link_attr['className'] );
		}
		$link = '<a' . self::support_attrs( $link_attr, $link_base );
		if ( '' !== $url ) {
			$link = '<a' . self::support_attrs( $link_attr, $link_base ) . ' href="' . esc_url( $url ) . '"';
		}
		if ( '' !== $target ) {
			$link .= ' target="' . esc_attr( $target ) . '"';
		}
		if ( '_blank' === $target ) {
			$link .= ' rel="noreferrer noopener"';
		}
		$link .= '>' . $text . '</a>';
		return self::make( 'core/button', $block_attrs, array(), '<div class="' . esc_attr( implode( ' ', $wrapper ) ) . '">' . $link . '</div>' );
	}

	/**
	 * core/details.
	 *
	 * @param string           $summary Summary HTML.
	 * @param array<int,array> $inner   Inner blocks.
	 * @param bool             $open    Open by default.
	 * @param string           $name    Group name: the browser keeps only one open per name.
	 * @return array<string,mixed>
	 */
	public static function details( string $summary, array $inner, bool $open = false, string $name = '' ): array {
		$attrs = $open ? array( 'showContent' => true ) : array();
		$tag   = '<details class="wp-block-details"' . ( '' !== $name ? ' name="' . esc_attr( $name ) . '"' : '' ) . ( $open ? ' open' : '' ) . '><summary>' . $summary . '</summary>';
		return self::make( 'core/details', $attrs, $inner, $tag, '</details>' );
	}

	/**
	 * core/code.
	 *
	 * @param string $code Plain source code.
	 * @return array<string,mixed>
	 */
	public static function code( string $code ): array {
		$escaped = str_replace( array( '&', '<', '[' ), array( '&amp;', '&lt;', '&#91;' ), $code );
		return self::make( 'core/code', array(), array(), '<pre class="wp-block-code"><code>' . $escaped . '</code></pre>' );
	}

	/**
	 * core/html.
	 *
	 * @param string $html Markup.
	 * @return array<string,mixed>
	 */
	public static function html( string $html ): array {
		return self::make( 'core/html', array(), array(), $html );
	}

	/**
	 * core/shortcode.
	 *
	 * @param string $shortcode Shortcode text.
	 * @return array<string,mixed>
	 */
	public static function shortcode( string $shortcode ): array {
		return self::make( 'core/shortcode', array(), array(), $shortcode );
	}

	/**
	 * core/block (synced pattern reference).
	 *
	 * @param int $ref wp_block ID.
	 * @return array<string,mixed>
	 */
	public static function synced( int $ref ): array {
		return self::make( 'core/block', array( 'ref' => $ref ) );
	}

	/**
	 * The list itself, or a fallback when it is empty.
	 *
	 * @param array<int,mixed> $items    List to check.
	 * @param array<int,mixed> $fallback Value for an empty list.
	 * @return array<int,mixed>
	 */
	private static function non_empty( array $items, array $fallback ): array {
		return $items ? $items : $fallback;
	}
}
