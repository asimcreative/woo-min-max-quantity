<?php
/**
 * Option names, defaults and sanitizers.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity;

use AsimSaleem\WooMinMaxQuantity\Engine\Rule;

defined( 'ABSPATH' ) || exit;

/**
 * Store-wide settings live in individual options (the WooCommerce settings
 * API saves one option per field). Product and variation rules live in post
 * meta. This class is framework-free so the sanitizers can be unit tested.
 */
final class Settings {

	const GLOBAL_MIN      = 'wmmq_global_min';
	const GLOBAL_MAX      = 'wmmq_global_max';
	const GLOBAL_STEP     = 'wmmq_global_step';
	const MIN_ORDER_VALUE = 'wmmq_min_order_value';
	const MAX_ORDER_VALUE = 'wmmq_max_order_value';
	const ORDER_VALUE_TAX = 'wmmq_order_value_tax';
	const MIN_ORDER_ITEMS = 'wmmq_min_order_items';
	const MAX_ORDER_ITEMS = 'wmmq_max_order_items';
	const META_MIN        = '_wmmq_min';
	const META_MAX        = '_wmmq_max';
	const META_STEP       = '_wmmq_step';
	const META_EXCLUDE    = '_wmmq_exclude_global';
	const META_COMBINE    = '_wmmq_combine_variations';

	/**
	 * Every option the plugin stores, with its default.
	 *
	 * @return array<string, string>
	 */
	public static function option_defaults() {
		return array(
			self::GLOBAL_MIN      => '',
			self::GLOBAL_MAX      => '',
			self::GLOBAL_STEP     => '',
			self::MIN_ORDER_VALUE => '',
			self::MAX_ORDER_VALUE => '',
			self::ORDER_VALUE_TAX => 'excl',
			self::MIN_ORDER_ITEMS => '',
			self::MAX_ORDER_ITEMS => '',
		);
	}

	/**
	 * Post meta keys used on products and variations.
	 *
	 * @return string[]
	 */
	public static function meta_keys() {
		return array( self::META_MIN, self::META_MAX, self::META_STEP, self::META_EXCLUDE, self::META_COMBINE );
	}

	/**
	 * Whole-number limit for storage: "" when not set, otherwise a positive
	 * integer as a string (WooCommerce stores options and meta as strings).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_limit( $value ) {
		$limit = Rule::to_limit( $value );
		return $limit > 0 ? (string) $limit : '';
	}

	/**
	 * Money amount for storage: "" when not set, otherwise a non-negative
	 * decimal string with "." as separator. Accepts "," as decimal separator
	 * and the usual thousands grouping, including lakh and crore (1,00,000).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_amount( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( str_replace( array( ' ', "\xc2\xa0" ), '', (string) $value ) );
		if ( preg_match( '/^\d{1,3}(?:,\d{3})+(?:\.\d+)?$/', $value ) ) {
			$value = str_replace( ',', '', $value ); // 1,250.50
		} elseif ( preg_match( '/^\d{1,2}(?:,\d{2})+,\d{3}(?:\.\d+)?$/', $value ) ) {
			$value = str_replace( ',', '', $value ); // 1,00,000
		} elseif ( preg_match( '/^\d{1,3}(?:\.\d{3})+,\d+$/', $value ) ) {
			$value = str_replace( array( '.', ',' ), array( '', '.' ), $value ); // 1.250,50
		} elseif ( preg_match( '/^\d+,\d+$/', $value ) ) {
			$value = str_replace( ',', '.', $value ); // 49,99
		}
		if ( ! is_numeric( $value ) || (float) $value <= 0 ) {
			return '';
		}
		return rtrim( rtrim( number_format( (float) $value, 4, '.', '' ), '0' ), '.' );
	}

	/**
	 * Tax basis for the order value: "excl" or "incl".
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_tax_basis( $value ) {
		return 'incl' === $value ? 'incl' : 'excl';
	}

	/**
	 * Global rule from option values.
	 *
	 * @param array<string, mixed> $options Option values keyed by option name.
	 * @return Rule
	 */
	public static function global_rule( array $options ) {
		return new Rule(
			isset( $options[ self::GLOBAL_MIN ] ) ? $options[ self::GLOBAL_MIN ] : 0,
			isset( $options[ self::GLOBAL_MAX ] ) ? $options[ self::GLOBAL_MAX ] : 0,
			isset( $options[ self::GLOBAL_STEP ] ) ? $options[ self::GLOBAL_STEP ] : 0
		);
	}

	/**
	 * Order limits from option values, in the format CartValidator expects.
	 *
	 * @param array<string, mixed> $options Option values keyed by option name.
	 * @return array{min_value: float, max_value: float, min_items: int, max_items: int}
	 */
	public static function order_limits( array $options ) {
		$amount = static function ( $key ) use ( $options ) {
			$clean = self::sanitize_amount( isset( $options[ $key ] ) ? $options[ $key ] : '' );
			return '' === $clean ? 0.0 : (float) $clean;
		};
		return array(
			'min_value' => $amount( self::MIN_ORDER_VALUE ),
			'max_value' => $amount( self::MAX_ORDER_VALUE ),
			'min_items' => Rule::to_limit( isset( $options[ self::MIN_ORDER_ITEMS ] ) ? $options[ self::MIN_ORDER_ITEMS ] : 0 ),
			'max_items' => Rule::to_limit( isset( $options[ self::MAX_ORDER_ITEMS ] ) ? $options[ self::MAX_ORDER_ITEMS ] : 0 ),
		);
	}

	/**
	 * Order limits that no cart can satisfy: a maximum set below its
	 * minimum. With such settings every non-empty cart fails one check or
	 * the other, so nobody can check out.
	 *
	 * @param array<string, mixed> $limits Limits as returned by order_limits().
	 * @return string[] "value" and/or "items".
	 */
	public static function order_limit_conflicts( array $limits ) {
		$conflicts = array();
		foreach ( array( 'value', 'items' ) as $kind ) {
			$min = isset( $limits[ 'min_' . $kind ] ) ? (float) $limits[ 'min_' . $kind ] : 0.0;
			$max = isset( $limits[ 'max_' . $kind ] ) ? (float) $limits[ 'max_' . $kind ] : 0.0;
			if ( $min > 0 && $max > 0 && $max < $min ) {
				$conflicts[] = $kind;
			}
		}
		return $conflicts;
	}
}
