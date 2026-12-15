<?php
/**
 * Tests for the [WPS_CART_PAGE_SECTION] Apply Points box on the block Cart (GitHub issue #311).
 *
 * @package points-and-rewards-for-wooCommerce
 */

use PHPUnit\Framework\TestCase;

/**
 * Cart shortcode Apply Points tests.
 */
class CartShortcodeApplyPointsTest extends TestCase {

	/**
	 * Option backups.
	 *
	 * @var array
	 */
	private $backup = array();

	/**
	 * Created post ids.
	 *
	 * @var int[]
	 */
	private $posts = array();

	/**
	 * Created user ids.
	 *
	 * @var int[]
	 */
	private $users = array();

	/**
	 * Clear the public class's static option cache so it reads the options this test sets.
	 */
	private function reset_option_cache() {
		$property = new ReflectionProperty( 'Points_Rewards_For_WooCommerce_Public', 'wps_wpr_option_cache' );
		$property->setAccessible( true );
		$property->setValue( null, array() );
	}

	/**
	 * Back up and set the redemption settings.
	 */
	protected function setUp(): void {
		foreach ( array( 'wps_wpr_settings_gallery', 'wps_wpr_other_settings' ) as $option ) {
			$this->backup[ $option ] = get_option( $option, null );
		}
		$gallery = get_option( 'wps_wpr_settings_gallery', array() );
		$gallery = is_array( $gallery ) ? $gallery : array();
		update_option(
			'wps_wpr_settings_gallery',
			array_merge(
				$gallery,
				array(
					'wps_wpr_general_setting_enable' => 1,
					'wps_wpr_custom_points_on_cart'  => 1,
					'wps_wpr_apply_points_value'     => 0,
				)
			)
		);
		$this->reset_option_cache();
	}

	/**
	 * Restore options and delete created data.
	 */
	protected function tearDown(): void {
		foreach ( $this->backup as $option => $value ) {
			if ( null === $value ) {
				delete_option( $option );
			} else {
				update_option( $option, $value );
			}
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		$this->posts = array();
		$this->users = array();
		$this->reset_option_cache();
		wp_set_current_user( 0 );
		$GLOBALS['post'] = null;
	}

	/**
	 * The shortcode output on a block Cart page: the script finds the amount and shows
	 * its messages through the .wps_wpr_apply_custom_points box around the button.
	 */
	public function test_shortcode_box_wraps_input_and_button_on_block_cart() {
		$user_id       = wp_insert_user(
			array(
				'user_login' => 'wps_cs_unit_' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password(),
				'role'       => 'customer',
			)
		);
		$this->users[] = $user_id;
		update_user_meta( $user_id, 'wps_wpr_points', 40 );
		wp_set_current_user( $user_id );

		$page_id         = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'WPS cart shortcode unit',
				'post_content' => "<!-- wp:shortcode -->[WPS_CART_PAGE_SECTION]<!-- /wp:shortcode -->\n<!-- wp:woocommerce/cart --><div class=\"wp-block-woocommerce-cart alignwide is-loading\"></div><!-- /wp:woocommerce/cart -->",
			)
		);
		$this->posts[]   = $page_id;
		$GLOBALS['post'] = get_post( $page_id );

		$public = new Points_Rewards_For_WooCommerce_Public( 'points-and-rewards-for-woocommerce', '2.10.6' );
		$html   = (string) $public->wps_wpr_create_cart_apply_point_shotcode();

		$processor = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $processor->next_tag( array( 'class_name' => 'wps_wpr_apply_custom_points' ) ), 'box rendered' );
		$this->assertTrue( $processor->next_tag( 'input' ) );
		$this->assertSame( 'wps_cart_points', $processor->get_attribute( 'id' ) );
		$this->assertTrue( $processor->next_tag( 'button' ) );
		$this->assertSame( 'wps_cart_points_apply', $processor->get_attribute( 'id' ) );
		$this->assertSame( '0', $processor->get_attribute( 'data-order-limit' ) );
		$this->assertStringContainsString( 'Your available points:', $html );
	}

	/**
	 * Neither the source nor the shipped minified script may scroll to an element
	 * that is not on the page: .offset() is undefined there and .top throws.
	 */
	public function test_apply_points_errors_never_read_offset_of_missing_elements() {
		$dir = dirname( __DIR__, 2 ) . '/public/js/';
		foreach ( array( 'points-rewards-for-woocommerce-public.js', 'points-rewards-for-woocommerce-public.min.js' ) as $file ) {
			$js = file_get_contents( $dir . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$this->assertStringNotContainsString( '.custom_point_checkout").offset().top', $js, $file );
			$this->assertStringNotContainsString( "insertBefore($('.custom_point_checkout'))", $js, $file );
			$this->assertStringNotContainsString( 'insertBefore(o(".custom_point_checkout"))', $js, $file );
			$this->assertStringContainsString( 'wps_wpr.not_allowed', $js, $file . ': blank, zero and negative amounts get a message' );
			$this->assertStringContainsString( 'wps_wpr_apply_custom_points', $js, $file );
		}
	}
}
