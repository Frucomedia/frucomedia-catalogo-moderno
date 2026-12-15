<?php
/**
 * Frucomedia Catálogo Moderno · Diseño del listado (tienda, categorías, etiquetas y búsquedas).
 *
 * Rejilla a ancho completo con fotos verticales, barra con «Filtrar», las categorías y «Ordenar (N)»,
 * segunda foto de la galería al pasar el ratón y un panel de filtros propio que usa los filtros nativos
 * de WooCommerce (filter_{atributo}), así que respeta el stock y la opción «Ocultar productos agotados».
 *
 * Con la opción en «Vista previa» solo lo ven quienes gestionan la tienda; los clientes siguen viendo la tienda actual.
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Layout {

	/** Parámetros de la URL que forman parte de un listado filtrado (el resto se ignora al construir enlaces). */
	const KEEP = array( 'orderby', 's', 'post_type', 'fcat_tag', 'fcat_sale', 'fcat_stock', 'min_price', 'max_price', 'rating_filter' );

	/** @var bool|null */
	private static $active = null;

	/** @var int Posición de la foto en la página (para alternar los fondos). */
	private static $index = 0;

	/** @var string|null Valor real de «Ocultar productos agotados» (antes de que «Solo con stock» lo fuerce). */
	private static $hide_oos = null;

	public static function init() {
		// Siempre (también con el diseño apagado): los valores que ofrece el panel dependen de los productos
		// y se refrescan al cambiar cualquiera o los ajustes.
		add_action( 'update_option_' . FCAT_Settings::OPTION, array( __CLASS__, 'flush_scope' ) );
		foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_delete_product', 'woocommerce_trash_product', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status', 'woocommerce_update_product_variation' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush_scope' ) );
		}
		if ( 'off' === FCAT_Settings::get( 'layout' ) ) {
			return;
		}
		// Después de que WooCommerce registre los atributos (init 5) y antes de que lea los filtros (pre_get_posts):
		// convierte filter_color[]=a&filter_color[]=b en filter_color=a,b.
		add_action( 'init', array( __CLASS__, 'normalize_request' ), 20 );
		add_action( 'woocommerce_product_query', array( __CLASS__, 'product_query' ) );
		add_action( 'wp', array( __CLASS__, 'setup' ) );
	}

	/** ¿Lo ve este usuario? (todos, o solo quien gestiona la tienda en la vista previa). */
	public static function for_user() {
		$mode = FCAT_Settings::get( 'layout' );
		return ( 'all' === $mode ) || ( 'admins' === $mode && current_user_can( 'manage_woocommerce' ) );
	}

	/** Valor real de «Ocultar productos agotados» (sin el «Solo con stock» de esta visita). */
	private static function hide_oos() {
		if ( null === self::$hide_oos ) {
			self::$hide_oos = (string) get_option( 'woocommerce_hide_out_of_stock_items' );
		}
		return self::$hide_oos;
	}

	public static function flush_scope() {
		update_option( 'fcat_scope_ver', absint( get_option( 'fcat_scope_ver', 1 ) ) + 1, false );
	}

	/** ¿Se aplica el diseño en esta página? Solo listados de productos y según la opción (todos o solo gestores). */
	public static function is_active() {
		if ( null !== self::$active ) {
			return self::$active;
		}
		if ( ! self::for_user() || is_admin() || wp_doing_ajax() || ! did_action( 'wp' ) ) {
			return false; // Sin guardar: antes de «wp» aún no se sabe qué página es.
		}
		self::$active = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) && ! is_product();
		return self::$active;
	}

	public static function setup() {
		if ( ! self::is_active() ) {
			return;
		}
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
		add_action( 'woocommerce_before_shop_loop', array( __CLASS__, 'render_bar' ), 1 );
		add_action( 'woocommerce_no_products_found', array( __CLASS__, 'render_bar' ), 1 );
		// Solo dentro del listado principal (no en el minicarrito, widgets ni otros bloques de productos).
		add_action( 'woocommerce_before_shop_loop', array( __CLASS__, 'loop_start' ), 0 );
		add_action( 'woocommerce_after_shop_loop', array( __CLASS__, 'loop_end' ), 999 );
		if ( FCAT_Settings::get( 'filters' ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'render_panel' ), 5 );
		}
	}

	public static function loop_start() {
		add_filter( 'woocommerce_product_get_image', array( __CLASS__, 'card_image' ), 20, 5 );
		// Datos de las fotos del listado en una sola consulta.
		if ( FCAT_Settings::get( 'tiles' ) && ! empty( $GLOBALS['wp_query']->posts ) ) {
			$ids = array();
			foreach ( $GLOBALS['wp_query']->posts as $post ) {
				$pid   = is_object( $post ) ? (int) $post->ID : (int) $post;
				$ids[] = (int) get_post_thumbnail_id( $pid );
				$g     = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $pid, '_product_image_gallery', true ) ) ) );
				if ( $g ) {
					$ids[] = (int) reset( $g );
				}
			}
			$ids = array_values( array_unique( array_filter( $ids ) ) );
			if ( $ids ) {
				update_meta_cache( 'post', $ids );
			}
		}
	}

	public static function loop_end() {
		remove_filter( 'woocommerce_product_get_image', array( __CLASS__, 'card_image' ), 20 );
	}

	public static function body_class( $classes ) {
		$classes[] = 'fcat-layout';
		if ( (int) FCAT_Settings::get( 'title_h' ) > 0 ) {
			$classes[] = 'fcat-title';
		}
		return $classes;
	}

	public static function assets() {
		wp_enqueue_style( 'fcat-layout', FCAT_URL . 'assets/fcat-layout.css', array(), FCAT_VERSION );
		$vars = '';
		foreach ( FCAT_Settings::tones() as $i => $c ) {
			$vars .= '--fcat-t' . (int) $i . ':' . $c . ';'; // Colores ya validados como hexadecimales.
		}
		$h = (int) FCAT_Settings::get( 'title_h' );
		if ( $h > 0 ) {
			$vars .= '--fcat-title-h:' . $h . 'px;';
		}
		wp_add_inline_style( 'fcat-layout', 'body.fcat-layout{' . $vars . '}' );
		wp_enqueue_script( 'fcat-layout', FCAT_URL . 'assets/fcat-layout.js', array(), FCAT_VERSION, true );
	}

	/* ------------------------------------------------------------------ Filtros: petición y consulta */

	/** Nombres de los parámetros de filtro de WooCommerce para un atributo: [ filter_color, query_type_color ]. */
	private static function params( $taxonomy ) {
		$slug = wc_attribute_taxonomy_slug( $taxonomy );
		return array( 'filter_' . $slug, 'query_type_' . $slug );
	}

	/** Atributos del panel: color, talla y los marcados en los ajustes (solo los que existen). */
	public static function filter_taxonomies() {
		$list = array_merge( array( FCAT_Settings::get( 'swatches_attr' ), FCAT_Settings::get( 'size_attr' ) ), (array) FCAT_Settings::get( 'filter_attrs' ) );
		$out  = array();
		foreach ( $list as $tax ) {
			$tax = (string) $tax;
			if ( '' !== $tax && taxonomy_exists( $tax ) && 0 === strpos( $tax, 'pa_' ) && ! in_array( $tax, $out, true ) ) {
				$out[] = $tax;
			}
		}
		return $out;
	}

	/**
	 * El formulario envía listas (filter_color[]=a&filter_color[]=b) para funcionar también sin JavaScript.
	 * WooCommerce espera «a,b»: se convierte antes de que lo lea. Solo se tocan nuestros parámetros.
	 */
	public static function normalize_request() {
		self::hide_oos(); // Se lee antes de que «Solo con stock» lo fuerce.
		if ( ! self::for_user() || is_admin() ) {
			return;
		}
		$keys = array( 'fcat_tag' );
		foreach ( self::filter_taxonomies() as $tax ) {
			$keys[] = self::params( $tax )[0];
		}
		foreach ( $keys as $k ) {
			if ( isset( $_GET[ $k ] ) && is_array( $_GET[ $k ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$vals    = array_filter( array_map( 'sanitize_title', array_map( 'strval', array_filter( wp_unslash( $_GET[ $k ] ), 'is_scalar' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
				$joined  = implode( ',', array_unique( $vals ) );
				if ( '' === $joined ) {
					unset( $_GET[ $k ], $_REQUEST[ $k ] );
				} else {
					$_GET[ $k ]     = $joined;
					$_REQUEST[ $k ] = $joined;
				}
			}
		}
		// «Solo con stock» (solo se ofrece si la tienda no oculta ya los agotados): se aplica igual que esa opción.
		if ( ! empty( $_GET['fcat_stock'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			add_filter( 'pre_option_woocommerce_hide_out_of_stock_items', array( __CLASS__, 'yes' ) );
		}
	}

	public static function yes() {
		return 'yes';
	}

	/** Valores elegidos de un parámetro «a,b» (saneados). */
	public static function chosen( $key ) {
		if ( ! isset( $_GET[ $key ] ) || is_array( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return array();
		}
		$vals = array_map( 'sanitize_title', explode( ',', (string) wp_unslash( $_GET[ $key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		return array_values( array_unique( array_filter( $vals ) ) );
	}

	/** Etiquetas (colección) y «En oferta» sobre la consulta principal de productos. */
	public static function product_query( $q ) {
		if ( ! self::for_user() ) {
			return;
		}
		if ( FCAT_Settings::get( 'filter_tags' ) ) {
			$tags = self::chosen( 'fcat_tag' );
			if ( $tags ) {
				$tax   = (array) $q->get( 'tax_query' );
				$tax[] = array(
					'taxonomy' => 'product_tag',
					'field'    => 'slug',
					'terms'    => $tags,
					'operator' => 'IN',
				);
				$q->set( 'tax_query', $tax );
			}
		}
		if ( FCAT_Settings::get( 'filter_sale' ) && ! empty( $_GET['fcat_sale'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$ids = array_map( 'absint', wc_get_product_ids_on_sale() );
			$in  = (array) $q->get( 'post__in' );
			$in  = $in ? array_values( array_intersect( $in, $ids ) ) : $ids;
			$q->set( 'post__in', $in ? $in : array( 0 ) );
		}
	}

	/* ------------------------------------------------------------------ URLs */

	/** URL base del listado actual (sin /page/N/ ni parámetros). */
	public static function base_url() {
		if ( is_product_taxonomy() ) {
			$link = get_term_link( get_queried_object() );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
		$shop = wc_get_page_id( 'shop' );
		return $shop > 0 ? get_permalink( $shop ) : home_url( '/' );
	}

	/** Parámetros actuales que definen el listado (filtros, orden y búsqueda), ya saneados. */
	public static function current_args() {
		$args = array();
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
			$k = (string) $k;
			if ( is_array( $v ) ) {
				continue;
			}
			if ( in_array( $k, self::KEEP, true ) || 0 === strpos( $k, 'filter_' ) || 0 === strpos( $k, 'query_type_' ) ) {
				$v = 's' === $k ? sanitize_text_field( wp_unslash( $v ) ) : wc_clean( wp_unslash( $v ) );
				if ( '' !== $v ) {
					$args[ sanitize_key( $k ) ] = $v;
				}
			}
		}
		return $args;
	}

	private static function url( $args ) {
		$args = array_filter( $args, 'strlen' );
		return add_query_arg( array_map( 'rawurlencode', $args ), self::base_url() );
	}

	/* ------------------------------------------------------------------ Barra */

	private static function icon( $name ) {
		$icons = array(
			'filter' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>',
			'down'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>',
			'right'  => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>',
			'close'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5 5 19"/></svg>',
		);
		return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
	}

	public static function render_bar() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done    = true;
		$filters = FCAT_Settings::get( 'filters' );
		$active  = $filters ? self::active_filters() : array();
		echo '<div class="fcat-bar"><div class="fcat-bar__inner">';
		if ( $filters ) {
			printf(
				'<button type="button" class="fcat-bar__filter" aria-controls="fcat-filters" aria-expanded="false" aria-haspopup="dialog">%1$s<span>%2$s</span>%3$s</button>',
				self::icon( 'filter' ), // phpcs:ignore WordPress.Security.EscapeOutput -- SVG fijo.
				esc_html__( 'Filter', 'frucomedia-catalogo-moderno' ),
				$active ? '<span class="fcat-bar__num">(' . esc_html( (string) count( $active ) ) . ')</span>' : ''
			);
		}
		self::render_categories();
		self::render_sort();
		echo '</div></div>';
		if ( $active ) {
			echo '<div class="fcat-active">';
			foreach ( $active as $a ) {
				printf( '<a href="%1$s" aria-label="%2$s">%3$s %4$s</a>', esc_url( $a['remove'] ), esc_attr( sprintf( /* translators: %s: filter value */ __( 'Remove filter: %s', 'frucomedia-catalogo-moderno' ), $a['label'] ) ), esc_html( $a['label'] ), self::icon( 'close' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG fijo.
			}
			printf( '<a class="fcat-active__clear" href="%1$s">%2$s</a>', esc_url( self::clear_url() ), esc_html__( 'Clear all', 'frucomedia-catalogo-moderno' ) );
			echo '</div>';
		}
	}

	private static function render_categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return;
		}
		$current = 0;
		$obj     = get_queried_object();
		if ( is_product_category() && $obj instanceof WP_Term ) {
			$anc     = get_ancestors( $obj->term_id, 'product_cat', 'taxonomy' );
			$current = $anc ? (int) end( $anc ) : (int) $obj->term_id;
		}
		$all_active = is_shop() && ! is_search();
		echo '<div class="fcat-cats-wrap"><nav class="fcat-cats" aria-label="' . esc_attr__( 'Product categories', 'frucomedia-catalogo-moderno' ) . '">';
		$shop = wc_get_page_id( 'shop' );
		printf(
			'<a href="%1$s"%2$s>%3$s</a>',
			esc_url( $shop > 0 ? get_permalink( $shop ) : home_url( '/' ) ),
			$all_active ? ' class="is-active" aria-current="page"' : '',
			esc_html__( 'All', 'frucomedia-catalogo-moderno' )
		);
		foreach ( $terms as $t ) {
			$link = get_term_link( $t );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$is = ( (int) $t->term_id === $current );
			printf( '<a href="%1$s"%2$s>%3$s</a>', esc_url( $link ), $is ? ' class="is-active" aria-current="page"' : '', esc_html( $t->name ) );
		}
		echo '</nav><button type="button" class="fcat-cats__more" aria-label="' . esc_attr__( 'More categories', 'frucomedia-catalogo-moderno' ) . '" tabindex="-1"><span>' . self::icon( 'right' ) . '</span></button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG fijo.
	}

	/** Opciones de orden, igual que woocommerce_catalog_ordering() (mismos textos y filtros). */
	private static function sort_options() {
		$is_search = wc_get_loop_prop( 'is_search' ) || is_search();
		$options   = apply_filters(
			'woocommerce_catalog_orderby',
			array(
				'menu_order' => __( 'Default sorting', 'woocommerce' ),
				'popularity' => __( 'Sort by popularity', 'woocommerce' ),
				'rating'     => __( 'Sort by average rating', 'woocommerce' ),
				'date'       => __( 'Sort by latest', 'woocommerce' ),
				'price'      => __( 'Sort by price: low to high', 'woocommerce' ),
				'price-desc' => __( 'Sort by price: high to low', 'woocommerce' ),
			)
		);
		$default = $is_search ? 'relevance' : apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', '' ) );
		if ( $is_search ) {
			$options = array_merge( array( 'relevance' => __( 'Relevance', 'woocommerce' ) ), $options );
			unset( $options['menu_order'] );
		}
		if ( ! wc_review_ratings_enabled() ) {
			unset( $options['rating'] );
		}
		$current = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! is_string( $current ) || ! array_key_exists( $current, $options ) ) {
			$current = $default;
			if ( ! array_key_exists( $current, $options ) ) {
				$keys    = array_keys( $options );
				$current = (string) reset( $keys );
			}
		}
		return array( $options, $current );
	}

	private static function render_sort() {
		list( $options, $current ) = self::sort_options();
		if ( count( $options ) < 2 ) {
			return;
		}
		$total = (int) wc_get_loop_prop( 'total' );
		$args  = self::current_args();
		echo '<div class="fcat-sort">';
		printf(
			'<button type="button" class="fcat-sort__btn" aria-expanded="false" aria-controls="fcat-sort-menu" aria-label="%1$s">%2$s <span class="fcat-sort__num">(%3$s)</span>%4$s</button>',
			esc_attr( sprintf( /* translators: %s: number of products */ _n( 'Sort %s product', 'Sort %s products', $total, 'frucomedia-catalogo-moderno' ), number_format_i18n( $total ) ) ),
			esc_html__( 'Sort', 'frucomedia-catalogo-moderno' ),
			esc_html( number_format_i18n( $total ) ),
			self::icon( 'down' ) // phpcs:ignore WordPress.Security.EscapeOutput -- SVG fijo.
		);
		echo '<ul class="fcat-sort__menu" id="fcat-sort-menu" hidden>';
		foreach ( $options as $key => $label ) {
			$a            = $args;
			$a['orderby'] = (string) $key;
			printf( '<li><a href="%1$s"%2$s>%3$s</a></li>', esc_url( self::url( $a ) ), (string) $key === $current ? ' aria-current="true"' : '', esc_html( $label ) );
		}
		echo '</ul></div>';
	}

	/* ------------------------------------------------------------------ Filtros activos */

	private static function clear_url() {
		$args = self::current_args();
		$keep = array();
		foreach ( array( 'orderby', 's', 'post_type' ) as $k ) {
			if ( isset( $args[ $k ] ) ) {
				$keep[ $k ] = $args[ $k ];
			}
		}
		return self::url( $keep );
	}

	/** Lista de filtros elegidos con su enlace para quitarlos: [ [label, remove] ]. */
	public static function active_filters() {
		$args = self::current_args();
		$out  = array();
		foreach ( self::filter_taxonomies() as $tax ) {
			list( $p, $qt ) = self::params( $tax );
			$vals            = self::chosen( $p );
			foreach ( $vals as $slug ) {
				$term = get_term_by( 'slug', $slug, $tax );
				if ( ! $term ) {
					continue;
				}
				$a    = $args;
				$rest = array_values( array_diff( $vals, array( $slug ) ) );
				if ( $rest ) {
					$a[ $p ] = implode( ',', $rest );
				} else {
					unset( $a[ $p ], $a[ $qt ] );
				}
				$out[] = array(
					'label'  => $term->name,
					'remove' => self::url( $a ),
				);
			}
		}
		if ( FCAT_Settings::get( 'filter_tags' ) ) {
			$vals = self::chosen( 'fcat_tag' );
			foreach ( $vals as $slug ) {
				$term = get_term_by( 'slug', $slug, 'product_tag' );
				if ( ! $term ) {
					continue;
				}
				$a    = $args;
				$rest = array_values( array_diff( $vals, array( $slug ) ) );
				if ( $rest ) {
					$a['fcat_tag'] = implode( ',', $rest );
				} else {
					unset( $a['fcat_tag'] );
				}
				$out[] = array(
					'label'  => $term->name,
					'remove' => self::url( $a ),
				);
			}
		}
		$flags = array();
		if ( FCAT_Settings::get( 'filter_sale' ) ) {
			$flags['fcat_sale'] = __( 'On sale', 'frucomedia-catalogo-moderno' );
		}
		if ( 'yes' !== self::hide_oos() ) {
			$flags['fcat_stock'] = __( 'In stock only', 'frucomedia-catalogo-moderno' );
		}
		foreach ( $flags as $k => $label ) {
			if ( ! empty( $args[ $k ] ) ) {
				$a = $args;
				unset( $a[ $k ] );
				$out[] = array(
					'label'  => $label,
					'remove' => self::url( $a ),
				);
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ Panel de filtros */

	/**
	 * IDs de los productos del listado actual sin filtros (categoría, etiqueta o búsqueda), para ofrecer
	 * solo los colores, tallas… que existen en él. En caché hasta que cambie cualquier producto.
	 */
	private static function scope_ids() {
		$obj  = get_queried_object();
		$term = ( is_product_taxonomy() && $obj instanceof WP_Term ) ? $obj : null;
		$s    = is_search() ? get_search_query( false ) : '';
		$tax_query = array(
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog' ),
				'operator' => 'NOT IN',
			),
		);
		if ( 'yes' === self::hide_oos() ) {
			$tax_query[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'outofstock' ),
				'operator' => 'NOT IN',
			);
		}
		if ( $term ) {
			$tax_query[] = array(
				'taxonomy'         => $term->taxonomy,
				'field'            => 'term_id',
				'terms'            => array( $term->term_id ),
				'include_children' => true,
			);
		}
		$q   = new WP_Query(
			array(
				'post_type'           => 'product',
				'post_status'         => 'publish',
				'posts_per_page'      => -1,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'suppress_filters'    => true,
				's'                   => $s,
				'tax_query'           => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return array_map( 'absint', $q->posts );
	}

	/**
	 * Valores de cada filtro que existen en el listado actual: [ taxonomía => [WP_Term] ].
	 * En caché hasta que cambie cualquier producto; las búsquedas no se guardan (cada una es distinta).
	 */
	private static function scope() {
		$obj  = get_queried_object();
		$term = ( is_product_taxonomy() && $obj instanceof WP_Term ) ? $obj : null;
		$taxs = self::filter_taxonomies();
		if ( FCAT_Settings::get( 'filter_tags' ) ) {
			$taxs[] = 'product_tag';
		}
		$key = '';
		if ( ! is_search() ) {
			$key = 'fcat_scope_' . absint( get_option( 'fcat_scope_ver', 1 ) ) . '_' . md5( ( $term ? $term->taxonomy . ':' . $term->term_id : 'shop' ) . '|' . self::hide_oos() . '|' . implode( ',', $taxs ) );
			$c   = get_transient( $key );
			if ( is_array( $c ) ) {
				return $c;
			}
		}
		$ids = self::scope_ids();
		$out = array();
		foreach ( $taxs as $tax ) {
			$out[ $tax ] = self::scope_terms( $tax, $ids );
		}
		if ( $key ) {
			set_transient( $key, $out, DAY_IN_SECONDS );
		}
		return $out;
	}

	/** Términos de una taxonomía presentes en el listado, en el orden de WooCommerce. */
	private static function scope_terms( $taxonomy, $ids ) {
		if ( ! $ids ) {
			return array();
		}
		$terms = wp_get_object_terms( $ids, $taxonomy, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return array();
		}
		$ordered = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'include'    => array_map( 'absint', $terms ),
				'hide_empty' => false,
			)
		);
		return is_wp_error( $ordered ) ? array() : $ordered;
	}

	public static function render_panel() {
		$scope = self::scope();
		$args  = self::current_args();
		$ctax  = (string) FCAT_Settings::get( 'swatches_attr' );
		$stax  = (string) FCAT_Settings::get( 'size_attr' );
		$label = trim( (string) FCAT_Settings::get( 'filter_tags_label' ) );
		$label = '' !== $label ? $label : __( 'Collection', 'frucomedia-catalogo-moderno' );
		?>
		<div class="fcat-filters" id="fcat-filters" hidden>
			<button type="button" class="fcat-filters__shade" data-fcat-close tabindex="-1" aria-label="<?php esc_attr_e( 'Close filters', 'frucomedia-catalogo-moderno' ); ?>"></button>
			<div class="fcat-filters__panel" role="dialog" aria-modal="true" aria-labelledby="fcat-filters-title">
				<form class="fcat-filters__form" method="get" action="<?php echo esc_url( self::base_url() ); ?>" style="display:contents">
					<div class="fcat-filters__head">
						<h2 id="fcat-filters-title"><?php esc_html_e( 'Filters', 'frucomedia-catalogo-moderno' ); ?></h2>
						<button type="button" class="fcat-filters__close" data-fcat-close aria-label="<?php esc_attr_e( 'Close filters', 'frucomedia-catalogo-moderno' ); ?>"><?php echo self::icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG fijo. ?></button>
					</div>
					<div class="fcat-filters__body">
						<?php
						foreach ( array( 'orderby', 's', 'post_type' ) as $k ) {
							if ( isset( $args[ $k ] ) ) {
								printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $k ), esc_attr( $args[ $k ] ) );
							}
						}
						$avail = array();
						if ( 'yes' !== self::hide_oos() ) {
							$avail['fcat_stock'] = __( 'In stock only', 'frucomedia-catalogo-moderno' );
						}
						if ( FCAT_Settings::get( 'filter_sale' ) ) {
							$avail['fcat_sale'] = __( 'On sale', 'frucomedia-catalogo-moderno' );
						}
						if ( $avail ) {
							echo '<fieldset class="fcat-fs"><legend>' . esc_html__( 'Availability', 'frucomedia-catalogo-moderno' ) . '</legend>';
							foreach ( $avail as $k => $text ) {
								printf( '<label class="fcat-switch">%1$s<input type="checkbox" name="%2$s" value="1"%3$s><span class="fcat-switch__ui" aria-hidden="true"></span></label>', esc_html( $text ), esc_attr( $k ), checked( ! empty( $args[ $k ] ), true, false ) );
							}
							echo '</fieldset>';
						}
						foreach ( self::filter_taxonomies() as $tax ) {
							$terms = isset( $scope[ $tax ] ) ? $scope[ $tax ] : array();
							if ( ! $terms ) {
								continue;
							}
							list( $p, $qt ) = self::params( $tax );
							$sel            = self::chosen( $p );
							$kind           = ( $tax === $ctax ) ? 'colors' : ( ( $tax === $stax ) ? 'sizes' : 'chips' );
							printf( '<fieldset class="fcat-fs"><legend>%s</legend>', esc_html( wc_attribute_label( $tax ) ) );
							printf( '<input type="hidden" name="%1$s" value="or">', esc_attr( $qt ) );
							echo '<div class="fcat-opts fcat-opts--' . esc_attr( $kind ) . '">';
							foreach ( $terms as $t ) {
								$dot = '';
								if ( 'colors' === $kind ) {
									$img   = absint( get_term_meta( $t->term_id, 'product_attribute_image', true ) );
									$col   = sanitize_hex_color( (string) get_term_meta( $t->term_id, 'product_attribute_color', true ) );
									$style = '';
									if ( $img ) {
										$src   = wp_get_attachment_image_src( $img, 'thumbnail' );
										$style = $src ? 'background-image:url("' . esc_url( $src[0] ) . '")' : '';
									} elseif ( $col ) {
										$style = 'background-color:' . $col;
									}
									$dot = '<span class="fcat-dot" aria-hidden="true"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '></span>';
								}
								printf(
									'<label class="fcat-opt"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s><span class="fcat-opt__box">%4$s%5$s</span></label>',
									esc_attr( $p ),
									esc_attr( $t->slug ),
									checked( in_array( $t->slug, $sel, true ), true, false ),
									$dot, // phpcs:ignore WordPress.Security.EscapeOutput -- escapado arriba.
									esc_html( $t->name )
								);
							}
							echo '</div></fieldset>';
						}
						if ( FCAT_Settings::get( 'filter_tags' ) ) {
							$terms = isset( $scope['product_tag'] ) ? $scope['product_tag'] : array();
							if ( $terms ) {
								$sel = self::chosen( 'fcat_tag' );
								printf( '<fieldset class="fcat-fs"><legend>%s</legend><div class="fcat-opts fcat-opts--chips">', esc_html( $label ) );
								foreach ( $terms as $t ) {
									printf( '<label class="fcat-opt"><input type="checkbox" name="fcat_tag[]" value="%1$s"%2$s><span class="fcat-opt__box">%3$s</span></label>', esc_attr( $t->slug ), checked( in_array( $t->slug, $sel, true ), true, false ), esc_html( $t->name ) );
								}
								echo '</div></fieldset>';
							}
						}
						?>
					</div>
					<div class="fcat-filters__foot">
						<a href="<?php echo esc_url( self::clear_url() ); ?>"><?php esc_html_e( 'Clear', 'frucomedia-catalogo-moderno' ); ?></a>
						<button type="submit"><?php esc_html_e( 'See products', 'frucomedia-catalogo-moderno' ); ?></button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ Fotos de la tarjeta */

	/**
	 * Foto del producto en el listado: la copia con fondo de color (si está hecha) y, detrás, la segunda
	 * foto de la galería, que aparece al pasar el ratón.
	 */
	public static function card_image( $html, $product, $size = 'woocommerce_thumbnail', $attr = array(), $placeholder = true ) {
		$sizes = array( 'woocommerce_thumbnail', 'shop_catalog', apply_filters( 'single_product_archive_thumbnail_size', 'woocommerce_thumbnail' ) );
		if ( ! $product instanceof WC_Product || $product->is_type( 'variation' ) || ! is_string( $size ) || ! in_array( $size, $sizes, true ) || ! self::is_active() ) {
			return $html;
		}
		$main_id = (int) $product->get_image_id();
		if ( ! $main_id ) {
			return $html;
		}
		$pos     = self::$index++;
		$tiles   = FCAT_Settings::get( 'tiles' ) && class_exists( 'FCAT_Tiles' );
		$setting = $tiles ? FCAT_Tiles::product_tone( $product ) : 'cover';
		$tone    = '';
		$is_tile = false;
		if ( $tiles && 'cover' !== $setting ) {
			$tile = FCAT_Tiles::get( $main_id );
			if ( $tile && 'tile' === $tile['type'] ) {
				$is_tile = true;
				$tone    = FCAT_Tiles::tone_for( $setting, $pos, ! empty( $tile['light'] ) );
				$html    = FCAT_Tiles::img_html( $tile, $main_id, $tone, 'attachment-woocommerce_thumbnail size-woocommerce_thumbnail fcat-tile', $pos < 4, false, $product->get_name(), $pos < 2 );
			}
		}
		$gallery = $product->get_gallery_image_ids();
		$alt_id  = $gallery ? (int) reset( $gallery ) : 0;
		if ( $alt_id && $alt_id !== $main_id ) {
			$alt = '';
			if ( $is_tile ) {
				$t = FCAT_Tiles::get( $alt_id );
				if ( $t && 'tile' === $t['type'] ) {
					$alt = FCAT_Tiles::img_html( $t, $alt_id, $tone, 'fcat-alt fcat-tile', false, true );
				}
			}
			if ( '' === $alt ) {
				$alt = wp_get_attachment_image(
					$alt_id,
					'woocommerce_thumbnail',
					false,
					array(
						'class'       => 'fcat-alt',
						'alt'         => '',
						'loading'     => 'lazy',
						'aria-hidden' => 'true',
					)
				);
			}
			$html .= $alt;
		}
		return $html;
	}
}
