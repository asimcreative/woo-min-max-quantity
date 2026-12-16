<?php
/**
 * Checks quantities against rules.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free quantity checks.
 *
 * Violations are returned as arrays with a "code" (below_min, above_max,
 * not_multiple) and the "limit" that was broken, so the caller can word the
 * notice however it likes.
 */
final class QuantityValidator {

	const BELOW_MIN    = 'below_min';
	const ABOVE_MAX    = 'above_max';
	const NOT_MULTIPLE = 'not_multiple';

	/**
	 * Violations for a quantity.
	 *
	 * @param int  $quantity   Quantity to check.
	 * @param Rule $rule       Rule (normalized internally).
	 * @param bool $check_min  Check the minimum (skipped while a shopper is still building a combined group).
	 * @param bool $check_step Check the step.
	 * @return array<int, array{code: string, limit: int}>
	 */
	public static function violations( $quantity, Rule $rule, $check_min = true, $check_step = true ) {
		$quantity = (int) $quantity;
		$rule     = $rule->normalized();
		$found    = array();

		if ( $quantity <= 0 ) {
			return $found;
		}

		if ( $check_min && $rule->min() > 0 && $quantity < $rule->min() ) {
			$found[] = array(
				'code'  => self::BELOW_MIN,
				'limit' => $rule->min(),
			);
		}

		if ( $rule->max() > 0 && $quantity > $rule->max() ) {
			$found[] = array(
				'code'  => self::ABOVE_MAX,
				'limit' => $rule->max(),
			);
		}

		if ( $check_step && $rule->step() > 1 && 0 !== $quantity % $rule->step() ) {
			$found[] = array(
				'code'  => self::NOT_MULTIPLE,
				'limit' => $rule->step(),
			);
		}

		return $found;
	}

	/**
	 * The closest valid quantity at or above $quantity (or the maximum when
	 * that is lower). Used for the default value of quantity inputs and for
	 * "add to cart" buttons on archive pages.
	 *
	 * @param int  $quantity Requested quantity.
	 * @param Rule $rule     Rule.
	 * @return int
	 */
	public static function nearest_valid( $quantity, Rule $rule ) {
		$rule     = $rule->normalized();
		$quantity = max( 1, (int) $quantity, $rule->min() );

		if ( $rule->step() > 1 ) {
			$quantity = (int) ( ceil( $quantity / $rule->step() ) * $rule->step() );
		}
		if ( $rule->max() > 0 && $quantity > $rule->max() ) {
			$quantity = $rule->max();
		}
		return $quantity;
	}
}
