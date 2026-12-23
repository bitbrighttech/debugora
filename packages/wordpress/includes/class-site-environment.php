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
				$uploads = wp_get_upload_dir();
				$base    = $uploads['basedir'] ?? null;

				if ( empty( $uploads['error'] ) && is_string( $base ) && self::directory( $base ) ) {
					$base = untrailingslashit( $base );
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable,WordPress.PHP.NoSilencedErrors.Discouraged -- Avoid Windows write probes and path warnings.
					return array( 'writable' => @is_writable( $base ) );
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

	// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged -- Restriction and race warnings can expose absolute paths. Check all read results.
	private static function directory( string $path ): bool {
		if ( '' === $path || wp_is_stream( $path ) || str_starts_with( wp_normalize_path( $path ), '//' ) ) {
			return false;
		}
		$path = untrailingslashit( $path );
		return '' !== $path && ! @is_link( $path ) && @is_dir( $path ) && self::canonical( $path );
	}

	private static function canonical( string $path ): bool {
		$resolved = @realpath( $path );
		return false !== $resolved && untrailingslashit( wp_normalize_path( $resolved ) ) === untrailingslashit( wp_normalize_path( $path ) );
	}

	/** Only plugin files at the plugin root or one directory below it, and active theme style.css files. */
	private static function headers( string $root, mixed $entry ): array {
		if ( ! is_string( $entry ) || ! preg_match( '~^(?:[a-z0-9_-]{1,100}/)?[a-z0-9_-][a-z0-9_.-]{0,99}\.(?:php|css)$~iD', $entry ) ) {
			return array();
		}
		$file = untrailingslashit( $root ) . '/' . $entry;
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
		$plugins     = get_option( 'active_plugins', null );
		$plugin_root = untrailingslashit( WP_PLUGIN_DIR );
		$partial     = ! is_array( $plugins ) || ! self::directory( $plugin_root );
		$rows        = array();
		if ( ! $partial ) {
			foreach ( $plugins as $plugin ) {
				if ( count( $rows ) >= Site_Diagnostics::MAX_PLUGINS || $expired() ) {
					$partial = true;
					break;
				}
				$rows[] = is_string( $plugin ) && str_ends_with( $plugin, '.php' ) ? self::headers( $plugin_root, $plugin ) : array();
			}
		}
		$themes = array();
		foreach ( array( 'stylesheet', 'template' ) as $option ) {
			if ( $expired() ) {
				$partial = true;
				break;
			}
			$slug = get_option( $option );
			if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9_-]{1,100}$/iD', $slug ) ) {
				$partial = true;
				continue;
			}

			$theme_dir = 'stylesheet' === $option
				? get_stylesheet_directory()
				: get_template_directory();

			if ( ! is_string( $theme_dir ) || ! self::directory( $theme_dir ) ) {
				$partial = true;
				continue;
			}

			$theme_dir = untrailingslashit( $theme_dir );
			$key       = wp_normalize_path( $theme_dir );

			if ( ! isset( $themes[ $key ] ) ) {
				$themes[ $key ] = self::headers( $theme_dir, 'style.css' );
			}
		}
		return array(
			'plugins' => $rows,
			'themes'  => array_values( $themes ),
			'partial' => $partial,
		);
	}
}
