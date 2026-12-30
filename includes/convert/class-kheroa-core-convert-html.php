<?php
/**
 * Classic HTML to native blocks.
 *
 * Page builders store classic-editor HTML (no <p>, line breaks as
 * paragraphs). After wpautop() each top-level element maps to one block;
 * anything without a safe native equivalent becomes core/html so the markup
 * is preserved and listed in the report instead of being altered.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOMDocument property names.

/**
 * Converts an HTML fragment into block arrays.
 */
class Kheroa_Core_Convert_Html {

	/**
	 * Convert a fragment.
	 *
	 * @param string                     $html   Classic HTML.
	 * @param Kheroa_Core_Convert_Report $report Report to record approximations.
	 * @param string                     $where  Element label for the report.
	 * @return array<int,array>
	 */
	public static function to_blocks( string $html, Kheroa_Core_Convert_Report $report, string $where ): array {
		$html = trim( $html );
		if ( '' === $html ) {
			return array();
		}
		$html = self::captions_to_figures( Kheroa_Core_Convert_Icons::inline( $html ) );
		$html = wpautop( $html );
		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="UTF-8"?><div id="kheroa-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$root = $doc->getElementById( 'kheroa-root' );
		return $root ? self::nodes( $root, $report, $where ) : array( Kheroa_Core_Convert_Blocks::html( $html ) );
	}

	/**
	 * Convert the children of a DOM node.
	 *
	 * @param DOMNode                    $parent Parent node.
	 * @param Kheroa_Core_Convert_Report $report Report.
	 * @param string                     $where  Element label.
	 * @return array<int,array>
	 */
	private static function nodes( DOMNode $parent, Kheroa_Core_Convert_Report $report, string $where ): array {
		$blocks = array();
		foreach ( $parent->childNodes as $node ) {
			if ( XML_TEXT_NODE === $node->nodeType ) {
				if ( '' !== trim( $node->textContent ) ) {
					$blocks[] = Kheroa_Core_Convert_Blocks::paragraph( esc_html( trim( $node->textContent ) ) );
				}
				continue;
			}
			if ( XML_ELEMENT_NODE !== $node->nodeType ) {
				continue;
			}
			$block = self::element( $node, $report, $where );
			if ( $block ) {
				$blocks = array_merge( $blocks, isset( $block['blockName'] ) ? array( $block ) : $block );
			}
		}
		return $blocks;
	}

