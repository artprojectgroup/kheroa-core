<?php
/**
 * What converted content needs to look right without its old builder.
 *
 * A converter writes here, once, the design data its content refers to: icon
 * drawings, colour presets, post types and the custom CSS of a page. This class
 * serves them, so both the old builder and the converter can be removed.
 *
 * Everything sits in one autoloaded option. On sites with no converted content
 * the option does not exist and nothing is printed.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design data left by a converter.
 */
class Kheroa_Core_Imported {

	/**
	 * Option: icons (class → SVG), palette (slug → name and colour), fonts
	 * (slug → theme.json font family), fonts_pending (slug → name and variants of a
	 * family not downloaded whole), css (source → CSS of a template part or
	 * synced pattern, which can show on any page), shortcodes (builder → names of
	 * the shortcodes it leaves, as a regular expression) and post_types (post type →
	 * definition).
	 */
	public const OPTION = 'kheroa_core_imported';

	/**
	 * Post meta with the custom CSS a page had in its old builder.
	 */
	public const PAGE_CSS = '_kheroa_core_page_css';

	/**
	 * Builders put one section right after another: the gap of the theme would show between their backgrounds.
	 * The padding of their columns is inside their width.
	 */
	private const FLUSH = '.wp-block-post-content>:where(.wp-block-group,.wp-block-cover,.wp-block-columns)+:where(.wp-block-group,.wp-block-cover,.wp-block-columns){margin-block-start:0}.wp-block-post-content .wp-block-column{box-sizing:border-box}';

