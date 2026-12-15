<?php
define( 'DEBUGORA_VERSION', '0.1.0' );
foreach ( [ 'log-reader', 'log-parser', 'error-grouper', 'report' ] as $component ) {
	require dirname( __DIR__ ) . '/includes/class-' . $component . '.php';
}
