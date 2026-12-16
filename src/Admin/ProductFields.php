<?php
/**
 * Product and variation edit fields.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Admin;

use AsimSaleem\WooMinMaxQuantity\RuleRepository;
use AsimSaleem\WooMinMaxQuantity\Settings;
use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the quantity rule fields to Product data → Inventory and to every
 * variation.
 *
 * Saving piggybacks on WooCommerce's own product save, which has already
 * checked the "woocommerce_meta_nonce" (or "save-variations" for variations
 * saved over Ajax) and the user's capability before these hooks fire.
 */
final class ProductFields {

	/**
	 * Rule source (for placeholders showing the inherited values).
	 *
	 * @var RuleRepository
	 */
	private $rules;

	/**
	 * Constructor.
	 *
	 * @param RuleRepository $rules Rule source.
	 */
	public function __construct( RuleRepository $rules ) {
		$this->rules = $rules;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_product_options_inventory_product_data', array( $this, 'render_product_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product' ) );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'render_variation_fields' ), 20, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( $this, 'save_variation' ), 10, 2 );
	}

	/**
	 * Placeholder describing what applies when the field is left empty.
	 *
	 * @param int $inherited Inherited value (0 = none).
	 * @return string
	 */
	private function placeholder( $inherited ) {
		return $inherited > 0
			/* translators: %d: inherited value. */
			? sprintf( __( 'Inherited: %d', 'woo-min-max-quantity' ), $inherited )
			: __( 'No limit', 'woo-min-max-quantity' );
	}

	/**
	 * Fields on the Inventory tab.
	 *
	 * @return void
	 */
	public function render_product_fields() {
		global $product_object;

		$product = $product_object instanceof WC_Product ? $product_object : null;
		$global  = $this->rules->global_rule();
		$value   = static function ( $key ) use ( $product ) {
			return $product ? (string) $product->get_meta( $key, true ) : '';
		};

		echo '<div class="options_group wmmq-product-fields">';
		printf( '<p class="form-field"><strong>%s</strong></p>', esc_html__( 'Quantity rules', 'woo-min-max-quantity' ) );

		$number_attrs = array(
			'min'  => '0',
			'step' => '1',
		);

		woocommerce_wp_text_input(
			array(
				'id'                => 'wmmq_min',
				'name'              => 'wmmq_min',
				'label'             => __( 'Minimum quantity', 'woo-min-max-quantity' ),
				'type'              => 'number',
				'value'             => $value( Settings::META_MIN ),
				'placeholder'       => $this->placeholder( $global->min() ),
				'desc_tip'          => true,
				'description'       => __( 'Smallest quantity a customer can buy. Leave empty to use the store-wide value.', 'woo-min-max-quantity' ),
				'custom_attributes' => $number_attrs,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'wmmq_max',
				'name'              => 'wmmq_max',
				'label'             => __( 'Maximum quantity', 'woo-min-max-quantity' ),
				'type'              => 'number',
				'value'             => $value( Settings::META_MAX ),
				'placeholder'       => $this->placeholder( $global->max() ),
				'desc_tip'          => true,
				'description'       => __( 'Largest quantity per order. Stock limits still apply.', 'woo-min-max-quantity' ),
				'custom_attributes' => $number_attrs,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'wmmq_step',
				'name'              => 'wmmq_step',
				'label'             => __( 'Sold in groups of', 'woo-min-max-quantity' ),
				'type'              => 'number',
				'value'             => $value( Settings::META_STEP ),
				'placeholder'       => $this->placeholder( $global->step() ),
				'desc_tip'          => true,
				'description'       => __( 'Quantity step. With 6, customers can buy 6, 12, 18 and so on.', 'woo-min-max-quantity' ),
				'custom_attributes' => $number_attrs,
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => 'wmmq_exclude_global',
				'name'        => 'wmmq_exclude_global',
				'label'       => __( 'Ignore store-wide rules', 'woo-min-max-quantity' ),
				'value'       => $value( Settings::META_EXCLUDE ),
				'description' => __( 'Only the values set on this product (and its variations) apply.', 'woo-min-max-quantity' ),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'            => 'wmmq_combine_variations',
				'name'          => 'wmmq_combine_variations',
				'label'         => __( 'Count variations together', 'woo-min-max-quantity' ),
				'value'         => $value( Settings::META_COMBINE ),
				'wrapper_class' => 'show_if_variable',
				'description'   => __( 'Apply the rules to the total of all variations in the cart (e.g. "at least 6 shirts, any mix of sizes"). Variations with their own rules are still counted separately.', 'woo-min-max-quantity' ),
			)
		);

		echo '</div>';
	}

