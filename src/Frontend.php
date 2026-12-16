<?php
/**
 * Quantity inputs and add-to-cart buttons.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity;

use AsimSaleem\WooMinMaxQuantity\Engine\InputArgs;
use AsimSaleem\WooMinMaxQuantity\Engine\QuantityValidator;
use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the storefront offer only valid quantities, so most shoppers never
 * see a validation notice at all.
 */
final class Frontend {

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
		add_filter( 'woocommerce_quantity_input_args', array( $this, 'quantity_input_args' ), 20, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_args', array( $this, 'loop_add_to_cart_args' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_data' ), 20, 3 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Quantity input on product pages, the classic cart and (through
	 * wc_get_quantity_input_args) the Store API used by cart and checkout
	 * blocks.
	 *
	 * @param array      $args    Input args.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function quantity_input_args( $args, $product ) {
		if ( ! is_array( $args ) || ! $product instanceof WC_Product ) {
			return $args;
		}
		$info = $this->rules->for_product( $product );
		return InputArgs::apply( $args, $info['rule'], function_exists( 'is_cart' ) && is_cart(), $info['combined'] );
	}

	/**
	 * Archive "Add to cart" buttons add the smallest valid quantity instead
	 * of 1, so a click never fails validation.
	 *
	 * @param array      $args    Button args (quantity, class, attributes).
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public function loop_add_to_cart_args( $args, $product ) {
		if ( ! is_array( $args ) || ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return $args;
		}
		$info = $this->rules->for_product( $product );
		if ( $info['rule']->is_empty() ) {
			return $args;
		}
		$quantity         = isset( $args['quantity'] ) ? (int) $args['quantity'] : 1;
		$args['quantity'] = QuantityValidator::nearest_valid( $quantity, $info['rule'] );
		return $args;
	}

	/**
	 * Variation data used by add-to-cart-variation.js when a shopper picks
	 * a variation. WooCommerce reads min_qty and max_qty; the step is added
	 * as wmmq_step and applied by assets/variation.js.
	 *
	 * @param array      $data      Variation data.
	 * @param WC_Product $product   Parent product.
	 * @param WC_Product $variation Variation.
	 * @return array
	 */
	public function variation_data( $data, $product, $variation ) {
		if ( ! is_array( $data ) || ! $variation instanceof WC_Product ) {
			return $data;
		}

		$info = $this->rules->for_product( $variation );
		$rule = $info['rule']->normalized();
		if ( $rule->is_empty() ) {
			return $data;
		}

		$stock_max = isset( $data['max_qty'] ) && is_numeric( $data['max_qty'] ) ? (int) $data['max_qty'] : 0;

		if ( $rule->max() > 0 ) {
			$data['max_qty'] = $stock_max > 0 ? min( $stock_max, $rule->max() ) : $rule->max();
		}
		if ( ! $info['combined'] ) {
			$min_qty           = isset( $data['min_qty'] ) && is_numeric( $data['min_qty'] ) ? (int) $data['min_qty'] : 1;
			$data['min_qty']   = max( $min_qty, $rule->min() );
			$data['wmmq_step'] = $rule->step() > 1 ? $rule->step() : 1;
			if ( isset( $data['max_qty'] ) && is_numeric( $data['max_qty'] ) && (int) $data['max_qty'] > 0 && $data['min_qty'] > (int) $data['max_qty'] ) {
				$data['min_qty'] = (int) $data['max_qty'];
			}
		}
		return $data;
	}

	/**
	 * Small script that applies the step when a variation is selected.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
			return;
		}
		wp_enqueue_script(
			'wmmq-variation',
			plugins_url( 'assets/variation.js', WMMQ_FILE ),
			array( 'jquery' ),
			WMMQ_VERSION,
			true
		);
	}
}
