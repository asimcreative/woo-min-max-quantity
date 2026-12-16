/*
 * Applies the quantity step ("sold in groups of") when a shopper selects a
 * variation. WooCommerce already updates min and max from min_qty / max_qty;
 * this runs after it and adds the step plus a valid starting value.
 */
( function ( $ ) {
	'use strict';

	function nearestValid( value, min, max, step ) {
		value = Math.max( value || 1, min || 1 );
		if ( step > 1 ) {
			value = Math.ceil( value / step ) * step;
		}
		if ( max > 0 && value > max ) {
			value = max;
		}
		return value;
	}

	$( document ).on( 'found_variation', '.variations_form', function ( event, variation ) {
		var $input = $( this ).find( 'input.qty' );
		if ( ! $input.length || ! variation ) {
			return;
		}

		var step = parseInt( variation.wmmq_step, 10 ) || 1;
		var min = parseInt( variation.min_qty, 10 ) || 1;
		var max = parseInt( variation.max_qty, 10 ) || 0;

		if ( $input.data( 'wmmq-original-step' ) === undefined ) {
			$input.data( 'wmmq-original-step', $input.attr( 'step' ) || '1' );
		}

		$input.attr( 'step', step );
		$input.val( nearestValid( parseInt( $input.val(), 10 ), min, max, step ) ).trigger( 'change' );
	} );

	$( document ).on( 'reset_data', '.variations_form', function () {
		var $input = $( this ).find( 'input.qty' );
		var original = $input.data( 'wmmq-original-step' );
		if ( original !== undefined ) {
			$input.attr( 'step', original );
		}
	} );
}( jQuery ) );
