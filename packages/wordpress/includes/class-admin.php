<?php
/**
 * WordPress integration and access control.
 *
 * @package Debugora
 */

namespace Debugora;

final class Admin {
	public function register(): void {
		$hook = add_management_page( 'Debugora', 'Debugora', 'manage_options', 'debugora', array( $this, 'render' ) );
		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'load' ) );
		}
	}

	private function authorize(): void {
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0, must-revalidate' );
		if ( is_multisite() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'debugora' ), '', 403 );
		}
	}

	public function load(): void {
		$this->authorize();
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets(): void {
		$base = plugins_url( 'admin/', dirname( __DIR__ ) . '/debugora.php' );
		wp_enqueue_style( 'debugora', $base . 'admin.css', array(), DEBUGORA_VERSION );
		wp_enqueue_script( 'debugora', $base . 'admin.js', array(), DEBUGORA_VERSION, true );
	}

	private function report( array $sample, int $timestamp ): string {
		return Report::build( $sample, $timestamp, get_bloginfo( 'version' ), (bool) WP_DEBUG, (bool) WP_DEBUG_LOG );
	}

	public function render(): void {
		if ( is_multisite() || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'debugora' ), '', 403 );
		}
		$log       = Log_Reader::read( WP_CONTENT_DIR, WP_DEBUG_LOG );
		$timestamp = time();
		$sample    = isset( $log['data'] ) ? Error_Grouper::analyze( $log ) : null;
		$report    = $sample ? $this->report( $sample, $timestamp ) : '';
		require dirname( __DIR__ ) . '/admin/dashboard.php';
	}

	public function download(): void {
		$this->authorize();
		if ( ! isset( $_POST['debugora_time'], $_POST['debugora_hash'] ) ||
			! is_string( $_POST['debugora_time'] ) || ! is_string( $_POST['debugora_hash'] ) ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 403 );
		}
		$timestamp = absint( $_POST['debugora_time'] );
		$digest    = sanitize_text_field( wp_unslash( $_POST['debugora_hash'] ) );
		check_admin_referer( 'debugora_export_' . $timestamp . '_' . $digest );

		$log = Log_Reader::read( WP_CONTENT_DIR, WP_DEBUG_LOG );
		if ( isset( $log['data'] ) ) {
			$report = $this->report( Error_Grouper::analyze( $log ), $timestamp );
			if ( hash_equals( hash( 'sha256', $report ), $digest ) ) {
				header( 'Content-Type: text/plain; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename="debugora-report.txt"' );
				header( 'X-Content-Type-Options: nosniff' );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed plain text allowlist, already previewed byte for byte.
				echo $report;
				exit;
			}
		}
		wp_die( esc_html__( 'The report changed. Return to Tools → Debugora and refresh the preview.', 'debugora' ), '', 409 );
	}
}
