<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://wpswings.com/
 * @since             1.0.0
 * @package           points-and-rewards-for-wooCommerce
 *
 * @wordpress-plugin
 * Plugin Name:       Points and Rewards for WooCommerce
 * Description:       <code><strong>Points and Rewards for WooCommerce</strong></code> plugin allow merchants to reward their loyal customers with referral rewards points on store activities. <a href="https://wpswings.com/woocommerce-plugins/?utm_source=wpswings-shop-page&utm_medium=par-org-backend&utm_campaign=more-plugin" target="_blank"> Elevate your e-commerce store by exploring more on <strong> WP Swings </strong></a>
 * Version:           2.10.6
 * Author:            WP Swings
 * Author URI:        https://wpswings.com/?utm_source=wpswings-par-official&utm_medium=par-org-backend&utm_campaign=official
 * Plugin URI:        https://wordpress.org/plugins/points-and-rewards-for-woocommerce/
 * Text Domain:       points-and-rewards-for-woocommerce
 * Domain Path:       /languages
 * Requires Plugins: woocommerce
 *
 * WP Requires at least : 6.7.0
 * WP Tested up to      : 7.1
 * WC requires at least : 6.5.0
 * WC tested up to      : 11.3.0
 * Requires PHP         : 7.4
 *
 * License:           GNU General Public License v3.0
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// hpos.
use Automattic\WooCommerce\Utilities\OrderUtil;
require_once ABSPATH . 'wp-admin/includes/plugin.php';

// To Activate plugin only when WooCommerce is active.
$activated      = false;
$active_plugins = get_option( 'active_plugins', array() );

// Merge with sitewide plugins if multisite.
if ( is_multisite() ) {

	$active_plugins = array_merge( $active_plugins, get_site_option( 'active_sitewide_plugins', array() ) );
}

