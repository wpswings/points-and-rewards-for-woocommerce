<?php
/**
 * Tests for abandoned cart recovery: cron schedule, block notice and the award window.
 *
 * @package points-and-rewards-for-wooCommerce
 */

use PHPUnit\Framework\TestCase;

/**
 * Abandoned cart recovery tests.
 */
class AbandonedCartRecoveryTest extends TestCase {

	/**
	 * Saved option values, restored after each test.
	 *
	 * @var array
	 */
	private $backup = array();

	/**
	 * Cron event that existed before the test (false when none).
	 *
	 * @var object|false
	 */
	private $event_backup = false;

	/**
	 * Users created by a test.
	 *
	 * @var int[]
	 */
	private $user_ids = array();

	/**
	 * Orders created by a test.
	 *
	 * @var int[]
	 */
	private $order_ids = array();

	/**
	 * Class under test.
	 *
	 * @var WPS_WPR_Abandoned_Cart_Recovery
	 */
	private $feature;

	protected function setUp(): void {
		foreach ( array( WPS_WPR_Abandoned_Cart_Recovery::OPTION, 'wps_wpr_other_settings' ) as $option ) {
			$this->backup[ $option ] = get_option( $option, null );
		}
		$this->event_backup = wp_get_scheduled_event( WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK );

		update_option(
			WPS_WPR_Abandoned_Cart_Recovery::OPTION,
			array(
				'wps_wpr_ac_enable'         => 'yes',
				'wps_wpr_ac_abandon_hours'  => 1,
				'wps_wpr_ac_bonus_points'   => 50,
				'wps_wpr_ac_validity_days'  => 3,
				'wps_wpr_ac_min_cart_total' => 0,
			)
		);
		update_option( 'wps_wpr_other_settings', array() );

		$this->feature = new WPS_WPR_Abandoned_Cart_Recovery();
	}

	protected function tearDown(): void {
		// The constructor hooks this instance in; take it out again.
		remove_action( 'woocommerce_order_status_changed', array( $this->feature, 'wps_wpr_reverse_recovery_points' ), 25 );
		remove_action( 'woocommerce_order_status_changed', array( $this->feature, 'wps_wpr_restore_recovery_points' ), 20 );
		remove_filter( 'render_block_woocommerce/cart', array( $this->feature, 'wps_wpr_prepend_incentive_notice' ) );
		remove_filter( 'render_block_woocommerce/checkout', array( $this->feature, 'wps_wpr_prepend_incentive_notice' ) );

		foreach ( $this->order_ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$order->delete( true );
			}
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->user_ids as $user_id ) {
			wp_delete_user( $user_id );
		}
		foreach ( $this->backup as $option => $value ) {
			if ( null === $value ) {
				delete_option( $option );
			} else {
				update_option( $option, $value );
			}
		}

