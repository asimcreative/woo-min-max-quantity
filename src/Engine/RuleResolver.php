<?php
/**
 * Combines global, product and variation rules.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Decides which rule applies.
 *
 * Precedence is per field: a variation value wins over the product value,
 * which wins over the global value. A product can opt out of the global
 * rules entirely; that also applies to its variations.
 */
final class RuleResolver {

	/**
	 * Effective rule.
	 *
	 * @param Rule      $global_rule    Store-wide defaults.
	 * @param Rule      $product        Product (or parent product) rule.
	 * @param Rule|null $variation      Variation rule, when resolving a variation.
	 * @param bool      $exclude_global Whether the product ignores global rules.
	 * @return Rule
	 */
	public static function resolve( Rule $global_rule, Rule $product, $variation = null, $exclude_global = false ) {
		$layers = array();
		if ( $variation instanceof Rule ) {
			$layers[] = $variation;
		}
		$layers[] = $product;
		if ( ! $exclude_global ) {
			$layers[] = $global_rule;
		}

		$values = array(
			'min'  => 0,
			'max'  => 0,
			'step' => 0,
		);
		foreach ( array_keys( $values ) as $field ) {
			foreach ( $layers as $layer ) {
				$value = $layer->{$field}();
				if ( $value > 0 ) {
					$values[ $field ] = $value;
					break;
				}
			}
		}

		return Rule::from_array( $values );
	}

	/**
	 * Cart grouping key for a line.
	 *
	 * Lines of a variable product are counted together ("any mix of sizes")
	 * when the product asks for it and the variation has no rule of its own.
	 * Everything else is counted per product or per variation.
	 *
	 * @param int       $product_id   Product ID (parent for variations).
	 * @param int       $variation_id Variation ID, 0 for simple products.
	 * @param Rule|null $variation    The variation's own rule.
	 * @param bool      $combine      Whether the parent combines its variations.
	 * @return string
	 */
	public static function group_key( $product_id, $variation_id, $variation = null, $combine = false ) {
		$product_id   = (int) $product_id;
		$variation_id = (int) $variation_id;

		if ( $variation_id <= 0 ) {
			return 'p:' . $product_id;
		}
		$own = $variation instanceof Rule && ! $variation->is_empty();
		if ( $combine && ! $own ) {
			return 'p:' . $product_id;
		}
		return 'v:' . $variation_id;
	}
}
