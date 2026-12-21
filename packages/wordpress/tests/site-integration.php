<?php
/**
 * Run from a disposable WordPress root with only Debugora active and debugging off.
 * The harness never creates, reads or changes the log.
 */
use Debugora\Site_Environment;

if ( 'cli' !== PHP_SAPI || ! in_array( $argv[1] ?? '', [ 'missing', 'unreadable' ], true ) ) {
	exit( 1 );
}

require 'wp-load.php';
require_once dirname( __DIR__ ) . '/includes/class-site-diagnostics.php';
require_once dirname( __DIR__ ) . '/includes/class-site-environment.php';

$verify = static function ( bool $ok, string $label ): void {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
};
$verify( ! WP_DEBUG && ! WP_DEBUG_LOG && ! WP_DEBUG_DISPLAY, 'Expected disabled debugging' );
$path = WP_CONTENT_DIR . '/debug.log';
$missing = 'missing' === $argv[1];
$verify( $missing ? ! file_exists( $path ) : ( is_file( $path ) && ! is_readable( $path ) ), 'Check fixture permissions' );
wp_set_current_user( 0 );
$verify( null === Site_Environment::scan(), 'Anonymous scan' );
wp_set_current_user( 1 );
$verify( current_user_can( 'manage_options' ), 'Expected disposable site administrator' );

$http = 0;
$writes = 0;
add_filter( 'pre_http_request', static function () use ( &$http ) {
	++$http;
	return new WP_Error( 'unexpected_http' );
} );
add_filter( 'query', static function ( $sql ) use ( &$writes ) {
	if ( ! preg_match( '/^\s*SELECT\b/i', $sql ) ) {
		++$writes;
		return '';
	}
	return $sql;
} );

$visits = [];
$queries = $wpdb->num_queries;
for ( $i = 0; $i < 21; ++$i ) {
	$start = hrtime( true );
	$scan = Site_Environment::scan();
	$visits[] = ( hrtime( true ) - $start ) / 1e6;
	$verify( 12 === count( $scan->results ) && 2 === $scan->summary['unavailable'], 'Expected only Site Health handoffs' );
	$verify( 'debug_disabled' === $scan->results['debug.configuration']['finding'], 'Debug independence' );
	$verify( 4 === $scan->results['components.minimums']['evidence']['checked'], 'Plugin and theme headers' );
	$verify( [ 'metadata' => true ] === $scan->results['database.connection']['evidence'], 'Database evidence' );
}
$queries = $wpdb->num_queries - $queries;
sort( $visits );
$bytes = strlen( json_encode( $scan, JSON_THROW_ON_ERROR ) );

// Exercise conservative fallbacks with request-local filters, without replacing stored options.
add_filter( 'pre_get_ready_cron_jobs', '__return_empty_array' );
add_filter( 'upload_dir', static fn() => [ 'basedir' => 'https://canary.invalid' ] );
add_filter( 'pre_option_active_plugins', static fn() => array_fill( 0, 51, '../canary.php' ) );
add_filter( 'gettext_debugora', static fn() => str_repeat( 'x', 6000 ) );
$limited = Site_Environment::scan();
foreach ( [ 'cron.overdue', 'filesystem.uploads', 'components.minimums' ] as $id ) {
	$verify( 'unavailable' === $limited->results[ $id ]['status'], $id );
}
$verify( 100 === $limited->results['components.minimums']['evidence']['unknown'], '50 plugin header cap' );
$verify( 'wp.environment' === $limited->results['wp.environment']['title'], 'Bounded title fallback' );
$json = json_encode( $limited, JSON_THROW_ON_ERROR );
$verify( ! str_contains( $json, 'canary' ) && strlen( $json ) <= 65536, 'Projection and translation budget' );
$verify( 0 === $writes && 0 === $http, 'Unexpected database modification or HTTP request' );
$verify( $missing === ! file_exists( $path ), 'Log state changed' );
printf(
	"WP %s PHP %s log %s, 21 scans, median %.3f ms, max %.3f ms, %d bytes, %d queries, zero writes or HTTP requests\n",
	$wp_version, PHP_VERSION, $argv[1], $visits[10], $visits[20], $bytes, $queries
);
