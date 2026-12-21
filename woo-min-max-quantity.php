<?php
/**
 * Plugin Name:          Woo Min Max Quantity
 * Plugin URI:           https://github.com/asimcreative/woo-min-max-quantity
 * Description:          Minimum, maximum and step (group of) quantity rules for WooCommerce, globally, per product and per variation, plus cart-level order value and item count limits with clear notices.
 * Version:              1.0.1
 * Requires at least:    6.4
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Muhammad Asim Saleem
 * Author URI:           https://www.asimsaleem.dev
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          woo-min-max-quantity
 * Domain Path:          /languages
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WMMQ_VERSION' ) ) {
	return;
}

define( 'WMMQ_VERSION', '1.0.1' );
define( 'WMMQ_FILE', __FILE__ );
define( 'WMMQ_DIR', __DIR__ . '/' );

/*
 * Small PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin runs without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\WooMinMaxQuantity\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WMMQ_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/*
 * Declare compatibility with High-Performance Order Storage (the plugin never
 * reads or writes orders directly) and with the cart and checkout blocks
 * (rules are enforced through hooks the Store API also runs).
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WMMQ_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WMMQ_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( \AsimSaleem\WooMinMaxQuantity\Plugin::class, 'boot' ) );
