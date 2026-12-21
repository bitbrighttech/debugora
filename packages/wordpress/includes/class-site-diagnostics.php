<?php
/**
 * One bounded, ephemeral website scan. No log sample or dashboard dependency.
 *
 * @package Debugora
 */

namespace Debugora;

final class Site_Diagnostics {
	public const MAX_PLUGINS = 50;
	public const MAX_BUCKETS = 200;
	public const MAX_EVENTS  = 500;
	public const MAX_BYTES   = 65536;
	public const LIFETIME    = 1800;
	public const STATUSES    = array( 'critical', 'warning', 'unavailable', 'informational', 'passed' );

	private function __construct(
		public readonly array $results,
		public readonly array $summary,
	) {}

	/** The order also sets priority within each status. Expensive reads come last. */
	private static function checks(): array {
		return array(
			'wp.environment'        => array( __( 'WordPress environment', 'debugora' ), 'environment_known' ),
			'php.extensions'        => array( __( 'PHP and image extensions', 'debugora' ), 'image_support' ),
			'php.limits'            => array( __( 'Memory and execution limits', 'debugora' ), 'limits_known' ),
			'upload.limits'         => array( __( 'File upload limits', 'debugora' ), 'uploads_enabled_and_post_covers_file' ),
			'database.connection'   => array( __( 'Database connection metadata', 'debugora' ), 'metadata_available' ),
			'rest.availability'     => array( __( 'REST API availability', 'debugora' ), 'site_health_verification' ),
			'loopback.availability' => array( __( 'Loopback availability', 'debugora' ), 'site_health_verification' ),
			'https.configuration'   => array( __( 'HTTPS configuration', 'debugora' ), 'both_https' ),
			'filesystem.uploads'    => array( __( 'Uploads directory permissions', 'debugora' ), 'writable_hint' ),
			'debug.configuration'   => array( __( 'Debug configuration', 'debugora' ), 'avoid_production_display' ),
			'components.minimums'   => array( __( 'Plugin and theme requirements', 'debugora' ), 'declared_minimums_met' ),
			'cron.overdue'          => array( __( 'Scheduled work', 'debugora' ), 'no_events_over_one_hour_late' ),
		);
	}

	/** Inject observations and clocks so rules can run without WordPress or server I/O. */
	public static function scan( callable $read, ?int $now = null, ?callable $clock = null, ?string $only = null ): self {
		$now   ??= time();
		$clock ??= static fn() => function_exists( 'hrtime' ) ? hrtime( true ) : false;
		$start   = $clock();
		$expired = static function () use ( $clock, $start ): bool {
			$tick = $clock();
			return false === $start || false === $tick || $tick - $start >= 2000000000;
		};
		$results = array();
		// Recheck a finding with exactly the dependencies used during a full scan.
		$dependencies = match ( $only ) {
			'components.minimums' => array( 'wp.environment', 'php.extensions' ),
			'https.configuration', 'debug.configuration' => array( 'wp.environment' ),
			default => array(),
		};
		foreach ( self::checks() as $id => list( $title, $expected ) ) {
			if ( null !== $only && $id !== $only && ! in_array( $id, $dependencies, true ) ) {
				continue;
			}
			try {
				if ( in_array( $id, array( 'rest.availability', 'loopback.availability' ), true ) ) {
					$outcome = self::missing( 'site_health_required' );
				} elseif ( $expired() ) {
					$outcome = self::missing( 'time_budget' );
				} else {
					$input   = $read( $id, $expired );
					$outcome = $expired() ? self::missing( 'time_budget' ) : self::evaluate( $id, $input, $results, $now, $expired );
				}
			} catch ( \Throwable ) {
				$outcome = self::missing( 'read_failed' );
			}
			$results[ $id ] = array(
				'id'       => $id,
				'category' => 'php.limits' === $id ? 'resources' : explode( '.', $id )[0],
				'title'    => is_string( $title ) && strlen( $title ) <= 512 && '' !== $title ? $title : $id,
				'expected' => $expected,
				'guidance' => $id . '.' . $outcome['finding'],
			) + $outcome;
		}

		$summary  = self::summarize( $results );
		$priority = array_flip( self::STATUSES );
		uasort( $results, static fn( $a, $b ) => $priority[ $a['status'] ] <=> $priority[ $b['status'] ] );
		$scan = new self( $results, $summary );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Measure the complete snapshot without repairing data.
		$json = json_encode( $scan );
		if ( false === $json || strlen( $json ) > self::MAX_BYTES ) {
			// Fall back to stable labels on invalid translations. Never truncate evidence.
			foreach ( $results as $id => $row ) {
				$results[ $id ]['title'] = $id;
			}
			return new self( $results, $summary );
		}
		return $scan;
	}

