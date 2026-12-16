<?php
/**
 * Reads rules from options and product meta.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity;

use AsimSaleem\WooMinMaxQuantity\Engine\Rule;
use AsimSaleem\WooMinMaxQuantity\Engine\RuleResolver;
use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Bridge between WooCommerce data and the framework-free rule engine.
 */
final class RuleRepository {

	/**
	 * Cached global rule.
	 *
	 * @var Rule|null
	 */
	private $global_rule;

	/**
	 * Store-wide rule from the settings tab.
	 *
	 * @return Rule
	 */
	public function global_rule() {
		if ( null === $this->global_rule ) {
			$options = array();
			foreach ( array( Settings::GLOBAL_MIN, Settings::GLOBAL_MAX, Settings::GLOBAL_STEP ) as $name ) {
				$options[ $name ] = get_option( $name, '' );
			}
			$this->global_rule = Settings::global_rule( $options );
		}
		return $this->global_rule;
	}

	/**
	 * Order limits from the settings tab.
	 *
	 * @return array{min_value: float, max_value: float, min_items: int, max_items: int}
	 */
	public function order_limits() {
		$options = array();
		foreach ( array( Settings::MIN_ORDER_VALUE, Settings::MAX_ORDER_VALUE, Settings::MIN_ORDER_ITEMS, Settings::MAX_ORDER_ITEMS ) as $name ) {
			$options[ $name ] = get_option( $name, '' );
		}
		return Settings::order_limits( $options );
	}

	/**
	 * Rule stored on a product or variation itself (no inheritance).
	 *
	 * @param WC_Product $product Product or variation.
	 * @return Rule
	 */
	public function own_rule( WC_Product $product ) {
		return new Rule(
			$product->get_meta( Settings::META_MIN, true ),
			$product->get_meta( Settings::META_MAX, true ),
			$product->get_meta( Settings::META_STEP, true )
		);
	}

	/**
	 * Everything needed to apply rules to a product or variation.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array{rule: Rule, combined: bool, group: string, name: string}
	 */
	public function for_product( WC_Product $product ) {
		$parent = null;
		if ( $product->is_type( 'variation' ) && $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
		}

		if ( $product->is_sold_individually() ) {
			// WooCommerce already limits these to one per order.
			$info = array(
				'rule'     => new Rule(),
				'combined' => false,
				'group'    => RuleResolver::group_key( $parent ? $parent->get_id() : $product->get_id(), $parent ? $product->get_id() : 0 ),
				'name'     => $product->get_name(),
			);
		} elseif ( $parent instanceof WC_Product ) {
			$own      = $this->own_rule( $product );
			$combine  = 'yes' === $parent->get_meta( Settings::META_COMBINE, true );
			$exclude  = 'yes' === $parent->get_meta( Settings::META_EXCLUDE, true );
			$group    = RuleResolver::group_key( $parent->get_id(), $product->get_id(), $own, $combine );
			$combined = 0 === strpos( $group, 'p:' );

			$info = array(
				'rule'     => RuleResolver::resolve( $this->global_rule(), $this->own_rule( $parent ), $combined ? null : $own, $exclude ),
				'combined' => $combined,
				'group'    => $group,
				'name'     => $combined ? $parent->get_name() : $product->get_name(),
			);
		} else {
			$info = array(
				'rule'     => RuleResolver::resolve(
					$this->global_rule(),
					$this->own_rule( $product ),
					null,
					'yes' === $product->get_meta( Settings::META_EXCLUDE, true )
				),
				'combined' => $product->is_type( 'variable' ) && 'yes' === $product->get_meta( Settings::META_COMBINE, true ),
				'group'    => RuleResolver::group_key( $product->get_id(), 0 ),
				'name'     => $product->get_name(),
			);
		}

		/**
		 * Filter the quantity rule for a product or variation.
		 *
		 * @param Rule       $rule    Effective rule.
		 * @param WC_Product $product Product or variation.
		 * @param array      $info    Group key, name and whether variations are combined.
		 */
		$rule = apply_filters( 'wmmq_product_rule', $info['rule'], $product, $info );
		if ( $rule instanceof Rule ) {
			$info['rule'] = $rule;
		}

		return $info;
	}

	/**
	 * Current cart lines in the format the cart validator expects, keyed by
	 * cart item key.
	 *
	 * @return array<string, array{group: string, name: string, qty: int, rule: Rule, combined: bool}>
	 */
	public function cart_lines() {
		$lines = array();
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $lines;
		}
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( empty( $item['data'] ) || ! $item['data'] instanceof WC_Product ) {
				continue;
			}
			$info          = $this->for_product( $item['data'] );
			$lines[ $key ] = array(
				'group'    => $info['group'],
				'name'     => $info['name'],
				'qty'      => (int) $item['quantity'],
				'rule'     => $info['rule'],
				'combined' => $info['combined'],
			);
		}
		return $lines;
	}
}
