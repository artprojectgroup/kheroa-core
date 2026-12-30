<?php
/**
 * Common ground of the page builder converters.
 *
 * Each builder saves its elements in its own way, but they all end up being the
 * same things: sections, columns, titles, buttons, sliders, lists of posts. A
 * converter only reads its elements and calls the methods of this class, which
 * write the blocks.
 *
 * The look of an element travels as "found": a list of 'device|state' → CSS
 * declarations, such as array( '|' => …, 'tablet|' => …, '|:hover' => … ).
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Base class of the converters that work with a tree of elements.
 */
abstract class Kheroa_Core_Convert_Builder extends Kheroa_Core_Convert_Engine {

	/**
	 * Devices narrower than desktop, from the widest to the narrowest.
	 */
	public const DEVICES = array( 'tablet', 'mobile' );

	/**
	 * Media query of each device.
	 *
	 * @var array<string,string>
	 */
	public array $media = array(
		'tablet' => '(max-width:980px)',
		'mobile' => '(max-width:767px)',
	);

	/**
	 * Text that tells the classes of one document from the ones of another:
	 * a synced pattern shows on pages that have classes of their own.
	 *
	 * @var string
	 */
	public string $key = '';

	/**
	 * Post being converted, or 0.
	 *
	 * @var int
	 */
	public int $post = 0;

	/**
	 * Options of the converter: 'patterns' and 'menus' name the options with
	 * the synced patterns and menus already created.
	 *
	 * @var array<string,string>
	 */
	public array $options = array();

	/**
	 * CSS of the page.
	 *
	 * @var array<int,string>
	 */
	private array $css = array();

	/**
	 * Settings that a converter read, per element.
	 *
	 * @var array<string,array<string,bool>>
	 */
	private array $used = array();

	/**
	 * Elements whose box is already on a block.
	 *
	 * @var array<string,bool>
	 */
	private array $boxed = array();

	/**
	 * Report status set by a handler.
	 *
	 * @var array<string,string>
	 */
	private array $status = array();

	/**
	 * Where the blocks go: layout (flow, flex, grid) and gap.
	 *
	 * @var array<string,string>
	 */
	private array $context = array(
		'layout' => 'flow',
		'gap'    => '0px',
		'adds'   => '',
	);

	/**
	 * Elements read so far.
	 *
	 * @var int
	 */
	private int $count = 0;

	/**
	 * Query blocks created so far: each needs its own ID.
	 *
	 * @var int
	 */
	private static int $queries = 0;

	/**
	 * CSS of the box of an element: margins, padding, background, border…
	 *
	 * @param array<string,mixed> $node Element.
	 * @return array<string,array<string,string>>
	 */
	abstract public function box_css( array $node ): array;

	/**
	 * What an element has besides its look: 'id', 'class', 'hide' (list of
	 * desktop, tablet and mobile) and 'css' (its own CSS, where %s is the class).
	 *
	 * @param array<string,mixed> $node Element.
	 * @return array<string,mixed>
	 */
	abstract public function extras( array $node ): array;

	/**
	 * New element.
	 *
	 * @param string                         $tag      Name.
	 * @param array<string,mixed>            $attrs    Settings.
	 * @param array<int,array<string,mixed>> $children Elements inside.
	 * @param string                         $id       ID of its own, if the builder gives one.
	 * @return array<string,mixed>
	 */
	public function node( string $tag, array $attrs = array(), array $children = array(), string $id = '' ): array {
		++$this->count;
		return array(
			'type'     => 'tag',
			'tag'      => $tag,
			'id'       => $this->key . ( '' !== $id ? $id : base_convert( (string) $this->count, 10, 36 ) ),
			'attrs'    => $attrs,
			'children' => $children,
		);
	}

	/**
	 * Devices narrower than a desktop, from the widest one: the ones that have a media query.
	 *
	 * @return array<int,string>
	 */
	public function devices(): array {
		return array_keys( $this->media );
	}

	/**
	 * Class of an element.
	 *
	 * @param array<string,mixed> $node Element.
	 * @param string              $name Part of the element.
	 * @return string
	 */
	public static function class_of( array $node, string $name = '' ): string {
		return 'kheroa-el-' . $node['id'] . ( '' !== $name ? '-' . $name : '' );
	}

	/**
	 * CSS for the page, without repeated rules.
	 *
	 * @return string
	 */
	public function page_css(): string {
		return implode( "\n", array_unique( array_filter( $this->css ) ) );
	}

	/**
	 * Add CSS to the page.
	 *
	 * @param string $css    Rules.
	 * @param string $device '' or a device.
	 * @return void
	 */
	public function add_css( string $css, string $device = '' ): void {
		if ( '' !== $css ) {
			$this->css[] = '' === $device ? $css : '@media ' . $this->media[ $device ] . '{' . $css . '}';
		}
	}

	/**
	 * Set the report status of an element.
	 *
	 * @param array<string,mixed> $node   Element.
	 * @param string              $status converted, approximated, unsupported or kept.
	 * @param string              $code   Note for the report.
	 * @param string              $info   Detail of the note.
	 * @return void
	 */
	public function mark( array $node, string $status, string $code = '', string $info = '' ): void {
		$this->status[ $node['id'] ] = $status;
		if ( '' !== $code ) {
			$this->report->note( $node['tag'], $code, $info );
		}
	}

	/**
	 * Value of a setting. Counts as used.
	 *
	 * @param array<string,mixed> $node    Element.
	 * @param string              $name    Setting.
	 * @param mixed               $default Value when it is not set.
	 * @return mixed
	 */
	public function get( array $node, string $name, $default = '' ) {
		$this->used[ $node['id'] ][ $name ] = true;

		$value = $node['attrs'][ $name ] ?? null;
		return null === $value || '' === $value ? $default : $value;
	}

	/**
	 * Value of a setting as text.
	 *
	 * @param array<string,mixed> $node    Element.
	 * @param string              $name    Setting.
	 * @param string              $default Value when it is not set.
	 * @return string
	 */
	public function text( array $node, string $name, string $default = '' ): string {
		$value = $this->get( $node, $name, $default );
		return is_scalar( $value ) ? trim( (string) $value ) : $default;
	}

	/**
	 * Count settings as used, because the block does the same by itself.
	 *
	 * @param array<string,mixed> $node     Element.
	 * @param string              ...$names Settings.
	 * @return void
	 */
	public function skip( array $node, string ...$names ): void {
		foreach ( $names as $name ) {
			$this->used[ $node['id'] ][ $name ] = true;
		}
	}

	/**
	 * Number for a new query block.
	 *
	 * @return int
	 */
	public static function next_query(): int {
		return ++self::$queries;
	}

	/**
	 * Whether a converter read a setting.
	 *
	 * @param array<string,mixed> $node Element.
	 * @param string              $name Setting.
	 * @return bool
	 */
	public function is_used( array $node, string $name ): bool {
		return isset( $this->used[ $node['id'] ][ $name ] );
	}

	/**
	 * Convert elements that go inside another layout.
	 *
	 * @param array<int,array<string,mixed>> $nodes  Elements.
	 * @param string                         $layout flow, flex or grid.
	 * @param string                         $gap    Space between them.
	 * @param bool                           $adds   Whether their margins add to the gap, as in a flex column.
	 * @return array<int,array<string,mixed>>
	 */
	public function inside( array $nodes, string $layout = 'flow', string $gap = '0px', bool $adds = false ): array {
		$previous      = $this->context;
		$this->context = array(
			'layout' => $layout,
			'gap'    => '' !== $gap ? $gap : '0px',
			'adds'   => $adds ? '1' : '',
		);
		$blocks        = $this->convert_nodes( $nodes );
		$this->context = $previous;
		return $blocks;
	}

	/**
	 * Context of the element being converted.
	 *
	 * @param string $name layout or gap.
	 * @return string
	 */
	public function context( string $name ): string {
		return $this->context[ $name ];
	}

	/**
	 * Convert a list of elements, with their vertical margins worked out.
	 *
	 * Builders add margins up; blocks in a flow layout replace the gap with
	 * their margin and collapse it. Each margin is written here as bottom of the
	 * previous element, or the gap, plus own top.
	 *
	 * @param array<int,array<string,mixed>> $nodes Elements.
	 * @return array<int,array<string,mixed>>
	 */
	public function convert_nodes( array $nodes ): array {
		if ( 'flow' !== $this->context['layout'] ) {
			return parent::convert_nodes( $nodes );
		}
		$gap     = $this->context['gap'];
		$adds    = '' !== $this->context['adds'];
		$boxes   = array();
		$nodes   = array_values( $nodes );
		$devices = array_merge( array( '' ), $this->devices() );
		foreach ( $nodes as $i => $node ) {
			$box = 'tag' === $node['type'] ? $this->box_css( $node ) : array();
			foreach ( $devices as $n => $device ) {
				$own = $box[ $device . '|' ] ?? array();
				$own = array_intersect_key(
					Kheroa_Core_Convert_Css::expand( $own ),
					array(
						'margin-top'    => 1,
						'margin-bottom' => 1,
					)
				);
				// A narrower device inherits what it does not change.
				$boxes[ $i ][ $device ] = array( $own + ( $n ? $boxes[ $i ][ $devices[ $n - 1 ] ][0] : array() ), (bool) $own );
			}
		}
		foreach ( $nodes as $i => $node ) {
			// The element below takes the space, unless it is a loose text, that has no box.
			$ends                 = 'tag' !== ( $nodes[ $i + 1 ]['type'] ?? 'text' );
			$nodes[ $i ]['after'] = $i ? $gap : '';
			foreach ( 'tag' === $node['type'] ? $devices : array() as $device ) {
				list( $own, $mine )      = $boxes[ $i ][ $device ];
				list( $before, $theirs ) = $i ? $boxes[ $i - 1 ][ $device ] : array( array(), false );
				if ( ! $mine && ! $theirs ) {
					continue;
				}
				$nodes[ $i ]['flow'][ $device ] = array(
					'margin-top'    => $i ? Kheroa_Core_Convert_Css::sum( $adds ? $gap : ( $before['margin-bottom'] ?? $gap ), $own['margin-top'] ?? '', $adds ? ( $before['margin-bottom'] ?? '' ) : '' ) : ( $own['margin-top'] ?? '' ),
					'margin-bottom' => isset( $own['margin-bottom'] ) ? ( $ends ? $own['margin-bottom'] : '0px' ) : '',
				);
			}
		}
		return parent::convert_nodes( $nodes );
	}

	/**
	 * Convert one element, then add its box and report it.
	 *
	 * @param array<string,mixed> $node Element.
	 * @return array<int,array<string,mixed>>
	 */
	public function convert_node( array $node ): array {
		if ( 'tag' !== $node['type'] ) {
			return parent::convert_node( $node );
		}
		$known  = isset( $this->handlers[ $node['tag'] ] );
		$blocks = $known ? (array) call_user_func( $this->handlers[ $node['tag'] ], $node, $this ) : $this->keep( $node );
		if ( $blocks && empty( $this->boxed[ $node['id'] ] ) && $this->has_box( $node ) ) {
			$blocks = array( Kheroa_Core_Convert_Blocks::group( $blocks, $this->box( $node, 'core/group', array( 'layout' => array( 'type' => 'default' ) ) ) ) );
		}
		$this->report->element( $node['tag'], $this->status[ $node['id'] ] ?? ( $known ? 'converted' : 'unsupported' ) );
		if ( $known ) {
			foreach ( $node['attrs'] as $name => $value ) {
				$value = is_scalar( $value ) ? (string) $value : (string) wp_json_encode( $value );
				if ( ! $this->is_used( $node, (string) $name ) && ! $this->is_neutral( $node['tag'], (string) $name, $value ) ) {
					$this->report->param( $node['tag'], (string) $name, $value );
				}
			}
		}
		return $blocks;
	}

	/**
	 * Whether an element has a box or something else of its own.
	 *
	 * @param array<string,mixed> $node Element.
	 * @return bool
	 */
	private function has_box( array $node ): bool {
		foreach ( $node['flow'] ?? array() as $margins ) {
			if ( array_filter( $margins, static fn( $v ) => '' !== $v ) ) {
				return true;
			}
		}
		return array_filter( $this->box_css( $node ) ) || array_filter( $this->extras( $node ) );
	}

	/**
	 * Mark the box of an element as placed, when its converter wrote it.
	 *
	 * @param array<string,mixed> $node Element.
	 * @return void
	 */
	public function placed( array $node ): void {
		$this->boxed[ $node['id'] ] = true;
	}

