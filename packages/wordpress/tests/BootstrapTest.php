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

final class BootstrapTest extends TestCase {
	public static bool $admin;
	public static bool $network;
	public static array $hooks = [];

	public function test_frontend_and_multisite_never_register_actions(): void {
		define( 'ABSPATH', __DIR__ . '/' );
		foreach ( [ [ false, false ], [ true, true ] ] as [ self::$admin, self::$network ] ) {
			require dirname( __DIR__ ) . '/debugora.php';
			self::assertSame( [], self::$hooks );
		}
	}
}
