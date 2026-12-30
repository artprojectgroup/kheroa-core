<?php
/**
 * Shared helpers for the server render of Kheroa Core blocks.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanitisers and SVG builders used by several render.php files.
 */
class Kheroa_Core_Render {

	/**
	 * A CSS colour, or empty. Theme presets are accepted as variables.
	 *
	 * WordPress drops custom properties with rgb() or hsl() from the style of a block: they become hexadecimal.
	 *
	 * @param string $value Colour.
	 * @return string
	 */
	public static function color( string $value ): string {
		$value = trim( $value );
		if ( preg_match( '/^(rgb|hsl)a?\(\s*([\d.]+)(?:deg)?\s*[,\s]\s*([\d.]+)%?\s*[,\s]\s*([\d.]+)%?\s*(?:[,\/]\s*([\d.]+)(%?)\s*)?\)$/i', $value, $m ) ) {
			$rgb = array( (float) $m[2], (float) $m[3], (float) $m[4] );
			if ( 'hsl' === strtolower( $m[1] ) ) {
				$light = min( 100, $rgb[2] ) / 100;
				$range = min( 100, $rgb[1] ) / 100 * min( $light, 1 - $light );
				$rgb   = array_map(
					static function ( int $n ) use ( $rgb, $light, $range ): float {
						$k = fmod( $n + $rgb[0] / 30, 12 );
						return 255 * ( $light - $range * max( -1, min( $k - 3, 9 - $k, 1 ) ) );
					},
					array( 0, 8, 4 )
				);
			}
			$alpha = isset( $m[5] ) ? min( 1, (float) $m[5] / ( '%' === $m[6] ? 100 : 1 ) ) : 1.0;
			return vsprintf( '#%02X%02X%02X', array_map( static fn( float $n ): int => (int) round( min( 255, $n ) ), $rgb ) ) . ( $alpha < 1 ? sprintf( '%02X', (int) round( $alpha * 255 ) ) : '' );
		}
		if ( preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\)|hsla?\([\d\s.,%deg]+\)|var\(--wp--preset--color--[a-z0-9-]+\)|transparent|currentcolor)$/i', $value ) ) {
			return $value;
		}
		return '';
	}

	/**
	 * A CSS length, or empty.
	 *
	 * @param string $value Length.
	 * @return string
	 */
	public static function length( string $value ): string {
		$value = trim( $value );
		if ( is_numeric( $value ) ) {
			return (float) $value . 'px';
		}
		return preg_match( '/^\d*\.?\d+(px|em|rem|%|vw|vh|svh|dvh)$/', $value ) ? $value : '';
	}

	/**
	 * Inline style from property → value pairs, skipping empty values.
	 *
	 * @param array<string,string> $props Properties.
	 * @return string
	 */
	public static function style( array $props ): string {
		$out = array();
		foreach ( $props as $property => $value ) {
			if ( '' !== (string) $value ) {
				$out[] = $property . ':' . $value;
			}
		}
		return implode( ';', $out );
	}

	/**
	 * Path data for the text-path block, in a 0 0 500 200 view box (circle,
	 * star and heart use 0 0 300 300).
	 *
	 * @param string $type Path type.
	 * @return array{0:string,1:string} View box and path.
	 */
	public static function text_path( string $type ): array {
		$paths = array(
			'wave_1'     => array( '0 0 500 200', 'M10,120 C90,40 170,40 250,120 S410,200 490,120' ),
			'wave_2'     => array( '0 0 500 200', 'M10,100 C60,40 110,40 160,100 S260,160 310,100 S430,40 490,100' ),
			'arc'        => array( '0 0 500 200', 'M20,180 Q250,-20 480,180' ),
			'arc_bottom' => array( '0 0 500 200', 'M20,20 Q250,220 480,20' ),
			'circle'     => array( '0 0 300 300', 'M150,30 a120,120 0 1,1 -0.1,0 Z' ),
			'oval'       => array( '0 0 500 300', 'M250,40 a220,110 0 1,1 -0.1,0 Z' ),
			'star'       => array( '0 0 300 300', 'M150,20 L185,115 L285,115 L205,175 L235,275 L150,215 L65,275 L95,175 L15,115 L115,115 Z' ),
			'heart'      => array( '0 0 300 300', 'M150,270 C40,190 10,130 40,80 C70,30 130,40 150,90 C170,40 230,30 260,80 C290,130 260,190 150,270 Z' ),
		);
		return $paths[ $type ] ?? $paths['wave_1'];
	}

	/**
	 * Path data for the shape-divider block in a 0 0 1000 100 view box, drawn
	 * as the filled part at the bottom edge.
	 *
	 * @param string $shape Shape.
	 * @return string
	 */
	public static function divider_path( string $shape ): string {
		$shapes = array(
			'triangle'        => 'M0,100 L0,100 L470,100 L500,70 L530,100 L1000,100 Z',
			'bigtriangle'     => 'M0,100 L500,0 L1000,100 Z',
			'slant'           => 'M0,100 L1000,0 L1000,100 Z',
			'rounded-split'   => 'M0,100 L0,60 Q0,90 30,90 L470,90 Q500,90 500,60 Q500,90 530,90 L970,90 Q1000,90 1000,60 L1000,100 Z',
			'curved'          => 'M0,100 Q500,-40 1000,100 Z',
			'big-half-circle' => 'M0,100 C200,0 800,0 1000,100 Z',
			'horizon'         => 'M0,100 L0,70 Q250,40 500,70 T1000,70 L1000,100 Z',
			'hills'           => 'M0,100 L0,60 C150,10 300,90 450,50 C600,10 750,90 1000,40 L1000,100 Z',
			'hills_opacity'   => 'M0,100 L0,60 C150,10 300,90 450,50 C600,10 750,90 1000,40 L1000,100 Z',
			'waves'           => 'M0,100 L0,50 C125,0 250,100 375,50 C500,0 625,100 750,50 C875,0 1000,80 1000,50 L1000,100 Z',
			'waves_opacity'   => 'M0,100 L0,50 C125,0 250,100 375,50 C500,0 625,100 750,50 C875,0 1000,80 1000,50 L1000,100 Z',
			'clouds'          => 'M0,100 L0,70 A40,30 0 0,1 80,60 A50,40 0 0,1 180,55 A45,35 0 0,1 270,65 A60,45 0 0,1 390,55 A50,40 0 0,1 490,60 A45,35 0 0,1 580,65 A60,45 0 0,1 700,55 A50,40 0 0,1 800,60 A45,35 0 0,1 890,65 A55,40 0 0,1 1000,60 L1000,100 Z',
			'pyramids'        => 'M0,100 L100,40 L200,100 L300,30 L400,100 L500,20 L600,100 L700,30 L800,100 L900,40 L1000,100 Z',
			'paper'           => 'M0,100 L0,80 L60,70 L120,85 L200,65 L270,82 L350,68 L430,84 L510,66 L590,83 L670,69 L750,85 L830,67 L910,82 L1000,72 L1000,100 Z',
			'grunge'          => 'M0,100 L0,75 L40,80 L70,62 L110,78 L160,58 L190,74 L240,60 L280,79 L330,55 L380,77 L420,63 L470,81 L520,57 L560,76 L610,61 L660,80 L700,59 L750,77 L800,62 L850,79 L900,58 L950,75 L1000,64 L1000,100 Z',
			'circles'         => 'M0,100 L0,80 A50,50 0 0,1 100,80 A50,50 0 0,1 200,80 A50,50 0 0,1 300,80 A50,50 0 0,1 400,80 A50,50 0 0,1 500,80 A50,50 0 0,1 600,80 A50,50 0 0,1 700,80 A50,50 0 0,1 800,80 A50,50 0 0,1 900,80 A50,50 0 0,1 1000,80 L1000,100 Z',
			'squares'         => 'M0,100 L0,70 L100,70 L100,40 L200,40 L200,70 L300,70 L300,40 L400,40 L400,70 L500,70 L500,40 L600,40 L600,70 L700,70 L700,40 L800,40 L800,70 L900,70 L900,40 L1000,40 L1000,100 Z',
		);
		return $shapes[ $shape ] ?? $shapes['triangle'];
	}

	/**
	 * Share URL for a network, or empty when unknown.
	 *
	 * @param string $network Network.
	 * @param string $url     Page URL.
	 * @param string $title   Title.
	 * @param string $text    Description.
	 * @return string
	 */
	public static function share_url( string $network, string $url, string $title, string $text ): string {
		$u   = rawurlencode( $url );
		$t   = rawurlencode( $title );
		$map = array(
			'facebook'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
			'x'         => 'https://x.com/intent/post?url=' . $u . '&text=' . $t,
			'twitter'   => 'https://x.com/intent/post?url=' . $u . '&text=' . $t,
			'bluesky'   => 'https://bsky.app/intent/compose?text=' . rawurlencode( $title . ' ' . $url ),
			'threads'   => 'https://www.threads.net/intent/post?text=' . rawurlencode( $title . ' ' . $url ),
			'mastodon'  => 'https://mastodonshare.com/?url=' . $u . '&text=' . $t,
			'linkedin'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u,
			'reddit'    => 'https://www.reddit.com/submit?url=' . $u . '&title=' . $t,
			'whatsapp'  => 'https://api.whatsapp.com/send?text=' . rawurlencode( $title . ' ' . $url ),
			'telegram'  => 'https://t.me/share/url?url=' . $u . '&text=' . $t,
			'tumblr'    => 'https://www.tumblr.com/widgets/share/tool?canonicalUrl=' . $u . '&title=' . $t . '&caption=' . rawurlencode( $text ),
			'pinterest' => 'https://pinterest.com/pin/create/button/?url=' . $u . '&description=' . $t,
			'vk'        => 'https://vk.com/share.php?url=' . $u . '&title=' . $t,
			'xing'      => 'https://www.xing.com/spi/shares/new?url=' . $u,
			'email'     => 'mailto:?subject=' . $t . '&body=' . $u,
		);
		return $map[ $network ] ?? '';
	}

	/**
	 * Font Awesome icon name used for a share network.
	 *
	 * @param string $network Network.
	 * @return string
	 */
	public static function share_icon( string $network ): string {
		$icons = array(
			'facebook'  => 'fa-facebook-f fab',
			'x'         => 'fa-x-twitter fab',
			'twitter'   => 'fa-x-twitter fab',
			'bluesky'   => 'fa-bluesky fab',
			'threads'   => 'fa-threads fab',
			'mastodon'  => 'fa-mastodon fab',
			'linkedin'  => 'fa-linkedin-in fab',
			'reddit'    => 'fa-reddit-alien fab',
			'whatsapp'  => 'fa-whatsapp fab',
			'telegram'  => 'fa-telegram-plane fab',
			'tumblr'    => 'fa-tumblr fab',
			'pinterest' => 'fa-pinterest-p fab',
			'vk'        => 'fa-vk fab',
			'xing'      => 'fa-xing fab',
			'email'     => 'fa-envelope fas',
		);
		return $icons[ $network ] ?? 'fa-share-alt fas';
	}

	/**
	 * Default colours for chart series, from the theme palette when present.
	 *
	 * @param int $i Series index.
	 * @return string
	 */
	public static function series_color( int $i ): string {
		$colors = array( 'var(--wp--preset--color--primary,#2e7d4f)', 'var(--wp--preset--color--secondary,#7fb685)', 'var(--wp--preset--color--accent,#c9a227)', '#4f8fba', '#b5555d', '#8a6fb3', '#5aa39c', '#d08c48' );
		return $colors[ $i % count( $colors ) ];
	}

	/**
	 * Chart as SVG. Pie, doughnut and polar area draw the first dataset;
	 * radar is drawn as lines.
	 *
	 * @param string                         $type     bar|horizontalBar|line|area|pie|doughnut|polarArea|radar.
	 * @param array<int,string>              $labels   X labels.
	 * @param array<int,array<string,mixed>> $datasets Datasets: label, values, colors (array), border.
	 * @return string
	 */
	public static function chart_svg( string $type, array $labels, array $datasets ): string {
		$w   = 600;
		$h   = 320;
		$svg = '';
		if ( in_array( $type, array( 'pie', 'doughnut', 'polarArea' ), true ) ) {
			$set    = $datasets[0] ?? array( 'values' => array() );
			$values = array_map( 'floatval', (array) $set['values'] );
			$total  = array_sum( array_map( 'abs', $values ) );
			if ( $total <= 0 ) {
				return '';
			}
			$cx    = 300;
			$cy    = 160;
			$r     = 140;
			$angle = -M_PI / 2;
			$max   = max( $values );
			foreach ( $values as $i => $v ) {
				$sweep  = 'polarArea' === $type ? 2 * M_PI / count( $values ) : 2 * M_PI * abs( $v ) / $total;
				$rad    = 'polarArea' === $type && $max > 0 ? $r * abs( $v ) / $max : $r;
				$x1     = $cx + $rad * cos( $angle );
				$y1     = $cy + $rad * sin( $angle );
				$x2     = $cx + $rad * cos( $angle + $sweep );
				$y2     = $cy + $rad * sin( $angle + $sweep );
				$large  = $sweep > M_PI ? 1 : 0;
				$fill   = self::color( (string) ( $set['colors'][ $i ] ?? '' ) );
				$fill   = '' !== $fill ? $fill : self::series_color( $i );
				$path   = $sweep >= 2 * M_PI - 0.0001
					? sprintf( 'M%1$.2f,%2$.2f a%3$.2f,%3$.2f 0 1,1 -0.01,0 Z', $cx, $cy - $rad, $rad )
					: sprintf( 'M%1$d,%2$d L%3$.2f,%4$.2f A%5$.2f,%5$.2f 0 %6$d,1 %7$.2f,%8$.2f Z', $cx, $cy, $x1, $y1, $rad, $large, $x2, $y2 );
				$svg   .= '<path d="' . esc_attr( $path ) . '" fill="' . esc_attr( $fill ) . '" stroke="var(--wp--preset--color--base,#fff)" stroke-width="2"><title>' . esc_html( ( $labels[ $i ] ?? '' ) . ': ' . $v ) . '</title></path>';
				$angle += $sweep;
			}
			if ( 'doughnut' === $type ) {
				$svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="70" fill="var(--wp--preset--color--base,#fff)"/>';
			}
			return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-hidden="true" focusable="false">' . $svg . '</svg>';
		}

		$all = array();
		foreach ( $datasets as $set ) {
			$all = array_merge( $all, array_map( 'floatval', (array) $set['values'] ) );
		}
		if ( ! $all ) {
			return '';
		}
		$max   = max( 0, max( $all ) );
		$min   = min( 0, min( $all ) );
		$max   = $max === $min ? $min + 1 : $max;
		$count = max( count( $labels ), max( array_map( static fn( $s ) => count( (array) $s['values'] ), $datasets ) ) );
		$left  = 40;
		$top   = 10;
		$pw    = $w - $left - 10;
		$ph    = $h - $top - 30;
		$hor   = 'horizontalBar' === $type;
		$scale = static fn( float $v ): float => ( $v - $min ) / ( $max - $min );
		// Grid and axis labels.
		for ( $g = 0; $g <= 4; $g++ ) {
			$val = $min + ( $max - $min ) * $g / 4;
			if ( $hor ) {
				$x    = $left + $pw * $g / 4;
				$svg .= '<line x1="' . $x . '" y1="' . $top . '" x2="' . $x . '" y2="' . ( $top + $ph ) . '" class="grid"/><text x="' . $x . '" y="' . ( $h - 8 ) . '" text-anchor="middle">' . esc_html( (string) round( $val, 2 ) ) . '</text>';
			} else {
				$y    = $top + $ph - $ph * $g / 4;
				$svg .= '<line x1="' . $left . '" y1="' . $y . '" x2="' . ( $left + $pw ) . '" y2="' . $y . '" class="grid"/><text x="' . ( $left - 6 ) . '" y="' . ( $y + 4 ) . '" text-anchor="end">' . esc_html( (string) round( $val, 2 ) ) . '</text>';
			}
		}
		$slot = ( $hor ? $ph : $pw ) / max( 1, $count );
		foreach ( $labels as $i => $label ) {
			$pos  = ( $hor ? $top : $left ) + $slot * ( $i + 0.5 );
			$svg .= $hor
				? '<text x="' . ( $left - 6 ) . '" y="' . round( $pos + 4, 2 ) . '" text-anchor="end">' . esc_html( $label ) . '</text>'
				: '<text x="' . round( $pos, 2 ) . '" y="' . ( $h - 8 ) . '" text-anchor="middle">' . esc_html( $label ) . '</text>';
		}
		$n = count( $datasets );
		foreach ( $datasets as $d => $set ) {
			$values = array_map( 'floatval', (array) $set['values'] );
			$color  = self::color( (string) ( $set['colors'][0] ?? '' ) );
			$color  = '' !== $color ? $color : self::series_color( $d );
			$border = self::color( (string) ( $set['border'] ?? '' ) );
			$border = '' !== $border ? $border : $color;
			if ( in_array( $type, array( 'bar', 'horizontalBar' ), true ) ) {
				$bw = $slot * 0.8 / max( 1, $n );
				foreach ( $values as $i => $v ) {
					$fill = self::color( (string) ( $set['colors'][ $i ] ?? '' ) );
					$fill = '' !== $fill && 1 === $n ? $fill : $color;
					$a    = $scale( 0 );
					$b    = $scale( $v );
					$off  = $slot * ( $i + 0.1 ) + $bw * $d;
					$rect = $hor
						? sprintf( 'x="%.2f" y="%.2f" width="%.2f" height="%.2f"', $left + $pw * min( $a, $b ), $top + $off, $pw * abs( $b - $a ), $bw )
						: sprintf( 'x="%.2f" y="%.2f" width="%.2f" height="%.2f"', $left + $off, $top + $ph - $ph * max( $a, $b ), $bw, $ph * abs( $b - $a ) );
					$svg .= '<rect ' . $rect . ' fill="' . esc_attr( $fill ) . '"><title>' . esc_html( ( $set['label'] ?? '' ) . ' ' . ( $labels[ $i ] ?? '' ) . ': ' . $v ) . '</title></rect>';
				}
				continue;
			}
			$points = array();
			foreach ( $values as $i => $v ) {
				$points[] = round( $left + $slot * ( $i + 0.5 ), 2 ) . ',' . round( $top + $ph - $ph * $scale( $v ), 2 );
			}
			if ( 'area' === $type && $points ) {
				$svg .= '<polygon points="' . esc_attr( round( $left + $slot * 0.5, 2 ) . ',' . ( $top + $ph ) . ' ' . implode( ' ', $points ) . ' ' . round( $left + $slot * ( count( $values ) - 0.5 ), 2 ) . ',' . ( $top + $ph ) ) . '" fill="' . esc_attr( $color ) . '" fill-opacity=".25"/>';
			}
			$svg .= '<polyline points="' . esc_attr( implode( ' ', $points ) ) . '" fill="none" stroke="' . esc_attr( $border ) . '" stroke-width="3"/>';
			foreach ( $points as $i => $p ) {
				list( $x, $y ) = explode( ',', $p );
				$svg          .= '<circle cx="' . $x . '" cy="' . $y . '" r="4" fill="' . esc_attr( $border ) . '"><title>' . esc_html( ( $set['label'] ?? '' ) . ' ' . ( $labels[ $i ] ?? '' ) . ': ' . $values[ $i ] ) . '</title></circle>';
			}
		}
		return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-hidden="true" focusable="false">' . $svg . '</svg>';
	}
}
