<?php
/**
 * Runs only through bin/test-upgrade-path.sh, one WordPress process per plugin version.
 *
 * @package Formwright
 */

require_once __DIR__ . '/class-fw-user-config-runner.php';
require_once dirname( __DIR__, 2 ) . '/user-configs/loader.php';
require_once dirname( __DIR__, 2 ) . '/user-configs/normaliser.php';

class UpgradePathTest extends WP_UnitTestCase {

	public static function tear_down_after_class() {
		// Core's default teardown deletes all posts and fixture users. The next phase needs them.
	}

	public function fw_factory() {
		return self::factory();
	}

	public function fw_go_to( $url ) {
		$this->go_to( $url );
	}

	public function test_upgrade_config() {
		$phase = getenv( 'FW_UPGRADE_PHASE' );
		$dir   = getenv( 'FW_UPGRADE_CACHE' );
		$slug  = getenv( 'FW_UPGRADE_CONFIG' );
		$this->assertTrue( defined( 'FORMWRIGHT_USER_CONFIGS_BOOTSTRAP' ) && $phase && $dir && $slug );
		$this->assertSame( getenv( in_array( $phase, [ 'previous', 'downgraded' ], true ) ? 'FW_PREVIOUS_VERSION' : 'FW_UPGRADE_VERSION' ), FORMWRIGHT_VERSION );

		$config = FW_User_Config_Loader::load( $slug );
		$runner = new FW_User_Config_Runner( $this );
		$result = $runner->upgrade( $config, $phase, $dir );
		$this->assertSame( [], $result['failures'], implode( "\n", $result['failures'] ) );

		if ( 'upgraded' === $phase ) {
			$snapshots = FW_User_Config_Loader::dir() . '/snapshots/';
			foreach ( $result['outputs'] as $path => $text ) {
				$this->assertSame( file_get_contents( $snapshots . $path ), $text, 'S14 ' . $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Committed fixture.
			}
		}
		self::commit_transaction();
	}
}
