<?php
/**
 * Mega menú: un elemento principal del menú se abre como un panel a todo el ancho, con fotos para las
 * categorías, enlaces de texto y un botón destacado.
 *
 * Todo se configura en Apariencia → Menús, en cada elemento:
 * - Elemento principal: casilla "Abrir como mega menú".
 * - Sus subelementos: foto (de la biblioteca de medios), cómo se ve la foto (prenda con fondo blanco o foto a
 *   sangre) y tipo (automático = foto si tiene foto y si no texto, texto o botón destacado). El botón admite
 *   un texto secundario.
 *
 * El tema sigue pintando su menú normal (también lo leen los buscadores). El plugin deja el panel en el pie
 * de la página, oculto, y un script lo coloca en el menú: en ordenador sustituye al desplegable del tema y
 * en el menú móvil añade una fila de fotos que se desliza en horizontal y el botón destacado.
 *
 * @package Frucomedia_Catalogo_Moderno
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Megamenu {

	const META_MEGA  = '_fcat_mm_mega';
	const META_IMAGE = '_fcat_mm_image';
	const META_FIT   = '_fcat_mm_fit';
	const META_TYPE  = '_fcat_mm_type';
	const META_NOTE  = '_fcat_mm_note';

	public static function init() {
		// Los campos del menú se ven siempre en el administrador, para poder prepararlo antes de activarlo.
		add_action( 'wp_nav_menu_item_custom_fields', array( __CLASS__, 'fields' ), 10, 2 );
		add_action( 'wp_update_nav_menu_item', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'wp', array( __CLASS__, 'front' ) );
	}

	/** Activado para todos, o solo para gestores de la tienda en la vista previa. */
	public static function front() {
		$mode = (string) FCAT_Settings::get( 'megamenu' );
		if ( 'all' !== $mode && ! ( 'admins' === $mode && current_user_can( 'manage_woocommerce' ) ) ) {
			return;
		}
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	/* ------------------------------------------------------------------ Administrador */

	public static function fields( $item_id, $item ) {
		$item_id = (int) $item_id;
		$is_top  = empty( $item->menu_item_parent );
		$name    = 'fcat_mm[' . $item_id . ']';
		printf( '<input type="hidden" name="fcat_mm_nonce" value="%s">', esc_attr( wp_create_nonce( 'fcat_mm_save' ) ) );
		echo '<div class="fcat-mm-fields description-wide" style="margin:8px 0;padding:8px 10px;background:#f6f7f7;border-left:3px solid #23969a">';
		echo '<p style="margin:0 0 6px"><strong>' . esc_html__( 'Mega menu', 'frucomedia-catalogo-moderno' ) . '</strong></p>';
		if ( $is_top ) {
			printf(
				'<p style="margin:0"><label><input type="checkbox" name="%1$s[mega]" value="1" %2$s> %3$s</label></p>',
				esc_attr( $name ),
				checked( 1, (int) get_post_meta( $item_id, self::META_MEGA, true ), false ),
				esc_html__( 'Open as a mega menu (full width, with the photos of the sub-items)', 'frucomedia-catalogo-moderno' )
			);
		} else {
			$image = (int) get_post_meta( $item_id, self::META_IMAGE, true );
			$thumb = $image ? wp_get_attachment_image_url( $image, 'thumbnail' ) : '';
			$fit   = (string) get_post_meta( $item_id, self::META_FIT, true );
			$type  = (string) get_post_meta( $item_id, self::META_TYPE, true );
			echo '<p style="margin:0 0 8px;display:flex;align-items:center;gap:8px">';
			printf( '<img class="fcat-mm-thumb" src="%1$s" alt="" style="width:48px;height:60px;object-fit:cover;background:#fff;border:1px solid #dcdcde;%2$s">', esc_url( $thumb ), $thumb ? '' : 'display:none' );
			printf( '<input type="hidden" class="fcat-mm-image" name="%1$s[image]" value="%2$s">', esc_attr( $name ), esc_attr( $image ? $image : '' ) );
			printf( '<button type="button" class="button fcat-mm-pick">%s</button>', esc_html__( 'Choose photo', 'frucomedia-catalogo-moderno' ) );
			printf( '<button type="button" class="button-link fcat-mm-clear" %2$s>%1$s</button>', esc_html__( 'Remove', 'frucomedia-catalogo-moderno' ), $image ? '' : 'style="display:none"' );
			echo '</p>';
			printf( '<p style="margin:0 0 6px"><label>%1$s <select name="%2$s[fit]">', esc_html__( 'Photo:', 'frucomedia-catalogo-moderno' ), esc_attr( $name ) );
			printf( '<option value="product" %2$s>%1$s</option>', esc_html__( 'Garment on white background (shown on the background colour)', 'frucomedia-catalogo-moderno' ), selected( 'full' !== $fit, true, false ) );
			printf( '<option value="full" %2$s>%1$s</option>', esc_html__( 'Full photo', 'frucomedia-catalogo-moderno' ), selected( 'full', $fit, false ) );
			echo '</select></label></p>';
			printf( '<p style="margin:0 0 6px"><label>%1$s <select name="%2$s[type]">', esc_html__( 'Show as:', 'frucomedia-catalogo-moderno' ), esc_attr( $name ) );
			foreach ( array(
				''       => __( 'Automatic (photo if it has one, otherwise text)', 'frucomedia-catalogo-moderno' ),
				'text'   => __( 'Text link', 'frucomedia-catalogo-moderno' ),
				'button' => __( 'Highlighted button', 'frucomedia-catalogo-moderno' ),
			) as $value => $label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $type, $value, false ), esc_html( $label ) );
			}
			echo '</select></label></p>';
			printf(
				'<p style="margin:0"><label>%1$s <input type="text" class="regular-text" style="width:14em" name="%2$s[note]" value="%3$s"></label></p>',
				esc_html__( 'Second text, under the photo or in the button (optional):', 'frucomedia-catalogo-moderno' ),
				esc_attr( $name ),
				esc_attr( (string) get_post_meta( $item_id, self::META_NOTE, true ) )
			);
		}
		echo '</div>';
	}

	public static function save( $menu_id, $item_id ) {
		if ( ! isset( $_POST['fcat_mm_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['fcat_mm_nonce'] ) ), 'fcat_mm_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$item_id = (int) $item_id;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se sanea campo a campo.
		$all  = isset( $_POST['fcat_mm'] ) && is_array( $_POST['fcat_mm'] ) ? wp_unslash( $_POST['fcat_mm'] ) : array();
		$data = isset( $all[ $item_id ] ) && is_array( $all[ $item_id ] ) ? $all[ $item_id ] : array();
		$set  = static function ( $key, $value ) use ( $item_id ) {
			if ( '' === $value || 0 === $value ) {
				delete_post_meta( $item_id, $key );
			} else {
				update_post_meta( $item_id, $key, $value );
			}
		};
		$set( self::META_MEGA, empty( $data['mega'] ) ? 0 : 1 );
		$image = isset( $data['image'] ) ? absint( $data['image'] ) : 0;
		$set( self::META_IMAGE, ( $image && wp_attachment_is_image( $image ) ) ? $image : 0 );
		$set( self::META_FIT, ( isset( $data['fit'] ) && 'full' === $data['fit'] ) ? 'full' : '' );
		$type = isset( $data['type'] ) ? (string) $data['type'] : '';
		$set( self::META_TYPE, in_array( $type, array( 'text', 'button' ), true ) ? $type : '' );
		$set( self::META_NOTE, isset( $data['note'] ) ? sanitize_text_field( $data['note'] ) : '' );
	}

	public static function admin_assets( $hook ) {
		if ( 'nav-menus.php' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_register_script( 'fcat-mm-admin', false, array( 'jquery' ), FCAT_VERSION, true );
		wp_enqueue_script( 'fcat-mm-admin' );
		wp_add_inline_script(
			'fcat-mm-admin',
			'jQuery(function($){'
			. '$(document).on("click",".fcat-mm-pick",function(e){e.preventDefault();var box=$(this).closest(".fcat-mm-fields");'
			. 'var f=wp.media({title:' . wp_json_encode( __( 'Mega menu photo', 'frucomedia-catalogo-moderno' ) ) . ',library:{type:"image"},multiple:false});'
			. 'f.on("select",function(){var a=f.state().get("selection").first().toJSON();var u=(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url);'
			. 'box.find(".fcat-mm-image").val(a.id).trigger("change");box.find(".fcat-mm-thumb").attr("src",u).show();box.find(".fcat-mm-clear").show();});f.open();});'
			. '$(document).on("click",".fcat-mm-clear",function(e){e.preventDefault();var box=$(this).closest(".fcat-mm-fields");'
			. 'box.find(".fcat-mm-image").val("").trigger("change");box.find(".fcat-mm-thumb").hide();$(this).hide();});'
			. '});'
		);
	}

	/* ------------------------------------------------------------------ Web */

	/** Elementos de menú marcados como mega menú, con sus subelementos. */
	private static function menus() {
		$ids = get_posts(
			array(
				'post_type'        => 'nav_menu_item',
				'post_status'      => 'publish',
				'posts_per_page'   => 10,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_key'         => self::META_MEGA, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$terms = wp_get_object_terms( $id, 'nav_menu', array( 'fields' => 'ids' ) );
			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}
			$items = wp_get_nav_menu_items( (int) $terms[0] );
			if ( ! is_array( $items ) ) {
				continue;
			}
			$parent   = null;
			$children = array();
			foreach ( $items as $item ) {
				if ( (int) $item->ID === (int) $id ) {
					$parent = $item;
				} elseif ( (int) $item->menu_item_parent === (int) $id ) {
					$children[] = $item;
				}
			}
			if ( $parent && $children ) {
				$out[] = array(
					'parent'   => $parent,
					'children' => $children,
				);
			}
		}
		return $out;
	}

	/** Reparte los subelementos en fotos, enlaces de texto y botones. */
	private static function split( $children ) {
		$cards   = array();
		$links   = array();
		$buttons = array();
		foreach ( $children as $item ) {
			$type  = (string) get_post_meta( $item->ID, self::META_TYPE, true );
			$image = (int) get_post_meta( $item->ID, self::META_IMAGE, true );
			if ( 'button' === $type ) {
				$buttons[] = $item;
			} elseif ( 'text' !== $type && $image && wp_attachment_is_image( $image ) ) {
				$cards[] = array( $item, $image );
			} else {
				$links[] = $item;
			}
		}
		return array( $cards, $links, $buttons );
	}

	private static function link_attrs( $item ) {
		$attrs = ' href="' . esc_url( $item->url ) . '"';
		if ( ! empty( $item->target ) ) {
			$attrs .= ' target="' . esc_attr( $item->target ) . '"';
		}
		if ( ! empty( $item->xfn ) ) {
			$attrs .= ' rel="' . esc_attr( $item->xfn ) . '"';
		}
		return $attrs;
	}

	private static function card( $item, $image, $index, $class ) {
		$tones = FCAT_Settings::tones();
		$tone  = $tones[ $index % count( $tones ) ];
		$full  = 'full' === get_post_meta( $item->ID, self::META_FIT, true );
		$img   = wp_get_attachment_image(
			$image,
			'medium_large',
			false,
			array(
				'alt'      => '',
				'loading'  => 'lazy',
				'decoding' => 'async',
				'sizes'    => '(max-width: 1000px) 140px, 20vw',
				'class'    => $full ? 'is-full' : 'is-product',
			)
		);
		$note   = (string) get_post_meta( $item->ID, self::META_NOTE, true );
		$format = 'fcat-mmm__card' === $class
			// Móvil: sin <ul>/<li>, porque el tema oculta todas las listas anidadas de su menú móvil.
			? '<a class="%1$s"%2$s><span class="%1$s__ph" style="background-color:%3$s">%4$s</span><span class="%1$s__lbl">%5$s</span>%6$s</a>'
			: '<li class="%1$s"><a%2$s><span class="%1$s__ph" style="background-color:%3$s">%4$s</span><span class="%1$s__lbl">%5$s</span>%6$s</a></li>';
		return sprintf(
			$format,
			esc_attr( $class ),
			self::link_attrs( $item ),
			esc_attr( $tone ),
			$img,
			esc_html( wp_strip_all_tags( $item->title ) ),
			'' !== $note ? '<span class="' . esc_attr( $class ) . '__note">' . esc_html( $note ) . '</span>' : ''
		);
	}

	private static function button( $item ) {
		$note = (string) get_post_meta( $item->ID, self::META_NOTE, true );
		return sprintf(
			'<a class="fcat-mm__btn"%1$s><span class="fcat-mm__btn-t">%2$s</span>%3$s</a>',
			self::link_attrs( $item ),
			esc_html( wp_strip_all_tags( $item->title ) ),
			'' !== $note ? '<span class="fcat-mm__btn-n">' . esc_html( $note ) . '</span>' : ''
		);
	}

	public static function render() {
		if ( is_admin() ) {
			return;
		}
		$menus = self::menus();
		if ( ! $menus ) {
			return;
		}
		echo '<div id="fcat-mm-src" hidden>';
		foreach ( $menus as $menu ) {
			$parent                           = $menu['parent'];
			list( $cards, $links, $buttons ) = self::split( $menu['children'] );

			// Panel de ordenador. Con pocas fotos (1 a 3) va en formato editorial: los subelementos en grande a la
			// izquierda y las fotos, del mismo tamaño, a la derecha. Con más fotos, rejilla de fotos y enlaces al lado.
			$editorial = $cards && count( $cards ) <= 3;
			printf( '<div class="fcat-mm%2$s" data-fcat-mm="%1$d"><div class="fcat-mm__in">', (int) $parent->ID, $editorial ? ' fcat-mm--ed' : '' );
			if ( $editorial ) {
				echo '<div class="fcat-mm__side fcat-mm__side--ed">';
				echo '<p class="fcat-mm__kicker">' . esc_html( wp_strip_all_tags( $parent->title ) ) . '</p>';
				echo '<ul class="fcat-mm__links fcat-mm__links--big">';
				foreach ( $menu['children'] as $item ) {
					if ( 'button' === get_post_meta( $item->ID, self::META_TYPE, true ) ) {
						continue;
					}
					echo '<li><a' . self::link_attrs( $item ) . '>' . esc_html( wp_strip_all_tags( $item->title ) ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link_attrs() escapa.
				}
				echo '</ul>';
				foreach ( $buttons as $item ) {
					echo self::button( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en button().
				}
				echo '</div>';
				printf( '<ul class="fcat-mm__cards" style="--fcat-mm-n:%d">', (int) count( $cards ) );
				foreach ( $cards as $i => $card ) {
					echo self::card( $card[0], $card[1], $i, 'fcat-mm__card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en card().
				}
				echo '</ul>';
			} else {
				if ( $cards ) {
					printf( '<ul class="fcat-mm__cards" style="--fcat-mm-n:%d">', (int) min( 6, count( $cards ) ) );
					foreach ( $cards as $i => $card ) {
						echo self::card( $card[0], $card[1], $i, 'fcat-mm__card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en card().
					}
					echo '</ul>';
				}
				if ( $links || $buttons ) {
					echo '<div class="fcat-mm__side">';
					if ( $links ) {
						if ( $cards ) {
							echo '<p class="fcat-mm__kicker">' . esc_html__( 'More from the collection', 'frucomedia-catalogo-moderno' ) . '</p>';
						}
						echo '<ul class="fcat-mm__links">';
						foreach ( $links as $item ) {
							echo '<li><a' . self::link_attrs( $item ) . '>' . esc_html( wp_strip_all_tags( $item->title ) ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- link_attrs() escapa.
						}
						echo '</ul>';
					}
					foreach ( $buttons as $item ) {
						echo self::button( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en button().
					}
					echo '</div>';
				}
			}
			echo '</div></div>';

			// Menú móvil (opcional): fila de fotos y botón; si no, el menú móvil del tema queda tal cual.
			if ( FCAT_Settings::get( 'megamenu_mobile' ) ) {
				// Menú móvil: fila de fotos y botón (los enlaces de texto ya están en el menú del tema).
				printf( '<div class="fcat-mmm" data-fcat-mmm="%d">', (int) $parent->ID );
				if ( $cards ) {
					echo '<div class="fcat-mmm__cards">';
					foreach ( $cards as $i => $card ) {
						echo self::card( $card[0], $card[1], $i, 'fcat-mmm__card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en card().
					}
					echo '</div>';
				}
				foreach ( $buttons as $item ) {
					echo self::button( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en button().
				}
				echo '</div>';

				// Subelementos que el menú móvil del tema ya no debe repetir (fotos y botones).
				$hide = array();
				foreach ( $cards as $card ) {
					$hide[] = (int) $card[0]->ID;
				}
				foreach ( $buttons as $item ) {
					$hide[] = (int) $item->ID;
				}
				printf( '<span data-fcat-mm-hide="%1$d" data-ids="%2$s"></span>', (int) $parent->ID, esc_attr( implode( ',', $hide ) ) );
			}
		}
		echo '</div>';
	}

	public static function assets() {
		wp_register_style( 'fcat-megamenu', false, array(), FCAT_VERSION );
		wp_enqueue_style( 'fcat-megamenu' );
		wp_add_inline_style( 'fcat-megamenu', self::css() );
		wp_register_script( 'fcat-megamenu', false, array(), FCAT_VERSION, true );
		wp_enqueue_script( 'fcat-megamenu' );
		wp_add_inline_script( 'fcat-megamenu', self::js() );
	}

	private static function css() {
		return '#fcat-mm-src{display:none}'
		. '.fcat-mm__card__ph,.fcat-mmm__card__ph{display:block;aspect-ratio:4/5;overflow:hidden;position:relative}'
		. '.fcat-mm__card__ph img,.fcat-mmm__card__ph img{display:block;width:100%;height:100%;object-fit:cover;max-width:none}'
		. '.fcat-mm__card__ph img.is-product,.fcat-mmm__card__ph img.is-product{object-fit:contain;mix-blend-mode:multiply}'
		// Ordenador.
		. '@media (min-width:1001px){'
		. 'li.fcat-mm-on>.second{display:none!important}'
		// Selector con más peso que los estilos genéricos de otras hojas (p. ej. [role=region] del editor de bloques).
		. 'li.fcat-mm-on>.fcat-mm{position:fixed;left:0;right:0;top:var(--fcat-mm-top,90px);z-index:1100;background:#fff;box-shadow:0 24px 40px rgba(29,33,37,.12);opacity:0;visibility:hidden;transform:translateY(-6px);transition:opacity .2s ease,transform .2s ease,visibility 0s linear .2s;text-align:left;cursor:default}'
		. 'li.fcat-mm-on>.fcat-mm:before{content:"";position:absolute;left:0;right:0;top:-40px;height:40px}'
		. 'li.fcat-mm-on.fcat-mm-open>.fcat-mm{opacity:1;visibility:visible;transform:none;transition:opacity .2s ease,transform .2s ease,visibility 0s}'
		. '.fcat-mm__in{display:grid;grid-template-columns:minmax(0,1fr) 250px;gap:48px;padding:32px 40px 36px;max-height:calc(100vh - var(--fcat-mm-top,90px));overflow:auto;box-sizing:border-box}'
		. '.fcat-mm__in>:only-child{grid-column:1/-1}'
		. '.fcat-mm__cards{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(var(--fcat-mm-n,5),minmax(0,1fr));gap:16px}'
		. '.fcat-mm .fcat-mm__card,.fcat-mm .fcat-mm__links li{display:block;position:static;float:none;width:auto;height:auto;margin:0;padding:0;list-style:none;line-height:inherit;background:none}'
		. '.fcat-mm a{text-decoration:none}'
		// Los estilos del menú del tema (alto y interlineado fijos en los enlaces) no deben tocar el panel.
		. '.fcat-mm .fcat-mm__links a,.fcat-mm .fcat-mm__card a,.fcat-mm .fcat-mm__btn{height:auto!important;line-height:1.4!important;float:none!important;position:static!important;margin-left:0!important;margin-right:0!important;border:0!important}'
		. '.fcat-mm .fcat-mm__card a{display:block!important;padding:0!important;color:#1d2125!important;background:none!important}'
		. '.fcat-mm__card__ph img{transition:transform .5s cubic-bezier(.2,.7,.2,1)}'
		. '.fcat-mm__card a:hover img,.fcat-mm__card a:focus-visible img{transform:scale(1.04)}'
		. '.fcat-mm__card__lbl{display:block;margin-top:14px;font-family:Raleway,sans-serif;font-size:13px;line-height:1.3;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:#1d2125;transition:color .2s}'
		. '.fcat-mm .fcat-mm__card a:hover .fcat-mm__card__lbl{color:#1a7f82}'
		. '.fcat-mm__side{display:flex;flex-direction:column;border-left:1px solid #e7e5e1;padding-left:40px;min-height:100%}'
		. '.fcat-mm__in>.fcat-mm__side:only-child{border-left:0;padding-left:0}'
		. '.fcat-mm__kicker{margin:0 0 18px;font-family:Raleway,sans-serif;font-size:11px;line-height:1.4;font-weight:600;letter-spacing:.22em;text-transform:uppercase;color:#7a8087}'
		. '.fcat-mm__links{list-style:none;margin:0;padding:0}'
		. '.fcat-mm__links li{border-bottom:1px solid #efedea}'
		. '.fcat-mm .fcat-mm__links a{display:block!important;padding:14px 0!important;height:auto;font-family:Raleway,sans-serif;font-size:15px;line-height:1.4;font-weight:500;letter-spacing:0;text-transform:none;color:#1d2125!important;background:none!important}'
		. '.fcat-mm .fcat-mm__links a:hover,.fcat-mm .fcat-mm__links a:focus-visible{color:#1a7f82!important}'
		. '.fcat-mm .fcat-mm__btn{margin-top:auto;display:flex!important;align-items:center;justify-content:space-between;gap:12px;padding:18px 20px!important;background:#23969a;color:#fff!important;font-family:Raleway,sans-serif;font-size:13px;line-height:1.3;font-weight:700;letter-spacing:.22em;text-transform:uppercase;transition:background .2s}'
		. '.fcat-mm__links{margin-bottom:24px}'
		. '.fcat-mm__btn+.fcat-mm__btn{margin-top:10px}'
		. '.fcat-mm__btn:hover,.fcat-mm__btn:focus-visible{background:#1b7c80}'
		. '.fcat-mm__btn-n{font-size:12px;font-weight:500;letter-spacing:.02em;text-transform:none}'
		// Formato editorial (pocas fotos).
		. '.fcat-mm--ed .fcat-mm__in{grid-template-columns:minmax(0,1fr) auto}'
		// Las fotos miden lo mismo que en un panel de 5 fotos (columna de 250 px, separación de 48 y 16 px), así todos los paneles tienen la misma altura.
		. 'li.fcat-mm-on>.fcat-mm{container-type:inline-size}'
		. '.fcat-mm--ed .fcat-mm__cards{grid-template-columns:repeat(var(--fcat-mm-n,2),240px);grid-template-columns:repeat(var(--fcat-mm-n,2),calc((100cqw - 442px) / 5));gap:16px}'
		. '.fcat-mm .fcat-mm__side--ed{border-left:0;padding-left:0;max-width:360px}'
		. '.fcat-mm__card__note{display:block;margin-top:6px;font-family:Raleway,sans-serif;font-size:14px;line-height:1.35;font-weight:500;letter-spacing:0;text-transform:none;color:#555b61}'
		. '.fcat-mm-ov{position:fixed;left:0;right:0;bottom:0;top:var(--fcat-mm-top,90px);z-index:1090;background:rgba(29,33,37,.45);opacity:0;visibility:hidden;pointer-events:none;transition:opacity .2s ease,visibility 0s linear .2s}'
		. 'li.fcat-mm-on.fcat-mm-open>.fcat-mm-ov{opacity:1;visibility:visible;transition:opacity .2s ease,visibility 0s}'
		. '.fcat-mmm{display:none}'
		. '}'
		// Móvil (menú del tema).
		. '@media (max-width:1000px){'
		. '.fcat-mm,.fcat-mm-ov{display:none!important}'
		. 'li.fcat-mm-on .fcat-mm-hidden{display:none!important}'
		. 'li.fcat-mmm-li{list-style:none;padding:0;margin:0;border:0}'
		. '.fcat-mmm .fcat-mmm__cards{margin:0;padding:12px 0 14px;display:flex!important;gap:10px;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;scrollbar-width:none}'
		. '.fcat-mmm__cards::-webkit-scrollbar{display:none}'
		. '.fcat-mmm .fcat-mmm__card{display:block!important;flex:0 0 128px;margin:0!important;padding:0!important;border:0!important;line-height:inherit!important;height:auto!important;scroll-snap-align:start;text-decoration:none}'
		. '.fcat-mmm__card__note{display:block;margin-top:4px;font-size:11px;line-height:1.3;text-transform:none;letter-spacing:0}'
		. '.fcat-mmm__card__lbl{display:block;margin-top:9px;font-family:Raleway,sans-serif;font-size:11px;line-height:1.3;font-weight:600;letter-spacing:.14em;text-transform:uppercase;white-space:normal}'
		. '.fcat-mmm .fcat-mm__btn{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:12px 0 14px;padding:15px 18px!important;background:#23969a;color:#fff!important;border:0!important;line-height:1.3!important;height:auto!important;font-family:Raleway,sans-serif;font-size:13px;font-weight:700;letter-spacing:.22em;text-transform:uppercase}'
		. '.fcat-mmm .fcat-mm__btn-n{font-size:12px;font-weight:500;letter-spacing:.02em;text-transform:none}'
		. '}';
	}

	private static function js() {
		return <<<'JS'
(function(){
	function ready(fn){if(document.readyState!=='loading'){fn();}else{document.addEventListener('DOMContentLoaded',fn);}}
	ready(function(){
		var src=document.getElementById('fcat-mm-src');
		if(!src){return;}
		var desktop=window.matchMedia('(min-width:1001px)');
		function header(li){
			return li.closest('.header_bottom')||li.closest('header')||li.closest('nav')||li.parentNode;
		}
		function setTop(li){
			var h=header(li),b=h?h.getBoundingClientRect().bottom:90;
			document.documentElement.style.setProperty('--fcat-mm-top',Math.max(0,Math.round(b))+'px');
		}
		function open(li){
			if(!desktop.matches){return;}
			setTop(li);
			li.classList.add('fcat-mm-open');
			var a=li.querySelector(':scope > a');if(a){a.setAttribute('aria-expanded','true');}
		}
		function close(li){
			li.classList.remove('fcat-mm-open');
			var a=li.querySelector(':scope > a');if(a){a.setAttribute('aria-expanded','false');}
		}
		Array.prototype.forEach.call(src.querySelectorAll('[data-fcat-mm]'),function(panel){
			var id=panel.getAttribute('data-fcat-mm');
			var li=document.getElementById('nav-menu-item-'+id)||document.querySelector('.main_menu li.menu-item-'+id+', header li.menu-item-'+id);
			if(!li){return;}
			li.classList.add('fcat-mm-on');
			// El fondo oscuro va dentro del mismo elemento que el panel, para que quede debajo de él.
			var ov=document.createElement('div');ov.className='fcat-mm-ov';ov.setAttribute('aria-hidden','true');
			li.appendChild(ov);
			li.appendChild(panel);
			var a=li.querySelector(':scope > a');if(a){a.setAttribute('aria-haspopup','true');a.setAttribute('aria-expanded','false');}
			var t=null;
			li.addEventListener('mouseenter',function(){clearTimeout(t);open(li);});
			li.addEventListener('mouseleave',function(){clearTimeout(t);t=setTimeout(function(){close(li);},120);});
			li.addEventListener('focusin',function(){open(li);});
			li.addEventListener('focusout',function(e){if(!li.contains(e.relatedTarget)){close(li);}});
			li.addEventListener('keydown',function(e){if(e.key==='Escape'){close(li);if(a){a.focus();}}});
			panel.addEventListener('click',function(e){if(e.target.closest('a')){close(li);}});
		});
		window.addEventListener('scroll',function(){var o=document.querySelector('li.fcat-mm-open');if(o){setTop(o);}},{passive:true});
		desktop.addEventListener&&desktop.addEventListener('change',function(){var o=document.querySelector('li.fcat-mm-open');if(o){close(o);}});
		// Menú móvil del tema.
		Array.prototype.forEach.call(src.querySelectorAll('[data-fcat-mmm]'),function(box){
			var id=box.getAttribute('data-fcat-mmm');
			var li=document.getElementById('mobile-menu-item-'+id)||document.querySelector('.mobile_menu li.menu-item-'+id);
			if(!li){return;}
			var ul=li.querySelector(':scope > ul');
			if(!ul){return;}
			li.classList.add('fcat-mm-on');
			var hide=src.querySelector('[data-fcat-mm-hide="'+id+'"]');
			if(hide){hide.getAttribute('data-ids').split(',').forEach(function(cid){
				if(!cid){return;}
				var c=document.getElementById('mobile-menu-item-'+cid)||ul.querySelector('li.menu-item-'+cid);
				if(c){c.classList.add('fcat-mm-hidden');}
			});}
			var cards=box.querySelector('.fcat-mmm__cards');
			if(cards){var l1=document.createElement('li');l1.className='fcat-mmm-li fcat-mmm';l1.appendChild(cards);ul.insertBefore(l1,ul.firstChild);}
			var btns=box.querySelectorAll('.fcat-mm__btn');
			if(btns.length){var l2=document.createElement('li');l2.className='fcat-mmm-li fcat-mmm';Array.prototype.forEach.call(btns,function(b){l2.appendChild(b);});ul.appendChild(l2);}
		});
	});
})();
JS;
	}
}
