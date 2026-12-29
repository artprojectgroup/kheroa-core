<?php
/**
 * Design abilities for the Abilities API (REST, MCP and AI agents).
 *
 * They let an agent that receives a template, a mock-up or a sketch learn what
 * the active block theme offers natively and build pages with it, instead of
 * guessing class names or pasting custom HTML and CSS:
 *
 * - kheroa-design/manifest: the design system of the active theme (layout sizes,
 *   presets, style variations, section and block styles, patterns, templates,
 *   template parts) plus working rules for agents.
 * - kheroa-design/get-pattern: the block markup of one pattern, ready to adapt.
 * - kheroa-design/block-types: attributes, supports and styles of given blocks.
 * - kheroa-design/validate-markup: checks block markup against what is registered
 *   on this site (blocks, presets, patterns, template parts, styles).
 * - kheroa-design/create-page: creates a page from block markup, always as a
 *   draft or pending review, so a person publishes it.
 * - kheroa-design/apply-style-variation: applies one of the theme's style
 *   variations to the site styles. It simulates by default; when applied, the
 *   change is saved as a Global Styles revision, so it can be undone from the
 *   Site Editor.
 *
 * Nothing here depends on one theme: the data comes from WordPress itself, so
 * the abilities describe any block theme. Themes can add their own advice
 * through the kheroa_core_design_guidance filter.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Design abilities.
 */
final class Kheroa_Core_Design {

	/**
	 * Largest block markup the abilities accept, in bytes.
	 */
	private const MAX_MARKUP = 524288;

	/**
	 * Most block types returned by one block-types call.
	 */
	private const MAX_BLOCK_TYPES = 25;

	/**
	 * Block styles that core registers only in the editor (JavaScript), so the
	 * server registry does not list them.
	 */
	private const CORE_EDITOR_STYLES = array( 'default', 'fill', 'outline', 'rounded', 'squared', 'dots', 'wide', 'stripes', 'plain', 'large', 'logos-only', 'pill', 'text-only' );

	/**
	 * Preset types used in "var:preset|type|slug" references, with the
	 * settings path of their list.
	 */
	private const PRESETS = array(
		'color'       => array( 'color', 'palette' ),
		'gradient'    => array( 'color', 'gradients' ),
		'duotone'     => array( 'color', 'duotone' ),
		'font-size'   => array( 'typography', 'fontSizes' ),
		'font-family' => array( 'typography', 'fontFamilies' ),
		'spacing'     => array( 'spacing', 'spacingSizes' ),
		'shadow'      => array( 'shadow', 'presets' ),
	);

	/**
	 * Block attributes that hold a preset slug, with the preset type.
	 */
	private const SLUG_ATTRIBUTES = array(
		'backgroundColor' => 'color',
		'textColor'       => 'color',
		'borderColor'     => 'color',
		'overlayColor'    => 'color',
		'gradient'        => 'gradient',
		'fontSize'        => 'font-size',
		'fontFamily'      => 'font-family',
	);

	/**
	 * Registers the hooks (only where WordPress has the Abilities API).
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public static function hooks() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Category of the abilities.
	 *
	 * @since 0.1.0
	 * @param WP_Ability_Categories_Registry $registry Registry of the categories.
	 * @return void
	 */
	public static function category( $registry ) {
		$registry->register(
			'kheroa-design',
			array(
				'label'       => __( 'Site design', 'kheroa-core' ),
				'description' => __( 'What the active block theme offers natively, and pages built with it.', 'kheroa-core' ),
			)
		);
	}

	/**
	 * Whether the current user can read the design system.
	 *
	 * @since 0.1.0
	 * @return bool
	 */
	public static function can_read() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Whether the current user can create pages.
	 *
	 * @since 0.1.0
	 * @return bool
	 */
	public static function can_create_pages() {
		return current_user_can( 'edit_pages' );
	}

	/**
	 * Whether the current user can change the site styles.
	 *
	 * @since 0.1.0
	 * @return bool
	 */
	public static function can_edit_styles() {
		return current_user_can( 'edit_theme_options' );
	}

