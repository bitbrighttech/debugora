<?php
/**
 * Deterministic PHP log parser.
 *
 * @package Debugora
 */

namespace Debugora;

final class Log_Parser {
	public const SEVERITIES = array( 'fatal', 'parse', 'warning', 'notice', 'deprecated', 'unknown' );
	public const SOURCES    = array( 'plugin', 'theme', 'core', 'unknown' );
	public const MAX_LINES  = 4000;
	private const MAX_TEXT  = 4096;

	/**
	 * Scan backwards first so newline floods cannot allocate millions of elements.
	 */
	public static function parse( string $data, bool $tail ): array {
		$end     = strlen( $data );
		$lines   = array();
		$limited = $tail;
		$partial = ! str_ends_with( $data, "\n" );
		$reverse = strrev( $data );
		$cursor  = ! $partial && $end ? 1 : 0;
		for ( $i = 0; $cursor < $end && $i < self::MAX_LINES; ++$i ) {
			$next = strpos( $reverse, "\n", $cursor );
			if ( false === $next && $tail ) {
				break;
			}
			$next    = false === $next ? $end : $next;
			$length  = $next - $cursor;
			$limited = $limited || $length > self::MAX_TEXT;
			$raw     = substr( $data, $end - $next, min( self::MAX_TEXT, $length ) );
			// Flag malformed records before trim() can discard NUL or vertical tab.
			$lines[] = array(
				trim( $raw ),
				$length > self::MAX_TEXT || ( 0 === $cursor && $partial ) || false !== strpbrk( $raw, "\0\v" ),
			);
			$cursor  = $next + 1;
		}

		$limited = $limited || $cursor < $end || ( $partial && $end );
		$entries = array();
		$current = null;
		foreach ( array_reverse( $lines ) as list( $line, $cut ) ) {
			if ( '' === $line ) {
				continue;
			}
			// JSON substitution handles invalid UTF-8 without requiring mbstring.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Framework-independent parser.
			$clean = json_decode( json_encode( $line, JSON_INVALID_UTF8_SUBSTITUTE ), true );
			$cut   = $cut || $clean !== $line;
			$time  = '';
			if ( preg_match( '/^\[((\d{2}-[A-Z][a-z]{2}-\d{4} \d{2}:\d{2}:\d{2})(?: UTC| GMT| [+-]\d{4})?)\]\s*/', $clean, $match ) &&
				self::valid_time( $match[2] ) ) {
				$time  = $match[1];
				$clean = substr( $clean, strlen( $match[0] ) );
			}
			if ( preg_match( '/^(?:PHP\s+)?(?:Stack trace:|Call Stack:|#\d+\b|thrown in |Next \S+|Caused by:|\d+\.\s+\S+\(.*\))/i', $clean ) ) {
				if ( null === $current ) {
					$limited = true;
					continue;
				}
				$text               = $current['context'] . $clean . "\n";
				$current['context'] = substr( $text, 0, self::MAX_TEXT );
				// A byte cap can split the last UTF-8 character of an otherwise valid trace.
				if ( strlen( $text ) > self::MAX_TEXT ) {
					$current['context'] = preg_replace( '/(?:[\xc2-\xf4]|[\xe0-\xf4][\x80-\xbf]|[\xf0-\xf4][\x80-\xbf]{2})$/D', '', $current['context'] ) ?? '';
				}
				$current['cut'] = $current['cut'] || $cut || strlen( $text ) > self::MAX_TEXT;
				$limited        = $limited || $current['cut'];
				continue;
			}
			if ( null !== $current ) {
				$entries[] = $current;
			}
			$current = self::entry( $clean, $time, $cut );
			$limited = $limited || $cut;
		}
		if ( null !== $current ) {
			$entries[] = $current;
		}
		return array(
			'entries' => $entries,
			'lines'   => count( $lines ),
			'limited' => $limited,
		);
	}

	private static function valid_time( string $value ): bool {
		$format = 'd-M-Y H:i:s';
		$date   = \DateTimeImmutable::createFromFormat( $format, $value, new \DateTimeZone( 'UTC' ) );
		return $date && $date->format( $format ) === $value;
	}

	private static function entry( string $line, string $time, bool $cut ): array {
		$severity = 'unknown';
		if ( preg_match( '/^(?:PHP\s+)?(?:Core |Compile |Recoverable )?(Fatal error|Parse error|Warning|Notice|Deprecated)\s*:\s*/i', $line, $match ) ) {
			$severity = strtolower( explode( ' ', $match[1] )[0] );
			$line     = substr( $line, strlen( $match[0] ) );
		}
		$file   = '';
		$number = '';
		$split  = strrpos( $line, ' in ' );
		if ( ! $cut && false !== $split && preg_match( '~^((?:[a-zA-Z]:[\\\\/]|/|wp-).+?)(?: on line |:)(\d{1,10})$~', substr( $line, $split + 4 ), $match ) ) {
			list( , $file, $number ) = $match;
			$line                    = substr( $line, 0, $split );
		}
		return array(
			'time'     => $time,
			'severity' => $severity,
			'message'  => $line,
			'file'     => $file,
			'line'     => $number,
			'source'   => self::source( $file ),
			'context'  => '',
			'cut'      => $cut,
		);
	}

	private static function source( string $file ): string {
		$path = '/' . ltrim( str_replace( '\\', '/', $file ), '/' );
		if ( str_contains( $path, '/../' ) || str_contains( $path, '/./' ) || substr_count( $path, '/wp-content/' ) > 1 ) {
			return 'unknown';
		}
		if ( preg_match( '~/wp-content/(plugins|mu-plugins|themes)/[^/]+~', $path, $match ) ) {
			return 'themes' === $match[1] ? 'theme' : 'plugin';
		}
		if ( ! str_contains( $path, '/wp-content/' ) && preg_match( '~/wp-(?:admin|includes)/.+\.php$~', $path ) ) {
			return 'core';
		}
		return 'unknown';
	}
}
