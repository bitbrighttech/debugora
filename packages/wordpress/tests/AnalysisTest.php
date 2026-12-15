<?php
namespace Debugora\Tests;

use Debugora\{Admin, Log_Parser, Error_Grouper, Report};
use PHPUnit\Framework\TestCase;

final class AnalysisTest extends TestCase {
	private function analyze( string $data, bool $tail = false ): array {
		return Error_Grouper::analyze( compact( 'data', 'tail' ) );
	}

	public function test_original_manual_sample_totals_on_independent_synthetic_data(): void {
		$cases = [
			'Fatal error' => [ 3 ],
			'Parse error' => [ 2 ],
			'Warning'     => [ 11, 7, 4, 2 ],
			'Notice'      => [ 4, 4, 3, 1 ],
			'Deprecated'  => [ 4, 3, 1 ],
		];
		$data = '';
		$second = 0;
		foreach ( $cases as $severity => $groups ) {
			foreach ( $groups as $id => $count ) {
				for ( $i = 0; $i < $count; ++$i ) {
					$line = sprintf( '[01-Jan-2026 00:00:%02d UTC] PHP %s: Synthetic event %d ', $second++, $severity, $id );
					$data .= str_pad( $line, 'Notice' === $severity ? 190 : 191, '.' ) . "\n";
				}
			}
		}
		$sample = $this->analyze( $data );
		self::assertSame( 9396, $sample['bytes'] );
		self::assertSame( 49, array_sum( $sample['counts'] ) );
		self::assertSame( [ 3, 2, 24, 12, 8, 0 ], array_values( $sample['counts'] ) );
		self::assertCount( 13, $sample['groups'] );
		self::assertFalse( $sample['limited'] || $sample['hidden'] );
	}

	public function test_formats_and_log_order(): void {
		$sample = $this->analyze( file_get_contents( __DIR__ . '/fixtures/sample.txt' ) );
		self::assertFalse( $sample['limited'] );
		self::assertSame( [ 1, 1, 2, 1, 1, 1 ], array_values( $sample['counts'] ) );
		self::assertCount( 6, $sample['groups'] );
		$groups = array_column( $sample['groups'], null, 'severity' );
		self::assertSame( 'theme', $groups['parse']['source'] );
		self::assertSame( '51', $groups['parse']['line'] );
		self::assertSame( 'core', $groups['fatal']['source'] );
		self::assertStringContainsString( '#1 {main}', $groups['fatal']['context'] );
		self::assertSame( 'plugin', $groups['warning']['source'] );
		self::assertSame( 'Broken callback', $groups['warning']['message'] );
		self::assertSame( 2, $groups['warning']['count'] );
		self::assertSame( '09-Jan-2026 00:00:01 UTC', $groups['warning']['first'] );
		self::assertSame( '09-Jan-2026 00:00:03 UTC', $groups['warning']['latest'] );
		self::assertSame( '', $groups['notice']['first'] );
		self::assertSame( 'unknown', $groups['deprecated']['source'] );
	}

	public function test_conservative_fingerprints(): void {
		$data = "Notice: ID 1 in /test.php:2\nNotice: ID 1 in /test.php:3\nNotice: ID 2 in /test.php:2\nWarning: ID 1 in /test.php:2\nNotice: ID 1 in /other.php:2\nNotice: ID 1 in /test.php:2\n#0 different context\n";
		self::assertCount( 6, $this->analyze( $data )['groups'] );
		self::assertSame( 'unknown', $this->analyze( "Warning: plugins/foo in /var/plugins/a.php:1\n" )['groups'][0]['source'] );
	}

	public function test_repeated_groups_keep_counts_even_when_some_are_omitted(): void {
		$data = "Warning: newest\n";
		foreach ( range( 1, 110 ) as $id ) {
			$data .= "Notice: different $id\n";
		}
		$sample = $this->analyze( $data . "Warning: newest\n" );
		self::assertTrue( $sample['hidden'] );
		self::assertSame( 2, $sample['groups'][0]['count'] );
		self::assertSame( 112, array_sum( $sample['counts'] ) );
		self::assertSame( 101, array_sum( array_column( $sample['groups'], 'count' ) ) );
	}

