/**
 * E2E: the [WPS_CART_PAGE_SECTION] Apply Points box on a block Cart page (WPS-8324,
 * GitHub issues #301 and #311).
 *
 * Needs WP-CLI for the site: set WP_CLI to the command (default `wp`, run in the
 * site root). No admin storage state is used: the spec logs in its own customer.
 *
 * Before it runs, the spec backs up (into the option wps_wpr_cs_e2e_backup, so a
 * crashed run is restored by the next one) and changes what it needs: the points
 * program on, cart redemption on with 1 point = 1 and no minimum, the cart shortcode
 * setting on, and WooCommerce "Coming soon" off. It creates a customer with 40
 * points, a product "WPS CS E2E product" at 20 and a page holding the shortcode
 * plus the store's block Cart (copied from the Cart page). Afterwards it restores
 * the options and deletes the customer, product, page and the customer's session.
 */
const { test, expect } = require( '@playwright/test' );
const { execFileSync } = require( 'child_process' );

const LOGIN = 'wps_cs_e2e_customer';
const PASS = 'wps-cs-e2e-Pass-8324';
const PAGE_SLUG = 'wps-cs-e2e-block-cart';

/**
 * Run PHP through `wp eval-file -` and return its trimmed output.
 *
 * @param {string} code PHP code (without the opening tag).
 * @return {string} output.
 */
function php( code ) {
	const cmd = ( process.env.WP_CLI || 'wp' ).split( ' ' );
	return execFileSync( cmd[ 0 ], [ ...cmd.slice( 1 ), 'eval-file', '-' ], {
		input: `<?php\n${ code }`,
		encoding: 'utf8',
		stdio: [ 'pipe', 'pipe', 'pipe' ],
	} ).trim();
}

const PHP_CLEANUP = `
global $wpdb;
require_once ABSPATH . 'wp-admin/includes/user.php';
$user = get_user_by( 'login', '${ LOGIN }' );
if ( $user ) {
	$wpdb->delete( $wpdb->prefix . 'woocommerce_sessions', array( 'session_key' => (string) $user->ID ) );
	wp_delete_user( $user->ID );
}
$product = get_page_by_path( 'wps-cs-e2e-product', OBJECT, 'product' );
if ( $product ) {
	wp_delete_post( $product->ID, true );
}
$page = get_page_by_path( '${ PAGE_SLUG }', OBJECT, 'page' );
if ( $page ) {
	wp_delete_post( $page->ID, true );
}
$backup = get_option( 'wps_wpr_cs_e2e_backup', null );
if ( is_array( $backup ) ) {
	foreach ( $backup as $option => $value ) {
		if ( null === $value ) {
			delete_option( $option );
		} else {
			update_option( $option, $value );
		}
	}
	delete_option( 'wps_wpr_cs_e2e_backup' );
}
echo 'clean';`;

const PHP_SETUP = `
$options = array( 'wps_wpr_settings_gallery', 'wps_wpr_other_settings', 'woocommerce_coming_soon' );
$backup  = array();
foreach ( $options as $option ) {
	$backup[ $option ] = get_option( $option, null );
}
update_option( 'wps_wpr_cs_e2e_backup', $backup, false );

$gallery = is_array( $backup['wps_wpr_settings_gallery'] ) ? $backup['wps_wpr_settings_gallery'] : array();
$gallery['wps_wpr_general_setting_enable'] = 1;
$gallery['wps_wpr_custom_points_on_cart']  = 1;
$gallery['wps_wpr_cart_points_rate']       = 1;
$gallery['wps_wpr_cart_price_rate']        = 1;
$gallery['wps_wpr_apply_points_value']     = 0;
update_option( 'wps_wpr_settings_gallery', $gallery );

$other = is_array( $backup['wps_wpr_other_settings'] ) ? $backup['wps_wpr_other_settings'] : array();
$other['wps_wpr_cart_page_apply_point_section'] = 1;
update_option( 'wps_wpr_other_settings', $other );
update_option( 'woocommerce_coming_soon', 'no' );

$user_id = wp_insert_user( array( 'user_login' => '${ LOGIN }', 'user_pass' => '${ PASS }', 'user_email' => '${ LOGIN }@example.com', 'role' => 'customer' ) );
update_user_meta( $user_id, 'wps_wpr_points', 40 );

$product = new WC_Product_Simple();
$product->set_name( 'WPS CS E2E product' );
$product->set_slug( 'wps-cs-e2e-product' );
$product->set_regular_price( '20' );
$product->set_tax_status( 'none' );
$product->set_status( 'publish' );
$product->save();

$cart = get_post( wc_get_page_id( 'cart' ) );
if ( ! $cart || ! has_block( 'woocommerce/cart', $cart ) ) {
	echo 'no-block-cart';
	return;
}
wp_insert_post( array(
	'post_type'    => 'page',
	'post_status'  => 'publish',
	'post_name'    => '${ PAGE_SLUG }',
	'post_title'   => 'WPS CS E2E block cart',
	'post_content' => "<!-- wp:shortcode -->\\n[WPS_CART_PAGE_SECTION]\\n<!-- /wp:shortcode -->\\n\\n" . $cart->post_content,
) );
echo 'ready:' . $product->get_id();`;

