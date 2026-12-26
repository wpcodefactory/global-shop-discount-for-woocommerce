<?php
/**
 * Global Shop Discount for WooCommerce - General Section Settings
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Global_Shop_Discount\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Global_Shop_Discount_Settings_General' ) ) :

	/**
	 * Alg_WC_Global_Shop_Discount_Settings_General class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Global_Shop_Discount_Settings_General extends Alg_WC_Global_Shop_Discount_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id   = '';
			$this->desc = __( 'General', 'global-shop-discount-for-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get settings.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @todo (dev) `alg_wc_global_shop_discount_taxonomies`: Per group?
		 * @todo (desc) `alg_wc_global_shop_discount_taxonomies`: Better desc?
		 * @todo (desc) `alg_wc_global_shop_discount_taxonomies`: Move to the "General" subsection?
		 * @todo (desc) `alg_wc_global_shop_discount_total_groups`: Better desc?
		 */
		public function get_settings() {
			$core = alg_wc_global_shop_discount()->core;
			$core->init();

			// Groups with their status.
			$titles = get_option( 'alg_wc_global_shop_discount_admin_title', array() );
			$groups = '';
			for ( $i = 1; $i <= $core->get_total_groups(); $i++ ) {
				$groups .= '<li>' .
					'<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=alg_wc_global_shop_discount&section=group_' . $i ) ) . '">' .
						esc_html(
							isset( $titles[ $i ] ) && '' !== $titles[ $i ] ?
							$titles[ $i ] :
							sprintf(
								/* Translators: %d: Group ID. */
								__( 'Discount Group #%d', 'global-shop-discount-for-woocommerce' ),
								$i
							)
						) .
					'</a> ' .
					Alg_WC_Global_Shop_Discount_Settings_Group::get_status_html( $i ) .
				'</li>';
			}

			$plugin_settings = array(
				array(
					'title' => __( 'Global Shop Discount Options', 'global-shop-discount-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_global_shop_discount_plugin_options',
				),
				array(
					'title'    => __( 'Global Shop Discount', 'global-shop-discount-for-woocommerce' ),
					'desc'     => '<strong>' . __( 'Enable plugin', 'global-shop-discount-for-woocommerce' ) . '</strong>',
					'desc_tip' => __( 'Turns all discounts on or off. Your settings are kept.', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_plugin_enabled',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_global_shop_discount_plugin_options',
				),
			);

			$general_settings = array(
				array(
					'title' => __( 'General Options', 'global-shop-discount-for-woocommerce' ),
					'desc'  => (
						__( 'Each discount group has its own discount, dates, products and customers. Open a group to set it up:', 'global-shop-discount-for-woocommerce' ) .
						'<ul class="alg-wc-gsd-groups">' . $groups . '</ul>'
					),
					'type'  => 'title',
					'id'    => 'alg_wc_global_shop_discount_general_options',
				),
				array(
					'title'             => __( 'Total groups', 'global-shop-discount-for-woocommerce' ),
					'id'                => 'alg_wc_global_shop_discount_total_groups',
					'default'           => 1,
					'type'              => 'number',
					'desc'              => __( 'Save changes to see the new groups. A group that you remove keeps its settings.', 'global-shop-discount-for-woocommerce' ),
					'custom_attributes' => array(
						'step' => 1,
						'min'  => 1,
					),
				),
				array(
					'title'    => __( 'On-sale lists', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Shows discounted products in the on-sale lists, blocks and filters of WooCommerce.', 'global-shop-discount-for-woocommerce' ),
					'desc'     => __( 'Enable', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_on_sale_lists',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Subcategories', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'When you select a category in a group, its subcategories are selected too.', 'global-shop-discount-for-woocommerce' ),
					'desc'     => __( 'Enable', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_subcategories',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_global_shop_discount_general_options',
				),
			);

			$advanced_settings = array(
				array(
					'title' => __( 'Advanced Options', 'global-shop-discount-for-woocommerce' ),
					'type'  => 'title',
					'id'    => 'alg_wc_global_shop_discount_advanced_options',
				),
				array(
					'title'    => __( 'Apply discounts in backend', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'This will show the discounted prices in the admin area as well. E.g., in the "Products" list.', 'global-shop-discount-for-woocommerce' ),
					'desc'     => __( 'Enable', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_load_in_admin',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Stop on first matching discount group', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'A product gets the discount of the first group that matches. Turn off to add up the discounts of all matching groups.', 'global-shop-discount-for-woocommerce' ),
					'desc'     => __( 'Enable', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_stop_on_first_discount_group',
					'default'  => 'yes',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Taxonomies', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Taxonomies for the "Include/Exclude" options.', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_taxonomies',
					'default'  => array( 'product_cat', 'product_tag' ),
					'type'     => 'multiselect',
					'class'    => 'chosen_select',
					'options'  => array_combine(
						get_object_taxonomies( 'product', 'names' ),
						wp_list_pluck( get_object_taxonomies( 'product', 'objects' ), 'label' )
					),
				),
				array(
					'desc'    => __( 'Taxonomies sorting in admin settings', 'global-shop-discount-for-woocommerce' ),
					'id'      => 'alg_wc_global_shop_discount_taxonomies_orderby',
					'default' => 'name',
					'type'    => 'select',
					'class'   => 'chosen_select',
					'options' => array(
						'name'    => __( 'Name', 'global-shop-discount-for-woocommerce' ),
						'term_id' => __( 'ID', 'global-shop-discount-for-woocommerce' ),
						'parent'  => __( 'Parent', 'global-shop-discount-for-woocommerce' ),
					),
				),
				array(
					'title'    => __( 'Cache product prices', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Enable this if you have a compatibility (e.g., with a currency switcher plugin) issue, e.g., discount is applied twice.', 'global-shop-discount-for-woocommerce' ),
					'desc'     => __( 'Enable', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_cache_product_prices',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Exact sale dates', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Counts a product as on sale only while its own sale is running. Before that, the discount is taken from the regular price.', 'global-shop-discount-for-woocommerce' ),
					'desc'     => __( 'Enable', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_improved_matching',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'title'    => __( 'Original prices in the REST API', 'global-shop-discount-for-woocommerce' ),
					'desc_tip' => __( 'Systems that read products through the WooCommerce REST API get prices without the discounts.', 'global-shop-discount-for-woocommerce' ),
					'desc'     => __( 'Enable', 'global-shop-discount-for-woocommerce' ),
					'id'       => 'alg_wc_global_shop_discount_rest_original_prices',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_wc_global_shop_discount_advanced_options',
				),
			);

			return apply_filters(
				'alg_wc_global_shop_discount_general_settings',
				array_merge(
					$plugin_settings,
					$general_settings,
					$advanced_settings
				)
			);
		}
	}

endif;

return new Alg_WC_Global_Shop_Discount_Settings_General();
