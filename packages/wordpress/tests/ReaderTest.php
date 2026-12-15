<?php
namespace Debugora\Tests;

use Debugora\{Log_Reader, Error_Grouper};
use PHPUnit\Framework\TestCase;

final class ReaderTest extends TestCase {
	private string $base;
	private string $path;

	protected function setUp(): void {
		$this->base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'debugora-' . bin2hex( random_bytes( 8 ) );
		mkdir( $this->base, 0700 );
		$this->path = $this->base . DIRECTORY_SEPARATOR . 'debug.log';
	}

	protected function tearDown(): void {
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
