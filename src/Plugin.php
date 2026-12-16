<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		$rules = new RuleRepository();

		( new Frontend( $rules ) )->register();
		( new Validation( $rules ) )->register();

		if ( is_admin() ) {
			( new Admin\ProductFields( $rules ) )->register();
			( new Admin\SettingsTab() )->register();
			add_filter( 'plugin_action_links_' . plugin_basename( WMMQ_FILE ), array( __CLASS__, 'action_links' ) );
		}
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'woo-min-max-quantity', false, dirname( plugin_basename( WMMQ_FILE ) ) . '/languages' );
	}

	/**
	 * Admin notice when WooCommerce is not active.
	 *
	 * @return void
	 */
	public static function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'Woo Min Max Quantity needs WooCommerce to be installed and active.', 'woo-min-max-quantity' )
		);
	}

	/**
	 * Add a "Settings" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . Admin\SettingsTab::TAB ) ),
				esc_html__( 'Settings', 'woo-min-max-quantity' )
			)
		);
		return $links;
	}
}
