<?php
/**
 * Project one original sample index onto shareable diagnostic clues.
 *
 * @package Debugora
 */

namespace Debugora;

final class Context_Builder {
	// Fixed English prompt copy, separate from filtered translations and displayed text.
	private const FINDINGS = array(
		'upload.limits.uploads_disabled'              => array( 'PHP file uploads disabled', 'Confirm hosting policy before enabling uploads. Retest with a small allowed file.' ),
		'upload.limits.post_below_file'               => array( 'Request limit below file limit', 'Allow for form overhead. Test a smaller upload and confirm supported limits with the host.' ),
		'php.extensions.no_image_extension'           => array( 'Neither GD nor Imagick loaded', 'Check Media Handling in Site Health. Test thumbnail generation before assuming image editing fails.' ),
		'components.minimums.minimum_not_met'         => array( 'Declared minimum version not met', 'Review declared minimums and test compatible versions on staging. This does not establish a conflict.' ),
		'cron.overdue.events_overdue'                 => array( 'Scheduled work over one hour late', 'Check the site time zone, scheduler and Site Health. The identity and cause of delayed tasks are unknown.' ),
		'https.configuration.mixed_schemes'           => array( 'Website address schemes differ', 'Confirm the certificate and proxy setup before testing consistent addresses and redirects on staging.' ),
		'https.configuration.production_http'         => array( 'HTTP addresses with a production label', 'Confirm the deployment and actual HTTPS support before changing addresses. The label can be a default.' ),
		'filesystem.uploads.negative_permission_hint' => array( 'Uploads folder may be read-only', 'Ask the host to verify storage and least-privilege access. No write test ran.' ),
		'debug.configuration.production_display'      => array( 'Error display configured on a production-labelled site', 'Confirm the deployment and prevent public error display. Actual exposure was not tested.' ),
	);

	public static function supports_check( string $id ): bool {
		foreach ( self::FINDINGS as $key => $copy ) {
			if ( str_starts_with( $key, $id . '.' ) ) {
				return true;
			}
		}
		return false;
	}

	public static function eligible( array $row ): bool {
		return isset( self::FINDINGS[ $row['id'] . '.' . $row['finding'] ] )
			&& in_array( $row['status'], array( 'warning', 'informational' ), true );
	}

	/** Only the immutable, freshly evaluated row can supply evidence. Never use rendered labels. */
	public static function finding( Site_Diagnostics $scan, string $id, string $symptom ): ?array {
		$row = $scan->results[ $id ] ?? null;
		if ( ! $row || ! self::eligible( $row ) || ( '' !== $symptom && ! in_array( $symptom, $row['symptoms'], true ) ) ) {
			return null;
		}
		list( $title, $review ) = self::FINDINGS[ $id . '.' . $row['finding'] ];
		$keys                   = match ( $id ) {
			'upload.limits' => array( 'enabled', 'file', 'post', 'wordpress' ),
			'php.extensions' => array( 'php', 'gd', 'imagick' ),
			'components.minimums' => array( 'installed', 'required', 'checked', 'unknown', 'shortfalls', 'affected' ),
			'cron.overdue' => array( 'entries', 'overdue', 'disabled' ),
			'https.configuration' => array( 'home', 'site', 'type' ),
			'filesystem.uploads' => array( 'writable' ),
			'debug.configuration' => array( 'debug', 'display' ),
			default => array(),
		};
		$evidence = array_intersect_key( $row['evidence'], array_flip( $keys ) );
		if ( 'upload.limits' === $id ) {
			$evidence = array(
				'uploads_enabled'              => $evidence['enabled'],
				'upload_max_filesize_bytes'    => $evidence['file'],
				'post_max_size_bytes'          => $evidence['post'],
				'wordpress_upload_limit_bytes' => $evidence['wordpress'],
			);
		} elseif ( 'cron.overdue' === $id ) {
			$evidence['traffic_trigger_disabled'] = $evidence['disabled'];
			unset( $evidence['disabled'] );
		}
		$data = array(
			'check'          => $id,
			'title'          => $title,
			'status'         => $row['status'],
			'observations'   => $evidence,
			'local_guidance' => $review,
		);
		if ( '' !== $symptom ) {
			$data['reported_symptom'] = $symptom;
		}
		if ( $row['limitations'] ) {
			$data['limitations'] = $row['limitations'];
		}
		return $data;
	}

