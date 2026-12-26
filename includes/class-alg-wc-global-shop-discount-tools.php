<?php
/**
 * Global Shop Discount for WooCommerce - Tools Class
 *
 * @version 3.0.0
 * @since   1.9.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Global_Shop_Discount
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Global_Shop_Discount_Tools' ) ) :

	/**
	 * Alg_WC_Global_Shop_Discount_Tools class.
	 *
	 * @version 3.0.0
	 * @since   1.9.0
	 */
	class Alg_WC_Global_Shop_Discount_Tools {

		/**
		 * Constructor.
		 *
		 * @version 1.9.0
		 * @since   1.9.0
		 */
		public function __construct() {
			add_action( 'alg_wc_global_shop_discount_settings_saved', array( $this, 'run_tools' ) );
		}

		/**
		 * Run tools.
		 *
		 * @version 3.0.0
		 * @since   1.9.0
		 */
		public function run_tools() {
			// Changed settings: saved lists of discounted products are out of date.
			if ( 'yes' !== get_option( 'alg_wc_global_shop_discount_tool_delete_transients', 'no' ) ) {
				$this->delete_transients();
			}

			// Save prices in DB for all products.
			if ( 'yes' === get_option( 'alg_wc_global_shop_discount_tool_save_all_products', 'no' ) ) {
				update_option( 'alg_wc_global_shop_discount_tool_save_all_products', 'no' );

				$counter = $this->save_prices_for_all_products();

				if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
					WC_Admin_Settings::add_message(
						sprintf(
							/* Translators: %d: Number of products. */
							esc_html( _n( 'Price saved for %d product.', 'Prices saved for %d products.', $counter, 'global-shop-discount-for-woocommerce' ) ),
							$counter
						)
					);
					if ( $counter && 'yes' === get_option( 'alg_wc_global_shop_discount_plugin_enabled', 'yes' ) ) {
						WC_Admin_Settings::add_message(
							esc_html__( 'The discounts are still on, so customers now get them on top of the saved prices. To stop that, go to General and turn "Enable plugin" off.', 'global-shop-discount-for-woocommerce' )
						);
					}
				}
			}

			// Delete transients.
			if ( 'yes' === get_option( 'alg_wc_global_shop_discount_tool_delete_transients', 'no' ) ) {
				update_option( 'alg_wc_global_shop_discount_tool_delete_transients', 'no' );

				$deleted = $this->delete_transients();

				if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
					$msg = sprintf(
						/* Translators: %d: Number of transients. */
						esc_html( _n( '%d transient deleted.', '%d transients deleted.', $deleted, 'global-shop-discount-for-woocommerce' ) ),
						$deleted
					);
					WC_Admin_Settings::add_message( $msg );
				}
			}
		}

		/**
		 * Delete transients.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return int Number of deleted transients.
		 */
		public function delete_transients() {
			global $wpdb;
			$transients = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$wpdb->esc_like( '_transient_alg_wc_gsd_products_' ) . '%'
				)
			);
			$transients = array_map(
				function ( $option_name ) {
					return substr( $option_name, strlen( '_transient_' ) );
				},
				$transients
			);
			$transients = array_unique( array_merge( array( 'alg_wc_gsd_products_onsale' ), $transients ) );
			return count( array_filter( array_map( 'delete_transient', $transients ) ) );
		}

		/**
		 * Save prices for all products, and for variations of the variable products.
		 *
		 * @version 3.0.0
		 * @since   1.9.0
		 *
		 * @return int Number of products and variations with a new price.
		 */
		public function save_prices_for_all_products() {
			$counter = 0;

			$core = alg_wc_global_shop_discount()->core;

			if ( ! isset( $core->groups ) ) {
				$core->init();
			}

			wc_set_time_limit( 0 );

			$product_ids = wc_get_products(
				array(
					'limit'  => -1,
					'return' => 'ids',
				)
			);
			foreach ( $product_ids as $product_id ) {
				$product = wc_get_product( $product_id );
				if ( ! $product ) {
					continue;
				}
				if ( ! $product->is_type( 'variable' ) ) {
					$counter += $this->save_price( $product, $core );
					continue;
				}
				$saved = 0;
				foreach ( $product->get_children() as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( $variation ) {
						$saved += $this->save_price( $variation, $core );
					}
				}
				if ( $saved ) {
					WC_Product_Variable::sync( $product_id );
					$counter += $saved;
				}
			}

			return $counter;
		}

		/**
		 * Save price.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Product                       $product Product or variation.
		 * @param Alg_WC_Global_Shop_Discount_Core $core    Core.
		 *
		 * @return int 1 if saved, 0 otherwise.
		 */
		public function save_price( $product, $core ) {
			$price_raw = $core->get_product_price_raw( $product );
			$price_new = $core->add_global_shop_discount( $price_raw, $product, 'price' );
			if ( (float) $price_raw === (float) $price_new ) {
				return 0;
			}
			$product->set_sale_price( $price_new );
			$product->save();
			return 1;
		}
	}

endif;

return new Alg_WC_Global_Shop_Discount_Tools();
