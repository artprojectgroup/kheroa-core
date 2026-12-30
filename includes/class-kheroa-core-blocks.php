<?php
/**
 * Content blocks that WordPress lacks (icon, tabs, countdown, chart…).
 *
 * They were born in Kheroa Bridge for Avada, the Avada converter, as kheroa-bridge-for-avada/*. They live
 * here so that a converted site keeps working without its converter, and so that
 * every converter writes the same blocks.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Blocks, shared scripts, heading anchors for the table of contents and the
 * views counter endpoint.
 */
class Kheroa_Core_Blocks {

	/**
	 * Block folders under blocks/.
	 */
	public const BLOCKS = array( 'icon', 'countdown', 'flip-box', 'before-after', 'hotspots', 'modal', 'counter', 'progress', 'tabs', 'tab', 'text-path', 'shape-divider', 'share', 'toc', 'scroll-progress', 'views', 'rating', 'chart', 'lottie', 'ticker', 'login', 'widget-area', 'breadcrumbs' );

	/**
	 * Post meta of the views counter: total, today's count and its date.
	 */
	private const VIEWS = array( '_kheroa_core_views', '_kheroa_core_views_today', '_kheroa_core_views_date' );

	/**
	 * The counter Avada left, used until the post has one of its own.
	 */
	private const AVADA_VIEWS = array( 'avada_post_views_count', 'avada_today_post_views_count', 'avada_post_views_count_today_date' );

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', array( __CLASS__, 'blocks' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'render_block_core/heading', array( __CLASS__, 'heading_id' ), 10, 2 );
		foreach ( array( 'core/gallery', 'core/group', 'core/post-template', 'woocommerce/product-template' ) as $name ) {
			add_filter( 'render_block_' . $name, array( __CLASS__, 'carousel_nav' ), 10, 2 );
		}
		add_filter( 'render_block_data', array( __CLASS__, 'current_names' ), 1, 3 );
	}

	/**
	 * Register scripts and block types.
	 *
	 * @return void
	 */
	public static function blocks(): void {
		wp_register_script( 'kheroa-core-lottie', KHEROA_CORE_URL . 'assets/vendor/lottie.min.js', array(), '5.10.0', array( 'in_footer' => true ) );
		wp_register_script( 'kheroa-core-blocks-editor', KHEROA_CORE_URL . 'assets/blocks-editor.js', array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'wp-rich-text' ), KHEROA_CORE_VERSION . '-' . substr( (string) md5_file( KHEROA_CORE_DIR . '/assets/blocks-editor.js' ), 0, 8 ), true );
		wp_set_script_translations( 'kheroa-core-blocks-editor', 'kheroa-core', KHEROA_CORE_DIR . '/languages' );
		wp_register_style( 'kheroa-core-formats', KHEROA_CORE_URL . 'assets/formats.css', array(), KHEROA_CORE_VERSION . '-' . substr( (string) md5_file( KHEROA_CORE_DIR . '/assets/formats.css' ), 0, 8 ) );
		foreach ( self::BLOCKS as $block ) {
			register_block_type( KHEROA_CORE_DIR . '/blocks/' . $block );
		}
		wp_set_script_translations( generate_block_asset_handle( 'kheroa-core/icon', 'editorScript' ), 'kheroa-core', KHEROA_CORE_DIR . '/languages' );
		self::carousel_style();
		add_action( 'enqueue_block_assets', static fn() => is_admin() ? wp_enqueue_style( 'kheroa-core-formats' ) : null );
		// The tooltip can sit inside any rich text: its style loads only on pages that show one.
		add_filter( 'render_block', array( __CLASS__, 'tooltip_style' ) );
	}

	/**
	 * Load the carousel arrows script for the galleries and lists that use them.
	 *
	 * @param string              $html  Rendered block.
	 * @param array<string,mixed> $block Block.
	 * @return string
	 */
	public static function carousel_nav( string $html, array $block ): string {
		if ( str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'kheroa-carousel-nav' ) && ! is_admin() ) {
			wp_enqueue_script(
				'kheroa-core-carousel',
				KHEROA_CORE_URL . 'assets/carousel.js',
				array(),
				KHEROA_CORE_VERSION . '-' . substr( (string) md5_file( KHEROA_CORE_DIR . '/assets/carousel.js' ), 0, 8 ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			wp_localize_script(
				'kheroa-core-carousel',
				'kheroaCarousel',
				array(
					'prev' => __( 'Previous', 'kheroa-core' ),
					'next' => __( 'Next', 'kheroa-core' ),
				)
			);
		}
		return $html;
	}

	/**
	 * Headings of a post, with the anchor heading_id() gives them.
	 *
	 * @param string         $content Post content.
	 * @param array<int,int> $levels  Levels to keep.
	 * @return array<int,array{level:int,text:string,id:string}>
	 */
	public static function headings( string $content, array $levels ): array {
		$out  = array();
		$used = array();
		$walk = static function ( array $blocks ) use ( &$walk, &$out, &$used, $levels ): void {
			foreach ( $blocks as $block ) {
				if ( 'core/heading' === $block['blockName'] ) {
					$level = (int) ( $block['attrs']['level'] ?? 2 );
					$text  = trim( wp_strip_all_tags( (string) $block['innerHTML'] ) );
					if ( '' !== $text && in_array( $level, $levels, true ) ) {
						$id    = (string) ( $block['attrs']['anchor'] ?? '' );
						$id    = '' !== $id ? $id : self::anchor( $text, $used );
						$out[] = array(
							'level' => $level,
							'text'  => html_entity_decode( $text, ENT_QUOTES ),
							'id'    => $id,
						);
					}
				}
				$walk( $block['innerBlocks'] );
			}
		};
		$walk( parse_blocks( $content ) );
		return $out;
	}

	/**
	 * Unique anchor for a heading text.
	 *
	 * @param string             $text Heading text.
	 * @param array<string,bool> $used Anchors already given (updated).
	 * @return string
	 */
	private static function anchor( string $text, array &$used ): string {
		$base = sanitize_title( $text );
		$base = '' !== $base ? $base : 'section';
		$id   = $base;
		for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
			$id = $base . '-' . $i;
		}
		$used[ $id ] = true;
		return $id;
	}

	/**
	 * Give headings without an anchor the same id the table of contents links
	 * to, only on posts that contain a table of contents.
	 *
	 * @param string              $html  Rendered heading.
	 * @param array<string,mixed> $block Block.
	 * @return string
	 */
	public static function heading_id( string $html, array $block ): string {
		static $used = array();
		$post        = get_post();
		if ( ! $post || ! empty( $block['attrs']['anchor'] ) || ! ( has_block( 'kheroa-core/toc', $post ) || has_block( 'kheroa-bridge-for-avada/toc', $post ) ) ) {
			return $html;
		}
		$text = trim( wp_strip_all_tags( (string) $block['innerHTML'] ) );
		if ( '' === $text ) {
			return $html;
		}
		$used[ $post->ID ] = $used[ $post->ID ] ?? array();
		$id                = self::anchor( $text, $used[ $post->ID ] );
		$tags              = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag() && null === $tags->get_attribute( 'id' ) ) {
			$tags->set_attribute( 'id', $id );
		}
		return $tags->get_updated_html();
	}

	/**
	 * Current view counts of a post.
	 *
	 * @param int $post Post ID.
	 * @return array{total:int,today:int}
	 */
	public static function views( int $post ): array {
		list( $total, $today, $date ) = metadata_exists( 'post', $post, self::VIEWS[0] ) ? self::VIEWS : self::AVADA_VIEWS;
		return array(
			'total' => (int) get_post_meta( $post, $total, true ),
			'today' => wp_date( 'Y-m-d' ) === get_post_meta( $post, $date, true ) ? (int) get_post_meta( $post, $today, true ) : 0,
		);
	}

	/**
	 * REST route that counts a visit, and block names in REST responses.
	 *
	 * @return void
	 */
	public static function routes(): void {
		foreach ( get_post_types( array( 'show_in_rest' => true ) ) as $type ) {
			add_filter( 'rest_prepare_' . $type, array( __CLASS__, 'rest_names' ) );
		}
		register_rest_route(
			'kheroa-core/v1',
			'/views/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'count_view' ),
				'args'                => array( 'id' => array( 'sanitize_callback' => 'absint' ) ),
			)
		);
	}

	/**
	 * Count one visit: published posts only, once per address and post every
	 * 30 minutes, never for logged-in editors.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function count_view( WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		if ( ! $post || 'publish' !== $post->post_status || ! is_post_type_viewable( $post->post_type ) ) {
			return new WP_Error( 'kheroa_core_views', __( 'Invalid post.', 'kheroa-core' ), array( 'status' => 404 ) );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'kheroa_core_view_' . md5( $ip . '|' . $post->ID );
		if ( ! current_user_can( 'edit_post', $post->ID ) && ! get_transient( $key ) ) {
			set_transient( $key, 1, 30 * MINUTE_IN_SECONDS );
			$counts = self::views( $post->ID );
			update_post_meta( $post->ID, self::VIEWS[0], $counts['total'] + 1 );
			update_post_meta( $post->ID, self::VIEWS[1], $counts['today'] + 1 );
			update_post_meta( $post->ID, self::VIEWS[2], wp_date( 'Y-m-d' ) );
		}
		return rest_ensure_response( self::views( $post->ID ) );
	}

	/**
	 * Register the carousel style for galleries.
	 *
	 * The carousel uses its own gap (--kheroa-carousel-gap) instead of the gallery
	 * gap variable: core may set that to a unitless 0, which makes the width
	 * calc() invalid and the carousel falls back to the plain gallery layout.
	 *
	 * @return void
	 */
	private static function carousel_style(): void {
		register_block_style(
			'core/gallery',
			array(
				'name'         => 'kheroa-carousel',
				'label'        => __( 'Carousel', 'kheroa-core' ),
				'inline_style' => '.wp-block-gallery.is-style-kheroa-carousel{flex-wrap:nowrap!important;gap:var(--kheroa-carousel-gap,1rem)!important;overflow-x:auto;scroll-snap-type:x mandatory;overscroll-behavior-x:contain;padding-block-end:.5rem}.wp-block-gallery.is-style-kheroa-carousel>.wp-block-image{flex:0 0 calc((100% - (var(--kheroa-carousel-columns,3) - 1) * var(--kheroa-carousel-gap,1rem)) / var(--kheroa-carousel-columns,3))!important;scroll-snap-align:start}.wp-block-gallery.is-style-kheroa-carousel.columns-1{--kheroa-carousel-columns:1}.wp-block-gallery.is-style-kheroa-carousel.columns-2{--kheroa-carousel-columns:2}.wp-block-gallery.is-style-kheroa-carousel.columns-4{--kheroa-carousel-columns:4}.wp-block-gallery.is-style-kheroa-carousel.columns-5{--kheroa-carousel-columns:5}.wp-block-gallery.is-style-kheroa-carousel.columns-6{--kheroa-carousel-columns:6}@media (max-width:781px){.wp-block-gallery.is-style-kheroa-carousel{--kheroa-carousel-columns:1.5!important}}',
			)
		);
	}

	/**
	 * Load the tooltip style when a block shows one.
	 *
	 * @param string $html Rendered block.
	 * @return string
	 */
	public static function tooltip_style( string $html ): string {
		if ( str_contains( $html, 'kheroa-tip' ) ) {
			wp_enqueue_style( 'kheroa-core-formats' );
		}
		return $html;
	}

	/**
	 * Current block names in markup saved with the first ones (kheroa-bridge-for-avada/*).
	 *
	 * @param string $markup Block markup.
	 * @return string
	 */
	public static function rename( string $markup ): string {
		return str_replace( array( '<!-- wp:kheroa-bridge-for-avada/', '<!-- /wp:kheroa-bridge-for-avada/' ), array( '<!-- wp:kheroa-core/', '<!-- /wp:kheroa-core/' ), $markup );
	}

	/**
	 * Show blocks saved with their first name (kheroa-bridge-for-avada/*).
	 *
	 * @param array<string,mixed> $block  Parsed block.
	 * @param array<string,mixed> $source Block as saved.
	 * @param WP_Block|null       $parent Parent block; its children are already renamed.
	 * @return array<string,mixed>
	 */
	public static function current_names( array $block, array $source, $parent = null ): array {
		return null === $parent ? self::rename_block( $block ) : $block;
	}

	/**
	 * Rename a parsed block and the ones inside it.
	 *
	 * @param array<string,mixed> $block Parsed block.
	 * @return array<string,mixed>
	 */
	private static function rename_block( array $block ): array {
		if ( str_starts_with( (string) $block['blockName'], 'kheroa-bridge-for-avada/' ) ) {
			$block['blockName'] = 'kheroa-core/' . substr( $block['blockName'], strlen( 'kheroa-bridge-for-avada/' ) );
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$block['innerBlocks'] = array_map( array( __CLASS__, 'rename_block' ), $block['innerBlocks'] );
		}
		return $block;
	}

	/**
	 * Open content saved with the first block names as current blocks: the
	 * editor receives the new names, and the next save stores them.
	 *
	 * @param WP_REST_Response $response Post, pattern, template or part.
	 * @return WP_REST_Response
	 */
	public static function rest_names( $response ) {
		$data = $response->get_data();
		if ( is_string( $data['content']['raw'] ?? null ) && str_contains( $data['content']['raw'], 'wp:kheroa-bridge-for-avada/' ) ) {
			$data['content']['raw'] = self::rename( $data['content']['raw'] );
			$response->set_data( $data );
		}
		return $response;
	}
}
