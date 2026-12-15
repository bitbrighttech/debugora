<?php
/**
 * Read-only access to the standard log.
 *
 * @package Debugora
 */

namespace Debugora;

// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged -- All failures are checked, prevent path disclosure and recursive logging.
final class Log_Reader {
	public const MAX_BYTES = 2097152;

	/**
	 * Only the site bootstrap supplies the trusted content directory.
	 * Suppress filesystem warnings here to avoid disclosing paths or logging
	 * read failures back into the file under analysis.
	 */
	public static function read( string $content, mixed $setting ): array {
		if ( ! is_bool( $setting ) && ! is_string( $setting ) && ! is_int( $setting ) ) {
			return array( 'state' => 'custom' );
		}
		$standard = in_array( strtolower( (string) $setting ), array( 'true', '1' ), true );
		if ( ! $standard && is_string( $setting ) && '' !== $setting &&
			$content . '/debug.log' !== $setting && $content . DIRECTORY_SEPARATOR . 'debug.log' !== $setting ) {
			return array( 'state' => 'custom' );
		}

		clearstatcache( true );
		$base = @realpath( $content );
		if ( false === $base || ! @is_dir( $base ) ) {
			return array( 'state' => 'unreadable' );
		}
		$path = $base . DIRECTORY_SEPARATOR . 'debug.log';
		$stat = @lstat( $path );
		if ( false === $stat ) {
			return array( 'state' => @is_readable( $base ) ? 'missing' : 'unreadable' );
		}
		if ( ! self::regular( $stat ) || @realpath( $path ) !== $path || @is_link( $path ) ) {
			return array( 'state' => 'unsafe' );
		}

		$info = array(
			'size'  => $stat['size'],
			'mtime' => $stat['mtime'],
		);
		// A descriptor lets us verify identity before reading and after seeking.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- WP_Filesystem lacks bounded seeking and fstat.
		$handle = @fopen( $path, 'rb' );
		if ( false === $handle ) {
			return array( 'state' => 'unreadable' ) + $info;
		}

		try {
			$offset = max( 0, $stat['size'] - self::MAX_BYTES );
			if ( ! self::matches( $stat, @fstat( $handle ) ) || 0 !== @fseek( $handle, $offset ) ) {
				return array( 'state' => 'changed' );
			}
			$length = $stat['size'] - $offset;
			$data   = @stream_get_contents( $handle, $length );
			clearstatcache( true );
			if ( false === $data || strlen( $data ) !== $length ||
				! self::matches( $stat, @fstat( $handle ) ) ||
				! self::matches( $stat, @lstat( $path ) ) || @realpath( $path ) !== $path ) {
				return array( 'state' => 'changed' );
			}
			return array(
				'state' => $length ? 'ready' : 'empty',
				'data'  => $data,
				'tail'  => $offset > 0,
			) + $info;
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release the verified descriptor.
			fclose( $handle );
		}
	}

	private static function regular( array $stat ): bool {
		return 0100000 === ( $stat['mode'] & 0170000 ) && 1 === $stat['nlink'] && $stat['size'] >= 0;
	}

	private static function matches( array $before, array|false $after ): bool {
		if ( ! $after || ! self::regular( $after ) ) {
			return false;
		}
		foreach ( array( 'dev', 'ino', 'size', 'mtime', 'ctime' ) as $field ) {
			if ( $before[ $field ] !== $after[ $field ] ) {
				return false;
			}
		}
		return true;
	}
}
// phpcs:enable WordPress.PHP.NoSilencedErrors.Discouraged
