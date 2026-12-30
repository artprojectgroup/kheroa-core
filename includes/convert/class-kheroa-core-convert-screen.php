<?php
/**
 * Conversion from the dashboard, inside the screen of each converter.
 *
 * The script of the page asks for one post at a time, so a big site does not
 * run out of time and the conversion can be stopped and continued.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Screen of one converter.
 */
class Kheroa_Core_Convert_Screen {

	private const PER_PAGE = 20;

	/**
	 * What each step needs: the license to save, or permission on the theme.
	 */
	private const STEPS = array(
		'list'      => array(),
		'ids'       => array(),
		'preview'   => array( 'post' ),
		'convert'   => array( 'post', 'license' ),
		'restore'   => array( 'post' ),
		'templates' => array(),
		'create'    => array( 'theme', 'license' ),
		'design'    => array(),
		'import'    => array( 'theme', 'license' ),
		'undo'      => array( 'theme' ),
	);

	/**
	 * Screens by converter.
	 *
	 * @var array<string,self>
	 */
	private static array $screens = array();

	/**
	 * Set the converter.
	 *
	 * @param string   $code    Start of its options, also the one of its AJAX action.
	 * @param callable $tasks   Returns its Kheroa_Core_Convert_Tasks. Called only when needed.
	 * @param callable $license Whether it can save.
	 */
	public function __construct( private string $code, private $tasks, private $license ) {
		self::$screens[ $code ] = $this;
		add_action( 'wp_ajax_' . $code . '_convert', array( $this, 'answer' ) );
	}

	/**
	 * Steps of the converter, with the shared classes that they extend already loaded.
	 *
	 * @return Kheroa_Core_Convert_Tasks
	 */
	private function tasks(): Kheroa_Core_Convert_Tasks {
		kheroa_core_load_converter_kit();
		return call_user_func( $this->tasks );
	}

	/**
	 * Print the screen of a converter.
	 *
	 * @param string $code Converter.
	 * @return void
	 */
	public static function show( string $code ): void {
		if ( isset( self::$screens[ $code ] ) ) {
			self::$screens[ $code ]->render();
		}
	}

	/**
	 * Whether the user can convert. The converted content is saved without the
	 * filters of WordPress, as from WP-CLI, so it takes someone who can already
	 * publish any HTML.
	 *
	 * @return bool
	 */
	private static function allowed(): bool {
		return current_user_can( is_multisite() ? 'manage_network_options' : 'manage_options' ) && current_user_can( 'unfiltered_html' );
	}

