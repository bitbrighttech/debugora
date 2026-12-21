<?php
define( 'DEBUGORA_VERSION', '1.1.0' );
function __( string $text, string $domain ): string {
	return $text;
}
foreach ( [ 'log-reader', 'log-parser', 'error-grouper', 'privacy', 'report', 'admin', 'context-builder', 'prompt-generator', 'site-environment', 'site-diagnostics' ] as $component ) {
	require dirname( __DIR__ ) . '/includes/class-' . $component . '.php';
}
