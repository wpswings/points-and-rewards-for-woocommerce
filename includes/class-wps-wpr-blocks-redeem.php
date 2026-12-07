<?php
/**
 * Native Cart / Checkout block support for points redemption.
 *
 * Extends the WooCommerce Store API cart endpoint with the customer's points
 * data, registers an update callback to apply / remove points, and registers
 * a block integration that renders the "Redeem points" panel inside the
 * Cart and Checkout blocks. Redemption itself reuses the same validation and
 * session logic as the classic cart (see
 * Points_Rewards_For_WooCommerce_Public::wps_wpr_apply_points_to_cart()).
 *
 * @link       https://wpswings.com/
 * @since      2.10.6
 *
 * @package    points-and-rewards-for-wooCommerce
 * @subpackage points-and-rewards-for-wooCommerce/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart / Checkout block points redemption.
 */
class WPS_WPR_Blocks_Redeem {

	/**
	 * Store API extension namespace.
	 */
	const STORE_API_NAMESPACE = 'wps-wpr';

	/**
	 * Block integration name (script data is exposed as "<name>_data").
	 */
	const INTEGRATION_NAME = 'wps-wpr-redeem-points';

	/**
	 * Public class instance holding the shared redemption logic.
	 *
	 * @var Points_Rewards_For_WooCommerce_Public
	 */
	private $public;

	/**
	 * Whether the Store API data has been registered in this request.
	 *
	 * @var bool
	 */
	private $store_api_registered = false;

	/**
	 * Constructor.
	 *
	 * @param Points_Rewards_For_WooCommerce_Public $plugin_public public class instance.
	 */
	public function __construct( $plugin_public ) {
		$this->public = $plugin_public;
	}

	/**
	 * Whether the native block redemption UI is enabled.
	 *
	 * Filterable so sites can fall back to the legacy injected markup.
	 *
	 * @return bool
	 */
	public static function wps_wpr_is_native_enabled() {
		return (bool) apply_filters( 'wps_wpr_native_block_redeem_enabled', true );
	}

	/**
	 * Read a numeric general setting.
	 *
	 * @param string $key setting key.
	 * @return int
	 */
	private function wps_wpr_setting( $key ) {
		$settings = get_option( 'wps_wpr_settings_gallery', array() );
		return ( is_array( $settings ) && ! empty( $settings[ $key ] ) ) ? (int) $settings[ $key ] : 0;
	}

