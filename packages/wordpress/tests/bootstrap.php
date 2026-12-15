<?php
define( 'DEBUGORA_VERSION', '0.2.0' );
function __( string $text, string $domain ): string {
	return $text;
}
foreach ( [ 'log-reader', 'log-parser', 'error-grouper', 'privacy', 'report' ] as $component ) {
	require dirname( __DIR__ ) . '/includes/class-' . $component . '.php';
}
