<?php
/**
 * Quantity rule value object.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * Minimum, maximum and step for one product, variation or group.
 *
 * Every value is a whole number. 0 means "no limit"; a step of 1 is the same
 * as no step. Immutable.
 */
final class Rule {

	/**
	 * Minimum quantity (0 = none).
	 *
	 * @var int
	 */
	private $min;

	/**
	 * Maximum quantity (0 = none).
	 *
	 * @var int
	 */
	private $max;

	/**
	 * Quantity step / "sold in groups of" (0 or 1 = none).
	 *
	 * @var int
	 */
	private $step;

	/**
	 * Constructor.
	 *
	 * @param mixed $min  Minimum.
	 * @param mixed $max  Maximum.
	 * @param mixed $step Step.
	 */
	public function __construct( $min = 0, $max = 0, $step = 0 ) {
		$this->min  = self::to_limit( $min );
		$this->max  = self::to_limit( $max );
		$this->step = self::to_limit( $step );
		if ( 1 === $this->step ) {
			$this->step = 0;
		}
	}

	/**
	 * Build from an array with optional "min", "max" and "step" keys.
	 *
	 * @param array $values Values.
	 * @return self
	 */
	public static function from_array( array $values ) {
		return new self(
			isset( $values['min'] ) ? $values['min'] : 0,
			isset( $values['max'] ) ? $values['max'] : 0,
			isset( $values['step'] ) ? $values['step'] : 0
		);
	}

	/**
	 * A non-negative whole number from user input; anything else is 0.
	 *
	 * @param mixed $value Value.
	 * @return int
	 */
	public static function to_limit( $value ) {
		if ( is_string( $value ) ) {
			$value = trim( $value );
		}
		if ( ! is_numeric( $value ) ) {
			return 0;
		}
		return max( 0, (int) floor( (float) $value ) );
	}

	/**
	 * Minimum.
	 *
	 * @return int
	 */
	public function min() {
		return $this->min;
	}

	/**
	 * Maximum.
	 *
	 * @return int
	 */
	public function max() {
		return $this->max;
	}

	/**
	 * Step.
	 *
	 * @return int
	 */
	public function step() {
		return $this->step;
	}

	/**
	 * Whether the rule sets no limit at all.
	 *
	 * @return bool
	 */
	public function is_empty() {
		return 0 === $this->min && 0 === $this->max && 0 === $this->step;
	}

	/**
	 * A consistent version of the rule:
	 *
	 * - With a step, the minimum is rounded up to a multiple of the step (and
	 *   is at least one step), and the maximum is rounded down to a multiple.
	 * - When the maximum ends up below the minimum, the minimum wins.
	 *
	 * @return self
	 */
	public function normalized() {
		$min  = $this->min;
		$max  = $this->max;
		$step = $this->step;

		if ( $step > 1 ) {
			$min = max( $step, (int) ( ceil( $min / $step ) * $step ) );
			if ( $max > 0 ) {
				// Never round a real maximum down to 0, which would mean "no limit".
				$max = max( $step, (int) ( floor( $max / $step ) * $step ) );
			}
		}

		if ( $max > 0 && $max < $min ) {
			$max = $min;
		}

		return new self( $min, $max, $step );
	}

	/**
	 * Array form.
	 *
	 * @return array{min: int, max: int, step: int}
	 */
	public function to_array() {
		return array(
			'min'  => $this->min,
			'max'  => $this->max,
			'step' => $this->step,
		);
	}
}
