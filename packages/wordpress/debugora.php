<?php
/**
 * Plugin Name: Debugora
 * Plugin URI: https://github.com/bitbrighttech/debugora
 * Description: Scan WordPress settings without a log, follow troubleshooting steps and compare results. Review existing errors and prepare prompts locally.
 * Version: 1.2.0
 * Requires at least: 6.6
 * Requires PHP: 8.3
 * Author: BitBright Technologies
 * Author URI: https://bitbright.co/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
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

define( 'DEBUGORA_VERSION', '1.2.0' );
require_once __DIR__ . '/includes/class-log-reader.php';
require_once __DIR__ . '/includes/class-log-parser.php';
require_once __DIR__ . '/includes/class-error-grouper.php';
require_once __DIR__ . '/includes/class-privacy.php';
require_once __DIR__ . '/includes/class-context-builder.php';
require_once __DIR__ . '/includes/class-prompt-generator.php';
require_once __DIR__ . '/includes/class-report.php';
require_once __DIR__ . '/includes/class-admin.php';

$debugora_admin = new Admin();
add_action( 'admin_menu', array( $debugora_admin, 'register' ) );
add_action( 'admin_post_debugora_export', array( $debugora_admin, 'download' ) );
add_action( 'admin_post_debugora_reveal', array( $debugora_admin, 'reveal' ) );
add_action( 'admin_post_debugora_prompt', array( $debugora_admin, 'prompt' ) );
add_action( 'admin_post_debugora_scan', array( $debugora_admin, 'scan' ) );
add_action( 'admin_post_debugora_finding', array( $debugora_admin, 'finding_prompt' ) );
