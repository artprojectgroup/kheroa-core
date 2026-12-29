<?php
/**
 * Form block: rendering helpers and submission handling.
 *
 * The form posts to admin-post.php and works without JavaScript. The field
 * list is never taken from the request: the handler reads the block from the
 * saved content (by its formId), so a visitor cannot add fields, change the
 * recipient or the subject. Spam protection without nonces (pages are often
 * cached): honeypot, a signed timestamp, a per-IP rate limit and Cloudflare
 * Turnstile (keys from Settings → Kheroa Core), checked for this site's
 * hostname and the "contact" action. Entries are sent by email and not stored.
 * With WPML, the handler switches to the language of the page the form was on.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Form block support.
 */
class Kheroa_Core_Forms {

	/**
	 * Honeypot field name (not a real field, kept off autofill).
	 */
	public const HONEYPOT = 'kheroa_core_website_url';

	/**
	 * ID of the built-in contact form used by the [kheroa_contact] shortcode.
	 */
	public const DEFAULT_ID = 'kheroa-core-contact';

	/**
	 * Submissions allowed per IP and form in RATE_WINDOW seconds.
	 */
	private const RATE_LIMIT = 5;

	/**
	 * Rate limit window in seconds.
	 */
	private const RATE_WINDOW = 600;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_post_nopriv_kheroa_core_form', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_kheroa_core_form', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Whether a form ID has the expected shape.
	 *
	 * @param string $id Form ID.
	 * @return bool
	 */
	public static function valid_id( string $id ): bool {
		return (bool) preg_match( '/^[a-z0-9-]{6,40}$/', $id );
	}

	/**
	 * Turnstile keys, empty when not configured.
	 *
	 * @return array{site:string,secret:string}
	 */
	public static function turnstile(): array {
		$settings = kheroa_core_settings();
		return array(
			'site'   => (string) ( $settings['turnstile_site'] ?? '' ),
			'secret' => (string) ( $settings['turnstile_secret'] ?? '' ),
		);
	}

	/**
	 * Save Turnstile keys when none are configured (used by migrations).
	 *
	 * @param string $site   Site key.
	 * @param string $secret Secret key.
	 * @return bool Whether keys were saved.
	 */
	public static function set_turnstile_if_empty( string $site, string $secret ): bool {
		$settings = kheroa_core_settings();
		if ( ! empty( $settings['turnstile_site'] ) || '' === $site || '' === $secret ) {
			return false;
		}
		$settings['turnstile_site']   = sanitize_text_field( $site );
		$settings['turnstile_secret'] = sanitize_text_field( $secret );
		update_option( 'kheroa_core_settings', $settings, false );
		return true;
	}

	/**
	 * Default consent text with a link to the privacy policy in the current language.
	 *
	 * Used when a consent field has no text of its own, so the link follows the
	 * site's privacy page (and its WPML translation) instead of a stored URL.
	 *
	 * @return string HTML.
	 */
	public static function privacy_consent_text(): string {
		$privacy = (int) apply_filters( 'wpml_object_id', (int) get_option( 'wp_page_for_privacy_policy' ), 'page', true );
		$link    = $privacy && 'publish' === get_post_status( $privacy ) ? '<a href="' . esc_url( (string) get_permalink( $privacy ) ) . '">' . esc_html__( 'privacy policy', 'kheroa-core' ) . '</a>' : esc_html__( 'privacy policy', 'kheroa-core' );
		/* translators: %s: link to the privacy policy. */
		return sprintf( esc_html__( 'I have read the %s.', 'kheroa-core' ), $link );
	}