	/**
	 * Put the box of an element on a block.
	 *
	 * @param array<string,mixed>                     $node  Element.
	 * @param string                                  $block Block name.
	 * @param array<string,mixed>                     $attrs Attributes it already has.
	 * @param array<string,array<string,string>>|null $found Box, when the converter changed it.
	 * @return array<string,mixed>
	 */
	public function box( array $node, string $block, array $attrs = array(), ?array $found = null ): array {
		$this->placed( $node );
		$found = $found ?? $this->box_css( $node );
		foreach ( $found as $key => $css ) {
			$found[ $key ] = Kheroa_Core_Convert_Css::expand( $css );
		}
		foreach ( $node['flow'] ?? array() as $device => $margins ) {
			foreach ( $margins as $property => $value ) {
				unset( $found[ $device . '|' ][ $property ] );
				if ( '' !== $value ) {
					$found[ $device . '|' ][ $property ] = $value;
				}
			}
		}
		foreach ( $found as $key => $css ) {
			if ( isset( $css['z-index'] ) && ! isset( $css['position'] ) ) {
				$found[ $key ]['position'] = 'relative';
			}
		}
		$own   = $this->look( $node, array_filter( $found ), $block );
		$class = trim( ( $attrs['className'] ?? '' ) . ' ' . ( $own['className'] ?? '' ) . ' ' . $this->own( $node ) );
		$out   = self::merge( $attrs, $own );
		if ( '' !== $class ) {
			$out['className'] = self::classes( $class );
		}
		$anchor = (string) preg_replace( '/[^\w-]/', '', (string) ( $this->extras( $node )['id'] ?? '' ) );
		if ( '' !== $anchor ) {
			$out['anchor'] = $anchor;
		}
		return $out;
	}

	/**
	 * Classes, visibility and own CSS of an element.
	 *
	 * @param array<string,mixed> $node Element.
	 * @return string Classes.
	 */
	private function own( array $node ): string {
		$extras  = $this->extras( $node );
		$class   = self::class_of( $node );
		$classes = array();
		$css     = array();
		foreach ( preg_split( '/\s+/', trim( (string) ( $extras['class'] ?? '' ) ) ) as $name ) {
			$classes[] = sanitize_html_class( ltrim( $name, '.' ) );
		}
		$hide = (array) ( $extras['hide'] ?? array() );
		if ( in_array( 'mobile', $hide, true ) ) {
			$css[] = '@media ' . $this->media['mobile'] . '{.' . $class . '{display:none!important}}';
		}
		if ( in_array( 'tablet', $hide, true ) ) {
			$css[] = '@media not all and ' . $this->media['mobile'] . '{@media ' . $this->media['tablet'] . '{.' . $class . '{display:none!important}}}';
		}
		if ( in_array( 'desktop', $hide, true ) ) {
			$css[] = '@media not all and ' . $this->media['tablet'] . '{.' . $class . '{display:none!important}}';
		}
		if ( '' !== (string) ( $extras['css'] ?? '' ) ) {
			$css[] = str_replace( '%s', '.' . $class, wp_strip_all_tags( (string) $extras['css'] ) );
		}
		if ( $css ) {
			$this->css = array_merge( $this->css, $css );
			$classes[] = $class;
		}
		return implode( ' ', array_filter( $classes ) );
	}

	/**
	 * List of classes without repetitions.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function classes( string $classes ): string {
		return implode( ' ', array_unique( array_filter( explode( ' ', $classes ) ) ) );
	}

	/**
	 * Turn a look into attributes of a block plus CSS of the page.
	 *
	 * @param array<string,mixed>                $node  Element.
	 * @param array<string,array<string,string>> $found Look.
	 * @param string                             $block Block name; '' to put everything in the CSS.
	 * @param string                             $name  Part of the element, for the class.
	 * @param string                             $inner Selector inside the block.
	 * @return array<string,mixed>
	 */
	public function look( array $node, array $found, string $block, string $name = '', string $inner = '' ): array {
		$class                = self::class_of( $node, $name );
		list( $attrs, $rest ) = Kheroa_Core_Convert_Css::attributes( $found['|'] ?? array(), $block );
		// A flex or grid parent removes the margins of its blocks with a more specific rule.
		$twice = '' === $inner && preg_grep( '/^margin/', array_keys( $rest ) ) ? '.' . $class : '';
		$css   = array( Kheroa_Core_Convert_Css::rule( '.' . $class . $twice . $inner, $rest ) );
		unset( $found['|'] );
		$media = array();
		foreach ( $found as $key => $declarations ) {
			list( $device, $state ) = explode( '|', $key, 2 );

			$rule = Kheroa_Core_Convert_Css::rule( '.' . $class . $inner . $state, Kheroa_Core_Convert_Css::expand( $declarations ), true );
			if ( '' === $device ) {
				$css[] = $rule;
			} else {
				$media[ $device ] = ( $media[ $device ] ?? '' ) . $rule;
			}
		}
		foreach ( $this->devices() as $device ) {
			if ( ! empty( $media[ $device ] ) ) {
				$css[] = '@media ' . $this->media[ $device ] . '{' . $media[ $device ] . '}';
			}
		}
		$css = array_filter( $css );
		if ( $css ) {
			$this->css          = array_merge( $this->css, $css );
			$attrs['className'] = $class;
		}
		return $attrs;
	}

	/**
	 * Style a part of a block that has no settings of its own.
	 *
	 * @param array<string,mixed>                $node     Element.
	 * @param array<string,array<string,string>> $found    Look.
	 * @param string                             $selector Selector inside the element.
	 * @return bool Whether there was something to write.
	 */
	public function paint( array $node, array $found, string $selector ): bool {
		$done = false;
		foreach ( $found as $key => $css ) {
			list( $device, $state ) = explode( '|', $key, 2 );

			$rule = Kheroa_Core_Convert_Css::rule( '.' . self::class_of( $node ) . ' ' . $selector . $state, $css );
			$this->add_css( $rule, $device );
			$done = $done || '' !== $rule;
		}
		return $done;
	}

	/**
	 * Merge looks: a later one wins.
	 *
	 * @param array<string,array<string,string>> ...$looks Looks.
	 * @return array<string,array<string,string>>
	 */
	public static function join( array ...$looks ): array {
		$out = array();
		foreach ( $looks as $look ) {
			foreach ( $look as $key => $css ) {
				$out[ $key ] = array_merge( $out[ $key ] ?? array(), Kheroa_Core_Convert_Css::expand( $css ) );
			}
		}
		return $out;
	}

	/**
	 * Keep or remove some properties of a look.
	 *
	 * @param array<string,array<string,string>> $found   Look.
	 * @param string                             $pattern Regular expression of the properties.
	 * @param bool                               $keep    Keep them, or remove them.
	 * @return array<string,array<string,string>>
	 */
	public static function only( array $found, string $pattern, bool $keep = true ): array {
		foreach ( $found as $key => $css ) {
			$found[ $key ] = array_filter( $css, static fn( $property ) => $keep === ( 1 === preg_match( $pattern, $property ) ), ARRAY_FILTER_USE_KEY );
		}
		return array_filter( $found );
	}

	/**
	 * Add the class of the element, so its parts can be painted.
	 *
	 * @param array<string,mixed> $node  Element.
	 * @param array<string,mixed> $attrs Attributes.
	 * @return array<string,mixed>
	 */
	public static function own_class( array $node, array $attrs ): array {
		$attrs['className'] = self::classes( self::class_of( $node ) . ' ' . ( $attrs['className'] ?? '' ) );
		return $attrs;
	}

	/**
	 * Address that a block can link to.
	 *
	 * @param string $url    Address.
	 * @param bool   $window Whether it opens in another tab.
	 * @return array{url:string,target:string}
	 */
	public static function link( string $url, bool $window = false ): array {
		$url = trim( $url );
		$url = str_starts_with( $url, '#' ) ? $url : esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel', 'sms', 'whatsapp', 'skype' ) );
		return array(
			'url'    => $url,
			'target' => $window && '' !== $url ? '_blank' : '',
		);
	}

	/**
	 * Wrap text in a link.
	 *
	 * @param string                          $html Text.
	 * @param array{url:string,target:string} $link Link.
	 * @return string
	 */
	public static function anchor( string $html, array $link ): string {
		if ( '' === $link['url'] || '' === $html || str_contains( $html, '<a ' ) ) {
			return $html;
		}
		return '<a href="' . esc_url( $link['url'], array( 'http', 'https', 'mailto', 'tel', 'sms', 'whatsapp', 'skype' ) ) . '"' . ( '' !== $link['target'] ? ' target="_blank" rel="noreferrer noopener"' : '' ) . '>' . $html . '</a>';
	}