	/**
	 * Registers the abilities.
	 *
	 * @since 0.1.0
	 * @return void
	 */
	public static function register() {
		$meta   = static function ( $read_only, $destructive, $idempotent ) {
			return array(
				'annotations'  => array(
					'readonly'    => $read_only,
					'destructive' => $destructive,
					'idempotent'  => $idempotent,
				),
				// The MCP adapter only lists abilities that opt in through mcp.public.
				'mcp'          => array(
					'public' => true,
					'type'   => 'tool',
				),
				'show_in_rest' => true,
			);
		};
		$markup = array(
			'type'        => 'string',
			'minLength'   => 1,
			'maxLength'   => self::MAX_MARKUP,
			'description' => __( 'Serialized block markup, as saved in post_content.', 'kheroa-core' ),
		);

		wp_register_ability(
			'kheroa-design/manifest',
			array(
				'label'               => __( 'Design system of the theme', 'kheroa-core' ),
				'description'         => __( 'Everything the active block theme offers natively: layout widths, colour, gradient, typography, spacing and shadow presets, style variations, section styles, block styles, patterns, templates and template parts, with rules for building pages from a template or sketch. Call it first.', 'kheroa-core' ),
				'category'            => 'kheroa-design',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'include_core_patterns' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Also list the patterns that WordPress itself registers.', 'kheroa-core' ),
						),
						'include_block_types'   => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Also list the names of every registered block type.', 'kheroa-core' ),
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array( 'type' => 'object' ),
				'execute_callback'    => array( __CLASS__, 'manifest' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
				'meta'                => $meta( true, false, true ),
			)
		);

		wp_register_ability(
			'kheroa-design/get-pattern',
			array(
				'label'               => __( 'Markup of a pattern', 'kheroa-core' ),
				'description'         => __( 'Returns the block markup of a registered pattern, translated to the site language, so it can be adapted and inserted in a page.', 'kheroa-core' ),
				'category'            => 'kheroa-design',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'name' => array(
							'type'        => 'string',
							'minLength'   => 3,
							'description' => __( 'Pattern name, as listed by kheroa-design/manifest.', 'kheroa-core' ),
						),
					),
					'required'             => array( 'name' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'name'        => array( 'type' => 'string' ),
						'title'       => array( 'type' => 'string' ),
						'description' => array( 'type' => 'string' ),
						'content'     => array( 'type' => 'string' ),
					),
				),
				'execute_callback'    => array( __CLASS__, 'get_pattern' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
				'meta'                => $meta( true, false, true ),
			)
		);

		wp_register_ability(
			'kheroa-design/block-types',
			array(
				'label'               => __( 'Details of block types', 'kheroa-core' ),
				'description'         => __( 'Attributes, supported design tools, styles and nesting rules of the given block types, to write valid markup for them.', 'kheroa-core' ),
				'category'            => 'kheroa-design',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'names' => array(
							'type'     => 'array',
							'items'    => array( 'type' => 'string' ),
							'minItems' => 1,
							'maxItems' => self::MAX_BLOCK_TYPES,
						),
					),
					'required'             => array( 'names' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'  => 'array',
					'items' => array( 'type' => 'object' ),
				),
				'execute_callback'    => array( __CLASS__, 'block_types' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
				'meta'                => $meta( true, false, true ),
			)
		);