	/**
	 * Built-in contact form: name, email, message and privacy consent.
	 *
	 * @return array<string,mixed> Parsed form block.
	 */
	public static function default_form(): array {
		$field  = static fn( array $attrs ): array => array(
			'blockName'    => 'kheroa-core/form-field',
			'attrs'        => $attrs + array( 'required' => true ),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
		$fields = array(
			$field(
				array(
					'type'  => 'text',
					'name'  => 'name',
					'label' => __( 'Name', 'kheroa-core' ),
				)
			),
			$field(
				array(
					'type'  => 'email',
					'name'  => 'email',
					'label' => __( 'Email address', 'kheroa-core' ),
				)
			),
			$field(
				array(
					'type'  => 'textarea',
					'name'  => 'message',
					'label' => __( 'How can I help?', 'kheroa-core' ),
					'rows'  => 7,
				)
			),
			$field(
				array(
					'type' => 'consent',
					'name' => 'consent',
				)
			),
		);
		return array(
			'blockName'    => 'kheroa-core/form',
			'attrs'        => array(
				'formId'       => self::DEFAULT_ID,
				'replyToField' => 'email',
				'submitLabel'  => __( 'Send message', 'kheroa-core' ),
			),
			'innerBlocks'  => $fields,
			'innerHTML'    => '',
			'innerContent' => array_fill( 0, count( $fields ), null ),
		);
	}

	/**
	 * Signed timestamp for the form, checked on submit.
	 *
	 * @param string $form_id Form ID.
	 * @param int    $time    Unix time.
	 * @return string
	 */
	public static function stamp( string $form_id, int $time ): string {
		return $time . '.' . hash_hmac( 'sha256', $time . '|' . $form_id, wp_salt( 'nonce' ) );
	}

	/**
	 * Status shown after a submission, read from the redirect.
	 *
	 * @param string $form_id Form ID.
	 * @return string sent|error|invalid or empty.
	 */
	public static function status( string $form_id ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only status after a redirect.
		if ( ! isset( $_GET['kheroa_core_form'], $_GET['kheroa_core'] ) || sanitize_key( wp_unslash( $_GET['kheroa_core_form'] ) ) !== $form_id ) {
			return '';
		}
		$status = sanitize_key( wp_unslash( $_GET['kheroa_core'] ) );
		// phpcs:enable
		return in_array( $status, array( 'sent', 'error', 'invalid' ), true ) ? $status : '';
	}

	/**
	 * Find a form block by ID inside a list of blocks.
	 *
	 * @param array<int,array> $blocks  Parsed blocks.
	 * @param string           $form_id Form ID.
	 * @return array<string,mixed>|null
	 */
	private static function find( array $blocks, string $form_id ): ?array {
		foreach ( $blocks as $block ) {
			if ( 'kheroa-core/form' === $block['blockName'] && ( $block['attrs']['formId'] ?? '' ) === $form_id ) {
				return $block;
			}
			if ( 'core/block' === $block['blockName'] && ! empty( $block['attrs']['ref'] ) ) {
				$ref = get_post( (int) $block['attrs']['ref'] );
				if ( $ref && 'publish' === $ref->post_status ) {
					$found = self::find( parse_blocks( $ref->post_content ), $form_id );
					if ( $found ) {
						return $found;
					}
				}
			}
			$found = self::find( $block['innerBlocks'], $form_id );
			if ( $found ) {
				return $found;
			}
		}
		return null;
	}

	/**
	 * Load the saved form definition.
	 *
	 * @param string $form_id Form ID.
	 * @param int    $post_id Post where the form was shown (hint).
	 * @return array<string,mixed>|null
	 */
	public static function definition( string $form_id, int $post_id ): ?array {
		if ( self::DEFAULT_ID === $form_id ) {
			return self::default_form();
		}
		$post = $post_id ? get_post( $post_id ) : null;
		if ( $post && 'publish' === $post->post_status && ! post_password_required( $post ) ) {
			$found = self::find( parse_blocks( $post->post_content ), $form_id );
			if ( $found ) {
				return $found;
			}
		}
		// Forms in template parts, templates or patterns.
		global $wpdb;
		$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One lookup per submission.
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE %s LIMIT 5",
				'%' . $wpdb->esc_like( '"formId":"' . $form_id . '"' ) . '%'
			)
		);
		foreach ( $ids as $id ) {
			$candidate = get_post( (int) $id );
			if ( $candidate && ! post_password_required( $candidate ) ) {
				$found = self::find( parse_blocks( $candidate->post_content ), $form_id );
				if ( $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Field blocks inside a form block.
	 *
	 * @param array<string,mixed> $block Form block.
	 * @return array<int,array<string,mixed>> Field attributes.
	 */
	public static function fields( array $block ): array {
		$fields = array();
		foreach ( $block['innerBlocks'] as $inner ) {
			if ( 'kheroa-core/form-field' === $inner['blockName'] ) {
				$attrs = $inner['attrs'] + array(
					'type'        => 'text',
					'name'        => '',
					'label'       => '',
					'required'    => false,
					'options'     => '',
					'placeholder' => '',
					'value'       => '',
					'min'         => '',
					'max'         => '',
					'accept'      => '',
					'maxSize'     => 5,
				);
				if ( '' !== sanitize_key( (string) $attrs['name'] ) ) {
					$fields[] = $attrs;
				}
				continue;
			}
			$fields = array_merge( $fields, self::fields( $inner ) );
		}
		return $fields;
	}

	/**
	 * Choices of a select, radio or checkbox field.
	 *
	 * @param array<string,mixed> $field Field attributes.
	 * @return array<int,string>
	 */
	public static function options( array $field ): array {
		return array_values( array_filter( array_map( 'trim', explode( "\n", (string) ( $field['options'] ?? '' ) ) ), 'strlen' ) );
	}

	/**
	 * File extensions a file field accepts: its own list, limited to the
	 * types WordPress allows, or a safe default.
	 *
	 * @param array<string,mixed> $field Field attributes.
	 * @return array<int,string>
	 */
	public static function extensions( array $field ): array {
		$allowed = array();
		foreach ( array_keys( get_allowed_mime_types() ) as $group ) {
			$allowed = array_merge( $allowed, explode( '|', $group ) );
		}
		$wanted = array_filter( array_map( static fn( $e ) => strtolower( trim( $e, " .\t\n" ) ), explode( ',', (string) ( $field['accept'] ?? '' ) ) ) );
		$wanted = $wanted ? $wanted : array( 'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'odt', 'txt' );
		return array_values( array_intersect( $wanted, $allowed ) );
	}

	/**
	 * Maximum upload size in bytes (field setting, never above the server limit).
	 *
	 * @param array<string,mixed> $field Field attributes.
	 * @return int
	 */
	public static function max_size( array $field ): int {
		$mb = (float) ( $field['maxSize'] ?? 5 );
		return (int) min( wp_max_upload_size(), max( 0.1, $mb > 0 ? $mb : 5 ) * MB_IN_BYTES );
	}

	/**
	 * Request value for a field, sanitized for its type.
	 *
	 * @param array<string,mixed> $field Field attributes.
	 * @return string
	 */
	private static function value( array $field ): string {
		$key = 'kheroa_core_f_' . sanitize_key( (string) $field['name'] );
		if ( 'hidden' === $field['type'] ) {
			// Hidden values come from the saved block, not from the visitor.
			return sanitize_text_field( (string) ( $field['value'] ?? '' ) );
		}
		if ( 'checkbox' === $field['type'] ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- See below; each value is checked against the options.
			$raw = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? array_map( 'sanitize_text_field', array_map( 'strval', wp_unslash( $_POST[ $key ] ) ) ) : array();
			return implode( ', ', array_values( array_intersect( self::options( $field ), $raw ) ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Public form protected by honeypot, signed time, rate limit and Turnstile; sanitized by field type below.
		$raw = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		$raw = mb_substr( (string) $raw, 0, 5000 );
		switch ( $field['type'] ) {
			case 'textarea':
				return sanitize_textarea_field( $raw );
			case 'email':
				return sanitize_email( $raw );
			case 'url':
				return esc_url_raw( $raw, array( 'http', 'https' ) );
			case 'consent':
				return '' !== $raw ? '1' : '';
			case 'select':
			case 'radio':
				$raw = sanitize_text_field( $raw );
				return in_array( $raw, self::options( $field ), true ) ? $raw : '';
			case 'number':
			case 'range':
				if ( ! is_numeric( $raw ) ) {
					return '';
				}
				$min = (string) ( $field['min'] ?? '' );
				$max = (string) ( $field['max'] ?? '' );
				return ( is_numeric( $min ) && (float) $raw < (float) $min ) || ( is_numeric( $max ) && (float) $raw > (float) $max ) ? '' : (string) ( 0 + $raw );
			case 'rating':
				$max = max( 2, min( 10, (int) ( is_numeric( $field['max'] ?? '' ) ? $field['max'] : 5 ) ) );
				return ctype_digit( $raw ) && (int) $raw >= 1 && (int) $raw <= $max ? $raw . '/' . $max : '';
			case 'time':
				return preg_match( '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $raw ) ? $raw : '';
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
			default:
				return sanitize_text_field( $raw );
		}
	}

	/**
	 * Validate an uploaded file and move it to a temporary copy for the email.
	 * Files are never stored in the media library.
	 *
	 * @param array<string,mixed> $field Field attributes.
	 * @return array{name:string,path:string}|null|false Null when no file, false when invalid.
	 */
	private static function upload( array $field ) {
		$key = 'kheroa_core_f_' . sanitize_key( (string) $field['name'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- File array; validated below.
		$file = isset( $_FILES[ $key ] ) && is_array( $_FILES[ $key ] ) ? $_FILES[ $key ] : null;
		if ( ! $file || UPLOAD_ERR_NO_FILE === (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return null;
		}
		if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( (string) $file['tmp_name'] ) || (int) $file['size'] > self::max_size( $field ) || (int) $file['size'] <= 0 ) {
			return false;
		}
		$name  = sanitize_file_name( (string) $file['name'] );
		$check = wp_check_filetype_and_ext( (string) $file['tmp_name'], $name );
		if ( empty( $check['ext'] ) || ! in_array( strtolower( (string) $check['ext'] ), self::extensions( $field ), true ) ) {
			return false;
		}
		$dir = trailingslashit( get_temp_dir() ) . 'kheroa-core-' . wp_generate_password( 12, false );
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		$path = $dir . '/' . ( ! empty( $check['proper_filename'] ) ? sanitize_file_name( $check['proper_filename'] ) : $name );
		if ( ! move_uploaded_file( (string) $file['tmp_name'], $path ) ) { // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- Temporary copy, deleted after sending.
			return false;
		}
		return array(
			'name' => basename( $path ),
			'path' => $path,
		);
	}

	/**
	 * Label of a field in the email: label, then placeholder, then consent text, then name.
	 *
	 * @param array<string,mixed> $field Field attributes.
	 * @return string
	 */
	private static function label( array $field ): string {
		if ( 'consent' === ( $field['type'] ?? '' ) && '' === trim( wp_strip_all_tags( (string) ( $field['label'] ?? '' ) . (string) ( $field['description'] ?? '' ) ) ) ) {
			return wp_strip_all_tags( self::privacy_consent_text() );
		}
		foreach ( array( 'label', 'placeholder', 'description' ) as $key ) {
			$text = trim( wp_strip_all_tags( (string) ( $field[ $key ] ?? '' ) ) );
			if ( '' !== $text ) {
				return wp_html_excerpt( $text, 80, '…' );
			}
		}
		return (string) $field['name'];
	}

	/**
	 * Verify a Turnstile response with Cloudflare.
	 *
	 * @param string $secret Secret key.
	 * @return bool
	 */
	private static function turnstile_ok( string $secret ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- See value().
		$token = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : '';
		if ( '' === $token || strlen( $token ) > 2048 ) {
			return false;
		}
		$response = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => $secret,
					'response' => $token,
					'remoteip' => self::ip(),
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return false;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		return ! empty( $body['success'] ) && 'contact' === ( $body['action'] ?? '' ) && ( $body['hostname'] ?? '' ) === $host;
	}

	/**
	 * Visitor IP (REMOTE_ADDR only: proxies headers can be forged).
	 *
	 * @return string
	 */
	private static function ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Redirect back to the form with a status.
	 *
	 * @param string $status  sent|error|invalid.
	 * @param string $form_id Form ID.
	 * @param int    $post_id Post ID.
	 * @return never
	 */
	private static function back( string $status, string $form_id, int $post_id ): void {
		$base = wp_get_referer();
		if ( ! $base ) {
			$base = $post_id ? (string) get_permalink( $post_id ) : home_url( '/' );
		}
		$base = remove_query_arg( array( 'kheroa_core', 'kheroa_core_form' ), $base );
		$url  = add_query_arg(
			array(
				'kheroa_core'      => $status,
				'kheroa_core_form' => $form_id,
			),
			strtok( $base, '#' )
		) . '#kheroa-core-' . $form_id;
		wp_safe_redirect( $url, 303 );
		exit;
	}

	/**
	 * Remove line breaks (header injection) and trim.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function line( string $value ): string {
		return trim( str_replace( array( "\r", "\n", '%0a', '%0d' ), ' ', $value ) );
	}

	/**
	 * Handle a submission.
	 *
	 * @return void
	 */
	public static function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- See value().
		$form_id = isset( $_POST['kheroa_core_form'] ) ? sanitize_key( wp_unslash( $_POST['kheroa_core_form'] ) ) : '';
		$post_id = isset( $_POST['kheroa_core_post'] ) ? absint( $_POST['kheroa_core_post'] ) : 0;
		$stamp   = isset( $_POST['kheroa_core_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['kheroa_core_ts'] ) ) : '';
		$trap    = isset( $_POST[ self::HONEYPOT ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::HONEYPOT ] ) ) : '';
		// phpcs:enable
		if ( ! self::valid_id( $form_id ) ) {
			wp_safe_redirect( home_url( '/' ), 303 );
			exit;
		}
		// Bots that fill the trap get the success message and nothing is sent.
		if ( '' !== $trap ) {
			self::back( 'sent', $form_id, $post_id );
		}
		$time = (int) strtok( $stamp, '.' );
		$age  = time() - $time;
		if ( ! hash_equals( self::stamp( $form_id, $time ), $stamp ) || $age < 3 || $age > DAY_IN_SECONDS ) {
			self::back( 'error', $form_id, $post_id );
		}
		$rate_key = 'kheroa_core_rate_' . md5( self::ip() . '|' . $form_id );
		$count    = (int) get_transient( $rate_key );
		if ( $count >= self::RATE_LIMIT ) {
			self::back( 'error', $form_id, $post_id );
		}
		set_transient( $rate_key, $count + 1, self::RATE_WINDOW );

		$form = self::definition( $form_id, $post_id );
		if ( ! $form ) {
			self::back( 'error', $form_id, $post_id );
		}
		$language = $post_id ? apply_filters(
			'wpml_element_language_code',
			null,
			array(
				'element_id'   => $post_id,
				'element_type' => 'post_' . get_post_type( $post_id ),
			)
		) : null;
		if ( $language ) {
			do_action( 'wpml_switch_language', $language );
		}
		$keys = self::turnstile();
		if ( '' !== $keys['site'] && '' !== $keys['secret'] && ! self::turnstile_ok( $keys['secret'] ) ) {
			self::back( 'invalid', $form_id, $post_id );
		}

		$values      = array();
		$attachments = array();
		$cleanup     = static function () use ( &$attachments ): void {
			foreach ( $attachments as $path ) {
				wp_delete_file( $path );
				@rmdir( dirname( $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Empty temporary folder.
			}
		};
		foreach ( self::fields( $form ) as $field ) {
			if ( 'file' === $field['type'] ) {
				$upload = self::upload( $field );
				if ( false === $upload || ( null === $upload && ! empty( $field['required'] ) ) ) {
					$cleanup();
					self::back( 'invalid', $form_id, $post_id );
				}
				if ( $upload ) {
					$attachments[] = $upload['path'];
				}
				$values[ sanitize_key( (string) $field['name'] ) ] = array(
					'label' => self::label( $field ),
					'value' => $upload ? $upload['name'] : '',
				);
				continue;
			}
			$value = self::value( $field );
			if ( ( ! empty( $field['required'] ) && '' === $value ) || ( 'email' === $field['type'] && '' !== $value && ! is_email( $value ) ) ) {
				$cleanup();
				self::back( 'invalid', $form_id, $post_id );
			}
			$values[ sanitize_key( (string) $field['name'] ) ] = array(
				'label' => self::label( $field ),
				'value' => 'consent' === $field['type'] ? ( $value ? __( 'Yes', 'kheroa-core' ) : __( 'No', 'kheroa-core' ) ) : $value,
			);
		}

		$attrs = $form['attrs'];
		$to    = array_filter( array_map( 'trim', explode( ',', (string) ( $attrs['emailTo'] ?? '' ) ) ), 'is_email' );
		if ( ! $to ) {
			$settings = kheroa_core_settings();
			$to       = array( is_email( $settings['email'] ?? '' ) ? $settings['email'] : get_option( 'admin_email' ) );
		}
		$subject = (string) ( $attrs['subject'] ?? '' );
		$subject = '' !== $subject ? $subject : sprintf(
			/* translators: %s: site name. */
			__( 'New message from %s', 'kheroa-core' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);
		$subject = self::line(
			(string) preg_replace_callback(
				'/\[([a-z0-9_-]+)\]/i',
				static fn( $m ) => $values[ sanitize_key( $m[1] ) ]['value'] ?? '',
				$subject
			)
		);
		$body    = '';
		foreach ( $values as $item ) {
			$body .= $item['label'] . ":\n" . $item['value'] . "\n\n";
		}
		$body   .= '-- ' . "\n" . esc_url_raw( (string) wp_get_referer() );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		$reply   = sanitize_key( (string) ( $attrs['replyToField'] ?? '' ) );
		if ( '' !== $reply && isset( $values[ $reply ] ) && is_email( $values[ $reply ]['value'] ) ) {
			$headers[] = 'Reply-To: ' . self::line( $values[ $reply ]['value'] );
		}
		/**
		 * Filters the email sent for a form submission. Return false to skip sending.
		 *
		 * @since 0.1.0
		 * @param array{to:array,subject:string,body:string,headers:array,attachments:array}|false $mail Email.
		 * @param array<string,array{label:string,value:string}>                 $values  Submitted values by field name.
		 * @param string                                                         $form_id Form ID.
		 */
		$mail = apply_filters(
			'kheroa_core_form_mail',
			array(
				'to'          => $to,
				'subject'     => $subject,
				'body'        => $body,
				'headers'     => $headers,
				'attachments' => $attachments,
			),
			$values,
			$form_id
		);
		$sent = false === $mail ? true : wp_mail( $mail['to'], $mail['subject'], $mail['body'], $mail['headers'], $mail['attachments'] ?? array() );
		$cleanup();
		self::back( $sent ? 'sent' : 'error', $form_id, $post_id );
	}
}
