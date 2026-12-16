<?php
/**
 * Rule precedence tests.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Tests\Unit;

use AsimSaleem\WooMinMaxQuantity\Engine\Rule;
use AsimSaleem\WooMinMaxQuantity\Engine\RuleResolver;
use PHPUnit\Framework\TestCase;

final class RuleResolverTest extends TestCase {

	public function test_global_rule_applies_when_product_sets_nothing() {
		$rule = RuleResolver::resolve( new Rule( 2, 50, 0 ), new Rule() );
		$this->assertSame( array( 'min' => 2, 'max' => 50, 'step' => 0 ), $rule->to_array() );
	}

	public function test_product_fields_override_global_fields_individually() {
		$rule = RuleResolver::resolve( new Rule( 2, 50, 0 ), new Rule( 0, 10, 0 ) );
		$this->assertSame( array( 'min' => 2, 'max' => 10, 'step' => 0 ), $rule->to_array() );
	}

	public function test_variation_overrides_product_and_global() {
		$rule = RuleResolver::resolve( new Rule( 1, 100, 0 ), new Rule( 5, 0, 5 ), new Rule( 0, 20, 0 ) );
		$this->assertSame( array( 'min' => 5, 'max' => 20, 'step' => 5 ), $rule->to_array() );
	}

	public function test_excluded_products_ignore_global_rules() {
		$rule = RuleResolver::resolve( new Rule( 2, 50, 2 ), new Rule( 0, 3, 0 ), null, true );
		$this->assertSame( array( 'min' => 0, 'max' => 3, 'step' => 0 ), $rule->to_array() );
	}

	public function test_group_keys() {
		$this->assertSame( 'p:10', RuleResolver::group_key( 10, 0 ) );
		$this->assertSame( 'v:11', RuleResolver::group_key( 10, 11 ) );
		$this->assertSame( 'p:10', RuleResolver::group_key( 10, 11, new Rule(), true ), 'Combined variations share the parent group.' );
		$this->assertSame( 'v:11', RuleResolver::group_key( 10, 11, new Rule( 0, 4 ), true ), 'A variation with its own rule is counted alone.' );
		$this->assertSame( 'p:10', RuleResolver::group_key( 10, 11, null, true ) );
	}
}