// Check if WooCommerce is installed and active.
if ( file_exists( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php' ) && in_array( 'woocommerce/woocommerce.php', $active_plugins, true ) ) {

	$activated = true;
}

if ( $activated ) {

	// HPOS Compatibility and cart and checkout block.
	// Declare HPOS compatibility.
	add_action(
		'before_woocommerce_init',
		function () {
			if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			}
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
			}
		}
	);

	/**
	 * Define the constatant of the plugin.
	 *
	 * @name define_rewardeem_woocommerce_points_rewards_constants.
	 */
	function define_rewardeem_woocommerce_points_rewards_constants() {

		rewardeem_woocommerce_points_rewards_constants( 'REWARDEEM_WOOCOMMERCE_POINTS_REWARDS_VERSION', '2.10.6' );
		rewardeem_woocommerce_points_rewards_constants( 'WPS_RWPR_DIR_PATH', plugin_dir_path( __FILE__ ) );
		rewardeem_woocommerce_points_rewards_constants( 'WPS_RWPR_DIR_URL', plugin_dir_url( __FILE__ ) );
		rewardeem_woocommerce_points_rewards_constants( 'WPS_RWPR_HOME_URL', admin_url() );
		// The free plugin owns the award / reversal order status settings (Pro defers to it).
		rewardeem_woocommerce_points_rewards_constants( 'WPS_WPR_FREE_ORDER_STATUS_SETTINGS', true );
	}

	/**
	 * Callable function for defining plugin constants.
	 *
	 * @name rewardeem_woocommerce_points_rewards_constants.
	 * @param string $key key of the constant.
	 * @param string $value value of the constant.
	 */
	function rewardeem_woocommerce_points_rewards_constants( $key, $value ) {

		if ( ! defined( $key ) ) {
			define( $key, $value );
		}
	}

	add_filter( 'plugin_row_meta', 'wps_wpr_doc_and_premium_link', 10, 2 );
	/**
	 * Callable function for adding plugin row meta.
	 *
	 * @name wps_wpr_doc_and_premium_link.
	 * @param array $links link of the constant.
	 * @param string $file name of the plugin.
	 */
	function wps_wpr_doc_and_premium_link( $links, $file ) {

		if ( strpos( $file, 'points-rewards-for-woocommerce.php' ) !== false ) {

			$row_meta = array(
				'demo'     => '<a target="_blank" href="https://demo.wpswings.com/points-and-rewards-for-woocommerce-pro/?utm_source=wpswings-par-demo&utm_medium=par-org-backend&utm_campaign=par-demo"><i></i><img src="' . esc_html( WPS_RWPR_DIR_URL ) . 'admin/images/Demo.svg" class="wps-info-img" alt="Demo image">' . esc_html__( 'Demo', 'points-and-rewards-for-woocommerce' ) . '</a>',
				'docs'     => '<a target="_blank" href="https://docs.wpswings.com/points-and-rewards-for-woocommerce/?utm_source=wpswings-par-doc&utm_medium=par-org-backend&utm_campaign=doc"><i></i><img src="' . esc_html( WPS_RWPR_DIR_URL ) . 'admin/images/Documentation.svg" class="wps-info-img" alt="Demo image">' . esc_html__( 'Documentation', 'points-and-rewards-for-woocommerce' ) . '</a>',
				'videos'   => '<a target="_blank" href="https://www.youtube.com/watch?v=9BFowjkTU2Q"><i></i><img src="' . esc_html( WPS_RWPR_DIR_URL ) . 'admin/images/wps-youtube.svg" class="wps-wpr-img-youtube" alt="Demo image">' . esc_html__( 'Video', 'points-and-rewards-for-woocommerce' ) . '</a>',
				'support'  => '<a target="_blank" href="https://wpswings.com/submit-query/?utm_source=wpswings-par-query&utm_medium=par-org-backend&utm_campaign=submit-query"><i></i><img src="' . esc_html( WPS_RWPR_DIR_URL ) . 'admin/images/Support.svg" class="wps-info-img" alt="Demo image">' . esc_html__( 'Support', 'points-and-rewards-for-woocommerce' ) . '</a>',
				'services' => '<a target="_blank" href="https://wpswings.com/woocommerce-services/?utm_source=wpswings-par-services&utm_medium=par-org-backend&utm_campaign=woocommerce-services"><i></i><img src="' . esc_html( WPS_RWPR_DIR_URL ) . 'admin/images/Services.svg" class="wps-info-img" alt="Demo image">' . esc_html__( 'Services', 'points-and-rewards-for-woocommerce' ) . '</a>',
			);
			return array_merge( $links, $row_meta );
		}
		return (array) $links;
	}

	/**
	 * Dynamically Generate referral Code
	 *
	 * @name wps_wpr_create_referral_code
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	function wps_wpr_create_referral_code() {

		$length      = 10;
		$pkey        = '';
		$alphabets   = range( 'A', 'Z' );
		$numbers     = range( '0', '9' );
		$final_array = array_merge( $alphabets, $numbers );

		while ( $length-- ) {
			$key   = array_rand( $final_array );
			$pkey .= $final_array[ $key ];
		}
		return $pkey;
	}

	/*** +++++++ Declare HPOS compatibility. ++++++++ */

	/**
	 * This function is used to check hpos enable.
	 *
	 * @return boolean
	 */
	function wps_wpr_is_hpos_enabled() {

		$is_hpos_enable = false;
		if ( class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' ) && OrderUtil::custom_orders_table_usage_is_enabled() ) {

			$is_hpos_enable = true;
		}
		return $is_hpos_enable;
	}

	/**
	 * This function is used to get post meta data.
	 *
	 * @param  string $id        id.
	 * @param  string $meta_key  meta key.
	 * @param  bool   $bool meta bool.
	 * @return string
	 */
	function wps_wpr_hpos_get_meta_data( $id, $meta_key, $bool ) {

		if ( wps_wpr_is_hpos_enabled() && 'shop_order' === OrderUtil::get_order_type( $id ) ) {

			$order      = wc_get_order( $id );
			$meta_value = $order->get_meta( $meta_key, $bool );
		} else {

			$meta_value = get_post_meta( $id, $meta_key, $bool );
		}
		return $meta_value;
	}

	/**
	 * This function is used to update meta data.
	 *
	 * @param string $id id.
	 * @param string $meta_key meta_key.
	 * @param string $meta_value meta_value.
	 * @return void
	 */
	function wps_wpr_hpos_update_meta_data( $id, $meta_key, $meta_value ) {

		if ( wps_wpr_is_hpos_enabled() && 'shop_order' === OrderUtil::get_order_type( $id ) ) {

			$order = wc_get_order( $id );
			$order->update_meta_data( $meta_key, $meta_value );
			$order->save();
		} else {

			update_post_meta( $id, $meta_key, $meta_value );
		}
	}

	/**
	 * This function is used delete meta data.
	 *
	 * @param string $id       id.
	 * @param string $meta_key meta_key.
	 * @return void
	 */
	function wps_wpr_hpos_delete_meta_data( $id, $meta_key ) {

		if ( wps_wpr_is_hpos_enabled() && 'shop_order' === OrderUtil::get_order_type( $id ) ) {

			$order = wc_get_order( $id );
			$order->delete_meta_data( $meta_key );
			$order->save();
		} else {

			delete_post_meta( $id, $meta_key );
		}
	}

	/**
	 * The core plugin class that is used to define internationalization,
	 * admin-specific hooks, and public-facing site hooks.
	 */
	require plugin_dir_path( __FILE__ ) . 'includes/class-points-rewards-for-woocommerce.php';

	add_shortcode( 'MYCURRENTPOINT', 'wps_wpr_mytotalpoint_shortcode' );
	/**
	 * Shortcode for the total points
	 *
	 * @name wps_wpr_mytotalpoint_shortcode
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	function wps_wpr_mytotalpoint_shortcode() {
		$user_ID                = get_current_user_ID();
		$wps_wpr_other_settings = get_option( 'wps_wpr_other_settings', array() );
		if ( ! empty( $wps_wpr_other_settings['wps_wpr_other_shortcode_text'] ) ) {
			$wps_wpr_shortcode_text_point = $wps_wpr_other_settings['wps_wpr_other_shortcode_text'];
		} else {
			$wps_wpr_shortcode_text_point = __( 'Your Current Point', 'points-and-rewards-for-woocommerce' );
		}
		if ( isset( $user_ID ) && ! empty( $user_ID ) ) {
			$get_points = (int) get_user_meta( $user_ID, 'wps_wpr_points', true );
			return '<div class="wps_wpr_shortcode_wrapper">' . esc_html( $wps_wpr_shortcode_text_point ) . ' ' . esc_html( $get_points ) . '</div>';
		}
	}

	add_shortcode( 'MYCURRENTUSERLEVEL', 'wps_wpr_mycurrentlevel_shortcode' );
	/**
	 * Display your Current Level by using shortcode
	 *
	 * @name wps_wpr_mycurrentlevel_shortcode
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	function wps_wpr_mycurrentlevel_shortcode() {
		$user_ID                = get_current_user_ID();
		$wps_wpr_other_settings = get_option( 'wps_wpr_other_settings', array() );
		if ( ! empty( $wps_wpr_other_settings['wps_wpr_shortcode_text_membership'] ) ) {
			$wps_wpr_shortcode_text_membership = $wps_wpr_other_settings['wps_wpr_shortcode_text_membership'];
		} else {
			$wps_wpr_shortcode_text_membership = __( 'Your Current Membership Level is', 'points-and-rewards-for-woocommerce' );
		}
		if ( isset( $user_ID ) && ! empty( $user_ID ) ) {
			$user_level = get_user_meta( $user_ID, 'membership_level', true );
			if ( isset( $user_level ) && ! empty( $user_level ) ) {
				return esc_html( $wps_wpr_shortcode_text_membership ) . ' ' . esc_html( $user_level );
			}
		}
	}

	add_shortcode( 'SIGNUPNOTIFICATION', 'wps_wpr_signupnotif_shortcode' );
	/**
	 * Display the SIgnup Notification by using shortcode
	 *
	 * @name wps_wpr_signupnotif_shortcode
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	function wps_wpr_signupnotif_shortcode() {
		$general_settings  = get_option( 'wps_wpr_settings_gallery', true );
		$enable_wps_signup = isset( $general_settings['wps_wpr_general_signup'] ) ? intval( $general_settings['wps_wpr_general_signup'] ) : 0;
		if ( $enable_wps_signup && ! is_user_logged_in() ) {
			$wps_wpr_signup_value = isset( $general_settings['wps_wpr_general_signup_value'] ) ? intval( $general_settings['wps_wpr_general_signup_value'] ) : 1;

			return '<div class="woocommerce-message">' . esc_html__( 'You will get ', 'points-and-rewards-for-woocommerce' ) . esc_html( $wps_wpr_signup_value ) . esc_html__( ' points for SignUp', 'points-and-rewards-for-woocommerce' ) . '</div>';
		}
	}

	/**
	 * Begins execution of the plugin.
	 *
	 * Since everything within the plugin is registered via hooks,
	 * then kicking off the plugin from this point in the file does
	 * not affect the page life cycle.
	 *
	 * @since    1.0.0
	 */
	function run_rewardeem_woocommerce_points_rewards() {
		define_rewardeem_woocommerce_points_rewards_constants();
		$plugin = new Points_Rewards_For_Woocommerce();
		$plugin->run();
	}
	run_rewardeem_woocommerce_points_rewards();

	// Add settings link on plugin page.
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'rewardeem_woocommerce_points_rewards_settings_link' );
	/**
	 * Settings tab of the plugin.
	 *
	 * @name rewardeem_woocommerce_points_rewards_settings_link
	 * @param array $links array of the links.
	 * @since    1.0.0
	 */
	function rewardeem_woocommerce_points_rewards_settings_link( $links ) {
		$nonce       = wp_create_nonce( 'par_main_setting' );
		$my_link     = array(
			'settings' => '<a href="' . admin_url( 'admin.php?page=wps-rwpr-setting&nonce=' . $nonce ) . '">' . esc_html__( 'Settings', 'points-and-rewards-for-woocommerce' ) . '</a>',
		);
		return array_merge( $my_link, $links );
	}

	/**
	 * This function is used to return the date format as per WP settings
	 *
	 * @name wps_wpr_set_the_wordpress_date_format
	 * @param string $saved_date saved data in the WordPress formet.
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	function wps_wpr_set_the_wordpress_date_format( $saved_date ) {

		if ( ! empty( $saved_date ) ) {

			if ( get_locale() == 'zh_TW' ) {
				return $saved_date;
			}

			$saved_date  = strtotime( $saved_date );
			$date_format = get_option( 'date_format', 'Y-m-d' );
			$time_format = get_option( 'time_format', 'g:i a' );
			$wp_date     = date_i18n( $date_format, $saved_date );
			$wp_time     = date_i18n( $time_format, $saved_date );
			$return_date = $wp_date . ' ' . $wp_time;
			return $return_date;
		}
		return $saved_date;
	}

	if ( ! function_exists( 'array_key_first' ) ) {
		/**
		 * This function is used to return the first key
		 *
		 * @name array_key_first
		 * @param array $arr optional parameter.
		 * @author WP Swings <webmaster@wpswings.com>
		 * @link https://www.wpswings.com/
		 */
		function array_key_first( array $arr ) {
			foreach ( $arr as $key => $unused ) {
				return $key;
			}
			return null;
		}
	}

	register_activation_hook( __FILE__, 'wps_wpr_flush_rewrite_rules' );
	register_deactivation_hook( __FILE__, 'wps_wpr_flush_rewrite_rules' );
	register_deactivation_hook( __FILE__, 'wps_wpr_clear_abandoned_cart_cron' );

	/**
	 * Clear the abandoned cart recovery cron on deactivation.
	 *
	 * @return void
	 */
	function wps_wpr_clear_abandoned_cart_cron() {
		wp_clear_scheduled_hook( 'wps_wpr_abandoned_cart_check' );
		wp_clear_scheduled_hook( 'wps_wpr_birthday_points_check' );
	}

	/**
	 * Whether the free plugin handles birthday points and first-order points.
	 *
	 * These rules moved from Pro to free. An older Pro version (one that does not
	 * define WPS_WPR_PRO_DEFERS_BIRTHDAY_FIRST_ORDER) still runs its own copy, so
	 * free stays idle while it is active and points are never awarded twice.
	 *
	 * @return bool
	 */
	function wps_wpr_free_handles_birthday_first_order() {
		$handles = ! wps_wpr_is_active() || defined( 'WPS_WPR_PRO_DEFERS_BIRTHDAY_FIRST_ORDER' );
		return (bool) apply_filters( 'wps_wpr_free_handles_birthday_first_order', $handles );
	}
	register_deactivation_hook( __FILE__, 'wps_wpr_clear_points_expiry_cron' );

	/**
	 * Clear the free plugin's points expiry cron on deactivation.
	 *
	 * Only the free plugin's own hook is cleared; Pro's expiry cron is left alone.
	 *
	 * @return void
	 */
	function wps_wpr_clear_points_expiry_cron() {
		wp_clear_scheduled_hook( 'wps_wpr_free_points_expiry_cron' );
	}
	/**
	 * This function is used to create points tab.
	 *
	 * @param string $network_wide network_wide.
	 * @return void
	 */
	function wps_wpr_flush_rewrite_rules( $network_wide ) {

		// Multisite compatibility.
		if ( is_multisite() && $network_wide ) {
			// Get all blogs in the network and activate plugin on each one.
			$blog_ids = wp_list_pluck( get_sites(), 'blog_id' );
			foreach ( $blog_ids as $blog_id ) {
				switch_to_blog( $blog_id );

				add_rewrite_endpoint( 'points', EP_PAGES );
				add_rewrite_endpoint( 'view-log', EP_PAGES );
				flush_rewrite_rules();

				restore_current_blog();
			}
		} else {

			add_rewrite_endpoint( 'points', EP_PAGES );
			add_rewrite_endpoint( 'view-log', EP_PAGES );
			flush_rewrite_rules();
		}

		// Set transient to redirect to setup wizard.
		set_transient( 'wps_wpr_activation_redirect', true, 30 );
	}

	/**
	 * Add endpoints when a new blog is created.
	 *
	 * @param object $new_site New site object.
	 * @return void
	 */
	function wps_wpr_on_create_blogs( $new_site ) {

		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . '/wp-admin/includes/plugin.php';
		}

		if ( is_plugin_active_for_network( plugin_basename( __FILE__ ) ) ) {
			$blog_id = $new_site->blog_id;
			switch_to_blog( $blog_id );

			add_rewrite_endpoint( 'points', EP_PAGES );
			add_rewrite_endpoint( 'view-log', EP_PAGES );
			flush_rewrite_rules();

			restore_current_blog();
		}
	}
	add_action( 'wp_initialize_site', 'wps_wpr_on_create_blogs', 900 );

	add_action( 'admin_notices', 'wps_banner_notification_plugin_html' );
	if ( ! function_exists( 'wps_banner_notification_plugin_html' ) ) {

		/**
		 * Common Function To show banner image.
		 *
		 * @return void
		 */
		function wps_banner_notification_plugin_html() {

			$screen = get_current_screen();
			if ( ! $screen || empty( $screen->id ) ) {
				return;
			}

			$target_screens = array( 'plugins', 'dashboard', 'wp-swings_page_home' );

			// Check whether to show on specific pages or screens.
			if ( in_array( $screen->id, $target_screens, true ) ) {

				$banner_id = get_option( 'wps_wgm_notify_new_banner_id', false );
				if ( ! empty( $banner_id ) ) {

					$hidden_banner_id = get_option( 'wps_wgm_notify_hide_baneer_notification', false );
					$banner_image     = get_option( 'wps_wgm_notify_new_banner_image', '' );
					$banner_url       = get_option( 'wps_wgm_notify_new_banner_url', '' );
					if ( $hidden_banner_id < $banner_id && ! empty( $banner_image ) && ! empty( $banner_url ) ) {

						?>
						<div class="wps-offer-notice notice notice-warning is-dismissible">
							<div class="notice-container">
								<a href="<?php echo esc_url( $banner_url ); ?>" target="_blank"><img src="<?php echo esc_url( $banner_image ); ?>" alt="Subscription cards"/></a>
							</div>
							<button type="button" class="notice-dismiss dismiss_banner" id="dismiss-banner"><span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'points-and-rewards-for-woocommerce' ); ?></span></button>
						</div>
						<?php
					}
				}
			}
		}
	}

	add_action( 'admin_notices', 'wps_wpr_banner_notify_html' );
	/**
	 * Function to show banner image based on subscription.
	 *
	 * @return void
	 */
	function wps_wpr_banner_notify_html() {

		$nonce = wp_create_nonce( 'par_main_setting' );
		if ( wp_verify_nonce( $nonce, 'par_main_setting' ) ) {
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
			if ( 'wps-rwpr-setting' === $page ) {

				$banner_id = get_option( 'wps_wgm_notify_new_banner_id', false );
				if ( ! empty( $banner_id ) ) {

					$hidden_banner_id = get_option( 'wps_wgm_notify_hide_baneer_notification', false );
					$banner_image     = get_option( 'wps_wgm_notify_new_banner_image', '' );
					$banner_url       = get_option( 'wps_wgm_notify_new_banner_url', '' );
					if ( $hidden_banner_id < $banner_id && ! empty( $banner_image ) && ! empty( $banner_url ) ) {

						?>
						<div class="wps-offer-notice notice notice-warning is-dismissible">
							<div class="notice-container">
								<a href="<?php echo esc_url( $banner_url ); ?>"target="_blank"><img src="<?php echo esc_url( $banner_image ); ?>" alt="Subscription cards"/></a>
							</div>
							<button type="button" class="notice-dismiss dismiss_banner" id="dismiss-banner"><span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'points-and-rewards-for-woocommerce' ); ?></span></button>
						</div>
						<?php
					}
				}
			}
		}
	}

	/**
	 * Check whether a user is restricted from the points features.
	 *
	 * Pass the user explicitly whenever the code can run outside that user's own request
	 * (admin order screens, cron, webhooks), e.g. the order customer's ID. When omitted,
	 * the current logged-in user is checked.
	 *
	 * @param int|null $user_id User ID to check; null = current user.
	 * @return bool
	 */
	function wps_wpr_restrict_user_fun( $user_id = null ) {

		$user_id = ( null === $user_id ) ? get_current_user_id() : absint( $user_id );
		if ( ! $user_id ) {
			return false;
		}
		return 'yes' === get_user_meta( $user_id, 'wps_wpr_restrict_user', true );
	}

	/**
	 * Whether "Restrict Rewards Points" (Advance Settings) stops this order from earning points:
	 * the setting is on and the customer redeemed points on the order (the "Cart Discount" coupon).
	 *
	 * @param int|WC_Order $order Order or order ID.
	 * @return bool
	 */
	function wps_wpr_is_order_points_restricted( $order ) {

		$wps_wpr_other_settings = get_option( 'wps_wpr_other_settings', array() );
		if ( ! is_array( $wps_wpr_other_settings ) || empty( $wps_wpr_other_settings['wps_wpr_restrict_rewards_points'] ) || 1 != $wps_wpr_other_settings['wps_wpr_restrict_rewards_points'] ) {
			return false;
		}

		$order = is_a( $order, 'WC_Order' ) ? $order : wc_get_order( $order );
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return false;
		}

		$cart_discount = strtolower( esc_html__( 'Cart Discount', 'points-and-rewards-for-woocommerce' ) );
		foreach ( $order->get_coupon_codes() as $code ) {
			if ( strtolower( (string) $code ) === $cart_discount ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Order status (without the "wc-" prefix) at which order points are awarded.
	 * Defaults to "completed". The Pro plugin sets this from its settings; sites can also use the
	 * `wps_wpr_points_award_order_status` filter, e.g. to award on a custom status such as "scans-delivered".
	 *
	 * @return string
	 */
	function wps_wpr_get_points_award_status() {
		$status = (string) apply_filters( 'wps_wpr_points_award_order_status', 'completed' );
		$status = sanitize_key( preg_replace( '/^wc-/', '', $status ) );
		// Never award on unpaid / reversed statuses.
		if ( '' === $status || in_array( $status, array( 'pending', 'failed', 'cancelled', 'refunded', 'on-hold', 'checkout-draft' ), true ) ) {
			$status = 'completed';
		}
		return $status;
	}

	/**
	 * Order statuses (without the "wc-" prefix) at which awarded order points are taken back.
	 *
	 * "cancelled" and "refunded" are always included. Admins can add more statuses (e.g. "failed" or a
	 * custom "returned" status) from the General settings; sites can also use the
	 * `wps_wpr_points_reversal_order_statuses` filter. The award status, "completed", "processing",
	 * "pending" and "checkout-draft" can never be reversal statuses.
	 *
	 * @return array
	 */
	function wps_wpr_get_points_reversal_statuses() {
		$settings = get_option( 'wps_wpr_settings_gallery', array() );
		$extra    = ( is_array( $settings ) && ! empty( $settings['wps_wpr_points_reversal_order_statuses'] ) && is_array( $settings['wps_wpr_points_reversal_order_statuses'] ) ) ? $settings['wps_wpr_points_reversal_order_statuses'] : array();
		$statuses = (array) apply_filters( 'wps_wpr_points_reversal_order_statuses', array_merge( array( 'cancelled', 'refunded' ), $extra ) );

		$blocked = array( 'completed', 'processing', 'pending', 'checkout-draft', wps_wpr_get_points_award_status() );
		$clean   = array( 'cancelled', 'refunded' );
		foreach ( $statuses as $status ) {
			$status = sanitize_key( preg_replace( '/^wc-/', '', (string) $status ) );
			if ( '' !== $status && ! in_array( $status, $blocked, true ) && ! in_array( $status, $clean, true ) ) {
				$clean[] = $status;
			}
		}
		return $clean;
	}

	/**
	 * Reversal statuses added on top of "cancelled" and "refunded".
	 *
	 * @return array
	 */
	function wps_wpr_get_extra_points_reversal_statuses() {
		return array_values( array_diff( wps_wpr_get_points_reversal_statuses(), array( 'cancelled', 'refunded' ) ) );
	}

	/**
	 * Whether awarded order points are taken back when an order enters this status.
	 *
	 * @param string $status order status, with or without the "wc-" prefix.
	 * @return bool
	 */
	function wps_wpr_is_points_reversal_status( $status ) {
		return in_array( preg_replace( '/^wc-/', '', (string) $status ), wps_wpr_get_points_reversal_statuses(), true );
	}

	/**
	 * Map an order status transition onto the plugin's "completed" logic when a custom award status is set.
	 *
	 * - Entering the award status (or "completed", if the order skipped the award status) is reported as
	 *   "completed" exactly once per order; later visits to either status are reported as a no-op status,
	 *   so moving an order back and forth between custom statuses never awards points twice.
	 * - Once points have been awarded, the old status is reported as "completed" so the existing
	 *   cancel / refund handlers still deduct the points.
	 * - Cancelling, refunding or failing an order clears the marker.
	 *
	 * @param int         $order_id   order id.
	 * @param string|null $old_status old status (null when unknown).
	 * @param string      $new_status new status.
	 * @return array      array( $old_status, $new_status ) as the handlers should see them.
	 */
	function wps_wpr_map_award_order_statuses( $order_id, $old_status, $new_status ) {
		$decisions = &$GLOBALS['wps_wpr_award_status_decisions'];
		if ( ! is_array( $decisions ) ) {
			$decisions = array();
		}

		$trigger = wps_wpr_get_points_award_status();

		// Admin-configured extra reversal status (e.g. "failed" or a custom "returned"): report it as
		// "cancelled" (and the old status as "completed") once points were earned, so every existing
		// cancel handler takes the points back.
		$extra_reversal = wps_wpr_get_extra_points_reversal_statuses();
		if ( ! empty( $extra_reversal ) && in_array( $new_status, $extra_reversal, true ) ) {
			$key = $order_id . '|' . $new_status;
			if ( ! isset( $decisions[ $key ] ) ) {
				$order  = wc_get_order( $order_id );
				$earned = $order && (
					$order->get_meta( '_wps_wpr_award_status_reached' )
					|| $order->get_meta( '_wps_par_points_awarded' )
					|| 'set' === $order->get_meta( $order_id . '#item_conversion_id' )
					|| ( 'completed' === $trigger && $order->get_date_completed() )
				);
				$earned = $earned || ( null !== $old_status && in_array( $old_status, array( 'completed', $trigger ), true ) );
				if ( $order && $order->get_meta( '_wps_wpr_award_status_reached' ) ) {
					$order->delete_meta_data( '_wps_wpr_award_status_reached' );
					$order->save_meta_data();
				}
				$decisions[ $key ] = array(
					'already' => (bool) $earned,
					'new'     => $earned ? 'cancelled' : $new_status,
				);
			}
			$decision = $decisions[ $key ];
			return array( $decision['already'] ? 'completed' : $old_status, $decision['new'] );
		}

		if ( 'completed' === $trigger ) {
			return array( $old_status, $new_status );
		}

		$key = $order_id . '|' . $new_status;
		if ( ! isset( $decisions[ $key ] ) ) {

			$order   = wc_get_order( $order_id );
			$already = $order && (
				$order->get_meta( '_wps_wpr_award_status_reached' )
				|| $order->get_meta( '_wps_par_points_awarded' )
				|| 'set' === $order->get_meta( $order_id . '#item_conversion_id' )
			);

			$mapped_new = $new_status;
			if ( $new_status === $trigger || 'completed' === $new_status ) {
				if ( $already ) {
					$mapped_new = 'wps-wpr-points-already-awarded';
				} elseif ( $order ) {
					$mapped_new = 'completed';
					$order->update_meta_data( '_wps_wpr_award_status_reached', $trigger );
					$order->save_meta_data();
				}
			} elseif ( $order && ( 'failed' === $new_status || wps_wpr_is_points_reversal_status( $new_status ) ) ) {
				$order->delete_meta_data( '_wps_wpr_award_status_reached' );
				$order->save_meta_data();
			}
			$decisions[ $key ] = array(
				'already' => (bool) $already,
				'new'     => $mapped_new,
			);
		}

		$decision   = $decisions[ $key ];
		$mapped_old = $old_status;
		if ( $decision['already'] && null !== $old_status && ! in_array( $old_status, array( 'pending', 'failed', 'cancelled', 'refunded', 'on-hold', 'checkout-draft' ), true ) && ! wps_wpr_is_points_reversal_status( $old_status ) ) {
			// Points already belong to this order: treat any post-award status as "completed" for revocation logic.
			$mapped_old = 'completed';
		}
		return array( $mapped_old, $decision['new'] );
	}

	/**
	 * Forget the per-request award decision once every handler has seen the transition, so a second
	 * status change of the same order within one request is evaluated afresh.
	 *
	 * @param int $order_id order id.
	 * @return void
	 */
	function wps_wpr_reset_award_order_status_decision( $order_id ) {
		if ( ! empty( $GLOBALS['wps_wpr_award_status_decisions'] ) && is_array( $GLOBALS['wps_wpr_award_status_decisions'] ) ) {
			foreach ( array_keys( $GLOBALS['wps_wpr_award_status_decisions'] ) as $key ) {
				if ( 0 === strpos( $key, $order_id . '|' ) ) {
					unset( $GLOBALS['wps_wpr_award_status_decisions'][ $key ] );
				}
			}
		}
	}
	add_action( 'woocommerce_order_status_changed', 'wps_wpr_reset_award_order_status_decision', PHP_INT_MAX, 1 );

	/**
	 * This function is used to check whether subscription is active or not.
	 *
	 * @return bool
	 */
	function wps_wpr_check_is_subscription_plugin_active() {

		$flag = false;
		if ( is_plugin_active( 'subscriptions-for-woocommerce/subscriptions-for-woocommerce.php' ) || is_plugin_active( 'woocommerce-subscriptions/woocommerce-subscriptions.php' ) ) {

			$flag = true;
		}
		return $flag;
	}

	/**
	 * This function is used to send sms of earning and redeeming points.
	 *
	 * @param  string $user_id user_id.
	 * @param  string $message message.
	 * @return void
	 */
	function wps_wpr_send_sms_org( $user_id, $message ) {

		$wps_wpr_stop_sms_notify = get_user_meta( $user_id, 'wps_wpr_stop_sms_notify', true );
		$wps_wpr_stop_sms_notify = ! empty( $wps_wpr_stop_sms_notify ) ? $wps_wpr_stop_sms_notify : 'no';
		if ( 'no' === $wps_wpr_stop_sms_notify ) {

			$wps_wpr_save_sms_settings          = get_option( 'wps_wpr_save_sms_settings' );
			$wps_wpr_save_sms_settings          = ! empty( $wps_wpr_save_sms_settings ) && is_array( $wps_wpr_save_sms_settings ) ? $wps_wpr_save_sms_settings : array();
			$wps_wpr_enable_sms_api_settings    = ! empty( $wps_wpr_save_sms_settings['wps_wpr_enable_sms_api_settings'] ) ? $wps_wpr_save_sms_settings['wps_wpr_enable_sms_api_settings'] : 'no';
			if ( 'yes' === $wps_wpr_enable_sms_api_settings && ! empty( $user_id ) ) {

				// get sms integration settings.
				$wps_wpr_sms_account_sid   = ! empty( $wps_wpr_save_sms_settings['wps_wpr_sms_account_sid'] ) ? $wps_wpr_save_sms_settings['wps_wpr_sms_account_sid'] : '';
				$wps_wpr_sms_auth_token    = ! empty( $wps_wpr_save_sms_settings['wps_wpr_sms_account_token'] ) ? $wps_wpr_save_sms_settings['wps_wpr_sms_account_token'] : '';
				$wps_wpr_sms_twilio_num_id = ! empty( $wps_wpr_save_sms_settings['wps_wpr_sms_twilio_no'] ) ? $wps_wpr_save_sms_settings['wps_wpr_sms_twilio_no'] : '';
				if ( ! empty( $wps_wpr_sms_account_sid ) && ! empty( $wps_wpr_sms_auth_token ) && ! empty( $wps_wpr_sms_twilio_num_id ) ) {

					// get user billing number and country code.
					$country_code_name = get_user_meta( $user_id, 'billing_country', true );
					$country_code      = wps_wpr_get_country_code_by_name( $country_code_name );
					$billing_phone     = get_user_meta( $user_id, 'billing_phone', true );
					$wps_send_contact  = wps_wpr_normalize_phone_number( $billing_phone, $country_code );
					if ( '' === $wps_send_contact ) {
						return;
					}

					// prepare data and call sms api.
					$url       = 'https://api.twilio.com/2010-04-01/Accounts/' . $wps_wpr_sms_account_sid . '/Messages.json';
					$post_data = array(
						'From' => $wps_wpr_sms_twilio_num_id,
						'Body' => $message,
						'To'   => $wps_send_contact,
					);

					$request     = wp_remote_post(
						$url,
						array(
							'blocking' => false,
							'timeout'  => 0.01,
							'headers' => array(
								'Authorization' => 'Basic ' . base64_encode( $wps_wpr_sms_account_sid . ':' . $wps_wpr_sms_auth_token ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
							),
							'body'    => $post_data,
						)
					);
				}
			}
		}
	}

	/**
	 * Build an E.164 style number ("+<country code><number>") from a billing phone.
	 *
	 * Numbers that already start with "+" or "00" are treated as international and
	 * are not prefixed again, so the "+" is only ever added once.
	 *
	 * @param  string     $phone        billing phone.
	 * @param  string|int $country_code dialling code without "+", or 0 when unknown.
	 * @return string empty string when there is no usable number.
	 */
	function wps_wpr_normalize_phone_number( $phone, $country_code ) {
		$phone = trim( (string) $phone );
		if ( '' === $phone ) {
			return '';
		}

		$is_international = ( 0 === strpos( $phone, '+' ) || 0 === strpos( $phone, '00' ) );
		$digits           = preg_replace( '/\D+/', '', $phone );
		if ( 0 === strpos( $phone, '00' ) ) {
			$digits = substr( $digits, 2 );
		}
		if ( '' === $digits ) {
			return '';
		}

		if ( ! $is_international ) {
			// Drop the national trunk prefix and add the country code once.
			$digits       = ltrim( $digits, '0' );
			$country_code = preg_replace( '/\D+/', '', (string) $country_code );
			if ( ! empty( $country_code ) ) {
				$digits = $country_code . $digits;
			}
		}

		return '+' . $digits;
	}

	/**
	 * Undocumented function.
	 *
	 * @param  string $country_code_name country_code_name.
	 * @return string
	 */
	function wps_wpr_get_country_code_by_name( $country_code_name ) {

		$countries = array(
			'AF' => array(
				'name' => 'Afghanistan',
				'dial_code' => '+93',
			),
			'AL' => array(
				'name' => 'Albania',
				'dial_code' => '+355',
			),
			'DZ' => array(
				'name' => 'Algeria',
				'dial_code' => '+213',
			),
			'US' => array(
				'name' => 'United States',
				'dial_code' => '+1',
			),
			'GB' => array(
				'name' => 'United Kingdom',
				'dial_code' => '+44',
			),
			'IN' => array(
				'name' => 'India',
				'dial_code' => '+91',
			),
			'AU' => array(
				'name' => 'Australia',
				'dial_code' => '+61',
			),
			'CA' => array(
				'name' => 'Canada',
				'dial_code' => '+1',
			),
			'CN' => array(
				'name' => 'China',
				'dial_code' => '+86',
			),
			'FR' => array(
				'name' => 'France',
				'dial_code' => '+33',
			),
			'DE' => array(
				'name' => 'Germany',
				'dial_code' => '+49',
			),
			'IT' => array(
				'name' => 'Italy',
				'dial_code' => '+39',
			),
			'JP' => array(
				'name' => 'Japan',
				'dial_code' => '+81',
			),
			'MX' => array(
				'name' => 'Mexico',
				'dial_code' => '+52',
			),
			'RU' => array(
				'name' => 'Russia',
				'dial_code' => '+7',
			),
			'ZA' => array(
				'name' => 'South Africa',
				'dial_code' => '+27',
			),
			'KR' => array(
				'name' => 'South Korea',
				'dial_code' => '+82',
			),
			'ES' => array(
				'name' => 'Spain',
				'dial_code' => '+34',
			),
			'SE' => array(
				'name' => 'Sweden',
				'dial_code' => '+46',
			),
			'CH' => array(
				'name' => 'Switzerland',
				'dial_code' => '+41',
			),
			'AE' => array(
				'name' => 'United Arab Emirates',
				'dial_code' => '+971',
			),
			'BR' => array(
				'name' => 'Brazil',
				'dial_code' => '+55',
			),
			'AR' => array(
				'name' => 'Argentina',
				'dial_code' => '+54',
			),
			'NG' => array(
				'name' => 'Nigeria',
				'dial_code' => '+234',
			),
			'PK' => array(
				'name' => 'Pakistan',
				'dial_code' => '+92',
			),
			'BD' => array(
				'name' => 'Bangladesh',
				'dial_code' => '+880',
			),
			'EG' => array(
				'name' => 'Egypt',
				'dial_code' => '+20',
			),
			'TR' => array(
				'name' => 'Turkey',
				'dial_code' => '+90',
			),
			'NL' => array(
				'name' => 'Netherlands',
				'dial_code' => '+31',
			),
			'BE' => array(
				'name' => 'Belgium',
				'dial_code' => '+32',
			),
			'AT' => array(
				'name' => 'Austria',
				'dial_code' => '+43',
			),
			'TH' => array(
				'name' => 'Thailand',
				'dial_code' => '+66',
			),
			'MY' => array(
				'name' => 'Malaysia',
				'dial_code' => '+60',
			),
			'SG' => array(
				'name' => 'Singapore',
				'dial_code' => '+65',
			),
			'NZ' => array(
				'name' => 'New Zealand',
				'dial_code' => '+64',
			),
			'PH' => array(
				'name' => 'Philippines',
				'dial_code' => '+63',
			),
			'VN' => array(
				'name' => 'Vietnam',
				'dial_code' => '+84',
			),
			'IL' => array(
				'name' => 'Israel',
				'dial_code' => '+972',
			),
			'SA' => array(
				'name' => 'Saudi Arabia',
				'dial_code' => '+966',
			),
		);

		$code = isset( $countries[ $country_code_name ] ) ? $countries[ $country_code_name ]['dial_code'] : '';
		return ! empty( $code ) ? str_replace( '+', '', $code ) : 0;
	}

	/**
	 * This function is used to send offer notification on whatsapp.
	 *
	 * @param  string $user_id user_id.
	 * @param  string $message message.
	 * @return void
	 */
	function wps_wpr_send_messages_on_whatsapp( $user_id, $message ) {

		$wps_wpr_stop_whatsapp_notify = get_user_meta( $user_id, 'wps_wpr_stop_whatsapp_notify', true );
		$wps_wpr_stop_whatsapp_notify = ! empty( $wps_wpr_stop_whatsapp_notify ) ? $wps_wpr_stop_whatsapp_notify : 'no';
		if ( 'no' === $wps_wpr_stop_whatsapp_notify ) {

			$wps_wpr_save_sms_settings           = get_option( 'wps_wpr_save_sms_settings' );
			$wps_wpr_save_sms_settings           = ! empty( $wps_wpr_save_sms_settings ) && is_array( $wps_wpr_save_sms_settings ) ? $wps_wpr_save_sms_settings : array();
			$wps_wpr_enable_whatsapp_api_feature = ! empty( $wps_wpr_save_sms_settings['wps_wpr_enable_whatsapp_api_feature'] ) ? $wps_wpr_save_sms_settings['wps_wpr_enable_whatsapp_api_feature'] : '';
			if ( 'yes' === $wps_wpr_enable_whatsapp_api_feature && ! empty( $user_id ) ) {

				$country_code_name              = get_user_meta( $user_id, 'billing_country', true );
				$country_code                   = wps_wpr_get_country_code_by_name( $country_code_name );
				$whatsapp_number                = get_user_meta( $user_id, 'billing_phone', true );
				$whatsapp_number                = ltrim( wps_wpr_normalize_phone_number( $whatsapp_number, $country_code ), '+' );
				$user_obj                       = get_user_by( 'id', $user_id );
				$wps_wpr_whatsapp_access_token  = ! empty( $wps_wpr_save_sms_settings['wps_wpr_whatsapp_access_token'] ) ? $wps_wpr_save_sms_settings['wps_wpr_whatsapp_access_token'] : '';
				$wps_wpr_whatsapp_phone_num_id  = ! empty( $wps_wpr_save_sms_settings['wps_wpr_whatsapp_phone_number'] ) ? $wps_wpr_save_sms_settings['wps_wpr_whatsapp_phone_number'] : '';
				$wps_wpr_whatsapp_msg_temp_name = ! empty( $wps_wpr_save_sms_settings['wps_wpr_whatsapp_template_name'] ) ? $wps_wpr_save_sms_settings['wps_wpr_whatsapp_template_name'] : '';
					$api_header                     = array(
						'Content-Type: application/json',
						'Authorization: Bearer ' . $wps_wpr_whatsapp_access_token,
					);

					$curl_data = array(
						'messaging_product' => 'whatsapp',
						'to'                => $whatsapp_number,
						'type'              => 'template',
						'template'          => array(
							'name'      => $wps_wpr_whatsapp_msg_temp_name,
							'language'  => array(
								'code' => 'en_US',
							),
							'components' => array(
								array(
									'type'       => 'body',
									'parameters' => array(
										array(
											'type' => 'text',
											'text' => ! empty( $user_obj->display_name ) ? $user_obj->display_name : $user_obj->user_name,
										),
										array(
											'type' => 'text',
											'text' => $message,
										),
									),
								),
							),
						),
					);

					$data = wp_json_encode( $curl_data );

					// LOAD THE WC LOGGER.
					$logger = wc_get_logger();

					// Prefer WordPress HTTP API over cURL functions.
					$api_url = 'https://graph.facebook.com/v21.0/' . $wps_wpr_whatsapp_phone_num_id . '/messages';
					$request = wp_remote_post(
						$api_url,
						array(
							'blocking' => false,
							'timeout'  => 0.01,
							'headers' => array(
								'Content-Type'  => 'application/json',
								'Authorization' => 'Bearer ' . $wps_wpr_whatsapp_access_token,
							),
							'body'    => $data,
						)
					);

					// LOG THE Result.
					$logger->info( wc_print_r( 'User ID : ' . $user_id . ' WhatsApp API request dispatched.', true ), array( 'source' => 'response-whatsapp-api' ) );
			}
		}
	}

	/**
	 * Check active.
	 *
	 * @return bool
	 */
		function wps_wpr_is_active() {

			$flag = false;
			if ( defined( 'POINTS_AND_REWARDS_FOR_WOOCOMMERCE_PRO_VERSION' ) ) {
				return true;
			}
			if ( function_exists( 'is_plugin_active' ) ) {
				$pro_plugins = array(
					'ultimate-woocommerce-points-and-rewards/ultimate-woocommerce-points-and-rewards.php',
					'ultimate-waoocommerce-points-and-rewards/ultimate-woocommerce-points-and-rewards.php',
				);
				foreach ( $pro_plugins as $pro_plugin ) {
					if ( is_plugin_active( $pro_plugin ) ) {
						$flag = true;
						break;
					}
				}
			}
			return $flag;
		}
} else {

	// WooCommerce is not active so deactivate this plugin.
	add_action( 'admin_init', 'rewardeem_woocommerce_points_rewards_activation_failure' );

	/**
	 * This function is used to deactivate plugin.
	 *
	 * @name rewardeem_woocommerce_points_rewards_activation_failure
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	function rewardeem_woocommerce_points_rewards_activation_failure() {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		$wps_wpr_activated = isset( $_GET['activate'] ) ? sanitize_text_field( wp_unslash( $_GET['activate'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		unset( $wps_wpr_activated );
		// Add admin error notice.
		add_action( 'admin_notices', 'rewardeem_woocommerce_points_rewards_activation_failure_admin_notice' );
	}

	/**
	 * This function is used to deactivate plugin.
	 *
	 * @name rewardeem_woocommerce_points_rewards_activation_failure
	 * @author WP Swings <webmaster@wpswings.com>
	 * @link https://www.wpswings.com/
	 */
	function rewardeem_woocommerce_points_rewards_activation_failure_admin_notice() {
		// hide Plugin activated notice.
		if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			?>
			<div class="notice notice-error is-dismissible">
				<p><?php esc_html_e( 'WooCommerce is not activated, Please activate WooCommerce first to activate Points and Rewards for WooCommerce.', 'points-and-rewards-for-woocommerce' ); ?></p>
			</div>
			<?php
		}
	}
}
