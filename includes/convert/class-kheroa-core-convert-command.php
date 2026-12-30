<?php
/**
 * WP-CLI commands that every page builder converter has.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert the content of a page builder to blocks. Everything is a preview unless you add --write, which needs an active license.
 *
 * Recommended order: design, templates and convert.
 */
class Kheroa_Core_Convert_Command {

	/**
	 * Set the site and the check of the license.
	 *
	 * @param Kheroa_Core_Convert_Site $site  Site.
	 * @param callable                 $check Stops the command without a license.
	 */
	public function __construct( private Kheroa_Core_Convert_Site $site, private $check ) {}

	/**
	 * Convert pages and posts made with the page builder.
	 *
	 * ## OPTIONS
	 *
	 * [<id>...]
	 * : Post IDs.
	 *
	 * [--all]
	 * : Every post made with the page builder, except its own templates.
	 *
	 * [--format=<format>]
	 * : Output: report, blocks or json (both and the styles).
	 * ---
	 * default: report
	 * options:
	 *   - report
	 *   - blocks
	 *   - json
	 * ---
	 *
	 * [--write]
	 * : Save the converted content. The original is kept and restore puts it back.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * @param array<int,string>    $args  Positional arguments.
	 * @param array<string,string> $assoc Options.
	 * @return void
	 */
	public function convert( array $args, array $assoc ): void {
		$ids = ! empty( $assoc['all'] ) ? $this->site->ids() : array_map( 'intval', $args );
		if ( ! $ids ) {
			WP_CLI::error( ! empty( $assoc['all'] ) ? 'Nothing to convert.' : 'Give a post ID or use --all.' );
		}
		$write = ! empty( $assoc['write'] );
		if ( $write ) {
			call_user_func( $this->check );
			WP_CLI::confirm( sprintf( 'Replace the content of %d posts with blocks?', count( $ids ) ), $assoc );
		}
		$own  = array_column( $this->site->templates(), 'id' );
		$done = 0;
		foreach ( $ids as $id ) {
			$post   = get_post( $id );
			$source = $post ? $this->site->source( $id ) : '';
			if ( '' === $source ) {
				WP_CLI::warning( sprintf( '%d has no content of %s.', $id, $this->site->name ) );
				continue;
			}
			if ( $write && in_array( $id, $own, true ) ) {
				WP_CLI::warning( sprintf( '%d is a template: use the templates command.', $id ) );
				continue;
			}
			$result = $this->site->convert( $source, $write, $id );
			if ( $write ) {
				$saved = $this->site->save( $post, $result['content'], $result['css'] );
				if ( is_wp_error( $saved ) ) {
					WP_CLI::warning( sprintf( '%d: %s', $id, $saved->get_error_message() ) );
					continue;
				}
				Kheroa_Core_Icons::persist();
				++$done;
				WP_CLI::log( sprintf( 'Converted %d "%s".', $id, $post->post_title ) );
			}
			if ( ! $write || 1 === count( $ids ) || ( isset( $assoc['format'] ) && 'report' !== $assoc['format'] ) ) {
				$this->output( $result, $assoc['format'] ?? 'report' );
			}
		}
		if ( $write ) {
			if ( ! $done ) {
				WP_CLI::error( 'Nothing converted.' );
			}
			Kheroa_Core_Convert_Families::import( $this->site->uploaded(), true, true );
			WP_CLI::success( sprintf( '%d converted. Undo one with: wp %s restore <id>', $done, $this->site->slug ) );
		}
	}

	/**
	 * Put back the original content of converted posts.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Post IDs.
	 *
	 * @param array<int,string> $args Positional arguments.
	 * @return void
	 */
	public function restore( array $args ): void {
		foreach ( $args as $id ) {
			if ( $this->site->restore( (int) $id ) ) {
				WP_CLI::success( sprintf( '%d: original content restored.', $id ) );
			} else {
				WP_CLI::warning( sprintf( '%d: no original content stored.', $id ) );
			}
		}
	}