	/**
	 * Register the Store API endpoint data and update callback.
	 *
	 * Hooked on woocommerce_blocks_loaded.
	 *
	 * @return void
	 */
	public function wps_wpr_register_store_api() {
		if ( $this->store_api_registered || ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		$this->store_api_registered = true;

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => self::STORE_API_NAMESPACE,
				'data_callback'   => array( $this, 'wps_wpr_cart_data' ),
				'schema_callback' => array( $this, 'wps_wpr_cart_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);

		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => self::STORE_API_NAMESPACE,
					'callback'  => array( $this, 'wps_wpr_update_callback' ),
				)
			);
		}
	}

	/**
	 * Schema of the data added to the cart endpoint.
	 *
	 * @return array
	 */
	public function wps_wpr_cart_schema() {
		$int  = array(
			'type'     => 'integer',
			'context'  => array( 'view', 'edit' ),
			'readonly' => true,
		);
		$bool = array(
			'type'     => 'boolean',
			'context'  => array( 'view', 'edit' ),
			'readonly' => true,
		);
		$str  = array(
			'type'     => 'string',
			'context'  => array( 'view', 'edit' ),
			'readonly' => true,
		);

		return array(
			'enabled_cart'     => $bool + array( 'description' => __( 'Points redemption is enabled on the cart.', 'points-and-rewards-for-woocommerce' ) ),
			'enabled_checkout' => $bool + array( 'description' => __( 'Points redemption is enabled on the checkout.', 'points-and-rewards-for-woocommerce' ) ),
			'logged_in'        => $bool + array( 'description' => __( 'The customer is logged in.', 'points-and-rewards-for-woocommerce' ) ),
			'can_redeem'       => $bool + array( 'description' => __( 'The customer is allowed to redeem points.', 'points-and-rewards-for-woocommerce' ) ),
			'balance'          => $int + array( 'description' => __( 'Customer points balance.', 'points-and-rewards-for-woocommerce' ) ),
			'available'        => $int + array( 'description' => __( 'Points available to redeem on this cart.', 'points-and-rewards-for-woocommerce' ) ),
			'min_points'       => $int + array( 'description' => __( 'Minimum points balance required to redeem.', 'points-and-rewards-for-woocommerce' ) ),
			'max_points'       => $int + array( 'description' => __( 'Maximum points usable on this cart.', 'points-and-rewards-for-woocommerce' ) ),
			'applied_points'   => $int + array( 'description' => __( 'Points currently applied to the cart.', 'points-and-rewards-for-woocommerce' ) ),
			'applied_amount'   => $str + array( 'description' => __( 'Discount from the applied points, formatted.', 'points-and-rewards-for-woocommerce' ) ),
			'points_rate'      => $int + array( 'description' => __( 'Points side of the redemption conversion rate.', 'points-and-rewards-for-woocommerce' ) ),
			'price_rate'       => $int + array( 'description' => __( 'Currency side of the redemption conversion rate.', 'points-and-rewards-for-woocommerce' ) ),
			'rate_text'        => $str + array( 'description' => __( 'Conversion rate, formatted.', 'points-and-rewards-for-woocommerce' ) ),
			'restrict_msg'     => $str + array( 'description' => __( 'Message shown while points are applied and the customer will not earn points on this order.', 'points-and-rewards-for-woocommerce' ) ),
		);
	}

	/**
	 * Format a money amount as plain text.
	 *
	 * @param float $amount amount.
	 * @return string
	 */
	private function wps_wpr_plain_price( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
	}

	/**
	 * Redemption conversion rates.
	 *
	 * @return array { 0: points rate, 1: price rate }
	 */
	private function wps_wpr_rates() {
		$points_rate = $this->wps_wpr_setting( 'wps_wpr_cart_points_rate' );
		$price_rate  = $this->wps_wpr_setting( 'wps_wpr_cart_price_rate' );
		return array( $points_rate > 0 ? $points_rate : 1, $price_rate > 0 ? $price_rate : 1 );
	}

	/**
	 * Largest discount amount the points can give on the current cart.
	 *
	 * The cart subtotal (same cap as the classic cart), lowered by the Pro
	 * "maximum points on order total" limit when Pro enables it through the
	 * wps_wpr_enable_points_on_order_total filter (same check as the classic cart).
	 *
	 * @return float
	 */
	public function wps_wpr_max_discount_amount() {
		$cart = ( isset( WC()->cart ) && WC()->cart ) ? WC()->cart : null;
		if ( ! $cart ) {
			return 0.0;
		}
		$subtotal = max( 0.0, (float) $cart->get_subtotal() );
		$limit    = $subtotal;

		if ( apply_filters( 'wps_wpr_enable_points_on_order_total', false ) ) {
			$settings = get_option( 'wps_wpr_settings_gallery', array() );
			$settings = is_array( $settings ) ? $settings : array();
			$value    = ! empty( $settings['wps_wpr_amount_value'] ) && is_numeric( $settings['wps_wpr_amount_value'] ) ? max( 0.0, (float) $settings['wps_wpr_amount_value'] ) : 0.0;
			$type     = ! empty( $settings['wps_wpr_cart_point_type'] ) ? $settings['wps_wpr_cart_point_type'] : '';
			$order    = ( 'wps_wpr_percentage_cart' === $type ) ? ( $value / 100 ) * (float) $cart->subtotal : $value;
			$limit    = min( $limit, $order );
		}

		/**
		 * Filter the largest points discount amount for the current cart in the Cart / Checkout blocks.
		 *
		 * @param float   $limit discount amount.
		 * @param WC_Cart $cart  cart.
		 */
		return max( 0.0, (float) apply_filters( 'wps_wpr_block_redeem_max_amount', $limit, $cart ) );
	}

	/**
	 * Keep the stored points discount within the current limit.
	 *
	 * When the cart shrinks (quantity drop) or a per-order limit applies, the
	 * session amount is lowered to what is really applied, so the panel, the
	 * discount and the checkout deduction agree and the discount does not grow
	 * back by itself later.
	 *
	 * @return void
	 */
	private function wps_wpr_clamp_session_amount() {
		if ( ! isset( WC()->session ) || ! WC()->session ) {
			return;
		}
		$amount = (float) WC()->session->get( 'wps_cart_points', 0 );
		$limit  = $this->wps_wpr_max_discount_amount();
		if ( $amount > 0 && $limit > 0 && $amount > $limit ) {
			WC()->session->set( 'wps_cart_points', $limit );
		}
	}

	/**
	 * The "Cart Discount" coupon amount really applied to the cart (0 when none).
	 *
	 * @return float
	 */
	private function wps_wpr_applied_coupon_amount() {
		if ( ! isset( WC()->cart ) || ! WC()->cart ) {
			return 0.0;
		}
		$cart_discount = esc_html__( 'Cart Discount', 'points-and-rewards-for-woocommerce' );
		foreach ( WC()->cart->get_applied_coupons() as $code ) {
			if ( strtolower( (string) $code ) === strtolower( $cart_discount ) ) {
				$coupon = new WC_Coupon( $cart_discount );
				return max( 0.0, (float) $coupon->get_amount() );
			}
		}
		return 0.0;
	}

	/**
	 * Data added to the cart endpoint.
	 *
	 * @return array
	 */
	public function wps_wpr_cart_data() {
		list( $points_rate, $price_rate ) = $this->wps_wpr_rates();
		$user_id = get_current_user_id();

		$data = array(
			'enabled_cart'     => 1 === $this->wps_wpr_setting( 'wps_wpr_custom_points_on_cart' ),
			'enabled_checkout' => 1 === $this->wps_wpr_setting( 'wps_wpr_apply_points_checkout' ),
			'logged_in'        => $user_id > 0,
			'can_redeem'       => false,
			'balance'          => 0,
			'available'        => 0,
			'min_points'       => $this->wps_wpr_setting( 'wps_wpr_apply_points_value' ),
			'max_points'       => 0,
			'applied_points'   => 0,
			'applied_amount'   => '',
			'points_rate'      => $points_rate,
			'price_rate'       => $price_rate,
			/* translators: 1: number of points, 2: money amount. */
			'rate_text'        => sprintf( __( '%1$s points = %2$s', 'points-and-rewards-for-woocommerce' ), number_format_i18n( $points_rate ), $this->wps_wpr_plain_price( $price_rate ) ),
			'restrict_msg'     => '',
		);

		if ( ! $user_id ) {
			return $data;
		}

		$data['can_redeem'] = ! wps_wpr_restrict_user_fun( $user_id ) && ! apply_filters( 'wps_wpr_allowed_user_roles_points_features', false );
		$data['balance']    = max( 0, (int) get_user_meta( $user_id, 'wps_wpr_points', true ) );
		$data['available']  = max( 0, (int) $this->public->wps_wpr_get_available_redeem_points( $user_id ) );
		$data['max_points'] = $this->wps_wpr_max_points( $data['available'] );

		$this->wps_wpr_clamp_session_amount();

		// Show what is really applied: the coupon amount and the points the checkout will deduct for it.
		$applied_amount = $this->wps_wpr_applied_coupon_amount();
		if ( $applied_amount > 0 ) {
			$coupon_amount = $applied_amount;
			if ( isset( WC()->session ) && WC()->session && ! empty( WC()->session->get( 'wps_wpr_tax_before_coupon' ) ) ) {
				$coupon_amount -= (float) WC()->session->get( 'wps_wpr_tax_before_coupon' );
			}
			$data['applied_points'] = max( 0, $this->public->wps_wpr_cart_discount_to_points( $coupon_amount ) );
			$data['applied_amount'] = $this->wps_wpr_plain_price( $applied_amount );

			// "Restrict Rewards Points" message: the customer will not earn points on this order.
			if ( $data['applied_points'] > 0 && $this->public->wps_wpr_is_rewards_restrict_message_settings_enable() ) {
				$other_settings       = get_option( 'wps_wpr_other_settings', array() );
				$data['restrict_msg'] = ! empty( $other_settings['wps_wpr_restricted_cart_page_msg'] ) ? wp_strip_all_tags( $other_settings['wps_wpr_restricted_cart_page_msg'] ) : __( 'You will not get any Reward Points', 'points-and-rewards-for-woocommerce' );
			}
		}

		return $data;
	}

	/**
	 * Most points usable on the current cart.
	 *
	 * @param int $available points available to the customer.
	 * @return int
	 */
	private function wps_wpr_max_points( $available ) {
		list( $points_rate, $price_rate ) = $this->wps_wpr_rates();
		$limit    = $this->wps_wpr_max_discount_amount();
		$to_cover = $limit > 0 ? (int) ceil( round( $limit * $points_rate / $price_rate, 4 ) ) : 0;
		return max( 0, min( (int) $available, $to_cover ) );
	}

	/**
	 * Store API update callback: apply or remove points.
	 *
	 * Called through extensionCartUpdate( { namespace: 'wps-wpr', data: { action, points } } ).
	 *
	 * @param array $data request data.
	 * @return void
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When the request is rejected.
	 */
	public function wps_wpr_update_callback( $data ) {
		$data   = is_array( $data ) ? $data : array();
		$action = isset( $data['action'] ) ? sanitize_key( $data['action'] ) : '';

		if ( 'remove' === $action ) {
			$this->public->wps_wpr_remove_points_from_cart();
			return;
		}

		if ( 'apply' !== $action ) {
			$this->wps_wpr_throw( __( 'Unknown points action.', 'points-and-rewards-for-woocommerce' ) );
		}

		if ( 1 !== $this->wps_wpr_setting( 'wps_wpr_custom_points_on_cart' ) && 1 !== $this->wps_wpr_setting( 'wps_wpr_apply_points_checkout' ) ) {
			$this->wps_wpr_throw( __( 'Points redemption is not available.', 'points-and-rewards-for-woocommerce' ) );
		}

		// Only whole numbers or numeric strings; booleans, floats and arrays are rejected by the shared validation.
		$points = '';
		if ( isset( $data['points'] ) && is_int( $data['points'] ) ) {
			$points = (string) $data['points'];
		} elseif ( isset( $data['points'] ) && is_string( $data['points'] ) ) {
			$points = sanitize_text_field( $data['points'] );
		}

		// Tell the customer about the order limit instead of silently lowering the request.
		$user_id = get_current_user_id();
		if ( $user_id && '' !== $points && ctype_digit( trim( $points ) ) ) {
			$requested = (int) trim( $points );
			$available = max( 0, (int) $this->public->wps_wpr_get_available_redeem_points( $user_id ) );
			$min       = $this->wps_wpr_setting( 'wps_wpr_apply_points_value' );
			$max       = $this->wps_wpr_max_points( $available );
			if ( $requested > 0 && $requested <= $available && $available >= $min && $requested > $max ) {
				/* translators: %s: number of points. */
				$this->wps_wpr_throw( sprintf( __( 'You can use up to %s points on this order.', 'points-and-rewards-for-woocommerce' ), number_format_i18n( $max ) ) );
			}
		}

		$response = $this->public->wps_wpr_apply_points_to_cart( $points );
		if ( empty( $response['result'] ) ) {
			$message = ! empty( $response['message'] ) ? $response['message'] : __( 'Can not redeem!', 'points-and-rewards-for-woocommerce' );
			$this->wps_wpr_throw( wp_strip_all_tags( $message ) );
		}
	}

	/**
	 * Reject a Store API request with a message shown to the customer.
	 *
	 * @param string $message message.
	 * @return void
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException Always.
	 * @throws Exception When the Store API exception class is unavailable.
	 */
	private function wps_wpr_throw( $message ) {
		if ( class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'wps_wpr_redeem_points_error', $message, 400 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		throw new Exception( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	/**
	 * Whether the current request is a Store API request.
	 *
	 * @return bool
	 */
	private function wps_wpr_is_store_api_request() {
		if ( function_exists( 'WC' ) && is_callable( array( WC(), 'is_store_api_request' ) ) ) {
			return (bool) WC()->is_store_api_request();
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return defined( 'REST_REQUEST' ) && REST_REQUEST && false !== strpos( $uri, '/wc/store' );
	}

	/**
	 * Clear the redeemed points when the customer removes the "Cart Discount"
	 * coupon chip in the Cart / Checkout block.
	 *
	 * Without this the discount would be re-added on the next cart calculation.
	 *
	 * @param string $coupon_code removed coupon code.
	 * @return void
	 */
	public function wps_wpr_coupon_removed( $coupon_code ) {
		if ( ! $this->wps_wpr_is_store_api_request() ) {
			return;
		}
		$cart_discount = esc_html__( 'Cart Discount', 'points-and-rewards-for-woocommerce' );
		if ( strtolower( (string) $coupon_code ) !== strtolower( $cart_discount ) ) {
			return;
		}
		if ( isset( WC()->session ) && WC()->session ) {
			WC()->session->__unset( 'wps_cart_points' );
			WC()->session->__unset( 'wps_wpr_tax_before_coupon' );
		}
	}

	/**
	 * Register the block integration with the Cart or Checkout block.
	 *
	 * @param object $integration_registry Automattic\WooCommerce\Blocks\Integrations\IntegrationRegistry.
	 * @return void
	 */
	public function wps_wpr_register_block_integration( $integration_registry ) {
		if ( ! self::wps_wpr_is_native_enabled() || ! interface_exists( '\Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface' ) ) {
			return;
		}
		require_once plugin_dir_path( __FILE__ ) . 'class-wps-wpr-blocks-redeem-integration.php';
		if ( is_object( $integration_registry ) && method_exists( $integration_registry, 'is_registered' ) && $integration_registry->is_registered( self::INTEGRATION_NAME ) ) {
			return;
		}
		$integration_registry->register( new WPS_WPR_Blocks_Redeem_Integration() );
	}
}