	public static function summarize( array $results ): array {
		$summary = array_fill_keys( self::STATUSES, 0 );
		foreach ( $results as $row ) {
			++$summary[ $row['status'] ];
		}
		return $summary;
	}

	/** Symptoms are possible relationships only, never assertions about a user's experience. */
	private static function result( string $status, string $finding, array $evidence, array $limitations = array() ): array {
		$symptoms = match ( $finding ) {
			'uploads_disabled', 'negative_permission_hint' => array( 'upload_files' ),
			'post_below_file' => array( 'upload_files', 'resource_limits' ),
			'events_overdue' => array( 'scheduled_posts' ),
			'minimum_not_met' => array( 'component_compatibility' ),
			'mixed_schemes' => array( 'https', 'editor' ),
			'production_http' => array( 'https' ),
			'no_image_extension' => array( 'editor' ),
			default => array(),
		};
		return array(
			'status'      => $status,
			'finding'     => $finding,
			'evidence'    => $evidence,
			'symptoms'    => $symptoms,
			'limitations' => $limitations,
		);
	}

	private static function missing( string $reason = 'insufficient_data', array $evidence = array() ): array {
		return self::result( 'unavailable', $reason, $evidence, array( $reason ) );
	}

	private static function version( mixed $value ): ?string {
		if ( ! is_string( $value ) || ! preg_match( '/^[1-9]\d{0,2}(?:\.(?:0|[1-9]\d{0,2})){0,3}$/D', $value ) ) {
			return null;
		}
		return preg_replace( '/(?:\.0)+$/D', '', $value );
	}

	/** Reject ambiguous shorthand and overflow. Zero and unlimited are directive-specific. */
	private static function bytes( mixed $value ): ?int {
		if ( ! is_string( $value ) || ! preg_match( '/^(0|[1-9]\d{0,17})([KMG]?)$/iD', $value, $parts ) ) {
			return null;
		}
		$scale = match ( strtoupper( $parts[2] ) ) {
			'K' => 1024,
			'M' => 1048576,
			'G' => 1073741824,
			default => 1,
		};
		$amount = (int) $parts[1];
		return (string) $amount === $parts[1] && $amount <= intdiv( PHP_INT_MAX, $scale ) ? $amount * $scale : null;
	}

