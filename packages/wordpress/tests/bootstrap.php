<?php
define( 'DEBUGORA_VERSION', '1.1.0' );
function __( string $text, string $domain ): string {
	return $text;
}
function wp_json_encode( mixed $value ): string {
	return json_encode( $value, JSON_THROW_ON_ERROR );
}
function number_format_i18n( int $value ): string {
	return number_format( $value );
}
function size_format( int $value, int $decimals ): string {
	return number_format( $value / 1048576, $decimals ) . ' MB';
}
foreach ( [ 'log-reader', 'log-parser', 'error-grouper', 'privacy', 'report', 'admin', 'context-builder', 'prompt-generator', 'site-environment', 'site-diagnostics', 'scan-view', 'finding-guide' ] as $component ) {
	require dirname( __DIR__ ) . '/includes/class-' . $component . '.php';
}
