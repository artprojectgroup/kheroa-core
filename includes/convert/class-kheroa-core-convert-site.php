<?php
/**
 * A site made with a page builder: its pages, templates and design.
 *
 * Each converter says where its builder keeps things; saving, restoring,
 * templates, Global Styles, colours and fonts are the same for all of them.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Base class of the sites that a converter reads.
 */
abstract class Kheroa_Core_Convert_Site {

	/**
	 * CSS property → place in the styles of theme.json.
	 */
	private const PLACES = array(
		'color'                      => array( 'color', 'text' ),
		'background-color'           => array( 'color', 'background' ),
		'font-family'                => array( 'typography', 'fontFamily' ),
		'font-size'                  => array( 'typography', 'fontSize' ),
		'font-weight'                => array( 'typography', 'fontWeight' ),
		'font-style'                 => array( 'typography', 'fontStyle' ),
		'line-height'                => array( 'typography', 'lineHeight' ),
		'letter-spacing'             => array( 'typography', 'letterSpacing' ),
		'text-transform'             => array( 'typography', 'textTransform' ),
		'text-decoration'            => array( 'typography', 'textDecoration' ),
		'padding-top'                => array( 'spacing', 'padding', 'top' ),
		'padding-right'              => array( 'spacing', 'padding', 'right' ),
		'padding-bottom'             => array( 'spacing', 'padding', 'bottom' ),
		'padding-left'               => array( 'spacing', 'padding', 'left' ),
		'border-top-left-radius'     => array( 'border', 'radius', 'topLeft' ),
		'border-top-right-radius'    => array( 'border', 'radius', 'topRight' ),
		'border-bottom-right-radius' => array( 'border', 'radius', 'bottomRight' ),
		'border-bottom-left-radius'  => array( 'border', 'radius', 'bottomLeft' ),
		'box-shadow'                 => array( 'shadow' ),
	);

	/**
	 * Set the names.
	 *
	 * @param string $name       Builder, as people know it.
	 * @param string $slug       Plugin and WP-CLI command.
	 * @param string $code       Start of the options and post meta.
	 * @param string $version    Version of the converter.
	 * @param string $preset     Start of the slugs of colours and fonts.
	 * @param string $shortcodes Regular expression with the names of its shortcodes, or empty.
	 */
	public function __construct( public string $name, public string $slug, public string $code, public string $version, public string $preset, public string $shortcodes = '' ) {
		Kheroa_Core_Convert_Families::$prefix = $preset;
	}

	/**
	 * New converter.
	 *
	 * @param Kheroa_Core_Convert_Report $report Report.
	 * @return Kheroa_Core_Convert_Builder
	 */
	abstract protected function converter( Kheroa_Core_Convert_Report $report ): Kheroa_Core_Convert_Builder;

	/**
	 * What the builder saved for a post, or empty when it is not made with it.
	 *
	 * @param int $id Post.
	 * @return string
	 */
	abstract public function source( int $id ): string;

	/**
	 * Posts made with the builder, without its own templates.
	 *
	 * @return array<int,int>
	 */
	abstract public function ids(): array;

	/**
	 * Whether a text is content of the builder, for exported files.
	 *
	 * @param string $source Text.
	 * @return string The content, or empty.
	 */
	abstract public function file( string $source ): string;

	/**
	 * Saved templates: id, title, type, plan (pattern, part or template), slug and area.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function templates(): array {
		return array();
	}

	/**
	 * Name the fonts after this builder: with several converters active, the last one loaded would do it.
	 *
	 * @return void
	 */
	public function ready(): void {
		Kheroa_Core_Convert_Families::$prefix = $this->preset;
	}

	/**
	 * Saved templates in the order to create them: patterns first, as parts
	 * and templates can have them inside. Within each kind, the order of the site stays.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function ordered_templates(): array {
		$items = array_values( $this->templates() );
		$order = array_flip( array( 'pattern', 'part', 'template' ) );
		usort( $items, static fn( $a, $b ) => $order[ $a['plan'] ] <=> $order[ $b['plan'] ] );
		return $items;
	}

	/**
	 * Global colours: slug → name and color.
	 *
	 * @return array<string,array{name:string,color:string}>
	 */
	public function palette(): array {
		return array();
	}

	/**
	 * Global design: looks of body, link, heading, h1 to h6 and button, plus
	 * width (of the content) and css.
	 *
	 * @return array<string,mixed>
	 */
	public function design(): array {
		return array();
	}

	/**
	 * Fonts uploaded to the site: family → faces of theme.json.
	 *
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public function uploaded(): array {
		return array();
	}

	/**
	 * Logo of the previous theme.
	 *
	 * @return int
	 */
	public function logo(): int {
		return 0;
	}

