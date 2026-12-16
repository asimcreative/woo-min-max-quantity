<?php
/**
 * Checks that uninstall.php removes every option and meta key the plugin
 * declares in Settings.
 *
 * uninstall.php declares a function, so each test runs in its own process.
 *
 * @package AsimSaleem\WooMinMaxQuantity
 */

namespace AsimSaleem\WooMinMaxQuantity\Tests\Unit;

use AsimSaleem\WooMinMaxQuantity\Settings;
use PHPUnit\Framework\TestCase;

final class UninstallTest extends TestCase {

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_single_site_removes_all_options_and_meta() {
		$this->load_stubs();
		$GLOBALS['wmmq_test_multisite'] = false;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$expected_options = array();
		foreach ( array_keys( Settings::option_defaults() ) as $option ) {
			$expected_options[] = '0:' . $option;
		}
		$this->assertEqualsCanonicalizing( $expected_options, $GLOBALS['wmmq_test_deleted_options'] );
		$this->assertEqualsCanonicalizing( Settings::meta_keys(), $GLOBALS['wmmq_test_deleted_meta'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_multisite_cleans_every_site() {
		$this->load_stubs();
		$GLOBALS['wmmq_test_multisite'] = true;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$count = count( Settings::option_defaults() );
		$this->assertCount( 2 * $count, $GLOBALS['wmmq_test_deleted_options'] );
		$this->assertContains( '2:' . Settings::GLOBAL_MIN, $GLOBALS['wmmq_test_deleted_options'] );
		$this->assertCount( 2 * count( Settings::meta_keys() ), $GLOBALS['wmmq_test_deleted_meta'] );
	}

	private function load_stubs() {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', dirname( __DIR__ ) . '/' );
		}
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'woo-min-max-quantity/woo-min-max-quantity.php' );
		}
		require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';
		require_once dirname( __DIR__ ) . '/stubs/uninstall-stubs.php';
		$GLOBALS['wmmq_test_deleted_options'] = array();
		$GLOBALS['wmmq_test_deleted_meta']    = array();
		$GLOBALS['wmmq_test_blog']            = 0;
	}
}