	/**
	 * Inline HTML that a heading or button label can hold.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function inline_html( string $html ): string {
		$look = array(
			'style' => true,
			'class' => true,
		);
		$html = wp_kses(
			str_replace( array( "\r", "\n" ), array( '', ' ' ), Kheroa_Core_Convert_Icons::inline( $html ) ),
			array(
				'a'      => array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
					'class'  => true,
				),
				'b'      => array(),
				'strong' => $look,
				'em'     => array(),
				'i'      => array( 'class' => true ),
				'br'     => array(),
				'span'   => $look,
				'mark'   => $look,
				'u'      => array(),
				's'      => array(),
				'sub'    => array(),
				'sup'    => array(),
				'small'  => array(),
				'code'   => array(),
			),
			array( 'http', 'https', 'mailto', 'tel' )
		);
		return trim( (string) preg_replace( '/<br\s*\/?>/i', '<br>', $html ) );
	}

	/**
	 * Image from the ID or the address that a builder saves.
	 *
	 * @param int|string $image ID or URL.
	 * @param string     $size  Size of the media library.
	 * @param string     $alt   Alternative text.
	 * @return array<string,mixed>|null
	 */
	public static function media( $image, string $size = 'full', string $alt = '' ): ?array {
		$url = '';
		$id  = 0;
		if ( is_numeric( $image ) ) {
			$id = 'attachment' === get_post_type( (int) $image ) ? (int) $image : 0;
		} else {
			$url = trim( (string) $image );
			$url = str_starts_with( $url, 'data:' ) ? '' : $url;
			$id  = '' !== $url ? attachment_url_to_postid( $url ) : 0;
		}
		if ( ! $id && '' === $url ) {
			return null;
		}
		$out = array(
			'id'  => $id,
			'url' => '' !== $url ? $url : (string) wp_get_attachment_url( $id ),
			'alt' => '' !== $alt ? $alt : ( $id ? trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) : '' ),
		);
		if ( $id && '' === $url && ! in_array( $size, array( '', 'full' ), true ) ) {
			$source = wp_get_attachment_image_src( $id, $size );
			if ( $source && ! empty( $source[3] ) ) {
				$out['url']  = (string) $source[0];
				$out['size'] = $size;
			}
		}
		return $out;
	}

	/**
	 * Heading, or paragraph for the tags that are not a heading.
	 *
	 * @param array<string,mixed>                $node  Element.
	 * @param string                             $html  Text.
	 * @param string                             $tag   h1 to h6, or another.
	 * @param array<string,array<string,string>> $found Look.
	 * @param string                             $name  Part of the element, for the class; '' puts the box on it.
	 * @param array<string,mixed>                $attrs Attributes.
	 * @return array<string,mixed>
	 */
	public function title( array $node, string $html, string $tag, array $found = array(), string $name = 'title', array $attrs = array() ): array {
		$level = preg_match( '/^h([1-6])$/i', $tag, $m ) ? (int) $m[1] : 0;
		$block = $level ? 'core/heading' : 'core/paragraph';
		if ( isset( $found['|']['background-color'] ) && ! preg_grep( '/^padding/', array_keys( $found['|'] + ( '' === $name ? $this->box_css( $node )['|'] ?? array() : array() ) ) ) ) {
			// WordPress gives padding to the texts with a background; the editors do not.
			$found['|'] += array_fill_keys( array( 'padding-top', 'padding-right', 'padding-bottom', 'padding-left' ), '0px' );
		}
		$attrs = '' === $name ? $this->box( $node, $block, $attrs, self::join( $this->box_css( $node ), $found ) ) : self::merge( $attrs, $this->look( $node, $found, $block, $name ) );
		$html  = self::inline_html( $html );
		return $level ? Kheroa_Core_Convert_Blocks::heading( $html, $level, $attrs ) : Kheroa_Core_Convert_Blocks::paragraph( $html, $attrs );
	}

	/**
	 * Blocks of a rich text, with its look around them.
	 *
	 * @param array<string,mixed>                $node  Element.
	 * @param string                             $html  Text.
	 * @param array<string,array<string,string>> $found Look.
	 * @param string                             $name  Part of the element, for the class; '' puts the box on it.
	 * @return array<int,array<string,mixed>>
	 */
	public function rich( array $node, string $html, array $found = array(), string $name = 'text' ): array {
		$html = trim( $html );
		if ( '' === $html ) {
			return array();
		}
		if ( ! preg_match( '/<(p|div|h[1-6]|ul|ol|table|blockquote|figure|pre|section|iframe)\b/i', $html ) ) {
			$html = wpautop( $html );
		}
		$blocks = Kheroa_Core_Convert_Html::to_blocks( $html, $this->report, $node['tag'] );
		$one    = 1 === count( $blocks ) ? $blocks[0] : null;
		$kind   = $one ? ( $one['blockName'] ?? '' ) : '';
		$block  = in_array( $kind, array( 'core/paragraph', 'core/heading' ), true ) ? $kind : 'core/group';
		$align  = $found['|']['text-align'] ?? '';
		if ( 'core/group' === $block ) {
			$blocks = self::aligned( $blocks, $align );
			unset( $found['|']['text-align'] );
			$found = array_filter( $found );
		}
		$attrs = '' === $name ? $this->box( $node, $block, array(), self::join( $this->box_css( $node ), $found ) ) : $this->look( $node, $found, $block, $name );
		if ( '' === $name && $blocks && ( ! $attrs || $one ) ) {
			// A margin written in the text replaces the gap: it has to carry it.
			$blocks[0] = self::lowered( $blocks[0], $attrs['style']['spacing']['margin']['top'] ?? ( $node['after'] ?? '' ) );
			$one       = $one ? $blocks[0] : null;
		}
		if ( ! $attrs && count( $blocks ) > 1 && (float) $this->context['gap'] < 8 ) {
			// Without a gap around, the paragraphs need a group with the one of the theme.
			$attrs = array( 'layout' => array( 'type' => 'default' ) );
		}
		if ( ! $attrs || ! $blocks ) {
			return $blocks;
		}
		if ( 'core/group' !== $block && preg_match( '#^<(p|h[1-6])[^>]*>(.*)</\1>$#s', trim( $one['innerHTML'] ), $m ) ) {
			$attrs = self::merge( $attrs, $one['attrs'] );
			$level = (int) ( $attrs['level'] ?? 2 );
			unset( $attrs['level'] );
			return array( 'core/heading' === $block ? Kheroa_Core_Convert_Blocks::heading( $m[2], $level, $attrs ) : Kheroa_Core_Convert_Blocks::paragraph( $m[2], $attrs ) );
		}
		return array( Kheroa_Core_Convert_Blocks::group( $blocks, $attrs + array( 'layout' => array( 'type' => 'default' ) ) ) );
	}

	/**
	 * Add the space before an element to the margin that its first text has of its own.
	 *
	 * @param array<string,mixed> $block Block.
	 * @param string              $space Space before the element.
	 * @return array<string,mixed>
	 */
	private static function lowered( array $block, string $space ): array {
		$own = $block['attrs']['style']['spacing']['margin']['top'] ?? '';
		if ( '' === $space || '' === $own || ! in_array( $block['blockName'], array( 'core/paragraph', 'core/heading' ), true ) || ! preg_match( '#^<(p|h[1-6])[^>]*>(.*)</\1>$#s', trim( $block['innerHTML'] ), $m ) ) {
			return $block;
		}
		$attrs = $block['attrs'];

		$attrs['style']['spacing']['margin']['top'] = Kheroa_Core_Convert_Css::sum( $space, is_numeric( $own ) ? $own . 'px' : $own );
		return 'core/paragraph' === $block['blockName'] ? Kheroa_Core_Convert_Blocks::paragraph( $m[2], $attrs ) : Kheroa_Core_Convert_Blocks::heading( $m[2], (int) ( $attrs['level'] ?? 2 ), array_diff_key( $attrs, array( 'level' => 1 ) ) );
	}

	/**
	 * Align the paragraphs and headings of a list of blocks that have no alignment.
	 *
	 * @param array<int,array<string,mixed>> $blocks Blocks.
	 * @param string                         $align  left, center or right.
	 * @return array<int,array<string,mixed>>
	 */
	private static function aligned( array $blocks, string $align ): array {
		if ( ! in_array( $align, array( 'center', 'right' ), true ) ) {
			return $blocks;
		}
		foreach ( $blocks as $i => $block ) {
			$own = $block['attrs'];
			if ( empty( $own['align'] ) && empty( $own['textAlign'] ) && in_array( $block['blockName'], array( 'core/paragraph', 'core/heading' ), true ) && preg_match( '#^<(p|h[1-6])[^>]*>(.*)</\1>$#s', trim( $block['innerHTML'] ), $m ) ) {
				$blocks[ $i ] = 'core/paragraph' === $block['blockName'] ? Kheroa_Core_Convert_Blocks::paragraph( $m[2], array( 'align' => $align ) + $own ) : Kheroa_Core_Convert_Blocks::heading( $m[2], (int) ( $own['level'] ?? 2 ), array( 'textAlign' => $align ) + array_diff_key( $own, array( 'level' => 1 ) ) );
			}
		}
		return $blocks;
	}

	/**
	 * One button.
	 *
	 * @param array<string,mixed>                $node     Element.
	 * @param string                             $text     Label.
	 * @param array{url:string,target:string}    $link     Link.
	 * @param array<string,array<string,string>> $found    Look.
	 * @param array<string,mixed>|null           $icon     Icon of the label.
	 * @param string                             $position before or after.
	 * @param string                             $name     Part of the element, for the class.
	 * @param array<string,mixed>                $attrs    Attributes: width….
	 * @return array<string,mixed>
	 */
	public function one_button( array $node, string $text, array $link, array $found = array(), ?array $icon = null, string $position = 'after', string $name = 'button', array $attrs = array() ): array {
		$attrs = self::merge( $attrs, $this->look( $node, $found, 'core/button', $name, ' .wp-block-button__link' ) );
		if ( $icon ) {
			$attrs['className'] = self::classes( ( $attrs['className'] ?? '' ) . ' ' . Kheroa_Core_Icons::icon_class( $icon, $position ) );
		}
		$text  = (string) preg_replace( '#</?a\b[^>]*>#', '', self::inline_html( $text ) );
		$block = Kheroa_Core_Convert_Blocks::button( $text, $link['url'], $link['target'], $attrs );
		if ( ! empty( $attrs['width'] ) ) {
			$block['innerHTML']    = str_replace( '<div class="wp-block-button', '<div class="wp-block-button has-custom-width wp-block-button__width-' . (int) $attrs['width'], $block['innerHTML'] );
			$block['innerContent'] = array( $block['innerHTML'] );
		}
		return $block;
	}

	/**
	 * Row of buttons.
	 *
	 * @param array<int,array<string,mixed>> $buttons Buttons.
	 * @param string                         $align   left, center or right.
	 * @param array<string,mixed>            $attrs   Attributes.
	 * @return array<string,mixed>
	 */
	public static function buttons( array $buttons, string $align = '', array $attrs = array() ): array {
		$align = self::side( $align );
		if ( 'left' !== $align ) {
			$attrs['layout'] = array(
				'type'           => 'flex',
				'justifyContent' => $align,
			);
		}
		return Kheroa_Core_Convert_Blocks::buttons( $buttons, $attrs );
	}

	/**
	 * Name that blocks give to an alignment.
	 *
	 * @param string $align Alignment, as any builder writes it.
	 * @return string left, center or right.
	 */
	public static function side( string $align ): string {
		return array(
			'center'   => 'center',
			'centered' => 'center',
			'middle'   => 'center',
			'right'    => 'right',
			'end'      => 'right',
			'flex-end' => 'right',
		)[ strtolower( trim( $align ) ) ] ?? 'left';
	}

	/**
	 * Icon block.
	 *
	 * @param array<string,mixed>                  $node  Element.
	 * @param array<string,mixed>|null             $icon  Drawing.
	 * @param array<string,array<string,string>>   $found Look: font-size is its size and color, its colour.
	 * @param string                               $align left, center or right.
	 * @param array{url:string,target:string}|null $link  Link.
	 * @param string                               $name  Part of the element, for the class.
	 * @return array<string,mixed>|null
	 */
	public function icon( array $node, ?array $icon, array $found = array(), string $align = '', ?array $link = null, string $name = 'icon' ): ?array {
		if ( ! $icon ) {
			return null;
		}
		$base = $found['|'] ?? array();
		$size = $base['font-size'] ?? '48px';
		$tint = isset( $base['color'] ) ? Kheroa_Core_Convert_Css::attributes( array( 'color' => $base['color'] ), 'kheroa-core/icon' )[0] : array();
		unset( $base['font-size'], $base['color'] );
		if ( preg_grep( '/^(padding|background|border)/', array_keys( $base ) ) ) {
			$base += array( 'box-sizing' => 'content-box' );
		}
		$found['|'] = $base;
		$block      = array(
			'set'     => $icon['set'],
			'name'    => $icon['name'],
			'viewBox' => $icon['viewBox'],
			'paths'   => $icon['paths'],
			'size'    => $size,
		) + ( ! empty( $icon['flip'] ) ? array( 'flip' => true ) : array() );
		if ( $link && '' !== $link['url'] ) {
			$block['url'] = $link['url'];
			if ( '' !== $link['target'] ) {
				$block['linkTarget'] = $link['target'];
			}
		}
		if ( 'left' !== self::side( $align ) ) {
			$block['justification'] = self::side( $align );
		}
		return Kheroa_Core_Convert_Blocks::make( 'kheroa-core/icon', $block + self::merge( $tint, $this->look( $node, array_filter( $found ), '', $name, ' svg' ) ) );
	}

	/**
	 * Icon from the name that a builder saves, with a note when it is unknown.
	 *
	 * @param array<string,mixed> $node Element.
	 * @param mixed               $name Classes of the icon, or its data.
	 * @return array<string,mixed>|null
	 */
	public function drawing( array $node, $name ): ?array {
		if ( ! $name || in_array( $name, array( 'none', 'empty' ), true ) ) {
			return null;
		}
		$icon = Kheroa_Core_Convert_Icons::resolve( $name );
		if ( ! $icon ) {
			$this->report->note( $node['tag'], 'icon-not-found', is_string( $name ) ? $name : '' );
		}
		return $icon;
	}

	/**
	 * Image block.
	 *
	 * @param array<string,mixed>                $node  Element.
	 * @param array<string,mixed>                $image Image, with its link, alignment and caption.
	 * @param array<string,array<string,string>> $found Look of the picture: border, shadow, width….
	 * @param string                             $name  Part of the element, for the class; '' puts the box around it.
	 * @return array<string,mixed>
	 */
	public function picture( array $node, array $image, array $found = array(), string $name = 'image' ): array {
		foreach ( array( 'width', 'height' ) as $side ) {
			$value = $found['|'][ $side ] ?? '';
			if ( self::is_length( $value ) && ( 'width' === $side || ! isset( $found['|']['width'] ) ) ) {
				$image[ $side ] = $value;
				unset( $found['|'][ $side ] );
			}
		}
		$attrs = $this->look( $node, array_filter( $found ), 'core/image', '' !== $name ? $name : 'img', ' img' );
		// Colours have no place in an image block.
		$class = $attrs['className'] ?? '';
		if ( '' === $name ) {
			$box             = $this->box( $node, '', array() );
			$class          .= ' ' . ( $box['className'] ?? '' );
			$image['anchor'] = $box['anchor'] ?? '';
		}
		return Kheroa_Core_Convert_Blocks::image(
			array_filter(
				array(
					'style'       => array_intersect_key(
						$attrs['style'] ?? array(),
						array(
							'border' => 1,
							'shadow' => 1,
						)
					),
					'borderColor' => $attrs['borderColor'] ?? '',
					'className'   => self::classes( $class . ' ' . ( $image['className'] ?? '' ) ),
				)
			) + $image
		);
	}

	/**
	 * Gallery, as a grid or as a carousel.
	 *
	 * @param array<string,mixed>            $node     Element.
	 * @param array<int,array<string,mixed>> $images   Images.
	 * @param int                            $columns  Columns.
	 * @param bool                           $carousel Whether it slides.
	 * @param string                         $gap      Space between images.
	 * @return array<int,array<string,mixed>>
	 */
	public function gallery( array $node, array $images, int $columns = 3, bool $carousel = false, string $gap = '' ): array {
		if ( ! $images ) {
			return array();
		}
		$attrs = $this->box( $node, 'core/gallery', '' !== $gap ? array( 'style' => array( 'spacing' => array( 'blockGap' => $gap ) ) ) : array() );
		if ( $carousel ) {
			$attrs['className'] = trim( 'is-style-kheroa-carousel kheroa-carousel-nav ' . ( $attrs['className'] ?? '' ) );
		}
		return array( Kheroa_Core_Convert_Blocks::gallery( array_map( array( 'Kheroa_Core_Convert_Blocks', 'image' ), $images ), max( 1, min( 8, $columns ) ), $attrs ) );
	}

	/**
	 * Slides or cards that scroll sideways.
	 *
	 * @param array<string,mixed>            $node   Element.
	 * @param array<int,array<string,mixed>> $slides One block per slide.
	 * @param int                            $show   Slides in view.
	 * @param string                         $gap    Space between slides.
	 * @return array<int,array<string,mixed>>
	 */
	public function slider( array $node, array $slides, int $show = 1, string $gap = '0px' ): array {
		if ( ! $slides ) {
			return array();
		}
		if ( 1 === count( $slides ) && 1 === $show ) {
			$this->placed( $node );
			return array( Kheroa_Core_Convert_Blocks::group( $slides, $this->box( $node, 'core/group', array( 'layout' => array( 'type' => 'default' ) ) ) ) );
		}
		$class = self::class_of( $node, 'slider' );
		$show  = max( 1, $show );
		$width = 1 === $show ? '100%' : 'calc((100% - ' . ( $show - 1 ) . ' * ' . $gap . ') / ' . $show . ')';
		$this->add_css( '.' . $class . '{overflow-x:auto;scroll-snap-type:x mandatory;overscroll-behavior-x:contain;scrollbar-width:thin}.' . $class . '>*{flex:0 0 ' . $width . '!important;scroll-snap-align:start;box-sizing:border-box}' . ( $show > 1 ? '@media ' . $this->media['mobile'] . '{.' . $class . '>*{flex-basis:100%!important}}' : '' ) );
		$attrs              = $this->box(
			$node,
			'core/group',
			array(
				'metadata' => array( 'name' => __( 'Carousel', 'kheroa-core' ) ),
				'style'    => array( 'spacing' => array( 'blockGap' => $gap ) ),
				'layout'   => array(
					'type'              => 'flex',
					'flexWrap'          => 'nowrap',
					'verticalAlignment' => 'stretch',
				),
			)
		);
		$attrs['className'] = self::classes( $class . ' ' . ( $attrs['className'] ?? '' ) );
		return array( Kheroa_Core_Convert_Blocks::group( $slides, $attrs ) );
	}

	/**
	 * Section: a group with the content at a width.
	 *
	 * With an image and a colour over it, or with a video, it is a Cover block.
	 *
	 * @param array<string,mixed>                $node     Element.
	 * @param array<int,array<string,mixed>>     $children Blocks inside.
	 * @param array<string,array<string,string>> $found    Box.
	 * @param array<string,mixed>                $options  width (of the content), gap, tag, layout, video, overlay
	 *                                                     (colour or gradient over the image) and shapes (blocks of
	 *                                                     shape dividers: top and bottom).
	 * @return array<int,array<string,mixed>>
	 */
	public function section( array $node, array $children, array $found, array $options = array() ): array {
		$width  = (string) ( $options['width'] ?? '' );
		$layout = $options['layout'] ?? ( '' !== $width ? array(
			'type'        => 'constrained',
			'contentSize' => $width,
			'wideSize'    => $width,
		) : array( 'type' => 'default' ) );
		$attrs  = array(
			'style'  => array( 'spacing' => array( 'blockGap' => $options['gap'] ?? '0px' ) ),
			'layout' => $layout,
		);
		if ( ! empty( $options['tag'] ) && in_array( $options['tag'], array( 'section', 'header', 'footer', 'main', 'article', 'aside', 'nav' ), true ) ) {
			$attrs = array( 'tagName' => $options['tag'] ) + $attrs;
		}
		$video    = (string) ( $options['video'] ?? '' );
		$overlay  = (string) ( $options['overlay'] ?? '' );
		$image    = preg_match( '/^url\(\s*["\']?([^"\')]+)["\']?\s*\)$/', $found['|']['background-image'] ?? '', $m ) ? $m[1] : '';
		$covered  = '' !== $video || ( '' !== $image && '' !== $overlay );
		$shapes   = (array) ( $options['shapes'] ?? array() );
		$children = array_merge( $shapes['top'] ?? array(), $children, $shapes['bottom'] ?? array() );
		if ( $shapes ) {
			$found['|'] = ( $found['|'] ?? array() ) + array( 'position' => 'relative' );
			// On the edges of the section whatever its padding, and under the content, as in the editors.
			$class   = '.' . self::class_of( $node ) . ( $covered ? '>.wp-block-cover__inner-container' : '' );
			$divider = '>.wp-block-kheroa-core-shape-divider';
			if ( $covered ) {
				$this->add_css( $class . '{position:static}' );
			}
			$this->add_css( $class . $divider . '{position:absolute;left:0;right:0;width:auto;max-width:none!important;margin:0!important}' . $class . $divider . '.is-top{top:0}' . $class . $divider . ':not(.is-top){bottom:0}' . $class . '>:not(.wp-block-kheroa-core-shape-divider){position:relative;z-index:1}' );
		}
		if ( ! $covered ) {
			if ( '' !== $overlay ) {
				$found['|'] = Kheroa_Core_Convert_Css::veil( $found['|'] ?? array(), $overlay );
			}
			return array( Kheroa_Core_Convert_Blocks::group( $children, $this->box( $node, 'core/group', $attrs, $found ) ) );
		}
		$cover = array(
			'url'      => esc_url_raw( '' !== $video ? $video : $image ),
			'video'    => '' !== $video,
			'color'    => Kheroa_Core_Convert_Css::hex( Kheroa_Core_Convert_Css::color( $overlay ) ),
			'gradient' => str_contains( $overlay, 'gradient(' ) ? $overlay : '',
			'position' => (string) ( $found['|']['background-position'] ?? '' ),
		);
		$found = self::only( $found, '/^background-(image|position|size|repeat|attachment)$/', false );
		$tall  = (string) ( $found['|']['min-height'] ?? '' );
		if ( preg_match( '/^[\d.]+(px|vh|vw|em|rem|svh|dvh)$/', $tall ) ) {
			// The cover has its own attribute for it, which always writes a height in the block.
			unset( $found['|']['min-height'] );
			$cover['height'] = $tall;
		} elseif ( '' !== $tall ) {
			$found['|']['min-height'] = $tall . '!important';
		}
		return array( self::cover( $children, $this->box( $node, 'core/cover', $attrs, $found ), $cover ) );
	}

	/**
	 * Cover block.
	 *
	 * @param array<int,array<string,mixed>> $children Blocks inside.
	 * @param array<string,mixed>            $attrs    Attributes.
	 * @param array<string,mixed>            $cover    url, video, color, gradient, position and height.
	 * @return array<string,mixed>
	 */
	public static function cover( array $children, array $attrs, array $cover ): array {
		$id     = '' !== $cover['url'] ? attachment_url_to_postid( $cover['url'] ) : 0;
		$paint  = '';
		$dim    = '' !== $cover['color'] || '' !== $cover['gradient'] ? 100 : 0;
		$height = (string) ( $cover['height'] ?? $attrs['style']['dimensions']['minHeight'] ?? '1px' );
		$own    = array( 'url' => $cover['url'] ) + ( $id ? array( 'id' => $id ) : array() ) + ( $cover['video'] ? array( 'backgroundType' => 'video' ) : array() ) + array( 'dimRatio' => $dim );
		$over   = array( 'wp-block-cover__background' );
		unset( $attrs['style']['dimensions'] );
		if ( preg_match( '/^var\(--wp--preset--color--([a-z0-9-]+)\)$/', $cover['color'], $m ) ) {
			$own['overlayColor'] = $m[1];
			$over[]              = 'has-' . $m[1] . '-background-color';
		} elseif ( '' !== $cover['color'] ) {
			$own['customOverlayColor'] = $cover['color'];
			$paint                     = 'background-color:' . $cover['color'];
		}
		$over[] = 'has-background-dim-' . $dim;
		$over[] = 'has-background-dim';
		if ( '' !== $cover['gradient'] ) {
			$own['customGradient'] = $cover['gradient'];
			$over[]                = 'wp-block-cover__gradient-background';
			$over[]                = 'has-background-gradient';
			$paint                 = 'background:' . $cover['gradient'];
			unset( $own['customOverlayColor'], $own['overlayColor'] );
		}
		$own['isUserOverlayColor'] = true;

		list( $size, $unit )  = preg_match( '/^([\d.]+)(px|vh|vw|em|rem|svh|dvh)$/', $height, $m ) ? array( (float) $m[1], $m[2] ) : array( 1.0, 'px' );
		$own['minHeight']     = floor( $size ) === $size ? (int) $size : $size;
		$own['minHeightUnit'] = $unit;
		$height               = $own['minHeight'] . $unit;
		$own['isDark']        = false;
		$focal                = array_map(
			static fn( $v ) => array(
				'left'   => 0,
				'top'    => 0,
				'center' => 0.5,
				'right'  => 1,
				'bottom' => 1,
			)[ $v ] ?? ( str_ends_with( $v, '%' ) ? min( 1, max( 0, round( (float) $v / 100, 2 ) ) ) : 0.5 ),
			array_pad( explode( ' ', $cover['position'] ), 2, 'center' )
		);
		// "top center" is also valid CSS.
		if ( preg_match( '/^(top|bottom)\b/', $cover['position'] ) ) {
			$focal = array_reverse( $focal );
		}
		$point = '';
		if ( '' !== $cover['position'] && array( 0.5, 0.5 ) !== array_map( 'floatval', $focal ) ) {
			$own['focalPoint'] = array(
				'x' => $focal[0],
				'y' => $focal[1],
			);
			$point             = ( 100 * $focal[0] ) . '% ' . ( 100 * $focal[1] ) . '%';
		}
		$attrs   = $own + $attrs;
		$tag     = $attrs['tagName'] ?? 'div';
		$support = Kheroa_Core_Convert_Blocks::support_attrs( $attrs, array( 'wp-block-cover', 'is-light' ) );
		$style   = 'min-height:' . $height;
		$support = str_contains( $support, ' style="' ) ? (string) preg_replace( '/ style="([^"]*)"/', ' style="$1;' . $style . '"', $support ) : $support . ' style="' . $style . '"';
		$place   = ( '' !== $point ? ' style="object-position:' . $point . '"' : '' ) . ' data-object-fit="cover"' . ( '' !== $point ? ' data-object-position="' . $point . '"' : '' );
		$media   = $cover['video']
			? '<video class="wp-block-cover__video-background intrinsic-ignore" autoplay muted loop playsinline src="' . esc_url( $cover['url'] ) . '"' . $place . '></video>'
			: '<img class="wp-block-cover__image-background' . ( $id ? ' wp-image-' . $id : '' ) . '" alt="" src="' . esc_url( $cover['url'] ) . '"' . $place . '/>';
		$layer   = '<span aria-hidden="true" class="' . esc_attr( implode( ' ', $over ) ) . '"' . ( '' !== $paint ? ' style="' . esc_attr( $paint ) . '"' : '' ) . '></span>';
		return Kheroa_Core_Convert_Blocks::make( 'core/cover', $attrs, $children, '<' . $tag . $support . '>' . $media . $layer . '<div class="wp-block-cover__inner-container">', '</div></' . $tag . '>' );
	}

	/**
	 * Row of columns.
	 *
	 * @param array<string,mixed>                $node    Row.
	 * @param array<int,array<string,mixed>>     $columns One per column: node, blocks, found (its box) and width
	 *                                                    (device → percentage).
	 * @param array<string,mixed>                $options gap (between columns), row (between rows when they wrap),
	 *                                                    valign (top, center or bottom), equal (columns as tall as
	 *                                                    the row) and stack (device from which they go one below
	 *                                                    another; '' never).
	 * @param array<string,array<string,string>> $found   Box of the row.
	 * @return array<int,array<string,mixed>>
	 */
	public function columns( array $node, array $columns, array $options = array(), ?array $found = null ): array {
		if ( ! $columns ) {
			$this->placed( $node );
			return array();
		}
		$gap    = (string) ( $options['gap'] ?? '30px' );
		$row    = (string) ( $options['row'] ?? $gap );
		$stack  = $options['stack'] ?? 'mobile';
		$valign = (string) ( $options['valign'] ?? '' );
		$valign = in_array( $valign, array( 'top', 'center', 'bottom' ), true ) ? $valign : '';
		$class  = self::class_of( $node, 'row' );
		$blocks = array();
		$widths = array();
		$padded = false;
		foreach ( array_values( $columns ) as $i => $column ) {
			$own = isset( $column['node'] ) ? $this->box( $column['node'], 'core/column', array(), $column['found'] ?? null ) : array();
			foreach ( (array) ( $column['width'] ?? array() ) as $device => $width ) {
				$widths[ $device ][ $i ] = (string) $width;
			}
			$width    = (string) ( $column['width'][''] ?? '' );
			$own      = ( '' !== $width ? array( 'width' => $width ) : array() ) + $own;
			$padded   = $padded || preg_grep( '/^(padding|border)/', array_keys( array_merge( ...array_values( $column['found'] ?? array() ) ) ) );
			$blocks[] = Kheroa_Core_Convert_Blocks::column( $column['blocks'], self::merge( array( 'style' => array( 'spacing' => array( 'blockGap' => $column['gap'] ?? '0px' ) ) ), $own, '' !== $valign ? array( 'verticalAlignment' => $valign ) : array() ) );
		}
		$total = 0.0;
		foreach ( $widths[''] ?? array() as $width ) {
			$total += (float) $width;
		}
		$count = count( $columns );
		// WordPress adds the padding of a column to its width, and gives more room to the one with more padding.
		$css = $padded ? '.wp-block-columns.' . $class . '.' . $class . '>.wp-block-column{box-sizing:border-box' . ( $total > 0 ? '' : ';flex-basis:calc((100% - ' . $gap . ' * ' . ( $count - 1 ) . ') / ' . $count . ')' ) . '}' : '';
		// Gaps are added to the percentages of the block: more than a full row wraps.
		if ( $total > 100.9 ) {
			$css .= '.' . $class . '.' . $class . '.' . $class . '{flex-wrap:wrap!important}';
			foreach ( $widths[''] as $i => $width ) {
				$css .= '.' . $class . '>.wp-block-column:nth-child(' . ( $i + 1 ) . '){flex-grow:0;flex-basis:calc(' . $width . ' - ' . $gap . ' * ' . round( 1 - (float) $width / 100, 4 ) . ')!important}';
			}
		} elseif ( $total > 0 && $total < 99 && count( $widths[''] ) === $count ) {
			$css .= '.' . $class . '>.wp-block-column{flex-grow:0}';
		}
		$this->add_css( $css );
		foreach ( $this->devices() as $device ) {
			$rules = '';
			foreach ( $widths[ $device ] ?? array() as $i => $width ) {
				$percent = (float) $width;
				$rules  .= '.' . $class . '>.wp-block-column:nth-child(' . ( $i + 1 ) . '){flex-grow:0!important;flex-basis:' . ( $percent >= 99.9 ? '100%' : 'calc(' . $width . ' - ' . $gap . ' * ' . round( 1 - $percent / 100, 4 ) . ')' ) . '!important}';
			}
			if ( '' === $rules && $device === $stack ) {
				$rules = '.' . $class . '>.wp-block-column:nth-child(n){flex-basis:100%!important}';
			}
			$this->add_css( '' !== $rules ? '.' . $class . '.' . $class . '.' . $class . '{flex-wrap:wrap!important}' . $rules : '', $device );
			$css .= $rules;
		}
		$attrs = array(
			'style' => array(
				'spacing' => array(
					'blockGap' => $gap === $row ? $gap : array(
						'top'  => $row,
						'left' => $gap,
					),
				),
			),
		);
		if ( '' !== $css ) {
			$attrs['className'] = $class;
		}
		// WordPress stacks them from 781 pixels: an editor that does it later has its own rule, written above.
		$late = 'mobile' === $stack && preg_match( '/max-width:\s*(\d+)px/', $this->media['mobile'] ?? '', $point ) && (int) $point[1] < 700;
		if ( '' === $stack || $late ) {
			$attrs['isStackedOnMobile'] = false;
		}
		if ( '' !== $valign ) {
			$attrs['verticalAlignment'] = $valign;
		}
		return array( Kheroa_Core_Convert_Blocks::columns( $blocks, $this->box( $node, 'core/columns', $attrs, $found ) ) );
	}

	/**
	 * Shape divider.
	 *
	 * @param string $shape    One of the shapes of the block.
	 * @param string $position top or bottom.
	 * @param string $height   Height.
	 * @param string $color    Colour.
	 * @param bool   $flip     Mirrored.
	 * @param int    $repeat   Times it repeats.
	 * @return array<string,mixed>
	 */
	public static function shape( string $shape, string $position, string $height, string $color, bool $flip = false, int $repeat = 1 ): array {
		return Kheroa_Core_Convert_Blocks::make(
			'kheroa-core/shape-divider',
			array_filter(
				array(
					'shape'    => $shape,
					'position' => $position,
					'height'   => $height,
					'color'    => $color,
					'flip'     => $flip,
					'repeat'   => max( 1, $repeat ),
				)
			)
		);
	}

	/**
	 * Picture or icon next to some texts, or above them.
	 *
	 * @param array<string,mixed>            $node     Element.
	 * @param array<string,mixed>|null       $media    Icon or image block.
	 * @param array<int,array<string,mixed>> $texts    Blocks.
	 * @param string                         $position top, left or right.
	 * @param string                         $gap      Space between both.
	 * @param string                         $valign   top, center or bottom.
	 * @param string                         $width    Width of the media next to the texts.
	 * @return array<int,array<string,mixed>>
	 */
	public function media_box( array $node, ?array $media, array $texts, string $position = 'top', string $gap = '20px', string $valign = 'top', string $width = '' ): array {
		$texts  = array_values( array_filter( $texts ) );
		$layout = array( 'type' => 'default' );
		if ( ! $media || ! $texts || ! in_array( $position, array( 'left', 'right' ), true ) ) {
			$blocks = array_merge( $media ? array( $media ) : array(), $texts );
			return $blocks ? array(
				Kheroa_Core_Convert_Blocks::group(
					$blocks,
					$this->box(
						$node,
						'core/group',
						array(
							'style'  => array( 'spacing' => array( 'blockGap' => '10px' ) ),
							'layout' => $layout,
						)
					)
				),
			) : array();
		}
		$text  = Kheroa_Core_Convert_Blocks::group(
			$texts,
			array(
				'style'  => array(
					'spacing' => array( 'blockGap' => '10px' ),
					'layout'  => array( 'selfStretch' => 'fill' ),
				),
				'layout' => $layout,
			)
		);
		$media = '' !== $width ? Kheroa_Core_Convert_Blocks::group(
			array( $media ),
			array(
				'style'  => array(
					'layout' => array(
						'selfStretch' => 'fixed',
						'flexSize'    => $width,
					),
				),
				'layout' => $layout,
			)
		) : $media;
		return array(
			Kheroa_Core_Convert_Blocks::group(
				'left' === $position ? array( $media, $text ) : array( $text, $media ),
				$this->box(
					$node,
					'core/group',
					array(
						'style'  => array( 'spacing' => array( 'blockGap' => $gap ) ),
						'layout' => array(
							'type'              => 'flex',
							'flexWrap'          => 'nowrap',
							'verticalAlignment' => $valign,
						),
					)
				)
			),
		);
	}

	/**
	 * List with an icon before each item.
	 *
	 * @param array<string,mixed>                $node  Element.
	 * @param array<int,array<string,mixed>>     $items html and icon of each one.
	 * @param array<string,array<string,string>> $found Look of the text.
	 * @param array<string,string>               $look  size and color of the icons and gap between items.
	 * @return array<int,array<string,mixed>>
	 */
	public function icon_list( array $node, array $items, array $found = array(), array $look = array() ): array {
		$list  = array();
		$icons = false;
		foreach ( $items as $item ) {
			$parts  = ! empty( $item['icon'] ) ? explode( ' ', Kheroa_Core_Icons::icon_class( $item['icon'], 'before' ) ) : array( '' );
			$icons  = $icons || ! empty( $item['icon'] );
			$list[] = array(
				'html'      => self::inline_html( (string) $item['html'] ),
				'children'  => array(),
				'className' => (string) end( $parts ),
			);
		}
		if ( ! $list ) {
			return array();
		}
		$attrs = $this->box( $node, 'core/list', $this->look( $node, $found, 'core/list', 'text', ' > li' ) );
		if ( $icons ) {
			$class = self::class_of( $node, 'list' );
			$size  = $look['size'] ?? '1em';
			$this->add_css( '.' . $class . '{list-style:none;padding-inline-start:0;display:flex;flex-direction:column;gap:' . ( $look['gap'] ?? '8px' ) . '}.' . $class . '>li{margin:0;gap:10px}.' . $class . '.has-kheroa-icon>li::before{transform:none;inline-size:' . $size . ';block-size:' . $size . ( ! empty( $look['color'] ) ? ';background:' . $look['color'] : '' ) . '}' );
			$attrs['className'] = self::classes( 'has-kheroa-icon ' . $class . ' ' . ( $attrs['className'] ?? '' ) );
		}
		return array( Kheroa_Core_Convert_Blocks::list_block( $list, false, $attrs ) );
	}

	/**
	 * Accordion or toggles.
	 *
	 * @param array<string,mixed>                              $node   Element.
	 * @param array<int,array<string,mixed>>                   $items  title, blocks and open of each one.
	 * @param bool                                             $single Whether opening one closes the others.
	 * @param array<string,array<string,array<string,string>>> $looks  title, open (title of an open one), item and body.
	 * @param string                                           $gap    Space between items.
	 * @return array<int,array<string,mixed>>
	 */
	public function accordion( array $node, array $items, bool $single = true, array $looks = array(), string $gap = '10px' ): array {
		$blocks = array();
		foreach ( $items as $item ) {
			$blocks[] = Kheroa_Core_Convert_Blocks::details( self::inline_html( (string) $item['title'] ), $item['blocks'] ? $item['blocks'] : array( Kheroa_Core_Convert_Blocks::paragraph( '' ) ), ! empty( $item['open'] ), $single && count( $items ) > 1 ? 'kheroa-' . $node['id'] : '' );
		}
		if ( ! $blocks ) {
			return array();
		}
		$this->paint( $node, $looks['item'] ?? array(), '.wp-block-details' );
		$this->paint( $node, $looks['title'] ?? array(), '.wp-block-details > summary' );
		$this->paint( $node, $looks['open'] ?? array(), '.wp-block-details[open] > summary' );
		$this->paint( $node, $looks['body'] ?? array(), '.wp-block-details > :not(summary)' );
		$attrs = $this->box(
			$node,
			'core/group',
			array(
				'style'  => array( 'spacing' => array( 'blockGap' => $gap ) ),
				'layout' => array( 'type' => 'default' ),
			)
		);
		return array( Kheroa_Core_Convert_Blocks::group( $blocks, self::own_class( $node, $attrs ) ) );
	}

	/**
	 * Tabs.
	 *
	 * @param array<string,mixed>                              $node     Element.
	 * @param array<int,array<string,mixed>>                   $items    title and blocks of each one.
	 * @param bool                                             $vertical Titles on one side.
	 * @param array<string,array<string,array<string,string>>> $looks    title, open (current title) and body.
	 * @return array<int,array<string,mixed>>
	 */
	public function tabs( array $node, array $items, bool $vertical = false, array $looks = array() ): array {
		$tabs = array();
		foreach ( $items as $item ) {
			$tabs[] = Kheroa_Core_Convert_Blocks::make( 'kheroa-core/tab', array( 'title' => wp_strip_all_tags( (string) $item['title'] ) ), $item['blocks'] );
		}
		if ( ! $tabs ) {
			return array();
		}
		$this->paint( $node, $looks['title'] ?? array(), '> .kheroa-tabs__list > .kheroa-tabs__tab' );
		$this->paint( $node, $looks['open'] ?? array(), '> .kheroa-tabs__list > .kheroa-tabs__tab[aria-selected="true"]' );
		$this->paint( $node, $looks['body'] ?? array(), '> .wp-block-kheroa-core-tab' );
		return array( Kheroa_Core_Convert_Blocks::make( 'kheroa-core/tabs', ( $vertical ? array( 'vertical' => true ) : array() ) + self::own_class( $node, $this->box( $node, 'kheroa-core/tabs' ) ), $tabs ) );
	}

	/**
	 * Animated number.
	 *
	 * @param array<string,mixed>                              $node  Element.
	 * @param array<string,mixed>                              $attrs value, unit, unitPosition, delimiter, label, shape….
	 * @param array<string,array<string,array<string,string>>> $looks number and label.
	 * @return array<int,array<string,mixed>>
	 */
	public function counter( array $node, array $attrs, array $looks = array() ): array {
		$attrs['value'] = (string) preg_replace( '/[^\d.\-]/', '', str_replace( ',', '.', (string) ( $attrs['value'] ?? '0' ) ) );
		$attrs['value'] = is_numeric( $attrs['value'] ) ? $attrs['value'] : '0';
		$attrs['label'] = self::inline_html( (string) ( $attrs['label'] ?? '' ) );
		// Some editors only say that there is a separator, others give its name.
		$attrs['delimiter'] = array( 'yes' => ',', 'space' => ' ' )[ $attrs['delimiter'] ?? '' ] ?? $attrs['delimiter'] ?? ''; // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		$this->paint( $node, $looks['number'] ?? array(), '.kheroa-counter__number' );
		$this->paint( $node, $looks['label'] ?? array(), '.kheroa-counter__label' );
		return array( Kheroa_Core_Convert_Blocks::make( 'kheroa-core/counter', array_filter( $attrs, static fn( $v ) => '' !== $v ) + self::own_class( $node, $this->box( $node, 'kheroa-core/counter' ) ) ) );
	}

	/**
	 * Progress bar.
	 *
	 * @param array<string,mixed>                              $node  Element.
	 * @param string                                           $value Percentage.
	 * @param string                                           $label Text.
	 * @param array<string,mixed>                              $attrs showValue, filledColor, unfilledColor, striped….
	 * @param array<string,array<string,array<string,string>>> $looks label and bar.
	 * @param string                                           $name  Part of the element, for several bars; '' puts the box on it.
	 * @return array<string,mixed>
	 */
	public function progress( array $node, string $value, string $label, array $attrs = array(), array $looks = array(), string $name = '' ): array {
		$this->paint( $node, $looks['label'] ?? array(), '.kheroa-progress__head' );
		$this->paint( $node, $looks['bar'] ?? array(), '.kheroa-progress__bar' );
		return Kheroa_Core_Convert_Blocks::make(
			'kheroa-core/progress',
			array(
				'value' => (string) (float) $value,
				'label' => self::inline_html( $label ),
			) + array_filter( $attrs, static fn( $v ) => '' !== $v ) + ( '' === $name ? self::own_class( $node, $this->box( $node, 'kheroa-core/progress' ) ) : array() )
		);
	}

	/**
	 * Countdown.
	 *
	 * @param array<string,mixed>                              $node  Element.
	 * @param string                                           $end   Date and time.
	 * @param string                                           $title Heading.
	 * @param array<string,array<string,array<string,string>>> $looks box, number and label.
	 * @return array<int,array<string,mixed>>
	 */
	public function countdown( array $node, string $end, string $title = '', array $looks = array() ): array {
		$time = strtotime( $end );
		if ( ! $time ) {
			$this->mark( $node, 'approximated', 'countdown-without-date' );
		}
		$this->paint( $node, $looks['box'] ?? array(), '.kheroa-countdown__unit' );
		$this->paint( $node, $looks['number'] ?? array(), '.kheroa-countdown__value' );
		$this->paint( $node, $looks['label'] ?? array(), '.kheroa-countdown__label' );
		return array( Kheroa_Core_Convert_Blocks::make( 'kheroa-core/countdown', array_filter( array( 'end' => $time ? gmdate( 'Y-m-d H:i', $time ) : '', 'heading' => self::inline_html( $title ) ) ) + self::own_class( $node, $this->box( $node, 'kheroa-core/countdown' ) ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
	}

	/**
	 * Video: embedded or from the media library.
	 *
	 * @param array<string,mixed> $node    Element.
	 * @param string              $url     Address or embed code.
	 * @param array<string,mixed> $options ratio, poster, autoplay, loop, muted and controls.
	 * @return array<int,array<string,mixed>>
	 */
	public function video( array $node, string $url, array $options = array() ): array {
		$url = preg_match( '/<iframe[^>]+src=["\']([^"\']+)/i', $url, $m ) ? html_entity_decode( $m[1] ) : trim( $url );
		$url = str_starts_with( $url, '//' ) ? 'https:' . $url : $url;
		if ( '' === $url ) {
			$this->placed( $node );
			return array();
		}
		$provider = '';
		foreach ( array(
			'youtu'       => 'youtube',
			'vimeo'       => 'vimeo',
			'dailymotion' => 'dailymotion',
			'videopress'  => 'videopress',
		) as $part => $name ) {
			$provider = str_contains( (string) wp_parse_url( $url, PHP_URL_HOST ), $part ) ? $name : $provider;
		}
		if ( preg_match( '#(?:youtube(?:-nocookie)?\.com/embed/)([\w-]{6,})#', $url, $m ) ) {
			$url = 'https://www.youtube.com/watch?v=' . $m[1];
		} elseif ( preg_match( '#player\.vimeo\.com/video/(\d+)#', $url, $m ) ) {
			$url = 'https://vimeo.com/' . $m[1];
		}
		if ( '' !== $provider ) {
			foreach ( array( 'poster', 'autoplay', 'loop', 'muted' ) as $option ) {
				if ( ! empty( $options[ $option ] ) ) {
					$this->report->note( $node['tag'], 'embed-option-dropped', $option );
				}
			}
			return array( self::embed( $url, $provider, $this->box( $node, 'core/embed' ), (string) ( $options['ratio'] ?? '16-9' ) ) );
		}
		if ( ! preg_match( '/\.(mp4|m4v|webm|ogv|mov)(\?|$)/i', $url ) ) {
			return array( Kheroa_Core_Convert_Blocks::html( '<iframe src="' . esc_url( $url ) . '" loading="lazy" allowfullscreen style="display:block;width:100%;aspect-ratio:16/9;border:0"></iframe>' ) );
		}
		$box   = $this->box( $node, 'core/video' );
		$id    = attachment_url_to_postid( $url );
		$attrs = ( $id ? array( 'id' => $id ) : array() ) + $box;
		$html  = '<video' . ( ! empty( $options['autoplay'] ) ? ' autoplay' : '' ) . ( $options['controls'] ?? true ? ' controls' : '' ) . ( ! empty( $options['loop'] ) ? ' loop' : '' ) . ( ! empty( $options['muted'] ) ? ' muted' : '' ) . ( ! empty( $options['poster'] ) ? ' poster="' . esc_url( (string) $options['poster'] ) . '"' : '' ) . ' src="' . esc_url( $url ) . '"' . ( ! empty( $options['autoplay'] ) ? ' playsinline' : '' ) . '></video>';
		return array( Kheroa_Core_Convert_Blocks::make( 'core/video', $attrs, array(), '<figure' . Kheroa_Core_Convert_Blocks::support_attrs( $attrs, array( 'wp-block-video' ) ) . '>' . $html . '</figure>' ) );
	}

	/**
	 * Embed block.
	 *
	 * @param string              $url      Address.
	 * @param string              $provider Name of the provider.
	 * @param array<string,mixed> $attrs    Attributes.
	 * @param string              $ratio    16-9, 4-3….
	 * @return array<string,mixed>
	 */
	public static function embed( string $url, string $provider, array $attrs = array(), string $ratio = '16-9' ): array {
		$ratio   = in_array( $ratio, array( '21-9', '18-9', '16-9', '4-3', '1-1', '9-16', '1-2' ), true ) ? $ratio : '16-9';
		$video   = ! in_array( $provider, array( 'soundcloud', 'spotify', 'twitter' ), true );
		$own     = trim( ( $video ? 'wp-embed-aspect-' . $ratio . ' wp-has-aspect-ratio ' : '' ) . ( $attrs['className'] ?? '' ) );
		$attrs   = array(
			'url'              => $url,
			'type'             => $video ? 'video' : 'rich',
			'providerNameSlug' => $provider,
			'responsive'       => true,
		) + ( '' !== $own ? array( 'className' => $own ) : array() ) + $attrs;
		$classes = array( 'wp-block-embed', 'is-type-' . $attrs['type'], 'is-provider-' . $provider, 'wp-block-embed-' . $provider );
		return Kheroa_Core_Convert_Blocks::make( 'core/embed', $attrs, array(), '<figure' . Kheroa_Core_Convert_Blocks::support_attrs( $attrs, $classes ) . '><div class="wp-block-embed__wrapper">' . "\n" . esc_url( $url ) . "\n" . '</div></figure>' );
	}

	/**
	 * Audio file.
	 *
	 * @param array<string,mixed> $node Element.
	 * @param string              $url  Address.
	 * @return array<int,array<string,mixed>>
	 */
	public function audio( array $node, string $url ): array {
		if ( str_contains( $url, 'soundcloud.com' ) ) {
			return array( self::embed( $url, 'soundcloud', $this->box( $node, 'core/embed' ) ) );
		}
		$id    = attachment_url_to_postid( $url );
		$attrs = ( $id ? array( 'id' => $id ) : array() ) + $this->box( $node, 'core/audio' );
		return '' !== $url ? array( Kheroa_Core_Convert_Blocks::make( 'core/audio', $attrs, array(), '<figure' . Kheroa_Core_Convert_Blocks::support_attrs( $attrs, array( 'wp-block-audio' ) ) . '><audio controls src="' . esc_url( $url ) . '"></audio></figure>' ) ) : array();
	}

	/**
	 * Google map without an API key.
	 *
	 * @param string $address Address or coordinates.
	 * @param int    $zoom    Zoom.
	 * @param string $height  Height.
	 * @return array<int,array<string,mixed>>
	 */
	public static function map( string $address, int $zoom = 14, string $height = '400px' ): array {
		$address = trim( wp_strip_all_tags( $address ) );
		if ( '' === $address ) {
			return array();
		}
		$url = 'https://maps.google.com/maps?q=' . rawurlencode( $address ) . '&t=m&z=' . ( $zoom > 0 ? $zoom : 14 ) . '&output=embed&iwloc=near';
		return array( Kheroa_Core_Convert_Blocks::html( '<iframe loading="lazy" src="' . esc_url( $url ) . '" title="' . esc_attr( $address ) . '" style="display:block;width:100%;height:' . esc_attr( $height ) . ';border:0"></iframe>' ) );
	}

	/**
	 * Separator with a width, a thickness and a colour.
	 *
	 * @param array<string,mixed>  $node  Element.
	 * @param array<string,string> $look  width, height, color, style and align.
	 * @return array<string,mixed>
	 */
	public function divider( array $node, array $look = array() ): array {
		$align      = self::side( $look['align'] ?? 'center' );
		$found      = $this->box_css( $node );
		$line       = array(
			'border'       => '0',
			'border-top'   => ( $look['height'] ?? '1px' ) . ' ' . ( $look['style'] ?? 'solid' ) . ' ' . ( $look['color'] ?? 'currentColor' ),
			'background'   => 'none',
			'height'       => '0',
			'max-width'    => '100%',
			'width'        => $look['width'] ?? '100%',
			'opacity'      => '1',
			'margin-left'  => 'left' === $align ? '0' : 'auto',
			'margin-right' => 'right' === $align ? '0' : 'auto',
		);
		$found['|'] = array_merge( Kheroa_Core_Convert_Css::expand( $found['|'] ?? array() ), $line );
		$attrs      = $this->box( $node, '', array(), $found );
		return Kheroa_Core_Convert_Blocks::separator( $attrs );
	}

	/**
	 * Social icons.
	 *
	 * @param array<string,mixed>  $node  Element.
	 * @param array<string,string> $links Network → address.
	 * @param array<string,mixed>  $attrs size, colours and layout of the block.
	 * @param bool                 $tab   Open in another tab.
	 * @return array<int,array<string,mixed>>
	 */
	public function social( array $node, array $links, array $attrs = array(), bool $tab = true ): array {
		$known  = array( 'amazon', 'bandcamp', 'behance', 'bluesky', 'codepen', 'discord', 'dribbble', 'dropbox', 'etsy', 'facebook', 'fivehundredpx', 'flickr', 'foursquare', 'github', 'goodreads', 'google', 'instagram', 'linkedin', 'mail', 'mastodon', 'medium', 'patreon', 'pinterest', 'pocket', 'reddit', 'skype', 'snapchat', 'soundcloud', 'spotify', 'telegram', 'threads', 'tiktok', 'tumblr', 'twitch', 'twitter', 'vimeo', 'vk', 'whatsapp', 'x', 'yelp', 'youtube' );
		$rename = array(
			'email'       => 'mail',
			'envelope'    => 'mail',
			'google-plus' => 'google',
			'500px'       => 'fivehundredpx',
			'rss'         => 'feed',
			'vkontakte'   => 'vk',
			'x-twitter'   => 'x',
			'facebook-f'  => 'facebook',
			'linkedin-in' => 'linkedin',
		);
		$items  = array();
		foreach ( $links as $network => $url ) {
			$service = strtolower( trim( (string) $network ) );
			$service = $rename[ $service ] ?? $service;
			$link    = self::link( 'mail' === $service && is_email( $url ) ? 'mailto:' . $url : (string) $url );
			if ( '' === $link['url'] ) {
				continue;
			}
			$items[] = Kheroa_Core_Convert_Blocks::make(
				'core/social-link',
				array(
					'url'     => $link['url'],
					'service' => in_array( $service, $known, true ) || 'feed' === $service ? $service : 'chain',
				)
			);
		}
		if ( ! $items ) {
			$this->placed( $node );
			return array();
		}
		$attrs   = $this->box( $node, 'core/social-links', $attrs + ( $tab ? array( 'openInNewTab' => true ) : array() ) );
		$classes = array( 'wp-block-social-links' );
		if ( ! empty( $attrs['size'] ) ) {
			$classes[] = $attrs['size'];
		}
		foreach ( array(
			'iconColorValue'           => 'has-icon-color',
			'iconBackgroundColorValue' => 'has-icon-background-color',
		) as $name => $class ) {
			if ( ! empty( $attrs[ $name ] ) ) {
				$classes[] = $class;
			}
		}
		return array( Kheroa_Core_Convert_Blocks::make( 'core/social-links', $attrs, $items, '<ul' . Kheroa_Core_Convert_Blocks::support_attrs( $attrs, $classes ) . '>', '</ul>' ) );
	}

	/**
	 * Contact form.
	 *
	 * @param array<string,mixed>                              $node     Element.
	 * @param array<int,array<string,mixed>>                   $fields   One per field: type, name, label, placeholder,
	 *                                                                   required, options, value, rows… and width (%).
	 * @param array<string,string>                             $settings emailTo, subject, submitLabel, successMessage.
	 * @param array<string,array<string,array<string,string>>> $looks    field, label and button.
	 * @return array<int,array<string,mixed>>
	 */
	public function form( array $node, array $fields, array $settings = array(), array $looks = array() ): array {
		$rows  = array();
		$sum   = 0.0;
		$reply = '';
		foreach ( array_values( $fields ) as $i => $field ) {
			$width = (float) ( $field['width'] ?? 100 );
			$name  = sanitize_key( (string) ( $field['name'] ?? '' ) );
			$attrs = array_filter( array_diff_key( $field, array( 'width' => 1 ) ), static fn( $v ) => '' !== $v && false !== $v && null !== $v );

			$attrs['name']  = '' !== $name ? $name : 'field_' . ( $i + 1 );
			$attrs['label'] = trim( 'consent' === ( $field['type'] ?? '' ) ? self::inline_html( (string) ( $field['label'] ?? '' ) ) : wp_strip_all_tags( (string) ( $field['label'] ?? '' ) ) );
			if ( isset( $attrs['options'] ) && is_array( $attrs['options'] ) ) {
				$attrs['options'] = implode( "\n", array_map( static fn( $option ) => trim( wp_strip_all_tags( (string) $option ) ), $attrs['options'] ) );
			}
			$reply = '' === $reply && 'email' === ( $field['type'] ?? '' ) ? $attrs['name'] : $reply;
			$block = Kheroa_Core_Convert_Blocks::make( 'kheroa-core/form-field', $attrs );
			if ( ! $rows || $sum + $width > 101 ) {
				$rows[] = array();
				$sum    = 0.0;
			}
			$rows[ count( $rows ) - 1 ][] = array( $block, $width );

			$sum += $width;
		}
		$inner = array();
		foreach ( $rows as $row ) {
			$even    = 1 === count( array_unique( array_column( $row, 1 ) ) ) && array_sum( array_column( $row, 1 ) ) > 95;
			$inner[] = 1 === count( $row ) ? $row[0][0] : Kheroa_Core_Convert_Blocks::columns( array_map( static fn( $field ) => Kheroa_Core_Convert_Blocks::column( array( $field[0] ), $even ? array() : array( 'width' => $field[1] . '%' ) ), $row ) );
		}
		if ( ! $inner ) {
			$this->mark( $node, 'approximated', 'form-without-fields' );
		}
		$to = array_filter( array_map( 'trim', explode( ',', (string) ( $settings['emailTo'] ?? '' ) ) ), 'is_email' );

		$settings['emailTo']      = implode( ', ', $to );
		$settings['formId']       = $settings['formId'] ?? 'form-' . $node['id'];
		$settings['replyToField'] = $reply;
		$this->paint( $node, $looks['field'] ?? array(), ':is(input:not([type=checkbox],[type=radio],[type=submit]),textarea,select)' );
		$this->paint( $node, $looks['label'] ?? array(), 'label' );
		$this->paint( $node, $looks['button'] ?? array(), 'button[type=submit]' );
		return array( Kheroa_Core_Convert_Blocks::make( 'kheroa-core/form', array_filter( array_map( static fn( $v ) => is_bool( $v ) ? $v : wp_strip_all_tags( (string) $v ), $settings ), static fn( $v ) => '' !== $v && false !== $v ) + self::own_class( $node, $this->box( $node, 'kheroa-core/form' ) ), $inner ) );
	}

	/**
	 * Query with the values that the block expects.
	 *
	 * @param array<string,mixed> $query perPage, offset, postType, order, orderBy, exclude, terms (taxonomy → IDs), ids….
	 * @return array<string,mixed>
	 */
	public static function query( array $query ): array {
		$terms = array();
		foreach ( (array) ( $query['terms'] ?? array() ) as $taxonomy => $ids ) {
			$ids = array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
			if ( $ids && taxonomy_exists( $taxonomy ) ) {
				$terms[ $taxonomy ] = $ids;
			}
		}
		$order = strtolower( (string) ( $query['order'] ?? 'desc' ) );
		$by    = strtolower( (string) ( $query['orderBy'] ?? 'date' ) );
		$type  = (string) ( $query['postType'] ?? 'post' );
		return array(
			'perPage'  => (int) ( $query['perPage'] ?? 0 ) > 0 ? (int) $query['perPage'] : 6,
			'pages'    => 0,
			'offset'   => max( 0, (int) ( $query['offset'] ?? 0 ) ),
			'postType' => '' !== $type ? $type : 'post',
			'order'    => 'asc' === $order ? 'asc' : 'desc',
			'orderBy'  => in_array( $by, array( 'title', 'menu_order' ), true ) ? $by : 'date',
			'author'   => '',
			'search'   => '',
			'exclude'  => array_values( array_filter( array_map( 'intval', (array) ( $query['exclude'] ?? array() ) ) ) ),
			'sticky'   => ! empty( $query['ignoreSticky'] ) ? 'ignore' : '',
			'inherit'  => ! empty( $query['inherit'] ),
		) + ( $terms ? array( 'taxQuery' => $terms ) : array() );
	}

	/**
	 * Term IDs from what builders save: IDs, slugs or names separated by commas.
	 *
	 * @param mixed  $value    Terms.
	 * @param string $taxonomy Taxonomy.
	 * @return array<int,int>
	 */
	public static function terms( $value, string $taxonomy = 'category' ): array {
		$out = array();
		foreach ( is_array( $value ) ? $value : explode( ',', (string) $value ) as $term ) {
			$term = trim( (string) $term );
			if ( is_numeric( $term ) ) {
				$out[] = (int) $term;
			} elseif ( '' !== $term && 'all' !== $term && taxonomy_exists( $taxonomy ) ) {
				$found = get_term_by( 'slug', $term, $taxonomy );
				$found = $found ? $found : get_term_by( 'name', $term, $taxonomy );
				if ( $found ) {
					$out[] = (int) $found->term_id;
				}
			}
		}
		return array_values( array_filter( $out ) );
	}

	/**
	 * Card of a post inside a list.
	 *
	 * @param array<string,mixed>                              $node  Element.
	 * @param array<string,mixed>                              $show  image, title, date, author, terms (taxonomy),
	 *                                                                comments, excerpt (words) , content and more (text);
	 *                                                                tag of the title, ratio of the image, aside (width
	 *                                                                of an image next to the texts).
	 * @param array<string,array<string,array<string,string>>> $looks title, meta, text, more, image and card.
	 * @return array<int,array<string,mixed>>
	 */
	public function post_card( array $node, array $show, array $looks = array() ): array {
		$texts = array();
		$image = null;
		if ( ! empty( $show['image'] ) ) {
			$image = Kheroa_Core_Convert_Blocks::make( 'core/post-featured-image', array( 'isLink' => true ) + ( ! empty( $show['ratio'] ) ? array( 'aspectRatio' => $show['ratio'] ) : array() ) + $this->look( $node, $looks['image'] ?? array(), 'core/post-featured-image', 'photo' ) );
		}
		if ( ! empty( $show['title'] ) ) {
			$level   = preg_match( '/^h([1-6])$/', (string) ( $show['tag'] ?? 'h3' ), $m ) ? (int) $m[1] : 3;
			$texts[] = Kheroa_Core_Convert_Blocks::make(
				'core/post-title',
				( 2 !== $level ? array( 'level' => $level ) : array() ) + array( 'isLink' => true ) + $this->look( $node, $looks['title'] ?? array(), 'core/post-title', 'title' )
			);
		}
		$meta = $this->post_meta( $show );
		if ( $meta ) {
			$texts[] = Kheroa_Core_Convert_Blocks::group(
				$meta,
				self::merge(
					array(
						'style'  => array( 'spacing' => array( 'blockGap' => '0.75em' ) ),
						'layout' => array(
							'type'     => 'flex',
							'flexWrap' => 'wrap',
						),
					),
					$this->look( $node, $looks['meta'] ?? array(), 'core/group', 'meta' )
				)
			);
		}
		if ( ! empty( $show['content'] ) ) {
			$texts[] = Kheroa_Core_Convert_Blocks::make( 'core/post-content' );
		} elseif ( ! empty( $show['excerpt'] ) || ! empty( $show['more'] ) ) {
			$words   = (int) ( $show['excerpt'] ?? 0 );
			$texts[] = Kheroa_Core_Convert_Blocks::make( 'core/post-excerpt', array_filter( array( 'moreText' => wp_strip_all_tags( (string) ( $show['more'] ?? '' ) ) ) ) + ( $words > 9 && 55 !== $words ? array( 'excerptLength' => min( 100, $words ) ) : array() ) + $this->look( $node, $looks['text'] ?? array(), 'core/post-excerpt', 'excerpt' ) );
			$this->paint( $node, $looks['more'] ?? array(), '.wp-block-post-excerpt__more-link' );
		}
		$card = $this->look( $node, $looks['card'] ?? array(), 'core/group', 'card' );
		if ( $image && $texts && ! empty( $show['aside'] ) ) {
			return array(
				Kheroa_Core_Convert_Blocks::columns(
					array(
						Kheroa_Core_Convert_Blocks::column( array( $image ), array( 'width' => $show['aside'] ) ),
						Kheroa_Core_Convert_Blocks::column( $texts ),
					),
					$card
				),
			);
		}
		$blocks = array_merge( $image ? array( $image ) : array(), $texts );
		return $card ? array(
			Kheroa_Core_Convert_Blocks::group(
				$blocks,
				self::merge(
					array(
						'style'  => array( 'spacing' => array( 'blockGap' => '12px' ) ),
						'layout' => array( 'type' => 'default' ),
					),
					$card
				)
			),
		) : $blocks;
	}

	/**
	 * Blocks with the data of a post.
	 *
	 * @param array<string,mixed> $show date (true or a format), author, avatar, terms (taxonomies) and comments.
	 * @return array<int,array<string,mixed>>
	 */
	public function post_meta( array $show ): array {
		$out = array();
		if ( ! empty( $show['avatar'] ) ) {
			$out[] = Kheroa_Core_Convert_Blocks::make( 'core/avatar', array( 'size' => 40 ) );
		}
		if ( ! empty( $show['author'] ) ) {
			$out[] = Kheroa_Core_Convert_Blocks::make( 'core/post-author-name', array( 'isLink' => true ) );
		}
		if ( ! empty( $show['date'] ) ) {
			$out[] = Kheroa_Core_Convert_Blocks::make( 'core/post-date', is_string( $show['date'] ) && get_option( 'date_format' ) !== $show['date'] ? array( 'format' => $show['date'] ) : array() );
		}
		foreach ( array_filter( (array) ( $show['terms'] ?? array() ) ) as $taxonomy ) {
			$out[] = Kheroa_Core_Convert_Blocks::make( 'core/post-terms', array( 'term' => (string) $taxonomy ) );
		}
		if ( ! empty( $show['comments'] ) ) {
			$name  = WP_Block_Type_Registry::get_instance()->is_registered( 'core/post-comments-link' ) ? 'core/post-comments-link' : 'core/comments-title';
			$out[] = Kheroa_Core_Convert_Blocks::make( $name );
		}
		return $out;
	}

	/**
	 * List of posts.
	 *
	 * @param array<string,mixed>            $node    Element.
	 * @param array<string,mixed>            $query   What query() returns.
	 * @param array<int,array<string,mixed>> $item    Blocks of each post.
	 * @param array<string,mixed>            $options columns (desktop, tablet and phone), gap, pages ('', numbers,
	 *                                                prev_next or both), empty (text) and slider (posts in view).
	 * @return array<int,array<string,mixed>>
	 */
	public function posts( array $node, array $query, array $item, array $options = array() ): array {
		$columns  = array_values( (array) ( $options['columns'] ?? array( 1 ) ) );
		$columns += array(
			1 => min( 2, $columns[0] ),
			2 => 1,
		);
		$gap      = (string) ( $options['gap'] ?? '30px' );
		$class    = self::class_of( $node, 'grid' );
		$slides   = (int) ( $options['slider'] ?? 0 );
		$template = array(
			'className' => $class . ( $slides ? ' kheroa-carousel-nav' : '' ),
			'style'     => array( 'spacing' => array( 'blockGap' => $gap ) ),
			'layout'    => $columns[0] > 1 && ! $slides ? array(
				'type'        => 'grid',
				'columnCount' => (int) $columns[0],
			) : array( 'type' => 'default' ),
		);
		if ( $slides ) {
			$width = 1 === $slides ? '100%' : 'calc((100% - ' . ( $slides - 1 ) . ' * ' . $gap . ') / ' . $slides . ')';
			$this->add_css( '.' . $class . '{display:flex!important;gap:' . $gap . ';overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:thin}.' . $class . '>li{flex:0 0 ' . $width . ';margin:0!important;scroll-snap-align:start;box-sizing:border-box}@media ' . $this->media['mobile'] . '{.' . $class . '>li{flex-basis:100%}}' );
		} elseif ( $columns[0] > 1 ) {
			foreach ( $this->devices() as $i => $device ) {
				$this->add_css( '.' . $class . '{grid-template-columns:repeat(' . (int) ( $columns[ $i + 1 ] ?? end( $columns ) ) . ',minmax(0,1fr))!important}', $device );
			}
		}
		$inner = array( Kheroa_Core_Convert_Blocks::make( 'core/post-template', $template, $item ) );
		$pages = (string) ( $options['pages'] ?? '' );
		if ( '' !== $pages ) {
			$links = array();
			if ( 'numbers' !== $pages ) {
				$links[] = Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-previous' );
			}
			if ( 'prev_next' !== $pages ) {
				$links[] = Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-numbers' );
			}
			if ( 'numbers' !== $pages ) {
				$links[] = Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-next' );
			}
			$inner[] = Kheroa_Core_Convert_Blocks::make(
				'core/query-pagination',
				array(
					'layout' => array(
						'type'           => 'flex',
						'justifyContent' => 'center',
					),
				),
				$links
			);
		}
		if ( '' !== (string) ( $options['empty'] ?? '' ) ) {
			$inner[] = Kheroa_Core_Convert_Blocks::make( 'core/query-no-results', array(), array( Kheroa_Core_Convert_Blocks::paragraph( esc_html( (string) $options['empty'] ) ) ) );
		}
		$box = self::own_class( $node, $this->box( $node, 'core/query' ) );
		return array(
			Kheroa_Core_Convert_Blocks::make(
				'core/query',
				array(
					'queryId' => self::next_query(),
					'query'   => $query,
				) + $box,
				$inner,
				'<div' . Kheroa_Core_Convert_Blocks::support_attrs( $box, array( 'wp-block-query' ) ) . '>',
				'</div>'
			),
		);
	}

	/**
	 * Navigation block of a classic menu. The menu is copied once, when saving.
	 *
	 * @param array<string,mixed>                              $node  Element.
	 * @param int|string                                       $menu  ID, slug or name; '' for the main menu.
	 * @param array<string,mixed>                              $attrs Attributes of the block.
	 * @param array<string,array<string,array<string,string>>> $looks link.
	 * @return array<int,array<string,mixed>>
	 */
	public function menu( array $node, $menu, array $attrs = array(), array $looks = array() ): array {
		if ( ! $menu || 'none' === $menu ) {
			$places = get_nav_menu_locations();
			$menu   = reset( $places );
		}
		$found = $menu ? wp_get_nav_menu_object( $menu ) : false;
		$ref   = $found ? $this->navigation( $found, $node ) : 0;
		if ( ! $found ) {
			$this->report->note( $node['tag'], 'menu-missing', (string) $menu );
		}
		$attrs = ( $ref ? array( 'ref' => $ref ) : array() ) + self::merge( $attrs, $this->look( $node, self::only( $looks['link'] ?? array(), '/^(font|line-height|letter|text-|color)/' ), 'core/navigation', 'menu', ' a' ) );
		return array( Kheroa_Core_Convert_Blocks::make( 'core/navigation', $this->box( $node, 'core/navigation', $attrs ) ) );
	}

	/**
	 * Navigation post with the items of a classic menu.
	 *
	 * @param WP_Term             $menu Menu.
	 * @param array<string,mixed> $node Element.
	 * @return int
	 */
	private function navigation( WP_Term $menu, array $node ): int {
		$option = $this->options['menus'] ?? '';
		$map    = '' !== $option ? (array) get_option( $option, array() ) : array();
		$id     = (int) ( $map[ $menu->term_id ] ?? 0 );
		if ( $id && 'wp_navigation' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			return $id;
		}
		if ( ! $this->writing || '' === $option || ! class_exists( 'WP_Classic_To_Block_Menu_Converter' ) ) {
			$this->report->note( $node['tag'], 'navigation-created-on-write', $menu->name );
			return 0;
		}
		$content = WP_Classic_To_Block_Menu_Converter::convert( $menu );
		if ( is_wp_error( $content ) || '' === (string) $content ) {
			$this->report->note( $node['tag'], 'menu-empty', $menu->name );
			return 0;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_navigation',
					'post_status'  => 'publish',
					'post_title'   => $menu->name,
					'post_content' => (string) $content,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		$map[ $menu->term_id ] = $id;
		update_option( $option, $map, false );
		return (int) $id;
	}

	/**
	 * Search form.
	 *
	 * @param array<string,mixed>                              $node        Element.
	 * @param string                                           $placeholder Text inside the field.
	 * @param string                                           $button      Text of the button; '' shows the icon and 'none', nothing.
	 * @param array<string,array<string,array<string,string>>> $looks       field and button.
	 * @return array<int,array<string,mixed>>
	 */
	public function search( array $node, string $placeholder = '', string $button = '', array $looks = array() ): array {
		$attrs = array(
			'label'          => __( 'Search', 'kheroa-core' ),
			'showLabel'      => false,
			'placeholder'    => wp_strip_all_tags( $placeholder ),
			'buttonPosition' => 'none' === $button ? 'no-button' : 'button-inside',
		) + ( in_array( $button, array( '', 'none' ), true ) ? array( 'buttonUseIcon' => true ) : array( 'buttonText' => wp_strip_all_tags( $button ) ) );
		$field = $this->look( $node, $looks['field'] ?? array(), '', 'field', ' .wp-block-search__input' );
		$send  = $this->look( $node, $looks['button'] ?? array(), '', 'field', ' .wp-block-search__button' );
		return array( Kheroa_Core_Convert_Blocks::make( 'core/search', $this->box( $node, 'core/search', self::merge( $attrs, $field, $send ) ) ) );
	}

	/**
	 * Widget area.
	 *
	 * @param string $sidebar ID of the area.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sidebar( string $sidebar ): array {
		return '' !== $sidebar ? array( Kheroa_Core_Convert_Blocks::make( 'kheroa-core/widget-area', array( 'sidebar' => $sidebar ) ) ) : array();
	}

	/**
	 * Synced pattern of a saved template, if it is already converted.
	 *
	 * @param int $id Template of the builder.
	 * @return array<int,array<string,mixed>>
	 */
	public function synced( int $id ): array {
		$option = $this->options['patterns'] ?? '';
		$map    = '' !== $option ? (array) get_option( $option, array() ) : array();
		return ! empty( $map[ $id ] ) && 'wp_block' === get_post_type( (int) $map[ $id ] ) ? array( Kheroa_Core_Convert_Blocks::synced( (int) $map[ $id ] ) ) : array();
	}

	/**
	 * Shortcode block, for the elements that only print a shortcode.
	 *
	 * @param string $code Shortcode.
	 * @return array<int,array<string,mixed>>
	 */
	public static function shortcode( string $code ): array {
		$code = trim( $code );
		return '' !== $code ? array( Kheroa_Core_Convert_Blocks::shortcode( $code ) ) : array();
	}

	/**
	 * Custom code of a page.
	 *
	 * @param string $code HTML, which can be only a shortcode.
	 * @return array<int,array<string,mixed>>
	 */
	public static function code( string $code ): array {
		$code = trim( $code );
		if ( '' === $code ) {
			return array();
		}
		return array( preg_match( '/^\[[a-z][^<>]*\]$/is', $code ) ? Kheroa_Core_Convert_Blocks::shortcode( $code ) : Kheroa_Core_Convert_Blocks::html( $code ) );
	}

	/**
	 * Quote with its author.
	 *
	 * @param array<string,mixed>                              $node  Element.
	 * @param string                                           $html  Text.
	 * @param array<string,mixed>                              $who   name, role, link and image.
	 * @param array<string,array<string,array<string,string>>> $looks text, name and role.
	 * @param string                                           $align left, center or right.
	 * @param string                                           $place Part of the element, for several quotes; '' puts the box around it.
	 * @return array<string,mixed>
	 */
	public function testimonial( array $node, string $html, array $who, array $looks = array(), string $align = '', string $place = '' ): array {
		$side   = self::side( $align );
		$center = 'left' !== $side ? array( '|' => array( 'text-align' => $side ) ) : array();
		$blocks = $this->rich( $node, $html, self::join( $center, $looks['text'] ?? array() ), 'quote' . $place );
		$name   = self::inline_html( (string) ( $who['name'] ?? '' ) );
		$role   = self::inline_html( (string) ( $who['role'] ?? '' ) );
		if ( '' !== $name ) {
			$blocks[] = $this->title( $node, self::anchor( $name, $who['link'] ?? self::link( '' ) ), 'p', self::join( array( '|' => array( 'font-weight' => '700' ) ), $center, $looks['name'] ?? array() ), 'name' . $place );
		}
		if ( '' !== $role ) {
			$blocks[] = $this->title( $node, $role, 'p', self::join( $center, $looks['role'] ?? array() ), 'role' . $place );
		}
		if ( ! empty( $who['image'] ) ) {
			array_unshift(
				$blocks,
				Kheroa_Core_Convert_Blocks::image(
					array(
						'align' => 'left' !== $side ? $side : '',
						'width' => $who['size'] ?? '90px',
						'style' => array( 'border' => array( 'radius' => $who['radius'] ?? '50%' ) ),
					) + $who['image'] + array(
						'aspectRatio' => '1',
						'scale'       => 'cover',
					)
				)
			);
		}
		$attrs = array(
			'style'  => array( 'spacing' => array( 'blockGap' => '12px' ) ),
			'layout' => array( 'type' => 'default' ),
		);
		return Kheroa_Core_Convert_Blocks::group( $blocks, '' === $place ? $this->box( $node, 'core/group', $attrs ) : $attrs );
	}

	/**
	 * Blocks for an element nobody knows: its texts, images and links, then
	 * what it has inside.
	 *
	 * @param array<string,mixed> $node Element.
	 * @return array<int,array<string,mixed>>
	 */
	protected function salvage( array $node ): array {
		$blocks = array();
		$walk   = function ( $value, string $name ) use ( &$walk, &$blocks, $node ): void {
			if ( is_array( $value ) ) {
				foreach ( $value as $key => $one ) {
					$walk( $one, (string) $key );
				}
				return;
			}
			$value = is_string( $value ) ? trim( $value ) : '';
			if ( '' === $value || preg_match( '/^(#|rgb|hsl|var\(|\{|\[\{)/', $value ) || preg_match( '/(css|class|_id|color|icon|font|align|admin_label|animation|style|tag|size|layout|type)$/i', $name ) ) {
				return;
			}
			if ( preg_match( '#^https?://\S+\.(jpe?g|png|gif|webp|avif|svg)$#i', $value ) ) {
				$image = self::media( $value );
				if ( $image ) {
					$blocks[] = Kheroa_Core_Convert_Blocks::image( $image );
				}
			} elseif ( preg_match( '/<\w+/', $value ) || preg_match( '/^(title|heading|headline|text|content|subtitle|description|label|name|caption|quote|body)$|_(title|heading|text|content|subtitle|description|label)$/i', $name ) ) {
				$blocks = array_merge( $blocks, preg_match( '/title|heading|headline/i', $name ) && ! str_contains( $value, '<' ) ? array( Kheroa_Core_Convert_Blocks::heading( esc_html( $value ), 3 ) ) : $this->rich( $node, $value ) );
			}
		};
		$walk( $node['attrs'], '' );
		return array_merge( $blocks, $this->inside( $node['children'] ) );
	}

	/**
	 * Blocks that keep an unsupported element.
	 *
	 * @param array<string,mixed> $node Element.
	 * @return array<int,array<string,mixed>>
	 */
	protected function keep( array $node ): array {
		return $this->salvage( $node );
	}
}