	private static function evaluate( string $id, array $input, array $results, int $now, callable $expired ): array {
		$type = $results['wp.environment']['evidence']['type'] ?? null;
		switch ( $id ) {
			case 'wp.environment':
				$wordpress = self::version( $input['wordpress'] ?? null );
				$type      = $input['type'] ?? null;
				$type      = in_array( $type, array( 'production', 'staging', 'development', 'local' ), true ) ? $type : null;
				$facts     = array(
					'wordpress' => $wordpress,
					'type'      => $type,
				);
				return $wordpress && $type ? self::result( 'informational', 'environment', $facts ) : self::missing( 'unknown_environment', $facts );

			case 'php.extensions':
				$php     = self::version( $input['php'] ?? null );
				$gd      = $input['gd'] ?? null;
				$imagick = $input['imagick'] ?? null;
				if ( ! $php || ! is_bool( $gd ) || ! is_bool( $imagick ) ) {
					return self::missing( 'unknown_extensions', compact( 'php' ) );
				}
				return self::result( 'informational', $gd || $imagick ? 'image_extension' : 'no_image_extension', compact( 'php', 'gd', 'imagick' ), array( 'loaded_only' ) );

			case 'php.limits':
				$facts = array();
				foreach ( array( 'memory', 'wp_memory', 'wp_max' ) as $key ) {
					$value         = $input[ $key ] ?? null;
					$facts[ $key ] = '-1' === $value ? 'unlimited' : self::bytes( $value );
				}
				$seconds          = $input['seconds'] ?? null;
				$facts['seconds'] = is_string( $seconds ) && preg_match( '/^(?:0|[1-9]\d{0,8})$/D', $seconds ) ? (int) $seconds : null;
				if ( 0 === $facts['seconds'] ) {
					$facts['seconds'] = 'unlimited';
				}
				return in_array( null, $facts, true ) ? self::missing( 'unknown_limits', $facts ) : self::result( 'informational', 'configured_limits', $facts, array( 'admin_request' ) );

			case 'upload.limits':
				return self::uploads( $input );

			case 'database.connection':
				return self::version( $input['version'] ?? null ) ? self::result( 'informational', 'metadata_available', array( 'metadata' => true ), array( 'metadata_only' ) ) : self::missing( 'metadata_unavailable' );

			case 'https.configuration':
				$home    = $input['home'] ?? null;
				$site    = $input['site'] ?? null;
				$schemes = array( 'http', 'https' );
				if ( ! in_array( $home, $schemes, true ) || ! in_array( $site, $schemes, true ) ||
					( 'https' === $home && 'https' === $site ) !== ( $input['secure'] ?? null ) ) {
					return self::missing( 'uncertain_schemes' );
				}
				$facts  = compact( 'home', 'site' );
				$limits = array( 'configuration_only' );
				if ( $home !== $site ) {
					return self::result( 'warning', 'mixed_schemes', $facts, $limits );
				}
				if ( 'https' === $home ) {
					return self::result( 'passed', 'both_https', $facts, $limits );
				}
				if ( ! $type ) {
					return self::missing( 'unknown_environment', $facts );
				}
				$facts['type'] = $type;
				return 'production' === $type ? self::result( 'warning', 'production_http', $facts, $limits ) : self::result( 'informational', 'nonproduction_http', $facts, $limits );

			case 'filesystem.uploads':
				$hint = $input['writable'] ?? null;
				if ( ! is_bool( $hint ) ) {
					return self::missing( 'unsupported_directory' );
				}
				return self::result( 'informational', $hint ? 'positive_permission_hint' : 'negative_permission_hint', array( 'writable' => $hint ), array( 'no_write_test' ) );

			case 'debug.configuration':
				return self::debug( $input, $type );

			case 'components.minimums':
				return self::components( $input, $results, $expired );

			case 'cron.overdue':
				return self::cron( $input, $now, $expired );
		}
		return self::missing();
	}

	private static function uploads( array $input ): array {
		$enabled = match ( $input['enabled'] ?? null ) {
			'1', 'On', 'on' => true,
			'', '0', 'Off', 'off' => false,
			default => null,
		};
		$file    = self::bytes( $input['file'] ?? null );
		$post    = self::bytes( $input['post'] ?? null );
		$wp      = $input['wordpress'] ?? null;
		$facts   = array(
			'enabled'   => $enabled,
			'file'      => $file,
			'post'      => 0 === $post ? 'unlimited' : $post,
			'wordpress' => is_int( $wp ) && $wp > 0 ? $wp : null,
		);
		$partial = null === $enabled || ! $file || null === $post || ! $facts['wordpress'];
		$limits  = $partial ? array( 'request_overhead', 'partial' ) : array( 'request_overhead' );
		if ( false === $enabled ) {
			return self::result( 'warning', 'uploads_disabled', $facts, $limits );
		}
		if ( $post && $file && $post < $file ) {
			return self::result( 'warning', 'post_below_file', $facts, $limits );
		}
		if ( $partial ) {
			return self::missing( 'unknown_limits', $facts );
		}
		return self::result( 'passed', 'configured_uploads', $facts, $limits );
	}

	private static function debug( array $input, ?string $type ): array {
		$debug   = $input['debug'] ?? null;
		$display = $input['display'] ?? null;
		$log     = $input['log'] ?? null;
		$mode    = match ( true ) {
			in_array( $log, array( false, 0, '', '0' ), true ) => 'disabled',
			in_array( $log, array( true, 1, '1' ), true ) || ( is_string( $log ) && strlen( $log ) === 4 && 'true' === strtolower( $log ) ) => 'standard',
			is_string( $log ) => 'custom',
			default => 'unknown',
		};
		if ( ! is_bool( $debug ) || ( null !== $display && ! is_bool( $display ) ) ) {
			return self::missing();
		}
		$facts = compact( 'debug', 'display', 'mode' );
		if ( $debug && $display && 'production' === $type ) {
			return self::result( 'warning', 'production_display', $facts, array( 'configuration_only' ) );
		}
		if ( $debug && ( null === $display || 'unknown' === $mode || ( $display && ! $type ) ) ) {
			return self::missing( 'unknown_configuration', $facts );
		}
		return self::result( 'informational', $debug ? 'debug_enabled' : 'debug_disabled', $facts, array( 'log_not_inspected' ) );
	}

