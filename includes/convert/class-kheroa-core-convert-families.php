<?php
/**
 * Font families of a converted site.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Collects the families that the converted content uses and registers them as
 * fonts of the site.
 */
class Kheroa_Core_Convert_Families {

	/**
	 * Families of the operating system: nothing to download.
	 */
	private const SYSTEM = array(
		'Arial'           => 'Arial, Helvetica, sans-serif',
		'Tahoma'          => 'Tahoma, Geneva, sans-serif',
		'Verdana'         => 'Verdana, Geneva, sans-serif',
		'Helvetica'       => 'Helvetica, Arial, sans-serif',
		'Helvetica Neue'  => '"Helvetica Neue", Helvetica, Arial, sans-serif',
		'Lucida Grande'   => '"Lucida Grande", "Lucida Sans Unicode", sans-serif',
		'Times New Roman' => '"Times New Roman", Times, serif',
		'Trebuchet MS'    => '"Trebuchet MS", Helvetica, sans-serif',
		'Georgia'         => 'Georgia, "Times New Roman", serif',
		'Courier New'     => '"Courier New", Courier, monospace',
		'Impact'          => 'Impact, Charcoal, sans-serif',
	);

	/**
	 * Start of the preset slugs: the name of the builder.
	 *
	 * @var string
	 */
	public static string $prefix = 'imported';

	/**
	 * Families seen: name → variants ("700:italic").
	 *
	 * @var array<string,array<string,bool>>
	 */
	private static array $seen = array();

	/**
	 * First family of a CSS value, without quotes.
	 *
	 * @param string $value font-family.
	 * @return string
	 */
	public static function family( string $value ): string {
		$name = trim( explode( ',', $value )[0], " \t\n\r\"'" );
		return '' === $name || str_contains( $name, '(' ) || in_array( strtolower( $name ), array( 'inherit', 'initial', 'unset', 'default', 'none', 'serif', 'sans-serif', 'monospace', 'cursive', 'system-ui', '-apple-system' ), true ) ? '' : $name;
	}

	/**
	 * Preset slug of a family. Families that the theme already has keep the theme's.
	 *
	 * @param string $family Family.
	 * @return string
	 */
	public static function slug( string $family ): string {
		static $theme = null;
		if ( null === $theme ) {
			$theme = array();
			$data  = WP_Theme_JSON_Resolver::get_theme_data()->get_raw_data();
			$own   = Kheroa_Core_Imported::get( 'fonts' );
			foreach ( (array) ( $data['settings']['typography']['fontFamilies']['theme'] ?? array() ) as $font ) {
				$name = self::family( (string) ( $font['fontFamily'] ?? '' ) );
				if ( ! empty( $font['fontFace'] ) && ! isset( $own[ $font['slug'] ] ) ) {
					$theme[ strtolower( $name ) ] = (string) $font['slug'];
				}
			}
		}
		return $theme[ strtolower( $family ) ] ?? self::$prefix . '-' . _wp_to_kebab_case( sanitize_title( $family ) );
	}

	/**
	 * Remember a family with its weight and style.
	 *
	 * @param array<string,string> $css Declarations.
	 * @return void
	 */
	public static function see( array $css ): void {
		$family = self::family( (string) ( $css['font-family'] ?? '' ) );
		if ( '' === $family ) {
			return;
		}
		$weight = array(
			'normal' => '400',
			'bold'   => '700',
		)[ $css['font-weight'] ?? '' ] ?? (string) ( $css['font-weight'] ?? '' );
		$style  = in_array( $css['font-style'] ?? '', array( 'italic', 'oblique' ), true ) ? 'italic' : 'normal';

		self::$seen[ $family ][ ( preg_match( '/^[1-9]00$/', $weight ) ? $weight : '400' ) . ':' . $style ] = true;
	}

	/**
	 * Register every family seen as a font of the site.
	 *
	 * @param array<string,array<int,array<string,mixed>>> $uploaded Files of the site: family → faces.
	 * @param bool                                         $write    Download and save.
	 * @param bool                                         $missing  Only the ones that the site does not have yet.
	 * @return array<string,string> Family → theme, system, uploaded, google, incomplete or not-found.
	 */
	public static function import( array $uploaded, bool $write, bool $missing = false ): array {
		$report = array();
		$fonts  = array();
		$have   = Kheroa_Core_Imported::get( 'fonts' );
		// Families that a previous import left without some of their files: any import completes them.
		$pending = array_filter( Kheroa_Core_Imported::get( 'fonts_pending' ) );
		foreach ( $write ? $pending : array() as $slug => $font ) {
			if ( str_starts_with( (string) $slug, self::$prefix . '-' ) ) {
				self::$seen[ $font['name'] ] = ( self::$seen[ $font['name'] ] ?? array() ) + $font['variants'];
			}
		}
		$marks = array();
		ksort( self::$seen );
		foreach ( self::$seen as $family => $variants ) {
			$slug = self::slug( $family );
			if ( ! str_starts_with( $slug, self::$prefix . '-' ) ) {
				$report[ $family ] = 'theme';
				continue;
			}
			if ( $missing && isset( $have[ $slug ] ) && ! isset( $pending[ $slug ] ) ) {
				continue;
			}
			// Bold and italic text inside any paragraph.
			$variants += array(
				'400:normal' => true,
				'700:normal' => true,
				'400:italic' => true,
			);
			$font      = array( 'name' => $family );
			if ( isset( self::SYSTEM[ $family ] ) ) {
				$report[ $family ]  = 'system';
				$font['fontFamily'] = self::SYSTEM[ $family ];
			} else {
				$faces             = $uploaded[ $family ] ?? Kheroa_Core_Convert_Fonts::google( $family, array_keys( $variants ), $write );
				$failed            = ! isset( $uploaded[ $family ] ) && in_array( $family, Kheroa_Core_Convert_Fonts::failed(), true );
				$report[ $family ] = isset( $uploaded[ $family ] ) ? 'uploaded' : ( $failed ? 'incomplete' : ( $faces ? 'google' : 'not-found' ) );
				$marks[ $slug ]    = $failed ? array(
					'name'     => $family,
					'variants' => $variants,
				) : array();
				if ( $failed && count( $have[ $slug ]['fontFace'] ?? array() ) > count( $faces ) ) {
					// What the site already had is better than what arrived now.
					$faces = $have[ $slug ]['fontFace'];
				}
				$font['fontFamily'] = ( str_contains( $family, ' ' ) ? '"' . $family . '"' : $family ) . ', sans-serif';
				if ( $faces ) {
					$font['fontFace'] = $faces;
				}
			}
			$fonts[ $slug ] = $font;
		}
		if ( $write && $fonts ) {
			Kheroa_Core_Imported::add( 'fonts', $fonts );
			if ( $pending || array_filter( $marks ) ) {
				Kheroa_Core_Imported::add( 'fonts_pending', $marks );
			}
			wp_clean_theme_json_cache();
		}
		return $report;
	}
}