	public static function build( array $sample, mixed $index, array $environment ): ?array {
		$groups = $sample['groups'] ?? null;
		if ( ! is_array( $groups ) || count( $groups ) > Error_Grouper::MAX_GROUPS || ! array_is_list( $groups ) ||
			! is_int( $index ) || ! is_array( $groups[ $index ] ?? null ) ||
			! is_bool( $sample['limited'] ?? null ) || ! is_bool( $sample['hidden'] ?? null ) ) {
			return null;
		}

		$group = $groups[ $index ];
		if ( ! in_array( $group['severity'] ?? null, Log_Parser::SEVERITIES, true ) ||
			! is_int( $group['count'] ?? null ) || $group['count'] < 1 || $group['count'] > Log_Parser::MAX_LINES ||
			! is_bool( $group['cut'] ?? null ) || ! is_string( $group['message'] ?? null ) || strlen( $group['message'] ) > 4096 ) {
			return null;
		}

		$data     = array(
			'php'                 => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
			'severity'            => $group['severity'],
			'sample_occurrences'  => $group['count'],
			'partial_or_adjusted' => $sample['limited'],
			'recent_groups_only'  => $sample['hidden'],
		);
		$versions = array(
			'wordpress' => $environment['wordpress'] ?? null,
			'debugora'  => DEBUGORA_VERSION,
		);
		foreach ( $versions as $key => $value ) {
			if ( is_string( $value ) && preg_match( '/^[1-9][0-9]{0,2}\.[0-9]{1,3}(?:\.[0-9]{1,3})?$/D', $value ) ) {
				$data[ $key ] = $value;
			}
		}
		foreach ( array( 'WP_DEBUG', 'WP_DEBUG_LOG', 'WP_DEBUG_DISPLAY' ) as $flag ) {
			if ( is_bool( $environment[ $flag ] ?? null ) ) {
				$data[ $flag ] = $environment[ $flag ];
			}
		}

		if ( ! $group['cut'] && 'unknown' !== $group['severity'] ) {
			$message = self::message( Privacy::message( $group ) );
			if ( null !== $message ) {
				$data['masked_message'] = $message;
			}
		}

		$source = $group['source'] ?? null;
		if ( ! $group['cut'] && 'unknown' !== $source && in_array( $source, Log_Parser::SOURCES, true ) ) {
			$data['inferred_source'] = $source;
			$location                = self::location( $group['file'] ?? null, $source );
			if ( null !== $location ) {
				$data['masked_location'] = $location;
				$line                    = $group['line'] ?? null;
				if ( is_string( $line ) && preg_match( '/^[1-9][0-9]{0,8}$/D', $line ) ) {
					$data['line'] = (int) $line;
				}
			}
		}
		return $data;
	}

	/**
	 * Even after dashboard masking, variable arguments can be unlabelled secrets.
	 * Return only recognized diagnostic phrases, never a captured argument.
	 */
	private static function message( string $masked ): ?string {
		if ( preg_match( '/^Function [a-z0-9_]{1,128}(?:\(\))? is deprecated\b/i', $masked ) ) {
			return 'Deprecated function [details hidden]';
		}
		if ( preg_match( '/^Allowed memory size of .{1,64} bytes exhausted\b/i', $masked ) ) {
			return 'Memory exhausted [details hidden]';
		}
		if ( preg_match( '/^(?:include|require)(?:_once)?\(/i', $masked ) ) {
			return 'File inclusion [details hidden]';
		}
		$phrases = array(
			'Undefined array key',
			'Undefined variable',
			'Undefined property',
			'Undefined index',
			'Trying to access array offset',
			'Attempt to read property',
			'Call to undefined function',
			'Call to undefined method',
			'Call to a member function',
			'Too few arguments',
			'Allowed memory size',
			'Maximum execution time',
			'Cannot modify header information',
			'Cannot redeclare',
			'Failed opening required',
			'Creation of dynamic property',
			'Unsupported operand types',
			'Division by zero',
			'syntax error',
			'Unclosed',
			'TypeError',
			'ArgumentCountError',
		);
		foreach ( $phrases as $phrase ) {
			if ( preg_match( '/^(?:Uncaught (?:Error: )?)?' . preg_quote( $phrase, '/' ) . '\b/i', $masked ) ) {
				return $phrase . ' [details hidden]';
			}
		}
		return null;
	}

	/**
	 * Validate the entire path lexically. Keep only conventional directory
	 * markers and common filenames. Never resolve or open a logged path.
	 */
	private static function location( mixed $file, string $source ): ?string {
		if ( ! is_string( $file ) || strlen( $file ) > 512 ) {
			return null;
		}
		$path    = str_replace( '\\', '/', $file );
		$segment = '[A-Za-z0-9_-]{1,64}';
		$pattern = '~^(?:(?:[A-Za-z]:)?/(?:' . $segment . '/){0,12})?'
			. '(wp-admin|wp-includes|wp-content/(?:plugins|mu-plugins|themes))/'
			. '((?:' . $segment . '/){0,8})(' . $segment . '\.php)$~D';
		if ( ! preg_match( $pattern, $path, $parts ) ||
			1 !== preg_match_all( '~(?:^|/)wp-(?:content|admin|includes)(?=/)~', $path ) ) {
			return null;
		}
		$category = match ( $parts[1] ) {
			'wp-content/themes' => 'theme',
			'wp-content/plugins', 'wp-content/mu-plugins' => 'plugin',
			default => 'core',
		};
		if ( $category !== $source ) {
			return null;
		}
		$name = in_array( $parts[3], array( 'functions.php', 'index.php', 'plugin.php', 'class-wp-hook.php' ), true ) ? $parts[3] : '[file].php';
		return $parts[1] . '/' . str_repeat( '[dir]/', substr_count( $parts[2], '/' ) ) . $name;
	}
}
