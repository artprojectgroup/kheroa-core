<?php
/**
 * Saves converted posts and puts the original back.
 *
 * The original content is kept in post meta the first time a post is converted,
 * so converting it again always starts from the original. Each converter has its
 * own meta prefix, for example _kheroa_bridge_avada.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Converted posts of one converter.
 */
class Kheroa_Core_Convert_Store {

	/**
	 * Set the converter.
	 *
	 * @param string $prefix  Post meta prefix.
	 * @param string $version Converter version, stamped on converted posts.
	 */
	public function __construct( private string $prefix, private string $version ) {}

	/**
	 * Original content of a converted post, or empty.
	 *
	 * @param int $id Post ID.
	 * @return string
	 */
	public function source( int $id ): string {
		return (string) get_post_meta( $id, $this->prefix . '_source', true );
	}

	/**
	 * Save converted content, keeping the original.
	 *
	 * @param WP_Post $post    Post with its current content.
	 * @param string  $content Block markup.
	 * @param string  $css     Custom CSS the page had in its old builder, for blocks.
	 * @return true|WP_Error
	 */
	public function save( WP_Post $post, string $content, string $css = '' ) {
		if ( '' === $this->source( $post->ID ) ) {
			update_post_meta( $post->ID, $this->prefix . '_source', wp_slash( $post->post_content ) );
		}
		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'            => $post->ID,
					'post_content'  => $content,
					// Not touched here: one of the old theme would make WordPress stop halfway with an error.
					'page_template' => '',
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		if ( '' !== $css ) {
			update_post_meta( $post->ID, Kheroa_Core_Imported::PAGE_CSS, wp_slash( $css ) );
		}
		$this->stamp( $post->ID );
		return true;
	}

	/**
	 * Mark a post, template or pattern as written by this converter.
	 *
	 * @param int $id Post ID.
	 * @return void
	 */
	public function stamp( int $id ): void {
		update_post_meta( $id, $this->prefix . '_version', $this->version );
	}

	/**
	 * Change the page template, keeping the previous one for restore().
	 *
	 * @param int    $id   Post ID.
	 * @param string $slug Template slug.
	 * @return void
	 */
	public function set_template( int $id, string $slug ): void {
		$current = (string) get_post_meta( $id, '_wp_page_template', true );
		if ( ! metadata_exists( 'post', $id, $this->prefix . '_template' ) ) {
			add_post_meta( $id, $this->prefix . '_template', '' !== $current ? $current : 'default', true );
		}
		update_post_meta( $id, '_wp_page_template', $slug );
	}

	/**
	 * Put back the original content and page template.
	 *
	 * @param int $id Post ID.
	 * @return bool Whether there was an original to put back.
	 */
	public function restore( int $id ): bool {
		$source = $this->source( $id );
		if ( '' === $source ) {
			return false;
		}
		wp_update_post(
			wp_slash(
				array(
					'ID'            => $id,
					// A line break stands for a post that was empty.
					'post_content'  => "\n" === $source ? '' : $source,
					// One that the active theme does not have would become the default one.
					'page_template' => '',
				)
			)
		);
		if ( metadata_exists( 'post', $id, $this->prefix . '_template' ) ) {
			update_post_meta( $id, '_wp_page_template', (string) get_post_meta( $id, $this->prefix . '_template', true ) );
			delete_post_meta( $id, $this->prefix . '_template' );
		}
		delete_post_meta( $id, $this->prefix . '_source' );
		delete_post_meta( $id, $this->prefix . '_version' );
		delete_post_meta( $id, Kheroa_Core_Imported::PAGE_CSS );
		return true;
	}
}
