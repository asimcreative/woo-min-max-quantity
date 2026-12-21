<?php
/**
 * Quantity input args tests.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Tests\Unit;

use AsimSaleem\WooMinMaxQuantity\Engine\InputArgs;
use AsimSaleem\WooMinMaxQuantity\Engine\Rule;
use PHPUnit\Framework\TestCase;

final class InputArgsTest extends TestCase {

	/**
	 * WooCommerce defaults for a simple product page.
	 *
	 * @return array
	 */
	private static function product_args() {
		return array(
			'input_value' => 1,
			'min_value'   => 1,
			'max_value'   => -1,
			'step'        => 1,
		);
	}

	public function test_grouped_product_children_can_be_left_out() {
		// What the grouped product template passes for each child.
		$child = array(
			'input_name'  => 'quantity[42]',
			'input_value' => '',
			'min_value'   => 0,
			'max_value'   => 40,
			'step'        => 1,
			'placeholder' => '0',
		);

		$args = InputArgs::apply( $child, new Rule( 6, 24, 6 ) );
		$this->assertSame( '', $args['input_value'] );
		$this->assertSame( 0, $args['min_value'] );
		$this->assertSame( 24, $args['max_value'] );
		$this->assertSame( 6, $args['step'] );

		// A maximum alone must not preselect one of every child either.
		$args = InputArgs::apply( $child, new Rule( 0, 10 ) );
		$this->assertSame( '', $args['input_value'] );
		$this->assertSame( 0, $args['min_value'] );
	}

	public function test_empty_rule_leaves_args_untouched() {
		$this->assertSame( self::product_args(), InputArgs::apply( self::product_args(), new Rule() ) );
	}

	public function test_product_page_gets_min_max_step_and_a_valid_default() {
		$args = InputArgs::apply( self::product_args(), new Rule( 5, 50, 5 ) );
		$this->assertSame( 5, $args['min_value'] );
		$this->assertSame( 50, $args['max_value'] );
		$this->assertSame( 5, $args['step'] );
		$this->assertSame( 5, $args['input_value'] );
	}

	public function test_step_alone_sets_the_minimum() {
		$args = InputArgs::apply( self::product_args(), new Rule( 0, 0, 12 ) );
		$this->assertSame( 12, $args['min_value'] );
		$this->assertSame( 12, $args['step'] );
		$this->assertSame( 12, $args['input_value'] );
		$this->assertSame( -1, $args['max_value'] );
	}

	public function test_stock_limit_wins_over_a_higher_maximum() {
		$args              = self::product_args();
		$args['max_value'] = 8;
		$args              = InputArgs::apply( $args, new Rule( 0, 20 ) );
		$this->assertSame( 8, $args['max_value'] );
	}

	public function test_minimum_never_exceeds_available_stock() {
		$args              = self::product_args();
		$args['max_value'] = 3;
		$args              = InputArgs::apply( $args, new Rule( 10 ) );
		$this->assertSame( 3, $args['min_value'] );
		$this->assertSame( 3, $args['input_value'] );
	}

	public function test_combined_groups_only_get_the_maximum() {
		$args = InputArgs::apply( self::product_args(), new Rule( 10, 40, 5 ), false, true );
		$this->assertSame( 1, $args['min_value'] );
		$this->assertSame( 1, $args['step'] );
		$this->assertSame( 40, $args['max_value'] );
	}

	public function test_cart_inputs_only_get_attributes_the_current_value_satisfies() {
		$cart = array(
			'input_value' => 4,
			'min_value'   => 0,
			'max_value'   => -1,
			'step'        => 1,
		);

		$args = InputArgs::apply( $cart, new Rule( 2, 10, 2 ), true );
		$this->assertSame( 0, $args['min_value'], 'The cart keeps 0 so lines can be removed.' );
		$this->assertSame( 10, $args['max_value'] );
		$this->assertSame( 2, $args['step'] );
		$this->assertSame( 4, $args['input_value'], 'Cart quantities are never changed.' );

		$cart['input_value'] = 5;
		$args                = InputArgs::apply( $cart, new Rule( 0, 4, 2 ), true );
		$this->assertSame( -1, $args['max_value'], 'A line already above the maximum keeps a submittable input.' );
		$this->assertSame( 1, $args['step'], 'A line off the step grid keeps a submittable input.' );
	}
}
