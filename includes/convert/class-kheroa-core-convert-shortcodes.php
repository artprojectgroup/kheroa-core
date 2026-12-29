<?php
/**
 * Reads the shortcodes of a page builder as a tree.
 *
 * WordPress finds shortcodes with one regular expression per call, which fails
 * with an element inside another of the same name and with very long pages.
 * This reads the text once, from start to end.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode reader.
 */
class Kheroa_Core_Convert_Shortcodes {

	/**
	 * Read content.
	 *
	 * @param string            $content Content.
	 * @param string            $names   Regular expression with the names to read; the rest is text.
	 * @param callable          $node    Makes a node: tag, attributes, children and source.
	 * @param array<int,string> $raw     Elements whose content is never read: code.
	 * @return array<int,array<string,mixed>>
	 */
	public static function parse( string $content, string $names, callable $node, array $raw = array() ): array {
		$stack = array(
			array(
				'tag'      => '',
				'attrs'    => array(),
				'children' => array(),
				'start'    => 0,
			),
		);
		$at    = 0;
		$close = static function () use ( &$stack, $node, $content ): void {
			$one    = array_pop( $stack );
			$made   = $node( $one['tag'], $one['attrs'], $one['children'], substr( $content, $one['start'], ( $one['end'] ?? strlen( $content ) ) - $one['start'] ) );
			$parent = count( $stack ) - 1;

			$stack[ $parent ]['children'][] = $made;
		};
		$text  = static function ( string $piece ) use ( &$stack ): void {
			// Empty paragraphs and line breaks that wpautop() left between shortcodes.
			$clean = (string) preg_replace( '#^(?:\s|</p>|<br\s*/?>)+|(?:\s|<p>|<br\s*/?>)+$#i', '', $piece );
			if ( '' !== trim( str_replace( array( '<p>', '</p>' ), '', $clean ) ) ) {
				$stack[ count( $stack ) - 1 ]['children'][] = array(
					'type' => 'text',
					'text' => $piece,
				);
			}
		};
		// [[name]] is an escaped shortcode. Values can have ] and / between quotes.
		$pattern = '/(?<!\[)\[(\/?)(' . $names . ')(?![\w-])((?:[^\]"\']|"[^"]*"|\'[^\']*\')*)\]/s';
		while ( preg_match( $pattern, $content, $m, PREG_OFFSET_CAPTURE, $at ) ) {
			$start = $m[0][1];
			$end   = $start + strlen( $m[0][0] );
			$tag   = $m[2][0];
			$text( substr( $content, $at, $start - $at ) );
			$at = $end;
			if ( '/' === $m[1][0] ) {
				$open = count( $stack ) - 1;
				while ( $open > 0 && $stack[ $open ]['tag'] !== $tag ) {
					--$open;
				}
				// A closing tag without its opening one is ignored.
				for ( $last = count( $stack ) - 1; $open > 0 && $last >= $open; --$last ) {
					$stack[ $last ]['end'] = $last === $open ? $end : $start;
					$close();
				}
				continue;
			}
			$inside  = rtrim( $m[3][0] );
			$single  = str_ends_with( $inside, '/' );
			$stack[] = array(
				'tag'      => $tag,
				'attrs'    => self::attrs( $single ? substr( $inside, 0, -1 ) : $inside ),
				'children' => array(),
				'start'    => $start,
				'end'      => $end,
			);
			$finish  = strpos( $content, '[/' . $tag . ']', $end );
			if ( $single || false === $finish || self::closes_later( $content, $tag, $end, $finish ) ) {
				$close();
			} elseif ( in_array( $tag, $raw, true ) ) {
				$stack[ count( $stack ) - 1 ]['children'][] = array(
					'type' => 'text',
					'text' => substr( $content, $end, $finish - $end ),
				);

				$at = $finish + strlen( $tag ) + 3;

				$stack[ count( $stack ) - 1 ]['end'] = $at;
				$close();
			}
		}
		$text( substr( $content, $at ) );
		for ( $left = count( $stack ) - 1; $left > 0; --$left ) {
			$close();
		}
		return $stack[0]['children'];
	}

	/**
	 * Whether the next closing tag belongs to a later opening one, so this
	 * element has no content: [a][a]…[/a].
	 *
	 * @param string $content Content.
	 * @param string $tag     Name.
	 * @param int    $from    End of the opening tag.
	 * @param int    $finish  Next closing tag.
	 * @return bool
	 */
	private static function closes_later( string $content, string $tag, int $from, int $finish ): bool {
		$depth = 1;
		$at    = $from;
		// Count until the balance is zero: with a missing closing tag it never is.
		while ( preg_match( '/\[(\/?)' . preg_quote( $tag, '/' ) . '(?![\w-])(?:[^\]"\']|"[^"]*"|\'[^\']*\')*\]/s', $content, $m, PREG_OFFSET_CAPTURE, $at ) ) {
			$at = $m[0][1] + strlen( $m[0][0] );
			if ( '/' !== $m[1][0] ) {
				$depth += str_ends_with( rtrim( $m[0][0], ']' ), '/' ) ? 0 : 1;
				continue;
			}
			--$depth;
			if ( 0 === $depth ) {
				return false;
			}
		}
		return $finish > $from;
	}

	/**
	 * Attributes of a shortcode.
	 *
	 * @param string $text Text after the name.
	 * @return array<string,string>
	 */
	public static function attrs( string $text ): array {
		$out = array();
		preg_match_all( '/([\w:.-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))|(?:"([^"]*)"|\'([^\']*)\'|(\S+))/s', $text, $all, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL );
		foreach ( $all as $m ) {
			if ( null !== $m[1] ) {
				$out[ $m[1] ] = (string) ( $m[2] ?? $m[3] ?? $m[4] ?? '' );
			} elseif ( '' !== (string) ( $m[5] ?? $m[6] ?? $m[7] ?? '' ) ) {
				// A word alone is a switch that is on.
				$out[ (string) ( $m[5] ?? $m[6] ?? $m[7] ) ] = 'true';
			}
		}
		return $out;
	}
}
