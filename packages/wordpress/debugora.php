<?php
/**
 * Plugin Name: Debugora
 * Description: Read-only diagnostics for the standard WordPress debug log.
 * Version: 0.3.0
 * Requires at least: 6.6
 * Requires PHP: 8.3
 * Author: BitBright Technologies
 * License: GPL-2.0-or-later
 * Text Domain: debugora
 * Domain Path: /languages
 *
 * @package Debugora
 */

namespace Debugora;

defined( 'ABSPATH' ) || exit;

if ( ! is_admin() ) {
	return;
}

if ( is_multisite() ) {
	add_filter(
		'plugin_row_meta',
		static function ( array $links, string $plugin ): array {
			if ( plugin_basename( __FILE__ ) === $plugin ) {
				$links[] = esc_html__( 'Diagnostics require a single-site WordPress installation.', 'debugora' );
			}
			return $links;
		},
		10,
		2
	);
	return;
}

define( 'DEBUGORA_VERSION', '0.3.0' );
require_once __DIR__ . '/includes/class-log-reader.php';
require_once __DIR__ . '/includes/class-log-parser.php';
require_once __DIR__ . '/includes/class-error-grouper.php';
require_once __DIR__ . '/includes/class-privacy.php';
require_once __DIR__ . '/includes/class-report.php';
require_once __DIR__ . '/includes/class-admin.php';

$debugora_admin = new Admin();
add_action( 'admin_menu', array( $debugora_admin, 'register' ) );
add_action( 'admin_post_debugora_export', array( $debugora_admin, 'download' ) );
add_action( 'admin_post_debugora_reveal', array( $debugora_admin, 'reveal' ) );
