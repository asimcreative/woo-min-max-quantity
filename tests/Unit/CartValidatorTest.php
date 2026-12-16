<?php
/**
 * Cart validation tests.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Tests\Unit;

use AsimSaleem\WooMinMaxQuantity\Engine\CartValidator as CV;
use AsimSaleem\WooMinMaxQuantity\Engine\QuantityValidator as QV;
use AsimSaleem\WooMinMaxQuantity\Engine\Rule;
use PHPUnit\Framework\TestCase;

final class CartValidatorTest extends TestCase {

	public function test_lines_of_the_same_group_are_summed() {
		$rule  = new Rule( 10 );
		$lines = array(
			array( 'group' => 'p:1', 'name' => 'T-shirt', 'qty' => 4, 'rule' => $rule ),
			array( 'group' => 'p:1', 'name' => 'T-shirt', 'qty' => 6, 'rule' => $rule ),
		);
		$this->assertSame( array(), CV::line_violations( $lines ) );

		$lines[1]['qty'] = 5;
		$this->assertSame(
			array(
				array(
					'group' => 'p:1',
					'name'  => 'T-shirt',
					'qty'   => 9,
					'code'  => QV::BELOW_MIN,
					'limit' => 10,
				),
			),
			CV::line_violations( $lines )
		);
	}

	public function test_groups_are_validated_separately() {
		$lines = array(
			array( 'group' => 'v:11', 'name' => 'Mug - Red', 'qty' => 3, 'rule' => new Rule( 0, 2 ) ),
			array( 'group' => 'v:12', 'name' => 'Mug - Blue', 'qty' => 2, 'rule' => new Rule( 0, 2 ) ),
			array( 'group' => 'p:20', 'name' => 'Screws', 'qty' => 7, 'rule' => new Rule( 0, 0, 5 ) ),
		);
		$found = CV::line_violations( $lines );
		$this->assertSame( array( 'v:11', 'p:20' ), array_column( $found, 'group' ) );
		$this->assertSame( array( QV::ABOVE_MAX, QV::NOT_MULTIPLE ), array_column( $found, 'code' ) );
	}

	public function test_malformed_lines_are_skipped() {
		$lines = array(
			array( 'group' => 'p:1', 'qty' => 99 ),
			array( 'name' => 'x', 'rule' => new Rule( 5 ) ),
			array( 'group' => 'p:2', 'qty' => 99, 'rule' => 'not a rule' ),
		);
		$this->assertSame( array(), CV::line_violations( $lines ) );
	}

	public function test_group_quantity_with_a_replaced_line() {
		$lines = array(
			'a' => array( 'group' => 'p:1', 'qty' => 4 ),
			'b' => array( 'group' => 'p:1', 'qty' => 6 ),
			'c' => array( 'group' => 'p:2', 'qty' => 100 ),
		);
		$this->assertSame( 10, CV::group_quantity( $lines, 'p:1' ) );
		$this->assertSame( 7, CV::group_quantity( $lines, 'p:1', 'b', 3 ) );
		$this->assertSame( 4, CV::group_quantity( $lines, 'p:1', 'b', 0 ) );
		$this->assertSame( 0, CV::group_quantity( $lines, 'p:9' ) );
	}

	public function test_order_limits() {
		$limits = array(
			'min_value' => 50,
			'max_value' => 500,
			'min_items' => 2,
			'max_items' => 20,
		);

		$this->assertSame( array(), CV::order_violations( 120.0, 5, $limits ) );
		$this->assertSame( array( CV::BELOW_MIN_VALUE, CV::BELOW_MIN_ITEMS ), array_column( CV::order_violations( 20, 1, $limits ), 'code' ) );
		$this->assertSame( array( CV::ABOVE_MAX_VALUE, CV::ABOVE_MAX_ITEMS ), array_column( CV::order_violations( 999, 25, $limits ), 'code' ) );
	}

	public function test_order_limits_report_limit_and_current_value() {
		$found = CV::order_violations( 30, 3, array( 'min_value' => '49.99' ) );
		$this->assertSame(
			array(
				array(
					'code'    => CV::BELOW_MIN_VALUE,
					'limit'   => 49.99,
					'current' => 30.0,
				),
			),
			$found
		);
	}

	public function test_money_is_compared_in_cents() {
		$this->assertSame( array(), CV::order_violations( 0.1 + 0.2, 1, array( 'min_value' => 0.3 ) ) );
		$this->assertSame( array(), CV::order_violations( 50.00, 1, array( 'max_value' => 50 ) ) );
	}

	public function test_empty_cart_and_unset_limits_pass() {
		$this->assertSame( array(), CV::order_violations( 0, 0, array( 'min_value' => 50 ) ) );
		$this->assertSame( array(), CV::order_violations( 10, 1, array() ) );
		$this->assertSame( array(), CV::order_violations( 10, 1, array( 'min_items' => 'abc' ) ) );
	}
}