	/**
	 * Own CSS of a page.
	 *
	 * @param int $id Post.
	 * @return string
	 */
	public function page_css( int $id ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- For the converters.
		return '';
	}

	/**
	 * Post meta that tells the builder to show a post. They are put away when
	 * converting and returned when restoring.
	 *
	 * @return array<int,string>
	 */
	public function marks(): array {
		return array();
	}

	/**
	 * Page template with the same frame as the old one: blank, full-width or ''.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public function frame( WP_Post $post ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- For the converters.
		return 'full-width';
	}

	/**
	 * Shared store.
	 *
	 * @return Kheroa_Core_Convert_Store
	 */
	public function store(): Kheroa_Core_Convert_Store {
		return new Kheroa_Core_Convert_Store( '_' . $this->code, $this->version );
	}

	/**
	 * Original content of a post, also when it is already converted.
	 *
	 * @param int $id Post.
	 * @return string
	 */
	public function original( int $id ): string {
		$source = $this->store()->source( $id );
		return '' !== $source ? $source : (string) get_post_field( 'post_content', $id, 'raw' );
	}

	/**
	 * Post meta of the builder, also when the post is already converted.
	 *
	 * @param int    $id   Post.
	 * @param string $name Meta key.
	 * @return mixed
	 */
	public function meta( int $id, string $name ) {
		$away = get_post_meta( $id, '_' . $this->code . '_marks', true );
		return is_array( $away ) && isset( $away[ $name ] ) ? $away[ $name ] : get_post_meta( $id, $name, true );
	}

	/**
	 * Convert content of the builder.
	 *
	 * @param string $source  Content.
	 * @param bool   $writing Whether it will be saved.
	 * @param int    $id      Post it belongs to.
	 * @return array{content:string,css:string,report:array<string,mixed>}
	 */
	public function convert( string $source, bool $writing = false, int $id = 0 ): array {
		$this->ready();
		$report             = new Kheroa_Core_Convert_Report();
		$report->shortcodes = $this->shortcodes;

		$converter          = $this->converter( $report );
		$converter->writing = $writing;
		$converter->post    = $id;
		$converter->key     = $id ? base_convert( (string) $id, 10, 36 ) . '-' : '';
		$converter->options = array(
			'patterns' => $this->code . '_patterns',
			'menus'    => $this->code . '_menus',
		);

		$content = $converter->convert_content( $source );
		if ( $id ) {
			$own = trim( wp_strip_all_tags( $this->page_css( $id ) ) );
			if ( '' !== $own ) {
				$converter->add_css( $own );
				$report->note( 'page', 'custom-css-review' );
			}
		}
		return array(
			'content' => $content,
			'css'     => $converter->page_css(),
			'report'  => $report->to_array(),
		);
	}

	/**
	 * Do something without the filters that remove maps and embeds: content
	 * comes from an administrator command, and WP-CLI can run without a user.
	 *
	 * @param callable $callback What to do.
	 * @return mixed
	 */
	public static function unfiltered( callable $callback ) {
		$filtered = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' ) || false !== has_filter( 'content_save_pre', 'wp_filter_global_styles_post' );
		kses_remove_filters();
		$result = $callback();
		if ( $filtered ) {
			kses_init_filters();
		}
		return $result;
	}

