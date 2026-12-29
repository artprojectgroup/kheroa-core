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
	 * @return array<int,array<string,string>> Empty when Google does not have the family.
	 */
	public static function google( string $family, array $variants, bool $download ): array {
		$list = array();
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
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array();
		}
		$dir   = self::dir();
		$faces = array();
		preg_match_all( '#/\*\s*([a-z-]+)\s*\*/\s*@font-face\s*{([^}]*)}#', (string) wp_remote_retrieve_body( $response ), $blocks, PREG_SET_ORDER );
		foreach ( $blocks as $block ) {
			if ( ! in_array( $block[1], array( 'latin', 'latin-ext' ), true ) || ! preg_match( '#src:\s*url\((https://fonts\.gstatic\.com/[^)]+\.woff2)\)#', $block[2], $src ) ) {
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
			if ( $download && ! self::copy( $src[1], $dir['path'], $name ) ) {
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
	 * Download a file unless it is already there.
	 *
	 * @param string $url  Address.
	 * @param string $path Folder.
	 * @param string $name File name.
	 * @return bool Whether the file is on the site.
	 */
	private static function copy( string $url, string $path, string $name ): bool {
		if ( file_exists( $path . '/' . $name ) ) {
			return true;
		}
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$file = wp_mkdir_p( $path ) ? download_url( $url, 30 ) : new WP_Error( 'folder' );
		if ( is_wp_error( $file ) ) {
			return false;
		}
		$done = copy( $file, $path . '/' . $name );
		wp_delete_file( $file );
		return $done;
	}
}
