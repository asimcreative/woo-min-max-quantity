<?php
/**
 * Quantity validation tests.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Tests\Unit;

use AsimSaleem\WooMinMaxQuantity\Engine\QuantityValidator as QV;
use AsimSaleem\WooMinMaxQuantity\Engine\Rule;
use PHPUnit\Framework\TestCase;

final class QuantityValidatorTest extends TestCase {

	private static function codes( array $violations ) {
		return array_column( $violations, 'code' );
	}

	public function test_valid_quantity_has_no_violations() {
		$this->assertSame( array(), QV::violations( 6, new Rule( 2, 10, 2 ) ) );
	}

	public function test_empty_rule_never_complains() {
		$this->assertSame( array(), QV::violations( 9999, new Rule() ) );
	}

	public function test_zero_quantity_is_ignored() {
		$this->assertSame( array(), QV::violations( 0, new Rule( 5 ) ) );
	}

	public function test_below_minimum() {
		$this->assertSame( array( array( 'code' => QV::BELOW_MIN, 'limit' => 3 ) ), QV::violations( 2, new Rule( 3 ) ) );
	}

	public function test_above_maximum() {
		$this->assertSame( array( array( 'code' => QV::ABOVE_MAX, 'limit' => 4 ) ), QV::violations( 5, new Rule( 0, 4 ) ) );
	}

	public function test_not_a_multiple() {
		$this->assertSame( array( array( 'code' => QV::NOT_MULTIPLE, 'limit' => 6 ) ), QV::violations( 8, new Rule( 0, 0, 6 ) ) );
	}

	public function test_limits_are_normalized_before_checking() {
		// min 5 with step 6 really means min 6; max 20 with step 6 means 18.
		$this->assertSame( array( QV::BELOW_MIN, QV::NOT_MULTIPLE ), self::codes( QV::violations( 5, new Rule( 5, 0, 6 ) ) ) );
		$this->assertSame( array(), QV::violations( 6, new Rule( 5, 0, 6 ) ) );
		$this->assertSame( array( QV::ABOVE_MAX ), self::codes( QV::violations( 18 + 6, new Rule( 0, 20, 6 ) ) ) );
		$this->assertSame( array( QV::ABOVE_MAX, QV::NOT_MULTIPLE ), self::codes( QV::violations( 20, new Rule( 0, 20, 6 ) ) ) );
	}

	public function test_several_violations_at_once() {
		$this->assertSame(
			array( QV::BELOW_MIN, QV::NOT_MULTIPLE ),
			self::codes( QV::violations( 3, new Rule( 4, 0, 4 ) ) )
		);
	}

	public function test_min_and_step_checks_can_be_skipped() {
		$rule = new Rule( 10, 20, 5 );
		$this->assertSame( array(), QV::violations( 3, $rule, false, false ) );
		$this->assertSame( array( QV::ABOVE_MAX ), self::codes( QV::violations( 23, $rule, false, false ) ) );
	}

	/**
	 * @dataProvider nearest
	 *
	 * @param int   $qty      Requested.
	 * @param int[] $rule     min, max, step.
	 * @param int   $expected Nearest valid.
	 */
	public function test_nearest_valid( $qty, array $rule, $expected ) {
		$this->assertSame( $expected, QV::nearest_valid( $qty, new Rule( $rule[0], $rule[1], $rule[2] ) ) );
	}

	public static function nearest() {
		return array(
			'raised to minimum'     => array( 1, array( 3, 0, 0 ), 3 ),
			'rounded up to step'    => array( 7, array( 0, 0, 6 ), 12 ),
			'step implies minimum'  => array( 1, array( 0, 0, 6 ), 6 ),
			'capped at maximum'     => array( 50, array( 0, 10, 0 ), 10 ),
			'capped at step max'    => array( 25, array( 0, 20, 6 ), 18 ),
			'already valid'         => array( 12, array( 6, 24, 6 ), 12 ),
			'zero becomes one'      => array( 0, array( 0, 0, 0 ), 1 ),
		);
	}
}
