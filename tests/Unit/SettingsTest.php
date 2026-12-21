<?php
/**
 * Settings sanitizer tests.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Tests\Unit;

use AsimSaleem\WooMinMaxQuantity\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	public function test_sanitize_limit() {
		$this->assertSame( '5', Settings::sanitize_limit( '5' ) );
		$this->assertSame( '5', Settings::sanitize_limit( '5.9' ) );
		$this->assertSame( '', Settings::sanitize_limit( '0' ) );
		$this->assertSame( '', Settings::sanitize_limit( '-2' ) );
		$this->assertSame( '', Settings::sanitize_limit( 'abc' ) );
		$this->assertSame( '', Settings::sanitize_limit( '' ) );
	}

	/**
	 * @dataProvider amounts
	 *
	 * @param mixed  $input    Raw amount.
	 * @param string $expected Stored amount.
	 */
	public function test_sanitize_amount( $input, $expected ) {
		$this->assertSame( $expected, Settings::sanitize_amount( $input ) );
	}

	public static function amounts() {
		return array(
			'integer'             => array( '50', '50' ),
			'decimal'             => array( '49.99', '49.99' ),
			'decimal comma'       => array( '49,99', '49.99' ),
			'thousands separator' => array( '1,250.50', '1250.5' ),
			'lakh grouping'       => array( '1,00,000', '100000' ),
			'crore grouping'      => array( '1,25,00,000.50', '12500000.5' ),
			'point and comma'     => array( '1.250,50', '1250.5' ),
			'millions, comma'     => array( '1.250.000,75', '1250000.75' ),
			'broken grouping'     => array( '1,00,00', '' ),
			'spaces'              => array( ' 1 000 ', '1000' ),
			'zero means none'     => array( '0', '' ),
			'negative'            => array( '-10', '' ),
			'text'                => array( 'ten', '' ),
			'array'               => array( array( 5 ), '' ),
		);
	}

	public function test_sanitize_tax_basis() {
		$this->assertSame( 'incl', Settings::sanitize_tax_basis( 'incl' ) );
		$this->assertSame( 'excl', Settings::sanitize_tax_basis( 'excl' ) );
		$this->assertSame( 'excl', Settings::sanitize_tax_basis( 'anything' ) );
	}

	public function test_global_rule_from_options() {
		$rule = Settings::global_rule(
			array(
				Settings::GLOBAL_MIN  => '2',
				Settings::GLOBAL_MAX  => '',
				Settings::GLOBAL_STEP => '2',
			)
		);
		$this->assertSame( array( 'min' => 2, 'max' => 0, 'step' => 2 ), $rule->to_array() );
		$this->assertTrue( Settings::global_rule( array() )->is_empty() );
	}

	public function test_order_limits_from_options() {
		$this->assertSame(
			array(
				'min_value' => 49.99,
				'max_value' => 0.0,
				'min_items' => 3,
				'max_items' => 0,
			),
			Settings::order_limits(
				array(
					Settings::MIN_ORDER_VALUE => '49,99',
					Settings::MAX_ORDER_VALUE => '',
					Settings::MIN_ORDER_ITEMS => '3',
				)
			)
		);
	}

	public function test_every_option_has_a_default() {
		$this->assertArrayHasKey( Settings::ORDER_VALUE_TAX, Settings::option_defaults() );
		$this->assertCount( 8, Settings::option_defaults() );
		$this->assertCount( 5, Settings::meta_keys() );
	}

	public function test_order_limit_conflicts() {
		$this->assertSame( array(), Settings::order_limit_conflicts( Settings::order_limits( array() ) ) );
		$this->assertSame(
			array(),
			Settings::order_limit_conflicts(
				array(
					'min_value' => 50.0,
					'max_value' => 50.0,
					'min_items' => 2,
					'max_items' => 0,
				)
			)
		);
		$this->assertSame(
			array( 'value', 'items' ),
			Settings::order_limit_conflicts(
				Settings::order_limits(
					array(
						Settings::MIN_ORDER_VALUE => '100',
						Settings::MAX_ORDER_VALUE => '49.99',
						Settings::MIN_ORDER_ITEMS => '5',
						Settings::MAX_ORDER_ITEMS => '3',
					)
				)
			)
		);
	}
}
