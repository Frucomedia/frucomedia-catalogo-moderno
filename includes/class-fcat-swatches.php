<?php
/**
 * Frucomedia Catálogo Moderno · Colores en el listado: muestra debajo de cada producto variable los colores disponibles
 * (cuadritos con la imagen o el color del término del atributo), enlazados a la ficha con ese
 * color ya elegido. Al pasar el ratón se cambia la foto del producto por la de esa variación.
 *
 * Funciona con el listado estándar de WooCommerce (tienda, categorías, etiquetas, búsquedas) y con los
 * widgets de productos de Elementor que usan ese mismo listado. Para plantillas «Loop» de Elementor
 * existe el shortcode [fcat_colores].
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Swatches {

	const CACHE_PREFIX = 'fcat_sw2_';
	const CACHE_TTL    = DAY_IN_SECONDS;

	public static function init() {
		// La invalidación de la caché se engancha siempre, aunque la opción esté apagada,
		// para que al encenderla no se muestren datos antiguos.
		foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_delete_product', 'woocommerce_trash_product' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush_product' ) );
		}
		foreach ( array( 'woocommerce_update_product_variation', 'woocommerce_new_product_variation', 'woocommerce_before_delete_product_variation', 'woocommerce_trash_product_variation' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush_variation' ) );
		}
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'flush_variation' ) );
		add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'flush_product' ) );
		add_action( 'edited_term', array( __CLASS__, 'flush_term' ), 10, 3 );
		add_action( 'delete_term', array( __CLASS__, 'flush_term' ), 10, 3 );
		add_action( 'updated_term_meta', array( __CLASS__, 'flush_term_meta' ), 10, 2 );
		add_action( 'added_term_meta', array( __CLASS__, 'flush_term_meta' ), 10, 2 );
		add_action( 'woocommerce_attribute_updated', array( __CLASS__, 'flush_all' ) );
		add_action( 'update_option_' . FCAT_Settings::OPTION, array( __CLASS__, 'flush_all' ) );

		// El shortcode se registra siempre para que, con la opción apagada, no salga «[fcat_colores]» como texto.
		add_shortcode( 'fcat_colores', array( __CLASS__, 'shortcode' ) );

		if ( ! FCAT_Settings::get( 'swatches' ) ) {
			return;
		}

		// Después de cerrar el enlace del producto (prioridad 5) y antes del botón de añadir (10): así no hay enlaces dentro de enlaces.
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'render_loop' ), 7 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	public static function assets() {
		if ( is_admin() ) {
			return;
		}
		wp_enqueue_style( 'fcat-swatches', FCAT_URL . 'assets/fcat-swatches.css', array(), FCAT_VERSION );
		if ( 'center' === FCAT_Settings::get( 'swatches_align' ) ) {
			wp_add_inline_style( 'fcat-swatches', ':root{--fcat-sw-align:center}' );
		}
		wp_enqueue_script( 'fcat-swatches', FCAT_URL . 'assets/fcat-swatches.js', array(), FCAT_VERSION, true );
	}

	public static function render_loop() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en html().
		}
	}

	public static function shortcode( $atts ) {
		if ( ! FCAT_Settings::get( 'swatches' ) ) {
			return '';
		}
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'fcat_colores' );
		$id   = absint( $atts['id'] );
		$p    = $id ? wc_get_product( $id ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		if ( ! $p instanceof WC_Product && get_the_ID() ) {
			$p = wc_get_product( get_the_ID() );
		}
		return ( $p instanceof WC_Product && $p->is_visible() ) ? self::html( $p ) : '';
	}

	/** Atributo configurado (taxonomía), p. ej. pa_color. */
	private static function taxonomy() {
		$tax = (string) FCAT_Settings::get( 'swatches_attr' );
		return taxonomy_exists( $tax ) ? $tax : '';
	}

	/**
	 * Datos de los colores de un producto: [ slug => [name, url, img, srcset, swatch_img, swatch_color] ].
	 * Se guardan en caché (transient) y se borran al guardar el producto, sus variaciones o su stock.
	 */
	public static function data( WC_Product $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return array();
		}
		$tax = self::taxonomy();
		if ( ! $tax ) {
			return array();
		}
		$key    = self::key( $product->get_id() );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$only_stock = (bool) FCAT_Settings::get( 'swatches_stock' );
		$attr_key   = 'attribute_' . $tax;
		$order      = array();
		// Orden de los términos tal como están en el producto (el mismo que en la ficha).
		$terms = wc_get_product_terms( $product->get_id(), $tax, array( 'fields' => 'all' ) );
		foreach ( $terms as $t ) {
			$order[ $t->slug ] = $t;
		}

		$children = $product->get_children();
		if ( $children ) {
			_prime_post_caches( $children, false, true );
		}
		$found = array();
		foreach ( $children as $vid ) {
			$v = wc_get_product( $vid );
			// Igual que la ficha: solo variaciones publicadas y con precio.
			if ( ! $v || ! $v->is_type( 'variation' ) || ! $v->variation_is_visible() ) {
				continue;
			}
			if ( $only_stock && ! $v->is_in_stock() ) {
				continue;
			}
			$vattrs = $v->get_variation_attributes( true );
			$slug   = isset( $vattrs[ $attr_key ] ) ? (string) $vattrs[ $attr_key ] : '';
			if ( '' === $slug ) {
				// Variación «cualquier color»: no se puede saber qué colores cubre; se ignora.
				continue;
			}
			// Contexto «edit»: la imagen propia de la variación, sin heredar la del producto padre.
			$img = (int) $v->get_image_id( 'edit' );
			if ( ! isset( $found[ $slug ] ) || ( ! $found[ $slug ] && $img ) ) {
				$found[ $slug ] = $img;
			}
		}

		$out = array();
		// En el orden del producto. Los colores que ya no están asignados al producto no salen (tampoco en la ficha).
		foreach ( array_keys( $order ) as $slug ) {
			if ( ! isset( $found[ $slug ] ) ) {
				continue;
			}
			$term = $order[ $slug ];
			$img_id = $found[ $slug ];
			$row    = array(
				'slug'   => $slug,
				'name'   => $term->name,
				'url'    => add_query_arg( $attr_key, rawurlencode( $slug ), $product->get_permalink() ),
				'img'    => '',
				'srcset' => '',
				'sizes'  => '',
				'sw_img' => '',
				'sw_col' => '',
				'img_id' => 0,
			);
			if ( $img_id && $img_id !== (int) $product->get_image_id() ) {
				$size          = apply_filters( 'single_product_archive_thumbnail_size', 'woocommerce_thumbnail' );
				$src           = wp_get_attachment_image_src( $img_id, $size );
				$row['img']    = $src ? $src[0] : '';
				$row['srcset'] = (string) wp_get_attachment_image_srcset( $img_id, $size );
				$row['sizes']  = (string) wp_get_attachment_image_sizes( $img_id, $size );
				$row['img_id'] = (int) $img_id;
			}
			// Muestra del color: imagen del término (Variation Swatches y similares) o color hexadecimal.
			$sw_img_id = absint( get_term_meta( $term->term_id, 'product_attribute_image', true ) );
			if ( $sw_img_id ) {
				$s             = wp_get_attachment_image_src( $sw_img_id, 'thumbnail' );
				$row['sw_img'] = $s ? $s[0] : '';
			}
			$col = sanitize_hex_color( (string) get_term_meta( $term->term_id, 'product_attribute_color', true ) );
			if ( $col ) {
				$row['sw_col'] = $col;
			}
			$out[ $slug ] = $row;
		}

		set_transient( $key, $out, self::CACHE_TTL );
		return $out;
	}

	public static function html( WC_Product $product ) {
		$data = self::data( $product );
		if ( count( $data ) < 1 ) {
			return '';
		}
		$max   = max( 1, (int) FCAT_Settings::get( 'swatches_max' ) );
		$total = count( $data );
		$use_tiles = FCAT_Settings::get( 'tiles' ) && class_exists( 'FCAT_Layout' ) && class_exists( 'FCAT_Tiles' ) && FCAT_Layout::is_active();
		$html  = '<div class="fcat-swatches" role="group" aria-label="' . esc_attr__( 'Available colours', 'frucomedia-catalogo-moderno' ) . '">';
		$i     = 0;
		foreach ( $data as $row ) {
			if ( $i >= $max ) {
				break;
			}
			++$i;
			$style = '';
			if ( $row['sw_img'] ) {
				$style = 'background-image:url("' . esc_url( $row['sw_img'] ) . '")';
			} elseif ( $row['sw_col'] ) {
				$style = 'background-color:' . $row['sw_col'];
			}
			$class = 'fcat-swatch' . ( $style ? '' : ' fcat-swatch--text' );
			// Con el diseño nuevo y las fotos con fondo, la foto del color también es la copia sin fondo blanco.
			if ( $use_tiles && ! empty( $row['img_id'] ) ) {
				$tile = FCAT_Tiles::get( $row['img_id'] );
				if ( $tile && 'tile' === $tile['type'] ) {
					$row['img']    = $tile['url'];
					$row['srcset'] = '';
					$row['sizes']  = '';
					$row['tile']   = 1;
					// Prenda clara: se ve sobre el color blanco aunque la tarjeta tenga otro.
					$row['bg']     = empty( $tile['light'] ) ? '' : FCAT_Settings::tones()[3];
				}
			}
			$html .= sprintf(
				'<a class="%1$s" href="%2$s" title="%3$s" aria-label="%3$s" data-slug="%9$s"%4$s%5$s%6$s%8$s%10$s>%7$s</a>',
				esc_attr( $class ),
				esc_url( $row['url'] ),
				esc_attr( $row['name'] ),
				$style ? ' style="' . esc_attr( $style ) . '"' : '',
				$row['img'] ? ' data-img="' . esc_url( $row['img'] ) . '"' : '',
				$row['srcset'] ? ' data-srcset="' . esc_attr( $row['srcset'] ) . '"' : '',
				$style ? '' : esc_html( $row['name'] ),
				$row['sizes'] ? ' data-sizes="' . esc_attr( $row['sizes'] ) . '"' : '',
				esc_attr( isset( $row['slug'] ) ? $row['slug'] : '' ),
				( empty( $row['tile'] ) ? '' : ' data-tile="1"' ) . ( empty( $row['bg'] ) ? '' : ' data-bg="' . esc_attr( $row['bg'] ) . '"' )
			);
		}
		if ( $total > $max ) {
			$html .= '<a class="fcat-swatch-more" href="' . esc_url( $product->get_permalink() ) . '">+' . esc_html( (string) ( $total - $max ) ) . '</a>';
		}
		$html .= '</div>';
		return $html;
	}

	public static function flush_product( $product_id ) {
		if ( is_object( $product_id ) && method_exists( $product_id, 'get_id' ) ) {
			$product_id = $product_id->get_id();
		}
		delete_transient( self::key( absint( $product_id ) ) );
		if ( class_exists( 'FCAT_Quick_Add' ) ) {
			delete_transient( FCAT_Quick_Add::key( absint( $product_id ) ) );
		}
	}

	public static function flush_variation( $variation_id ) {
		if ( is_object( $variation_id ) && method_exists( $variation_id, 'get_id' ) ) {
			$variation_id = $variation_id->get_id();
		}
		$parent = wp_get_post_parent_id( absint( $variation_id ) );
		if ( $parent ) {
			self::flush_product( $parent );
		}
	}

	/** Cambios en los términos del atributo configurado (nombre, slug, borrado). */
	public static function flush_term( $term_id, $tt_id = 0, $taxonomy = '' ) {
		if ( $taxonomy && self::is_watched( $taxonomy ) ) {
			self::flush_all();
		}
	}

	/** Atributos cuyos cambios afectan a la caché: el de color y el de talla (Añadir rápido). */
	private static function is_watched( $taxonomy ) {
		return $taxonomy === self::taxonomy() || $taxonomy === (string) FCAT_Settings::get( 'size_attr' );
	}

	/** Cambios en la imagen, el color o el orden de un término del atributo. */
	public static function flush_term_meta( $meta_id, $term_id ) {
		$term = get_term( (int) $term_id );
		if ( $term && ! is_wp_error( $term ) && self::is_watched( $term->taxonomy ) ) {
			self::flush_all();
		}
	}

	/** Clave de caché: incluye una versión global para poder invalidarlo todo de golpe con cualquier caché de objetos. */
	private static function key( $product_id ) {
		return self::CACHE_PREFIX . absint( get_option( 'fcat_sw_ver', 1 ) ) . '_' . absint( $product_id );
	}

	/** Invalida la caché de todos los productos (cambios en los términos o en los ajustes). */
	public static function flush_all() {
		update_option( 'fcat_sw_ver', absint( get_option( 'fcat_sw_ver', 1 ) ) + 1, false );
	}
}
