<?php
/**
 * Cart-wide checks.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Framework-free cart validation: per-group quantities and order limits.
 */
final class CartValidator {

	const BELOW_MIN_VALUE = 'below_min_value';
	const ABOVE_MAX_VALUE = 'above_max_value';
	const BELOW_MIN_ITEMS = 'below_min_items';
	const ABOVE_MAX_ITEMS = 'above_max_items';

	/**
	 * Quantity violations for cart lines.
	 *
	 * Each line is an array with:
	 * - group: grouping key (see RuleResolver::group_key()),
	 * - name:  product name shown in the notice,
	 * - qty:   line quantity,
	 * - rule:  Rule for the group.
	 *
	 * Quantities are summed per group (the same product can appear on several
	 * lines, e.g. with different add-on options), and the first line's rule
	 * and name represent the group.
	 *
	 * @param array<int, array{group: string, name: string, qty: int, rule: Rule}> $lines Cart lines.
	 * @return array<int, array{group: string, name: string, qty: int, code: string, limit: int}>
	 */
	public static function line_violations( array $lines ) {
		$groups = array();
		foreach ( $lines as $line ) {
			if ( ! isset( $line['group'], $line['rule'] ) || ! $line['rule'] instanceof Rule ) {
				continue;
			}
			$key = (string) $line['group'];
			if ( ! isset( $groups[ $key ] ) ) {
				$groups[ $key ] = array(
					'name' => isset( $line['name'] ) ? (string) $line['name'] : '',
					'qty'  => 0,
					'rule' => $line['rule'],
				);
			}
			$groups[ $key ]['qty'] += isset( $line['qty'] ) ? max( 0, (int) $line['qty'] ) : 0;
		}

		$found = array();
		foreach ( $groups as $key => $group ) {
			foreach ( QuantityValidator::violations( $group['qty'], $group['rule'] ) as $violation ) {
				$found[] = array(
					'group' => $key,
					'name'  => $group['name'],
					'qty'   => $group['qty'],
					'code'  => $violation['code'],
					'limit' => $violation['limit'],
				);
			}
		}
		return $found;
	}

	/**
	 * Total quantity of a group, optionally replacing one line's quantity
	 * (used when the shopper updates a line on the cart page).
	 *
	 * @param array<string, array{group: string, qty: int}> $lines        Lines keyed by cart item key.
	 * @param string                                        $group        Group key.
	 * @param string|null                                   $replace_key  Cart item key being changed.
	 * @param int                                           $replace_qty  New quantity for that line.
	 * @return int
	 */
	public static function group_quantity( array $lines, $group, $replace_key = null, $replace_qty = 0 ) {
		$total = 0;
		foreach ( $lines as $key => $line ) {
			if ( ! isset( $line['group'] ) || $line['group'] !== $group ) {
				continue;
			}
			$qty    = ( null !== $replace_key && (string) $key === (string) $replace_key ) ? (int) $replace_qty : (int) $line['qty'];
			$total += max( 0, $qty );
		}
		return $total;
	}

	/**
	 * Order-level violations.
	 *
	 * @param float                $value  Order value used for the limits (e.g. subtotal).
	 * @param int                  $items  Total number of items (sum of quantities).
	 * @param array<string, mixed> $limits min_value, max_value, min_items, max_items (0 = none).
	 * @return array<int, array{code: string, limit: float|int, current: float|int}>
	 */
	public static function order_violations( $value, $items, array $limits ) {
		$value = (float) $value;
		$items = (int) $items;
		$found = array();

		if ( $items <= 0 ) {
			return $found; // Empty carts are never "invalid".
		}

		$min_value = isset( $limits['min_value'] ) ? max( 0.0, (float) $limits['min_value'] ) : 0.0;
		$max_value = isset( $limits['max_value'] ) ? max( 0.0, (float) $limits['max_value'] ) : 0.0;
		$min_items = isset( $limits['min_items'] ) ? Rule::to_limit( $limits['min_items'] ) : 0;
		$max_items = isset( $limits['max_items'] ) ? Rule::to_limit( $limits['max_items'] ) : 0;

		// Compare money in cents to avoid float noise such as 49.999999.
		$value_cents = (int) round( $value * 100 );

		if ( $min_value > 0 && $value_cents < (int) round( $min_value * 100 ) ) {
			$found[] = array(
				'code'    => self::BELOW_MIN_VALUE,
				'limit'   => $min_value,
				'current' => $value,
			);
		}
		if ( $max_value > 0 && $value_cents > (int) round( $max_value * 100 ) ) {
			$found[] = array(
				'code'    => self::ABOVE_MAX_VALUE,
				'limit'   => $max_value,
				'current' => $value,
			);
		}
		if ( $min_items > 0 && $items < $min_items ) {
			$found[] = array(
				'code'    => self::BELOW_MIN_ITEMS,
				'limit'   => $min_items,
				'current' => $items,
			);
		}
		if ( $max_items > 0 && $items > $max_items ) {
			$found[] = array(
				'code'    => self::ABOVE_MAX_ITEMS,
				'limit'   => $max_items,
				'current' => $items,
			);
		}

		return $found;
	}
}
