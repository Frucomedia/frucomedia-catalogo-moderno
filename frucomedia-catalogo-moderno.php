<?php
/**
 * Plugin Name:       Frucomedia Catálogo Moderno
 * Plugin URI:        https://github.com/Frucomedia/frucomedia-catalogo-moderno
 * Description:       Mejoras del catálogo de WooCommerce: colores disponibles de cada producto en la tienda y las categorías (con la foto de cada color al pasar el ratón), añadir al carrito eligiendo la talla sobre la foto, y un diseño de listado a ancho completo con filtros propios y fotos verticales con fondo de color.
 * Version:           1.4.1
 * Author:            Frucomedia
 * Author URI:        https://www.frucomedia.com
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 * Text Domain:       frucomedia-catalogo-moderno
 * Domain Path:       /languages
 * Update URI:        https://github.com/Frucomedia/frucomedia-catalogo-moderno
 * License:           GPLv2 or later
 */

defined( 'ABSPATH' ) || exit;

define( 'FCAT_VERSION', '1.4.1' );
// Repositorio de GitHub del que se descargan las actualizaciones («usuario/repositorio»).
if ( ! defined( 'FCAT_GITHUB_REPO' ) ) {
	define( 'FCAT_GITHUB_REPO', 'Frucomedia/frucomedia-catalogo-moderno' );
}
define( 'FCAT_FILE', __FILE__ );
define( 'FCAT_DIR', plugin_dir_path( __FILE__ ) );
define( 'FCAT_URL', plugin_dir_url( __FILE__ ) );

// Compatibilidad declarada con HPOS y con los bloques de carrito/checkout (el plugin no toca pedidos ni el checkout).
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', FCAT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', FCAT_FILE, true );
		}
	}
);

/**
 * Traducciones incluidas (español y catalán). Un .mo propio en wp-content/languages/plugins/ (p. ej. de Loco Translate) manda.
 */
add_action(
	'init',
	static function () {
		$domain = 'frucomedia-catalogo-moderno';
		$locale = determine_locale();
		$custom = WP_LANG_DIR . '/plugins/' . $domain . '-' . $locale . '.mo';
		if ( is_readable( $custom ) ) {
			load_textdomain( $domain, $custom, $locale );
		}
		$lang       = strtolower( strtok( $locale, '_' ) );
		$candidates = array( $locale );
		if ( 'es' === $lang ) {
			$candidates[] = 'es_ES';
		} elseif ( 'ca' === $lang ) {
			$candidates[] = 'ca';
		}
		foreach ( array_unique( $candidates ) as $candidate ) {
			$file = FCAT_DIR . 'languages/' . $domain . '-' . $candidate . '.mo';
			if ( is_readable( $file ) ) {
				load_textdomain( $domain, $file, $candidate );
				break;
			}
		}
	},
	5
);

/**
 * ¿Están todos los archivos del plugin? Mientras WordPress actualiza un plugin borra la carpeta
 * y la vuelve a descomprimir: una petición que llegue justo en ese segundo encontraría el archivo
 * principal sin las clases y daría un error fatal. En ese caso el plugin se salta esa petición.
 *
 * @param string[] $files Rutas relativas a la carpeta del plugin.
 */
function fcat_files_ready( array $files ) {
	foreach ( $files as $file ) {
		if ( ! is_readable( FCAT_DIR . $file ) ) {
			return false;
		}
	}
	return true;
}

// Actualizaciones desde GitHub (aviso en Plugins como cualquier otro plugin).
if ( fcat_files_ready( array( 'includes/class-fcat-updater.php' ) ) ) {
	require_once FCAT_DIR . 'includes/class-fcat-updater.php';
	FCAT_Updater::init();
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'Frucomedia Catálogo Moderno requires WooCommerce to be active.', 'frucomedia-catalogo-moderno' ) . '</p></div>';
					}
				}
			);
			return;
		}
		$classes = array(
			'includes/class-fcat-settings.php',
			'includes/class-fcat-swatches.php',
			'includes/class-fcat-quick-add.php',
			'includes/class-fcat-tiles.php',
			'includes/class-fcat-layout.php',
			'includes/class-fcat-product.php',
			'includes/class-fcat-seo.php',
			'includes/class-fcat-megamenu.php',
		);
		if ( ! fcat_files_ready( $classes ) ) {
			return;
		}
		foreach ( $classes as $file ) {
			require_once FCAT_DIR . $file;
		}
		FCAT_Settings::init();
		FCAT_Swatches::init();
		FCAT_Quick_Add::init();
		FCAT_Tiles::init();
		FCAT_Layout::init();
		FCAT_Product::init();
		FCAT_SEO::init();
		FCAT_Megamenu::init();
		// Tras actualizar el plugin, los datos guardados en caché (colores, tallas) se rehacen con el código nuevo.
		if ( get_option( 'fcat_version' ) !== FCAT_VERSION ) {
			FCAT_Swatches::flush_all();
			update_option( 'fcat_version', FCAT_VERSION, true );
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$url = admin_url( 'admin.php?page=fcat-catalogo-moderno' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'woocommerce' ) . '</a>' );
		return $links;
	}
);