		wp_clear_scheduled_hook( WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK );
		if ( $this->event_backup ) {
			wp_schedule_event( $this->event_backup->timestamp, $this->event_backup->schedule, WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK );
		}
		wp_set_current_user( 0 );
	}

	/**
	 * Create a customer.
	 *
	 * @return int
	 */
	private function make_user() {
		$user_id          = wp_insert_user(
			array(
				'user_login' => 'wpr_ac_' . wp_generate_password( 8, false ),
				'user_email' => 'wpr_ac_' . wp_generate_password( 8, false ) . '@example.test',
				'user_pass'  => wp_generate_password(),
				'role'       => 'customer',
			)
		);
		$this->user_ids[] = $user_id;
		return $user_id;
	}

	/**
	 * Create an order without firing the status hooks.
	 *
	 * @param  int $user_id user id.
	 * @return WC_Order
	 */
	private function make_order( $user_id ) {
		global $wp_filter;
		$saved = array();
		foreach ( array_keys( $wp_filter ) as $hook ) {
			if ( 0 === strpos( $hook, 'woocommerce_order_status_' ) ) {
				$saved[ $hook ] = $wp_filter[ $hook ];
				unset( $wp_filter[ $hook ] );
			}
		}
		$order = new WC_Order();
		$order->set_customer_id( $user_id );
		$order->set_total( 30 );
		$order->set_status( 'pending' );
		$order->save();
		foreach ( $saved as $hook => $callbacks ) {
			$wp_filter[ $hook ] = $callbacks; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		$this->order_ids[] = $order->get_id();
		return $order;
	}

	/**
	 * Give the user an offer sent at the given time.
	 *
	 * @param int $user_id user id.
	 * @param int $sent    sent timestamp.
	 * @return void
	 */
	private function give_incentive( $user_id, $sent ) {
		update_user_meta(
			$user_id,
			'wps_wpr_ac_incentive',
			array(
				'points'      => 50,
				'sent'        => $sent,
				'expires'     => $sent + 3 * DAY_IN_SECONDS,
				'min_total'   => 0,
				'product_ids' => array(),
			)
		);
	}

	public function test_cron_runs_every_15_minutes_starting_now() {
		wp_clear_scheduled_hook( WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK );
		WPS_WPR_Abandoned_Cart_Recovery::wps_wpr_sync_cron_schedule();

		$event = wp_get_scheduled_event( WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK );
		$this->assertNotFalse( $event );
		$this->assertSame( WPS_WPR_Abandoned_Cart_Recovery::CRON_INTERVAL, $event->schedule );
		$this->assertSame( 15 * MINUTE_IN_SECONDS, $event->interval );
		$this->assertLessThanOrEqual( time() + 5, $event->timestamp, 'First check runs now, not an hour later.' );
	}

	public function test_hourly_event_from_older_version_is_replaced() {
		wp_clear_scheduled_hook( WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK );
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK );

		WPS_WPR_Abandoned_Cart_Recovery::wps_wpr_sync_cron_schedule();
		$this->assertSame( WPS_WPR_Abandoned_Cart_Recovery::CRON_INTERVAL, wp_get_scheduled_event( WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK )->schedule );

		update_option( WPS_WPR_Abandoned_Cart_Recovery::OPTION, array( 'wps_wpr_ac_enable' => 'no' ) );
		WPS_WPR_Abandoned_Cart_Recovery::wps_wpr_sync_cron_schedule();
		$this->assertFalse( wp_get_scheduled_event( WPS_WPR_Abandoned_Cart_Recovery::CRON_HOOK ), 'Disabled: unscheduled.' );
	}

	public function test_block_cart_shows_pending_offer() {
		$user_id = $this->make_user();
		wp_set_current_user( $user_id );

		$this->assertSame( '<div>cart</div>', $this->feature->wps_wpr_prepend_incentive_notice( '<div>cart</div>' ), 'No offer, no notice.' );

		$this->give_incentive( $user_id, time() );
		$html = $this->feature->wps_wpr_prepend_incentive_notice( '<div>cart</div>' );
		$this->assertStringContainsString( 'wps-wpr-ac-incentive-notice', $html );
		$this->assertStringContainsString( '50', $html );
		$this->assertStringEndsWith( '<div>cart</div>', $html );
	}

	public function test_draft_order_created_before_offer_earns_when_placed_after() {
		$user_id = $this->make_user();
		// Block checkout created the draft order, then the customer left.
		$order = $this->make_order( $user_id );
		$this->give_incentive( $user_id, $order->get_date_created()->getTimestamp() + 60 );

		// The customer comes back and places the same order.
		$this->feature->wps_wpr_order_placed( $order );
		$order = wc_get_order( $order->get_id() );
		$order->update_meta_data( 'wps_wpr_ac_placed_at', time() + 120 );
		$order->save();

		$this->feature->wps_wpr_award_recovery_points( $order->get_id(), 'processing', 'completed' );
		$this->assertSame( 50, (int) get_user_meta( $user_id, 'wps_wpr_points', true ) );
		$this->assertSame( 50, (int) wc_get_order( $order->get_id() )->get_meta( 'wps_wpr_ac_points_awarded' ) );
	}

	public function test_order_placed_records_time_only_with_an_active_offer() {
		$user_id = $this->make_user();
		$order   = $this->make_order( $user_id );

		$this->feature->wps_wpr_order_placed( $order );
		$this->assertSame( '', wc_get_order( $order->get_id() )->get_meta( 'wps_wpr_ac_placed_at' ) );

		$this->give_incentive( $user_id, time() );
		$this->feature->wps_wpr_order_placed( $order );
		$this->assertGreaterThan( 0, (int) wc_get_order( $order->get_id() )->get_meta( 'wps_wpr_ac_placed_at' ) );
	}

	public function test_order_placed_before_offer_still_earns_nothing() {
		$user_id = $this->make_user();
		$order   = $this->make_order( $user_id );
		$this->give_incentive( $user_id, time() + HOUR_IN_SECONDS );

		$this->feature->wps_wpr_award_recovery_points( $order->get_id(), 'processing', 'completed' );
		$this->assertSame( 0, (int) get_user_meta( $user_id, 'wps_wpr_points', true ) );
	}
}