	/**
	 * Prefixes of the shortcodes that old builders leave behind.
	 */
	private const SHORTCODES = array( 'fusion_' );

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'wp_theme_json_data_theme', array( __CLASS__, 'palette' ) );
		add_filter( 'wp_theme_json_data_theme', array( __CLASS__, 'fonts' ) );
		add_action( 'init', array( __CLASS__, 'post_types' ), 20 );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'styles' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'page_css' ), 20 );
		add_filter( 'block_editor_settings_all', array( __CLASS__, 'editor_css' ), 10, 2 );
		add_filter( 'render_block_core/shortcode', array( __CLASS__, 'hide_orphans' ) );
	}

	/**
	 * Stored data of one kind.
	 *
	 * @param string $kind icons|palette|fonts|css|post_types.
	 * @return array<string,mixed>
	 */
	public static function get( string $kind ): array {
		$all = (array) get_option( self::OPTION, array() );
		return (array) ( $all[ $kind ] ?? array() );
	}

	/**
	 * Add data of one kind, replacing the entries with the same key. Called by
	 * converters every time they save content, even with nothing to add: the
	 * option also marks the site as having converted content.
	 *
	 * @param string              $kind  icons|palette|fonts|css|post_types.
	 * @param array<string,mixed> $items Key → data.
	 * @return void
	 */
	public static function add( string $kind, array $items ): void {
		$all          = (array) get_option( self::OPTION, array() );
		$all[ $kind ] = array_merge( (array) ( $all[ $kind ] ?? array() ), $items );
		update_option( self::OPTION, $all, true );
	}

	/**
	 * Add the imported colours to the theme palette, so they stay available
	 * after switching themes and can be edited from Styles.
	 *
	 * @param WP_Theme_JSON_Data $data Theme data.
	 * @return WP_Theme_JSON_Data
	 */
	public static function palette( $data ) {
		$imported = self::get( 'palette' );
		if ( ! $imported ) {
			return $data;
		}
		$settings = $data->get_data()['settings']['color']['palette'] ?? array();
		$current  = $settings['theme'] ?? $settings;
		$current  = is_array( $current ) ? $current : array();
		$taken    = array_column( $current, 'slug' );
		foreach ( $imported as $slug => $preset ) {
			if ( ! in_array( $slug, $taken, true ) ) {
				$current[] = array(
					'slug'  => (string) $slug,
					'name'  => (string) $preset['name'],
					'color' => (string) $preset['color'],
				);
			}
		}
		return $data->update_with(
			array(
				'version'  => 3,
				'settings' => array( 'color' => array( 'palette' => $current ) ),
			)
		);
	}

	/**
	 * Add the imported font families to the ones of the theme.
	 *
	 * @param WP_Theme_JSON_Data $data Theme data.
	 * @return WP_Theme_JSON_Data
	 */
	public static function fonts( $data ) {
		$imported = self::get( 'fonts' );
		if ( ! $imported ) {
			return $data;
		}
		$settings = $data->get_data()['settings']['typography']['fontFamilies'] ?? array();
		$current  = $settings['theme'] ?? $settings;
		$current  = is_array( $current ) ? $current : array();
		$taken    = array_column( $current, 'slug' );
		foreach ( $imported as $slug => $family ) {
			if ( ! in_array( $slug, $taken, true ) ) {
				$current[] = array( 'slug' => (string) $slug ) + (array) $family;
			}
		}
		return $data->update_with(
			array(
				'version'  => 3,
				'settings' => array( 'typography' => array( 'fontFamilies' => $current ) ),
			)
		);
	}

	/**
	 * Keep the post types and taxonomies of the old builder that converted
	 * content still lists.
	 *
	 * @return void
	 */
	public static function post_types(): void {
		foreach ( self::get( 'post_types' ) as $type => $definition ) {
			if ( post_type_exists( $type ) ) {
				continue;
			}
			register_post_type(
				$type,
				array(
					'labels'       => array(
						'name'          => (string) $definition['name'],
						'singular_name' => (string) $definition['singular_name'],
					),
					'public'       => true,
					'has_archive'  => true,
					'show_in_rest' => true,
					'menu_icon'    => (string) $definition['menu_icon'],
					'rewrite'      => array( 'slug' => (string) $definition['slug'] ),
					'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
				)
			);
			foreach ( (array) $definition['taxonomies'] as $taxonomy => $settings ) {
				register_taxonomy(
					$taxonomy,
					$type,
					array(
						'label'        => (string) $settings['label'],
						'hierarchical' => ! empty( $settings['hierarchical'] ),
						'show_in_rest' => true,
						'rewrite'      => array( 'slug' => (string) ( $settings['slug'] ?? $taxonomy ) ),
					)
				);
			}
		}
	}

	/**
	 * Styles of converted content, on the frontend and in the editor.
	 *
	 * @return void
	 */
	public static function styles(): void {
		if ( false === get_option( self::OPTION, false ) ) {
			return;
		}
		wp_enqueue_style( 'kheroa-core-imported', KHEROA_CORE_URL . 'assets/imported.css', array(), KHEROA_CORE_VERSION . '-' . substr( (string) md5_file( KHEROA_CORE_DIR . '/assets/imported.css' ), 0, 8 ) );
		wp_add_inline_style( 'kheroa-core-imported', Kheroa_Core_Icons::css( self::get( 'icons' ) ) . wp_strip_all_tags( implode( '', array_map( 'strval', self::get( 'css' ) ) ) ) );
	}

	/**
	 * Custom CSS a page had in its old builder.
	 *
	 * @param int $id Post ID.
	 * @return string
	 */
	private static function css_of( int $id ): string {
		$css = $id ? wp_strip_all_tags( (string) get_post_meta( $id, self::PAGE_CSS, true ), false ) : '';
		return '' === $css ? '' : self::FLUSH . $css;
	}

	/**
	 * Print the custom CSS of the current page.
	 *
	 * @return void
	 */
	public static function page_css(): void {
		$css = is_singular() ? self::css_of( (int) get_queried_object_id() ) : '';
		if ( '' === $css ) {
			return;
		}
		wp_register_style( 'kheroa-core-page', false, array(), KHEROA_CORE_VERSION );
		wp_enqueue_style( 'kheroa-core-page' );
		wp_add_inline_style( 'kheroa-core-page', $css );
	}

	/**
	 * Show the custom CSS of a page in the editor. As an editor style it only
	 * reaches the content: enqueued, it would also restyle the editor itself.
	 *
	 * @param array<string,mixed>     $settings Editor settings.
	 * @param WP_Block_Editor_Context $context  Editor context.
	 * @return array<string,mixed>
	 */
	public static function editor_css( $settings, $context ) {
		$css = self::css_of( (int) ( $context->post->ID ?? 0 ) );
		if ( '' !== $css ) {
			$settings['styles'][] = array( 'css' => $css );
		}
		return $settings;
	}

	/**
	 * Hide shortcodes of an old builder that nothing renders any more.
	 *
	 * Converters keep the elements they do not support in a Shortcode block, so
	 * nothing is lost. While the builder is active they still render; without it
	 * their raw text would be printed. Only tags with no registered handler are
	 * removed, with their content, and only on the frontend.
	 *
	 * @param string $html Rendered Shortcode block.
	 * @return string
	 */
	public static function hide_orphans( string $html ): string {
		$names = implode( '|', array_merge( self::SHORTCODES, array_map( 'strval', self::get( 'shortcodes' ) ) ) );
		if ( ! preg_match_all( '~\[/?((?:' . $names . ')[a-z0-9_-]*)~', $html, $m ) ) {
			return $html;
		}
		$orphans = array_values( array_filter( array_unique( $m[1] ), static fn( $tag ) => ! shortcode_exists( $tag ) ) );
		if ( ! $orphans ) {
			return $html;
		}
		$html = (string) preg_replace( '/' . get_shortcode_regex( $orphans ) . '/', '', $html );
		// Closing tags left without an opening one (unbalanced markup), then the empty paragraph wpautop() wrapped them in.
		$html = (string) preg_replace( '/\[\/(' . implode( '|', array_map( 'preg_quote', $orphans ) ) . ')\]/', '', $html );
		return (string) preg_replace( '#<p>\s*</p>\s*#', '', $html );
	}
}