	/**
	 * Import the global design into Global Styles: colours, fonts, text,
	 * headings, links, buttons and logo.
	 *
	 * Google fonts are downloaded to the site. The previous Global Styles are
	 * kept and --restore puts them back.
	 *
	 * ## OPTIONS
	 *
	 * [--write]
	 * : Save it. Without it, only shows what would be imported.
	 *
	 * [--restore]
	 * : Put back the Global Styles saved before the import.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * @param array<int,string>    $args  Positional arguments.
	 * @param array<string,string> $assoc Options.
	 * @return void
	 */
	public function design( array $args, array $assoc ): void {
		if ( ! empty( $assoc['restore'] ) ) {
			$this->site->restore_design() ? WP_CLI::success( 'Previous Global Styles restored.' ) : WP_CLI::error( 'No saved Global Styles to restore.' );
			return;
		}
		if ( empty( $assoc['write'] ) ) {
			$this->json(
				array(
					'colors' => $this->site->palette(),
					'styles' => $this->site->global_styles(),
					'fonts'  => Kheroa_Core_Convert_Families::import( $this->site->uploaded(), false ),
				)
			);
			return;
		}
		call_user_func( $this->check );
		WP_CLI::confirm( sprintf( 'Replace the Global Styles of the active theme with the design of %s?', $this->site->name ), $assoc );
		$report = $this->site->import_design();
		if ( is_wp_error( $report ) ) {
			WP_CLI::error( $report );
		}
		$this->json( $report );
		WP_CLI::success( sprintf( 'Design imported. Undo with: wp %s design --restore', $this->site->slug ) );
	}

	/**
	 * Import only the fonts that the design and the pages use.
	 *
	 * ## OPTIONS
	 *
	 * [--write]
	 * : Download and save them. Without it, only lists them.
	 *
	 * @param array<int,string>    $args  Positional arguments.
	 * @param array<string,string> $assoc Options.
	 * @return void
	 */
	public function fonts( array $args, array $assoc ): void {
		if ( ! empty( $assoc['write'] ) ) {
			call_user_func( $this->check );
		}
		$this->site->global_styles();
		foreach ( array_merge( $this->site->ids(), array_column( $this->site->templates(), 'id' ) ) as $id ) {
			// Converting without saving is what finds the fonts of each page.
			$this->site->convert( $this->site->source( (int) $id ), false, (int) $id );
		}
		$this->json( Kheroa_Core_Convert_Families::import( $this->site->uploaded(), ! empty( $assoc['write'] ) ) );
	}

	/**
	 * Import only the global colours.
	 *
	 * ## OPTIONS
	 *
	 * [--write]
	 * : Save them. Without it, only lists them.
	 *
	 * @param array<int,string>    $args  Positional arguments.
	 * @param array<string,string> $assoc Options.
	 * @return void
	 */
	public function palette( array $args, array $assoc ): void {
		if ( empty( $assoc['write'] ) ) {
			$this->json( $this->site->palette() );
			return;
		}
		call_user_func( $this->check );
		WP_CLI::success( sprintf( '%d colours imported.', $this->site->import_palette() ) );
	}

