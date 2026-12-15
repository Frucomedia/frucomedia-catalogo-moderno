<?php
/**
 * Frucomedia Catálogo Moderno · Añadir rápido desde el listado (tipo Shopify / Nude Project).
 *
 * En los productos variables con atributo de color y de talla (o solo de talla), al pasar el ratón por la tarjeta aparecen las
 * tallas encima de la foto; al pulsar una se añade al carrito la variación de ese color y esa talla, sin
 * entrar en la ficha. El color es el del cuadrito por el que se ha pasado (o el primero disponible).
 * En pantallas táctiles se abre con un botón «+» sobre la foto.
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Quick_Add {

	const CACHE_PREFIX = 'fcat_qa_';

	public static function init() {
		if ( FCAT_Settings::get( 'hide_loop_button' ) ) {
			add_filter( 'woocommerce_loop_add_to_cart_link', array( __CLASS__, 'hide_loop_button' ), 20, 2 );
		}
		if ( ! FCAT_Settings::get( 'quick_add' ) ) {
			return;
		}
		// Fuera del enlace de la tarjeta (se cierra en la prioridad 5), antes de los colores (7).
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'render_loop' ), 6 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	/** Quita «Seleccionar opciones» en los productos variables del listado (los simples conservan su botón). */
	public static function hide_loop_button( $html, $product ) {
		return ( $product instanceof WC_Product && $product->is_type( 'variable' ) ) ? '' : $html;
	}

	public static function assets() {
		if ( is_admin() ) {
			return;
		}
		wp_enqueue_style( 'fcat-quick-add', FCAT_URL . 'assets/fcat-quick-add.css', array(), FCAT_VERSION );
		wp_enqueue_script( 'fcat-quick-add', FCAT_URL . 'assets/fcat-quick-add.js', array(), FCAT_VERSION, true );
		wp_localize_script(
			'fcat-quick-add',
			'fcatQuickAdd',
			array(
				'ajaxUrl' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : home_url( '/?wc-ajax=add_to_cart' ),
				'added'   => __( 'Added to cart', 'frucomedia-catalogo-moderno' ),
				'error'   => __( 'It could not be added. Opening the product…', 'frucomedia-catalogo-moderno' ),
				'soldOut' => __( 'Sold out', 'frucomedia-catalogo-moderno' ),
				'cartUrl' => 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ? wc_get_cart_url() : '',
			)
		);
	}

	public static function render_loop() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en html().
		}
	}

	/** Taxonomías de color y de talla configuradas (vacío si no existen). */
	private static function taxonomies() {
		$color = (string) FCAT_Settings::get( 'swatches_attr' );
		$size  = (string) FCAT_Settings::get( 'size_attr' );
		return array( taxonomy_exists( $color ) ? $color : '', taxonomy_exists( $size ) ? $size : '' );
	}

	/**
	 * Mapa color → tallas de un producto: [ 'colors' => [ slug => [ [talla, nombre, id variación, con stock], … ] ], 'default' => slug ].
	 * Vacío si el producto no varía por color y talla. Va en caché y se borra con la de los colores.
	 */
	public static function data( WC_Product $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return array();
		}
		list( $ctax, $stax ) = self::taxonomies();
		if ( ! $stax ) {
			return array();
		}
		$key    = self::key( $product->get_id() );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$vattrs_all = $product->get_variation_attributes();
		// Productos que varían exactamente por color y talla, o solo por talla (con otro atributo más no se sabría
		// qué variación añadir). Sin color, todas las tallas van en un solo grupo («_») y el panel no nombra color.
		$by_color = $ctax && 2 === count( $vattrs_all ) && ! empty( $vattrs_all[ $ctax ] ) && ! empty( $vattrs_all[ $stax ] );
		$by_size  = 1 === count( $vattrs_all ) && ! empty( $vattrs_all[ $stax ] );
		if ( ! $by_color && ! $by_size ) {
			set_transient( $key, array(), FCAT_Swatches::CACHE_TTL );
			return array();
		}

		$sizes = array();
		foreach ( wc_get_product_terms( $product->get_id(), $stax, array( 'fields' => 'all' ) ) as $t ) {
			$sizes[ $t->slug ] = $t->name;
		}
		$colors = array();
		if ( $by_color ) {
			foreach ( wc_get_product_terms( $product->get_id(), $ctax, array( 'fields' => 'all' ) ) as $t ) {
				$colors[ $t->slug ] = $t->name;
			}
		} else {
			$colors['_'] = '';
		}

		$children = $product->get_children();
		if ( $children ) {
			_prime_post_caches( $children, false, true );
		}
		$ckey  = 'attribute_' . $ctax;
		$skey  = 'attribute_' . $stax;
		$found = array();
		foreach ( $children as $vid ) {
			$v = wc_get_product( $vid );
			if ( ! $v || ! $v->is_type( 'variation' ) || ! $v->variation_is_visible() ) {
				continue;
			}
			$a = $v->get_variation_attributes( true );
			$c = $by_color ? ( isset( $a[ $ckey ] ) ? (string) $a[ $ckey ] : '' ) : '_';
			$s = isset( $a[ $skey ] ) ? (string) $a[ $skey ] : '';
			// Variaciones «cualquier color / cualquier talla»: no se pueden añadir sin elegir; se ignoran.
			if ( '' === $c || '' === $s || ! isset( $colors[ $c ] ) || ! isset( $sizes[ $s ] ) ) {
				continue;
			}
			// Si hay dos variaciones para la misma combinación, manda la que tiene stock.
			if ( isset( $found[ $c ][ $s ] ) && $found[ $c ][ $s ][1] ) {
				continue;
			}
			$found[ $c ][ $s ] = array( $vid, $v->is_in_stock() && $v->is_purchasable() ? 1 : 0 );
		}

		$out = array();
		foreach ( array_keys( $colors ) as $c ) {
			if ( empty( $found[ $c ] ) ) {
				continue;
			}
			$row = array();
			foreach ( $sizes as $s => $name ) {
				if ( isset( $found[ $c ][ $s ] ) ) {
					$row[] = array( $s, $name, $found[ $c ][ $s ][0], $found[ $c ][ $s ][1] );
				}
			}
			$out[ $c ] = $row;
		}

		// Color inicial: el predeterminado del producto si tiene stock; si no, el primero con alguna talla disponible.
		$default  = '';
		$defaults = $product->get_default_attributes();
		if ( $by_color && ! empty( $defaults[ $ctax ] ) && isset( $out[ $defaults[ $ctax ] ] ) ) {
			$default = $defaults[ $ctax ];
		}
		if ( '' === $default || ! self::has_stock( $out[ $default ] ) ) {
			foreach ( $out as $c => $row ) {
				if ( self::has_stock( $row ) ) {
					$default = $c;
					break;
				}
			}
		}

		$names = array();
		foreach ( array_keys( $out ) as $c ) {
			$names[ $c ] = $colors[ $c ];
		}
		$data = $default ? array(
			'colors'  => $out,
			'names'   => $names,
			'default' => $default,
		) : array();
		set_transient( $key, $data, FCAT_Swatches::CACHE_TTL );
		return $data;
	}

	private static function has_stock( $row ) {
		foreach ( $row as $s ) {
			if ( $s[3] ) {
				return true;
			}
		}
		return false;
	}

	public static function html( WC_Product $product ) {
		$data = self::data( $product );
		if ( empty( $data ) ) {
			return '';
		}
		$map = array();
		foreach ( $data['colors'] as $c => $row ) {
			foreach ( $row as $s ) {
				$map[ $c ][] = array( $s[1], (int) $s[2], (int) $s[3] );
			}
		}
		$names = isset( $data['names'] ) ? $data['names'] : array();
		return sprintf(
			'<div class="fcat-qa" data-map="%1$s" data-names="%7$s" data-color="%2$s" data-url="%3$s" data-product="%8$d"><button type="button" class="fcat-qa__toggle" aria-expanded="false" aria-label="%4$s"><span aria-hidden="true">+</span></button><div class="fcat-qa__panel" role="group" aria-label="%5$s"><p class="fcat-qa__title"><span class="fcat-qa__color"></span>%6$s</p><div class="fcat-qa__sizes"></div><p class="fcat-qa__msg" role="status" aria-live="polite"></p></div></div>',
			esc_attr( wp_json_encode( $map ) ),
			esc_attr( $data['default'] ),
			esc_url( $product->get_permalink() ),
			/* translators: %s: product name */
			esc_attr( sprintf( __( 'Quick add: choose a size of %s', 'frucomedia-catalogo-moderno' ), $product->get_name() ) ),
			esc_attr__( 'Sizes', 'frucomedia-catalogo-moderno' ),
			esc_html__( 'Add to cart · choose your size', 'frucomedia-catalogo-moderno' ),
			esc_attr( wp_json_encode( $names ) ),
			$product->get_id()
		);
	}

	public static function key( $product_id ) {
		return self::CACHE_PREFIX . absint( get_option( 'fcat_sw_ver', 1 ) ) . '_' . absint( $product_id );
	}
}
