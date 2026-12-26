<?php
/**
 * Global Shop Discount for WooCommerce - Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Global_Shop_Discount\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Global_Shop_Discount_Settings' ) ) :

	/**
	 * Alg_WC_Global_Shop_Discount_Settings class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Global_Shop_Discount_Settings extends WC_Settings_Page {

		/**
		 * Number of the added groups.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var int
		 */
		protected $added_groups = 0;

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id    = 'alg_wc_global_shop_discount';
			$this->label = __( 'Global Shop Discount', 'global-shop-discount-for-woocommerce' );

			parent::__construct();

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-global-shop-discount-settings-section.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-global-shop-discount-settings-general.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-global-shop-discount-settings-group.php';
			$this->add_groups();
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-global-shop-discount-settings-tools.php';

			// Style and script.
			add_action( 'admin_enqueue_scripts', array( $this, 'style' ) );

			// Header.
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

			// Output.
			add_action( 'woocommerce_admin_field_alg_wc_gsd_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_gsd_card_end', array( $this, 'output_card_end' ) );
			add_action( 'woocommerce_admin_field_alg_wc_gsd_pro_row', array( $this, 'output_pro_row' ) );
			add_action( 'woocommerce_admin_field_alg_wc_gsd_pro_card', array( $this, 'output_pro_card' ) );
		}

		/**
		 * Add groups.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function add_groups() {
			$total_groups = alg_wc_global_shop_discount()->core->get_total_groups();
			while ( $this->added_groups < $total_groups ) {
				new Alg_WC_Global_Shop_Discount_Settings_Group( ++$this->added_groups );
			}
		}

		/**
		 * Style and script.
		 *
		 * @version 3.0.0
		 * @since   1.9.4
		 *
		 * @param string $hook The current admin page.
		 */
		public function style( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
				return;
			}

			$file = '/assets/css/admin' . ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' ) . '.css';
			wp_enqueue_style(
				'alg-wc-global-shop-discount-admin',
				alg_wc_global_shop_discount()->plugin_url() . $file,
				array(),
				alg_wc_global_shop_discount()->version . '.' . filemtime( alg_wc_global_shop_discount()->plugin_path() . $file ) // Caches must not serve an older file.
			);

			// On small screens: scroll the open tab into view.
			wp_register_script( 'alg-wc-global-shop-discount-admin', false, array(), alg_wc_global_shop_discount()->version, true );
			wp_enqueue_script( 'alg-wc-global-shop-discount-admin' );
			wp_add_inline_script(
				'alg-wc-global-shop-discount-admin',
				"document.querySelectorAll( '.alg-wc-gsd-header nav' ).forEach( function ( nav ) {
					var current = nav.querySelector( '.current' );
					if ( current && nav.scrollWidth > nav.clientWidth ) {
						var a = nav.getBoundingClientRect(), b = current.getBoundingClientRect();
						nav.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
					}
				} );"
			);
		}

		/**
		 * Is it the plugin's settings tab?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_plugin_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			return (
				isset( $_GET['page'], $_GET['tab'] ) &&
				'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
				$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Output the bar at the top of the settings: logo, name, version, links and sections.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_header() {
			if ( ! $this->is_plugin_tab() ) {
				return;
			}
			global $current_section;

			$this->remove_library_title();

			$sections = $this->get_sections();
			if ( isset( $sections['tools'] ) ) {
				// Groups that were added just now come after it.
				$tools = $sections['tools'];
				unset( $sections['tools'] );
				$sections['tools'] = $tools;
			}
			$has_tabs = ( count( $sections ) > 1 );
			$groups   = $this->get_section_groups( $sections );
			$current  = array();
			foreach ( $groups as $group ) {
				if ( isset( $group['sections'][ (string) $current_section ] ) ) {
					$current = $group;
				}
			}
			?>
			<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="alg-wc-gsd-header wpfam-woocommerce-layout__header<?php echo ( $has_tabs ? ' has-tabs' : '' ); ?>">
				<div class="alg-wc-gsd-header__top">
					<img src="<?php echo esc_url( alg_wc_global_shop_discount()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-gsd-header__name">
						<h1><?php esc_html_e( 'Sitewide Discount for WooCommerce', 'global-shop-discount-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'global-shop-discount-for-woocommerce' ), alg_wc_global_shop_discount()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-gsd-header__links">
						<a href="https://wpfactory.com/docs/sitewide-discount/" target="_blank"><?php esc_html_e( 'Documentation', 'global-shop-discount-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'global-shop-discount-for-woocommerce' ); ?></a>
					</div>
				</div>
				<?php if ( $has_tabs ) : ?>
					<nav class="alg-wc-gsd-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'global-shop-discount-for-woocommerce' ); ?>">
						<?php foreach ( $groups as $group ) : ?>
							<a href="<?php echo esc_url( $this->get_section_url( key( $group['sections'] ) ) ); ?>"<?php echo ( $group === $current ? ' class="current" aria-current="' . ( count( $group['sections'] ) > 1 ? 'true' : 'page' ) . '"' : '' ); ?>><?php echo esc_html( $group['title'] ); ?></a>
						<?php endforeach; ?>
					</nav>
					<?php if ( $current && count( $current['sections'] ) > 1 ) : ?>
						<nav class="alg-wc-gsd-header__subtabs" aria-label="<?php echo esc_attr( $current['title'] ); ?>">
							<?php foreach ( $current['sections'] as $id => $label ) : ?>
								<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>"<?php echo ( (string) $id === (string) $current_section ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get URL of a settings section.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $id Section ID.
		 *
		 * @return string
		 */
		public function get_section_url( $id ) {
			return admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) );
		}

		/**
		 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output sections.
		 *
		 * The sections are tabs in the header.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @see Alg_WC_Global_Shop_Discount_Settings::output_header()
		 */
		public function output_sections() {}

		/**
		 * Output.
		 *
		 * Each settings section is printed as a card. The settings themselves are not changed.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output() {
			$fields = array();
			foreach ( $this->get_settings() as $field ) {
				if ( 'title' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_gsd_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_gsd_card_end' );
				}
			}

			// Pro version.
			$pro_box = apply_filters( 'alg_wc_global_shop_discount_pro_box', $this->get_pro_box_html() );
			if ( '' !== $pro_box ) {
				$fields = $this->add_pro_fields( $fields );
			}

			echo '<div class="alg-wc-gsd' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-gsd-main">';
			WC_Admin_Settings::output_fields( $fields );
			echo '</div></div>';
		}

		/**
		 * Output card start.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_card_start() {
			echo '<div class="alg-wc-gsd-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Get URL of the Pro version.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/global-shop-discount-for-woocommerce/';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Sale banner for the whole shop, with your text, image and colors', 'global-shop-discount-for-woocommerce' ),
				__( 'Sale badge with the percentage, like -20%, or your own text', 'global-shop-discount-for-woocommerce' ),
				__( 'Sale message on the product page and in the shop', 'global-shop-discount-for-woocommerce' ),
				__( 'Countdown to the end of the sale', 'global-shop-discount-for-woocommerce' ),
				__( 'Price endings, like .99 or .95', 'global-shop-discount-for-woocommerce' ),
				__( 'Limits: a lowest price, and only products above or below a price', 'global-shop-discount-for-woocommerce' ),
				__( 'Coupons: choose if they work on discounted products', 'global-shop-discount-for-woocommerce' ),
			);
			return '<div class="alg-wc-gsd-card alg-wc-gsd-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'global-shop-discount-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'global-shop-discount-for-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * Output a row that is only in the Pro version.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_row( $field ) {
			?>
			<tr>
				<th scope="row" class="titledesc">
					<?php echo esc_html( $field['title'] ); ?>
					<a class="alg-wc-gsd-pro-badge" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Pro', 'global-shop-discount-for-woocommerce' ); ?></a>
				</th>
				<td class="forminp">
					<select disabled aria-label="<?php echo esc_attr( $field['title'] ); ?>"><option><?php esc_html_e( 'None', 'global-shop-discount-for-woocommerce' ); ?></option></select>
					<p class="description"><?php echo esc_html( $field['desc'] ); ?></p>
				</td>
			</tr>
			<?php
		}

		/**
		 * Output a card that is only in the Pro version.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_card( $field ) {
			?>
			<div class="alg-wc-gsd-card is-pro">
				<div class="alg-wc-gsd-pro-head">
					<div>
						<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-gsd-pro-badge"><?php esc_html_e( 'Pro', 'global-shop-discount-for-woocommerce' ); ?></span></h2>
						<?php if ( '' !== $field['desc'] ) : ?>
							<p><?php echo esc_html( $field['desc'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'global-shop-discount-for-woocommerce' ); ?></a>
				</div>
				<?php if ( ! empty( $field['rows'] ) ) : ?>
					<table class="form-table">
						<?php foreach ( $field['rows'] as $title => $desc ) : ?>
							<tr>
								<th scope="row" class="titledesc"><?php echo esc_html( $title ); ?></th>
								<td class="forminp forminp-checkbox"><label><input type="checkbox" disabled> <?php echo esc_html( $desc ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get section groups: the tabs in the header.
		 *
		 * Discount groups are tabs of their own. When there are many, they are in the second row.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $sections Sections.
		 *
		 * @return array
		 */
		public function get_section_groups( $sections ) {
			$is_second_row = ( count( $sections ) > 7 );
			$groups        = array();
			foreach ( $sections as $id => $label ) {
				$is_group = ( $is_second_row && 0 === strpos( $id, 'group_' ) );
				$key      = ( $is_group ? 'groups' : 'section_' . $id );
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'title'    => ( $is_group ? __( 'Discount Groups', 'global-shop-discount-for-woocommerce' ) : $label ),
						'sections' => array(),
					);
				}
				$groups[ $key ]['sections'][ $id ] = $label;
			}
			return $groups;
		}

		/**
		 * Add fields that show what is in the Pro version. They are disabled and never saved.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $fields Fields.
		 *
		 * @return array
		 */
		public function add_pro_fields( $fields ) {
			$result = array();
			foreach ( $fields as $field ) {
				$id = ( isset( $field['id'] ) ? $field['id'] : '' );
				if ( 'title' === $field['type'] && 0 === strpos( $id, 'alg_wc_global_shop_discount_products_options_' ) ) {
					$card_start = array_pop( $result );
					$result[]   = array(
						'type'  => 'alg_wc_gsd_pro_card',
						'title' => __( 'Sale Badge and Message', 'global-shop-discount-for-woocommerce' ),
						'desc'  => __( 'Tell customers about the discount. For example: "Black Friday: 20% off until Monday".', 'global-shop-discount-for-woocommerce' ),
						'rows'  => array(
							__( 'Sale badge', 'global-shop-discount-for-woocommerce' ) => __( 'The percentage, like -20%, or your own text.', 'global-shop-discount-for-woocommerce' ),
							__( 'Message', 'global-shop-discount-for-woocommerce' )    => __( 'On the product page and in the shop, with the end date.', 'global-shop-discount-for-woocommerce' ),
							__( 'Countdown', 'global-shop-discount-for-woocommerce' )  => __( 'The time left until the sale ends.', 'global-shop-discount-for-woocommerce' ),
						),
					);
					$result[]   = array(
						'type'  => 'alg_wc_gsd_pro_card',
						'title' => __( 'Price Limits', 'global-shop-discount-for-woocommerce' ),
						'desc'  => '',
						'rows'  => array(
							__( 'Regular price from and to', 'global-shop-discount-for-woocommerce' ) => __( 'Discount only products above or below a price.', 'global-shop-discount-for-woocommerce' ),
							__( 'Lowest price', 'global-shop-discount-for-woocommerce' )              => __( 'The discount never goes under this price.', 'global-shop-discount-for-woocommerce' ),
						),
					);
					$result[]   = $card_start;
				}
				if ( 'title' === $field['type'] && 'alg_wc_global_shop_discount_advanced_options' === $id ) {
					$card_start = array_pop( $result );
					$result[]   = array(
						'type'  => 'alg_wc_gsd_pro_card',
						'title' => __( 'Sale Banner', 'global-shop-discount-for-woocommerce' ),
						'desc'  => __( 'A banner on all pages that shows and hides together with the discount. With a live preview, no code needed.', 'global-shop-discount-for-woocommerce' ),
						'rows'  => array(
							__( 'Text and button', 'global-shop-discount-for-woocommerce' ) => __( 'With the discount, the end date and a countdown.', 'global-shop-discount-for-woocommerce' ),
							__( 'Image and colors', 'global-shop-discount-for-woocommerce' ) => __( 'Your own image, or ready-made colors.', 'global-shop-discount-for-woocommerce' ),
							__( 'Create with AI', 'global-shop-discount-for-woocommerce' ) => __( 'Describe your banner in one sentence. Uses AI credits.', 'global-shop-discount-for-woocommerce' ),
							__( 'HTML and CSS', 'global-shop-discount-for-woocommerce' ) => __( 'For full control.', 'global-shop-discount-for-woocommerce' ),
						),
					);
					$result[]   = $card_start;
				}
				$result[] = $field;
				if ( 0 === strpos( $id, 'alg_wc_global_shop_discount_round_func[' ) ) {
					$result[] = array(
						'type'  => 'alg_wc_gsd_pro_row',
						'title' => __( 'Price ending', 'global-shop-discount-for-woocommerce' ),
						'desc'  => __( 'Discounted prices end with .99, .95 or .90.', 'global-shop-discount-for-woocommerce' ),
					);
				}
				if ( 'alg_wc_global_shop_discount_subcategories' === $id ) {
					$result[] = array(
						'type'  => 'alg_wc_gsd_pro_row',
						'title' => __( 'Coupons on discounted products', 'global-shop-discount-for-woocommerce' ),
						'desc'  => __( 'Never allow them, or always allow them.', 'global-shop-discount-for-woocommerce' ),
					);
				}
			}
			return $result;
		}

		/**
		 * Get settings.
		 *
		 * @version 1.9.0
		 * @since   1.0.0
		 */
		public function get_settings() {
			global $current_section;
			return array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				(
					'tools' === $current_section ?
					array() :
					array(
						array(
							'title' => __( 'Reset Settings', 'global-shop-discount-for-woocommerce' ),
							'type'  => 'title',
							'id'    => $this->id . '_' . $current_section . '_reset_options',
						),
						array(
							'title'    => __( 'Reset section settings', 'global-shop-discount-for-woocommerce' ),
							'desc'     => '<strong>' . __( 'Reset', 'global-shop-discount-for-woocommerce' ) . '</strong>',
							'desc_tip' => __( 'Check the box and save changes to reset.', 'global-shop-discount-for-woocommerce' ),
							'id'       => $this->id . '_' . $current_section . '_reset',
							'default'  => 'no',
							'type'     => 'checkbox',
						),
						array(
							'type' => 'sectionend',
							'id'   => $this->id . '_' . $current_section . '_reset_options',
						),
					)
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 1.1.0
		 * @since   1.0.0
		 *
		 * @todo (dev) Add notice.
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['default'] ) && isset( $value['id'] ) ) {
						$id   = explode( '[', $value['id'] );
						$id_a = $id[0];
						if ( $id_a === $value['id'] ) {
							delete_option( $value['id'] );
						} else {
							$id_i                = explode( ']', $id[1] );
							$id_i                = $id_i[0];
							$prev_value          = get_option( $id_a, array() );
							$prev_value[ $id_i ] = $value['default'];
							update_option( $id_a, $prev_value );
						}
					}
				}
			}
		}

		/**
		 * Save settings.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function save() {
			parent::save();

			$this->maybe_reset_settings();

			do_action( 'alg_wc_global_shop_discount_settings_saved' );

			// For the "Total groups" option.
			$this->add_groups();
		}
	}

endif;

return new Alg_WC_Global_Shop_Discount_Settings();
