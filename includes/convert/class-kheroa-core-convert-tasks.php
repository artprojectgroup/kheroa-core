<?php
/**
 * What the screen of a converter can do, one step per request.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Base class. Each converter says how it does each step.
 */
abstract class Kheroa_Core_Convert_Tasks {

	/**
	 * Set the names.
	 *
	 * @param string $name Builder, as people know it.
	 * @param string $code Start of the options and post meta.
	 */
	public function __construct( public string $name, public string $code ) {}

	/**
	 * Posts that can be converted. The ones already converted are taken out later.
	 *
	 * @return array<int,int>
	 */
	abstract public function ids(): array;

	/**
	 * Convert a post without saving it.
	 *
	 * @param int $id Post.
	 * @return array<string,mixed>|WP_Error Report.
	 */
	abstract public function preview( int $id );

	/**
	 * Convert a post and save it.
	 *
	 * @param int $id Post.
	 * @return array<string,mixed>|WP_Error Report.
	 */
	abstract public function convert( int $id );

	/**
	 * Put back the original content of a post.
	 *
	 * @param int $id Post.
	 * @return bool
	 */
	abstract public function restore( int $id ): bool;

	/**
	 * Saved templates, in the order to create them.
	 *
	 * @return array<int,array{id:int,title:string,type:string,kind:string,place:string,made:int,only?:bool}> Kind is
	 *         pattern, part or template; place, its slug in the theme; made, the post already created; only,
	 *         whether it can only be created in the theme.
	 */
	abstract public function templates(): array;

	/**
	 * Create the pattern, part or template of a saved template.
	 *
	 * @param int  $id    Saved template.
	 * @param bool $theme Use it in the active theme.
	 * @return array<string,mixed>|WP_Error Report.
	 */
	abstract public function create( int $id, bool $theme );

	/**
	 * Global design, without importing it.
	 *
	 * @return array{colors:array<int,array{name:string,color:string}>,fonts:array<string,string>,data:array<string,mixed>}
	 */
	abstract public function design(): array;

	/**
	 * Import the global design.
	 *
	 * @param bool $parts Also the header and footer, when has_parts() says that it can.
	 * @return true|WP_Error
	 */
	abstract public function import_design( bool $parts );

	/**
	 * Put back the Global Styles from before the import.
	 *
	 * @return bool
	 */
	abstract public function restore_design(): bool;

	/**
	 * Whether importing the design can also bring the header and footer.
	 *
	 * @return bool
	 */
	public function has_parts(): bool {
		return false;
	}

	/**
	 * Whether there are Global Styles to put back.
	 *
	 * @return bool
	 */
	public function has_backup(): bool {
		return false !== get_option( $this->code . '_design_backup', false );
	}

	/**
	 * Converted posts.
	 *
	 * @return array<int,int>
	 */
	public function converted(): array {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s AND m.meta_value <> '' WHERE p.post_type <> 'revision' AND p.post_status NOT IN ('trash','auto-draft') ORDER BY p.ID", '_' . $this->code . '_source' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Always up to date on the screen of the converter.
	}

	/**
	 * Posts still to be converted.
	 *
	 * @return array<int,int>
	 */
	public function pending(): array {
		return array_values( array_diff( $this->ids(), $this->converted(), array_column( $this->templates(), 'id' ) ) );
	}

	/**
	 * Error for a post without content of the builder.
	 *
	 * @return WP_Error
	 */
	protected function nothing(): WP_Error {
		/* translators: %s: page builder. */
		return new WP_Error( 'no-content', sprintf( __( 'It has no content of %s.', 'kheroa-core' ), $this->name ) );
	}
}
