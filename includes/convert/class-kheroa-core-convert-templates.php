<?php
/**
 * Block templates and template parts written by a converter.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds and creates templates of the active theme.
 */
class Kheroa_Core_Convert_Templates {

	/**
	 * Existing database template or part for the active theme.
	 *
	 * @param string $type wp_template or wp_template_part.
	 * @param string $slug Slug.
	 * @return int Post ID or 0.
	 */
	public static function existing( string $type, string $slug ): int {
		// Without the theme term the tax query would not filter: nothing exists for this theme yet.
		if ( ! term_exists( get_stylesheet(), 'wp_theme' ) ) {
			return 0;
		}
		$found = get_posts(
			array(
				'post_type'      => $type,
				'name'           => $slug,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Admin command.
				'tax_query'      => array(
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => get_stylesheet(),
					),
				),
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Insert a template or template part for the active theme.
	 *
	 * @param string $type    wp_template or wp_template_part.
	 * @param string $slug    Slug.
	 * @param string $title   Title.
	 * @param string $content Block markup.
	 * @param string $area    Template part area.
	 * @return int|WP_Error
	 */
	public static function insert( string $type, string $slug, string $title, string $content, string $area = '' ) {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $type,
					'post_name'    => $slug,
					'post_title'   => $title,
					'post_content' => $content,
					'post_status'  => 'publish',
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		// Set terms directly: tax_input is ignored when WP-CLI runs without a user.
		wp_set_object_terms( $id, get_stylesheet(), 'wp_theme' );
		if ( 'wp_template_part' === $type ) {
			wp_set_object_terms( $id, '' !== $area ? $area : WP_TEMPLATE_PART_AREA_UNCATEGORIZED, 'wp_template_part_area' );
		}
		return $id;
	}

	/**
	 * Template part block.
	 *
	 * @param string $slug Part slug.
	 * @param string $area Area.
	 * @param string $tag  Wrapper tag.
	 * @return string
	 */
	public static function part_block( string $slug, string $area = '', string $tag = '' ): string {
		$attrs = array( 'slug' => $slug );
		if ( '' !== $area ) {
			$attrs['area'] = $area;
		}
		if ( '' !== $tag ) {
			$attrs['tagName'] = $tag;
		}
		return '<!-- wp:template-part ' . wp_json_encode( $attrs ) . ' /-->';
	}

	/**
	 * Body for a template whose original has no content section.
	 *
	 * @param string $slug Template slug.
	 * @return string
	 */
	public static function default_body( string $slug ): string {
		$listing = in_array( $slug, array( 'archive', 'home', 'category', 'tag', 'author', 'date', 'search' ), true ) || str_starts_with( $slug, 'taxonomy-' ) || str_starts_with( $slug, 'archive-' );
		if ( $listing ) {
			return serialize_blocks(
				array(
					Kheroa_Core_Convert_Blocks::make(
						'core/query',
						array(
							'queryId' => 1,
							'query'   => array( 'inherit' => true ),
						),
						array(
							Kheroa_Core_Convert_Blocks::make(
								'core/post-template',
								array(),
								array(
									Kheroa_Core_Convert_Blocks::make( 'core/post-title', array( 'isLink' => true ) ),
									Kheroa_Core_Convert_Blocks::make( 'core/post-excerpt' ),
								)
							),
							Kheroa_Core_Convert_Blocks::make( 'core/query-pagination', array(), array( Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-previous' ), Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-next' ) ) ),
						),
						'<div class="wp-block-query">',
						'</div>'
					),
				)
			);
		}
		if ( '404' === $slug ) {
			return serialize_blocks(
				array(
					Kheroa_Core_Convert_Blocks::heading( esc_html__( 'Page not found', 'kheroa-core' ), 1 ),
					Kheroa_Core_Convert_Blocks::make(
						'core/search',
						array(
							'label'      => __( 'Search', 'kheroa-core' ),
							'buttonText' => __( 'Search', 'kheroa-core' ),
						)
					),
				)
			);
		}
		return serialize_blocks( array( Kheroa_Core_Convert_Blocks::make( 'core/post-title', array( 'level' => 1 ) ), Kheroa_Core_Convert_Blocks::make( 'core/post-content', array( 'layout' => array( 'type' => 'constrained' ) ) ) ) );
	}
}
