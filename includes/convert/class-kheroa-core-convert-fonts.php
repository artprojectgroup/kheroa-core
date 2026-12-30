<?php
/**
 * Web fonts for converted sites.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds the files of a Google Fonts family and keeps a copy on the site, so
 * visitors never connect to Google.
 */
class Kheroa_Core_Convert_Fonts {

	/**
	 * Address of a WOFF2 file in the answer of Google Fonts.
	 */
	public const SOURCE = '#src:\s*url\([\'"]?(https://fonts\.gstatic\.com/[^)\'"]+)[\'"]?\)\s*format\([\'"]?woff2[\'"]?\)#';

	/**
	 * Families asked for in this request: whether they failed to arrive whole.
	 *
	 * @var array<string,bool>
	 */
	private static $asked = array();

	/**
	 * Families that were not downloaded whole. A family with some of its files
	 * missing still shows, but in the wrong weight or in italics.
	 *
	 * @return array<int,string>
	 */
	public static function failed(): array {
		return array_map( 'strval', array_keys( array_filter( self::$asked ) ) );
	}

	/**
	 * Every family asked for in this request, with whether it failed.
	 *
	 * @return array<string,bool>
	 */
	public static function asked(): array {
		return self::$asked;
	}

	/**
	 * Note that a family is not whole. Also for the converters with their own download.
	 *
	 * @param string $family Family name.
	 * @return void
	 */
	public static function fail( string $family ): void {
		if ( empty( self::$asked[ $family ] ) && defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::warning( sprintf( 'Google Fonts did not deliver the whole font %s. Try again.', $family ) );
		}
		self::$asked[ $family ] = true;
	}

	/**
	 * Folder of the site for downloaded fonts.
	 *
	 * @return array{path:string,url:string}
	 */
	public static function dir(): array {
		$dir = wp_get_font_dir();
		return array(
			'path' => trailingslashit( $dir['path'] ) . 'kheroa-core',
			'url'  => trailingslashit( $dir['url'] ) . 'kheroa-core',
		);
	}

	/**
	 * Faces of a Google Fonts family, ready for theme.json.
	 *
	 * @param string            $family   Family name.
	 * @param array<int,string> $variants Weight and style: "400:normal", "700:italic".
	 * @param bool              $download Whether to download the files; false only lists them.
	 * @return array<int,array<string,string>> Empty when Google does not have the family or does not answer: see failed().
	 */
	public static function google( string $family, array $variants, bool $download ): array {
		self::$asked[ $family ] = false;
		$list                   = array();
		foreach ( $variants as $variant ) {
			list( $weight, $style ) = explode( ':', $variant . ':normal' );
			$list[]                 = $weight . ( 'italic' === $style ? 'italic' : '' );
		}
		sort( $list );
		// Version 1 of the service ignores the variants that a family lacks; version 2 answers with an error.
		$response = wp_remote_get(
			'https://fonts.googleapis.com/css?family=' . rawurlencode( $family ) . ':' . implode( ',', array_unique( $list ) ) . '&display=swap',
			array(
				'user-agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15',
				'timeout'    => 20,
			)
		);
		$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			// 400 and 404 mean that Google does not have it. Anything else is a failure of the connection.
			if ( ! in_array( $code, array( 400, 404 ), true ) ) {
				self::fail( $family );
			}
			return array();
		}
		$dir   = self::dir();
		$faces = array();
		preg_match_all( '#/\*\s*([a-z-]+)\s*\*/\s*@font-face\s*{([^}]*)}#', (string) wp_remote_retrieve_body( $response ), $blocks, PREG_SET_ORDER );
		foreach ( $blocks as $block ) {
			if ( ! in_array( $block[1], array( 'latin', 'latin-ext' ), true ) ) {
				continue;
			}
			// Now and then Google gives some faces as /l/font?kit=… instead of a .woff2 address. It is the same font.
			if ( ! preg_match( self::SOURCE, $block[2], $src ) ) {
				self::fail( $family );
				continue;
			}
			$weight = preg_match( '/font-weight:\s*(\d+)/', $block[2], $m ) ? $m[1] : '400';
			$style  = preg_match( '/font-style:\s*(\w+)/', $block[2], $m ) ? $m[1] : 'normal';
			$range  = preg_match( '/unicode-range:\s*([^;]+);/', $block[2], $m ) ? trim( $m[1] ) : '';
			if ( isset( $faces[ $src[1] ] ) ) {
				// Variable families use one file for every weight.
				$faces[ $src[1] ]['fontWeight'] = strtok( $faces[ $src[1] ]['fontWeight'], ' ' ) . ' ' . $weight;
				continue;
			}
			$name = sanitize_file_name( sanitize_title( $family ) . '-' . $weight . '-' . $style . '-' . $block[1] . '-' . substr( md5( $src[1] ), 0, 6 ) . '.woff2' );
			if ( $download && ! self::save( $src[1], $dir['path'], $name ) ) {
				self::fail( $family );
				continue;
			}
			$faces[ $src[1] ] = array_filter(
				array(
					'fontFamily'   => $family,
					'fontStyle'    => $style,
					'fontWeight'   => $weight,
					'fontDisplay'  => 'swap',
					'src'          => $dir['url'] . '/' . $name,
					'unicodeRange' => $range,
				)
			);
		}
		return array_values( $faces );
	}

	/**
	 * Keep a copy of a font file, unless it is already there. Also for the
	 * converters with their own download.
	 *
	 * @param string $url  Address.
	 * @param string $path Folder.
	 * @param string $name File name.
	 * @return bool Whether the whole file is on the site.
	 */
	public static function save( string $url, string $path, string $name ): bool {
		$target = $path . '/' . $name;
		if ( self::is_font( $target ) ) {
			return true;
		}
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! wp_mkdir_p( $path ) ) {
			return false;
		}
		// A second try is enough for most failures of the connection.
		for ( $try = 0; $try < 2; $try++ ) {
			$file = download_url( $url, 30 );
			if ( is_wp_error( $file ) ) {
				continue;
			}
			// An error page can arrive as a good answer.
			$done = self::is_font( $file ) && copy( $file, $target );
			wp_delete_file( $file );
			if ( $done ) {
				return true;
			}
		}
		if ( file_exists( $target ) ) {
			// Half a file would pass for the whole one the next time.
			wp_delete_file( $target );
		}
		return false;
	}

	/**
	 * Whether a file is a WOFF2 font.
	 *
	 * @param string $file Path.
	 * @return bool
	 */
	private static function is_font( string $file ): bool {
		return is_file( $file ) && 'wOF2' === file_get_contents( $file, false, null, 0, 4 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	}
}
