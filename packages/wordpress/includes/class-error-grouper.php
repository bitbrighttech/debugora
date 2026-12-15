<?php
/**
 * Aggregate exact matches in log order.
 *
 * @package Debugora
 */

namespace Debugora;

final class Error_Grouper {
	public const MAX_GROUPS = 100;

	public static function analyze( array $log ): array {
		$parsed = Log_Parser::parse( $log['data'], $log['tail'] );
		$counts = array_fill_keys( Log_Parser::SEVERITIES, 0 );
		$groups = array();
		$hidden = false;

		foreach ( array_reverse( $parsed['entries'] ) as $index => $entry ) {
			++$counts[ $entry['severity'] ];
			$key = $entry;
			unset( $key['time'] );
			// Never merge incomplete entries merely because their prefixes match.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Deterministic, framework-independent encoding.
			$id = $entry['cut'] ? $index : hash( 'sha256', json_encode( $key, JSON_INVALID_UTF8_SUBSTITUTE ) );
			if ( isset( $groups[ $id ] ) ) {
				++$groups[ $id ]['count'];
				if ( '' !== $entry['time'] ) {
					$groups[ $id ]['first'] = $entry['time'];
					if ( '' === $groups[ $id ]['latest'] ) {
						$groups[ $id ]['latest'] = $entry['time'];
					}
				}
			} elseif ( count( $groups ) < self::MAX_GROUPS ) {
				$groups[ $id ] = array(
					'count'  => 1,
					'first'  => $entry['time'],
					'latest' => $entry['time'],
				) + $entry;
			} else {
				$hidden = true;
			}
		}
		return array(
			'bytes'   => strlen( $log['data'] ),
			'lines'   => $parsed['lines'],
			'limited' => $parsed['limited'],
			'hidden'  => $hidden,
			'counts'  => $counts,
			'groups'  => array_values( $groups ),
		);
	}
}
