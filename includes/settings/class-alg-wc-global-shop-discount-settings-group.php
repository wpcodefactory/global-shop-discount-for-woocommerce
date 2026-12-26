<?php
/**
 * Global Shop Discount for WooCommerce - Group Section Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Global_Shop_Discount\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Global_Shop_Discount_Settings_Group' ) ) :

	/**
	 * Alg_WC_Global_Shop_Discount_Settings_Group class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Global_Shop_Discount_Settings_Group extends Alg_WC_Global_Shop_Discount_Settings_Section {

		/**
		 * Group number.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var int
		 */
		public $group_nr;

		/**
		 * Constructor.
		 *
		 * @version 1.4.0
		 * @since   1.0.0
		 *
		 * @param int $id Group ID.
		 */
		public function __construct( $id ) {
			$admin_titles = get_option( 'alg_wc_global_shop_discount_admin_title', array() );
			$this->id     = 'group_' . $id;
			$this->desc   = (
				isset( $admin_titles[ $id ] ) && '' !== $admin_titles[ $id ] ?
				$admin_titles[ $id ] :
				sprintf(
					/* Translators: %d: Group ID. */
					__( 'Discount Group #%d', 'global-shop-discount-for-woocommerce' ),
					$id
				)
			);
			$this->group_nr = $id;
			parent::__construct();
		}

		/**
		 * Settings section callback.
		 *
		 * The number of groups can get lower when the settings are saved.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $sections Array of existing sections.
		 *
		 * @return array
		 */
		public function settings_section( $sections ) {
			return (
				$this->group_nr <= alg_wc_global_shop_discount()->core->get_total_groups() ?
				parent::settings_section( $sections ) :
				$sections
			);
		}

		/**
		 * Get status HTML.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $group Group number.
		 *
		 * @return string
		 */
		public static function get_status_html( $group ) {
			$status = alg_wc_global_shop_discount()->core->get_group_status( $group );
			return '<span class="alg-wc-gsd-status is-' . esc_attr( $status['type'] ) . '">' . esc_html( $status['text'] ) . '</span>';
		}

		/**
		 * Get options for a user field: the saved users only, the rest is found by the search.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $option Option name.
		 *
		 * @return array
		 */
		public function get_user_options( $option ) {
			$options = array();
			$values  = get_option( $option, array() );
			foreach ( (array) ( $values[ $this->group_nr ] ?? array() ) as $user_id ) {
				$user                = get_userdata( $user_id );
				$options[ $user_id ] = sprintf(
					/* Translators: %1$s: User name, %2$s: User ID. */
					__( '%1$s (#%2$s)', 'global-shop-discount-for-woocommerce' ),
					( $user ? $user->display_name : __( 'User', 'global-shop-discount-for-woocommerce' ) ),
					$user_id
				);
			}
			return $options;
		}

		/**
		 * Maybe convert and update option value.
		 *
		 * @version 1.5.0
		 * @since   1.0.0
		 *
		 * @param array $options Options to maybe convert and update.
		 *
		 * @todo (dev) Do this only once, e.g., in `version_updated()`?
		 */
		public function maybe_convert_and_update_option_value( $options ) {
			foreach ( $options as $option ) {
				$value = get_option( $option, array() );
				foreach ( $value as $k => &$v ) {
					if ( is_string( $v ) ) {
						$v = ( '' === $v ? array() : array_map( 'trim', explode( ',', $v ) ) );
					}
				}
				update_option( $option, $value );
			}
		}

		/**
		 * Get terms.
		 *
		 * @version 1.5.0
		 * @since   1.0.0
		 *
		 * @param string $taxonomy Taxonomy to get terms for.
		 *
		 * @see https://developer.wordpress.org/reference/functions/get_terms/
		 * @see https://developer.wordpress.org/reference/classes/wp_term_query/__construct/
		 *
		 * @todo (dev) Add `' #' . $term->term_id`?
		 */
		public function get_terms( $taxonomy ) {
			$args = array(
				'taxonomy'   => $taxonomy,
				'orderby'    => get_option( 'alg_wc_global_shop_discount_taxonomies_orderby', 'name' ),
				'hide_empty' => false,
			);

			global $wp_version;
			if ( version_compare( $wp_version, '4.5.0', '>=' ) ) {
				$terms = get_terms( $args );
			} else {
				unset( $args['taxonomy'] );
				$terms = get_terms( $taxonomy, $args ); // phpcs:ignore WordPress.WP.DeprecatedParameters.Get_termsParam2Found
			}

			$terms_options = array();
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$term_parents_list = (
						empty( $term->parent ) ?
						'' :
						' (' .
							trim(
								get_term_parents_list(
									$term->term_id,
									$taxonomy,
									array(
										'link'      => false,
										'inclusive' => false,
										'separator' => ' > ',
									)
								),
								' > '
							) .
						')'
					);

					$terms_options[ $term->term_id ] = $term->name . $term_parents_list;
				}
			}

			return $terms_options;
		}

		/**
		 * Maybe add current values.
		 *
		 * @version 1.9.0
		 * @since   1.2.1
		 *
		 * @param array  $values     Current values.
		 * @param string $option_id  Option ID.
		 * @param string $title      Optional title prefix.
		 *
		 * @todo (dev) Better title, e.g., `get_the_title()` etc.?
		 */
		public function maybe_add_current_values( $values, $option_id, $title = false ) {
			if ( is_array( $values ) ) {
				$current_values = get_option( $option_id, array() );
				if (
					! empty( $current_values[ $this->group_nr ] ) &&
					is_array( $current_values[ $this->group_nr ] )
				) {
					$_current_values = array();
					foreach ( $current_values[ $this->group_nr ] as $value ) {
						$_current_values[ $value ] = ( $title ? $title . ' #' . $value : $value );
					}
					$values = array_replace( $_current_values, $values );
				}
			}
			return $values;
		}

		/**
		 * Get product options.
		 *
		 * @version 2.2.3
		 * @since   1.5.0
		 *
		 * @param string $option Option name.
		 * @param bool   $key    Optional key for nested options. Default is false.
		 */
		public function get_product_options( $option, $key = false ) {
			$product_options = array();

			$current_products = get_option( $option, array() );
			if ( false !== $key ) {
				$current_products = ( $current_products[ $key ] ?? array() );
			}

			foreach ( $current_products as $product_id ) {
				$product = wc_get_product( $product_id );

				$product_options[ esc_attr( $product_id ) ] = (
					is_object( $product ) ?
					esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) :
					sprintf(
						/* Translators: %d: Product ID. */
						esc_html__( 'Product #%d', 'global-shop-discount-for-woocommerce' ),
						$product_id
					)
				);
			}

			return $product_options;
		}

		/**
		 * Get date format and examples description.
		 *
		 * @version 2.2.2
		 * @since   1.9.4
		 */
		public function get_date_format_and_examples_desc() {
			ob_start();
			?>
			<details class="alg-wc-global-shop-discount-details">
				<summary>
				<?php
					esc_html_e( 'Accepted date format and examples', 'global-shop-discount-for-woocommerce' );
				?>
				</summary>
				<h4>
				<?php
					esc_html_e( 'Date format', 'global-shop-discount-for-woocommerce' );
				?>
				</h4>
				<p>
				<?php
					printf(
						/* Translators: %s: Date example. */
						wp_kses_post( __( 'The option must be set as date range(s) in <code>from - to</code> format, i.e., dates must be separated by the hyphen <code>-</code> symbol, e.g.: %s', 'global-shop-discount-for-woocommerce' ) ),
						'<pre>14.02.2021 15:00 - 26.02.2021 15:00</pre>'
					);
				?>
				</p>
				<p>
				<?php
					echo wp_kses_post( __( 'You can add multiple date ranges separated by the semicolon <code>;</code> symbol, i.e., <code>from1 - to1; from2 - to2; ...</code>. The algorithm stops on the first matching date range.', 'global-shop-discount-for-woocommerce' ) );
				?>
				</p>
				<p>
				<?php
					printf(
						/* Translators: %s: Link. */
						wp_kses_post( __( 'Dates can be set in any format parsed by the PHP %s function. However, don\'t use the hyphen <code>-</code> symbol - it\'s reserved for separating <code>from</code> and <code>to</code> values.', 'global-shop-discount-for-woocommerce' ) ),
						'<a href="https://www.php.net/manual/en/function.strtotime.php" target="_blank"><code>strtotime()</code></a>'
					);
				?>
				</p>
				<h4>
				<?php
					esc_html_e( 'Examples', 'global-shop-discount-for-woocommerce' );
				?>
				</h4>
				<p>
				<?php
					printf(
						/* Translators: %s: Date example. */
						esc_html__( 'Enable discount on the exact dates: %s', 'global-shop-discount-for-woocommerce' ),
						'<pre>14.02.2021 15:00 - 26.02.2021 15:00</pre>'
					);
				?>
				</p>
				<p>
				<?php
					printf(
						/* Translators: %s: Date example. */
						esc_html__( 'Enable discount only before 3:00 PM each day: %s', 'global-shop-discount-for-woocommerce' ),
						'<pre>00:00:00 - 14:59:59</pre>'
					);
				?>
				</p>
				<p>
				<?php
					printf(
						/* Translators: %s: Date example. */
						esc_html__( 'Enable discount only before 3:00 PM each day, or before 5:00 PM on Mondays: %s', 'global-shop-discount-for-woocommerce' ),
						'<pre>00:00:00 - 14:59:59; Monday 00:00:00 - Monday 16:59:59</pre>'
					);
				?>
				</p>
				<p>
				<?php
					printf(
						/* Translators: %s: Date example. */
						esc_html__( 'Enable discount for the summer months only: %s', 'global-shop-discount-for-woocommerce' ),
						'<pre>first day of June - last day of August 23:59:59</pre>'
					);
				?>
				</p>
				<p>
				<?php
					printf(
						/* Translators: %s: Date example. */
						esc_html__( 'Enable discount for February only: %s', 'global-shop-discount-for-woocommerce' ),
						'<pre>first day of February - last day of February 23:59:59</pre>'
					);
				?>
				</p>
			</details>
			<?php
			return ob_get_clean();
		}

		/**
		 * Get settings.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @todo (dev) AJAX for terms selectors.
		 * @todo (dev) `$i = $this->group_nr;`?
		 * @todo (desc) Admin title: better desc?
		 * @todo (desc) `alg_wc_global_shop_discount_dates_incl`: Better desc and notes?
		 * @todo (feature) Add `alg_wc_global_shop_discount_dates_excl`?
		 */
		public function get_settings() {
			$i = $this->group_nr;

			alg_wc_global_shop_discount()->core->init();

			// Get user roles.
			global $wp_roles;
			$user_roles = wp_list_pluck(
				apply_filters( 'editable_roles', $wp_roles->roles ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				'name'
			);
			$user_roles = array_merge(
				array( 'guest' => __( 'Guest (not logged in)', 'global-shop-discount-for-woocommerce' ) ),
				$user_roles
			);

			// Get taxonomies.
			$all_taxonomies = array_combine(
				get_object_taxonomies( 'product', 'names' ),
				wp_list_pluck( get_object_taxonomies( 'product', 'objects' ), 'label' )
			);
			$taxonomies     = alg_wc_global_shop_discount()->core->get_taxonomies();

			// Maybe convert and update option value.
			$this->maybe_convert_and_update_option_value(
				array(
					'alg_wc_global_shop_discount_products_incl',
					'alg_wc_global_shop_discount_products_excl',
				)
			);
			$this->maybe_convert_and_update_option_value(
				array(
					'alg_wc_global_shop_discount_users_incl',
					'alg_wc_global_shop_discount_users_excl',
				)
			);
			foreach ( $taxonomies as $taxonomy ) {
				$id = alg_wc_global_shop_discount()->core->get_taxonomy_option_id( $taxonomy );
				$this->maybe_convert_and_update_option_value(
					array(
						"alg_wc_global_shop_discount_{$id}_incl",
						"alg_wc_global_shop_discount_{$id}_excl",
					)
				);
			}

			// General.
			$settings = array(
				array(
					'title' => $this->desc,
					'desc'  => ( isset( alg_wc_global_shop_discount()->core->groups['enabled'][ $i ] ) ? self::get_status_html( $i ) : '' ),
					'type'  => 'title',
					'id'    => "alg_wc_global_shop_discount_general_options_{$i}",
				),
				array(
					'title'    => __( 'Enabled', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => sprintf(
						/* Translators: %d: Group ID. */
						__( 'Turns discount group #%d on or off.', 'global-shop-discount-for-woocommerce' ),
						$i
					),
					'desc'     => '<strong>' . __( 'Enable', 'global-shop-discount-for-woocommerce' ) . '</strong>',
					'id'       => "alg_wc_global_shop_discount_enabled[{$i}]",
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Admin title (optional)', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Visible only to admin.', 'global-shop-discount-for-woocommerce' ),
					'id'       => "alg_wc_global_shop_discount_admin_title[{$i}]",
					'default'  => sprintf(
						/* Translators: %d: Group ID. */
						__( 'Discount Group #%d', 'global-shop-discount-for-woocommerce' ),
						$i
					),
					'type'     => 'text',
				),
				array(
					'title'    => __( 'Type', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Percent of the price, or a fixed amount off each product.', 'global-shop-discount-for-woocommerce' ),
					'id'       => "alg_wc_global_shop_discount_coefficient_type[{$i}]",
					'default'  => 'percent',
					'type'     => 'select',
					'class'    => 'chosen_select',
					'options'  => array(
						'percent' => __( 'Percent', 'global-shop-discount-for-woocommerce' ),
						'fixed'   => __( 'Fixed', 'global-shop-discount-for-woocommerce' ),
					),
				),
				array(
					'title'             => __( 'Value', 'global-shop-discount-for-woocommerce' ),
					'desc'              => __( 'A number below zero. For 10% off, or 10 off, enter -10.', 'global-shop-discount-for-woocommerce' ),
					'id'                => "alg_wc_global_shop_discount_coefficient[{$i}]",
					'default'           => 0,
					'type'              => 'number',
					'custom_attributes' => array(
						'max'  => 0,
						'step' => 0.0001,
					),
				),
				array(
					'title'   => __( 'Rounding', 'global-shop-discount-for-woocommerce' ),
					'id'      => "alg_wc_global_shop_discount_round_func[{$i}]",
					'default' => '',
					'type'    => 'select',
					'class'   => 'chosen_select',
					'options' => array(
						''         => __( 'No rounding', 'global-shop-discount-for-woocommerce' ),
						'decimals' => __( 'Round to the decimals of the shop', 'global-shop-discount-for-woocommerce' ),
						'round'    => __( 'Round to a whole number', 'global-shop-discount-for-woocommerce' ),
						'ceil'     => __( 'Round up to a whole number', 'global-shop-discount-for-woocommerce' ),
						'floor'    => __( 'Round down to a whole number', 'global-shop-discount-for-woocommerce' ),
					),
				),
				array(
					'title'       => __( 'Date(s)', 'global-shop-discount-for-woocommerce' ),
					'desc'        => (
						sprintf(
							/* Translators: %s: Date. */
							__( 'Time in your shop now: %s', 'global-shop-discount-for-woocommerce' ),
							'<strong>' . date_i18n( 'd.m.Y H:i', alg_wc_global_shop_discount()->core->get_current_time() ) . '</strong>'
						) .
						$this->get_date_format_and_examples_desc()
					),
					'desc_tip'    => __( 'When the discount runs. Leave empty to run it all the time.', 'global-shop-discount-for-woocommerce' ),
					'placeholder' => sprintf(
						/* Translators: %s: Example of a date range. */
						__( 'For example: %s', 'global-shop-discount-for-woocommerce' ),
						date_i18n( 'd.m.Y', alg_wc_global_shop_discount()->core->get_current_time() ) . ' 00:00 - ' . date_i18n( 'd.m.Y', alg_wc_global_shop_discount()->core->get_current_time() + WEEK_IN_SECONDS ) . ' 23:59'
					),
					'id'          => "alg_wc_global_shop_discount_dates_incl[{$i}]",
					'default'     => '',
					'type'        => 'text',
				),
				array(
					'title'    => __( 'Product scope', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Possible values: all products, only products that are already on sale, only products that are not on sale.', 'global-shop-discount-for-woocommerce' ),
					'id'       => "alg_wc_global_shop_discount_product_scope[{$i}]",
					'default'  => 'all',
					'type'     => 'select',
					'class'    => 'chosen_select',
					'options'  => array(
						'all'              => __( 'All products', 'global-shop-discount-for-woocommerce' ),
						'only_on_sale'     => __( 'Only products that are already on sale', 'global-shop-discount-for-woocommerce' ),
						'only_not_on_sale' => __( 'Only products that are not on sale', 'global-shop-discount-for-woocommerce' ),
					),
				),
				array(
					'type' => 'sectionend',
					'id'   => "alg_wc_global_shop_discount_general_options_{$i}",
				),
			);

			// Products.
			$settings = array_merge(
				$settings,
				array(
					array(
						'title' => __( 'Products', 'global-shop-discount-for-woocommerce' ),
						'type'  => 'title',
						'id'    => "alg_wc_global_shop_discount_products_options_{$i}",
					),
					array(
						'title'             => __( 'Include', 'global-shop-discount-for-woocommerce' ),
						'desc_tip'          => __( 'Set this field to apply discount to selected products only. Leave blank to apply to all products.', 'global-shop-discount-for-woocommerce' ),
						'id'                => "alg_wc_global_shop_discount_products_incl[{$i}]",
						'default'           => array(),
						'type'              => 'multiselect',
						'class'             => 'wc-product-search',
						'options'           => $this->get_product_options( 'alg_wc_global_shop_discount_products_incl', $i ),
						'custom_attributes' => array(
							'data-placeholder' => esc_attr__( 'Search for a product&hellip;', 'global-shop-discount-for-woocommerce' ),
							'data-action'      => 'woocommerce_json_search_products_and_variations',
						),
					),
					array(
						'title'             => __( 'Exclude', 'global-shop-discount-for-woocommerce' ),
						'desc_tip'          => __( 'Set this field to NOT apply discount to selected products. Leave blank to apply to all products.', 'global-shop-discount-for-woocommerce' ),
						'id'                => "alg_wc_global_shop_discount_products_excl[{$i}]",
						'default'           => array(),
						'type'              => 'multiselect',
						'class'             => 'wc-product-search',
						'options'           => $this->get_product_options( 'alg_wc_global_shop_discount_products_excl', $i ),
						'custom_attributes' => array(
							'data-placeholder' => esc_attr__( 'Search for a product&hellip;', 'global-shop-discount-for-woocommerce' ),
							'data-action'      => 'woocommerce_json_search_products_and_variations',
						),
					),
					array(
						'type' => 'sectionend',
						'id'   => "alg_wc_global_shop_discount_products_options_{$i}",
					),
				)
			);

			// Taxonomies.
			foreach ( $taxonomies as $taxonomy ) {
				$terms    = $this->get_terms( $taxonomy );
				$id       = alg_wc_global_shop_discount()->core->get_taxonomy_option_id( $taxonomy );
				$settings = array_merge(
					$settings,
					array(
						array(
							'title' => ( isset( $all_taxonomies[ $taxonomy ] ) ? $all_taxonomies[ $taxonomy ] : $taxonomy ),
							'type'  => 'title',
							'id'    => "alg_wc_global_shop_discount_{$taxonomy}_options_{$i}",
						),
						array(
							'title'             => __( 'Include', 'global-shop-discount-for-woocommerce' ),
							'desc_tip'          => __( 'Only products in the selected ones get the discount. Leave blank for all products.', 'global-shop-discount-for-woocommerce' ),
							'id'                => "alg_wc_global_shop_discount_{$id}_incl[{$i}]",
							'type'              => 'multiselect',
							'default'           => array(),
							'class'             => 'chosen_select',
							'options'           => $this->maybe_add_current_values( $terms, "alg_wc_global_shop_discount_{$id}_incl", __( 'Term', 'global-shop-discount-for-woocommerce' ) ),
							'custom_attributes' => array( 'data-placeholder' => esc_attr__( 'All', 'global-shop-discount-for-woocommerce' ) ),
						),
						array(
							'title'             => __( 'Exclude', 'global-shop-discount-for-woocommerce' ),
							'desc_tip'          => __( 'Products in the selected ones do not get the discount.', 'global-shop-discount-for-woocommerce' ),
							'id'                => "alg_wc_global_shop_discount_{$id}_excl[{$i}]",
							'type'              => 'multiselect',
							'default'           => array(),
							'class'             => 'chosen_select',
							'options'           => $this->maybe_add_current_values( $terms, "alg_wc_global_shop_discount_{$id}_excl", __( 'Term', 'global-shop-discount-for-woocommerce' ) ),
							'custom_attributes' => array( 'data-placeholder' => esc_attr__( 'None', 'global-shop-discount-for-woocommerce' ) ),
						),
						array(
							'type' => 'sectionend',
							'id'   => "alg_wc_global_shop_discount_{$taxonomy}_options_{$i}",
						),
					)
				);
			}

			// Users.
			$settings = array_merge(
				$settings,
				array(
					array(
						'title' => __( 'Users', 'global-shop-discount-for-woocommerce' ),
						'type'  => 'title',
						'id'    => "alg_wc_global_shop_discount_users_options_{$i}",
					),
					array(
						'title'             => __( 'Include', 'global-shop-discount-for-woocommerce' ),
						'desc_tip'          => __( 'Set this field to apply discount to selected users only. Leave blank to apply to all users.', 'global-shop-discount-for-woocommerce' ),
						'id'                => "alg_wc_global_shop_discount_users_incl[{$i}]",
						'type'              => 'multiselect',
						'default'           => array(),
						'class'             => 'wc-customer-search',
						'options'           => $this->get_user_options( 'alg_wc_global_shop_discount_users_incl' ),
						'custom_attributes' => array( 'data-placeholder' => esc_attr__( 'Search for a customer&hellip;', 'global-shop-discount-for-woocommerce' ) ),
					),
					array(
						'title'             => __( 'Exclude', 'global-shop-discount-for-woocommerce' ),
						'desc_tip'          => __( 'Set this field to NOT apply discount to selected users. Leave blank to apply to all users.', 'global-shop-discount-for-woocommerce' ),
						'id'                => "alg_wc_global_shop_discount_users_excl[{$i}]",
						'type'              => 'multiselect',
						'default'           => array(),
						'class'             => 'wc-customer-search',
						'options'           => $this->get_user_options( 'alg_wc_global_shop_discount_users_excl' ),
						'custom_attributes' => array( 'data-placeholder' => esc_attr__( 'Search for a customer&hellip;', 'global-shop-discount-for-woocommerce' ) ),
					),
					array(
						'type' => 'sectionend',
						'id'   => "alg_wc_global_shop_discount_users_options_{$i}",
					),
				)
			);

			// User Roles.
			$settings = array_merge(
				$settings,
				array(
					array(
						'title' => __( 'User roles', 'global-shop-discount-for-woocommerce' ),
						'type'  => 'title',
						'id'    => "alg_wc_global_shop_discount_user_roles_options_{$i}",
					),
					array(
						'title'             => __( 'Include', 'global-shop-discount-for-woocommerce' ),
						'desc_tip'          => __( 'Set this field to apply discount to selected user roles only. Leave blank to apply to all user roles.', 'global-shop-discount-for-woocommerce' ),
						'id'                => "alg_wc_global_shop_discount_user_roles_incl[{$i}]",
						'type'              => 'multiselect',
						'default'           => array(),
						'class'             => 'chosen_select',
						'options'           => $this->maybe_add_current_values( $user_roles, 'alg_wc_global_shop_discount_user_roles_incl' ),
						'custom_attributes' => array( 'data-placeholder' => esc_attr__( 'All', 'global-shop-discount-for-woocommerce' ) ),
					),
					array(
						'title'             => __( 'Exclude', 'global-shop-discount-for-woocommerce' ),
						'desc_tip'          => __( 'Set this field to NOT apply discount to selected user roles. Leave blank to apply to all user roles.', 'global-shop-discount-for-woocommerce' ),
						'id'                => "alg_wc_global_shop_discount_user_roles_excl[{$i}]",
						'type'              => 'multiselect',
						'default'           => array(),
						'class'             => 'chosen_select',
						'options'           => $this->maybe_add_current_values( $user_roles, 'alg_wc_global_shop_discount_user_roles_excl' ),
						'custom_attributes' => array( 'data-placeholder' => esc_attr__( 'None', 'global-shop-discount-for-woocommerce' ) ),
					),
					array(
						'type' => 'sectionend',
						'id'   => "alg_wc_global_shop_discount_user_roles_options_{$i}",
					),
				)
			);

			return apply_filters( 'alg_wc_global_shop_discount_group_settings', $settings, $i );
		}
	}

endif;
