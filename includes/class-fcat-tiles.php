<?php
/**
 * Frucomedia Catálogo Moderno · Fotos verticales con fondo de color.
 *
 * De cada foto con fondo blanco se hace una copia WebP en la que el blanco pasa a ser transparente y las sombras
 * quedan como sombra semitransparente. En el listado se muestra entera y centrada sobre un color de fondo
 * (el color va por CSS, así una sola copia sirve para todos los colores). Las fotos con fondo propio
 * (modelos, ambiente) no se tocan y ocupan toda la caja. Los archivos originales no se modifican.
 *
 * Las copias se hacen en segundo plano (Action Scheduler de WooCommerce) la primera vez que se necesita cada foto.
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Tiles {

	const META   = '_fcat_tile';
	const TONE   = '_fcat_tone';
	const ACTION = 'fcat_make_tile';
	const ALGO   = 3;   // Sube si cambia el algoritmo: las copias se rehacen.
	const SIZE   = 900; // Lado mayor de la copia (px).
	const DIR    = 'fcat-fotos';

	public static function init() {
		// Siempre: así las copias se limpian aunque la opción esté apagada.
		add_action( self::ACTION, array( __CLASS__, 'make' ) );
		add_action( 'delete_attachment', array( __CLASS__, 'delete_files' ) );
		add_filter( 'wp_update_attachment_metadata', array( __CLASS__, 'source_changed' ), 10, 2 );
		if ( is_admin() ) {
			add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
			add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
			add_action( 'admin_post_fcat_tiles_all', array( __CLASS__, 'queue_all' ) );
		}
	}

	/* ------------------------------------------------------------------ Datos */

	/**
	 * Copia de una foto: [ type => tile|photo, url, w, h, light ] o null si aún no está hecha (se encarga).
	 * «photo» = foto con fondo propio, se muestra tal cual.
	 */
	public static function get( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return null;
		}
		// En la tienda no se mira el disco: si la foto cambia, la copia se borra al actualizarse sus datos (source_changed).
		$m = get_post_meta( $attachment_id, self::META, true );
		if ( is_array( $m ) && isset( $m['v'] ) && (int) $m['v'] === self::ALGO ) {
			if ( 'tile' === $m['type'] ) {
				if ( empty( $m['file'] ) ) {
					return array( 'type' => 'photo' );
				}
				$up       = wp_get_upload_dir();
				$m['url'] = trailingslashit( $up['baseurl'] ) . $m['file'];
			}
			return $m;
		}
		self::queue( $attachment_id );
		return null;
	}

	/** Huella del archivo original: si se cambia la foto, la copia se rehace. */
	private static function signature( $attachment_id ) {
		$file = get_attached_file( $attachment_id );
		if ( ! $file || ! file_exists( $file ) ) {
			return '';
		}
		return md5( $file . '|' . filesize( $file ) . '|' . filemtime( $file ) );
	}

	/** Encarga la copia en segundo plano (una sola vez aunque se pida muchas). */
	public static function queue( $attachment_id ) {
		static $seen = array();
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id || isset( $seen[ $attachment_id ] ) ) {
			return;
		}
		$seen[ $attachment_id ] = true;
		$args = array( $attachment_id );
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			if ( ! as_has_scheduled_action( self::ACTION, $args, 'fcat' ) ) {
				as_enqueue_async_action( self::ACTION, $args, 'fcat' );
			}
		} elseif ( ! wp_next_scheduled( self::ACTION, $args ) ) {
			wp_schedule_single_event( time() + 5, self::ACTION, $args );
		}
	}

	/* ------------------------------------------------------------------ Colores */

	/** Color elegido en el producto: 'auto', 0-3 o 'cover' (foto a sangre, sin fondo). */
	public static function product_tone( WC_Product $product ) {
		$v = (string) $product->get_meta( self::TONE, true );
		if ( 'cover' === $v ) {
			return 'cover';
		}
		if ( '' !== $v && ctype_digit( $v ) && (int) $v < 4 ) {
			return (int) $v;
		}
		return 'auto';
	}

	/**
	 * Color de fondo de una tarjeta: el elegido en el producto, el blanco (4º) para prendas claras, o vacío en automático
	 * (el CSS alterna los 3 primeros según la columna, sin repetir al lado ni encima en 4, 3 y 2 columnas).
	 */
	public static function tone_for( $setting, $pos, $light ) {
		$tones = FCAT_Settings::tones();
		// Una prenda clara sin su fondo blanco se confundiría con cualquier otro color: siempre sobre el blanco.
		if ( $light ) {
			return $tones[3];
		}
		if ( is_int( $setting ) ) {
			return $tones[ $setting ];
		}
		return ''; // Automático: lo pone el CSS según la posición y las columnas (fcat-layout.css).
	}

	/** <img> de una copia, con el color de fondo detrás. */
	public static function img_html( $tile, $attachment_id, $tone, $class, $eager = false, $decorative = false, $fallback_alt = '', $priority = false ) {
		$alt = $decorative ? '' : trim( wp_strip_all_tags( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) );
		if ( '' === $alt && ! $decorative ) {
			$alt = (string) $fallback_alt;
		}
		return sprintf(
			'<img src="%1$s" width="%2$d" height="%3$d" class="%4$s" alt="%5$s" decoding="async"%6$s%7$s%8$s>',
			esc_url( $tile['url'] ),
			(int) $tile['w'],
			(int) $tile['h'],
			esc_attr( $class . ( $eager ? ' skip-lazy' : '' ) ),
			esc_attr( $alt ),
			$eager ? ' data-no-lazy="1"' . ( $priority ? ' fetchpriority="high"' : '' ) : ' loading="lazy"',
			$decorative ? ' aria-hidden="true"' : '',
			$tone ? ' style="background-color:' . esc_attr( $tone ) . '"' : ''
		);
	}

	/* ------------------------------------------------------------------ Hacer la copia */

	/** Archivo de partida: un tamaño intermedio de al menos SIZE px si existe (menos memoria), si no el original. */
	private static function source_path( $attachment_id ) {
		$file = get_attached_file( $attachment_id );
		if ( ! $file || ! file_exists( $file ) ) {
			return '';
		}
		$meta = wp_get_attachment_metadata( $attachment_id );
		$best = '';
		$bw   = PHP_INT_MAX;
		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $s ) {
				if ( empty( $s['file'] ) || empty( $s['width'] ) || empty( $s['height'] ) ) {
					continue;
				}
				$min = max( (int) $s['width'], (int) $s['height'] ); // Lado mayor: la copia mide SIZE por su lado mayor.
				// Solo tamaños sin recortar (misma proporción que el original).
				if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) && abs( $s['width'] / $s['height'] - $meta['width'] / $meta['height'] ) > 0.02 ) {
					continue;
				}
				if ( $min >= self::SIZE && $min < $bw ) {
					$path = path_join( dirname( $file ), $s['file'] );
					if ( file_exists( $path ) ) {
						$best = $path;
						$bw   = $min;
					}
				}
			}
		}
		return $best ? $best : $file;
	}

	/** Tarea en segundo plano: hace (o descarta) la copia de una foto. */
	public static function make( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
			return;
		}
		// Cualquier fallo se guarda como «foto tal cual» para no volver a encargarla en cada visita.
		$fail = static function () use ( $attachment_id ) {
			update_post_meta( $attachment_id, self::META, array( 'v' => self::ALGO, 'sig' => self::signature( $attachment_id ), 'type' => 'photo' ) );
		};
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			$fail();
			return;
		}
		$sig = self::signature( $attachment_id );
		$old = get_post_meta( $attachment_id, self::META, true );
		if ( is_array( $old ) && (int) ( $old['v'] ?? 0 ) === self::ALGO && ( $old['sig'] ?? '' ) === $sig ) {
			return; // Ya está hecha.
		}
		if ( ! function_exists( 'imagecreatefromstring' ) || ! function_exists( 'imagewebp' ) ) {
			update_post_meta( $attachment_id, self::META, array( 'v' => self::ALGO, 'sig' => $sig, 'type' => 'photo' ) );
			return;
		}
		$path = self::source_path( $attachment_id );
		if ( ! $path ) {
			$fail();
			return;
		}
		wp_raise_memory_limit( 'image' );
		$result = self::process( $path );
		self::delete_files( $attachment_id, false );
		if ( ! $result || 'photo' === $result['type'] ) {
			update_post_meta( $attachment_id, self::META, array( 'v' => self::ALGO, 'sig' => $sig, 'type' => 'photo' ) );
		} else {
			$up  = wp_get_upload_dir();
			$dir = trailingslashit( $up['basedir'] ) . self::DIR;
			if ( ! wp_mkdir_p( $dir ) ) {
				imagedestroy( $result['img'] );
				$fail();
				return;
			}
			$name = $attachment_id . '-' . substr( $sig, 0, 8 ) . '.webp';
			$ok   = imagewebp( $result['img'], trailingslashit( $dir ) . $name, 82 );
			imagedestroy( $result['img'] );
			if ( ! $ok ) {
				$fail();
				return;
			}
			update_post_meta(
				$attachment_id,
				self::META,
				array(
					'v'     => self::ALGO,
					'sig'   => $sig,
					'type'  => 'tile',
					'file'  => self::DIR . '/' . $name,
					'w'     => $result['w'],
					'h'     => $result['h'],
					'light' => $result['light'] ? 1 : 0,
				)
			);
		}
	}

	/**
	 * Procesa una imagen. Devuelve [type=>photo] si no tiene fondo blanco, o [type=>tile, img (GD con alfa), w, h, light].
	 * Es pública y sin dependencias de WordPress para poder probarla aparte.
	 */
	public static function process( $path ) {
		$data = @file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions,WordPress.PHP.NoSilencedErrors
		if ( ! $data ) {
			return null;
		}
		$src = @imagecreatefromstring( $data ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		unset( $data );
		if ( ! $src ) {
			return null;
		}
		$sw    = imagesx( $src );
		$sh    = imagesy( $src );
		$scale = min( 1, self::SIZE / max( $sw, $sh ) );
		$w     = max( 1, (int) round( $sw * $scale ) );
		$h     = max( 1, (int) round( $sh * $scale ) );
		$img   = imagecreatetruecolor( $w, $h );
		imagealphablending( $img, false );
		imagefill( $img, 0, 0, imagecolorallocatealpha( $img, 255, 255, 255, 0 ) );
		imagealphablending( $img, true );
		imagecopyresampled( $img, $src, 0, 0, 0, 0, $w, $h, $sw, $sh );
		imagedestroy( $src );

		// 1) ¿Fondo blanco? El 85 % del borde debe ser casi blanco.
		$border = 0;
		$white  = 0;
		$step   = max( 1, (int) floor( min( $w, $h ) / 200 ) );
		for ( $x = 0; $x < $w; $x += $step ) {
			foreach ( array( 0, $h - 1 ) as $y ) {
				++$border;
				$white += self::is_light_neutral( imagecolorat( $img, $x, $y ), 235 ) ? 1 : 0;
			}
		}
		for ( $y = 0; $y < $h; $y += $step ) {
			foreach ( array( 0, $w - 1 ) as $x ) {
				++$border;
				$white += self::is_light_neutral( imagecolorat( $img, $x, $y ), 235 ) ? 1 : 0;
			}
		}
		if ( ! $border || $white / $border < 0.85 ) {
			imagedestroy( $img );
			return array( 'type' => 'photo' );
		}

		// 2) Fondo = píxeles claros y neutros (blanco y sombras suaves) conectados con el borde.
		$n     = $w * $h;
		$bg    = str_repeat( "\0", $n );
		$stack = array();
		for ( $x = 0; $x < $w; $x++ ) {
			$stack[] = $x;
			$stack[] = ( $h - 1 ) * $w + $x;
		}
		for ( $y = 0; $y < $h; $y++ ) {
			$stack[] = $y * $w;
			$stack[] = $y * $w + $w - 1;
		}
		while ( $stack ) {
			$i = array_pop( $stack );
			if ( "\0" !== $bg[ $i ] ) {
				continue;
			}
			$x = $i % $w;
			$y = intdiv( $i, $w );
			if ( ! self::is_light_neutral( imagecolorat( $img, $x, $y ), 200 ) ) {
				$bg[ $i ] = "\2"; // Visto, no es fondo.
				continue;
			}
			$bg[ $i ] = "\1";
			if ( $x > 0 ) {
				$stack[] = $i - 1;
			}
			if ( $x < $w - 1 ) {
				$stack[] = $i + 1;
			}
			if ( $y > 0 ) {
				$stack[] = $i - $w;
			}
			if ( $y < $h - 1 ) {
				$stack[] = $i + $w;
			}
		}
		unset( $stack );

		// 3) Salida con alfa: el fondo pasa a negro semitransparente según lo oscuro que sea (blanco = transparente,
		// sombra = sombra), igual que «multiplicar» sobre cualquier color. La prenda queda opaca e intacta.
		$out = imagecreatetruecolor( $w, $h );
		imagealphablending( $out, false );
		imagesavealpha( $out, true );
		$fg_sum = 0;
		$fg_n   = 0;
		$shade  = 0; // Píxeles de fondo que no son blanco puro (sombras… o una prenda blanca).
		for ( $y = 0; $y < $h; $y++ ) {
			$row = $y * $w;
			for ( $x = 0; $x < $w; $x++ ) {
				$c = imagecolorat( $img, $x, $y );
				$r = ( $c >> 16 ) & 255;
				$g = ( $c >> 8 ) & 255;
				$b = $c & 255;
				if ( "\1" === $bg[ $row + $x ] ) {
					$lum = ( $r + $g + $b ) / 3;
					if ( $lum < 246 ) {
						++$shade;
					}
					// GD: alfa 0 = opaco, 127 = transparente.
					imagesetpixel( $out, $x, $y, imagecolorallocatealpha( $out, 0, 0, 0, (int) round( 127 * min( 1, $lum / 250 ) ) ) );
				} else {
					imagesetpixel( $out, $x, $y, ( $r << 16 ) | ( $g << 8 ) | $b );
					$fg_sum += ( $r + $g + $b ) / 3;
					++$fg_n;
				}
			}
		}
		imagedestroy( $img );
		// Prenda blanca o muy clara: se confunde con el fondo, así que va siempre sobre el color blanco
		// (sobre blanco la copia se ve exactamente como la foto original).
		$light = ( $shade > $n * 0.12 ) || ( $fg_n < $n * 0.02 ) || ( $fg_n && ( $fg_sum / $fg_n ) > 215 );
		return array(
			'type'  => 'tile',
			'img'   => $out,
			'w'     => $w,
			'h'     => $h,
			'light' => $light,
			'shade' => round( $shade / $n, 3 ),
		);
	}

	/** Claro y sin color (blanco o gris de sombra). */
	private static function is_light_neutral( $c, $min ) {
		$r = ( $c >> 16 ) & 255;
		$g = ( $c >> 8 ) & 255;
		$b = $c & 255;
		return min( $r, $g, $b ) >= $min && ( max( $r, $g, $b ) - min( $r, $g, $b ) ) <= 14;
	}

	/* ------------------------------------------------------------------ Limpieza */

	/** Borra la copia de una foto (al borrar la foto, o antes de rehacerla). */
	public static function delete_files( $attachment_id, $meta = true ) {
		$attachment_id = absint( $attachment_id );
		$m             = get_post_meta( $attachment_id, self::META, true );
		if ( is_array( $m ) && ! empty( $m['file'] ) ) {
			$up   = wp_get_upload_dir();
			// Solo dentro de la carpeta de las copias, sea cual sea la ruta guardada.
			$file = wp_normalize_path( trailingslashit( $up['basedir'] ) . self::DIR . '/' . basename( (string) $m['file'] ) );
			if ( '.webp' === substr( $file, -5 ) && file_exists( $file ) ) {
				wp_delete_file( $file );
			}
		}
		if ( $meta ) {
			delete_post_meta( $attachment_id, self::META );
		}
	}

	/** Si se cambia el archivo de la foto (editar, sustituir), se borra la copia y se rehace sola. Regenerar miniaturas no la toca. */
	public static function source_changed( $data, $attachment_id ) {
		$m = get_post_meta( $attachment_id, self::META, true );
		if ( is_array( $m ) && ( $m['sig'] ?? '' ) !== self::signature( $attachment_id ) ) {
			self::delete_files( $attachment_id );
		}
		return $data;
	}

	/* ------------------------------------------------------------------ Administración */

	/** Campo en el producto (pestaña General). */
	public static function product_field() {
		if ( ! FCAT_Settings::get( 'tiles' ) ) {
			return;
		}
		$names = array(
			__( 'Background colour 1', 'frucomedia-catalogo-moderno' ),
			__( 'Background colour 2', 'frucomedia-catalogo-moderno' ),
			__( 'Background colour 3', 'frucomedia-catalogo-moderno' ),
			__( 'Background colour 4', 'frucomedia-catalogo-moderno' ),
		);
		$opts  = array( '' => __( 'Automatic (alternating)', 'frucomedia-catalogo-moderno' ) );
		foreach ( FCAT_Settings::tones() as $i => $c ) {
			$opts[ (string) $i ] = $names[ $i ] . ' (' . $c . ')';
		}
		$opts['cover'] = __( 'Full photo, no background', 'frucomedia-catalogo-moderno' );
		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'          => self::TONE,
				'label'       => __( 'Photo background in the shop', 'frucomedia-catalogo-moderno' ),
				'options'     => $opts,
				'desc_tip'    => true,
				'description' => __( 'Only for photos with a white background. "Full photo" shows the photo filling the whole box, as it is.', 'frucomedia-catalogo-moderno' ),
			)
		);
		echo '</div>';
	}

	/** Guardado del campo (WooCommerce ya ha comprobado el nonce y los permisos del formulario del producto). */
	public static function save_product( $product ) {
		if ( ! isset( $_POST[ self::TONE ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$v = sanitize_key( wp_unslash( $_POST[ self::TONE ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'cover' === $v || in_array( $v, array( '0', '1', '2', '3' ), true ) ) {
			$product->update_meta_data( self::TONE, $v );
		} else {
			$product->delete_meta_data( self::TONE );
		}
	}

	/** Fotos que usa el listado: la principal y la primera de la galería de cada producto, y las de sus variaciones. */
	private static function catalog_attachments() {
		$cached = get_transient( 'fcat_tiles_list' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$ids = array();
		$q   = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $q->posts as $pid ) {
			$p = wc_get_product( $pid );
			if ( ! $p ) {
				continue;
			}
			$ids[] = (int) $p->get_image_id();
			$g     = $p->get_gallery_image_ids();
			if ( $g ) {
				$ids[] = (int) reset( $g );
			}
			if ( $p->is_type( 'variable' ) ) {
				foreach ( $p->get_children() as $vid ) {
					$ids[] = (int) get_post_thumbnail_id( $vid );
				}
			}
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		set_transient( 'fcat_tiles_list', $ids, 10 * MINUTE_IN_SECONDS );
		return $ids;
	}

	/** La copia existe en disco (solo se comprueba en el administrador, no en la tienda). */
	private static function file_ok( $m ) {
		if ( 'tile' !== ( $m['type'] ?? '' ) ) {
			return true;
		}
		$up = wp_get_upload_dir();
		return ! empty( $m['file'] ) && file_exists( trailingslashit( $up['basedir'] ) . self::DIR . '/' . basename( (string) $m['file'] ) );
	}

	/** Estado en los ajustes y botón para hacerlas todas ya. */
	public static function admin_status() {
		if ( ! FCAT_Settings::get( 'tiles' ) ) {
			return;
		}
		$ids   = self::catalog_attachments();
		$done  = 0;
		$tiles = 0;
		foreach ( $ids as $id ) {
			$m = get_post_meta( $id, self::META, true );
			if ( is_array( $m ) && (int) ( $m['v'] ?? 0 ) === self::ALGO && self::file_ok( $m ) ) {
				++$done;
				$tiles += ( 'tile' === $m['type'] ) ? 1 : 0;
			}
		}
		printf(
			'<p>%s</p>',
			esc_html( sprintf( /* translators: 1: done, 2: total, 3: with background removed */ __( 'Photos ready: %1$d of %2$d (%3$d with the white background removed, the rest are shown as they are).', 'frucomedia-catalogo-moderno' ), $done, count( $ids ), $tiles ) )
		);
		if ( $done < count( $ids ) ) {
			printf(
				'<p><a class="button" href="%1$s">%2$s</a> <span class="description">%3$s</span></p>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=fcat_tiles_all' ), 'fcat_tiles_all' ) ),
				esc_html__( 'Prepare all photos now', 'frucomedia-catalogo-moderno' ),
				esc_html__( 'They are made in the background a few at a time; reload this page in a few minutes to see the progress.', 'frucomedia-catalogo-moderno' )
			);
		}
	}

	public static function queue_all() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'frucomedia-catalogo-moderno' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'fcat_tiles_all' );
		foreach ( self::catalog_attachments() as $id ) {
			$m = get_post_meta( $id, self::META, true );
			if ( ! is_array( $m ) || (int) ( $m['v'] ?? 0 ) !== self::ALGO || ( $m['sig'] ?? '' ) !== self::signature( $id ) || ! self::file_ok( $m ) ) {
				delete_post_meta( $id, self::META );
				self::queue( $id );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=fcat-catalogo-moderno' ) );
		exit;
	}
}