	/**
	 * Save the product fields.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public function save_product( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified woocommerce_meta_nonce before this hook.
		$fields = array(
			Settings::META_MIN  => 'wmmq_min',
			Settings::META_MAX  => 'wmmq_max',
			Settings::META_STEP => 'wmmq_step',
		);
		foreach ( $fields as $meta_key => $input ) {
			$raw = isset( $_POST[ $input ] ) ? sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) : '';
			$this->set_or_delete( $product, $meta_key, Settings::sanitize_limit( $raw ) );
		}

		$this->set_or_delete( $product, Settings::META_EXCLUDE, isset( $_POST['wmmq_exclude_global'] ) ? 'yes' : '' );
		$this->set_or_delete( $product, Settings::META_COMBINE, isset( $_POST['wmmq_combine_variations'] ) && $product->is_type( 'variable' ) ? 'yes' : '' );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Fields inside each variation.
	 *
	 * @param int      $loop           Variation index.
	 * @param array    $variation_data Variation data (unused).
	 * @param \WP_Post $variation      Variation post.
	 * @return void
	 */
	public function render_variation_fields( $loop, $variation_data, $variation ) {
		$product = wc_get_product( $variation->ID );
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$parent    = wc_get_product( $product->get_parent_id() );
		$inherited = $parent instanceof WC_Product ? $this->rules->for_product( $parent )['rule'] : $this->rules->global_rule();

		$fields = array(
			'min'  => array( Settings::META_MIN, __( 'Minimum quantity', 'woo-min-max-quantity' ), $inherited->min(), 'form-row-first' ),
			'max'  => array( Settings::META_MAX, __( 'Maximum quantity', 'woo-min-max-quantity' ), $inherited->max(), 'form-row-last' ),
			'step' => array( Settings::META_STEP, __( 'Sold in groups of', 'woo-min-max-quantity' ), $inherited->step(), 'form-row-first' ),
		);

		foreach ( $fields as $suffix => $field ) {
			woocommerce_wp_text_input(
				array(
					'id'                => 'wmmq_variation_' . $suffix . '_' . $loop,
					'name'              => 'wmmq_variation_' . $suffix . '[' . $loop . ']',
					'label'             => $field[1],
					'type'              => 'number',
					'value'             => (string) $product->get_meta( $field[0], true ),
					'placeholder'       => $this->placeholder( $field[2] ),
					'wrapper_class'     => 'form-row ' . $field[3],
					'custom_attributes' => array(
						'min'  => '0',
						'step' => '1',
					),
				)
			);
		}
	}

	/**
	 * Save variation fields.
	 *
	 * @param WC_Product $variation Variation being saved.
	 * @param int        $loop      Variation index in the submitted form.
	 * @return void
	 */
	public function save_variation( $variation, $loop ) {
		if ( ! $variation instanceof WC_Product ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified the save-variations nonce before this hook.
		foreach ( array(
			'min'  => Settings::META_MIN,
			'max'  => Settings::META_MAX,
			'step' => Settings::META_STEP,
		) as $suffix => $meta_key ) {
			$input = 'wmmq_variation_' . $suffix;
			$raw   = isset( $_POST[ $input ][ $loop ] ) ? sanitize_text_field( wp_unslash( $_POST[ $input ][ $loop ] ) ) : '';
			$this->set_or_delete( $variation, $meta_key, Settings::sanitize_limit( $raw ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Store a value, or remove the meta when it is empty.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $key     Meta key.
	 * @param string     $value   Value.
	 * @return void
	 */
	private function set_or_delete( WC_Product $product, $key, $value ) {
		if ( '' === $value ) {
			$product->delete_meta_data( $key );
		} else {
			$product->update_meta_data( $key, $value );
		}
	}
}
