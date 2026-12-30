<?php
/**
 * Steps of the screen for the converters that have a Kheroa_Core_Convert_Site.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Does the same as the commands of Kheroa_Core_Convert_Command.
 */
class Kheroa_Core_Convert_Site_Tasks extends Kheroa_Core_Convert_Tasks {

	/**
	 * Set the site.
	 *
	 * @param Kheroa_Core_Convert_Site $site Site.
	 */
	public function __construct( private Kheroa_Core_Convert_Site $site ) {
		parent::__construct( $site->name, $site->code );
	}

	/**
	 * Posts that can be converted.
	 *
	 * @return array<int,int>
	 */
	public function ids(): array {
		return $this->site->ids();
	}

	/**
	 * Convert a post without saving it.
	 *
	 * @param int $id Post.
	 * @return array<string,mixed>|WP_Error
	 */
	public function preview( int $id ) {
		$source = $this->site->source( $id );
		return '' === $source ? $this->nothing() : $this->site->convert( $source, false, $id )['report'];
	}

	/**
	 * Convert a post and save it.
	 *
	 * @param int $id Post.
	 * @return array<string,mixed>|WP_Error
	 */
	public function convert( int $id ) {
		$source = $this->site->source( $id );
		if ( '' === $source ) {
			return $this->nothing();
		}
		$result = $this->site->convert( $source, true, $id );
		$saved  = $this->site->save( get_post( $id ), $result['content'], $result['css'] );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		Kheroa_Core_Icons::persist();
		Kheroa_Core_Convert_Families::import( $this->site->uploaded(), true, true );
		return $result['report'];
	}

	/**
	 * Put back the original content of a post.
	 *
	 * @param int $id Post.
	 * @return bool
	 */
	public function restore( int $id ): bool {
		return $this->site->restore( $id );
	}

	/**
	 * Saved templates, in the order to create them. One that has several places
	 * in the theme, such as the home and the archives, is a single row.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function templates(): array {
		$done = $this->site->converted();
		$out  = array();
		foreach ( $this->site->ordered_templates() as $item ) {
			$id    = (int) $item['id'];
			$place = 'pattern' === $item['plan'] ? '' : (string) $item['slug'];
			if ( isset( $out[ $id ] ) ) {
				$out[ $id ]['place'] = implode( ', ', array_unique( array_filter( array( $out[ $id ]['place'], $place ) ) ) );
				continue;
			}
			$out[ $id ] = array(
				'id'    => $id,
				'title' => (string) $item['title'],
				'type'  => (string) $item['type'],
				'kind'  => (string) $item['plan'],
				'place' => $place,
				'made'  => (int) ( $done[ $id ] ?? 0 ),
			);
		}
		return array_values( $out );
	}

	/**
	 * Create the pattern, part or template of a saved template, in each of its places.
	 *
	 * @param int  $id    Saved template.
	 * @param bool $theme Use it in the active theme.
	 * @return array<string,mixed>|WP_Error
	 */
	public function create( int $id, bool $theme ) {
		$report = null;
		foreach ( $this->site->ordered_templates() as $item ) {
			// Without a free place in the theme, once is enough.
			if ( (int) $item['id'] !== $id || null !== $report && ( ! $theme || 'template' !== $item['plan'] || Kheroa_Core_Convert_Templates::existing( 'wp_template', $item['slug'] ) ) ) { // phpcs:ignore Generic.CodeAnalysis.RequireExplicitBooleanOperatorPrecedence.MissingParentheses -- The second part is one condition.
				continue;
			}
			$made = $this->site->create( $item, $theme );
			if ( is_wp_error( $made ) ) {
				return $made;
			}
			$report = $report ?? $made['report'];
		}
		if ( null === $report ) {
			return $this->nothing();
		}
		Kheroa_Core_Convert_Families::import( $this->site->uploaded(), true, true );
		return $report;
	}

	/**
	 * Global design, without importing it.
	 *
	 * @return array<string,mixed>
	 */
	public function design(): array {
		// First the styles: reading them is what finds the fonts.
		$data = $this->site->global_styles();
		return array(
			'colors' => array_values( $this->site->palette() ),
			'fonts'  => Kheroa_Core_Convert_Families::import( $this->site->uploaded(), false ),
			'data'   => $data,
		);
	}

	/**
	 * Import the global design.
	 *
	 * @param bool $parts Not used: these converters bring them with the templates.
	 * @return true|WP_Error
	 */
	public function import_design( bool $parts ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Same signature in every converter.
		$done = $this->site->import_design();
		return is_wp_error( $done ) ? $done : true;
	}

	/**
	 * Put back the Global Styles from before the import.
	 *
	 * @return bool
	 */
	public function restore_design(): bool {
		return $this->site->restore_design();
	}
}
