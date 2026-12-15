<?php
namespace Debugora\Tests;

use Debugora\{Error_Grouper, Log_Parser, Privacy, Report};
use PHPUnit\Framework\TestCase;

final class PrivacyTest extends TestCase {
	public function test_malformed_edges_cannot_be_trimmed_into_visible_messages(): void {
		$data = "Notice: ordinary\r\nNotice: zxCanaryNull\0\nWarning: zxCanaryVertical\v\r\n";
		$sample = Error_Grouper::analyze( [ 'data' => $data, 'tail' => false ] );
		self::assertSame( [ '[MESSAGE HIDDEN]', '[MESSAGE HIDDEN]', 'ordinary' ], array_map( Privacy::message( ... ), $sample['groups'] ) );
		self::assertTrue( $sample['limited'] );
	}

	public function test_dashboard_and_report_are_separate_projections(): void {
		$data = file_get_contents( __DIR__ . '/fixtures/canaries.txt' );
		$data .= "Warning: zxCanaryBroken\xff\nWarning: zxCanaryNull\0body\nNotice: zxCanaryOversize" . str_repeat( 'x', 5000 ) . "\n";
		$sample = Error_Grouper::analyze( [ 'data' => $data, 'tail' => false ] );
		$text = implode( "\n", array_map( Privacy::message( ... ), $sample['groups'] ) );
		self::assertDoesNotMatchRegularExpression( '/zxCanary|192\.0\.2|2001:db8|555-0198|example\.invalid|eyJhb/', $text );
		self::assertStringContainsString( 'Пример π', $text );
		self::assertStringContainsString( 'Broken callback', $text );
		self::assertSame( 2, substr_count( $text, 'Checkout failed [PASSWORD HIDDEN]' ) );
		self::assertSame( array_sum( $sample['counts'] ), array_sum( array_column( $sample['groups'], 'count' ) ) );
		foreach ( [ 'EMAIL', 'IP', 'TOKEN', 'API KEY', 'SENSITIVE VALUE', 'MESSAGE', 'URL', 'PHONE' ] as $type ) {
			self::assertStringContainsString( "[$type HIDDEN]", $text );
		}

		$report = Report::build( $sample, 1234, '7.2', true, false );
		self::assertDoesNotMatchRegularExpression( '/zxCanary|192\.0|2001:db8|555-0198|example|eyJhb|Checkout|Пример|Broken|script|Trace|\.php|Stack|[a-f0-9]{64}/', $report );
		foreach ( $sample['groups'] as &$group ) {
			foreach ( array_diff( array_keys( $group ), [ 'severity', 'source', 'count' ] ) as $field ) {
				$group[ $field ] = 'replacement';
			}
		}
		unset( $group );
		self::assertSame( $report, Report::build( $sample, 1234, '7.2', true, false ) );
	}

	public function test_fail_closed_and_keep_ordinary_context(): void {
		$mask = static fn( string $text ) => Privacy::message( [ 'message' => $text, 'severity' => 'warning', 'cut' => false ] );
		self::assertSame( 'Ordinary callback failure', $mask( 'Ordinary callback failure' ) );
		self::assertSame( 'Failed [PASSWORD HIDDEN]', $mask( 'Failed password="alpha@example.invalid two words"' ) );
		foreach ( [ "\xff", "two\nlines", "tab\there", "bidi\u{202E}", str_repeat( 'x', 4097 ) ] as $unsafe ) {
			self::assertSame( '[MESSAGE HIDDEN]', $mask( $unsafe ) );
		}
		$before = ini_set( 'pcre.backtrack_limit', '1' );
		try {
			self::assertSame( '[MESSAGE HIDDEN]', $mask( 'Broken password = zxCanary' ) );
		} finally {
			ini_set( 'pcre.backtrack_limit', $before );
		}
	}

	public function test_order_formats_sources_and_limits(): void {
		$data = "[10-Jan-2026 10:00:00 UTC] PHP Core Warning: one\n[09-Jan-2026 11:00:00 UTC] Warning: one\n";
		$data .= "[33-Feb-2026 25:60:00 UTC] Notice: invalid\nPHP Recoverable fatal error: fail in /srv/wp-content/mu-plugins/test.php:32\n";
		$data .= "Notice: suspect in /srv/wp-content/themes/../wp-includes/test.php:1\n";
		$data .= "PHP Compile Warning: x\nStack trace:\n#0 " . str_repeat( 'α', 2000 ) . "\n#1 " . str_repeat( 'b', 200 ) . "\n";
		$sample = Error_Grouper::analyze( [ 'data' => $data, 'tail' => false ] );
		[ $trace, $suspect, $fatal, $invalid, $pair ] = $sample['groups'];
		self::assertTrue( $trace['cut'] );
		self::assertSame( 4096, strlen( $trace['context'] ) );
		$split = Log_Parser::parse( "Warning: example\n#0 " . str_repeat( 'α', 2046 ) . "π\n", false );
		self::assertSame( '#0 ' . str_repeat( 'α', 2046 ), $split['entries'][0]['context'] );
		self::assertSame( 'unknown', $suspect['source'] );
		self::assertSame( 'plugin', $fatal['source'] );
		self::assertSame( 'fatal', $fatal['severity'] );
		self::assertSame( '', $invalid['time'] );
		self::assertSame( '10-Jan-2026 10:00:00 UTC', $pair['first'] );
		self::assertSame( '09-Jan-2026 11:00:00 UTC', $pair['latest'] );
		self::assertSame( 2, $pair['count'] );

		$data = "Notice: newest\n" . implode( "\n", range( 1, 4500 ) ) . "\nNotice: newest\n";
		$sample = Error_Grouper::analyze( [ 'data' => $data, 'tail' => false ] );
		self::assertSame( Log_Parser::MAX_LINES, $sample['lines'] );
		self::assertSame( 4000, array_sum( $sample['counts'] ) );
		self::assertCount( 100, $sample['groups'] );
		self::assertTrue( $sample['hidden'] && $sample['limited'] );
		$report = Report::build( $sample, 100, '6.6', false, true );
		self::assertStringContainsString( "unknown 3999\nRecent groups only", $report );
		self::assertSame( 100, substr_count( $report, '| inferred ' ) );
	}
}
