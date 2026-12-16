<?php
/**
 * Uninstall: remove the plugin's options and the quantity rules stored on
 * products and variations.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete everything for the current site.
 *
 * @return void
 */
function wmmq_uninstall_site() {
	$options = array(
		'wmmq_global_min',
		'wmmq_global_max',
		'wmmq_global_step',
		'wmmq_min_order_value',
		'wmmq_max_order_value',
		'wmmq_order_value_tax',
		'wmmq_min_order_items',
		'wmmq_max_order_items',
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}

	$meta_keys = array( '_wmmq_min', '_wmmq_max', '_wmmq_step', '_wmmq_exclude_global', '_wmmq_combine_variations' );
	foreach ( $meta_keys as $meta_key ) {
		delete_post_meta_by_key( $meta_key );
	}
}

if ( is_multisite() ) {
	$wmmq_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wmmq_site_ids as $wmmq_site_id ) {
		switch_to_blog( (int) $wmmq_site_id );
		wmmq_uninstall_site();
		restore_current_blog();
	}
} else {
	wmmq_uninstall_site();
}
