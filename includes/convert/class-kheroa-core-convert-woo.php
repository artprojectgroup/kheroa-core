<?php
/**
 * WooCommerce elements of the page builders as WooCommerce blocks.
 *
 * @package KheroaCore
 * @since 0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product, shop, cart and account elements.
 */
class Kheroa_Core_Convert_Woo {

	/**
	 * Parts of a product that are one block.
	 */
	private const PARTS = array(
		'title'       => array( 'core/post-title', array( 'level' => 1 ) ),
		'price'       => array( 'woocommerce/product-price', array( 'isDescendentOfSingleProductTemplate' => true ) ),
		'images'      => array( 'woocommerce/product-image-gallery', array() ),
		'cart'        => array( 'woocommerce/add-to-cart-form', array() ),
		'rating'      => array( 'woocommerce/product-rating', array( 'isDescendentOfSingleProductTemplate' => true ) ),
		'stock'       => array( 'woocommerce/product-stock-indicator', array( 'isDescendentOfSingleProductTemplate' => true ) ),
		'sku'         => array( 'woocommerce/product-sku', array() ),
		'excerpt'     => array( 'core/post-excerpt', array( 'excerptLength' => 100 ) ),
		'content'     => array( 'core/post-content', array() ),
		'tabs'        => array( 'woocommerce/product-details', array() ),
		'information' => array( 'woocommerce/product-specifications', array() ),
		'reviews'     => array( 'woocommerce/product-reviews', array() ),
		'breadcrumbs' => array( 'woocommerce/breadcrumbs', array() ),
		'notices'     => array( 'woocommerce/store-notices', array() ),
		'description' => array( 'core/term-description', array() ),
		'count'       => array( 'woocommerce/product-results-count', array() ),
		'sorting'     => array( 'woocommerce/catalog-sorting', array() ),
		'mini-cart'   => array( 'woocommerce/mini-cart', array() ),
		'account'     => array( 'woocommerce/customer-account', array( 'displayStyle' => 'icon_only' ) ),
	);

	/**
	 * Collections of the Product Collection block.
	 */
	private const COLLECTIONS = array(
		'current'     => 'product-catalog',
		'featured'    => 'featured',
		'sale'        => 'on-sale',
		'best'        => 'best-sellers',
		'top'         => 'top-rated',
		'ids'         => 'hand-picked',
		'related'     => 'related',
		'upsells'     => 'upsells',
		'cross-sells' => 'cross-sells',
	);

