<?php
/**
 * Notice wording.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity;

use AsimSaleem\WooMinMaxQuantity\Engine\CartValidator;
use AsimSaleem\WooMinMaxQuantity\Engine\QuantityValidator;

defined( 'ABSPATH' ) || exit;

/**
 * Turns violation codes into shopper-facing notices.
 */
final class Messages {

	/**
	 * Notice for a quantity violation.
	 *
	 * @param array  $violation Violation with code and limit.
	 * @param string $name      Product name (plain text).
	 * @param int    $in_cart   Quantity in the cart; -1 to omit.
	 * @param bool   $adding    Whether the shopper is adding to the cart (changes the wording).
	 * @return string HTML.
	 */
	public static function quantity( array $violation, $name, $in_cart = -1, $adding = false ) {
		$product = '<strong>' . esc_html( $name ) . '</strong>';
		$limit   = (int) $violation['limit'];

		switch ( $violation['code'] ) {
			case QuantityValidator::BELOW_MIN:
				/* translators: 1: product name, 2: minimum quantity. */
				$message = sprintf( __( 'The minimum quantity for %1$s is %2$d.', 'woo-min-max-quantity' ), $product, $limit );
				break;
			case QuantityValidator::ABOVE_MAX:
				/* translators: 1: product name, 2: maximum quantity. */
				$message = sprintf( __( 'The maximum quantity for %1$s is %2$d.', 'woo-min-max-quantity' ), $product, $limit );
				break;
			case QuantityValidator::NOT_MULTIPLE:
				/* translators: 1: product name, 2: pack size. */
				$message = sprintf( __( '%1$s is sold in multiples of %2$d.', 'woo-min-max-quantity' ), $product, $limit );
				break;
			default:
				$message = '';
		}

		if ( '' !== $message && $in_cart > 0 ) {
			$message .= ' ' . ( $adding
				/* translators: %d: quantity already in the cart. */
				? sprintf( _n( 'You already have %d in your cart.', 'You already have %d in your cart.', $in_cart, 'woo-min-max-quantity' ), $in_cart )
				/* translators: %d: quantity in the cart. */
				: sprintf( _n( 'Your cart has %d.', 'Your cart has %d.', $in_cart, 'woo-min-max-quantity' ), $in_cart )
			);
		}

		/**
		 * Filter a quantity notice.
		 *
		 * @param string $message   Notice HTML.
		 * @param array  $violation Violation (code, limit).
		 * @param string $name      Product name.
		 */
		return (string) apply_filters( 'wmmq_quantity_message', $message, $violation, $name );
	}

	/**
	 * Notice for an order-level violation.
	 *
	 * @param array $violation Violation with code, limit and current.
	 * @return string HTML.
	 */
	public static function order( array $violation ) {
		switch ( $violation['code'] ) {
			case CartValidator::BELOW_MIN_VALUE:
				/* translators: 1: minimum order amount, 2: current amount. */
				$message = sprintf( __( 'The minimum order amount is %1$s. Your cart subtotal is %2$s.', 'woo-min-max-quantity' ), wc_price( $violation['limit'] ), wc_price( $violation['current'] ) );
				break;
			case CartValidator::ABOVE_MAX_VALUE:
				/* translators: 1: maximum order amount, 2: current amount. */
				$message = sprintf( __( 'The maximum order amount is %1$s. Your cart subtotal is %2$s.', 'woo-min-max-quantity' ), wc_price( $violation['limit'] ), wc_price( $violation['current'] ) );
				break;
			case CartValidator::BELOW_MIN_ITEMS:
				$message = sprintf(
					/* translators: 1: minimum number of items, 2: current number of items. */
					_n( 'Please add at least %1$d item to your cart. You currently have %2$d.', 'Please add at least %1$d items to your cart. You currently have %2$d.', (int) $violation['limit'], 'woo-min-max-quantity' ),
					(int) $violation['limit'],
					(int) $violation['current']
				);
				break;
			case CartValidator::ABOVE_MAX_ITEMS:
				$message = sprintf(
					/* translators: 1: maximum number of items, 2: current number of items. */
					_n( 'You can order at most %1$d item. You currently have %2$d.', 'You can order at most %1$d items. You currently have %2$d.', (int) $violation['limit'], 'woo-min-max-quantity' ),
					(int) $violation['limit'],
					(int) $violation['current']
				);
				break;
			default:
				$message = '';
		}

		/**
		 * Filter an order-level notice.
		 *
		 * @param string $message   Notice HTML.
		 * @param array  $violation Violation (code, limit, current).
		 */
		return (string) apply_filters( 'wmmq_order_message', $message, $violation );
	}
}
