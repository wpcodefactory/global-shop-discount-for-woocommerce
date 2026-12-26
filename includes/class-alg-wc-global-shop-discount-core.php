<?php
/**
 * Global Shop Discount for WooCommerce - Core Class
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Global_Shop_Discount
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Global_Shop_Discount_Core' ) ) :

	/**
	 * Alg_WC_Global_Shop_Discount_Core class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Global_Shop_Discount_Core implements JsonSerializable {

		/**
		 * Is WC version below 3.0.0.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var bool
		 */
		public $is_wc_version_below_3_0_0;

		/**
		 * Product get price filter.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var string
		 */
		public $product_get_price_filter;

		/**
		 * Product get sale price filter.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var string
		 */
		public $product_get_sale_price_filter;

		/**
		 * Product get regular price filter.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var string
		 */
		public $product_get_regular_price_filter;

		/**
		 * Groups.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var array
		 */
		public $groups;

		/**
		 * Do stop on first discount group.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var bool
		 */
		public $do_stop_on_first_discount_group;

		/**
		 * Shortcodes.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var Alg_WC_Global_Shop_Discount_Shortcodes
		 */
		public $shortcodes;

		/**
		 * Global Shop Discount products.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var array
		 */
		public $gsd_products;

		/**
		 * Product prices.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var array
		 */
		public $product_prices;

		/**
		 * Current time.
		 *
		 * @version 2.0.0
		 * @since   1.7.0
		 *
		 * @var int
		 */
		public $current_time;

		/**
		 * Total groups.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var int
		 */
		public $total_groups = 0;

		/**
		 * Use improved matching.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var bool
		 */
		public $do_improved_matching = false;

		/**
		 * Number of times the discounts are suspended.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var int
		 */
		protected $suspended = 0;

		/**
		 * Groups that are active for the current visitor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var array
		 */
		protected $active_groups = array();

		/**
		 * Terms with their subcategories.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @var array
		 */
		protected $term_children = array();

		/**
		 * Constructor.
		 *
		 * @version 2.3.1
		 * @since   1.0.0
		 *
		 * @todo (feature) Fee instead of discount.
		 * @todo (feature) Regular price coefficient (`$this->product_get_regular_price_filter, 'woocommerce_variation_prices_regular_price', 'woocommerce_product_variation_get_regular_price'`).
		 * @todo (feature) "Direct price".
		 * @todo (feature) Admin "Products" list: filtering by "on sale": `restrict_manage_posts` + `pre_get_posts`.
		 */
		public function __construct() {
			// Core.
			if ( 'yes' === get_option( 'alg_wc_global_shop_discount_plugin_enabled', 'yes' ) ) {
				if (
					$this->is_frontend() ||
					'yes' === get_option( 'alg_wc_global_shop_discount_load_in_admin', 'no' )
				) {
					$this->init();

					$this->price_hooks( PHP_INT_MAX );

					$this->admin_and_api_hooks();

					$this->shortcodes = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-global-shop-discount-shortcodes.php';
				}
			}

			// Tools.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-global-shop-discount-tools.php';
		}

		/**
		 * JSON.
		 *
		 * WooCommerce can put the objects of price hooks in the cache key of variation prices. The key must not change with every request.
		 * What matters for the price is added in `get_variation_prices_hash()`.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		#[\ReturnTypeWillChange]
		public function jsonSerialize() {
			return __CLASS__;
		}

		/**
		 * Suspend discounts: all prices are the original ones until `resume()`.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function suspend() {
			++$this->suspended;
		}

		/**
		 * Resume discounts.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function resume() {
			$this->suspended = max( 0, $this->suspended - 1 );
		}

		/**
		 * Hooks for the places where WooCommerce reads prices to save or export them.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function admin_and_api_hooks() {
			// Products list: hidden "Quick edit" data.
			add_action( 'manage_product_posts_custom_column', array( $this, 'products_list_column_start' ), 0 );
			add_action( 'manage_product_posts_custom_column', array( $this, 'products_list_column_end' ), PHP_INT_MAX );

			// "Quick edit" and "Bulk edit".
			add_action( 'woocommerce_product_bulk_and_quick_edit', array( $this, 'suspend' ), 0, 0 );
			add_action( 'woocommerce_product_bulk_and_quick_edit', array( $this, 'resume' ), PHP_INT_MAX, 0 );

			// CSV export.
			if (
				wp_doing_ajax() &&
				isset( $_REQUEST['action'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'woocommerce_do_ajax_product_export' === sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			) {
				$this->suspend();
			}

			// REST API.
			if ( 'yes' === get_option( 'alg_wc_global_shop_discount_rest_original_prices', 'no' ) ) {
				add_filter( 'rest_request_before_callbacks', array( $this, 'rest_request_start' ), PHP_INT_MAX, 3 );
				add_filter( 'rest_request_after_callbacks', array( $this, 'rest_request_end' ), 0, 3 );
			}

			// On-sale lists.
			if ( 'yes' === get_option( 'alg_wc_global_shop_discount_on_sale_lists', 'no' ) ) {
				add_filter( 'pre_transient_wc_products_onsale', array( $this, 'add_to_on_sale_lists' ), PHP_INT_MAX );
			}

			// "Sale" badge.
			if ( $this->do_improved_matching ) {
				add_filter( 'woocommerce_product_is_on_sale', array( $this, 'is_on_sale' ), PHP_INT_MAX, 2 );
			}
		}

		/**
		 * Products list, "Name" column start.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $column Column.
		 */
		public function products_list_column_start( $column ) {
			if ( 'name' === $column ) {
				$this->suspend();
			}
		}

		/**
		 * Products list, "Name" column end.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $column Column.
		 */
		public function products_list_column_end( $column ) {
			if ( 'name' === $column ) {
				$this->resume();
			}
		}

		/**
		 * Is it a WooCommerce REST API request for products?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WP_REST_Request $request Request.
		 *
		 * @return bool
		 */
		public function is_products_rest_request( $request ) {
			return (bool) preg_match( '#^/wc/v\d+/products#', $request->get_route() );
		}

		/**
		 * REST API request start.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed           $response Response.
		 * @param array           $handler  Handler.
		 * @param WP_REST_Request $request  Request.
		 *
		 * @return mixed
		 */
		public function rest_request_start( $response, $handler, $request ) {
			if ( $this->is_products_rest_request( $request ) ) {
				$this->suspend();
			}
			return $response;
		}

		/**
		 * REST API request end.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed           $response Response.
		 * @param array           $handler  Handler.
		 * @param WP_REST_Request $request  Request.
		 *
		 * @return mixed
		 */
		public function rest_request_end( $response, $handler, $request ) {
			if ( $this->is_products_rest_request( $request ) ) {
				$this->resume();
			}
			return $response;
		}

		/**
		 * Add the discounted products to the WooCommerce on-sale lists.
		 *
		 * Nothing is saved: discounts depend on the visitor and on the time.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed $value Transient value.
		 *
		 * @return mixed
		 */
		public function add_to_on_sale_lists( $value ) {
			static $is_running = false;
			if ( false !== $value || $is_running || $this->suspended ) {
				return $value;
			}
			$is_running  = true;
			$product_ids = array_values( array_unique( array_merge( wc_get_product_ids_on_sale(), $this->query_discounted_product_ids() ) ) );
			$is_running  = false;
			return $product_ids;
		}

		/**
		 * Query products that have a discount for the current visitor.
		 *
		 * One light query per group, no product objects. "Only on sale" groups are left out: those products are in the on-sale lists already.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public function query_discounted_product_ids() {
			$result     = array();
			$taxonomies = $this->get_taxonomies();
			foreach ( $this->get_active_groups() as $group ) {
				if ( 'only_on_sale' === $this->groups['product_scope'][ $group ] ) {
					continue;
				}

				$args = array(
					'post_type'        => 'product',
					'post_status'      => 'publish',
					'fields'           => 'ids',
					'posts_per_page'   => -1,
					'no_found_rows'    => true,
					'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters
					'orderby'          => 'none',
					'tax_query'        => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				);

				$include = array_filter( array_map( 'intval', $this->maybe_convert_to_array( $this->groups['products_incl'][ $group ] ) ) );
				if ( ! empty( $include ) ) {
					foreach ( $include as $product_id ) {
						$include[] = (int) wp_get_post_parent_id( $product_id );
					}
					$args['post__in'] = array_values( array_unique( array_filter( $include ) ) );
				}

				$exclude = array_filter( array_map( 'intval', $this->maybe_convert_to_array( $this->groups['products_excl'][ $group ] ) ) );
				if ( ! empty( $exclude ) ) {
					$args['post__not_in'] = array_values( $exclude ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
				}

				foreach ( $taxonomies as $taxonomy ) {
					$id = $this->get_taxonomy_option_id( $taxonomy );
					foreach ( array(
						'incl' => 'IN',
						'excl' => 'NOT IN',
					) as $key => $operator ) {
						if ( ! empty( $this->groups[ "{$id}_{$key}" ][ $group ] ) ) {
							$args['tax_query'][] = array(
								'taxonomy'         => $taxonomy,
								'terms'            => $this->get_term_ids( $this->groups[ "{$id}_{$key}" ][ $group ], $taxonomy ),
								'operator'         => $operator,
								'include_children' => false,
							);
						}
					}
				}

				$query  = new WP_Query( $args );
				$result = array_merge(
					$result,
					apply_filters( 'alg_wc_global_shop_discount_group_product_ids', array_map( 'intval', $query->posts ), $group, $this )
				);
			}
			if ( empty( $result ) ) {
				return $result;
			}

			// Products without a price are never on sale.
			global $wpdb;
			$with_price = array_map( 'intval', $wpdb->get_col( "SELECT product_id FROM {$wpdb->wc_product_meta_lookup} WHERE max_price > 0" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return array_values( array_intersect( array_unique( $result ), $with_price ) );
		}

		/**
		 * Is on sale: a product with a planned sale that has not started yet still gets the "Sale" badge for the discount.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param bool       $is_on_sale Is on sale.
		 * @param WC_Product $product    Product.
		 *
		 * @return bool
		 */
		public function is_on_sale( $is_on_sale, $product ) {
			if ( $is_on_sale || $this->suspended || $product->is_type( array( 'variable', 'grouped' ) ) ) {
				return $is_on_sale;
			}
			if ( '' === (string) $product->get_sale_price( 'edit' ) || $this->is_sale_running( $product ) ) {
				return $is_on_sale; // Not a planned sale.
			}
			return ( (float) $product->get_price() < (float) $product->get_regular_price() );
		}

		/**
		 * Is the own sale of the product running now?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Product $product Product.
		 *
		 * @return bool
		 */
		public function is_sale_running( $product ) {
			$from = $product->get_date_on_sale_from( 'edit' );
			$to   = $product->get_date_on_sale_to( 'edit' );
			return (
				'' !== (string) $this->get_product_price_raw( $product, 'sale' ) &&
				( ! $from || $from->getTimestamp() <= time() ) &&
				( ! $to || $to->getTimestamp() >= time() )
			);
		}

		/**
		 * Get product discount groups.
		 *
		 * @version 1.9.2
		 * @since   1.9.2
		 *
		 * @param WC_Product $product The product object.
		 *
		 * @return array The discount groups for the product.
		 */
		public function get_product_discount_groups( $product ) {
			return $this->add_global_shop_discount(
				$this->get_product_price_raw( $product ),
				$product,
				'price',
				'get_groups'
			);
		}

		/**
		 * Is Global Shop Discount product.
		 *
		 * @version 3.0.0
		 * @since   1.9.0
		 *
		 * @param WC_Product $product The product object.
		 *
		 * @return bool
		 */
		public function is_gsd_product( $product ) {
			$price_raw = $this->get_product_price_raw( $product );
			$price_new = $this->add_global_shop_discount( $price_raw, $product, 'price' );
			return ( (float) $price_raw !== (float) $price_new );
		}

		/**
		 * Get product price raw.
		 *
		 * @version 2.3.1
		 * @since   1.9.0
		 *
		 * @param WC_Product $product The product object.
		 * @param string     $type    The price type ('', 'sale', 'regular').
		 *
		 * @return float The raw product price.
		 */
		public function get_product_price_raw( $product, $type = '' ) {
			$this->suspend();

			switch ( $type ) {
				case 'sale':
					$price = $product->get_sale_price();
					break;

				case 'regular':
					$price = $product->get_regular_price();
					break;

				default:
					$price = $product->get_price();
			}

			$this->resume();

			return $price;
		}

		/**
		 * Get Global Shop Discount product IDs.
		 *
		 * @version 1.9.0
		 * @since   1.6.0
		 *
		 * @param array $product_query_args The product query arguments.
		 * @param bool  $incl_on_sale       Whether to include on-sale products.
		 * @param bool  $use_transient      Whether to use transient for caching.
		 *
		 * @return array The IDs of the Global Shop Discount products.
		 *
		 * @todo (dev) Modify `wc_product_meta_lookup` instead?
		 * @todo (dev) Args: `$transient_expiration = DAY_IN_SECONDS`.
		 */
		public function get_gsd_product_ids( $product_query_args = array( 'limit' => -1 ), $incl_on_sale = true, $use_transient = false ) {
			if ( ! isset( $this->groups ) ) {
				$this->init();
			}

			$md5 = md5(
				serialize( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
					array_merge(
						$product_query_args,
						array(
							'alg_wc_gsd_incl_on_sale' => $incl_on_sale,
							'alg_wc_gsd_groups'       => $this->get_active_groups_settings(),
						)
					)
				)
			);

			if ( ! isset( $this->gsd_products[ $md5 ] ) ) {
				$transient = false;

				if ( $use_transient ) {
					$transient = get_transient( 'alg_wc_gsd_products_' . $md5 );
				}

				if ( false === $transient ) {
					$this->gsd_products[ $md5 ] = array();

					$all_products = wc_get_products( $product_query_args );

					foreach ( $all_products as $product ) {
						if (
							( $incl_on_sale && $product->is_on_sale() ) ||
							$this->is_gsd_product( $product )
						) {
							$this->gsd_products[ $md5 ][] = $product->get_id();
						}
					}

					if ( $use_transient ) {
						set_transient(
							'alg_wc_gsd_products_' . $md5,
							$this->gsd_products[ $md5 ],
							DAY_IN_SECONDS
						);
					}
				} else {
					$this->gsd_products[ $md5 ] = $transient;
				}
			}

			return $this->gsd_products[ $md5 ];
		}

		/**
		 * Initialize the plugin.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 */
		public function init() {
			// WC version and price filters.
			$this->is_wc_version_below_3_0_0        = version_compare( get_option( 'woocommerce_version', null ), '3.0.0', '<' );
			$this->product_get_price_filter         = ( $this->is_wc_version_below_3_0_0 ? 'woocommerce_get_price' : 'woocommerce_product_get_price' );
			$this->product_get_sale_price_filter    = ( $this->is_wc_version_below_3_0_0 ? 'woocommerce_get_sale_price' : 'woocommerce_product_get_sale_price' );
			$this->product_get_regular_price_filter = ( $this->is_wc_version_below_3_0_0 ? 'woocommerce_get_regular_price' : 'woocommerce_product_get_regular_price' );

			// Groups.
			$this->total_groups  = $this->get_total_groups();
			$this->active_groups = array();
			$group_options       = array(
				'enabled'          => 'yes',
				'coefficient_type' => 'percent',
				'coefficient'      => 0,
				'round_func'       => '',
				'dates_incl'       => '',
				'product_scope'    => 'all',
				'products_incl'    => array(),
				'products_excl'    => array(),
				'users_incl'       => array(),
				'users_excl'       => array(),
				'user_roles_incl'  => array(),
				'user_roles_excl'  => array(),
			);
			foreach ( $this->get_taxonomies() as $taxonomy ) {
				$id                            = $this->get_taxonomy_option_id( $taxonomy );
				$group_options[ "{$id}_incl" ] = array();
				$group_options[ "{$id}_excl" ] = array();
			}
			$group_options = apply_filters( 'alg_wc_global_shop_discount_group_options', $group_options );
			$this->groups  = array();
			foreach ( $group_options as $option => $default ) {
				$values = get_option( 'alg_wc_global_shop_discount_' . $option, array() );
				for ( $i = 1; $i <= $this->total_groups; $i++ ) {
					$this->groups[ $option ][ $i ] = ( is_array( $values ) && isset( $values[ $i ] ) ? $values[ $i ] : $default );
				}
			}

			// Options.
			$this->do_stop_on_first_discount_group = ( 'yes' === get_option( 'alg_wc_global_shop_discount_stop_on_first_discount_group', 'yes' ) );
			$this->do_improved_matching            = ( 'yes' === get_option( 'alg_wc_global_shop_discount_improved_matching', 'no' ) );
		}

		/**
		 * Get total groups.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return int
		 */
		public function get_total_groups() {
			$total_groups = get_option( 'alg_wc_global_shop_discount_total_groups', 1 );
			return ( is_numeric( $total_groups ) ? max( 0, (int) $total_groups ) : 1 );
		}

		/**
		 * Get group status, for the settings.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $group The group number.
		 *
		 * @return array `type`: running, waiting, warning or off. `text`: Text.
		 */
		public function get_group_status( $group ) {
			$status = function ( $type, $text ) {
				return array(
					'type' => $type,
					'text' => $text,
				);
			};

			if ( 'yes' !== get_option( 'alg_wc_global_shop_discount_plugin_enabled', 'yes' ) ) {
				return $status( 'off', __( 'Off: the plugin is turned off in General.', 'global-shop-discount-for-woocommerce' ) );
			}
			if ( 'yes' !== $this->groups['enabled'][ $group ] ) {
				return $status( 'off', __( 'Off', 'global-shop-discount-for-woocommerce' ) );
			}
			if ( empty( $this->groups['coefficient'][ $group ] ) ) {
				return $status( 'warning', __( 'No discount yet: the value is 0.', 'global-shop-discount-for-woocommerce' ) );
			}
			$dates = $this->groups['dates_incl'][ $group ];
			if ( '' === $dates ) {
				return $status( 'running', __( 'Running now', 'global-shop-discount-for-woocommerce' ) );
			}

			$format = function ( $timestamp ) {
				return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
			};

			$ranges    = $this->get_date_ranges( $dates );
			$starts    = array();
			$is_repeat = false;
			foreach ( $ranges as $range ) {
				if ( '' === $range['text'] && count( $ranges ) > 1 ) {
					continue; // For example, a semicolon at the end.
				}
				if ( ! is_int( $range['start'] ) || ! is_int( $range['end'] ) ) {
					return $status(
						'warning',
						sprintf(
							/* Translators: %s: Date range, as typed by the user. */
							__( 'Check the dates: "%s" is not a date range.', 'global-shop-discount-for-woocommerce' ),
							$range['text']
						)
					);
				}
				if ( $range['end'] < $range['start'] && $range['end'] === $this->get_date_in_a_year( $range['text'] ) ) {
					return $status(
						'warning',
						sprintf(
							/* Translators: %s: Date range, as typed by the user. */
							__( 'Check the dates: "%s" ends before it starts.', 'global-shop-discount-for-woocommerce' ),
							$range['text']
						)
					);
				}
				if ( $range['start'] > $this->get_current_time() && $range['end'] >= $range['start'] ) {
					$starts[] = $range['start'];
				}
				if ( $range['end'] !== $this->get_date_in_a_year( $range['text'] ) ) {
					$is_repeat = true;
				}
			}

			$active = $this->get_active_date_range( $group );
			if ( $active ) {
				return $status(
					'running',
					sprintf(
						/* Translators: %s: Date and time. */
						__( 'Running now, until %s', 'global-shop-discount-for-woocommerce' ),
						$format( $active['end'] )
					)
				);
			}
			if ( ! empty( $starts ) ) {
				return $status(
					'waiting',
					sprintf(
						/* Translators: %s: Date and time. */
						__( 'Starts on %s', 'global-shop-discount-for-woocommerce' ),
						$format( min( $starts ) )
					)
				);
			}
			return (
				$is_repeat ?
				$status( 'waiting', __( 'Not running now', 'global-shop-discount-for-woocommerce' ) ) :
				$status( 'warning', __( 'Ended: all dates are in the past.', 'global-shop-discount-for-woocommerce' ) )
			);
		}

		/**
		 * Get end of a date range, as read one year from now. It is the same for exact dates, and later for dates that repeat.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $text Date range.
		 *
		 * @return int|false
		 */
		public function get_date_in_a_year( $text ) {
			$range = array_map( 'trim', explode( '-', $text ) );
			return strtotime( $range[1], strtotime( '+1 year', $this->get_current_time() ) );
		}

		/**
		 * Get taxonomies for the "Include/Exclude" options.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public function get_taxonomies() {
			$taxonomies = get_option( 'alg_wc_global_shop_discount_taxonomies', array( 'product_cat', 'product_tag' ) );
			return ( is_array( $taxonomies ) ? $taxonomies : array() );
		}

		/**
		 * Get groups that are active for the current visitor now: enabled, with a value, and right date, user and role.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public function get_active_groups() {
			$key = ( $this->is_user_dependent() ? get_current_user_id() : 0 ) . '|' . $this->get_current_time();
			if ( ! isset( $this->active_groups[ $key ] ) ) {
				$this->active_groups[ $key ] = array();
				for ( $i = 1; $i <= $this->total_groups; $i++ ) {
					if (
						'yes' === $this->groups['enabled'][ $i ] &&
						! empty( $this->groups['coefficient'][ $i ] ) &&
						$this->check_if_applicable_by_date( $i ) &&
						$this->check_if_applicable_by_user( $i ) &&
						$this->check_if_applicable_by_user_role( $i )
					) {
						$this->active_groups[ $key ][] = $i;
					}
				}
			}
			return $this->active_groups[ $key ];
		}

		/**
		 * Get settings that make the prices for the current visitor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public function get_active_groups_settings() {
			$settings = array();
			foreach ( $this->get_active_groups() as $i ) {
				foreach ( $this->groups as $option => $values ) {
					if ( ! in_array( $option, array( 'dates_incl', 'users_incl', 'users_excl', 'user_roles_incl', 'user_roles_excl' ), true ) ) {
						$settings[ $i ][ $option ] = $values[ $i ];
					}
				}
			}
			return $settings;
		}

		/**
		 * Do the prices depend on the user?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_user_dependent() {
			foreach ( array( 'users_incl', 'users_excl', 'user_roles_incl', 'user_roles_excl' ) as $option ) {
				if ( array_filter( $this->groups[ $option ] ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Do the prices depend on the visitor or on the time?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_visitor_or_time_dependent() {
			return ( $this->is_user_dependent() || ! empty( array_filter( $this->groups['dates_incl'] ) ) );
		}

		/**
		 * Checks if the current request is for the frontend.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public function is_frontend() {
			return (
				! is_admin() ||
				( defined( 'DOING_AJAX' ) && DOING_AJAX )
			);
		}

		/**
		 * Add price hooks.
		 *
		 * @version 2.3.1
		 * @since   1.0.0
		 *
		 * @param int    $priority    The priority for the hooks.
		 * @param string $action_func The function to use for adding the hooks (e.g., 'add_filter' or 'remove_filter').
		 *
		 * @todo (feature) Global *shipping* discount (`woocommerce_package_rates`?).
		 */
		public function price_hooks( $priority, $action_func = 'add_filter' ) {
			if (
				! in_array(
					$action_func,
					array( 'add_filter', 'remove_filter' ),
					true
				)
			) {
				return;
			}

			// Prices.
			$action_func( $this->product_get_price_filter, array( $this, 'change_price' ), $priority, 2 );
			$action_func( $this->product_get_sale_price_filter, array( $this, 'change_price' ), $priority, 2 );
			$action_func( $this->product_get_regular_price_filter, array( $this, 'change_price' ), $priority, 2 );

			// Variations.
			$action_func( 'woocommerce_variation_prices_price', array( $this, 'change_price' ), $priority, 2 );
			$action_func( 'woocommerce_variation_prices_regular_price', array( $this, 'change_price' ), $priority, 2 );
			$action_func( 'woocommerce_variation_prices_sale_price', array( $this, 'change_price' ), $priority, 2 );
			$action_func( 'woocommerce_get_variation_prices_hash', array( $this, 'get_variation_prices_hash' ), $priority );
			if ( ! $this->is_wc_version_below_3_0_0 ) {
				$action_func( 'woocommerce_product_variation_get_price', array( $this, 'change_price' ), $priority, 2 );
				$action_func( 'woocommerce_product_variation_get_regular_price', array( $this, 'change_price' ), $priority, 2 );
				$action_func( 'woocommerce_product_variation_get_sale_price', array( $this, 'change_price' ), $priority, 2 );
			}
		}

		/**
		 * Change price.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 *
		 * @param float      $price    The product price.
		 * @param WC_Product $_product The product object.
		 *
		 * @return float The modified price.
		 */
		public function change_price( $price, $_product ) {
			if ( $this->suspended ) {
				return $price;
			}

			$_current_filter = current_filter();

			if (
				in_array(
					$_current_filter,
					array(
						$this->product_get_price_filter,
						'woocommerce_variation_prices_price',
						'woocommerce_product_variation_get_price',
					),
					true
				)
			) {
				// Price.
				return $this->add_global_shop_discount( $price, $_product, 'price' );
			} elseif (
				in_array(
					$_current_filter,
					array(
						$this->product_get_sale_price_filter,
						'woocommerce_variation_prices_sale_price',
						'woocommerce_product_variation_get_sale_price',
					),
					true
				)
			) {
				// Sale price.
				return $this->add_global_shop_discount( $price, $_product, 'sale_price' );

			} else {
				// No changes.
				return $price;
			}
		}

		/**
		 * Calculate price.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param mixed      $price       The price to calculate.
		 * @param float      $coefficient The coefficient to apply.
		 * @param int        $group       The group number.
		 * @param WC_Product $product     The product object.
		 *
		 * @return float
		 */
		public function calculate_price( $price, $coefficient, $group, $product = null ) {
			$price = (float) $price;

			// Coefficient.
			$return_price = (
				'percent' === $this->groups['coefficient_type'][ $group ] ?
				( $price + $price * ( $coefficient / 100 ) ) :
				( $price + $coefficient )
			);

			// Rounding.
			$round_func = $this->groups['round_func'][ $group ];
			if ( 'decimals' === $round_func ) {
				$return_price = round( $return_price, wc_get_price_decimals() );
			} elseif (
				$round_func &&
				in_array(
					$round_func,
					array( 'round', 'ceil', 'floor' ),
					true
				)
			) {
				$return_price = $round_func( $return_price );
			}

			$return_price = ( $return_price >= 0 ? $return_price : 0 );

			return apply_filters( 'alg_wc_global_shop_discount_calculated_price', $return_price, $price, $group, $product, $this );
		}

		/**
		 * Check if applicable.
		 *
		 * @version 1.9.0
		 * @since   1.0.0
		 *
		 * @param int        $group      The group identifier.
		 * @param WC_Product $product    The product object.
		 * @param float      $price      The product price.
		 * @param string     $price_type The price type (e.g., 'price', 'regular_price').
		 *
		 * @return bool
		 */
		public function check_if_applicable( $group, $product, $price, $price_type ) {
			return (
				$this->is_enabled_for_product_group( $product, $group ) &&
				$this->check_if_applicable_by_date( $group ) &&
				$this->check_if_applicable_by_product_scope( $product, $price, $price_type, $this->groups['product_scope'][ $group ] ) &&
				$this->check_if_applicable_by_user( $group ) &&
				$this->check_if_applicable_by_user_role( $group ) &&
				apply_filters( 'alg_wc_global_shop_discount_is_applicable', true, $group, $product, $this )
			);
		}

		/**
		 * Check if enabled for product group.
		 *
		 * @version 1.9.6
		 * @since   1.0.0
		 *
		 * @param WC_Product $product The product object.
		 * @param int        $group   The group identifier.
		 *
		 * @return bool
		 */
		public function is_enabled_for_product_group( $product, $group ) {
			$args       = array(
				'include_products' => $this->groups['products_incl'][ $group ],
				'exclude_products' => $this->groups['products_excl'][ $group ],
			);
			$taxonomies = $this->get_taxonomies();
			foreach ( $taxonomies as $taxonomy ) {
				$id                      = $this->get_taxonomy_option_id( $taxonomy );
				$args[ "include_{$id}" ] = $this->groups[ "{$id}_incl" ][ $group ];
				$args[ "exclude_{$id}" ] = $this->groups[ "{$id}_excl" ][ $group ];
			}
			return $this->is_enabled_for_product( $product, $args );
		}

		/**
		 * Get taxonomy option ID.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 *
		 * @param string $taxonomy The taxonomy name.
		 *
		 * @return string The taxonomy option ID.
		 */
		public function get_taxonomy_option_id( $taxonomy ) {
			return ( 'product_cat' === $taxonomy ? 'categories' : ( 'product_tag' === $taxonomy ? 'tags' : $taxonomy ) );
		}

		/**
		 * Check if product has term.
		 *
		 * @version 1.9.6
		 * @since   1.0.0
		 *
		 * @param array  $product_ids The product IDs.
		 * @param array  $term_ids    The term IDs.
		 * @param string $taxonomy    The taxonomy name.
		 *
		 * @return bool True if the product has the term, false otherwise.
		 *
		 * @see https://developer.wordpress.org/reference/functions/has_term/
		 */
		public function product_has_term( $product_ids, $term_ids, $taxonomy ) {
			// Term IDs.
			$term_ids = $this->get_term_ids( $term_ids, $taxonomy );

			// Has term?
			foreach ( $product_ids as $product_id ) {
				if ( has_term( $term_ids, $taxonomy, $product_id ) ) {
					return true;
				}
			}

			// False.
			return false;
		}

		/**
		 * Get term IDs, with subcategories if enabled.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array|string $term_ids Term IDs.
		 * @param string       $taxonomy Taxonomy.
		 *
		 * @return array
		 */
		public function get_term_ids( $term_ids, $taxonomy ) {
			$term_ids = array_map( 'intval', $this->maybe_convert_to_array( $term_ids ) );
			if (
				'yes' !== get_option( 'alg_wc_global_shop_discount_subcategories', 'no' ) ||
				! is_taxonomy_hierarchical( $taxonomy )
			) {
				return $term_ids;
			}
			$result = $term_ids;
			foreach ( $term_ids as $term_id ) {
				if ( ! isset( $this->term_children[ $taxonomy ][ $term_id ] ) ) {
					$children                                       = get_term_children( $term_id, $taxonomy );
					$this->term_children[ $taxonomy ][ $term_id ] = ( is_array( $children ) ? $children : array() );
				}
				$result = array_merge( $result, $this->term_children[ $taxonomy ][ $term_id ] );
			}
			return array_values( array_unique( $result ) );
		}

		/**
		 * Maybe convert to array.
		 *
		 * @version 1.2.0
		 * @since   1.2.0
		 *
		 * @param mixed $value The value to maybe convert to an array.
		 *
		 * @return array The converted array.
		 *
		 * @todo (dev) Pre-calculate this?
		 */
		public function maybe_convert_to_array( $value ) {
			return (
				! is_array( $value ) ?
				array_map( 'trim', explode( ',', $value ) ) :
				$value
			);
		}

		/**
		 * Check if enabled for product.
		 *
		 * @version 1.9.6
		 * @since   1.0.0
		 *
		 * @param WC_Product $product The product object.
		 * @param array      $args    The arguments for checking if enabled.
		 *
		 * @return bool True if enabled for the product, false otherwise.
		 *
		 * @todo (feature) By product meta, e.g., `total_sales`.
		 */
		public function is_enabled_for_product( $product, $args ) {
			$product_ids = (
				$product->is_type( 'variation' ) ?
				array( $product->get_id(), $product->get_parent_id() ) :
				array( $product->get_id() )
			);

			// Products.
			if (
				(
					! empty( $args['include_products'] ) &&
					empty( array_intersect( $product_ids, $this->maybe_convert_to_array( $args['include_products'] ) ) )
				) ||
				(
					! empty( $args['exclude_products'] ) &&
					! empty( array_intersect( $product_ids, $this->maybe_convert_to_array( $args['exclude_products'] ) ) )
				)
			) {
				return false;
			}

			// Taxonomies.
			$taxonomies = $this->get_taxonomies();
			foreach ( $taxonomies as $taxonomy ) {
				$id = $this->get_taxonomy_option_id( $taxonomy );
				if (
					(
						! empty( $args[ "include_{$id}" ] ) &&
						! $this->product_has_term( $product_ids, $args[ "include_{$id}" ], $taxonomy )
					) ||
					(
						! empty( $args[ "exclude_{$id}" ] ) &&
						$this->product_has_term( $product_ids, $args[ "exclude_{$id}" ], $taxonomy )
					)
				) {
					return false;
				}
			}

			// All passed.
			return true;
		}

		/**
		 * Check if applicable by user.
		 *
		 * @version 2.3.0
		 * @since   1.5.0
		 *
		 * @param int $group The discount group.
		 *
		 * @return bool True if applicable by user, false otherwise.
		 */
		public function check_if_applicable_by_user( $group ) {
			if (
				! empty( $this->groups['users_incl'][ $group ] ) ||
				! empty( $this->groups['users_excl'][ $group ] )
			) {
				$current_user_id = get_current_user_id();
				if ( ! empty( $this->groups['users_incl'][ $group ] ) ) {
					return (
						in_array(
							$current_user_id,
							array_map(
								'intval',
								$this->maybe_convert_to_array( $this->groups['users_incl'][ $group ] )
							),
							true
						)
					);
				} elseif ( ! empty( $this->groups['users_excl'][ $group ] ) ) {
					return (
						! in_array(
							$current_user_id,
							array_map(
								'intval',
								$this->maybe_convert_to_array( $this->groups['users_excl'][ $group ] )
							),
							true
						)
					);
				}
			}
			return true;
		}

		/**
		 * Check if applicable by user role.
		 *
		 * @version 1.9.0
		 * @since   1.9.0
		 *
		 * @param int $group The discount group.
		 *
		 * @return bool True if applicable by user role, false otherwise.
		 */
		public function check_if_applicable_by_user_role( $group ) {
			if (
				! empty( $this->groups['user_roles_incl'][ $group ] ) ||
				! empty( $this->groups['user_roles_excl'][ $group ] )
			) {
				$user_roles = ( is_user_logged_in() ? (array) wp_get_current_user()->roles : array( 'guest' ) );
				if ( ! empty( $this->groups['user_roles_incl'][ $group ] ) ) {
					return (
						! empty(
							array_intersect(
								$user_roles,
								$this->groups['user_roles_incl'][ $group ]
							)
						)
					);
				} elseif ( ! empty( $this->groups['user_roles_excl'][ $group ] ) ) {
					return (
						empty(
							array_intersect(
								$user_roles,
								$this->groups['user_roles_excl'][ $group ]
							)
						)
					);
				}
			}
			return true;
		}

		/**
		 * Get current time, in the time zone of the shop.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return int
		 */
		public function get_current_time() {
			if ( ! isset( $this->current_time ) ) {
				$this->current_time = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			}
			return $this->current_time;
		}

		/**
		 * Get date ranges.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $dates Dates option value.
		 *
		 * @return array Each range: `text`, `start`, `end`. Start and end can be `false` (not a date); both are `null` if it is not a range.
		 */
		public function get_date_ranges( $dates ) {
			$result = array();
			foreach ( array_map( 'trim', explode( ';', $dates ) ) as $text ) {
				$range    = array_map( 'trim', explode( '-', $text ) );
				$is_range = ( 2 === count( $range ) );
				$result[] = array(
					'text'  => $text,
					'start' => ( $is_range ? strtotime( $range[0], $this->get_current_time() ) : null ),
					'end'   => ( $is_range ? strtotime( $range[1], $this->get_current_time() ) : null ),
				);
			}
			return $result;
		}

		/**
		 * Get the date range that is active now.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $group The group number.
		 *
		 * @return array|false
		 */
		public function get_active_date_range( $group ) {
			foreach ( $this->get_date_ranges( $this->groups['dates_incl'][ $group ] ) as $range ) {
				if (
					null !== $range['start'] &&
					$this->get_current_time() >= $range['start'] &&
					$this->get_current_time() <= $range['end']
				) {
					return $range;
				}
			}
			return false;
		}

		/**
		 * Check if applicable by date.
		 *
		 * @version 3.0.0
		 * @since   1.3.0
		 *
		 * @param int $group The group number.
		 *
		 * @return bool
		 */
		public function check_if_applicable_by_date( $group ) {
			return (
				'' === $this->groups['dates_incl'][ $group ] ||
				false !== $this->get_active_date_range( $group )
			);
		}

		/**
		 * Check if applicable by product scope.
		 *
		 * @version 1.9.0
		 * @since   1.0.0
		 *
		 * @param WC_Product $_product   The product object.
		 * @param float      $price      The product price.
		 * @param string     $price_type The type of price ('price' or 'sale_price').
		 * @param string     $scope      The product scope ('only_on_sale' or 'only_not_on_sale').
		 *
		 * @return bool True if applicable by product scope, false otherwise.
		 */
		public function check_if_applicable_by_product_scope( $_product, $price, $price_type, $scope ) {
			$return = true;
			if ( 'all' === $scope ) {
				return $return;
			}
			if ( $this->do_improved_matching ) {
				return ( ( 'only_on_sale' === $scope ) === $this->is_sale_running( $_product ) );
			}
			if ( 'sale_price' === $price_type ) {
				if ( empty( $price ) ) {
					// The product is currently not on sale.
					if ( 'only_on_sale' === $scope ) {
						$return = false;
					}
				} else { // phpcs:ignore Universal.ControlStructures.DisallowLonelyIf.Found
					// The product is currently on sale.
					if ( 'only_not_on_sale' === $scope ) {
						$return = false;
					}
				}
			} else { // 'price'
				$sale_price = $this->get_product_price_raw( $_product, 'sale' );
				if (
					'only_on_sale' === $scope &&
					empty( $sale_price )
				) {
					$return = false;
				} elseif (
					'only_not_on_sale' === $scope &&
					! empty( $sale_price )
				) {
					$return = false;
				}
			}
			return $return;
		}

		/**
		 * Add global shop discount.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 *
		 * @param float      $price      The product price.
		 * @param WC_Product $product    The product object.
		 * @param string     $price_type The type of price ('price' or 'sale_price').
		 * @param string     $action     The action being performed ('get_price' or 'get_groups').
		 */
		public function add_global_shop_discount( $price, $product, $price_type, $action = 'get_price' ) {
			if ( 'price' === $price_type && '' === $price ) {
				return $price; // no changes.
			}

			$do_cache_prices = (
				'get_price' === $action &&
				'yes' === get_option( 'alg_wc_global_shop_discount_cache_product_prices', 'no' )
			);
			if ( $do_cache_prices ) {
				$currency = get_woocommerce_currency();
				if ( isset( $this->product_prices[ $product->get_id() ][ $price_type ][ $currency ] ) ) {
					return $this->product_prices[ $product->get_id() ][ $price_type ][ $currency ];
				}
			}

			if ( 'get_groups' === $action ) {
				$groups = array();
			}

			// Improved matching: the discounts start from the regular price, if the own sale of the product is not running.
			$is_planned_sale = (
				$this->do_improved_matching &&
				'sale_price' === $price_type &&
				! empty( $price ) &&
				! $this->is_sale_running( $product )
			);
			$is_first        = true;

			foreach ( $this->get_active_groups() as $i ) {
				if ( ! $this->check_if_applicable( $i, $product, $price, $price_type ) ) {
					continue;
				}

				// Discount group applied.
				if ( 'get_groups' === $action ) {
					$groups[] = $i;
				} else {
					$do_use_regular = (
						'sale_price' === $price_type &&
						(
							$this->do_improved_matching ?
							( $is_first && ( $is_planned_sale || empty( $price ) ) ) :
							empty( $price )
						)
					);
					$price          = $this->calculate_price(
						( $do_use_regular ? $product->get_regular_price() : $price ),
						$this->groups['coefficient'][ $i ],
						$i,
						$product
					);
					$is_first       = false;
				}

				// Maybe stop on first matching discount group.
				if ( $this->do_stop_on_first_discount_group ) {
					break;
				}
			}

			if ( $do_cache_prices ) {
				$this->product_prices[ $product->get_id() ][ $price_type ][ $currency ] = $price;
			}

			return ( 'get_groups' === $action ? $groups : $price );
		}

		/**
		 * Get variation prices hash.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 *
		 * @param array $price_hash The current price hash.
		 *
		 * @return array Modified price hash.
		 */
		public function get_variation_prices_hash( $price_hash ) {
			$price_hash['alg_wc_global_shop_discount_price_hash']['groups']                       = $this->get_active_groups_settings();
			$price_hash['alg_wc_global_shop_discount_price_hash']['improved_matching']            = $this->do_improved_matching;
			$price_hash['alg_wc_global_shop_discount_price_hash']['subcategories']                = get_option( 'alg_wc_global_shop_discount_subcategories', 'no' );
			$price_hash['alg_wc_global_shop_discount_price_hash']['stop_on_first_discount_group'] = $this->do_stop_on_first_discount_group;
			return $price_hash;
		}
	}

endif;

return new Alg_WC_Global_Shop_Discount_Core();
