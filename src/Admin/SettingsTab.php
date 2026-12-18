<?php
/**
 * WooCommerce → Settings → Min/Max Quantity tab.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Admin;

use AsimSaleem\WooMinMaxQuantity\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built on the WooCommerce settings API, which handles the
 * nonce ("woocommerce-settings") and the "manage_woocommerce" capability.
 * Values are sanitized per option through
 * woocommerce_admin_settings_sanitize_option_{$option}.
 */
final class SettingsTab {

	const TAB = 'wmmq';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_' . self::TAB, array( $this, 'render' ) );
		add_action( 'woocommerce_update_options_' . self::TAB, array( $this, 'save' ) );

		foreach ( array( Settings::GLOBAL_MIN, Settings::GLOBAL_MAX, Settings::GLOBAL_STEP, Settings::MIN_ORDER_ITEMS, Settings::MAX_ORDER_ITEMS ) as $option ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $option, array( Settings::class, 'sanitize_limit' ) );
		}
		foreach ( array( Settings::MIN_ORDER_VALUE, Settings::MAX_ORDER_VALUE ) as $option ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $option, array( Settings::class, 'sanitize_amount' ) );
		}
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . Settings::ORDER_VALUE_TAX, array( Settings::class, 'sanitize_tax_basis' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs[ self::TAB ] = __( 'Min/Max Quantity', 'woo-min-max-quantity' );
		return $tabs;
	}

	/**
	 * Field definitions for woocommerce_admin_fields().
	 *
	 * @return array
	 */
	public function fields() {
		$number = array(
			'min'  => '0',
			'step' => '1',
		);
		$money  = array(
			'min'  => '0',
			'step' => 'any',
		);

		return array(
			array(
				'id'    => 'wmmq_quantity_section',
				'type'  => 'title',
				'title' => __( 'Store-wide quantity rules', 'woo-min-max-quantity' ),
				'desc'  => __( 'Apply to every product unless the product (or variation) sets its own value or ignores store-wide rules. Leave a field empty for no limit.', 'woo-min-max-quantity' ),
			),
			array(
				'id'                => Settings::GLOBAL_MIN,
				'type'              => 'number',
				'title'             => __( 'Minimum quantity per product', 'woo-min-max-quantity' ),
				'default'           => '',
				'custom_attributes' => $number,
				'desc_tip'          => __( 'Smallest quantity of each product a customer can buy.', 'woo-min-max-quantity' ),
			),
			array(
				'id'                => Settings::GLOBAL_MAX,
				'type'              => 'number',
				'title'             => __( 'Maximum quantity per product', 'woo-min-max-quantity' ),
				'default'           => '',
				'custom_attributes' => $number,
				'desc_tip'          => __( 'Largest quantity of each product per order.', 'woo-min-max-quantity' ),
			),
			array(
				'id'                => Settings::GLOBAL_STEP,
				'type'              => 'number',
				'title'             => __( 'Sold in groups of', 'woo-min-max-quantity' ),
				'default'           => '',
				'custom_attributes' => $number,
				'desc_tip'          => __( 'Quantity step. With 2, customers can buy 2, 4, 6 and so on.', 'woo-min-max-quantity' ),
			),
			array(
				'id'   => 'wmmq_quantity_section',
				'type' => 'sectionend',
			),
			array(
				'id'    => 'wmmq_order_section',
				'type'  => 'title',
				'title' => __( 'Order limits', 'woo-min-max-quantity' ),
				'desc'  => __( 'Checked on the cart and at checkout. Customers can keep shopping, but cannot place the order until the cart is within these limits.', 'woo-min-max-quantity' ),
			),
			array(
				'id'                => Settings::MIN_ORDER_VALUE,
				'type'              => 'number',
				/* translators: %s: currency symbol. */
				'title'             => sprintf( __( 'Minimum order amount (%s)', 'woo-min-max-quantity' ), get_woocommerce_currency_symbol() ),
				'default'           => '',
				'custom_attributes' => $money,
			),
			array(
				'id'                => Settings::MAX_ORDER_VALUE,
				'type'              => 'number',
				/* translators: %s: currency symbol. */
				'title'             => sprintf( __( 'Maximum order amount (%s)', 'woo-min-max-quantity' ), get_woocommerce_currency_symbol() ),
				'default'           => '',
				'custom_attributes' => $money,
			),
			array(
				'id'       => Settings::ORDER_VALUE_TAX,
				'type'     => 'select',
				'title'    => __( 'Order amount is', 'woo-min-max-quantity' ),
				'default'  => 'excl',
				'options'  => array(
					'excl' => __( 'Cart subtotal excluding tax', 'woo-min-max-quantity' ),
					'incl' => __( 'Cart subtotal including tax', 'woo-min-max-quantity' ),
				),
				'desc_tip' => __( 'Before coupons and shipping.', 'woo-min-max-quantity' ),
			),
			array(
				'id'                => Settings::MIN_ORDER_ITEMS,
				'type'              => 'number',
				'title'             => __( 'Minimum items in cart', 'woo-min-max-quantity' ),
				'default'           => '',
				'custom_attributes' => $number,
				'desc_tip'          => __( 'Total quantity of all products together.', 'woo-min-max-quantity' ),
			),
			array(
				'id'                => Settings::MAX_ORDER_ITEMS,
				'type'              => 'number',
				'title'             => __( 'Maximum items in cart', 'woo-min-max-quantity' ),
				'default'           => '',
				'custom_attributes' => $number,
			),
			array(
				'id'   => 'wmmq_order_section',
				'type' => 'sectionend',
			),
		);
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public function render() {
		woocommerce_admin_fields( $this->fields() );

		printf(
			'<p class="wmmq-footer" style="margin-top:2em;color:#646970;">%s</p>',
			wp_kses(
				sprintf(
					/* translators: %s: author link. */
					__( 'Developed by %s', 'woo-min-max-quantity' ),
					'<a href="https://www.asimsaleem.dev" target="_blank" rel="noopener noreferrer">Asim Saleem</a>'
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			)
		);
	}

	/**
	 * Save the tab.
	 *
	 * @return void
	 */
	public function save() {
		woocommerce_update_options( $this->fields() );

		$options = array();
		foreach ( array( Settings::MIN_ORDER_VALUE, Settings::MAX_ORDER_VALUE, Settings::MIN_ORDER_ITEMS, Settings::MAX_ORDER_ITEMS ) as $name ) {
			$options[ $name ] = get_option( $name, '' );
		}
		foreach ( Settings::order_limit_conflicts( Settings::order_limits( $options ) ) as $conflict ) {
			\WC_Admin_Settings::add_error(
				'value' === $conflict
					? __( 'The maximum order amount is lower than the minimum order amount, so no cart can be checked out. Raise the maximum or clear one of the two fields.', 'woo-min-max-quantity' )
					: __( 'The maximum items in cart is lower than the minimum items in cart, so no cart can be checked out. Raise the maximum or clear one of the two fields.', 'woo-min-max-quantity' )
			);
		}
	}
}