	/**
	 * Save converted content.
	 *
	 * @param WP_Post $post    Post.
	 * @param string  $content Blocks.
	 * @param string  $css     CSS.
	 * @return true|WP_Error
	 */
	public function save( WP_Post $post, string $content, string $css ) {
		$copy = clone $post;
		if ( '' === $copy->post_content ) {
			// An empty original also has to be restorable.
			$copy->post_content = "\n";
		}
		$saved = self::unfiltered( fn() => $this->store()->save( $copy, $content, $css ) );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		if ( '' === $css ) {
			delete_post_meta( $post->ID, Kheroa_Core_Imported::PAGE_CSS );
		}
		$away = (array) get_post_meta( $post->ID, '_' . $this->code . '_marks', true );
		foreach ( $this->marks() as $name ) {
			$value = get_post_meta( $post->ID, $name, true );
			if ( metadata_exists( 'post', $post->ID, $name ) ) {
				$away[ $name ] = $value;
			}
		}
		$away = array_filter( $away, 'is_string', ARRAY_FILTER_USE_KEY );
		if ( $away ) {
			update_post_meta( $post->ID, '_' . $this->code . '_marks', wp_slash( $away ) );
			// Only after the copy is safe.
			if ( get_post_meta( $post->ID, '_' . $this->code . '_marks', true ) == $away ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Some builders save objects.
				foreach ( array_keys( $away ) as $name ) {
					delete_post_meta( $post->ID, $name );
				}
			}
		}
		$offers = wp_get_theme()->get_page_templates( null, $post->post_type );
		/**
		 * Filters the template of the block theme for a converted page.
		 *
		 * @param string  $frame 'blank', 'full-width' or '' to leave it as it is.
		 * @param WP_Post $post  Post.
		 * @param string  $code  Converter.
		 */
		$frame = (string) apply_filters( 'kheroa_core_converted_template', $this->frame( $post ), $post, $this->code );
		$frame = 'blank' === $frame && ! isset( $offers['blank'] ) ? 'full-width' : $frame;
		// Only the first time: after that, the page has ours or the one that the user chose.
		if ( isset( $offers[ $frame ] ) && 'page' === $post->post_type && ! metadata_exists( 'post', $post->ID, '_' . $this->code . '_template' ) ) {
			$this->store()->set_template( $post->ID, $frame );
		}
		if ( '' !== $this->shortcodes ) {
			Kheroa_Core_Imported::add( 'shortcodes', array( $this->preset => $this->shortcodes ) );
		}
		return true;
	}

	/**
	 * Restore the original.
	 *
	 * @param int $id Post.
	 * @return bool
	 */
	public function restore( int $id ): bool {
		if ( ! self::unfiltered( fn() => $this->store()->restore( $id ) ) ) {
			return false;
		}
		$away = get_post_meta( $id, '_' . $this->code . '_marks', true );
		foreach ( is_array( $away ) ? $away : array() as $name => $value ) {
			update_post_meta( $id, $name, wp_slash( $value ) );
		}
		delete_post_meta( $id, '_' . $this->code . '_marks' );
		return true;
	}

	/**
	 * Create the pattern, part or template of a saved template.
	 *
	 * @param array<string,mixed> $item  From templates().
	 * @param bool                $theme Use it in the active theme.
	 * @return array{id:int,what:string,report:array<string,mixed>}|WP_Error
	 */
	public function create( array $item, bool $theme ) {
		$result = $this->convert( $this->source( $item['id'] ), true, $item['id'] );
		$title  = '' !== $item['title'] ? $item['title'] : $this->name . ' ' . $item['id'];
		$option = $this->code . ( 'pattern' === $item['plan'] ? '_patterns' : '_parts' );
		$what   = 'pattern';
		if ( 'pattern' === $item['plan'] ) {
			$post = array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_content' => $result['content'],
			);
			$id   = self::unfiltered( static fn() => wp_insert_post( wp_slash( $post ), true ) );
		} elseif ( 'template' === $item['plan'] && $theme && ! Kheroa_Core_Convert_Templates::existing( 'wp_template', $item['slug'] ) ) {
			$what    = 'template ' . $item['slug'];
			$content = Kheroa_Core_Convert_Templates::part_block( 'header', 'header', 'header' ) . "\n\n"
				. '<!-- wp:group {"tagName":"main","style":{"spacing":{"blockGap":"0px","margin":{"top":"0px"}}},"layout":{"type":"default"}} -->' . "\n" . '<main class="wp-block-group" style="margin-top:0px">' . $result['content'] . '</main>' . "\n" . '<!-- /wp:group -->' . "\n\n"
				. Kheroa_Core_Convert_Templates::part_block( 'footer', 'footer', 'footer' );
			$id      = self::unfiltered( static fn() => Kheroa_Core_Convert_Templates::insert( 'wp_template', $item['slug'], $title, $content ) );
		} else {
			$own  = $theme && 'part' === $item['plan'] && '' !== $item['slug'] && ! Kheroa_Core_Convert_Templates::existing( 'wp_template_part', $item['slug'] );
			$slug = $own ? $item['slug'] : $this->preset . '-' . trim( sanitize_title( $title ) . '-' . $item['id'], '-' );
			$what = 'template part ' . $slug;
			$id   = self::unfiltered( static fn() => Kheroa_Core_Convert_Templates::insert( 'wp_template_part', $slug, $title, $result['content'], $item['area'] ) );
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$map                = (array) get_option( $option, array() );
		$map[ $item['id'] ] = (int) $id;
		update_option( $option, $map, false );
		if ( '' !== $result['css'] ) {
			// It is used from any page: its styles go with the ones of the whole site.
			Kheroa_Core_Imported::add( 'css', array( $this->preset . '-' . $item['id'] => $result['css'] ) );
		}
		$this->store()->stamp( (int) $id );
		Kheroa_Core_Icons::persist();
		return array(
			'id'     => (int) $id,
			'what'   => $what,
			'report' => $result['report'],
		);
	}

