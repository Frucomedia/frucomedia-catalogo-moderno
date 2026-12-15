<?php
/**
 * Ajustes del plugin (WooCommerce → Catálogo moderno).
 */

defined( 'ABSPATH' ) || exit;

class FCAT_Settings {

	const OPTION = 'fcat_settings';

	/** @var array|null */
	private static $cache = null;

	public static function defaults() {
		return array(
			'swatches'       => 0,
			'swatches_attr'  => 'pa_color',
			'swatches_stock' => 1,
			'swatches_max'   => 6,
			'swatches_align' => 'left',
			'quick_add'      => 0,
			'size_attr'      => 'pa_talla',
			'hide_loop_button' => 0,
			'layout'           => 'off',
			'title_h'          => 0,
			'filters'          => 1,
			'filter_attrs'     => array(),
			'filter_tags'      => 0,
			'filter_tags_label' => '',
			'filter_sale'      => 1,
			'tiles'            => 0,
			'product_head'     => 0,
			'megamenu'         => 'off',
			'megamenu_mobile'  => 0,
			'seo'              => 0,
			'seo_brand'        => '',
			'seo_backorder_days' => 15,
			'tones'            => '#f2ede4,#ebebe9,#f7f4ee,#ffffff',
		);
	}

	/** Colores de fondo de las fotos (4), en el orden en que se van alternando. */
	public static function tones() {
		$out = array();
		foreach ( explode( ',', (string) self::get( 'tones' ) ) as $c ) {
			$c = sanitize_hex_color( trim( $c ) );
			if ( $c ) {
				$out[] = $c;
			}
		}
		$def = explode( ',', self::defaults()['tones'] );
		for ( $i = count( $out ); $i < 4; $i++ ) {
			$out[] = $def[ $i ];
		}
		return array_slice( $out, 0, 4 );
	}

