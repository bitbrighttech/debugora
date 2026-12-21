<?php
/**
 * Explicit, administrator-only reads for the local diagnostics engine.
 *
 * @package Debugora
 */

namespace Debugora;

final class Site_Environment {
	public static function scan( ?string $only = null ): ?Site_Diagnostics {
		if ( is_multisite() || ! current_user_can( 'manage_options' ) ) {
			return null;
		}
		return Site_Diagnostics::scan( self::read( ... ), only: $only );
	}

	private static function read( string $id, callable $expired ): array {
		global $wpdb, $wp_version;

		switch ( $id ) {
			case 'wp.environment':
				return array(
					'wordpress' => $wp_version,
					'type'      => wp_get_environment_type(),
				);
			case 'php.extensions':
				return array(
					'php'     => PHP_VERSION,
					'gd'      => extension_loaded( 'gd' ),
					'imagick' => extension_loaded( 'imagick' ),
				);
			case 'php.limits':
				return array(
					'memory'    => ini_get( 'memory_limit' ),
					'seconds'   => ini_get( 'max_execution_time' ),
					'wp_memory' => WP_MEMORY_LIMIT,
					'wp_max'    => WP_MAX_MEMORY_LIMIT,
				);
			case 'upload.limits':
				return array(
					'enabled'   => ini_get( 'file_uploads' ),
					'file'      => ini_get( 'upload_max_filesize' ),
					'post'      => ini_get( 'post_max_size' ),
					'wordpress' => wp_max_upload_size(),
				);
			case 'database.connection':
				if ( $wpdb instanceof \wpdb && \wpdb::class === get_class( $wpdb ) && true === $wpdb->ready ) {
					return array( 'version' => $wpdb->db_version() );
				}
				break;
			case 'https.configuration':
				return array(
					'home'   => self::scheme( get_option( 'home' ) ),
					'site'   => self::scheme( get_option( 'siteurl' ) ),
					'secure' => wp_is_using_https(),
				);
			case 'filesystem.uploads':
				if ( false !== has_filter( 'upload_dir' ) || ! self::standard_content() ) {
					break;
				}
				$uploads = wp_get_upload_dir();
				$base    = $uploads['basedir'] ?? null;
				$path    = WP_CONTENT_DIR . '/uploads';
				if ( empty( $uploads['error'] ) && is_string( $base ) && wp_normalize_path( $base ) === wp_normalize_path( $path ) &&
					self::directory( $path ) ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable,WordPress.PHP.NoSilencedErrors.Discouraged -- Avoid Windows write probes and path warnings.
					return array( 'writable' => @is_writable( $path ) );
				}
				break;
			case 'debug.configuration':
				return array(
					'debug'   => WP_DEBUG,
					'display' => WP_DEBUG_DISPLAY,
					'log'     => in_array( WP_DEBUG_LOG, array( WP_CONTENT_DIR . '/debug.log', WP_CONTENT_DIR . DIRECTORY_SEPARATOR . 'debug.log' ), true ) ? true : WP_DEBUG_LOG,
				);
			case 'components.minimums':
				return self::components( $expired );
			case 'cron.overdue':
				if ( false === has_filter( 'pre_get_ready_cron_jobs' ) && false === has_filter( 'pre_option_cron' ) && false === has_filter( 'option_cron' ) ) {
					return array(
						'schedule' => get_option( 'cron', null ),
						'disabled' => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
					);
				}
				break;
		}
		return array();
	}

	private static function scheme( mixed $url ): ?string {
		if ( ! is_string( $url ) || strlen( $url ) > 2048 || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return null;
		}
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return null;
		}
		return strtolower( $parts['scheme'] ?? '' );
	}

	private static function standard_content(): bool {
		return ! wp_is_stream( WP_CONTENT_DIR ) && ! str_starts_with( wp_normalize_path( WP_CONTENT_DIR ), '//' )
			&& wp_normalize_path( WP_CONTENT_DIR ) === wp_normalize_path( ABSPATH . 'wp-content' )
			&& self::directory( WP_CONTENT_DIR );
	}

	// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged -- Restriction and race warnings can expose absolute paths. Check all read results.
	private static function directory( string $path ): bool {
		return ! @is_link( $path ) && @is_dir( $path ) && self::canonical( $path );
	}

	private static function canonical( string $path ): bool {
		$resolved = @realpath( $path );
		return false !== $resolved && wp_normalize_path( $resolved ) === wp_normalize_path( $path );
	}

	/** Only the ordinary plugin root, or one directory below it, and active theme roots. */
	private static function headers( string $root, mixed $entry ): array {
		if ( ! is_string( $entry ) || ! preg_match( '~^(?:[a-z0-9_-]{1,100}/)?[a-z0-9_-][a-z0-9_.-]{0,99}\.(?:php|css)$~iD', $entry ) ) {
			return array();
		}
		$file = $root . '/' . $entry;
		if ( ! self::directory( dirname( $file ) ) || @is_link( $file ) || ! @is_file( $file ) || ! @is_readable( $file ) ||
			! self::canonical( $file ) ) {
			return array();
		}
		return @get_file_data(
			$file,
			array(
				'wordpress' => 'Requires at least',
				'php'       => 'Requires PHP',
			)
		);
	}
	// phpcs:enable WordPress.PHP.NoSilencedErrors.Discouraged

	private static function components( callable $expired ): array {
		global $wp_theme_directories;

		if ( ! self::standard_content() ) {
			return array();
		}
		$plugins = get_option( 'active_plugins', null );
		$root    = WP_CONTENT_DIR . '/plugins';
		$partial = ! is_array( $plugins ) || wp_normalize_path( WP_PLUGIN_DIR ) !== wp_normalize_path( $root ) || ! self::directory( $root );
		$rows    = array();
		if ( ! $partial ) {
			foreach ( $plugins as $plugin ) {
				if ( count( $rows ) >= Site_Diagnostics::MAX_PLUGINS || $expired() ) {
					$partial = true;
					break;
				}
				$rows[] = is_string( $plugin ) && str_ends_with( $plugin, '.php' ) ? self::headers( $root, $plugin ) : array();
			}
		}
		$themes = array();
		$root   = WP_CONTENT_DIR . '/themes';
		foreach ( array( 'stylesheet', 'template' ) as $option ) {
			if ( $expired() || array( $root ) !== $wp_theme_directories || ! self::directory( $root ) ) {
				$partial = true;
				break;
			}
			$slug = get_option( $option );
			if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9_-]{1,100}$/iD', $slug ) ) {
				$partial = true;
			} elseif ( ! isset( $themes[ $slug ] ) ) {
				$themes[ $slug ] = self::headers( $root, $slug . '/style.css' );
			}
		}
		return array(
			'plugins' => $rows,
			'themes'  => array_values( $themes ),
			'partial' => $partial,
		);
	}
}
