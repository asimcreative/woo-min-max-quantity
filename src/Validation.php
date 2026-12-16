<?php
/**
 * Add-to-cart, cart update and checkout validation.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity;

use AsimSaleem\WooMinMaxQuantity\Engine\CartValidator;
use AsimSaleem\WooMinMaxQuantity\Engine\QuantityValidator;
use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Enforces the rules server-side. Quantity inputs are only a convenience;
 * these checks are what actually stop invalid orders.
 */
final class Validation {

	/**
	 * Rule source.
	 *
	 * @var RuleRepository
	 */
	private $rules;

	/**
	 * Constructor.
	 *
	 * @param RuleRepository $rules Rule source.
	 */
	public function __construct( RuleRepository $rules ) {
		$this->rules = $rules;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 20, 4 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_cart_update' ), 20, 4 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'validate_cart' ) );
	}

	/**
	 * Check the quantity being added plus what is already in the cart.
	 *
	 * For a combined group (variations counted together) only the maximum is
	 * checked here: the shopper may still be adding the other sizes. The
	 * cart and checkout checks enforce the minimum and step for the total.
	 *
	 * @param bool $passed       Validation result so far.
	 * @param int  $product_id   Product ID.
	 * @param int  $quantity     Quantity being added.
	 * @param int  $variation_id Variation ID.
	 * @return bool
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity, $variation_id = 0 ) {
		if ( ! $passed ) {
			return $passed;
		}

		$product = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $product instanceof WC_Product ) {
			return $passed;
		}

		$info = $this->rules->for_product( $product );
		if ( $info['rule']->is_empty() ) {
			return $passed;
		}

		$in_cart    = CartValidator::group_quantity( $this->rules->cart_lines(), $info['group'] );
		$total      = $in_cart + (int) $quantity;
		$violations = QuantityValidator::violations( $total, $info['rule'], ! $info['combined'], ! $info['combined'] );

		foreach ( $violations as $violation ) {
			wc_add_notice( Messages::quantity( $violation, $info['name'], $in_cart, true ), 'error' );
		}

		return $violations ? false : $passed;
	}

	/**
	 * Check a quantity change on the classic cart page.
	 *
	 * @param bool   $passed        Validation result so far.
	 * @param string $cart_item_key Cart item key.
	 * @param array  $values        Cart item.
	 * @param int    $quantity      New quantity.
	 * @return bool
	 */
	public function validate_cart_update( $passed, $cart_item_key, $values, $quantity ) {
		if ( ! $passed || (int) $quantity <= 0 || empty( $values['data'] ) || ! $values['data'] instanceof WC_Product ) {
			return $passed;
		}

		$info = $this->rules->for_product( $values['data'] );
		if ( $info['rule']->is_empty() ) {
			return $passed;
		}

		$total      = CartValidator::group_quantity( $this->rules->cart_lines(), $info['group'], $cart_item_key, (int) $quantity );
		$violations = QuantityValidator::violations( $total, $info['rule'], ! $info['combined'], ! $info['combined'] );

		foreach ( $violations as $violation ) {
			wc_add_notice( Messages::quantity( $violation, $info['name'] ), 'error' );
		}

		return $violations ? false : $passed;
	}

	/**
	 * Check the whole cart. Runs on the cart and checkout pages, while the
	 * order is being placed, and in the Store API used by the cart and
	 * checkout blocks. Error notices here block checkout.
	 *
	 * @return void
	 */
	public function validate_cart() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		foreach ( CartValidator::line_violations( array_values( $this->rules->cart_lines() ) ) as $violation ) {
			wc_add_notice( Messages::quantity( $violation, $violation['name'], $violation['qty'] ), 'error' );
		}

		$violations = CartValidator::order_violations(
			$this->order_value(),
			WC()->cart->get_cart_contents_count(),
			$this->rules->order_limits()
		);
		foreach ( $violations as $violation ) {
			wc_add_notice( Messages::order( $violation ), 'error' );
		}
	}

	/**
	 * Order value used for the minimum / maximum order amount: the cart
	 * subtotal before coupons and shipping, with or without tax.
	 *
	 * @return float
	 */
	private function order_value() {
		$cart  = WC()->cart;
		$value = (float) $cart->get_subtotal();
		if ( 'incl' === Settings::sanitize_tax_basis( get_option( Settings::ORDER_VALUE_TAX, 'excl' ) ) ) {
			$value += (float) $cart->get_subtotal_tax();
		}

		/**
		 * Filter the order value compared with the minimum and maximum order
		 * amount (for example to subtract discounts).
		 *
		 * @param float    $value Cart subtotal.
		 * @param \WC_Cart $cart  Cart.
		 */
		return (float) apply_filters( 'wmmq_order_value', $value, $cart );
	}
}
