<?php
/**
 * Rule value object tests.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Tests\Unit;

use AsimSaleem\WooMinMaxQuantity\Engine\Rule;
use PHPUnit\Framework\TestCase;

final class RuleTest extends TestCase {

	/**
	 * @dataProvider limits
	 *
	 * @param mixed $input    Raw value.
	 * @param int   $expected Limit.
	 */
	public function test_to_limit( $input, $expected ) {
		$this->assertSame( $expected, Rule::to_limit( $input ) );
	}

	public static function limits() {
		return array(
			'int'          => array( 5, 5 ),
			'string'       => array( ' 12 ', 12 ),
			'decimal'      => array( '3.7', 3 ),
			'negative'     => array( -4, 0 ),
			'empty'        => array( '', 0 ),
			'text'         => array( 'ten', 0 ),
			'null'         => array( null, 0 ),
			'array'        => array( array( 1 ), 0 ),
		);
	}

	public function test_step_of_one_means_no_step() {
		$this->assertSame( 0, ( new Rule( 0, 0, 1 ) )->step() );
		$this->assertTrue( ( new Rule( 0, 0, 1 ) )->is_empty() );
	}

	public function test_from_array_and_to_array() {
		$rule = Rule::from_array(
			array(
				'min'  => '2',
				'max'  => 10,
				'step' => '2',
			)
		);
		$this->assertSame(
			array(
				'min'  => 2,
				'max'  => 10,
				'step' => 2,
			),
			$rule->to_array()
		);
		$this->assertTrue( Rule::from_array( array() )->is_empty() );
	}

	/**
	 * @dataProvider normalization
	 *
	 * @param int[] $input    min, max, step.
	 * @param int[] $expected min, max, step after normalization.
	 */
	public function test_normalized( array $input, array $expected ) {
		$rule = ( new Rule( $input[0], $input[1], $input[2] ) )->normalized();
		$this->assertSame( $expected, array( $rule->min(), $rule->max(), $rule->step() ) );
	}

	public static function normalization() {
		return array(
			'no step unchanged'            => array( array( 3, 10, 0 ), array( 3, 10, 0 ) ),
			'step sets minimum'            => array( array( 0, 0, 6 ), array( 6, 0, 6 ) ),
			'minimum rounded up'           => array( array( 5, 0, 6 ), array( 6, 0, 6 ) ),
			'maximum rounded down'         => array( array( 0, 20, 6 ), array( 6, 18, 6 ) ),
			'exact multiples kept'         => array( array( 12, 24, 6 ), array( 12, 24, 6 ) ),
			'maximum below minimum'        => array( array( 10, 5, 0 ), array( 10, 10, 0 ) ),
			'maximum below step'           => array( array( 0, 4, 6 ), array( 6, 6, 6 ) ),
			'empty stays empty'            => array( array( 0, 0, 0 ), array( 0, 0, 0 ) ),
		);
	}
}