	public static function get( $key = null ) {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		if ( null === $key ) {
			return self::$cache;
		}
		return isset( self::$cache[ $key ] ) ? self::$cache[ $key ] : null;
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 61 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Modern Catalog', 'frucomedia-catalogo-moderno' ),
			__( 'Modern Catalog', 'frucomedia-catalogo-moderno' ),
			'manage_woocommerce',
			'fcat-catalogo-moderno',
			array( __CLASS__, 'render' )
		);
	}

	public static function register() {
		register_setting(
			'fcat_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/** Atributos globales de WooCommerce (taxonomías pa_*). */
	public static function attribute_taxonomies() {
		$out = array();
		foreach ( wc_get_attribute_taxonomies() as $tax ) {
			$out[ wc_attribute_taxonomy_name( $tax->attribute_name ) ] = $tax->attribute_label;
		}
		return $out;
	}

	/** Limpia lo que llega del formulario. Solo se guardan claves conocidas. */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = array();
		foreach ( array( 'swatches', 'swatches_stock', 'quick_add', 'hide_loop_button' ) as $b ) {
			$out[ $b ] = empty( $input[ $b ] ) ? 0 : 1;
		}
		$attr                 = isset( $input['swatches_attr'] ) ? (string) wp_unslash( $input['swatches_attr'] ) : 'pa_color';
		$out['swatches_attr'] = array_key_exists( $attr, self::attribute_taxonomies() ) ? $attr : 'pa_color';
		$out['swatches_max']  = isset( $input['swatches_max'] ) ? max( 1, min( 20, absint( $input['swatches_max'] ) ) ) : 6;
		$out['swatches_align'] = ( isset( $input['swatches_align'] ) && 'center' === $input['swatches_align'] ) ? 'center' : 'left';
		$size                  = isset( $input['size_attr'] ) ? (string) wp_unslash( $input['size_attr'] ) : '';
		$out['size_attr']      = array_key_exists( $size, self::attribute_taxonomies() ) ? $size : '';
		foreach ( array( 'filters', 'filter_tags', 'filter_sale', 'tiles', 'product_head', 'seo', 'megamenu_mobile' ) as $b ) {
			$out[ $b ] = empty( $input[ $b ] ) ? 0 : 1;
		}
		$mm              = isset( $input['megamenu'] ) ? (string) $input['megamenu'] : 'off';
		$out['megamenu'] = in_array( $mm, array( 'off', 'admins', 'all' ), true ) ? $mm : 'off';
		$layout        = isset( $input['layout'] ) ? (string) $input['layout'] : 'off';
		$out['layout'] = in_array( $layout, array( 'off', 'admins', 'all' ), true ) ? $layout : 'off';
		$out['title_h'] = isset( $input['title_h'] ) ? max( 0, min( 600, absint( $input['title_h'] ) ) ) : 0;
		$attrs          = isset( $input['filter_attrs'] ) && is_array( $input['filter_attrs'] ) ? array_map( 'strval', array_filter( wp_unslash( $input['filter_attrs'] ), 'is_scalar' ) ) : array();
		$out['filter_attrs']      = array_values( array_intersect( $attrs, array_keys( self::attribute_taxonomies() ) ) );
		$out['seo_brand']          = isset( $input['seo_brand'] ) ? sanitize_text_field( wp_unslash( $input['seo_brand'] ) ) : '';
		$out['seo_backorder_days'] = isset( $input['seo_backorder_days'] ) ? max( 1, min( 365, absint( $input['seo_backorder_days'] ) ) ) : 15;
		$out['filter_tags_label'] = isset( $input['filter_tags_label'] ) ? sanitize_text_field( wp_unslash( $input['filter_tags_label'] ) ) : '';
		$tones = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$c       = isset( $input['tone'][ $i ] ) ? sanitize_hex_color( (string) wp_unslash( $input['tone'][ $i ] ) ) : '';
			$tones[] = $c ? $c : explode( ',', self::defaults()['tones'] )[ $i ];
		}
		$out['tones'] = implode( ',', $tones );
		self::$cache  = null;
		return $out;
	}

	private static function checkbox( $key, $label, $help = '' ) {
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s> %4$s</label>%5$s',
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			checked( 1, (int) self::get( $key ), false ),
			esc_html( $label ),
			$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$o = self::OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Modern Catalog', 'frucomedia-catalogo-moderno' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'fcat_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Colours in the product list', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<?php self::checkbox( 'swatches', __( 'Show the available colours under each variable product in the shop and categories', 'frucomedia-catalogo-moderno' ), __( 'Each colour links to the product with that colour already chosen; on computers, hovering it shows the photo of that colour. In Elementor Loop templates use the [fcat_colores] shortcode.', 'frucomedia-catalogo-moderno' ) ); ?><br>
							<?php self::checkbox( 'swatches_stock', __( 'Only colours with stock', 'frucomedia-catalogo-moderno' ) ); ?>
							<p style="margin-top:10px">
								<label for="fcat-attr"><?php esc_html_e( 'Attribute:', 'frucomedia-catalogo-moderno' ); ?></label>
								<select id="fcat-attr" name="<?php echo esc_attr( $o ); ?>[swatches_attr]">
									<?php foreach ( self::attribute_taxonomies() as $slug => $label ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( self::get( 'swatches_attr' ), $slug ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								&nbsp; <label for="fcat-max"><?php esc_html_e( 'Maximum shown:', 'frucomedia-catalogo-moderno' ); ?></label>
								<input type="number" min="1" max="20" id="fcat-max" class="small-text" name="<?php echo esc_attr( $o ); ?>[swatches_max]" value="<?php echo esc_attr( self::get( 'swatches_max' ) ); ?>">
							</p>
							<p class="description"><?php esc_html_e( 'Uses the image or colour of each attribute term (compatible with Variation Swatches); if a term has none, its name is shown.', 'frucomedia-catalogo-moderno' ); ?></p>
							<p style="margin-top:10px">
								<label for="fcat-align"><?php esc_html_e( 'Alignment:', 'frucomedia-catalogo-moderno' ); ?></label>
								<select id="fcat-align" name="<?php echo esc_attr( $o ); ?>[swatches_align]">
									<option value="left" <?php selected( self::get( 'swatches_align' ), 'left' ); ?>><?php esc_html_e( 'Left', 'frucomedia-catalogo-moderno' ); ?></option>
									<option value="center" <?php selected( self::get( 'swatches_align' ), 'center' ); ?>><?php esc_html_e( 'Centred', 'frucomedia-catalogo-moderno' ); ?></option>
								</select>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Quick add', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<?php self::checkbox( 'quick_add', __( 'Show the sizes over the photo when hovering a product and add it to the cart with one click', 'frucomedia-catalogo-moderno' ), __( 'Only in variable products that vary by colour and size. The colour is the one hovered in the colour squares (or the first one with stock). On touch screens it opens with a "+" button on the photo.', 'frucomedia-catalogo-moderno' ) ); ?>
							<p style="margin-top:10px">
								<label for="fcat-size"><?php esc_html_e( 'Size attribute:', 'frucomedia-catalogo-moderno' ); ?></label>
								<select id="fcat-size" name="<?php echo esc_attr( $o ); ?>[size_attr]">
									<option value=""><?php esc_html_e( '— None —', 'frucomedia-catalogo-moderno' ); ?></option>
									<?php foreach ( self::attribute_taxonomies() as $slug => $label ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( self::get( 'size_attr' ), $slug ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<p style="margin-top:10px"><?php self::checkbox( 'hide_loop_button', __( 'Hide the "Select options" button of variable products in the product list', 'frucomedia-catalogo-moderno' ) ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Shop and category layout', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<label for="fcat-layout"><?php esc_html_e( 'New layout:', 'frucomedia-catalogo-moderno' ); ?></label>
							<select id="fcat-layout" name="<?php echo esc_attr( $o ); ?>[layout]">
								<option value="off" <?php selected( self::get( 'layout' ), 'off' ); ?>><?php esc_html_e( 'Off', 'frucomedia-catalogo-moderno' ); ?></option>
								<option value="admins" <?php selected( self::get( 'layout' ), 'admins' ); ?>><?php esc_html_e( 'Preview: shop managers only', 'frucomedia-catalogo-moderno' ); ?></option>
								<option value="all" <?php selected( self::get( 'layout' ), 'all' ); ?>><?php esc_html_e( 'On for everyone', 'frucomedia-catalogo-moderno' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Full-width grid with vertical photos, a bar with Filter, the categories and Sort, and the second photo of the gallery when hovering a product. The sidebar of the shop is hidden. Use the preview to check it while customers keep seeing the current shop.', 'frucomedia-catalogo-moderno' ); ?></p>
							<p style="margin-top:10px">
								<label for="fcat-title-h"><?php esc_html_e( 'Height of the page title with image (px, 0 = theme default):', 'frucomedia-catalogo-moderno' ); ?></label>
								<input type="number" min="0" max="600" id="fcat-title-h" class="small-text" name="<?php echo esc_attr( $o ); ?>[title_h]" value="<?php echo esc_attr( self::get( 'title_h' ) ); ?>">
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Filters', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<?php self::checkbox( 'filters', __( 'Show the Filter button and panel', 'frucomedia-catalogo-moderno' ), __( 'Colour and size always; tick other attributes below. Uses the WooCommerce filters, so it respects stock and the "Hide out of stock items" option.', 'frucomedia-catalogo-moderno' ) ); ?>
							<p style="margin-top:10px"><?php esc_html_e( 'Other attributes:', 'frucomedia-catalogo-moderno' ); ?>
							<?php
							$chosen = (array) self::get( 'filter_attrs' );
							foreach ( self::attribute_taxonomies() as $slug => $label ) {
								if ( in_array( $slug, array( self::get( 'swatches_attr' ), self::get( 'size_attr' ) ), true ) ) {
									continue;
								}
								printf( ' &nbsp;<label><input type="checkbox" name="%1$s[filter_attrs][]" value="%2$s" %3$s> %4$s</label>', esc_attr( $o ), esc_attr( $slug ), checked( in_array( $slug, $chosen, true ), true, false ), esc_html( $label ) );
							}
							?>
							</p>
							<p><?php self::checkbox( 'filter_tags', __( 'Filter by product tags', 'frucomedia-catalogo-moderno' ) ); ?>
							&nbsp; <label for="fcat-tags-label"><?php esc_html_e( 'Title:', 'frucomedia-catalogo-moderno' ); ?></label>
							<input type="text" id="fcat-tags-label" class="regular-text" style="width:14em" placeholder="<?php esc_attr_e( 'Collection', 'frucomedia-catalogo-moderno' ); ?>" name="<?php echo esc_attr( $o ); ?>[filter_tags_label]" value="<?php echo esc_attr( self::get( 'filter_tags_label' ) ); ?>"></p>
							<p><?php self::checkbox( 'filter_sale', __( 'Filter "On sale"', 'frucomedia-catalogo-moderno' ) ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Product page', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<?php self::checkbox( 'product_head', __( 'Product name as the only title, with the breadcrumbs inside the product', 'frucomedia-catalogo-moderno' ), __( 'Removes the theme title band ("Shop") from product pages, so the page has a single H1 with the product name, and shows the breadcrumbs above the product. Works with the Bridge theme.', 'frucomedia-catalogo-moderno' ) ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Mega menu', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<label for="fcat-mm"><?php esc_html_e( 'Full-width panel with photos:', 'frucomedia-catalogo-moderno' ); ?></label>
							<select id="fcat-mm" name="<?php echo esc_attr( $o ); ?>[megamenu]">
								<option value="off" <?php selected( self::get( 'megamenu' ), 'off' ); ?>><?php esc_html_e( 'Off', 'frucomedia-catalogo-moderno' ); ?></option>
								<option value="admins" <?php selected( self::get( 'megamenu' ), 'admins' ); ?>><?php esc_html_e( 'Preview: shop managers only', 'frucomedia-catalogo-moderno' ); ?></option>
								<option value="all" <?php selected( self::get( 'megamenu' ), 'all' ); ?>><?php esc_html_e( 'On for everyone', 'frucomedia-catalogo-moderno' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Set it up in Appearance → Menus: tick "Open as a mega menu" in a main item and choose a photo, or "Highlighted button", in its sub-items. By default the mobile menu of the theme is not changed.', 'frucomedia-catalogo-moderno' ); ?></p>
							<p style="margin-top:10px"><?php self::checkbox( 'megamenu_mobile', __( 'Also in the mobile menu (photos sliding sideways and the highlighted button)', 'frucomedia-catalogo-moderno' ) ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'SEO and product feeds', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<?php self::checkbox( 'seo', __( 'Improve the product data for Google, Merchant Center and social networks', 'frucomedia-catalogo-moderno' ), __( 'Adds the brand to the product structured data and to Google Merchant Center, removes the duplicated WooCommerce breadcrumbs when Yoast SEO is active, marks product pages as products when shared (price and availability) and gives Merchant Center an availability date for products on backorder.', 'frucomedia-catalogo-moderno' ) ); ?>
							<p style="margin-top:10px">
								<label for="fcat-seo-brand"><?php esc_html_e( 'Brand:', 'frucomedia-catalogo-moderno' ); ?></label>
								<input type="text" id="fcat-seo-brand" class="regular-text" style="width:16em" placeholder="<?php echo esc_attr( wp_strip_all_tags( get_bloginfo( 'name' ) ) ); ?>" name="<?php echo esc_attr( $o ); ?>[seo_brand]" value="<?php echo esc_attr( self::get( 'seo_brand' ) ); ?>">
							</p>
							<p>
								<label for="fcat-seo-days"><?php esc_html_e( 'Days until products on backorder are available:', 'frucomedia-catalogo-moderno' ); ?></label>
								<input type="number" min="1" max="365" id="fcat-seo-days" class="small-text" name="<?php echo esc_attr( $o ); ?>[seo_backorder_days]" value="<?php echo esc_attr( self::get( 'seo_backorder_days' ) ); ?>">
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Vertical photos with background', 'frucomedia-catalogo-moderno' ); ?></th>
						<td>
							<?php self::checkbox( 'tiles', __( 'Show the photos with a white background whole and centred, on a background colour that alternates', 'frucomedia-catalogo-moderno' ), __( 'A copy of each photo is made with the white background removed (shadows are kept); the original files are not changed. Photos with their own background (models, scenes) fill the whole box. Light garments always go on the last colour. In each product you can choose another colour or "Full photo".', 'frucomedia-catalogo-moderno' ) ); ?>
							<p style="margin-top:10px">
							<?php
							foreach ( self::tones() as $i => $c ) {
								printf( '<input type="text" class="small-text" style="width:7em" name="%1$s[tone][%2$d]" value="%3$s" aria-label="%4$s"> <span style="display:inline-block;width:18px;height:18px;vertical-align:middle;border:1px solid #ccc;background:%3$s"></span> &nbsp; ', esc_attr( $o ), (int) $i, esc_attr( $c ), esc_attr( sprintf( /* translators: %d: number */ __( 'Background colour %d', 'frucomedia-catalogo-moderno' ), $i + 1 ) ) );
							}
							?>
							</p>
							<?php if ( class_exists( 'FCAT_Tiles' ) ) { FCAT_Tiles::admin_status(); } ?>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<p class="description"><?php esc_html_e( 'If you use WP Rocket, WP Fastest Cache or another cache, clear it after saving.', 'frucomedia-catalogo-moderno' ); ?></p>
		</div>
		<?php
	}
}
