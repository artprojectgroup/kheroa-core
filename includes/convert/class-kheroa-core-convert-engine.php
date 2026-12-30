<?php
/**
 * Conversion engine: walks the content of a page builder and turns it into blocks.
 *
 * Each converter extends it with what only its builder knows: how to read the
 * content (parse), how to keep an element it does not support (keep), which
 * parameters say nothing (is_neutral) and one handler per element (on).
 *
 * parse() returns a list of nodes. A text node is array( 'type' => 'text',
 * 'text' => HTML ). An element is array( 'type' => 'tag', 'tag' => name,
 * 'attrs' => name → value, 'children' => nodes ), plus whatever the converter
 * needs to rebuild its source in keep().
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Base class of the converters.
 */
abstract class Kheroa_Core_Convert_Engine {

	/**
	 * Report.
	 *
	 * @var Kheroa_Core_Convert_Report
	 */
	public Kheroa_Core_Convert_Report $report;

	/**
	 * Whether the result will be saved: only then may converters create
	 * related content (navigation menus).
	 *
	 * @var bool
	 */
	public bool $writing = false;

	/**
	 * Windows that something in the content opens: they go at the end of it.
	 *
	 * @var array<int,array<string,mixed>>
	 */
	public array $windows = array();

	/**
	 * Per-conversion state shared by handlers (for example, whether the
	 * classic cart has already been emitted).
	 *
	 * @var array<string,mixed>
	 */
	public array $state = array();

	/**
	 * Handlers by element name.
	 *
	 * @var array<string,callable>
	 */
	protected array $handlers = array();

	/**
	 * Set up the report.
	 *
	 * @param Kheroa_Core_Convert_Report|null $report Report to fill.
	 */
	public function __construct( ?Kheroa_Core_Convert_Report $report = null ) {
		$this->report = $report ?? new Kheroa_Core_Convert_Report();
	}

	/**
	 * Read the builder's content.
	 *
	 * @param string $content Post content.
	 * @return array<int,array<string,mixed>> Nodes.
	 */
	abstract protected function parse( string $content ): array;

	/**
	 * Blocks that keep an unsupported element as it was, so nothing is lost.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array<int,array>
	 */
	abstract protected function keep( array $node ): array;

	/**
	 * Whether a parameter changes nothing with this value: internal data, the
	 * default or a value that means "not set".
	 *
	 * @param string $tag   Element.
	 * @param string $name  Parameter.
	 * @param string $value Value.
	 * @return bool
	 */
	abstract protected function is_neutral( string $tag, string $name, string $value ): bool;

	/**
	 * Register a handler for one or more elements.
	 *
	 * @param string|array<int,string> $tags     Element names.
	 * @param callable                 $callback Callback ( node, converter ) → block list.
	 * @return void
	 */
	public function on( $tags, callable $callback ): void {
		foreach ( (array) $tags as $tag ) {
			$this->handlers[ $tag ] = $callback;
		}
	}

	/**
	 * Convert post content to serialized block markup.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function convert_content( string $content ): string {
		$this->windows = array();
		$blocks        = $this->convert_nodes( $this->parse( $content ) );
		return serialize_blocks( array_merge( $blocks, $this->windows ) );
	}

	/**
	 * Turn top-level Custom HTML blocks (left by an earlier migration) into
	 * native blocks with the same rules as the text of the old builder.
	 * Other blocks are kept untouched. Nested HTML blocks are left as they
	 * are: replacing one inner block with several would break the parent's
	 * markup.
	 *
	 * @param string $content Block markup.
	 * @return string
	 */
	public function convert_html_blocks( string $content ): string {
		$blocks = array();
		foreach ( parse_blocks( $content ) as $block ) {
			if ( 'core/html' !== $block['blockName'] ) {
				if ( null !== $block['blockName'] || '' !== trim( (string) $block['innerHTML'] ) ) {
					$blocks[] = $block;
				}
				continue;
			}
			$blocks = array_merge( $blocks, Kheroa_Core_Convert_Html::to_blocks( (string) $block['innerHTML'], $this->report, 'core/html' ) );
			$this->report->element( 'core/html', 'converted' );
		}
		return serialize_blocks( $blocks );
	}

	/**
	 * Convert a list of nodes.
	 *
	 * @param array<int,array<string,mixed>> $nodes Nodes.
	 * @return array<int,array>
	 */
	public function convert_nodes( array $nodes ): array {
		$blocks = array();
		foreach ( $nodes as $node ) {
			$blocks = array_merge( $blocks, $this->convert_node( $node ) );
		}
		return $blocks;
	}

	/**
	 * Convert one node.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array<int,array>
	 */
	public function convert_node( array $node ): array {
		if ( 'text' === $node['type'] ) {
			return Kheroa_Core_Convert_Html::to_blocks( $node['text'], $this->report, 'text' );
		}
		$tag = $node['tag'];
		if ( isset( $this->handlers[ $tag ] ) ) {
			return (array) call_user_func( $this->handlers[ $tag ], $node, $this );
		}
		$this->report->element( $tag, 'unsupported' );
		return $this->keep( $node );
	}

	/**
	 * Report parameters with a value that matters and that the handler did not use.
	 *
	 * @param array<string,mixed> $node    Node.
	 * @param array<int,string>   $handled Parameters the handler converted.
	 * @return void
	 */
	public function check_params( array $node, array $handled ): void {
		foreach ( $node['attrs'] as $name => $value ) {
			if ( is_string( $name ) && ! in_array( $name, $handled, true ) && ! $this->is_neutral( $node['tag'], $name, (string) $value ) ) {
				$this->report->param( $node['tag'], $name, (string) $value );
			}
		}
	}

	/**
	 * Names of the parameters that match a pattern, for option families that
	 * only matter when another option turns them on.
	 *
	 * @param array<string,mixed> $attrs   Node attributes.
	 * @param string              $pattern Regular expression.
	 * @return array<int,string>
	 */
	public static function matching( array $attrs, string $pattern ): array {
		return array_values( array_filter( array_map( 'strval', array_keys( $attrs ) ), static fn( $name ) => 1 === preg_match( $pattern, $name ) ) );
	}

	/**
	 * Convert children of a node, joining text and tags.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array<int,array>
	 */
	public function children( array $node ): array {
		return $this->convert_nodes( $node['children'] );
	}

	/**
	 * Whether a value is a plain CSS length usable in block styles.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	public static function is_length( string $value ): bool {
		return (bool) preg_match( '/^-?\d*\.?\d+(px|em|rem|%|vw|vh)$|^0$|^clamp\(.+\)$|^calc\(.+\)$/', trim( $value ) );
	}

	/**
	 * Deep-merge block attribute arrays.
	 *
	 * @param array<string,mixed> ...$parts Attribute arrays.
	 * @return array<string,mixed>
	 */
	public static function merge( array ...$parts ): array {
		$out = array();
		foreach ( $parts as $part ) {
			$out = array_replace_recursive( $out, $part );
		}
		return $out;
	}
}