	public function test_dashboard_order_preserves_report_and_disclosure_indices(): void {
		$data = "Warning: twice\nFatal error: fail\nParse error: syntax\n";
		$data .= "[09-Jan-2026 00:00:03 UTC] Warning: twice\nWarning: once\nNotice: note\nDeprecated: old\nunclassified\n";
		$sample = $this->analyze( $data );
		$original = $sample;
		$order = Admin::group_order( $sample['groups'] );
		self::assertSame( [ 6, 5, 4, 3, 2, 1, 0 ], $order );
		self::assertSame( 'twice', $sample['groups'][ $order[2] ]['message'] );
		self::assertSame( '', $sample['groups'][ $order[3] ]['latest'] );
		self::assertSame( $original, $sample );
		self::assertSame( Report::build( $original, 1234, '7.2', true, true ), Report::build( $sample, 1234, '7.2', true, true ) );
		self::assertSame( [ 0, 1 ], Admin::group_order( $this->analyze( "Warning: a\nWarning: b\n" )['groups'] ) );
	}

	public function test_timestamped_frames_are_only_context(): void {
		$data = "[01-Jan-2026 00:00:00 UTC] PHP Fatal error: failed\n[01-Jan-2026 00:00:01 UTC] PHP Stack trace:\n[01-Jan-2026 00:00:01 UTC] PHP   1. run() /srv/test.php:1\n[01-Jan-2026 00:00:01 UTC] #0 /test.php\n";
		$sample = $this->analyze( $data );
		self::assertCount( 1, $sample['groups'] );
		self::assertSame( 'failed', $sample['groups'][0]['message'] );
		self::assertStringContainsString( 'run()', $sample['groups'][0]['context'] );
		self::assertStringContainsString( '#0', $sample['groups'][0]['context'] );
		self::assertSame( 4000, $this->analyze( str_repeat( "Notice: test\n", 4001 ) )['counts']['notice'] );
	}

	public function test_cuts_invalid_encoding_and_orphans(): void {
		$sample = $this->analyze( "half\n#0 orphan\nNotice: a\xff\nPHP Warning: incomplete", true );
		self::assertTrue( $sample['limited'] );
		self::assertCount( 2, $sample['groups'] );
		self::assertTrue( $sample['groups'][0]['cut'] );
		self::assertSame( "a\u{FFFD}", $sample['groups'][1]['message'] );
		self::assertSame( [], $this->analyze( 'fragment', true )['groups'] );
		self::assertSame( [], $this->analyze( '' )['groups'] );
	}

	public function test_bounds(): void {
		$prefix = str_repeat( 'x', 5000 );
		$sample = $this->analyze( $prefix . "a\n" . $prefix . "b\n" );
		self::assertCount( 2, $sample['groups'] );
		self::assertSame( 4096, strlen( $sample['groups'][0]['message'] ) );
		$sample = $this->analyze( str_repeat( "\n", 2000000 ) . implode( "\n", range( 1, 200 ) ) . "\n" );
		self::assertTrue( $sample['limited'] );
		self::assertTrue( $sample['hidden'] );
		self::assertCount( 100, $sample['groups'] );
		self::assertSame( '200', $sample['groups'][0]['message'] );
		self::assertSame( 200, $sample['counts']['unknown'] );
	}

	public function test_report_is_an_allowlist(): void {
		$sample = $this->analyze( file_get_contents( __DIR__ . '/fixtures/private.txt' ) );
		self::assertStringContainsString( '<script>', $sample['groups'][0]['message'] );
		$sample['groups'][] = [ 'severity' => 'warning', 'source' => 'fake_cookie' ];
		$sample['counts']['leak'] = 'secret_marker';
		$report = Report::build( $sample, 100000, "6.6\nsecret_marker", true, true );
		self::assertStringContainsString( 'fatal | inferred plugin | 1', $report );
		self::assertStringContainsString( 'WordPress unknown', $report );
		self::assertDoesNotMatchRegularExpression( '~<|script|example|192\.0|https|token|FAKE|pass|cookie|secret|/|private|data\.php|leak|trace~i', $report );
	}
}
