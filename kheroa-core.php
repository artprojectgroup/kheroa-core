<?php
/**
 * Plugin Name: Kheroa Core
 * Description: Theme-independent content blocks, contact form, identity, WPML language links and design abilities for AI agents.
 * Domain Path: /languages
 * Version: 0.1.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Author: Art Project Group
 * License: GPL-2.0-or-later
 * Text Domain: kheroa-core
 *
 * @package KheroaCore
 */

defined( 'ABSPATH' ) || exit;

define( 'KHEROA_CORE_VERSION', '0.1.0' );
define( 'KHEROA_CORE_DIR', __DIR__ );
define( 'KHEROA_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register the plugin translation directory for WordPress locale switching.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_load_textdomain() {
	load_plugin_textdomain( 'kheroa-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'kheroa_core_load_textdomain', 0 );

/**
 * Return the private companion settings.
 *
 * @since 0.1.0
 * @return array<string,mixed> Saved settings.
 */
function kheroa_core_settings() {
	return (array) get_option( 'kheroa_core_settings', array() ); }
/**
 * Render the current localized year for the legacy shortcode.
 *
 * @since 0.1.0
 * @return string Escaped year.
 */
function kheroa_core_year() {
	return esc_html( wp_date( 'Y' ) ); }
add_shortcode( 'ano_actual', 'kheroa_core_year' );
/**
 * Extend the existing Visibility identity graph without creating duplicate schema.
 *
 * @since 0.1.0
 * @param array<mixed> $graph Existing schema nodes.
 * @param string       $context Schema generation context.
 * @param mixed        $post Associated content object.
 * @return array<mixed> Updated schema nodes.
 */
function kheroa_core_identity( $graph, $context, $post ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Filter signature.
	if ( 'identity' !== $context || ! is_array( $graph ) ) {
		return $graph; }
	$s = kheroa_core_settings();
	foreach ( $graph as &$node ) {
		if ( 'Person' !== ( $node['@type'] ?? '' ) ) {
			continue; }
		$language = (string) apply_filters( 'wpml_current_language', get_locale() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API filter.
		$job      = $s['job_titles'][ $language ] ?? $s['job_title'] ?? '';
		if ( $job ) {
			$node['jobTitle'] = $job; }
		if ( ! empty( $s['expertise'] ) ) {
			$node['knowsAbout'] = array_values( array_filter( array_map( 'trim', explode( ',', $s['expertise'] ) ) ) ); }
		if ( ! empty( $s['organization_url'] ) && ! empty( $s['organization_name'] ) ) {
			$node['worksFor'] = array(
				'@type' => 'Organization',
				'@id'   => trailingslashit( $s['organization_url'] ) . '#organization',
				'name'  => $s['organization_name'],
				'url'   => $s['organization_url'],
			);
		}
	}
	unset( $node );
	return $graph;
}
add_filter( 'native_aeo_pack_schema_graph', 'kheroa_core_identity', 10, 3 );
require_once __DIR__ . '/includes/class-kheroa-core-forms.php';
Kheroa_Core_Forms::register();
require_once __DIR__ . '/includes/class-kheroa-core-design.php';
Kheroa_Core_Design::hooks();
require_once __DIR__ . '/includes/class-kheroa-core-render.php';
require_once __DIR__ . '/includes/class-kheroa-core-icons.php';
require_once __DIR__ . '/includes/class-kheroa-core-blocks.php';
Kheroa_Core_Blocks::register();
require_once __DIR__ . '/includes/class-kheroa-core-imported.php';
Kheroa_Core_Imported::register();

/**
 * Load the converter kit: the conversion engine, the block builders and the
 * storage that every page builder converter shares. Only converters call it.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_load_converter_kit() {
	foreach ( array( 'report', 'blocks', 'html', 'engine', 'store', 'templates', 'fonts', 'families', 'css', 'icons', 'shortcodes', 'builder', 'woo', 'site', 'command', 'tasks', 'site-tasks' ) as $file ) {
		require_once __DIR__ . '/includes/convert/class-kheroa-core-convert-' . $file . '.php';
	}
}

/**
 * Let a converter be used from the dashboard. Its screen prints it with
 * Kheroa_Core_Convert_Screen::show(). Only converters call it.
 *
 * @since 0.1.0
 * @param string   $code    Start of the options of the converter.
 * @param callable $tasks   Returns its Kheroa_Core_Convert_Tasks.
 * @param callable $license Whether it can save.
 * @return void
 */
function kheroa_core_convert_screen( $code, $tasks, $license ) {
	require_once __DIR__ . '/includes/convert/class-kheroa-core-convert-screen.php';
	new Kheroa_Core_Convert_Screen( $code, $tasks, $license );
}

/**
 * Register the Form and Form field blocks with their editor translations.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_register_form_blocks() {
	foreach ( array( 'form', 'form-field' ) as $block ) {
		register_block_type( __DIR__ . '/blocks/' . $block );
		wp_set_script_translations( generate_block_asset_handle( 'kheroa-core/' . $block, 'editorScript' ), 'kheroa-core', __DIR__ . '/languages' );
	}
}
add_action( 'init', 'kheroa_core_register_form_blocks' );

/**
 * Legacy [kheroa_contact] shortcode: renders the built-in Form block.
 *
 * New content uses the Form block directly; this keeps older pages working.
 *
 * @since 0.1.0
 * @return string Form HTML.
 */
function kheroa_core_contact() {
	return render_block( Kheroa_Core_Forms::default_form() );
}
add_shortcode( 'kheroa_contact', 'kheroa_core_contact' );
/**
 * Sanitize settings while keeping a saved secret when its field is blank.
 *
 * @since 0.1.0
 * @param mixed $input Submitted settings.
 * @return array<string,mixed> Sanitized settings.
 */
function kheroa_core_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$old   = kheroa_core_settings();
	$out   = array();
	foreach ( array( 'job_title', 'expertise', 'organization_name', 'turnstile_site' ) as $k ) {
		$out[ $k ] = sanitize_text_field( is_string( $input[ $k ] ?? null ) ? $input[ $k ] : '' );}
	// Language codes are data, not a fixed list of supported locales.
	$out['job_titles'] = array();
	foreach ( (array) ( $input['job_titles'] ?? array() ) as $language => $title ) {
		if ( is_string( $title ) ) {
			$out['job_titles'][ sanitize_key( $language ) ] = sanitize_text_field( $title ); }
	}
	$out['email'] = sanitize_email( is_string( $input['email'] ?? null ) ? $input['email'] : '' );
	if ( ! is_email( $out['email'] ) ) {
		$out['email'] = $old['email'] ?? get_option( 'admin_email' );}
	$out['organization_url'] = esc_url_raw( is_string( $input['organization_url'] ?? null ) ? $input['organization_url'] : '' );
	$secret                  = is_string( $input['turnstile_secret'] ?? null ) ? trim( $input['turnstile_secret'] ) : '';
	$out['turnstile_secret'] = '' !== $secret ? sanitize_text_field( $secret ) : ( $old['turnstile_secret'] ?? '' );
	return $out;
}
/**
 * Register private settings with WordPress Settings API.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_register_settings() {
	register_setting(
		'kheroa_core',
		'kheroa_core_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'kheroa_core_sanitize',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'kheroa_core_register_settings' );

/**
 * Add the companion plugin's settings screen.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_register_settings_page() {
	add_options_page( 'Kheroa Core', 'Kheroa Core', 'manage_options', 'kheroa_core', 'kheroa_core_admin' );
}
add_action( 'admin_menu', 'kheroa_core_register_settings_page' );

/**
 * Return active multilingual locales, or the current WordPress locale.
 *
 * WPML owns the list. Adding a new language never requires a code change.
 *
 * @since 0.1.0
 * @return array<string,array<string,string>> Language metadata indexed by code.
 */
function kheroa_core_languages() {
	global $sitepress;
	if ( is_object( $sitepress ) && method_exists( $sitepress, 'get_active_languages' ) ) {
		return (array) $sitepress->get_active_languages();
	}
	return array( get_locale() => array( 'native_name' => get_locale() ) );
}

/**
 * Render the administrator-only settings form without exposing saved secrets.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return; }
	$settings = kheroa_core_settings();
	$fields   = array(
		'email'             => __( 'Recipient email address', 'kheroa-core' ),
		'job_title'         => __( 'Default job title', 'kheroa-core' ),
		'expertise'         => __( 'Expertise, separated by commas', 'kheroa-core' ),
		'organization_name' => __( 'Organization', 'kheroa-core' ),
		'organization_url'  => __( 'Organization URL', 'kheroa-core' ),
		'turnstile_site'    => __( 'Turnstile site key', 'kheroa-core' ),
		'turnstile_secret'  => __( 'Turnstile secret key (leave blank to keep)', 'kheroa-core' ),
	);
	?>
<div class="wrap"><h1>Kheroa Core</h1>
<p><?php esc_html_e( 'Edit site content in Pages and Appearance > Editor. These settings remain when the theme changes.', 'kheroa-core' ); ?></p>
<form method="post" action="options.php">
	<?php settings_fields( 'kheroa_core' ); ?><table class="form-table">
	<?php foreach ( $fields as $key => $label ) : ?>
<tr><th><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
<input class="regular-text" id="<?php echo esc_attr( $key ); ?>" name="kheroa_core_settings[<?php echo esc_attr( $key ); ?>]" type="<?php echo 'turnstile_secret' === $key ? 'password' : ( 'email' === $key ? 'email' : 'text' ); ?>" value="<?php echo esc_attr( 'turnstile_secret' === $key ? '' : ( $settings[ $key ] ?? '' ) ); ?>" autocomplete="off">
</td></tr>
<?php endforeach; ?>
	<?php foreach ( kheroa_core_languages() as $code => $language ) : ?>
<tr><th><label for="job-title-<?php echo esc_attr( $code ); ?>">
		<?php
		/* translators: %s: Native name of the language configured in WPML. */
		echo esc_html( sprintf( __( 'Job title (%s)', 'kheroa-core' ), $language['native_name'] ?? $code ) );
		?>
</label></th><td><input class="regular-text" id="job-title-<?php echo esc_attr( $code ); ?>" name="kheroa_core_settings[job_titles][<?php echo esc_attr( $code ); ?>]" value="<?php echo esc_attr( $settings['job_titles'][ $code ] ?? '' ); ?>"></td></tr>
<?php endforeach; ?>
</table><?php submit_button(); ?></form></div>
	<?php
}

/**
 * Load the legacy RGPD dependency only when a page needs its form behavior.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_rgpd_compat() {
	if ( ! in_array( get_template(), array( 'kheroa' ), true ) || ! function_exists( 'apg_rgpd_script' ) ) {
		return; }
	$content = is_singular() ? (string) get_post_field( 'post_content', get_queried_object_id() ) : '';
	$needs   = has_shortcode( $content, 'rgpd' ) || stripos( $content, 'RGPD' ) !== false || ( is_singular() && ( comments_open() || get_comments_number() ) && ! is_page() ) || class_exists( 'WooCommerce' );
	if ( $needs ) {
		wp_enqueue_script( 'jquery' );
	} else {
		remove_action( 'wp_footer', 'apg_rgpd_script', 99 ); }
}
add_action( 'wp_enqueue_scripts', 'kheroa_core_rgpd_compat', 20 );

/**
 * Register the server-rendered language switcher and editor translations.
 *
 * @since 0.1.0
 * @return void
 */
function kheroa_core_register_language_block() {
	register_block_type( __DIR__ . '/blocks/languages', array( 'render_callback' => 'kheroa_core_render_languages' ) );
	wp_set_script_translations( 'kheroa-core-languages-editor-script', 'kheroa-core', __DIR__ . '/languages' );
}
add_action( 'init', 'kheroa_core_register_language_block' );
/**
 * Render WPML translation links for all available languages of the current page.
 *
 * @since 0.1.0
 * @return string Accessible switcher HTML, or an empty string.
 */
function kheroa_core_render_languages() {
	$languages = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 1 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API filter.
	if ( ! is_array( $languages ) ) {
		return ''; }
	$html = '';
	foreach ( $languages as $language ) {
		if ( ! empty( $language['active'] ) ) {
			continue; }
		$code  = str_replace( '_', '-', (string) $language['language_code'] );
		$html .= '<a href="' . esc_url( $language['url'] ) . '" lang="' . esc_attr( $code ) . '" hreflang="' . esc_attr( $code ) . '">' . esc_html( $language['native_name'] ) . '</a>';
	}
	return $html ? '<nav ' . get_block_wrapper_attributes(
		array(
			'class'      => 'kheroa-language-switcher',
			'aria-label' => __( 'Languages', 'kheroa-core' ),
		)
	) . '>' . $html . '</nav>' : '';
}
