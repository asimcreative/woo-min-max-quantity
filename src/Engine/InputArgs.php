<?php
/**
 * Quantity input attributes.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free adjustment of the array passed to the
 * woocommerce_quantity_input_args filter (min_value, max_value, step,
 * input_value). A max_value of -1 or '' means "no maximum" in WooCommerce.
 */
final class InputArgs {

	/**
	 * Apply a rule to quantity input args.
	 *
	 * On product pages the input is constrained fully. On the cart page an
	 * attribute is only added when the line's current quantity already
	 * satisfies it: a browser refuses to submit a form containing an invalid
	 * number input, which would stop the shopper from updating any line.
	 * Cart-level validation reports those lines instead.
	 *
	 * For lines counted as a combined group, the per-line minimum and step
	 * are not applied (the group total is what matters); only the maximum is.
	 *
	 * On a grouped product page WooCommerce starts every child at an empty
	 * quantity with a minimum of 0, so the shopper can skip it. Those inputs
	 * stay optional: a minimum above 0 would put every child in the cart.
	 *
	 * @param array $args     Input args from WooCommerce.
	 * @param Rule  $rule     Effective rule.
	 * @param bool  $in_cart  Whether the input is on the cart page.
	 * @param bool  $combined Whether the product's variations are counted together.
	 * @return array
	 */
	public static function apply( array $args, Rule $rule, $in_cart = false, $combined = false ) {
		$rule = $rule->normalized();
		if ( $rule->is_empty() ) {
			return $args;
		}

		$current_max = isset( $args['max_value'] ) && is_numeric( $args['max_value'] ) ? (int) $args['max_value'] : -1;
		$current_min = isset( $args['min_value'] ) && is_numeric( $args['min_value'] ) ? (int) $args['min_value'] : 0;
		$value       = isset( $args['input_value'] ) && is_numeric( $args['input_value'] ) ? (int) $args['input_value'] : 1;

		if ( $in_cart ) {
			if ( $rule->max() > 0 && $value <= $rule->max() ) {
				$args['max_value'] = $current_max > 0 ? min( $current_max, $rule->max() ) : $rule->max();
			}
			if ( ! $combined && $rule->step() > 1 && 0 === $value % $rule->step() && 0 === $current_min % $rule->step() ) {
				$args['step'] = $rule->step();
			}
			return $args;
		}

		if ( $rule->max() > 0 ) {
			$args['max_value'] = $current_max > 0 ? min( $current_max, $rule->max() ) : $rule->max();
		}

		$optional = 0 === $current_min && isset( $args['input_value'] ) && '' === $args['input_value'];

		if ( $optional ) {
			if ( ! $combined && $rule->step() > 1 ) {
				$args['step'] = $rule->step();
			}
		} elseif ( ! $combined ) {
			if ( $rule->min() > 0 ) {
				$args['min_value'] = max( $current_min, $rule->min() );
			}
			if ( $rule->step() > 1 ) {
				$args['step'] = $rule->step();
			}
			$args['input_value'] = QuantityValidator::nearest_valid( max( $value, isset( $args['min_value'] ) ? (int) $args['min_value'] : 0 ), $rule );
		}

		// Stock can be lower than our minimum; never leave min above max.
		if ( isset( $args['max_value'] ) && is_numeric( $args['max_value'] ) && (int) $args['max_value'] > 0 ) {
			$max = (int) $args['max_value'];
			if ( isset( $args['min_value'] ) && (int) $args['min_value'] > $max ) {
				$args['min_value'] = $max;
			}
			if ( isset( $args['input_value'] ) && (int) $args['input_value'] > $max ) {
				$args['input_value'] = $max;
			}
		}

		return $args;
	}
}