		wp_register_ability(
			'kheroa-design/validate-markup',
			array(
				'label'               => __( 'Check block markup', 'kheroa-core' ),
				'description'         => __( 'Checks block markup against this site: unknown blocks, patterns or template parts, presets that do not exist, hard-coded colours, unregistered styles and content outside blocks. Errors block kheroa-design/create-page; warnings do not.', 'kheroa-core' ),
				'category'            => 'kheroa-design',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'content' => $markup,
					),
					'required'             => array( 'content' ),
					'additionalProperties' => false,
				),
				'output_schema'       => self::report_schema(),
				'execute_callback'    => array( __CLASS__, 'validate_markup' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
				'meta'                => $meta( true, false, true ),
			)
		);

		wp_register_ability(
			'kheroa-design/create-page',
			array(
				'label'               => __( 'Create a page from blocks', 'kheroa-core' ),
				'description'         => __( 'Creates a page from block markup after checking it, as a draft or pending review: publishing stays with a person. Can set the page template, the parent page and, with WPML, the language and the page it translates.', 'kheroa-core' ),
				'category'            => 'kheroa-design',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'title'          => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 200,
						),
						'content'        => $markup,
						'status'         => array(
							'type'    => 'string',
							'enum'    => array( 'draft', 'pending' ),
							'default' => 'draft',
						),
						'template'       => array(
							'type'        => 'string',
							'description' => __( 'Template slug from kheroa-design/manifest, for example full-width. Empty uses the default page template.', 'kheroa-core' ),
						),
						'slug'           => array( 'type' => 'string' ),
						'parent'         => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'excerpt'        => array(
							'type'      => 'string',
							'maxLength' => 1000,
						),
						'language'       => array(
							'type'        => 'string',
							'description' => __( 'WPML language code. Ignored when WPML is not active.', 'kheroa-core' ),
						),
						'translation_of' => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'description' => __( 'ID of the page this one translates (WPML).', 'kheroa-core' ),
						),
					),
					'required'             => array( 'title', 'content' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'id'          => array( 'type' => 'integer' ),
						'status'      => array( 'type' => 'string' ),
						'template'    => array( 'type' => 'string' ),
						'language'    => array( 'type' => array( 'string', 'null' ) ),
						'edit_url'    => array( 'type' => 'string' ),
						'preview_url' => array( 'type' => 'string' ),
						'warnings'    => array( 'type' => 'array' ),
					),
				),
				'execute_callback'    => array( __CLASS__, 'create_page' ),
				'permission_callback' => array( __CLASS__, 'can_create_pages' ),
				'meta'                => $meta( false, false, false ),
			)
		);

		wp_register_ability(
			'kheroa-design/apply-style-variation',
			array(
				'label'               => __( 'Apply a style variation', 'kheroa-core' ),
				'description'         => __( 'Applies one of the theme style variations (colours, typography or a full style) to the site styles, as the Site Editor does. By default it only simulates and lists what would change; with dry_run false it saves the change as a Global Styles revision, which can be undone from the Site Editor.', 'kheroa-core' ),
				'category'            => 'kheroa-design',
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'slug'    => array(
							'type'        => 'string',
							'minLength'   => 1,
							'description' => __( 'Variation slug from kheroa-design/manifest.', 'kheroa-core' ),
						),
						'dry_run' => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
					'required'             => array( 'slug' ),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'variation' => array( 'type' => 'string' ),
						'applied'   => array( 'type' => 'boolean' ),
						'changes'   => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
						'revision'  => array( 'type' => array( 'integer', 'null' ) ),
					),
				),
				'execute_callback'    => array( __CLASS__, 'apply_style_variation' ),
				'permission_callback' => array( __CLASS__, 'can_edit_styles' ),
				'meta'                => $meta( false, false, true ),
			)
		);
	}

	/**
	 * Output schema of a validation report.
	 *
	 * @since 0.1.0
	 * @return array<string,mixed>
	 */
	private static function report_schema() {
		$issue = array(
			'type'       => 'object',
			'properties' => array(
				'path'    => array( 'type' => 'string' ),
				'block'   => array( 'type' => array( 'string', 'null' ) ),
				'code'    => array( 'type' => 'string' ),
				'message' => array( 'type' => 'string' ),
			),
		);
		return array(
			'type'       => 'object',
			'properties' => array(
				'valid'    => array( 'type' => 'boolean' ),
				'blocks'   => array( 'type' => 'integer' ),
				'errors'   => array(
					'type'  => 'array',
					'items' => $issue,
				),
				'warnings' => array(
					'type'  => 'array',
					'items' => $issue,
				),
			),
		);
	}

	/**
	 * Returns the design system of the active theme.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed>|null $input Ability input.
	 * @return array<string,mixed>
	 */
	public static function manifest( $input = null ) {
		$input    = is_array( $input ) ? $input : array();
		$theme    = wp_get_theme();
		$settings = wp_get_global_settings();
		$data     = array(
			'theme'              => array(
				'name'           => $theme->get( 'Name' ),
				'stylesheet'     => $theme->get_stylesheet(),
				'template'       => $theme->get_template(),
				'version'        => $theme->get( 'Version' ),
				'is_block_theme' => wp_is_block_theme(),
				'language'       => determine_locale(),
			),
			'layout'             => array(
				'content_size' => $settings['layout']['contentSize'] ?? null,
				'wide_size'    => $settings['layout']['wideSize'] ?? null,
			),
			'presets'            => self::presets( $settings ),
			'style_variations'   => self::style_variations(),
			'section_styles'     => self::section_styles(),
			'block_styles'       => self::block_styles(),
			'pattern_categories' => self::pattern_categories(),
			'patterns'           => self::patterns( ! empty( $input['include_core_patterns'] ) ),
			'templates'          => self::templates( 'wp_template' ),
			'template_parts'     => self::templates( 'wp_template_part' ),
			'guidance'           => self::guidance(),
		);
		if ( ! empty( $input['include_block_types'] ) ) {
			$data['block_types'] = array_keys( WP_Block_Type_Registry::get_instance()->get_all_registered() );
			sort( $data['block_types'] );
		}
		return $data;
	}

	/**
	 * Returns the markup of one pattern.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $input Ability input.
	 * @return array<string,string>|WP_Error
	 */
	public static function get_pattern( $input ) {
		$name    = (string) ( $input['name'] ?? '' );
		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $name );
		if ( ! $pattern ) {
			return new WP_Error( 'kheroa_core_unknown_pattern', __( 'There is no pattern with that name. List them with kheroa-design/manifest.', 'kheroa-core' ), array( 'status' => 404 ) );
		}
		return array(
			'name'        => $pattern['name'],
			'title'       => (string) ( $pattern['title'] ?? '' ),
			'description' => (string) ( $pattern['description'] ?? '' ),
			'content'     => (string) ( $pattern['content'] ?? '' ),
		);
	}

	/**
	 * Returns attributes, supports, styles and nesting rules of block types.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $input Ability input.
	 * @return array<int,array<string,mixed>>
	 */
	public static function block_types( $input ) {
		$registry = WP_Block_Type_Registry::get_instance();
		$styles   = WP_Block_Styles_Registry::get_instance();
		$out      = array();
		foreach ( array_slice( array_unique( (array) ( $input['names'] ?? array() ) ), 0, self::MAX_BLOCK_TYPES ) as $name ) {
			$type = $registry->get_registered( (string) $name );
			if ( ! $type ) {
				$out[] = array(
					'name'       => (string) $name,
					'registered' => false,
				);
				continue;
			}
			$out[] = array(
				'name'           => $type->name,
				'registered'     => true,
				'title'          => $type->title,
				'description'    => $type->description,
				'category'       => $type->category,
				'parent'         => $type->parent,
				'ancestor'       => $type->ancestor,
				'allowed_blocks' => $type->allowed_blocks ?? null,
				'attributes'     => $type->get_attributes(),
				'supports'       => $type->supports,
				'styles'         => array_values(
					array_map(
						static function ( $style ) {
							return array(
								'name'  => $style['name'],
								'label' => $style['label'] ?? $style['name'],
							);
						},
						$styles->get_registered_styles_for_block( $type->name )
					)
				),
				'dynamic'        => $type->is_dynamic(),
			);
		}
		return $out;
	}

	/**
	 * Checks block markup against what is registered on this site.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $input Ability input.
	 * @return array<string,mixed>
	 */
	public static function validate_markup( $input ) {
		$content = (string) ( $input['content'] ?? '' );
		$report  = array(
			'valid'    => true,
			'blocks'   => 0,
			'errors'   => array(),
			'warnings' => array(),
		);
		if ( strlen( $content ) > self::MAX_MARKUP ) {
			$report['valid']    = false;
			$report['errors'][] = self::issue( '', null, 'too_large', __( 'The markup is too large for one call.', 'kheroa-core' ) );
			return $report;
		}
		$context = array(
			'presets'  => self::preset_slugs( wp_get_global_settings() ),
			'patterns' => WP_Block_Patterns_Registry::get_instance(),
			'parts'    => wp_list_pluck( self::templates( 'wp_template_part' ), 'slug' ),
			'types'    => WP_Block_Type_Registry::get_instance(),
			'styles'   => WP_Block_Styles_Registry::get_instance(),
			'sections' => wp_list_pluck( self::section_styles(), 'blocks', 'slug' ),
		);
		self::walk( parse_blocks( $content ), '', $context, $report );
		$report['valid'] = empty( $report['errors'] );
		return $report;
	}

	/**
	 * Creates a draft or pending page from checked block markup.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $input Ability input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function create_page( $input ) {
		$report = self::validate_markup( array( 'content' => (string) ( $input['content'] ?? '' ) ) );
		if ( ! $report['valid'] ) {
			return new WP_Error(
				'kheroa_core_invalid_markup',
				__( 'The markup has errors. Fix them and try again; kheroa-design/validate-markup lists them.', 'kheroa-core' ),
				array(
					'status' => 422,
					'errors' => $report['errors'],
				)
			);
		}

		$template = sanitize_key( (string) ( $input['template'] ?? '' ) );
		if ( '' !== $template && ! in_array( $template, wp_list_pluck( self::templates( 'wp_template' ), 'slug' ), true ) ) {
			return new WP_Error( 'kheroa_core_unknown_template', __( 'There is no template with that slug. List them with kheroa-design/manifest.', 'kheroa-core' ), array( 'status' => 422 ) );
		}

		$parent = absint( $input['parent'] ?? 0 );
		if ( $parent && 'page' !== get_post_type( $parent ) ) {
			return new WP_Error( 'kheroa_core_bad_parent', __( 'The parent must be an existing page.', 'kheroa-core' ), array( 'status' => 422 ) );
		}

		$wpml     = has_action( 'wpml_set_element_language_details' );
		$language = $wpml ? sanitize_key( (string) ( $input['language'] ?? '' ) ) : '';
		if ( '' !== $language ) {
			$active = (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API filter.
			if ( ! isset( $active[ $language ] ) ) {
				return new WP_Error( 'kheroa_core_unknown_language', __( 'That language is not active in WPML.', 'kheroa-core' ), array( 'status' => 422 ) );
			}
		}
		$original = absint( $input['translation_of'] ?? 0 );
		if ( $original && ( ! $wpml || 'page' !== get_post_type( $original ) ) ) {
			return new WP_Error( 'kheroa_core_bad_original', __( 'translation_of must be an existing page, and WPML must be active.', 'kheroa-core' ), array( 'status' => 422 ) );
		}

		$postarr = array(
			'post_type'    => 'page',
			'post_status'  => 'pending' === ( $input['status'] ?? '' ) ? 'pending' : 'draft',
			'post_title'   => sanitize_text_field( (string) $input['title'] ),
			'post_content' => (string) $input['content'],
			'post_excerpt' => sanitize_textarea_field( (string) ( $input['excerpt'] ?? '' ) ),
			'post_parent'  => $parent,
		);
		if ( ! empty( $input['slug'] ) ) {
			$postarr['post_name'] = sanitize_title( (string) $input['slug'] );
		}
		if ( '' !== $template ) {
			$postarr['page_template'] = $template;
		}

		// wp_insert_post() unslashes its input; block attributes keep their backslashes only if slashed first.
		$id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		if ( '' !== $language ) {
			$trid    = $original ? apply_filters( 'wpml_element_trid', null, $original, 'post_page' ) : false; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API filter.
			$details = array(
				'element_id'    => $id,
				'element_type'  => 'post_page',
				'trid'          => $trid ? $trid : false,
				'language_code' => $language,
			);
			do_action( 'wpml_set_element_language_details', $details ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API action.
		}

		return array(
			'id'          => $id,
			'status'      => get_post_status( $id ),
			'template'    => '' !== $template ? $template : 'default',
			'language'    => '' !== $language ? $language : null,
			'edit_url'    => (string) get_edit_post_link( $id, 'raw' ),
			'preview_url' => (string) get_preview_post_link( $id ),
			'warnings'    => $report['warnings'],
		);
	}

	/**
	 * Post with the user's Global Styles for the active theme, created when missing.
	 *
	 * WordPress links a new post to the theme only if the current user may assign the term. From
	 * WP-CLI there is no user: the post stays orphan, the site ignores it and every call adds another.
	 *
	 * @return WP_Post|null
	 */
	public static function user_post(): ?WP_Post {
		$data = WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme(), true );
		$post = ! empty( $data['ID'] ) ? get_post( (int) $data['ID'] ) : null;
		if ( $post && ! has_term( get_stylesheet(), 'wp_theme', $post ) ) {
			wp_set_object_terms( $post->ID, get_stylesheet(), 'wp_theme' );
			wp_clean_theme_json_cache();
		}
		return $post;
	}

	/**
	 * Applies a theme style variation to the site styles, or simulates it.
	 *
	 * Colour and typography variations are merged into the current site styles,
	 * as the Site Editor does: the keys they define replace the current ones and
	 * the rest stays. A full variation replaces the site styles. Preset lists
	 * are replaced whole, never merged item by item.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $input Ability input.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function apply_style_variation( $input ) {
		$slug      = sanitize_title( (string) ( $input['slug'] ?? '' ) );
		$variation = null;
		foreach ( WP_Theme_JSON_Resolver::get_style_variations() as $candidate ) {
			if ( ( $candidate['slug'] ?? sanitize_title( $candidate['title'] ?? '' ) ) === $slug ) {
				$variation = $candidate;
				break;
			}
		}
		if ( ! $variation ) {
			return new WP_Error( 'kheroa_core_unknown_variation', __( 'There is no style variation with that slug. List them with kheroa-design/manifest.', 'kheroa-core' ), array( 'status' => 404 ) );
		}

		$partial = self::variation_scope( $variation );
		$changes = array();
		foreach ( array( 'settings', 'styles' ) as $root ) {
			foreach ( array_keys( (array) ( $variation[ $root ] ?? array() ) ) as $key ) {
				$changes[] = $root . '.' . $key;
			}
		}
		if ( 'full' === $partial ) {
			$changes[] = __( 'replaces all site styles', 'kheroa-core' );
		}

		$result = array(
			'variation' => (string) ( $variation['title'] ?? $slug ),
			'applied'   => false,
			'changes'   => $changes,
			'revision'  => null,
		);
		if ( ! array_key_exists( 'dry_run', $input ) || false !== $input['dry_run'] ) {
			return $result;
		}

		$post = self::user_post();
		if ( ! $post ) {
			return new WP_Error( 'kheroa_core_no_global_styles', __( 'The site styles could not be loaded.', 'kheroa-core' ), array( 'status' => 500 ) );
		}
		$current = json_decode( $post->post_content, true );
		$current = is_array( $current ) ? $current : array();
		$base    = array(
			'version'                     => $current['version'] ?? WP_Theme_JSON::LATEST_SCHEMA,
			'isGlobalStylesUserThemeJSON' => true,
		);
		if ( 'full' === $partial ) {
			$next = $base + array(
				'settings' => (array) ( $variation['settings'] ?? array() ),
				'styles'   => (array) ( $variation['styles'] ?? array() ),
			);
			if ( ! empty( $variation['title'] ) ) {
				$next['title'] = $variation['title'];
			}
		} else {
			$next = $base + $current;
			foreach ( array( 'settings', 'styles' ) as $root ) {
				$next[ $root ] = self::merge( (array) ( $current[ $root ] ?? array() ), (array) ( $variation[ $root ] ?? array() ) );
			}
		}

		$updated = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => wp_json_encode( $next ),
				)
			),
			true
		);
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
		if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
			wp_clean_theme_json_cache();
		}
		$revisions          = wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 1 ) );
		$result['applied']  = true;
		$result['revision'] = $revisions ? (int) array_key_first( $revisions ) : null;
		return $result;
	}

	/**
	 * Says whether a variation changes only colours, only typography or everything.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $variation Style variation.
	 * @return string colors, typography or full.
	 */
	private static function variation_scope( $variation ) {
		$settings = array_keys( (array) ( $variation['settings'] ?? array() ) );
		if ( array( 'color' ) === $settings ) {
			return 'colors';
		}
		if ( array( 'typography' ) === $settings ) {
			return 'typography';
		}
		return 'full';
	}

	/**
	 * Merges theme.json data: associative arrays key by key, lists replaced whole.
	 *
	 * @since 0.1.0
	 * @param array<mixed> $base   Current data.
	 * @param array<mixed> $change Data that wins.
	 * @return array<mixed>
	 */
	private static function merge( $base, $change ) {
		foreach ( $change as $key => $value ) {
			if ( is_array( $value ) && ! array_is_list( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) && ! array_is_list( $base[ $key ] ) ) {
				$base[ $key ] = self::merge( $base[ $key ], $value );
			} else {
				$base[ $key ] = $value;
			}
		}
		return $base;
	}

	/**
	 * Walks parsed blocks and fills the validation report.
	 *
	 * @since 0.1.0
	 * @param array<int,array<string,mixed>> $blocks  Parsed blocks.
	 * @param string                         $prefix  Path of the parent block.
	 * @param array<string,mixed>            $context Registries and preset slugs.
	 * @param array<string,mixed>            $report  Report, by reference.
	 * @return void
	 */
	private static function walk( $blocks, $prefix, $context, &$report ) {
		$position = 0;
		foreach ( $blocks as $block ) {
			$name = $block['blockName'] ?? null;
			if ( null === $name ) {
				if ( '' !== trim( wp_strip_all_tags( (string) ( $block['innerHTML'] ?? '' ) ) ) || preg_match( '/<(img|iframe|video|form|table)\b/i', (string) ( $block['innerHTML'] ?? '' ) ) ) {
					$report['warnings'][] = self::issue( $prefix, null, 'outside_blocks', __( 'Content outside any block becomes a Classic block. Wrap it in native blocks.', 'kheroa-core' ) );
				}
				continue;
			}
			++$position;
			++$report['blocks'];
			$path  = ( '' === $prefix ? '' : $prefix . '.' ) . $position;
			$attrs = (array) ( $block['attrs'] ?? array() );

			if ( ! $context['types']->is_registered( $name ) ) {
				$report['errors'][] = self::issue( $path, $name, 'unknown_block', __( 'This block type is not registered on the site.', 'kheroa-core' ) );
			} elseif ( in_array( $name, array( 'core/html', 'core/freeform' ), true ) ) {
				$report['warnings'][] = self::issue( $path, $name, 'raw_html', __( 'Raw HTML cannot be edited with the design tools. Use native blocks if they can do it.', 'kheroa-core' ) );
			}

			if ( 'core/pattern' === $name && ! $context['patterns']->is_registered( (string) ( $attrs['slug'] ?? '' ) ) ) {
				$report['errors'][] = self::issue( $path, $name, 'unknown_pattern', __( 'The referenced pattern does not exist.', 'kheroa-core' ) );
			}
			if ( 'core/template-part' === $name && ! in_array( (string) ( $attrs['slug'] ?? '' ), $context['parts'], true ) ) {
				$report['errors'][] = self::issue( $path, $name, 'unknown_template_part', __( 'The referenced template part does not exist.', 'kheroa-core' ) );
			}

			foreach ( self::SLUG_ATTRIBUTES as $attribute => $type ) {
				if ( isset( $attrs[ $attribute ] ) && is_string( $attrs[ $attribute ] ) && ! in_array( $attrs[ $attribute ], $context['presets'][ $type ] ?? array(), true ) ) {
					/* translators: 1: block attribute, 2: preset slug. */
					$report['errors'][] = self::issue( $path, $name, 'unknown_preset', sprintf( __( '%1$s uses "%2$s", which is not a preset of this theme.', 'kheroa-core' ), $attribute, $attrs[ $attribute ] ) );
				}
			}

			$json = (string) wp_json_encode( $attrs );
			if ( preg_match_all( '/var:preset\|([a-z-]+)\|([a-z0-9_-]+)/', $json, $refs, PREG_SET_ORDER ) ) {
				foreach ( $refs as $ref ) {
					if ( isset( $context['presets'][ $ref[1] ] ) && ! in_array( $ref[2], $context['presets'][ $ref[1] ], true ) ) {
						/* translators: %s: preset reference. */
						$report['errors'][] = self::issue( $path, $name, 'unknown_preset', sprintf( __( '%s is not a preset of this theme.', 'kheroa-core' ), $ref[0] ) );
					}
				}
			}
			if ( isset( $attrs['style'] ) && preg_match( '/#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(/i', (string) wp_json_encode( $attrs['style'] ) ) ) {
				$report['warnings'][] = self::issue( $path, $name, 'hard_coded_color', __( 'Hard-coded colour: it will not follow the style variations. Use a palette colour or a section style.', 'kheroa-core' ) );
			}

			if ( ! empty( $attrs['className'] ) && preg_match_all( '/\bis-style-([a-z0-9-]+)/', (string) $attrs['className'], $classes ) ) {
				$known = array_keys( $context['styles']->get_registered_styles_for_block( $name ) );
				foreach ( $classes[1] as $style ) {
					$section = in_array( $name, (array) ( $context['sections'][ $style ] ?? array() ), true );
					if ( ! $section && ! in_array( $style, $known, true ) && ! in_array( $style, self::CORE_EDITOR_STYLES, true ) ) {
						/* translators: %s: block style class name. */
						$report['warnings'][] = self::issue( $path, $name, 'unknown_style', sprintf( __( 'is-style-%s is not a registered style for this block.', 'kheroa-core' ), $style ) );
					}
				}
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				self::walk( $block['innerBlocks'], $path, $context, $report );
			}
		}
	}

	/**
	 * Builds one entry of a validation report.
	 *
	 * @since 0.1.0
	 * @param string      $path    Block position, such as 2.1.3.
	 * @param string|null $block   Block name.
	 * @param string      $code    Machine-readable code.
	 * @param string      $message Explanation.
	 * @return array<string,string|null>
	 */
	private static function issue( $path, $block, $code, $message ) {
		return array(
			'path'    => $path,
			'block'   => $block,
			'code'    => $code,
			'message' => $message,
		);
	}

	/**
	 * Lists the presets of every origin, with the CSS reference to use.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $settings Merged global settings.
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	private static function presets( $settings ) {
		$values = array(
			'color'       => 'color',
			'gradient'    => 'gradient',
			'duotone'     => 'colors',
			'font-size'   => 'size',
			'font-family' => 'fontFamily',
			'spacing'     => 'size',
			'shadow'      => 'shadow',
		);
		$out    = array();
		foreach ( self::PRESETS as $type => $path ) {
			$out[ $type ] = array();
			foreach ( array( 'default', 'theme', 'custom' ) as $origin ) {
				foreach ( (array) ( $settings[ $path[0] ][ $path[1] ][ $origin ] ?? array() ) as $preset ) {
					if ( empty( $preset['slug'] ) ) {
						continue;
					}
					$out[ $type ][] = array(
						'slug'   => $preset['slug'],
						'name'   => $preset['name'] ?? $preset['slug'],
						'value'  => $preset[ $values[ $type ] ] ?? null,
						'origin' => $origin,
						'ref'    => 'var:preset|' . $type . '|' . $preset['slug'],
					);
				}
			}
		}
		return $out;
	}

	/**
	 * Lists the preset slugs by type, for validation.
	 *
	 * @since 0.1.0
	 * @param array<string,mixed> $settings Merged global settings.
	 * @return array<string,array<int,string>>
	 */
	private static function preset_slugs( $settings ) {
		$out = array();
		foreach ( self::presets( $settings ) as $type => $presets ) {
			$out[ $type ] = wp_list_pluck( $presets, 'slug' );
		}
		return $out;
	}

	/**
	 * Lists the theme-level style variations.
	 *
	 * @since 0.1.0
	 * @return array<int,array<string,string>>
	 */
	private static function style_variations() {
		$out = array();
		foreach ( WP_Theme_JSON_Resolver::get_style_variations() as $variation ) {
			$out[] = array(
				'slug'  => $variation['slug'] ?? sanitize_title( $variation['title'] ?? '' ),
				'title' => (string) ( $variation['title'] ?? '' ),
				'scope' => self::variation_scope( $variation ),
			);
		}
		return $out;
	}

	/**
	 * Lists the section styles (block style variations from theme.json files).
	 *
	 * @since 0.1.0
	 * @return array<int,array<string,mixed>>
	 */
	private static function section_styles() {
		$out = array();
		foreach ( WP_Theme_JSON_Resolver::get_style_variations( 'block' ) as $variation ) {
			$slug  = $variation['slug'] ?? sanitize_title( $variation['title'] ?? '' );
			$out[] = array(
				'slug'      => $slug,
				'title'     => (string) ( $variation['title'] ?? $slug ),
				'blocks'    => array_values( (array) ( $variation['blockTypes'] ?? array() ) ),
				'className' => 'is-style-' . $slug,
			);
		}
		return $out;
	}

	/**
	 * Lists the block styles registered on the server.
	 *
	 * @since 0.1.0
	 * @return array<int,array<string,string>>
	 */
	private static function block_styles() {
		$out = array();
		foreach ( WP_Block_Styles_Registry::get_instance()->get_all_registered() as $block => $styles ) {
			foreach ( $styles as $style ) {
				$out[] = array(
					'block'     => $block,
					'name'      => $style['name'],
					'label'     => (string) ( $style['label'] ?? $style['name'] ),
					'className' => 'is-style-' . $style['name'],
				);
			}
		}
		return $out;
	}

	/**
	 * Lists the pattern categories.
	 *
	 * @since 0.1.0
	 * @return array<int,array<string,string>>
	 */
	private static function pattern_categories() {
		$out = array();
		foreach ( WP_Block_Pattern_Categories_Registry::get_instance()->get_all_registered() as $category ) {
			$out[] = array(
				'name'  => $category['name'],
				'label' => (string) ( $category['label'] ?? $category['name'] ),
			);
		}
		return $out;
	}

	/**
	 * Lists the registered patterns, without their markup.
	 *
	 * @since 0.1.0
	 * @param bool $include_core Whether to include the patterns of WordPress itself.
	 * @return array<int,array<string,mixed>>
	 */
	private static function patterns( $include_core ) {
		$out = array();
		foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern ) {
			if ( ! $include_core && str_starts_with( $pattern['name'], 'core/' ) ) {
				continue;
			}
			$out[] = array(
				'name'           => $pattern['name'],
				'title'          => (string) ( $pattern['title'] ?? '' ),
				'description'    => (string) ( $pattern['description'] ?? '' ),
				'categories'     => array_values( (array) ( $pattern['categories'] ?? array() ) ),
				'block_types'    => array_values( (array) ( $pattern['blockTypes'] ?? array() ) ),
				'template_types' => array_values( (array) ( $pattern['templateTypes'] ?? array() ) ),
				'inserter'       => (bool) ( $pattern['inserter'] ?? true ),
				'viewport_width' => $pattern['viewportWidth'] ?? null,
			);
		}
		return $out;
	}

	/**
	 * Lists templates or template parts.
	 *
	 * @since 0.1.0
	 * @param string $type wp_template or wp_template_part.
	 * @return array<int,array<string,mixed>>
	 */
	private static function templates( $type ) {
		$out = array();
		foreach ( get_block_templates( array(), $type ) as $template ) {
			$entry = array(
				'slug'        => $template->slug,
				'title'       => is_string( $template->title ) ? $template->title : '',
				'description' => (string) $template->description,
				'source'      => $template->source,
				'customized'  => 'custom' === $template->source && $template->has_theme_file,
			);
			if ( 'wp_template_part' === $type ) {
				$entry['area'] = $template->area;
			} else {
				$entry['is_custom'] = (bool) $template->is_custom;
			}
			$out[] = $entry;
		}
		return $out;
	}

	/**
	 * Working rules for agents that build pages from a template or sketch.
	 *
	 * @since 0.1.0
	 * @return array<int,string>
	 */
	private static function guidance() {
		$rules = array(
			'Map every section of the sketch to a pattern from this manifest first. Fetch it with kheroa-design/get-pattern, replace its texts and images, and keep its structure. Build from blocks only what no pattern covers.',
			'Use presets, never raw values: colour slugs in backgroundColor/textColor, var:preset|spacing|… for padding, margin and gap, fontSize slugs for text. Hard-coded colours and sizes do not follow the style variations.',
			'For coloured full-width bands use a section style (className is-style-section-…) on an align full core/group, not custom colours: section styles adapt to every colour variation.',
			'Change the global look with a style variation (kheroa-design/apply-style-variation, simulate first) instead of editing global styles one value at a time.',
			'Pages whose first pattern has its own main heading need a template without an automatic title (see each template and pattern description). Keep one h1 per page and headings in order.',
			'Images must already be in the Media Library: use their IDs and URLs in core/image or core/cover, always with a meaningful alt text.',
			'Do not use core/html or custom CSS for layout. If something cannot be built with native blocks, say so instead of forcing it.',
			'Check the markup with kheroa-design/validate-markup, then create the page with kheroa-design/create-page. Pages are saved as drafts: a person reviews and publishes them.',
		);
		/**
		 * Filters the working rules given to agents with the design manifest.
		 *
		 * Themes and plugins can add rules about their own patterns, templates
		 * or styles.
		 *
		 * @since 0.1.0
		 * @param string[] $rules Rules, one sentence or short paragraph each.
		 */
		return array_values( array_filter( array_map( 'strval', (array) apply_filters( 'kheroa_core_design_guidance', $rules ) ) ) );
	}
}
