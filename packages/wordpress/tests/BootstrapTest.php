<?php
namespace Debugora;

use PHPUnit\Framework\TestCase;

function is_admin(): bool {
	return BootstrapTest::$admin;
}
function is_multisite(): bool {
	return BootstrapTest::$network;
}
function add_action( string $hook, mixed $handler ): void {
	BootstrapTest::$hooks[] = $hook;
}

function add_filter( string $hook, mixed $handler ): void {
	BootstrapTest::$hooks[] = $hook;
}

final class BootstrapTest extends TestCase {
	public static bool $admin;
	public static bool $network;
	public static array $hooks = [];

	public function test_directory_stable_tag_matches_plugin_version(): void {
		$root    = dirname( __DIR__ );
		$version = preg_quote( DEBUGORA_VERSION, '/' );
		self::assertMatchesRegularExpression( '/^ \* Version: ' . $version . '\r?$/m', file_get_contents( $root . '/debugora.php' ) );
		self::assertStringContainsString( "define( 'DEBUGORA_VERSION', '" . DEBUGORA_VERSION . "' );", file_get_contents( $root . '/debugora.php' ) );
		self::assertMatchesRegularExpression( '/^Stable tag: ' . $version . '\r?$/m', file_get_contents( $root . '/readme.txt' ) );
	}

	public function test_frontend_and_multisite_never_register_diagnostics(): void {
		define( 'ABSPATH', __DIR__ . '/' );
		foreach ( [ [ false, false, [] ], [ true, true, [ 'plugin_row_meta' ] ] ] as [ self::$admin, self::$network, $expected ] ) {
			require dirname( __DIR__ ) . '/debugora.php';
			self::assertSame( $expected, self::$hooks );
		}
	}
}
