<?php
/**
 * Ficha de producto: un solo H1 (el nombre del producto) y las migas de pan dentro de la ficha.
 *
 * El tema Bridge pinta en las fichas la franja de título de la página de la tienda («Tienda»), con otro H1,
 * y no tiene ajuste para quitarla solo ahí. Con la opción activada, en las fichas se quita del HTML el bloque
 * de esa franja (<div class="title_outer">…</div>) y se ponen las migas de WooCommerce encima del producto.
 *
 * @package Frucomedia_Catalogo_Moderno
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Product {

	public static function init() {
		if ( ! FCAT_Settings::get( 'product_head' ) ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 1 );
		add_action( 'woocommerce_before_single_product', array( __CLASS__, 'breadcrumbs' ), 5 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	private static function on_product() {
		return ! is_admin() && did_action( 'wp' ) && function_exists( 'is_product' ) && is_product();
	}

	public static function start_buffer() {
		if ( self::on_product() ) {
			ob_start( array( __CLASS__, 'remove_theme_title' ) );
		}
	}

	/**
	 * Quita el primer <div class="title_outer…">…</div> del HTML (cuenta los <div> abiertos y cerrados para
	 * encontrar su final). Si algo no cuadra, devuelve la página tal cual.
	 *
	 * @param string $html HTML de la página.
	 */
	public static function remove_theme_title( $html ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}
		if ( ! preg_match( '/<div\s+class="title_outer[\s"]/', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return $html;
		}
		$start = $m[0][1];
		if ( ! preg_match_all( '/<div\b|<\/div\s*>/i', $html, $tags, PREG_OFFSET_CAPTURE, $start ) ) {
			return $html;
		}
		$depth = 0;
		foreach ( $tags[0] as $tag ) {
			$depth += ( 0 === stripos( $tag[0], '<div' ) ) ? 1 : -1;
			if ( 0 === $depth ) {
				$end = $tag[1] + strlen( $tag[0] );
				return substr( $html, 0, $start ) . substr( $html, $end );
			}
		}
		return $html;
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
