<?php
/**
 * SEO y feeds de producto.
 *
 * - Marca del producto en los datos estructurados de WooCommerce y en el feed de Google for WooCommerce.
 * - Con Yoast SEO activo, quita las migas de pan en datos estructurados de WooCommerce (Yoast ya pone las suyas):
 *   así no hay dos BreadcrumbList en la misma ficha.
 * - Descripción del producto en los datos estructurados sin saltos de línea sueltos.
 * - Open Graph de producto (og:type product, precio, moneda, disponibilidad, estado y marca) para compartir y
 *   etiquetar productos en Facebook e Instagram.
 * - Google Merchant Center: fecha de disponibilidad para productos con reserva (backorder), que Google exige,
 *   y "sin identificador" para las prendas de marca propia sin GTIN ni MPN.
 *
 * @package Frucomedia_Catalogo_Moderno
 */

defined( 'ABSPATH' ) || exit;

class FCAT_SEO {

	public static function init() {
		if ( ! FCAT_Settings::get( 'seo' ) ) {
			return;
		}
		add_action( 'wp', array( __CLASS__, 'dedupe_breadcrumbs' ), 20 );
		add_filter( 'woocommerce_structured_data_product', array( __CLASS__, 'product_schema' ), 30, 2 );
		add_filter( 'wpseo_opengraph_type', array( __CLASS__, 'og_type' ), 20 );
		add_action( 'wpseo_head', array( __CLASS__, 'og_product_tags' ), 40 );
		add_filter( 'woocommerce_gla_product_attribute_values', array( __CLASS__, 'gla_attributes' ), 20, 3 );
	}

	/** Nombre de la marca: el del ajuste o, si está vacío, el nombre del sitio. */
	public static function brand() {
		$brand = trim( (string) FCAT_Settings::get( 'seo_brand' ) );
		if ( '' === $brand ) {
			$brand = wp_strip_all_tags( html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) );
		}
		return $brand;
	}

	/** Producto de la ficha actual, o null. */
	private static function current_product() {
		if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return null;
		}
		$product = wc_get_product( get_queried_object_id() );
		return $product instanceof WC_Product ? $product : null;
	}

	public static function dedupe_breadcrumbs() {
		if ( ! defined( 'WPSEO_VERSION' ) || ! function_exists( 'WC' ) ) {
			return;
		}
		$sd = WC()->structured_data;
		if ( is_object( $sd ) ) {
			remove_action( 'woocommerce_breadcrumb', array( $sd, 'generate_breadcrumblist_data' ), 10 );
		}
	}

	/**
	 * @param array      $markup  Datos estructurados del producto.
	 * @param WC_Product $product Producto.
	 */
	public static function product_schema( $markup, $product ) {
		if ( ! is_array( $markup ) ) {
			return $markup;
		}
		if ( empty( $markup['brand'] ) ) {
			$brand = self::brand();
			if ( '' !== $brand ) {
				$markup['brand'] = array(
					'@type' => 'Brand',
					'name'  => $brand,
				);
			}
		}
		if ( isset( $markup['description'] ) && is_string( $markup['description'] ) ) {
			$clean = preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $markup['description'] ) );
			if ( is_string( $clean ) ) {
				$markup['description'] = trim( $clean );
			}
		}
		if ( ! empty( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
			foreach ( $markup['offers'] as $i => $offer ) {
				if ( is_array( $offer ) && empty( $offer['itemCondition'] ) ) {
					$markup['offers'][ $i ]['itemCondition'] = 'https://schema.org/NewCondition';
				}
			}
		}
		return $markup;
	}

	public static function og_type( $type ) {
		return self::current_product() ? 'product' : $type;
	}

	/** Etiquetas Open Graph de producto (las lee Meta al compartir o etiquetar). */
	public static function og_product_tags() {
		$product = self::current_product();
		if ( ! $product || ( class_exists( 'WPSEO_Options' ) && ! WPSEO_Options::get( 'opengraph' ) ) ) {
			return;
		}
		if ( $product->is_type( 'variable' ) ) {
			$price = $product->get_variation_price( 'min', true );
		} else {
			$price = '' !== (string) $product->get_price() ? wc_get_price_to_display( $product ) : '';
		}
		$map   = array(
			'instock'     => 'in stock',
			'outofstock'  => 'out of stock',
			'onbackorder' => 'available for order',
		);
		$stock = $product->get_stock_status();
		$tags  = array(
			'product:price:amount'   => '' !== (string) $price ? wc_format_decimal( $price, wc_get_price_decimals() ) : '',
			'product:price:currency' => get_woocommerce_currency(),
			'product:availability'   => isset( $map[ $stock ] ) ? $map[ $stock ] : '',
			'product:condition'      => 'new',
			'product:brand'          => self::brand(),
		);
		foreach ( $tags as $property => $content ) {
			if ( '' !== (string) $content ) {
				printf( '<meta property="%1$s" content="%2$s" />' . "\n", esc_attr( $property ), esc_attr( $content ) );
			}
		}
	}

	/**
	 * Google for WooCommerce: completa lo que Merchant Center exige o recomienda.
	 *
	 * @param array      $attributes Atributos que se sobrescriben en el producto de Google.
	 * @param WC_Product $wc_product Producto o variación.
	 * @param object     $adapter    Producto de Google ya construido (WCProductAdapter).
	 */
	public static function gla_attributes( $attributes, $wc_product = null, $adapter = null ) {
		if ( ! is_array( $attributes ) ) {
			$attributes = array();
		}
		if ( ! is_object( $adapter ) ) {
			return $attributes;
		}
		// is_callable y no method_exists: el adaptador de la Merchant API resuelve los getX() con __call.
		$get = static function ( $method ) use ( $adapter ) {
			return is_callable( array( $adapter, $method ) ) ? $adapter->$method() : null;
		};
		// Reserva: Google exige una fecha de disponibilidad. Se calcula desde hoy con el plazo de fabricación.
		// La fecha cambia una vez al día (no cada segundo) para que Google for WooCommerce no vuelva a subir
		// el producto en cada sincronización.
		$availability = isset( $attributes['availability'] ) && is_string( $attributes['availability'] ) ? $attributes['availability'] : (string) $get( 'getAvailability' );
		if ( in_array( strtolower( $availability ), array( 'backorder', 'preorder' ), true ) && empty( $get( 'getAvailabilityDate' ) ) && empty( $attributes['availabilityDate'] ) ) {
			$days                           = max( 1, min( 365, absint( FCAT_Settings::get( 'seo_backorder_days' ) ) ) );
			$attributes['availabilityDate'] = gmdate( 'Y-m-d\T00:00:00\Z', strtotime( 'today midnight UTC' ) + $days * DAY_IN_SECONDS );
		}
		if ( is_callable( array( $adapter, 'getBrand' ) ) && empty( $get( 'getBrand' ) ) && ! isset( $attributes['brand'] ) ) {
			$brand = self::brand();
			if ( '' !== $brand ) {
				$attributes['brand'] = $brand;
			}
		}
		// Marca propia sin GTIN ni MPN: se declara para que Google no lo marque como dato que falta.
		if ( is_callable( array( $adapter, 'getGtin' ) ) && is_callable( array( $adapter, 'getMpn' ) ) && empty( $get( 'getGtin' ) ) && empty( $get( 'getMpn' ) ) && ! isset( $attributes['identifierExists'] ) ) {
			$attributes['identifierExists'] = false;
		}
		return $attributes;
	}
}
