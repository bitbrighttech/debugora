<?php
namespace Debugora;

// Synchronize actual file changes just after the ordinary read, before fstat.
function stream_get_contents( $handle, $length ) {
	$data = \stream_get_contents( $handle, $length );
	if ( isset( Tests\ReaderTest::$duringRead ) ) {
		( Tests\ReaderTest::$duringRead )();
	}
	return $data;
}

namespace Debugora\Tests;

use Debugora\{Log_Reader, Error_Grouper};
use PHPUnit\Framework\TestCase;

final class ReaderTest extends TestCase {
	public static ?\Closure $duringRead = null;
	private string $base;
	private string $path;

	protected function setUp(): void {
		$this->base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'debugora-' . bin2hex( random_bytes( 8 ) );
		mkdir( $this->base, 0700 );
		$this->path = $this->base . DIRECTORY_SEPARATOR . 'debug.log';
	}

	protected function tearDown(): void {
		self::$duringRead = null;
		if ( is_dir( $this->path ) ) {
			rmdir( $this->path );
		} elseif ( file_exists( $this->path ) || is_link( $this->path ) ) {
			unlink( $this->path );
		}
		if ( file_exists( $this->base . '/other' ) ) {
			unlink( $this->base . '/other' );
		}
		rmdir( $this->base );
	}

	public function test_detection_and_no_custom_reads(): void {
		self::assertSame( 'missing', Log_Reader::read( $this->base, true )['state'] );
		touch( $this->path );
		self::assertSame( 'empty', Log_Reader::read( $this->base, 'true' )['state'] );
		self::assertSame( [ 'state' => 'custom' ], Log_Reader::read( $this->base, '../other' ) );
		self::assertSame( 'custom', Log_Reader::read( $this->base, 'php://memory' )['state'] );
		file_put_contents( $this->path, "Warning: test\n" );
		self::assertSame( 'ready', Log_Reader::read( $this->base, false )['state'] );
		self::assertSame( 'ready', Log_Reader::read( $this->base, $this->path )['state'] );
	}

	public function test_tail_and_rotation(): void {
		$data = str_repeat( 'a', Log_Reader::MAX_BYTES + 1 ) . "\nNotice: latest\n";
		file_put_contents( $this->path, $data );
		$log = Log_Reader::read( $this->base, true );
		self::assertSame( Log_Reader::MAX_BYTES, strlen( $log['data'] ) );
		self::assertTrue( $log['tail'] );
		self::assertSame( 'latest', Error_Grouper::analyze( $log )['groups'][0]['message'] );
		self::assertSame( $data, file_get_contents( $this->path ) );
		rename( $this->path, $this->base . '/other' );
		file_put_contents( $this->path, "new\n" );
		self::assertSame( "new\n", Log_Reader::read( $this->base, true )['data'] );
	}

	public function test_directory_rejected(): void {
		mkdir( $this->path );
		self::assertSame( 'unsafe', Log_Reader::read( $this->base, true )['state'] );
	}

	public function test_concurrent_changes_discard_the_sample(): void {
		foreach ( [ 'append', 'truncate', 'rotate' ] as $operation ) {
			file_put_contents( $this->path, "Notice: original\n" );
			self::$duringRead = function () use ( $operation ) {
				if ( 'rotate' === $operation ) {
					rename( $this->path, $this->base . '/other' );
					file_put_contents( $this->path, "Notice: replaced\n" );
				} else {
					file_put_contents( $this->path, 'x', 'append' === $operation ? FILE_APPEND : 0 );
				}
			};
			self::assertSame( [ 'state' => 'changed' ], Log_Reader::read( $this->base, true ), $operation );
		}
	}

	public function test_invalid_base_setting_and_nonregular_files(): void {
		file_put_contents( $this->path, 'synthetic' );
		self::assertSame( 'unreadable', Log_Reader::read( $this->path, true )['state'] );
		self::assertSame( 'custom', Log_Reader::read( $this->base, [] )['state'] );
		self::assertSame( 'custom', Log_Reader::read( $this->base, $this->base . '/../debug.log' )['state'] );
		if ( function_exists( 'posix_mkfifo' ) ) {
			if ( 0 !== posix_geteuid() ) {
				chmod( $this->path, 0000 );
				self::assertSame( 'unreadable', Log_Reader::read( $this->base, true )['state'] );
			}
			unlink( $this->path );
			self::assertTrue( posix_mkfifo( $this->path, 0600 ) );
			self::assertSame( 'unsafe', Log_Reader::read( $this->base, true )['state'] );
		}
	}

	public function test_links_rejected(): void {
		$target = $this->base . '/other';
		file_put_contents( $target, 'synthetic' );
		self::assertTrue( link( $target, $this->path ) );
		self::assertSame( 'unsafe', Log_Reader::read( $this->base, true )['state'] );
		unlink( $this->path );
		if ( @symlink( $target, $this->path ) ) {
			self::assertSame( 'unsafe', Log_Reader::read( $this->base, true )['state'] );
		} else {
			self::assertSame( 'Windows', PHP_OS_FAMILY, 'Unix CI must exercise symbolic links' );
		}
	}
}
