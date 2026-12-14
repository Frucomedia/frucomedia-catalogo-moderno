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
		);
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
		self::$cache          = null;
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
				</table>
				<?php submit_button(); ?>
			</form>
			<p class="description"><?php esc_html_e( 'If you use WP Rocket, WP Fastest Cache or another cache, clear it after saving.', 'frucomedia-catalogo-moderno' ); ?></p>
		</div>
		<?php
	}
}