	private static function components( array $input, array $results, callable $expired ): array {
		$installed  = array(
			'wordpress' => $results['wp.environment']['evidence']['wordpress'] ?? null,
			'php'       => $results['php.extensions']['evidence']['php'] ?? null,
		);
		$checked    = 0;
		$unknown    = 0;
		$shortfalls = 0;
		$required   = array();
		$affected   = array();
		$partial    = false !== ( $input['partial'] ?? null );
		foreach ( array(
			'plugins' => self::MAX_PLUGINS,
			'themes'  => 2,
		) as $kind => $limit ) {
			$rows = $input[ $kind ] ?? null;
			if ( ! is_array( $rows ) || count( $rows ) > $limit || ( 'themes' === $kind && ! $rows ) ) {
				$partial = true;
				continue;
			}
			foreach ( $rows as $row ) {
				if ( $expired() ) {
					$partial = true;
					break 2;
				}
				foreach ( $installed as $key => $version ) {
					$minimum = self::version( $row[ $key ] ?? null );
					if ( ! $minimum || ! $version ) {
						++$unknown;
						continue;
					}
					++$checked;
					if ( version_compare( $version, $minimum, '<' ) ) {
						++$shortfalls;
						$affected[ $kind ] = true;
						if ( ! isset( $required[ $key ] ) || version_compare( $minimum, $required[ $key ], '>' ) ) {
							$required[ $key ] = $minimum;
						}
					}
				}
			}
		}
		ksort( $required );
		$affected = array_keys( $affected );
		$facts    = compact( 'checked', 'unknown', 'shortfalls', 'installed', 'required', 'affected' );
		$limits   = array( 'declarations_only' );
		if ( $partial ) {
			$limits[] = 'incomplete_inventory';
		}
		if ( $partial || $unknown ) {
			$limits[] = 'partial';
		}
		if ( $shortfalls ) {
			return self::result( 'warning', 'minimum_not_met', $facts, $limits );
		}
		if ( $partial || ! $checked ) {
			return self::missing( 'incomplete_inventory', $facts );
		}
		return $unknown ? self::result( 'informational', 'incomplete_declarations', $facts, $limits ) : self::result( 'passed', 'minimums_met', $facts, $limits );
	}

	private static function valid_event( mixed $key, mixed $event ): bool {
		if ( ! is_string( $key ) || ! preg_match( '/^[a-f0-9]{32}$/D', $key ) || ! is_array( $event ) || ! is_array( $event['args'] ?? null ) ) {
			return false;
		}
		$schedule = $event['schedule'] ?? null;
		return false === $schedule || ( is_string( $schedule ) && '' !== $schedule && is_int( $event['interval'] ?? null ) && $event['interval'] > 0 );
	}

	/** Count actual entries only. Never retain timestamps, hooks, arguments or callback names. */
	private static function cron( array $input, int $now, callable $expired ): array {
		$schedule = $input['schedule'] ?? null;
		$disabled = $input['disabled'] ?? null;
		if ( ! is_array( $schedule ) || 2 !== ( $schedule['version'] ?? null ) || ! is_bool( $disabled ) ) {
			return self::missing( 'unsupported_schedule' );
		}
		$buckets = 0;
		$entries = 0;
		$overdue = 0;
		$partial = false;
		foreach ( $schedule as $timestamp => $hooks ) {
			if ( 'version' === $timestamp ) {
				continue;
			}
			if ( ++$buckets > self::MAX_BUCKETS || $expired() || ! is_int( $timestamp ) || $timestamp < 1 || ! is_array( $hooks ) || ! $hooks ) {
				$partial = true;
				break;
			}
			foreach ( $hooks as $hook => $events ) {
				if ( ! is_string( $hook ) || '' === $hook || ! is_array( $events ) || ! $events ) {
					$partial = true;
					break 2;
				}
				foreach ( $events as $key => $event ) {
					if ( $entries >= self::MAX_EVENTS || $expired() || ! self::valid_event( $key, $event ) ) {
						$partial = true;
						break 3;
					}
					++$entries;
					if ( $timestamp < $now - 3600 ) {
						++$overdue;
					}
				}
			}
		}
		$facts = compact( 'entries', 'overdue', 'disabled' );
		if ( $overdue ) {
			return self::result( 'warning', 'events_overdue', $facts, $partial ? array( 'partial', 'incomplete_schedule' ) : array() );
		}
		if ( $partial ) {
			return self::missing( 'incomplete_schedule', $facts );
		}
		return $disabled ? self::result( 'informational', 'traffic_cron_disabled', $facts, array( 'external_scheduler_unknown' ) ) : self::result( 'passed', 'none_overdue', $facts );
	}

