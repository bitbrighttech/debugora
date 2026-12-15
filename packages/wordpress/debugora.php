<?php
/**
 * Plugin Name: Debugora
 * Description: Read-only diagnostics for the standard WordPress debug log.
 * Version: 0.2.0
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

if ( ! is_admin() || is_multisite() ) {
	return;
}

define( 'DEBUGORA_VERSION', '0.2.0' );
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
