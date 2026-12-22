<?php
/**
 * Build from a closed manifest and compare every archived file to its source.
 */
$root = dirname( __DIR__ );
$plugin = $root . '/packages/wordpress/';
$files = [
	'debugora.php',
	'admin/dashboard.php',
	'admin/scan.php',
	'admin/scan.js',
	'admin/admin.css',
	'admin/menu.css',
	'admin/debugora-logo.svg',
	'admin/debugora-menu-icon.svg',
	'admin/admin.js',
	'includes/class-admin.php',
	'includes/class-context-builder.php',
	'includes/class-error-grouper.php',
	'includes/class-finding-guide.php',
	'includes/class-log-parser.php',
	'includes/class-log-reader.php',
	'includes/class-privacy.php',
	'includes/class-prompt-generator.php',
	'includes/class-report.php',
	'includes/class-site-diagnostics.php',
	'includes/class-site-environment.php',
	'includes/class-scan-view.php',
	'languages/index.php',
	'readme.txt',
	'LICENSE',
];
if ( ! preg_match( '/^ \* Version: (\d+\.\d+\.\d+)$/m', file_get_contents( $plugin . 'debugora.php' ), $version ) ) {
	throw new RuntimeException( 'Missing plugin version.' );
}
if ( ! str_contains( file_get_contents( $plugin . 'debugora.php' ), "define( 'DEBUGORA_VERSION', '" . $version[1] . "' );" ) ||
	! preg_match( '/^Stable tag: ' . preg_quote( $version[1], '/' ) . '$/m', file_get_contents( $plugin . 'readme.txt' ) ) ) {
	throw new RuntimeException( 'Plugin header, runtime and stable tag must agree.' );
}
$dist = $root . '/dist';
if ( ! is_dir( $dist ) && ! mkdir( $dist ) ) {
	throw new RuntimeException( 'Cannot create dist.' );
}
$path = $dist . '/debugora-wordpress-' . $version[1] . '.zip';
$zip = new ZipArchive();
if ( true !== $zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
	throw new RuntimeException( 'Cannot create ZIP.' );
}
$hashes = [];
foreach ( $files as $file ) {
	$source = 'LICENSE' === $file ? $root . '/LICENSE' : $plugin . $file;
	$name = 'debugora/' . $file;
	if ( ! is_file( $source ) || is_link( $source ) || realpath( $source ) !== str_replace( '/', DIRECTORY_SEPARATOR, $source ) ) {
		throw new RuntimeException( "Invalid manifest source: $file" );
	}
	$hashes[ $name ] = hash_file( 'sha256', $source );
	if ( ! $zip->addFile( $source, $name ) || ! $zip->setMtimeName( $name, 946684800 ) ) {
		throw new RuntimeException( "Cannot archive $file" );
	}
}
if ( ! $zip->close() || true !== $zip->open( $path, ZipArchive::CHECKCONS ) || count( $files ) !== $zip->numFiles ) {
	throw new RuntimeException( 'Archive validation failed.' );
}
foreach ( $hashes as $name => $hash ) {
	$contents = $zip->getFromName( $name );
	if ( false === $contents || hash( 'sha256', $contents ) !== $hash ) {
		throw new RuntimeException( "Archive mismatch: $name" );
	}
	echo $name, PHP_EOL;
}
$zip->close();
$digest = hash_file( 'sha256', $path );
$checksum = $digest . '  ' . basename( $path ) . "\n";
if ( false === $digest || file_put_contents( $path . '.sha256', $checksum ) !== strlen( $checksum ) ) {
	throw new RuntimeException( 'Cannot write archive checksum.' );
}
echo $path, PHP_EOL, $digest, PHP_EOL;