	/**
	 * Convert one top-level element.
	 *
	 * @param DOMElement                 $el     Element.
	 * @param Kheroa_Core_Convert_Report $report Report.
	 * @param string                     $where  Element label.
	 * @return array<string,mixed>|array<int,array>|null
	 */
	private static function element( DOMElement $el, Kheroa_Core_Convert_Report $report, string $where ) {
		$tag   = strtolower( $el->tagName );
		$inner = self::inner_html( $el );
		$align = self::text_align( $el );

		switch ( $tag ) {
			case 'p':
				if ( '' === trim( str_replace( "\xc2\xa0", '', wp_strip_all_tags( $inner ) ) ) && ! preg_match( '/<(img|iframe|video|audio)/i', $inner ) ) {
					return null;
				}
				if ( preg_match( '/^\s*\[[a-z][^\]]*\](?:.*\[\/[a-z_-]+\])?\s*$/is', $inner ) && ! str_contains( $inner, '<' ) ) {
					if ( '' !== $report->shortcodes && preg_match( '/^\s*\[(' . $report->shortcodes . ')/', $inner, $sc ) ) {
						$report->element( $sc[1], 'unsupported' );
						$report->note( $sc[1], 'unknown-shortcode-kept' );
					}
					return Kheroa_Core_Convert_Blocks::shortcode( html_entity_decode( trim( $inner ), ENT_QUOTES ) );
				}
				$image = self::lone_image( $el );
				if ( $image ) {
					return Kheroa_Core_Convert_Blocks::image( $image );
				}
				return Kheroa_Core_Convert_Blocks::paragraph( $inner, ( $align ? array( 'align' => $align ) : array() ) + self::look( $el, 'core/paragraph' ) );
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				return Kheroa_Core_Convert_Blocks::heading( $inner, (int) $tag[1], ( $align ? array( 'textAlign' => $align ) : array() ) + self::look( $el, 'core/heading' ) );
			case 'ul':
			case 'ol':
				return Kheroa_Core_Convert_Blocks::list_block( self::list_items( $el ), 'ol' === $tag );
			case 'blockquote':
				$cite = '';
				foreach ( $el->getElementsByTagName( 'cite' ) as $c ) {
					$cite = self::inner_html( $c );
					$c->parentNode->removeChild( $c );
					break;
				}
				return Kheroa_Core_Convert_Blocks::quote( self::nodes( $el, $report, $where ), $cite );
			case 'figure':
				$image = self::lone_image( $el );
				if ( $image ) {
					return Kheroa_Core_Convert_Blocks::image( $image );
				}
				break;
			case 'pre':
				return Kheroa_Core_Convert_Blocks::code( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES | ENT_HTML5 ) );
			case 'table':
				return self::table( $el );
			case 'hr':
				return Kheroa_Core_Convert_Blocks::separator();
			case 'img':
				$image = self::lone_image( $el );
				if ( $image ) {
					return Kheroa_Core_Convert_Blocks::image( $image );
				}
				break;
		}
		$report->note( $where, 'html-kept', $tag );
		return Kheroa_Core_Convert_Blocks::html( $el->ownerDocument->saveHTML( $el ) );
	}

	/**
	 * List items, with nested lists as inner list blocks.
	 *
	 * @param DOMElement $list ul/ol element.
	 * @return array<int,array{html:string,children:array}>
	 */
	private static function list_items( DOMElement $list ): array {
		$items = array();
		foreach ( $list->childNodes as $li ) {
			if ( ! $li instanceof DOMElement || 'li' !== strtolower( $li->tagName ) ) {
				continue;
			}
			$nested = array();
			foreach ( iterator_to_array( $li->childNodes ) as $child ) {
				if ( $child instanceof DOMElement && in_array( strtolower( $child->tagName ), array( 'ul', 'ol' ), true ) ) {
					$nested[] = Kheroa_Core_Convert_Blocks::list_block( self::list_items( $child ), 'ol' === strtolower( $child->tagName ) );
					$li->removeChild( $child );
				}
			}
			$items[] = array(
				'html'     => trim( self::inner_html( $li ) ),
				'children' => $nested,
			);
		}
		return $items;
	}

	/**
	 * Image data when an element contains only one image (optionally linked).
	 *
	 * @param DOMElement $el Element.
	 * @return array<string,mixed>|null
	 */
	private static function lone_image( DOMElement $el ): ?array {
		$imgs = 'img' === strtolower( $el->tagName ) ? array( $el ) : iterator_to_array( $el->getElementsByTagName( 'img' ) );
		if ( 1 !== count( $imgs ) ) {
			return null;
		}
		$img  = $imgs[0];
		$text = trim( str_replace( "\xc2\xa0", '', $el->textContent ) );
		$cap  = '';
		foreach ( $el->getElementsByTagName( 'figcaption' ) as $fc ) {
			$cap  = self::inner_html( $fc );
			$text = trim( str_replace( trim( $fc->textContent ), '', $text ) );
		}
		if ( '' !== $text ) {
			return null;
		}
		$id    = preg_match( '/wp-image-(\d+)/', (string) $img->getAttribute( 'class' ), $m ) ? (int) $m[1] : 0;
		$link  = $img->parentNode instanceof DOMElement && 'a' === strtolower( $img->parentNode->tagName ) ? $img->parentNode : null;
		$class = (string) $img->getAttribute( 'class' ) . ' ' . ( $el instanceof DOMElement ? (string) $el->getAttribute( 'class' ) : '' );
		$align = preg_match( '/align(left|right|center)/', $class, $a ) ? $a[1] : '';
		return array(
			'id'      => $id,
			'url'     => (string) $img->getAttribute( 'src' ),
			'alt'     => (string) $img->getAttribute( 'alt' ),
			'href'    => $link ? (string) $link->getAttribute( 'href' ) : '',
			'target'  => $link ? (string) $link->getAttribute( 'target' ) : '',
			'align'   => $align,
			'caption' => $cap,
		);
	}

	/**
	 * Turn [caption] shortcodes into <figure> markup before parsing.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function captions_to_figures( string $html ): string {
		return (string) preg_replace_callback(
			'/\[caption([^\]]*)\](.*?)\[\/caption\]/is',
			static function ( $m ) {
				$atts  = shortcode_parse_atts( $m[1] );
				$align = is_array( $atts ) && ! empty( $atts['align'] ) ? ' class="' . esc_attr( $atts['align'] ) . '"' : '';
				if ( ! preg_match( '/^(.*?<\/a>|\s*<img[^>]*>)(.*)$/is', trim( $m[2] ), $parts ) ) {
					return $m[0];
				}
				return "\n<figure" . $align . '>' . trim( $parts[1] ) . '<figcaption>' . trim( $parts[2] ) . "</figcaption></figure>\n";
			},
			$html
		);
	}

	/**
	 * Settings of the block for the inline style of a paragraph or heading.
	 *
	 * @param DOMElement $el    Element.
	 * @param string     $block Block name.
	 * @return array<string,mixed>
	 */
	private static function look( DOMElement $el, string $block ): array {
		$css = array_filter(
			Kheroa_Core_Convert_Css::declarations( (string) $el->getAttribute( 'style' ) ),
			static fn( $value, $name ) => preg_match( '/^(color|background-color|font-(size|weight|style|family)|line-height|letter-spacing|text-(transform|decoration)|(margin|padding)(-(top|right|bottom|left))?)$/', (string) $name ) && ! preg_match( '/^(inherit|initial|unset|normal)$/i', (string) $value ),
			ARRAY_FILTER_USE_BOTH
		);
		return $css ? Kheroa_Core_Convert_Css::attributes( $css, $block )[0] : array();
	}

	/**
	 * Text alignment from inline style or align classes.
	 *
	 * @param DOMElement $el Element.
	 * @return string left|center|right or empty.
	 */
	private static function text_align( DOMElement $el ): string {
		$style = (string) $el->getAttribute( 'style' );
		if ( preg_match( '/text-align:\s*(left|center|right)/i', $style, $m ) ) {
			return strtolower( $m[1] );
		}
		return '';
	}

	/**
	 * HTML table → core/table, keeping the caption, head, body and foot rows,
	 * cell spans, header cells and the text alignment of each cell. Avada 7.17
	 * sets the alignment of a whole column on its <col>.
	 *
	 * @param DOMElement          $table  Table element.
	 * @param array<string,mixed> $attrs  Block attributes for the figure (class, anchor, margins).
	 * @param array<string,mixed> $design Block attributes core prints on the table (colours, border).
	 * @return array<string,mixed>
	 */
	public static function table( DOMElement $table, array $attrs = array(), array $design = array() ): array {
		$sections = array(
			'head' => '',
			'body' => '',
			'foot' => '',
		);
		$columns  = self::column_alignment( $table );
		$row      = array_fill_keys( array_keys( $sections ), 0 );
		$taken    = array();
		foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
			$part  = $tr->parentNode instanceof DOMElement ? strtolower( $tr->parentNode->tagName ) : 'tbody';
			$part  = 'thead' === $part ? 'head' : ( 'tfoot' === $part ? 'foot' : 'body' );
			$cells = '';
			$col   = 0;
			foreach ( $tr->childNodes as $cell ) {
				if ( ! $cell instanceof DOMElement || ! in_array( strtolower( $cell->tagName ), array( 'td', 'th' ), true ) ) {
					continue;
				}
				// Skip the columns taken by cells of the rows above that span several rows.
				while ( isset( $taken[ $part ][ $row[ $part ] ][ $col ] ) ) {
					++$col;
				}
				$tag   = strtolower( $cell->tagName );
				$extra = '';
				$align = self::text_align( $cell );
				$align = '' !== $align ? $align : ( $columns[ $col ] ?? '' );
				if ( '' !== $align ) {
					$extra .= ' class="has-text-align-' . $align . '" data-align="' . $align . '"';
				}
				$scope = strtolower( $cell->getAttribute( 'scope' ) );
				if ( 'th' === $tag && in_array( $scope, array( 'col', 'row', 'colgroup', 'rowgroup' ), true ) ) {
					$extra .= ' scope="' . $scope . '"';
				}
				$spans = array();
				foreach ( array( 'colspan', 'rowspan' ) as $span ) {
					$spans[ $span ] = min( 1000, max( 1, (int) $cell->getAttribute( $span ) ) );
					if ( $spans[ $span ] > 1 ) {
						$extra .= ' ' . $span . '="' . $spans[ $span ] . '"';
					}
				}
				for ( $r = 1; $r < $spans['rowspan']; $r++ ) {
					for ( $i = 0; $i < $spans['colspan']; $i++ ) {
						$taken[ $part ][ $row[ $part ] + $r ][ $col + $i ] = true;
					}
				}
				$col   += $spans['colspan'];
				$cells .= '<' . $tag . $extra . '>' . trim( wp_kses_post( self::inner_html( $cell ) ) ) . '</' . $tag . '>';
			}
			++$row[ $part ];
			$sections[ $part ] .= '<tr>' . $cells . '</tr>';
		}
		$caption = $table->getElementsByTagName( 'caption' )->item( 0 );
		$caption = $caption ? trim( wp_kses_post( self::inner_html( $caption ) ) ) : '';
		$markup  = '<figure' . Kheroa_Core_Convert_Blocks::support_attrs( $attrs, array( 'wp-block-table' ) ) . '><table' . Kheroa_Core_Convert_Blocks::support_attrs( $design, array( 'has-fixed-layout' ) ) . '>'
			. ( '' !== $sections['head'] ? '<thead>' . $sections['head'] . '</thead>' : '' )
			. '<tbody>' . $sections['body'] . '</tbody>'
			. ( '' !== $sections['foot'] ? '<tfoot>' . $sections['foot'] . '</tfoot>' : '' )
			. '</table>' . ( '' !== $caption ? '<figcaption class="wp-element-caption">' . $caption . '</figcaption>' : '' ) . '</figure>';
		return Kheroa_Core_Convert_Blocks::make( 'core/table', Kheroa_Core_Convert_Engine::merge( $attrs, $design ), array(), $markup );
	}

	/**
	 * Text alignment set on the <col> elements of a table, by column index.
	 *
	 * @param DOMElement $table Table element.
	 * @return array<int,string>
	 */
	private static function column_alignment( DOMElement $table ): array {
		$out   = array();
		$index = 0;
		foreach ( $table->getElementsByTagName( 'col' ) as $col ) {
			$align = strtolower( $col->getAttribute( 'data-align' ) );
			$span  = min( 1000, max( 1, (int) $col->getAttribute( 'span' ) ) );
			for ( $i = 0; $i < $span; $i++ ) {
				if ( in_array( $align, array( 'left', 'center', 'right' ), true ) ) {
					$out[ $index ] = $align;
				}
				++$index;
			}
		}
		return $out;
	}

	/**
	 * Inner HTML of a node.
	 *
	 * @param DOMNode $node Node.
	 * @return string
	 */
	public static function inner_html( DOMNode $node ): string {
		$html = '';
		foreach ( $node->childNodes as $child ) {
			$html .= $node->ownerDocument->saveHTML( $child );
		}
		return $html;
	}
}