	/**
	 * Tell in the report that WooCommerce is off.
	 *
	 * @param Kheroa_Core_Convert_Builder $c    Converter.
	 * @param array<string,mixed>         $node Element.
	 * @return void
	 */
	private static function check( Kheroa_Core_Convert_Builder $c, array $node ): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			$c->report->note( $node['tag'], 'woocommerce-inactive' );
		}
	}

	/**
	 * Part of a product.
	 *
	 * @param Kheroa_Core_Convert_Builder        $c     Converter.
	 * @param array<string,mixed>                $node  Element.
	 * @param string                             $part  Part: title, price, images, cart, meta….
	 * @param array<string,array<string,string>> $found Look of its text.
	 * @return array<int,array<string,mixed>>
	 */
	public static function part( Kheroa_Core_Convert_Builder $c, array $node, string $part, array $found = array() ): array {
		self::check( $c, $node );
		if ( 'meta' === $part ) {
			return array(
				Kheroa_Core_Convert_Blocks::group(
					array(
						Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-sku', array( 'prefix' => __( 'SKU:', 'kheroa-core' ) . ' ' ) ),
						Kheroa_Core_Convert_Blocks::make(
							'core/post-terms',
							array(
								'term'   => 'product_cat',
								'prefix' => __( 'Categories:', 'kheroa-core' ) . ' ',
							)
						),
						Kheroa_Core_Convert_Blocks::make(
							'core/post-terms',
							array(
								'term'   => 'product_tag',
								'prefix' => __( 'Tags:', 'kheroa-core' ) . ' ',
							)
						),
					),
					$c->box( $node, 'core/group', array( 'layout' => array( 'type' => 'flex' ) ), $c::join( $c->box_css( $node ), $found ) )
				),
			);
		}
		if ( ! isset( self::PARTS[ $part ] ) ) {
			return array();
		}
		list( $name, $attrs ) = self::PARTS[ $part ];
		if ( in_array( $part, array( 'title', 'price', 'excerpt' ), true ) ) {
			return array( Kheroa_Core_Convert_Blocks::make( $name, $c->box( $node, $name, $attrs, $c::join( $c->box_css( $node ), $found ) ) ) );
		}
		if ( $found ) {
			return array( Kheroa_Core_Convert_Blocks::group( array( Kheroa_Core_Convert_Blocks::make( $name, $attrs ) ), $c->box( $node, 'core/group', array( 'layout' => array( 'type' => 'default' ) ), $c::join( $c->box_css( $node ), $found ) ) ) );
		}
		return array( Kheroa_Core_Convert_Blocks::make( $name, $attrs ) );
	}

	/**
	 * Cart, checkout, account and order tracking pages.
	 *
	 * @param Kheroa_Core_Convert_Builder $c    Converter.
	 * @param array<string,mixed>         $node Element.
	 * @param string                      $page cart, checkout, my_account or order_tracking.
	 * @return array<int,array<string,mixed>>
	 */
	public static function page( Kheroa_Core_Convert_Builder $c, array $node, string $page ): array {
		self::check( $c, $node );
		$c->mark( $node, 'approximated', 'classic-page-with-the-theme-look' );
		if ( in_array( $page, array( 'cart', 'checkout' ), true ) ) {
			return array( Kheroa_Core_Convert_Blocks::make( 'woocommerce/classic-shortcode', array( 'shortcode' => $page ) ) );
		}
		return array( Kheroa_Core_Convert_Blocks::shortcode( '[woocommerce_' . $page . ']' ) );
	}

	/**
	 * Grid of categories.
	 *
	 * @param Kheroa_Core_Convert_Builder $c     Converter.
	 * @param array<string,mixed>         $node  Element.
	 * @param array<string,string|int>    $attrs columns, number, ids, parent, orderby, order and hide_empty.
	 * @return array<int,array<string,mixed>>
	 */
	public static function categories( Kheroa_Core_Convert_Builder $c, array $node, array $attrs ): array {
		self::check( $c, $node );
		$text = '';
		foreach ( $attrs as $name => $value ) {
			$text .= '' !== (string) $value ? ' ' . $name . '="' . esc_attr( (string) $value ) . '"' : '';
		}
		return array( Kheroa_Core_Convert_Blocks::shortcode( '[product_categories' . $text . ']' ) );
	}

	/**
	 * List of products.
	 *
	 * @param Kheroa_Core_Convert_Builder                      $c       Converter.
	 * @param array<string,mixed>                              $node    Element.
	 * @param array<string,mixed>                              $options type (recent or one of the collections), number,
	 *                                                                  columns (desktop, tablet and phone), gap, order,
	 *                                                                  orderBy, terms (IDs of product_cat), ids, offset,
	 *                                                                  pages, tools, heading, hide (image, title,
	 *                                                                  rating, price, button, sale), align,
	 *                                                                  slider (products at once in a carousel) and
	 *                                                                  terms_of (taxonomy over the title). With layout
	 *                                                                  (below, beside or over) the texts go in a box:
	 *                                                                  texts_class, texts_place, image_width and veil.
	 * @param array<string,array<string,array<string,string>>> $looks   title, price, button, image, sale, terms, texts and card.
	 * @return array<int,array<string,mixed>>
	 */
	public static function products( Kheroa_Core_Convert_Builder $c, array $node, array $options, array $looks = array() ): array {
		self::check( $c, $node );
		$type    = (string) ( $options['type'] ?? 'recent' );
		$columns = array_values( (array) ( $options['columns'] ?? array( 4 ) ) );
		$columns = array_map( static fn( $n ) => max( 1, min( 8, (int) $n ) ), $columns );
		$columns = $columns + array(
			1 => min( 2, $columns[0] ),
			2 => 1,
		);
		$gap     = (string) ( $options['gap'] ?? '30px' );
		$orders  = array(
			'title'      => 'title',
			'name'       => 'title',
			'price'      => 'price',
			'popularity' => 'popularity',
			'sales'      => 'popularity',
			'rating'     => 'rating',
			'menu_order' => 'menu_order',
			'rand'       => 'random',
		);
		$by      = $orders[ strtolower( (string) ( $options['orderBy'] ?? '' ) ) ] ?? 'date';
		$by      = array(
			'best' => 'popularity',
			'top'  => 'rating',
		)[ $type ] ?? $by;
		$query   = array(
			'perPage'                  => (int) ( $options['number'] ?? 0 ) > 0 ? (int) $options['number'] : 3 * $columns[0],
			'pages'                    => 0,
			'offset'                   => max( 0, (int) ( $options['offset'] ?? 0 ) ),
			'postType'                 => 'product',
			'order'                    => 'asc' === strtolower( (string) ( $options['order'] ?? '' ) ) ? 'asc' : 'desc',
			'orderBy'                  => $by,
			'inherit'                  => 'current' === $type,
			'isProductCollectionBlock' => true,
		);
		$terms   = array_values( array_filter( array_map( 'intval', (array) ( $options['terms'] ?? array() ) ) ) );
		if ( $terms ) {
			$query['taxQuery'] = array( 'product_cat' => $terms );
		}
		if ( 'featured' === $type ) {
			$query['featured'] = true;
		} elseif ( 'sale' === $type ) {
			$query['woocommerceOnSale'] = true;
		} elseif ( 'ids' === $type ) {
			$query['woocommerceHandPickedProducts'] = array_values( array_map( 'strval', array_filter( array_map( 'intval', (array) ( $options['ids'] ?? array() ) ) ) ) );
		}
		$hide  = (array) ( $options['hide'] ?? array() );
		$align = array( 'textAlign' => $c::side( (string) ( $options['align'] ?? 'left' ) ) );
		$item  = array();
		if ( ! in_array( 'image', $hide, true ) ) {
			$badge  = Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-sale-badge', array( 'align' => 'left' ) + $c->look( $node, $looks['sale'] ?? array(), '', 'sale' ) );
			$item[] = Kheroa_Core_Convert_Blocks::make(
				'woocommerce/product-image',
				array(
					'showSaleBadge' => false,
					'imageSizing'   => 'thumbnail',
				) + $c->look( $node, $looks['image'] ?? array(), '', 'photo', ' img' ),
				in_array( 'sale', $hide, true ) ? array() : array( $badge )
			);
		}
		if ( '' !== (string) ( $options['terms_of'] ?? '' ) ) {
			$item[] = Kheroa_Core_Convert_Blocks::make( 'core/post-terms', array( 'term' => $options['terms_of'] ) + $align + $c->look( $node, $looks['terms'] ?? array(), 'core/post-terms', 'terms' ) );
		}
		if ( ! in_array( 'title', $hide, true ) ) {
			$item[] = Kheroa_Core_Convert_Blocks::make(
				'core/post-title',
				array(
					'isLink' => true,
					'level'  => 3,
				) + $align + $c->look( $node, $c::join( array( '|' => array( 'font-size' => '1em' ) ), $looks['title'] ?? array() ), 'core/post-title', 'title' )
			);
		}
		if ( ! in_array( 'rating', $hide, true ) ) {
			$item[] = Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-rating', $align );
		}
		if ( ! in_array( 'price', $hide, true ) ) {
			$item[] = Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-price', $align + $c->look( $node, $looks['price'] ?? array(), '', 'price', ' .wc-block-components-product-price' ) );
		}
		if ( ! in_array( 'button', $hide, true ) ) {
			$item[] = Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-button', $align + $c->look( $node, $looks['button'] ?? array(), '', 'add', ' .wc-block-components-product-button__button' ) );
		}
		$place = (string) ( $options['layout'] ?? '' );
		if ( '' !== $place ) {
			// The texts go in their own box: under the image, beside it or over it.
			$photo = in_array( 'image', $hide, true ) ? array() : array_splice( $item, 0, 1 );
			$texts = $c->look( $node, $looks['texts'] ?? array(), 'core/group', 'texts' );
			$texts = $c::merge( array( 'layout' => array( 'type' => 'default' ) ), array( 'style' => array( 'spacing' => array( 'blockGap' => '0px' ) ) ), $texts, array( 'className' => trim( 'kheroa-product-texts ' . ( $options['texts_class'] ?? '' ) . ' ' . ( $texts['className'] ?? '' ) ) ) );
			$item  = $item ? array_merge( $photo, array( Kheroa_Core_Convert_Blocks::group( $item, $texts ) ) ) : $photo;
			$each  = '.' . $c::class_of( $node, 'products' ) . ' .wc-block-product';
			if ( 'beside' === $place ) {
				$c->add_css( $each . '{display:grid;grid-template-columns:' . ( $options['image_width'] ?? '50%' ) . ' minmax(0,1fr);align-items:center}' . $each . '>*{margin:0}' );
			} elseif ( 'over' === $place ) {
				$c->add_css( $each . '{display:grid;position:relative}' . $each . '>*{grid-area:1/1;margin:0}' . $each . '>.kheroa-product-texts{position:relative;z-index:1;align-self:' . ( $options['texts_place'] ?? 'end' ) . '}' . ( empty( $options['veil'] ) ? '' : $each . '>.wc-block-components-product-image a::after{content:"";position:absolute;inset:0;background:' . $options['veil'] . '}' ) );
			}
		}
		$name = $c::class_of( $node, 'products' );
		// WooCommerce gives each product a width that does not count its padding: the grid decides here.
		$grid   = '.' . $name . ' .wc-block-product-template.wc-block-product-template';
		$tracks = static fn( int $count ): string => 'grid-template-columns:repeat(' . $count . ',minmax(0,1fr))';
		$slides = (int) ( $options['slider'] ?? 0 );
		if ( $slides ) {
			$width = static fn( int $count ): string => 1 === $count ? '100%' : 'calc((100% - ' . ( $count - 1 ) . ' * ' . $gap . ') / ' . $count . ')';
			$c->add_css( $grid . '{display:flex;flex-wrap:nowrap;gap:' . $gap . ';overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:thin}' . $grid . '>.wc-block-product{flex:0 0 ' . $width( $columns[0] ) . '!important;width:auto!important;max-width:none!important;box-sizing:border-box;scroll-snap-align:start}' );
		} else {
			$c->add_css( $grid . '{display:grid;' . $tracks( $columns[0] ) . ';gap:' . $gap . '}' . $grid . '>.wc-block-product{width:auto!important;max-width:none!important;box-sizing:border-box}' );
		}
		foreach ( $c->devices() as $i => $device ) {
			$many = $columns[ $i + 1 ] ?? end( $columns );
			$c->add_css( $slides ? $grid . '>.wc-block-product{flex-basis:' . $width( $many ) . '!important}' : $grid . '{' . $tracks( $many ) . '}', $device );
		}
		$card  = $c->look( $node, $looks['card'] ?? array(), '', 'card', ' .wc-block-product' );
		$inner = array();
		if ( '' !== (string) ( $options['heading'] ?? '' ) ) {
			$inner[] = Kheroa_Core_Convert_Blocks::heading( $c::inline_html( (string) $options['heading'] ), 2 );
		}
		if ( ! empty( $options['tools'] ) ) {
			$inner[] = Kheroa_Core_Convert_Blocks::group(
				array( Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-results-count' ), Kheroa_Core_Convert_Blocks::make( 'woocommerce/catalog-sorting' ) ),
				array(
					'layout' => array(
						'type'           => 'flex',
						'justifyContent' => 'space-between',
					),
				)
			);
		}
		$inner[] = Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-template', $slides ? array( 'className' => 'kheroa-carousel-nav' ) : array(), $item );
		if ( ! empty( $options['pages'] ) ) {
			$inner[] = Kheroa_Core_Convert_Blocks::make(
				'core/query-pagination',
				array(
					'layout' => array(
						'type'           => 'flex',
						'justifyContent' => 'center',
					),
				),
				array( Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-previous' ), Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-numbers' ), Kheroa_Core_Convert_Blocks::make( 'core/query-pagination-next' ) )
			);
		}
		$class = $c::classes( $name . ' ' . ( $card['className'] ?? '' ) );
		$attrs = array(
			'queryId'       => $c::next_query(),
			'query'         => $query,
			'tagName'       => 'div',
			'displayLayout' => array(
				'type'          => 'flex',
				'columns'       => min( 6, $columns[0] ),
				'shrinkColumns' => false,
			),
		) + ( isset( self::COLLECTIONS[ $type ] ) ? array( 'collection' => 'woocommerce/product-collection/' . self::COLLECTIONS[ $type ] ) : array() ) + array( 'className' => $class );
		return array( Kheroa_Core_Convert_Blocks::make( 'woocommerce/product-collection', $attrs, $inner, '<div class="wp-block-woocommerce-product-collection ' . esc_attr( $class ) . '">', '</div>' ) );
	}

	/**
	 * Options of a WooCommerce shortcode as products() expects them.
	 *
	 * @param string               $name  products, recent_products, sale_products….
	 * @param array<string,string> $attrs Attributes.
	 * @return array<string,mixed>
	 */
	public static function from_shortcode( string $name, array $attrs ): array {
		$types = array(
			'featured_products'     => 'featured',
			'sale_products'         => 'sale',
			'best_selling_products' => 'best',
			'top_rated_products'    => 'top',
			'related_products'      => 'related',
		);
		$on    = static fn( string $key ): bool => in_array( strtolower( $attrs[ $key ] ?? '' ), array( '1', 'true', 'yes' ), true );
		$type  = $types[ $name ] ?? ( ! empty( $attrs['ids'] ) ? 'ids' : 'recent' );
		$type  = $on( 'on_sale' ) ? 'sale' : ( $on( 'best_selling' ) ? 'best' : ( $on( 'top_rated' ) ? 'top' : $type ) );
		return array(
			'type'    => 'featured' === ( $attrs['visibility'] ?? '' ) ? 'featured' : $type,
			'number'  => (int) ( $attrs['per_page'] ?? $attrs['limit'] ?? 0 ),
			'columns' => array( (int) ( $attrs['columns'] ?? 4 ) ),
			'order'   => $attrs['order'] ?? '',
			'orderBy' => $attrs['orderby'] ?? '',
			'ids'     => array_filter( explode( ',', $attrs['ids'] ?? '' ) ),
			'terms'   => Kheroa_Core_Convert_Builder::terms( $attrs['category'] ?? '', 'product_cat' ),
			'pages'   => $on( 'paginate' ),
		);
	}
}