	/** Keep only comparison inputs. The caller supplies a site and session specific key. */
	public function seal( string $key, int $issued ): string {
		$rows = array();
		foreach ( $this->results as $id => $row ) {
			$rows[ $id ] = array_intersect_key( $row, array_flip( array( 'status', 'finding', 'evidence', 'limitations' ) ) );
		}
		$payload = bin2hex( wp_json_encode( array( $issued, $rows ) ) );
		return hash_hmac( 'sha256', $payload, $key ) . $payload;
	}

	/** Authenticate before decoding. Never deserialize a PHP object supplied by a client. */
	public static function open( string $token, string $key, int $now ): ?self {
		if ( strlen( $token ) <= 64 || strlen( $token ) > self::MAX_BYTES || strlen( $token ) % 2 || ! preg_match( '/^[a-f0-9]+$/D', $token ) ) {
			return null;
		}
		$payload = substr( $token, 64 );
		if ( ! hash_equals( hash_hmac( 'sha256', $payload, $key ), substr( $token, 0, 64 ) ) ) {
			return null;
		}
		$data = json_decode( hex2bin( $payload ), true, 10 );
		if ( ! is_int( $data[0] ?? null ) || $data[0] > $now || $now - $data[0] >= self::LIFETIME || ! is_array( $data[1] ?? null ) ) {
			return null;
		}
		$checks = self::checks();
		if ( count( $data[1] ) !== count( $checks ) || array_diff_key( $checks, $data[1] ) ) {
			return null;
		}
		return new self( $data[1], self::summarize( $data[1] ) );
	}

	/**
	 * Compare only snapshots produced by this engine. Issue continuity
	 * and direction are separate: fewer overdue events can still be a warning.
	 */
	public static function compare( self $before, self $after ): array {
		$changes = array();
		foreach ( array_keys( $before->results + $after->results ) as $id ) {
			$old            = $before->results[ $id ] ?? null;
			$new            = $after->results[ $id ] ?? null;
			$changes[ $id ] = self::transition( $old, $new );
		}
		return $changes;
	}

	private static function transition( ?array $old, ?array $current ): array {
		$unknown = array( 'change' => 'not_comparable' );
		if ( ! $old || ! $current || 'unavailable' === $old['status'] ) {
			return $unknown;
		}
		if ( 'unavailable' === $current['status'] ) {
			return array( 'change' => 'became_unavailable' );
		}
		if ( in_array( 'partial', $old['limitations'], true ) || in_array( 'partial', $current['limitations'], true ) ) {
			return $unknown;
		}
		$a   = $old['evidence'];
		$b   = $current['evidence'];
		$was = in_array( $old['status'], array( 'critical', 'warning' ), true );
		$is  = in_array( $current['status'], array( 'critical', 'warning' ), true );
		if ( $was && ! $is ) {
			if ( 'passed' !== $current['status'] && ! in_array( $current['finding'], array( 'debug_disabled', 'debug_enabled', 'traffic_cron_disabled' ), true ) ) {
				return $unknown;
			}
			if ( 'production_display' === $old['finding'] && $b['debug'] && $b['display'] ) {
				return $unknown;
			}
			return array(
				'change'    => 'resolved',
				'direction' => 'improved',
			);
		}
		if ( ! $was && $is ) {
			return array(
				'change'    => 'new',
				'direction' => 'worsened',
			);
		}
		if ( $old['finding'] !== $current['finding'] ) {
			return $unknown;
		}
		$same = $a === $b && $old['status'] === $current['status'];
		if ( ! $is ) {
			return array( 'change' => $same ? 'unchanged' : 'changed' );
		}
		$delta = match ( $current['finding'] ) {
			'events_overdue' => $b['overdue'] <=> $a['overdue'],
			'minimum_not_met' => $a['checked'] === $b['checked'] ? $b['shortfalls'] <=> $a['shortfalls'] : 0,
			'post_below_file' => $a['file'] === $b['file'] ? $a['post'] <=> $b['post'] : 0,
			default => 0,
		};
		$direction = match ( $delta ) {
			1 => 'worsened',
			-1 => 'improved',
			default => $same ? 'unchanged' : 'undetermined',
		};
		return array(
			'change'    => 'persistent',
			'direction' => $direction,
		);
	}
}
