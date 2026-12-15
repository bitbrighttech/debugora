<?php
/**
 * Plain text export, intentionally independent of free-form log fields.
 *
 * @package Debugora
 */

namespace Debugora;

final class Report {
	public static function build( array $sample, int $timestamp, string $wordpress, bool $debug, bool $logging ): string {
		$lines = array(
			'Debugora ' . DEBUGORA_VERSION,
			'WordPress ' . ( preg_match( '/^\d+\.\d+(?:\.\d+)?$/D', $wordpress ) ? $wordpress : 'unknown' ),
			'PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
			'Analysis UTC ' . gmdate( 'Y-m-d H:i:s', $timestamp ),
			'WP_DEBUG ' . ( $debug ? 'on' : 'off' ),
			'WP_DEBUG_LOG ' . ( $logging ? 'on' : 'off' ),
			'Bytes read ' . (int) $sample['bytes'],
			'Partial or adjusted sample ' . ( $sample['limited'] ? 'yes' : 'no' ),
			'Sample occurrences',
		);
		foreach ( Log_Parser::SEVERITIES as $severity ) {
			$lines[] = $severity . ' ' . (int) $sample['counts'][ $severity ];
		}
		$lines[] = $sample['hidden'] ? 'Recent groups only' : 'Sample groups';
		foreach ( $sample['groups'] as $group ) {
			if ( in_array( $group['severity'], Log_Parser::SEVERITIES, true ) &&
				in_array( $group['source'], Log_Parser::SOURCES, true ) ) {
				$lines[] = sprintf( '%s | inferred %s | %d', $group['severity'], $group['source'], $group['count'] );
			}
		}
		return implode( "\n", $lines ) . "\n";
	}
}