	/**
	 * Templates already converted: template → post.
	 *
	 * @return array<int,int>
	 */
	public function converted(): array {
		return array_filter( (array) get_option( $this->code . '_patterns', array() ) + (array) get_option( $this->code . '_parts', array() ), 'get_post' );
	}

	/**
	 * Add the global colours to the palette.
	 *
	 * @return int
	 */
	public function import_palette(): int {
		$colors = $this->palette();
		if ( $colors ) {
			Kheroa_Core_Imported::add( 'palette', $colors );
			wp_clean_theme_json_cache();
		}
		return count( $colors );
	}

	/**
	 * Styles for theme.json from a look; what has no place goes to the custom CSS.
	 *
	 * @param array<string,array<string,string>> $found    Look.
	 * @param string                             $selector Selector for the custom CSS.
	 * @param string                             $css      Custom CSS, added to.
	 * @param array<string,string>               $media    Media query of each device.
	 * @return array<string,mixed>
	 */
	private static function styles( array $found, string $selector, string &$css, array $media ): array {
		$out = array();
		foreach ( $found as $key => $properties ) {
			list( $device, $state ) = explode( '|', $key, 2 );

			$rest = array();
			Kheroa_Core_Convert_Families::see( $properties );
			foreach ( Kheroa_Core_Convert_Css::expand( $properties ) as $property => $value ) {
				if ( 'font-family' === $property ) {
					$family = Kheroa_Core_Convert_Families::family( $value );
					$value  = '' !== $family ? 'var(--wp--preset--font-family--' . Kheroa_Core_Convert_Families::slug( $family ) . ')' : $value;
				}
				if ( '' !== $device || ! isset( self::PLACES[ $property ] ) || ! in_array( $state, array( '', ':hover', ':focus' ), true ) ) {
					$rest[ $property ] = $value;
					continue;
				}
				$spot = &$out;
				foreach ( '' !== $state ? array_merge( array( $state ), self::PLACES[ $property ] ) : self::PLACES[ $property ] as $step ) {
					$spot = &$spot[ $step ];
				}
				$spot = $value;
				unset( $spot );
			}
			$rule = $rest ? Kheroa_Core_Convert_Css::rule( implode( ',', array_map( static fn( $one ) => $one . $state, explode( ',', $selector ) ) ), $rest ) : '';
			$css .= '' !== $device && '' !== $rule ? '@media ' . $media[ $device ] . '{' . $rule . '}' : $rule;
		}
		return $out;
	}

	/**
	 * Global Styles of the site.
	 *
	 * @return array<string,mixed>
	 */
	public function global_styles(): array {
		$this->ready();
		$design = $this->design();
		$media  = $this->converter( new Kheroa_Core_Convert_Report() )->media;
		$css    = '';
		$styles = self::styles( $design['body'] ?? array(), 'body', $css, $media );
		foreach ( array(
			'link'    => 'a',
			'heading' => ':is(h1,h2,h3,h4,h5,h6)',
			'h1'      => 'h1',
			'h2'      => 'h2',
			'h3'      => 'h3',
			'h4'      => 'h4',
			'h5'      => 'h5',
			'h6'      => 'h6',
			'button'  => '.wp-block-button__link,.wp-element-button',
		) as $name => $selector ) {
			$one = self::styles( $design[ $name ] ?? array(), $selector, $css, $media );
			if ( $one ) {
				$styles['elements'][ $name ] = $one;
			}
		}
		if ( isset( $styles['elements']['button']['border']['radius'] ) ) {
			// A theme that rounds its button block wins over the element.
			$styles['blocks']['core/button']['border']['radius'] = $styles['elements']['button']['border']['radius'];
		}
		$css .= trim( wp_strip_all_tags( (string) ( $design['css'] ?? '' ) ) );
		if ( '' !== $css ) {
			$styles['css'] = $css;
		}
		return array_filter(
			array(
				'settings' => ! empty( $design['width'] ) ? array( 'layout' => array( 'wideSize' => $design['width'] ) ) : array(),
				'styles'   => $styles,
			)
		);
	}