	/**
	 * Answer one step.
	 *
	 * @return void
	 */
	public function answer(): void {
		check_ajax_referer( $this->code . '_convert', 'nonce' );
		$step = isset( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : '';
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! self::allowed() || ! isset( self::STEPS[ $step ] ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'kheroa-core' ) ), 403 );
		}
		$needs = self::STEPS[ $step ];
		if ( in_array( 'theme', $needs, true ) && ! current_user_can( 'edit_theme_options' ) || in_array( 'post', $needs, true ) && ( ! $id || ! get_post( $id ) || ! current_user_can( 'edit_post', $id ) ) ) { // phpcs:ignore Generic.CodeAnalysis.RequireExplicitBooleanOperatorPrecedence.MissingParentheses -- Two separate conditions.
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'kheroa-core' ) ), 403 );
		}
		if ( in_array( 'license', $needs, true ) && ! call_user_func( $this->license ) ) {
			wp_send_json_error( array( 'message' => __( 'Saving needs an active license.', 'kheroa-core' ) ), 403 );
		}
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Fonts are downloaded one by one.
		}
		$options = array(
			'theme'  => ! empty( $_POST['theme'] ),
			'parts'  => ! empty( $_POST['parts'] ),
			'done'   => ! empty( $_POST['done'] ),
			'page'   => isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1,
			'search' => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
		);
		// Notices of other plugins would break the answer.
		ob_start();
		try {
			$result = $this->run( $step, $id, $options );
		} catch ( Throwable $error ) {
			$result = new WP_Error( 'exception', $error->getMessage() );
		}
		ob_end_clean();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		$fonts = in_array( $step, array( 'import', 'convert', 'create' ), true ) ? Kheroa_Core_Convert_Fonts::asked() : array();
		if ( $fonts ) {
			$result['failed_fonts'] = $fonts;
		}
		wp_send_json_success( $result );
	}

	/**
	 * Do one step.
	 *
	 * @param string              $step    Step.
	 * @param int                 $id      Post, for the steps that need one.
	 * @param array<string,mixed> $options theme, parts, done, page and search.
	 * @return array<string,mixed>|WP_Error
	 */
	private function run( string $step, int $id, array $options ) {
		$tasks = $this->tasks();
		switch ( $step ) {
			case 'ids':
				return array( 'ids' => self::titled( $tasks->pending(), $options['search'] ) );
			case 'preview':
				return self::reported( $tasks->preview( $id ) );
			case 'convert':
				if ( in_array( $id, $tasks->converted(), true ) ) {
					// Someone else, or another tab. Again, it would lose what was changed since then.
					return new WP_Error( 'converted', __( 'It is already converted.', 'kheroa-core' ) );
				}
				$editor = wp_check_post_lock( $id );
				if ( $editor ) {
					$user = get_userdata( $editor );
					/* translators: %s: user name. */
					return new WP_Error( 'locked', sprintf( __( '%s is editing it now.', 'kheroa-core' ), $user ? $user->display_name : $editor ) );
				}
				return self::reported( self::in_site_language( static fn() => $tasks->convert( $id ) ) );
			case 'restore':
				return $tasks->restore( $id ) ? array() : new WP_Error( 'no-original', __( 'It has no original content to restore.', 'kheroa-core' ) );
			case 'templates':
				return array( 'items' => array_map( array( self::class, 'template_row' ), $tasks->templates() ) );
			case 'create':
				$found = array_column( $tasks->templates(), null, 'id' )[ $id ] ?? null;
				if ( ! $found || $found['made'] ) {
					return new WP_Error( 'converted', __( 'It is already converted.', 'kheroa-core' ) );
				}
				return self::reported( self::in_site_language( static fn() => $tasks->create( $id, $options['theme'] ) ) );
			case 'design':
				$design = $tasks->design();
				return array(
					'colors' => array_map(
						static fn( $color ) => array(
							'name'  => (string) $color['name'],
							'color' => (string) $color['color'],
						),
						array_values( $design['colors'] )
					),
					// Some converters write their own report, where a failure of the connection looks like a font that does not exist.
					'fonts'  => array_replace( $design['fonts'], array_intersect_key( array_fill_keys( Kheroa_Core_Convert_Fonts::failed(), 'incomplete' ), $design['fonts'] ) ),
					'styles' => self::describe( $design['data'] ),
				);
			case 'import':
				$done = self::in_site_language( static fn() => $tasks->import_design( $options['parts'] ) );
				return is_wp_error( $done ) ? $done : array( 'backup' => $tasks->has_backup() );
			case 'undo':
				return $tasks->restore_design() ? array() : new WP_Error( 'no-backup', __( 'There are no previous styles to restore.', 'kheroa-core' ) );
		}
		return $this->rows( $tasks, $options );
	}

	/**
	 * Do something that saves content. The texts that it adds, such as the names
	 * of the blocks, go in the language of the site and not in the one of the user.
	 *
	 * @param callable $what What to do.
	 * @return mixed
	 */
	private static function in_site_language( callable $what ) {
		$switched = switch_to_locale( get_locale() );
		try {
			return $what();
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * Answer with a report.
	 *
	 * @param array<string,mixed>|WP_Error $report Report.
	 * @return array<string,mixed>|WP_Error
	 */
	private static function reported( $report ) {
		return is_wp_error( $report ) ? $report : array( 'report' => $report );
	}

	/**
	 * One page of the table of posts.
	 *
	 * @param Kheroa_Core_Convert_Tasks $tasks   Converter.
	 * @param array<string,mixed>       $options done, page and search.
	 * @return array<string,mixed>
	 */
	private function rows( Kheroa_Core_Convert_Tasks $tasks, array $options ): array {
		$pending   = $tasks->pending();
		$converted = $tasks->converted();
		$ids       = self::titled( $options['done'] ? $converted : $pending, $options['search'] );
		return array(
			'pending'   => count( $pending ),
			'converted' => count( $converted ),
			'pages'     => max( 1, (int) ceil( count( $ids ) / self::PER_PAGE ) ),
			'rows'      => array_map( array( self::class, 'post_row' ), array_slice( $ids, ( $options['page'] - 1 ) * self::PER_PAGE, self::PER_PAGE ) ),
		);
	}

	/**
	 * Posts by title.
	 *
	 * @param array<int,int> $ids    Posts.
	 * @param string         $search Part of the title.
	 * @return array<int,int>
	 */
	private static function titled( array $ids, string $search ): array {
		global $wpdb;
		if ( ! $ids ) {
			return array();
		}
		$in = implode( ',', array_map( 'intval', $ids ) );
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID IN ($in) AND post_title LIKE %s ORDER BY post_title, ID", '%' . $wpdb->esc_like( $search ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Integers; some post types are not registered without the builder.
	}

	/**
	 * Row of a post.
	 *
	 * @param int $id Post.
	 * @return array<string,mixed>
	 */
	private static function post_row( int $id ): array {
		$post   = get_post( $id );
		$type   = get_post_type_object( $post->post_type );
		$status = get_post_status_object( $post->post_status );
		return array(
			'id'     => $id,
			'title'  => self::title( $post->post_title, $id ),
			'type'   => $type ? $type->labels->singular_name : $post->post_type,
			'status' => $status ? $status->label : $post->post_status,
			'edit'   => $type ? (string) get_edit_post_link( $id, 'raw' ) : '',
			'view'   => $type && is_post_type_viewable( $type ) ? (string) ( 'publish' === $post->post_status ? get_permalink( $id ) : get_preview_post_link( $id ) ) : '',
		);
	}

	/**
	 * Row of a saved template.
	 *
	 * @param array<string,mixed> $item Template.
	 * @return array<string,mixed>
	 */
	private static function template_row( array $item ): array {
		$item['title'] = self::title( $item['title'], $item['id'] );
		$item['edit']  = $item['made'] ? (string) get_edit_post_link( $item['made'], 'raw' ) : '';
		return $item;
	}

	/**
	 * Title as plain text, never empty.
	 *
	 * @param string $title Title.
	 * @param int    $id    Post.
	 * @return string
	 */
	private static function title( string $title, int $id ): string {
		$title = trim( html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) );
		/* translators: %d: post ID. */
		return '' !== $title ? $title : sprintf( __( '(no title, %d)', 'kheroa-core' ), $id );
	}

	/**
	 * What a design changes, in words.
	 *
	 * @param array<string,mixed> $data As in theme.json.
	 * @return array<int,string>
	 */
	private static function describe( array $data ): array {
		$styles   = $data['styles'] ?? array();
		$elements = $styles['elements'] ?? array();
		return array_keys(
			array_filter(
				array(
					__( 'Text', 'kheroa-core' )          => ! empty( $styles['color'] ) || ! empty( $styles['typography'] ),
					__( 'Headings', 'kheroa-core' )      => (bool) array_intersect_key( $elements, array_flip( array( 'heading', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) ) ),
					__( 'Links', 'kheroa-core' )         => ! empty( $elements['link'] ),
					__( 'Buttons', 'kheroa-core' )       => ! empty( $elements['button'] ),
					__( 'Content width', 'kheroa-core' ) => ! empty( $data['settings']['layout'] ),
					__( 'Custom CSS', 'kheroa-core' )    => ! empty( $styles['css'] ),
				)
			)
		);
	}

	/**
	 * Texts of the script.
	 *
	 * @return array<string,string>
	 */
	private function texts(): array {
		return array(
			'failed'        => __( 'The website did not answer as expected. Look at the error log of the server.', 'kheroa-core' ),
			'loading'       => __( 'Loading…', 'kheroa-core' ),
			'working'       => __( 'Working…', 'kheroa-core' ),
			'colors'        => __( 'Colours', 'kheroa-core' ),
			'fonts'         => __( 'Fonts', 'kheroa-core' ),
			'styles'        => __( 'Styles', 'kheroa-core' ),
			'emptyDesign'   => __( 'There is no design to import.', 'kheroa-core' ),
			'theme'         => __( 'already in the theme', 'kheroa-core' ),
			'system'        => __( 'on every device', 'kheroa-core' ),
			'uploaded'      => __( 'uploaded to the site', 'kheroa-core' ),
			'google'        => __( 'downloaded from Google Fonts', 'kheroa-core' ),
			'not-found'     => __( 'not found: upload it by hand', 'kheroa-core' ),
			'incomplete'    => __( 'Google Fonts does not answer: try again', 'kheroa-core' ),
			/* translators: %s: names of the fonts. */
			'failedFonts'   => __( 'These fonts could not be fully downloaded from Google Fonts: %s. Some text may look different. Import the design again to complete them.', 'kheroa-core' ),
			/* translators: %s: page builder. */
			'confirmDesign' => sprintf( __( 'Replace the styles of the active theme with the design of %s? You can restore the previous ones here.', 'kheroa-core' ), '{name}' ),
			'imported'      => __( 'Design imported.', 'kheroa-core' ),
			'undone'        => __( 'Previous styles restored.', 'kheroa-core' ),
			'noTemplates'   => __( 'There are no saved templates.', 'kheroa-core' ),
			'pattern'       => __( 'Synced pattern', 'kheroa-core' ),
			'part'          => __( 'Template part', 'kheroa-core' ),
			'template'      => __( 'Template', 'kheroa-core' ),
			'byHand'        => __( 'Place it by hand', 'kheroa-core' ),
			'created'       => __( 'Created', 'kheroa-core' ),
			'edit'          => __( 'Edit', 'kheroa-core' ),
			'view'          => __( 'View', 'kheroa-core' ),
			'preview'       => __( 'See report', 'kheroa-core' ),
			'convert'       => __( 'Convert', 'kheroa-core' ),
			'restore'       => __( 'Restore original', 'kheroa-core' ),
			/* translators: %s: title of the page. */
			'confirmOne'    => __( 'Restore the original content of "%s"? The changes made to its blocks will be lost.', 'kheroa-core' ),
			/* translators: %s: number of pages. */
			'confirmMany'   => __( 'Replace the content of %s pages with blocks? The original of each one is kept.', 'kheroa-core' ),
			'noPending'     => __( 'There is nothing to convert.', 'kheroa-core' ),
			'noConverted'   => __( 'Nothing is converted yet.', 'kheroa-core' ),
			'noFound'       => __( 'No page has that title.', 'kheroa-core' ),
			/* translators: %s: title of the page. */
			'select'        => __( 'Select "%s"', 'kheroa-core' ),
			/* translators: 1: pages done, 2: total. */
			'progress'      => __( '%1$s of %2$s', 'kheroa-core' ),
			/* translators: %s: number of pages. */
			'finished'      => __( 'Done: %s.', 'kheroa-core' ),
			/* translators: %s: number of pages. */
			'errors'        => __( 'Not done: %s.', 'kheroa-core' ),
			'stopped'       => __( 'Stopped. You can continue whenever you want.', 'kheroa-core' ),
			'restored'      => __( 'Original content restored.', 'kheroa-core' ),
			'unsupported'   => __( 'Not converted', 'kheroa-core' ),
			'approximated'  => __( 'Converted to something similar', 'kheroa-core' ),
			'kept'          => __( 'Kept as it was', 'kheroa-core' ),
			'converted'     => __( 'Converted elements', 'kheroa-core' ),
			'done'          => __( 'Converted to blocks.', 'kheroa-core' ),
			'params'        => __( 'Settings that are lost', 'kheroa-core' ),
			'notes'         => __( 'To review', 'kheroa-core' ),
			/* translators: 1: current page, 2: total. */
			'page'          => __( 'Page %1$s of %2$s', 'kheroa-core' ),
		);
	}

	/**
	 * Print the screen.
	 *
	 * @return void
	 */
	public function render(): void {
		echo '<h2>' . esc_html__( 'Conversion', 'kheroa-core' ) . '</h2>';
		if ( ! self::allowed() ) {
			echo '<p>' . esc_html__( 'Your user cannot publish unfiltered HTML on this website, so it can only be converted with WP-CLI.', 'kheroa-core' ) . '</p>';
			return;
		}
		$tasks    = $this->tasks();
		$licensed = (bool) call_user_func( $this->license );
		$texts    = $this->texts();

		$texts['confirmDesign'] = str_replace( '{name}', $tasks->name, $texts['confirmDesign'] );
		foreach ( array( 'js', 'css' ) as $kind ) {
			$version = KHEROA_CORE_VERSION . '-' . substr( (string) md5_file( KHEROA_CORE_DIR . '/assets/convert.' . $kind ), 0, 8 );
			if ( 'js' === $kind ) {
				wp_enqueue_script( 'kheroa-core-convert', KHEROA_CORE_URL . 'assets/convert.js', array(), $version, true );
			} else {
				wp_enqueue_style( 'kheroa-core-convert', KHEROA_CORE_URL . 'assets/convert.css', array(), $version );
			}
		}
		wp_add_inline_script(
			'kheroa-core-convert',
			'window.kheroaConvert=' . wp_json_encode(
				array(
					'url'      => admin_url( 'admin-ajax.php' ),
					'action'   => $this->code . '_convert',
					'nonce'    => wp_create_nonce( $this->code . '_convert' ),
					'licensed' => $licensed,
					'locale'   => str_replace( '_', '-', get_user_locale() ),
					'texts'    => $texts,
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
		$off = $licensed ? '' : ' disabled';
		?>
		<div class="kheroa-convert" id="kheroa-convert">
			<p><?php esc_html_e( 'Back up the website and follow the three steps in order. The original of each page is kept, and you can restore it here.', 'kheroa-core' ); ?></p>
			<?php if ( ! $licensed ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Without an active license you can see the reports and restore originals. Activate it to save conversions.', 'kheroa-core' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! wp_is_block_theme() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'The active theme is not a block theme. Activate the new theme before converting: the design, the headers, the footers and the page templates are saved in it.', 'kheroa-core' ); ?></p></div>
			<?php endif; ?>
			<noscript><div class="notice notice-error inline"><p><?php esc_html_e( 'Converting from here needs JavaScript.', 'kheroa-core' ); ?></p></div></noscript>

			<section data-section="design" aria-labelledby="kheroa-convert-design">
				<h3 id="kheroa-convert-design"><?php esc_html_e( '1. Design', 'kheroa-core' ); ?></h3>
				<p><?php esc_html_e( 'Colours, fonts, text, headings, links and buttons become the styles of the active theme.', 'kheroa-core' ); ?></p>
				<?php if ( $tasks->has_parts() ) : ?>
					<p><label><input type="checkbox" data-parts> <?php esc_html_e( 'Also replace the header and footer of the theme with the old ones.', 'kheroa-core' ); ?></label></p>
				<?php endif; ?>
				<p class="kheroa-convert-buttons">
					<button type="button" class="button" data-do="design"><?php esc_html_e( 'See what will be imported', 'kheroa-core' ); ?></button>
					<button type="button" class="button button-primary" data-do="import"<?php echo esc_attr( $off ); ?>><?php esc_html_e( 'Import design', 'kheroa-core' ); ?></button>
					<button type="button" class="button" data-do="undo"<?php echo $tasks->has_backup() ? '' : ' hidden'; ?>><?php esc_html_e( 'Restore previous styles', 'kheroa-core' ); ?></button>
				</p>
				<div data-result role="status"></div>
			</section>

			<section data-section="templates" aria-labelledby="kheroa-convert-templates">
				<h3 id="kheroa-convert-templates"><?php esc_html_e( '2. Templates', 'kheroa-core' ); ?></h3>
				<p><?php esc_html_e( 'Convert them before the pages, so that the pages link to the patterns instead of repeating them.', 'kheroa-core' ); ?></p>
				<table class="widefat striped">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Title', 'kheroa-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Type', 'kheroa-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Becomes', 'kheroa-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Place in the theme', 'kheroa-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'kheroa-core' ); ?></th>
					</tr></thead>
					<tbody data-rows></tbody>
				</table>
				<p data-theme-option hidden><label><input type="checkbox" data-theme> <?php esc_html_e( 'Use in the active theme the ones that have a place in it. What you have already edited in the Site Editor is not replaced.', 'kheroa-core' ); ?></label></p>
				<p class="kheroa-convert-buttons">
					<button type="button" class="button button-primary" data-do="create" disabled><?php esc_html_e( 'Convert templates', 'kheroa-core' ); ?></button>
				</p>
				<?php self::progress(); ?>
			</section>

			<section data-section="pages" aria-labelledby="kheroa-convert-pages">
				<h3 id="kheroa-convert-pages"><?php esc_html_e( '3. Pages', 'kheroa-core' ); ?></h3>
				<div class="kheroa-convert-bar">
					<div class="kheroa-convert-views" role="group" aria-label="<?php esc_attr_e( 'Filter pages', 'kheroa-core' ); ?>">
						<button type="button" class="button-link" data-view="pending" aria-pressed="true"><?php esc_html_e( 'To convert', 'kheroa-core' ); ?> <span class="count" data-count="pending"></span></button>
						<button type="button" class="button-link" data-view="converted" aria-pressed="false"><?php esc_html_e( 'Converted', 'kheroa-core' ); ?> <span class="count" data-count="converted"></span></button>
					</div>
					<form data-search>
						<label class="screen-reader-text" for="kheroa-convert-search"><?php esc_html_e( 'Search by title', 'kheroa-core' ); ?></label>
						<input type="search" id="kheroa-convert-search">
						<button type="submit" class="button"><?php esc_html_e( 'Search', 'kheroa-core' ); ?></button>
					</form>
				</div>
				<table class="widefat striped">
					<thead><tr>
						<td class="check-column"><input type="checkbox" data-all aria-label="<?php esc_attr_e( 'Select all', 'kheroa-core' ); ?>"></td>
						<th scope="col"><?php esc_html_e( 'Title', 'kheroa-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Type', 'kheroa-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'kheroa-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Actions', 'kheroa-core' ); ?></th>
					</tr></thead>
					<tbody data-rows></tbody>
				</table>
				<p class="kheroa-convert-pagination" data-pagination hidden>
					<button type="button" class="button" data-go="-1"><?php esc_html_e( 'Previous', 'kheroa-core' ); ?></button>
					<span data-page></span>
					<button type="button" class="button" data-go="1"><?php esc_html_e( 'Next', 'kheroa-core' ); ?></button>
				</p>
				<p class="kheroa-convert-buttons" data-bulk="pending">
					<button type="button" class="button button-primary" data-do="selected" disabled><?php esc_html_e( 'Convert selected', 'kheroa-core' ); ?></button>
					<button type="button" class="button" data-do="all" disabled><?php esc_html_e( 'Convert all', 'kheroa-core' ); ?></button>
				</p>
				<?php self::progress(); ?>
			</section>
		</div>
		<?php
	}

	/**
	 * Print the progress of a list.
	 *
	 * @return void
	 */
	private static function progress(): void {
		?>
		<p class="kheroa-convert-progress" data-progress hidden>
			<progress max="1" value="0"></progress>
			<span data-step role="status"></span>
			<button type="button" class="button" data-stop><?php esc_html_e( 'Stop', 'kheroa-core' ); ?></button>
		</p>
		<div data-result role="status"></div>
		<?php
	}
}