	/**
	 * Convert saved templates to synced patterns, template parts and block templates.
	 *
	 * Run it before converting the pages, so they link to the patterns instead
	 * of repeating them. Templates already converted are skipped, and a
	 * template that you have edited in the Site Editor is never overwritten.
	 *
	 * ## OPTIONS
	 *
	 * [<id>...]
	 * : Only these templates.
	 *
	 * [--theme]
	 * : Use the header, footer and templates in the active theme. Without it, they are left as template parts to place by hand.
	 *
	 * [--write]
	 * : Create them. Without it, only lists the plan.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * @param array<int,string>    $args  Positional arguments.
	 * @param array<string,string> $assoc Options.
	 * @return void
	 */
	public function templates( array $args, array $assoc ): void {
		$theme = ! empty( $assoc['theme'] );
		$done  = $this->site->converted();
		$only  = array_map( 'intval', $args );
		$order = array(
			'pattern'  => 0,
			'part'     => 1,
			'template' => 2,
		);
		$todo  = array();
		$items = array_filter( $this->site->templates(), static fn( $item ) => ! $only || in_array( $item['id'], $only, true ) );
		// Patterns first: parts and templates can have them inside. Within each kind, the order of the site stays.
		$items = array_values( $items );
		uksort( $items, static fn( $a, $b ) => array( $order[ $items[ $a ]['plan'] ], $a ) <=> array( $order[ $items[ $b ]['plan'] ], $b ) );
		foreach ( $items as $item ) {
			$name = sprintf( '%d "%s" (%s)', $item['id'], $item['title'], $item['type'] );
			if ( isset( $done[ $item['id'] ] ) ) {
				WP_CLI::log( sprintf( 'Skipped %s: already converted to %d.', $name, $done[ $item['id'] ] ) );
				continue;
			}
			$todo[] = $item;
			$plan   = ! $theme && 'pattern' !== $item['plan'] ? 'part' : $item['plan'];
			WP_CLI::log(
				sprintf(
					'%s → %s%s.',
					$name,
					array(
						'pattern'  => 'synced pattern',
						'part'     => 'template part',
						'template' => 'template',
					)[ $plan ],
					$theme && '' !== $item['slug'] ? ' "' . $item['slug'] . '"' : ''
				)
			);
			if ( $theme && 'part' === $plan && '' === $item['slug'] ) {
				WP_CLI::log( '  It does not match one template of the theme: place it by hand.' );
			}
		}
		if ( ! $todo ) {
			WP_CLI::success( 'Nothing to convert.' );
			return;
		}
		if ( empty( $assoc['write'] ) ) {
			return;
		}
		call_user_func( $this->check );
		WP_CLI::confirm( sprintf( 'Create %d items?', count( $todo ) ), $assoc );
		foreach ( $todo as $item ) {
			$made = $this->site->create( $item, $theme );
			if ( is_wp_error( $made ) ) {
				WP_CLI::warning( sprintf( '%d: %s', $item['id'], $made->get_error_message() ) );
				continue;
			}
			WP_CLI::log( sprintf( 'Created %s (%d) from %d.', $made['what'], $made['id'], $item['id'] ) );
		}
		Kheroa_Core_Convert_Families::import( $this->site->uploaded(), true, true );
		WP_CLI::success( 'Done. Review them in Appearance → Editor.' );
	}

	/**
	 * Convert an exported file or a file with content of the page builder, without saving anything.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the file.
	 *
	 * [--format=<format>]
	 * : report, blocks or json.
	 * ---
	 * default: report
	 * options:
	 *   - report
	 *   - blocks
	 *   - json
	 * ---
	 *
	 * @param array<int,string>    $args  Positional arguments.
	 * @param array<string,string> $assoc Options.
	 * @return void
	 */
	public function file( array $args, array $assoc ): void {
		if ( ! is_readable( $args[0] ) ) {
			WP_CLI::error( 'File not readable.' );
		}
		$source = $this->site->file( (string) file_get_contents( $args[0] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file given on the command line.
		if ( '' === $source ) {
			WP_CLI::error( sprintf( 'The file has no content of %s.', $this->site->name ) );
		}
		$this->output( $this->site->convert( $source ), $assoc['format'] ?? 'report' );
	}

	/**
	 * Print a result.
	 *
	 * @param array{content:string,css:string,report:array<string,mixed>} $result Result.
	 * @param string                                                      $format report, blocks or json.
	 * @return void
	 */
	private function output( array $result, string $format ): void {
		if ( 'blocks' === $format ) {
			WP_CLI::line( $result['content'] );
			return;
		}
		$this->json( 'json' === $format ? $result : $result['report'] );
	}

	/**
	 * Print data.
	 *
	 * @param mixed $data Data.
	 * @return void
	 */
	private function json( $data ): void {
		WP_CLI::line( (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}
}
