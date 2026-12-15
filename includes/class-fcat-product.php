<?php
/**
 * Ficha de producto: un solo H1 (el nombre del producto) y las migas de pan dentro de la ficha.
 *
 * El tema Bridge pinta en las fichas la franja de título de la página de la tienda («Tienda»), con otro H1.
 * Con la opción activada se le dice al tema que no muestre esa franja (su ajuste «qode_show-page-title»)
 * solo en las fichas, y se ponen las migas de WooCommerce encima del producto.
 *
 * @package Frucomedia_Catalogo_Moderno
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Product {

	public static function init() {
		if ( ! FCAT_Settings::get( 'product_head' ) ) {
			return;
		}
		add_filter( 'get_post_metadata', array( __CLASS__, 'hide_theme_title' ), 10, 4 );
		add_action( 'woocommerce_before_single_product', array( __CLASS__, 'breadcrumbs' ), 5 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	private static function on_product() {
		return ! is_admin() && did_action( 'wp' ) && function_exists( 'is_product' ) && is_product();
	}

	/** Bridge lee «qode_show-page-title» (de la ficha o de la página de la tienda): en las fichas, «no». */
	public static function hide_theme_title( $value, $object_id, $meta_key, $single ) {
		if ( 'qode_show-page-title' !== $meta_key || ! self::on_product() ) {
			return $value;
		}
		return $single ? 'no' : array( 'no' );
	}

	public static function breadcrumbs() {
		if ( ! function_exists( 'woocommerce_breadcrumb' ) || ! self::on_product() ) {
			return;
		}
		woocommerce_breadcrumb(
			array(
				'delimiter'   => '<span class="fcat-crumbs__sep" aria-hidden="true">/</span>',
				'wrap_before' => '<nav class="woocommerce-breadcrumb fcat-crumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'frucomedia-catalogo-moderno' ) . '">',
				'wrap_after'  => '</nav>',
			)
		);
	}

	public static function body_class( $classes ) {
		if ( self::on_product() ) {
			$classes[] = 'fcat-product-head';
		}
		return $classes;
	}

	public static function assets() {
		if ( ! self::on_product() ) {
			return;
		}
		wp_register_style( 'fcat-product', false, array(), FCAT_VERSION );
		wp_enqueue_style( 'fcat-product' );
		wp_add_inline_style(
			'fcat-product',
			'.fcat-crumbs{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;margin:0 0 22px;padding:0;font-size:12px;line-height:1.5;letter-spacing:.02em;color:#8a9096}'
			. '.fcat-crumbs a{color:#555b61;text-decoration:none}.fcat-crumbs a:hover{color:#1d2125;text-decoration:underline;text-underline-offset:3px}'
			. '.fcat-crumbs__sep{color:#c2c6ca}'
		);
	}
}
