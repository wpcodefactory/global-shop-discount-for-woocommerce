<?php
/**
 * Global Shop Discount for WooCommerce - AI Class
 *
 * The shared part of the AI features, on WPFactory AI credits. Nothing is sent until an administrator connects the site
 * on WPFactory > AI Credits, and somebody clicks an AI button.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Global_Shop_Discount
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Global_Shop_Discount_AI' ) ) :

	/**
	 * Alg_WC_Global_Shop_Discount_AI class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_Global_Shop_Discount_AI {

		/**
		 * Product ID on the WPFactory AI server.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		const PRODUCT = 'sitewide-discount';

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			add_action( 'init', array( $this, 'register_product' ), 5 );
			add_action( 'admin_enqueue_scripts', array( $this, 'register_script' ), 5 );
			add_action( 'woocommerce_admin_field_alg_wc_gsd_ai', array( $this, 'output_field' ) );
		}

		/**
		 * Get library.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return object|null
		 */
		public function get_lib() {
			return ( function_exists( 'wpfactory_ai' ) ? wpfactory_ai() : null );
		}

		/**
		 * Register product, for the "AI Credits" screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function register_product() {
			if ( $this->get_lib() ) {
				$this->get_lib()->register_product( self::PRODUCT, array( 'name' => __( 'Sitewide Discount', 'global-shop-discount-for-woocommerce' ) ) );
			}
		}

		/**
		 * Can AI answer now?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_ready() {
			return ( has_filter( 'alg_wc_global_shop_discount_ai_response' ) || ( $this->get_lib() && $this->get_lib()->is_connected() ) );
		}

		/**
		 * Register script.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function register_script() {
			$file = '/assets/js/ai.js';
			wp_register_script(
				'alg-wc-gsd-ai',
				alg_wc_global_shop_discount()->plugin_url() . $file,
				array( 'jquery' ),
				alg_wc_global_shop_discount()->version . '.' . filemtime( alg_wc_global_shop_discount()->plugin_path() . $file ),
				true
			);
			wp_localize_script(
				'alg-wc-gsd-ai',
				'alg_wc_gsd_ai',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'alg_wc_gsd_ai' ),
					'working'  => __( 'Working on it...', 'global-shop-discount-for-woocommerce' ),
					'undone'   => __( 'Undone.', 'global-shop-discount-for-woocommerce' ),
					'error'    => __( 'Something went wrong. Please try again.', 'global-shop-discount-for-woocommerce' ),
				)
			);
		}

		/**
		 * Output field: one sentence from the merchant, and a button.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $field `title`, `placeholder`, `button`, `desc`, `desc_off`, `action`: AJAX action, `group`: Optional group number.
		 */
		public function output_field( $field ) {
			if ( ! $this->get_lib() ) {
				return;
			}
			$is_ready = $this->is_ready();
			if ( $is_ready ) {
				wp_enqueue_script( 'alg-wc-gsd-ai' );
			}
			?>
			<tr>
				<th scope="row" class="titledesc">
					<?php if ( $is_ready ) : ?>
						<label for="alg-wc-gsd-ai-prompt"><?php echo esc_html( $field['title'] ); ?></label>
					<?php else : ?>
						<?php echo esc_html( $field['title'] ); ?>
					<?php endif; ?>
				</th>
				<td class="forminp">
					<?php if ( $is_ready ) : ?>
						<div class="alg-wc-gsd-ai" data-action="<?php echo esc_attr( $field['action'] ); ?>" data-group="<?php echo esc_attr( $field['group'] ?? '' ); ?>">
							<input type="text" id="alg-wc-gsd-ai-prompt" maxlength="500" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>">
							<button type="button" class="button button-primary alg-wc-gsd-ai-create">&#10022; <?php echo esc_html( $field['button'] ); ?></button>
							<button type="button" class="button alg-wc-gsd-ai-undo" hidden><?php esc_html_e( 'Undo', 'global-shop-discount-for-woocommerce' ); ?></button>
						</div>
						<p class="description alg-wc-gsd-ai-status" role="status"></p>
						<p class="description">
							<?php echo esc_html( $field['desc'] ); ?>
							<?php esc_html_e( 'Uses AI credits.', 'global-shop-discount-for-woocommerce' ); ?>
							<?php echo ( $this->get_lib()->is_connected() ? wp_kses_post( $this->get_lib()->pill( self::PRODUCT ) ) : '' ); ?>
						</p>
					<?php else : ?>
						<a class="button" href="<?php echo esc_url( $this->get_lib()->admin_url() ); ?>">&#10022; <?php esc_html_e( 'Turn on AI', 'global-shop-discount-for-woocommerce' ); ?></a>
						<p class="description">
							<?php echo esc_html( $field['desc_off'] ); ?>
							<?php esc_html_e( 'An administrator has to connect the shop once.', 'global-shop-discount-for-woocommerce' ); ?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<?php
		}

		/**
		 * Get the sentence of the merchant from the AJAX request. Stops if the request is not allowed.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public function get_posted_prompt() {
			check_ajax_referer( 'alg_wc_gsd_ai', 'nonce' );
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_send_json_error( null, 403 );
			}
			$prompt = ( isset( $_POST['prompt'] ) && is_string( $_POST['prompt'] ) ? sanitize_text_field( wp_unslash( $_POST['prompt'] ) ) : '' );
			if ( '' === $prompt ) {
				wp_send_json_error( array( 'message' => __( 'Describe what you want first.', 'global-shop-discount-for-woocommerce' ) ) );
			}
			return mb_substr( $prompt, 0, 500 );
		}

		/**
		 * Send the result to the browser.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array|WP_Error $result `fields`: Element ID => value. `message`: Text to show.
		 */
		public function send_json( $result ) {
			$pill = ( $this->get_lib() && $this->get_lib()->is_connected() ? wp_strip_all_tags( $this->get_lib()->pill( self::PRODUCT ) ) : '' );
			if ( ! is_wp_error( $result ) ) {
				$result['pill'] = $pill;
				wp_send_json_success( $result );
			}
			$error = array(
				'message' => $result->get_error_message(),
				'pill'    => $pill,
			);
			if ( 'wpfactory_ai_insufficient_credits' === $result->get_error_code() ) {
				$error['link']      = $this->get_lib()->buy_url();
				$error['link_text'] = __( 'Buy credits', 'global-shop-discount-for-woocommerce' );
			} elseif ( 'wpfactory_ai_not_connected' === $result->get_error_code() ) {
				$error['link']      = $this->get_lib()->admin_url();
				$error['link_text'] = __( 'Turn on AI', 'global-shop-discount-for-woocommerce' );
			}
			wp_send_json_error( $error );
		}

		/**
		 * Ask the AI. The answer always comes through one tool.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $task       Task name, for the usage list.
		 * @param int    $max_tokens Longest answer.
		 * @param string $system     Instructions.
		 * @param array  $content    What to send.
		 * @param string $tool       Tool name.
		 * @param array  $schema     Tool schema.
		 *
		 * @return array|WP_Error `input`, `request_id`, and `credits` and `balance` if known.
		 */
		public function ask( $task, $max_tokens, $system, $content, $tool, $schema ) {
			$body = array(
				'model'       => 'claude-haiku-5-5',
				'max_tokens'  => $max_tokens,
				'system'      => $system . ' Answer only by calling the ' . $tool . ' tool, exactly once.',
				'messages'    => array(
					array(
						'role'    => 'user',
						'content' => wp_json_encode( $content ),
					),
				),
				'tools'       => array(
					array(
						'name'         => $tool,
						'description'  => 'Save the answer.',
						'input_schema' => $schema,
					),
				),
				'tool_choice' => array(
					'type' => 'tool',
					'name' => $tool,
				),
			);

			/**
			 * Answer without the service, for tests.
			 *
			 * @since 3.0.0
			 */
			$answer = apply_filters( 'alg_wc_global_shop_discount_ai_response', null, $body, $task );
			if ( null === $answer ) {
				$answer = (
					$this->get_lib() ?
					$this->get_lib()->call( self::PRODUCT, $body, array( 'task' => $task ) ) :
					new WP_Error( 'alg_wc_gsd_ai_unavailable', __( 'AI is not available.', 'global-shop-discount-for-woocommerce' ) )
				);
			}
			if ( is_wp_error( $answer ) ) {
				return (
					false !== stripos( $answer->get_error_message(), 'X-WPFactory-Product' ) ?
					new WP_Error( 'alg_wc_gsd_ai_unknown', __( 'AI is not available for this plugin yet. Nothing was charged.', 'global-shop-discount-for-woocommerce' ) ) :
					$answer
				);
			}

			$answer['input'] = array();
			if ( 'max_tokens' !== ( $answer['message']['stop_reason'] ?? '' ) ) {
				foreach ( (array) ( $answer['message']['content'] ?? array() ) as $block ) {
					if ( 'tool_use' === ( $block['type'] ?? '' ) && ( $block['name'] ?? '' ) === $tool && is_array( $block['input'] ?? null ) ) {
						$answer['input'] = $block['input'];
						break;
					}
				}
			}
			return ( $answer['input'] ? $answer : $this->reject( $answer ) );
		}

		/**
		 * Refund an answer that cannot be used.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array  $answer  Answer.
		 * @param string $message Optional reason.
		 *
		 * @return WP_Error
		 */
		public function reject( $answer, $message = '' ) {
			$is_refunded = true;
			if ( ! empty( $answer['request_id'] ) && $this->get_lib() ) {
				$is_refunded = ! is_wp_error( $this->get_lib()->refund( $answer['request_id'] ) );
			}
			if ( '' === $message ) {
				$message = __( 'The AI gave no usable answer. Please try again.', 'global-shop-discount-for-woocommerce' );
			}
			return new WP_Error( 'alg_wc_gsd_ai_rejected', $message . ( $is_refunded ? ' ' . __( 'Nothing was charged.', 'global-shop-discount-for-woocommerce' ) : '' ) );
		}

		/**
		 * Get text about the credits of an answer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $answer Answer.
		 *
		 * @return string
		 */
		public function get_credits_text( $answer ) {
			return (
				isset( $answer['credits'], $answer['balance'] ) ?
				sprintf(
					/* Translators: %1$s: Number of credits used, %2$s: Number of credits left. */
					__( 'Credits used: %1$s, left: %2$s.', 'global-shop-discount-for-woocommerce' ),
					number_format_i18n( $answer['credits'] ),
					number_format_i18n( $answer['balance'] )
				) :
				''
			);
		}

		/**
		 * Clean a text for customers.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed $text    Text from the AI.
		 * @param bool  $has_end Does the sale have an end date?
		 * @param int   $length  Longest text.
		 *
		 * @return string|null Null if it cannot be used.
		 */
		public function clean_text( $text, $has_end, $length = 200 ) {
			if ( ! is_string( $text ) ) {
				return null;
			}
			$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
			// The real discount, never a number from the AI.
			$text = preg_replace( '/[-\x{2212}]?\d+(?:[.,]\d+)?\s?%(?!discount%|end_date%)/u', '%discount%', $text );
			if ( null === $text || ( ! $has_end && false !== strpos( $text, '%end_date%' ) ) || mb_strlen( $text ) > $length ) {
				return null;
			}
			return $text;
		}
	}

endif;

return new Alg_WC_Global_Shop_Discount_AI();