	/**
	 * Save Global Styles as they are.
	 *
	 * @param WP_Post $post    Global Styles post.
	 * @param string  $content JSON.
	 * @return bool
	 */
	private static function write( WP_Post $post, string $content ): bool {
		$saved = self::unfiltered(
			static fn() => wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => $content,
					)
				),
				true
			)
		);
		wp_clean_theme_json_cache();
		return ! is_wp_error( $saved );
	}

	/**
	 * Import the design.
	 *
	 * @return array<string,mixed>|WP_Error
	 */
	public function import_design() {
		if ( ! wp_is_block_theme() ) {
			return new WP_Error( 'classic-theme', __( 'The active theme is not a block theme: activate the block theme first.', 'kheroa-core' ) );
		}
		$post = Kheroa_Core_Design::user_post();
		if ( ! $post ) {
			return new WP_Error( 'no-global-styles', __( 'The Global Styles of the theme could not be read.', 'kheroa-core' ) );
		}
		$design = $this->global_styles();
		if ( ! $design && ! $this->palette() ) {
			/* translators: %s: page builder. */
			return new WP_Error( 'no-design', sprintf( __( 'No global design of %s found.', 'kheroa-core' ), $this->name ) );
		}
		$colors  = $this->import_palette();
		$fonts   = Kheroa_Core_Convert_Families::import( $this->uploaded(), true );
		$backup  = $this->code . '_design_backup';
		$current = json_decode( $post->post_content, true );
		if ( false === get_option( $backup, false ) ) {
			update_option( $backup, $post->post_content, false );
		} else {
			// A second import starts from the user's own styles, not from the first import.
			$current = json_decode( (string) get_option( $backup ), true );
		}
		$current = is_array( $current ) ? $current : array();
		$merged  = array_replace_recursive( array( 'version' => 3 ), $current, $design );

		$merged['isGlobalStylesUserThemeJSON'] = true;
		// Sizes of the builder are fixed, with their own values for tablet and phone.
		$merged['settings']['typography']['fluid'] = false;
		if ( ! empty( $current['styles']['css'] ) && ! empty( $design['styles']['css'] ) ) {
			$merged['styles']['css'] = $current['styles']['css'] . "\n" . $design['styles']['css'];
		}
		if ( ! self::write( $post, (string) wp_json_encode( $merged ) ) ) {
			return new WP_Error( 'not-saved', __( 'The Global Styles could not be saved.', 'kheroa-core' ) );
		}
		$logo = $this->logo();
		$logo = $logo && ! get_option( 'site_logo' ) && wp_attachment_is_image( $logo ) ? $logo : 0;
		if ( $logo ) {
			update_option( 'site_logo', $logo );
		}
		return array(
			'colors' => $colors,
			'fonts'  => $fonts,
			'logo'   => $logo,
			'styles' => $design,
		);
	}

	/**
	 * Put back the Global Styles from before the import.
	 *
	 * @return bool
	 */
	public function restore_design(): bool {
		$backup = get_option( $this->code . '_design_backup', false );
		$post   = Kheroa_Core_Design::user_post();
		if ( false === $backup || ! $post || ! self::write( $post, (string) $backup ) ) {
			return false;
		}
		delete_option( $this->code . '_design_backup' );
		return true;
	}

	/**
	 * Block template from the name of a place, or '' when there is none.
	 *
	 * @param string $kind Place: front, blog, 404, search, archive, author, date, single, post_archive, term or post.
	 * @param string $name Post type or taxonomy.
	 * @param int    $id   Post or term.
	 * @return string
	 */
	public static function template_slug( string $kind, string $name = '', int $id = 0 ): string {
		$fixed = array(
			'front'   => 'front-page',
			'blog'    => 'home',
			'404'     => '404',
			'search'  => 'search',
			'archive' => 'archive',
			'author'  => 'author',
			'date'    => 'date',
		);
		if ( isset( $fixed[ $kind ] ) ) {
			return $fixed[ $kind ];
		}
		if ( 'post_archive' === $kind ) {
			return '' !== $name ? ( 'post' === $name ? 'home' : 'archive-' . $name ) : '';
		}
		if ( 'single' === $kind ) {
			return '' === $name ? 'singular' : ( 'page' === $name ? 'page' : 'single-' . $name );
		}
		if ( 'post' === $kind ) {
			$post = $id ? get_post( $id ) : null;
			return $post ? ( 'page' === $post->post_type ? 'page-' : 'single-' . $post->post_type . '-' ) . $post->post_name : '';
		}
		if ( 'term' === $kind ) {
			$base = array(
				'category' => 'category',
				'post_tag' => 'tag',
			)[ $name ] ?? ( '' !== $name ? 'taxonomy-' . $name : '' );
			$term = $id ? get_term( $id ) : null;
			return $id ? ( $term instanceof WP_Term ? $base . '-' . $term->slug : '' ) : $base;
		}
		return '';
	}
}