test.describe.serial( '[WPS_CART_PAGE_SECTION] on the block Cart', () => {
	let productId;
	let context;
	let page;
	const pageErrors = [];

	test.beforeAll( async ( { browser, baseURL } ) => {
		php( PHP_CLEANUP );
		const out = php( PHP_SETUP );
		test.skip( 'no-block-cart' === out, 'The store Cart page does not use the Cart block.' );
		expect( out ).toMatch( /^ready:\d+$/ );
		productId = out.split( ':' )[ 1 ];

		context = await browser.newContext( { baseURL, storageState: { cookies: [], origins: [] } } );
		page = await context.newPage();
		page.on( 'pageerror', ( error ) => pageErrors.push( error.message ) );
		await page.goto( '/wp-login.php' );
		await page.fill( '#user_login', LOGIN );
		await page.fill( '#user_pass', PASS );
		await Promise.all( [ page.waitForURL( /\/(wp-admin|my-account)/ ), page.click( '#wp-submit' ) ] );
		await page.goto( `/?add-to-cart=${ productId }` );
	} );

	test.afterAll( async () => {
		if ( context ) {
			await context.close();
		}
		php( PHP_CLEANUP );
	} );

	test.beforeEach( async () => {
		pageErrors.length = 0;
		await page.goto( `/${ PAGE_SLUG }/` );
		await expect( page.locator( '.wp-block-woocommerce-cart' ) ).toBeVisible();
		await expect( page.locator( '.wp-block-woocommerce-cart-line-items-block' ) ).toContainText( 'WPS CS E2E product' );
		await expect( page.locator( '#wps_cart_points_apply' ) ).toBeVisible();
	} );

	const invalid = [
		[ 'more than the balance', '500', 'You do not have a sufficient amount of points' ],
		[ 'zero', '0', 'Please enter some valid points!' ],
		[ 'a negative amount', '-5', 'Please enter some valid points!' ],
		[ 'nothing', '', 'Please enter some valid points!' ],
	];
	for ( const [ name, value, message ] of invalid ) {
		test( `entering ${ name } shows a message and no script error`, async () => {
			const box = page.locator( '.wps_wpr_apply_custom_points' ).filter( { has: page.locator( '#wps_cart_points_apply' ) } ).first();
			await box.locator( '#wps_cart_points' ).fill( value );
			await box.locator( '#wps_cart_points_apply' ).click();

			const error = page.locator( '.wps_error' );
			await expect( error ).toHaveCount( 1 );
			await expect( error ).toBeVisible();
			await expect( error ).toHaveText( message );
			// Shown right above the box the customer used.
			await expect( box.locator( 'xpath=preceding-sibling::*[1]' ) ).toHaveClass( /wps_error/ );
			expect( pageErrors ).toEqual( [] );

			// A second click replaces the message instead of stacking another one.
			await box.locator( '#wps_cart_points_apply' ).click();
			await expect( page.locator( '.wps_error' ) ).toHaveCount( 1 );
			expect( pageErrors ).toEqual( [] );
		} );
	}

	test( 'a valid amount is still applied as a cart discount', async () => {
		const box = page.locator( '.wps_wpr_apply_custom_points' ).filter( { has: page.locator( '#wps_cart_points_apply' ) } ).first();
		await box.locator( '#wps_cart_points' ).fill( '5' );
		const [ response ] = await Promise.all( [
			page.waitForResponse( ( res ) => res.url().includes( 'admin-ajax.php' ) && ( res.request().postData() || '' ).includes( 'wps_wpr_apply_fee_on_cart_subtotal' ) ),
			box.locator( '#wps_cart_points_apply' ).click(),
		] );
		expect( ( await response.json() ).result ).toBe( true );
		await page.waitForLoadState( 'load' );
		await expect( page.locator( '.wps_error' ) ).toHaveCount( 0 );
		expect( pageErrors ).toEqual( [] );

		// The page reloads; the block cart totals then show the 5.00 discount (20 - 5 = 15).
		await expect.poll( async () => {
			const res = await page.request.get( '/wp-json/wc/store/v1/cart' );
			const totals = ( await res.json() ).totals;
			return parseInt( totals.total_price, 10 ) / Math.pow( 10, totals.currency_minor_unit );
		}, { timeout: 15000 } ).toBe( 15 );
	} );
} );
