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
			add_action( 'admin_enqueue_scripts', array( $this, 'menu_style' ) );
			add_action( 'load-' . $hook, array( $this, 'load' ) );
		}
	}

	public function menu_style(): void {
		wp_enqueue_style( 'debugora-menu', plugins_url( 'admin/menu.css', dirname( __DIR__ ) . '/debugora.php' ), array(), DEBUGORA_VERSION );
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
		// WordPress may remove the Tools parent for roles without edit_posts.
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Initialize only an absent screen title before core calls strip_tags().
		$GLOBALS['title'] ??= 'Debugora';
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets(): void {
		$base = plugins_url( 'admin/', dirname( __DIR__ ) . '/debugora.php' );
		wp_enqueue_style( 'debugora', $base . 'admin.css', array(), DEBUGORA_VERSION );
		wp_enqueue_script( 'debugora', $base . 'admin.js', array(), DEBUGORA_VERSION, true );
		wp_enqueue_script( 'debugora-scan', $base . 'scan.js', array( 'debugora' ), DEBUGORA_VERSION, true );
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
		$snapshot  = $sample ? self::snapshot( $log ) : '';
		$report    = $sample ? $this->report( $sample, $timestamp ) : '';
		require_once __DIR__ . '/class-scan-view.php';
		require dirname( __DIR__ ) . '/admin/dashboard.php';
	}

	/** Sort the view's indices only. Protected actions use the original sample order. */
	public static function group_order( array $groups ): array {
		$priority = array_flip( Log_Parser::SEVERITIES );
		$indices  = array_keys( $groups );
		usort(
			$indices,
			static fn( int $a, int $b ): int => array( $priority[ $groups[ $a ]['severity'] ], -$groups[ $a ]['count'], $a )
				<=> array( $priority[ $groups[ $b ]['severity'] ], -$groups[ $b ]['count'], $b )
		);
		return $indices;
	}

	// Key the sample identifier so it cannot be used to guess log contents offline.
	private static function snapshot( array $log ): string {
		return hash_hmac( 'sha256', $log['size'] . ':' . $log['mtime'] . ':' . $log['data'], wp_salt( 'nonce' ) );
	}

	private function authorize_post(): void {
		$this->authorize();
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
			header( 'Allow: POST' );
			wp_die( esc_html__( 'POST required.', 'debugora' ), '', 405 );
		}
	}

	private static function session_key( string $purpose ): string {
		$session = wp_get_session_token();
		if ( '' === $session ) {
			wp_die( esc_html__( 'Refresh Debugora to renew your session.', 'debugora' ), '', 403 );
		}
		$scope = array( $purpose, DEBUGORA_VERSION, get_current_blog_id(), get_site_url(), get_current_user_id(), $session );
		return hash_hmac( 'sha256', wp_json_encode( $scope ), wp_salt( 'nonce' ) );
	}

	private static function finding_stamp( array $row, int $issued, string $key ): string {
		// Bind the original result, including coverage gaps. Exclude translated presentation text.
		unset( $row['title'] );
		return $issued . '.' . hash_hmac( 'sha256', $issued . '.' . wp_json_encode( $row ), $key );
	}

	public function scan(): void {
		$this->authorize_post();
		header( 'X-Content-Type-Options: nosniff' );
		$nonce = isset( $_POST['_wpnonce'] ) && is_string( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! preg_match( '/^[a-zA-Z0-9]{10}$/D', $nonce ) || $nonce !== $_POST['_wpnonce'] || ! wp_verify_nonce( $nonce, 'debugora_scan' ) ) {
			wp_die( esc_html__( 'Refresh Debugora to renew your session.', 'debugora' ), '', 403 );
		}
		if ( ! isset( $_POST['action'] ) || 'debugora_scan' !== $_POST['action'] || $_GET || $_FILES ||
			array_diff( array_keys( $_POST ), array( 'action', '_wpnonce', 'baseline' ) ) ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 400 );
		}

		require_once __DIR__ . '/class-site-diagnostics.php';
		require_once __DIR__ . '/class-site-environment.php';
		require_once __DIR__ . '/class-scan-view.php';
		require_once __DIR__ . '/class-finding-guide.php';
		try {
			$key    = self::session_key( 'debugora-scan-v1' );
			$before = null;
			if ( isset( $_POST['baseline'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- open rejects non-hex input and verifies the exact signed bytes.
				$before = is_string( $_POST['baseline'] ) ? Site_Diagnostics::open( $_POST['baseline'], $key, time() ) : null;
				if ( ! $before ) {
					wp_die( esc_html__( 'Baseline expired or invalid. Start a new scan.', 'debugora' ), '', 409 );
				}
			}
			$scan = Site_Environment::scan();
			if ( ! $scan ) {
				wp_die( esc_html__( 'Access denied.', 'debugora' ), '', 403 );
			}
			$data = Scan_View::present( $scan, $before );
			if ( ! isset( $_SERVER['HTTP_ACCEPT'] ) || 'application/json' !== $_SERVER['HTTP_ACCEPT'] ) {
				Scan_View::fallback( $data );
				exit;
			}
			$issued = time();
			foreach ( $scan->results as $id => $row ) {
				if ( Context_Builder::eligible( $row ) ) {
					$finding_key                 ??= self::session_key( 'debugora-finding-v1' );
					$stamp                         = self::finding_stamp( $row, $issued, $finding_key );
					$data['rows'][ $id ]['prompt'] = array(
						'check'    => $id,
						'stamp'    => $stamp,
						'_wpnonce' => wp_create_nonce( 'debugora_finding_' . $id . '_' . $stamp ),
					);
				}
			}
			$data['token']    = $scan->seal( $key, $issued );
			$data['lifetime'] = Site_Diagnostics::LIFETIME;
			$json             = wp_json_encode( $data );
			if ( ! $json || strlen( $json ) + 32 > Site_Diagnostics::MAX_BYTES ) {
				throw new \LengthException();
			}
		} catch ( \Throwable ) {
			wp_die( esc_html__( 'Unable to complete the scan.', 'debugora' ), '', 500 );
		}
		wp_send_json_success( $data );
	}

	public function finding_prompt(): void {
		$this->authorize_post();
		header( 'X-Content-Type-Options: nosniff' );
		if ( isset( $_SERVER['CONTENT_LENGTH'] ) && absint( wp_unslash( $_SERVER['CONTENT_LENGTH'] ) ) > 1024 ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 400 );
		}
		if ( ! isset( $_POST['check'], $_POST['stamp'], $_POST['_wpnonce'] ) ||
			! is_string( $_POST['check'] ) || ! is_string( $_POST['stamp'] ) || ! is_string( $_POST['_wpnonce'] ) ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 403 );
		}
		$id    = sanitize_text_field( wp_unslash( $_POST['check'] ) );
		$stamp = sanitize_text_field( wp_unslash( $_POST['stamp'] ) );
		$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
		if ( $id !== $_POST['check'] || $stamp !== $_POST['stamp'] || $nonce !== $_POST['_wpnonce'] ||
			! preg_match( '/^[a-z]{2,16}\.[a-z]{2,16}$/D', $id ) || ! preg_match( '/^\d{10}\.[a-f0-9]{64}$/D', $stamp ) ||
			! preg_match( '/^[a-zA-Z0-9]{10}$/D', $nonce ) || ! wp_verify_nonce( $nonce, 'debugora_finding_' . $id . '_' . $stamp ) ) {
			wp_die( esc_html__( 'Invalid or expired request.', 'debugora' ), '', 403 );
		}
		if ( ! isset( $_POST['action'] ) || 'debugora_finding' !== $_POST['action'] || $_GET || $_FILES ||
			array_diff( array_keys( $_POST ), array( 'action', 'check', 'stamp', '_wpnonce', 'assistant', 'symptom' ) ) ||
			! isset( $_POST['assistant'], $_POST['symptom'] ) || ! is_string( $_POST['assistant'] ) || ! is_string( $_POST['symptom'] ) ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 400 );
		}
		$assistant = sanitize_key( wp_unslash( $_POST['assistant'] ) );
		$symptom   = sanitize_key( wp_unslash( $_POST['symptom'] ) );
		if ( $assistant !== $_POST['assistant'] || $symptom !== $_POST['symptom'] ||
			! Prompt_Generator::supports( $assistant ) || ! preg_match( '/^[a-z_]{0,32}$/D', $symptom ) || ! Context_Builder::supports_check( $id ) ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 400 );
		}
		$issued = (int) substr( $stamp, 0, 10 );
		$age    = time() - $issued;
		require_once __DIR__ . '/class-site-diagnostics.php';
		require_once __DIR__ . '/class-site-environment.php';
		if ( $age < 0 || $age >= Site_Diagnostics::LIFETIME ) {
			wp_die( esc_html__( 'Scan expired. Scan again.', 'debugora' ), '', 409 );
		}
		try {
			$scan = Site_Environment::scan( $id );
			$row  = $scan->results[ $id ] ?? null;
			if ( ! $row || ! Context_Builder::eligible( $row ) ||
				! hash_equals( $stamp, self::finding_stamp( $row, $issued, self::session_key( 'debugora-finding-v1' ) ) ) ) {
				wp_die( esc_html__( 'The finding changed. Scan again.', 'debugora' ), '', 409 );
			}
			$prompt = Prompt_Generator::finding( $assistant, $scan, $id, $symptom );
		} catch ( \Throwable ) {
			wp_die( esc_html__( 'Prompt unavailable.', 'debugora' ), '', 500 );
		}
		if ( null === $prompt ) {
			wp_die( esc_html__( 'Prompt unavailable.', 'debugora' ), '', 400 );
		}
		wp_send_json_success( $prompt );
	}

	private function verified_sample( string $action ): array {
		$this->authorize_post();
		if ( ! isset( $_POST['debugora_snapshot'], $_POST['debugora_selection'], $_POST['_wpnonce'] ) ||
			! is_string( $_POST['debugora_snapshot'] ) || ! is_string( $_POST['debugora_selection'] ) || ! is_string( $_POST['_wpnonce'] ) ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 403 );
		}
		$snapshot  = sanitize_text_field( wp_unslash( $_POST['debugora_snapshot'] ) );
		$selection = sanitize_text_field( wp_unslash( $_POST['debugora_selection'] ) );
		$nonce     = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
		$format    = 'debugora_export' === $action ? '/^\d{10}_[a-f0-9]{64}$/D' : '/^(?:0|[1-9]\d?)$/D';
		// Reject input that sanitization would silently turn into a valid selection.
		if ( $selection !== $_POST['debugora_selection'] || $snapshot !== $_POST['debugora_snapshot'] || $nonce !== $_POST['_wpnonce'] ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 403 );
		}
		if ( ! preg_match( '/^[a-f0-9]{64}$/D', $snapshot ) || ! preg_match( $format, $selection ) ||
			! wp_verify_nonce( $nonce, $action . '_' . $snapshot . '_' . $selection ) ) {
			wp_die( esc_html__( 'Invalid or expired request.', 'debugora' ), '', 403 );
		}

		$log = Log_Reader::read( WP_CONTENT_DIR, WP_DEBUG_LOG );
		if ( ! isset( $log['data'] ) || ! hash_equals( self::snapshot( $log ), $snapshot ) ) {
			wp_die( esc_html__( 'Sample changed or unavailable. Refresh Debugora.', 'debugora' ), '', 409 );
		}
		return array( Error_Grouper::analyze( $log ), $selection );
	}

	public function reveal(): void {
		list( $sample, $index ) = $this->verified_sample( 'debugora_reveal' );
		if ( ! isset( $sample['groups'][ $index ] ) ) {
			wp_die( esc_html__( 'Group unavailable.', 'debugora' ), '', 409 );
		}
		$group = $sample['groups'][ $index ];
		$file  = $group['file'] ? $group['file'] . ':' . $group['line'] : '';
		header( 'X-Content-Type-Options: nosniff' );
		wp_send_json_success( array( $group['message'], $file, $group['context'] ) );
	}

	public function prompt(): void {
		list( $sample, $index ) = $this->verified_sample( 'debugora_prompt' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified_sample checks the action, session, snapshot and index.
		$target = isset( $_POST['debugora_target'] ) && is_string( $_POST['debugora_target'] ) ? sanitize_key( wp_unslash( $_POST['debugora_target'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Require an exact identifier before the generator's allowlist.
		if ( '' === $target || $target !== $_POST['debugora_target'] ) {
			wp_die( esc_html__( 'Invalid request.', 'debugora' ), '', 400 );
		}
		$prompt = Prompt_Generator::generate(
			$target,
			$sample,
			(int) $index,
			array(
				'wordpress'        => get_bloginfo( 'version' ),
				'WP_DEBUG'         => (bool) WP_DEBUG,
				'WP_DEBUG_LOG'     => (bool) WP_DEBUG_LOG,
				'WP_DEBUG_DISPLAY' => WP_DEBUG_DISPLAY,
			)
		);
		if ( null === $prompt ) {
			wp_die( esc_html__( 'Prompt unavailable.', 'debugora' ), '', 400 );
		}
		header( 'X-Content-Type-Options: nosniff' );
		wp_send_json_success( $prompt );
	}

	public function download(): void {
		list( $sample, $selection ) = $this->verified_sample( 'debugora_export' );
		list( $timestamp, $digest ) = explode( '_', $selection );
		$report                     = $this->report( $sample, (int) $timestamp );
		if ( ! hash_equals( hash( 'sha256', $report ), $digest ) ) {
			wp_die( esc_html__( 'The report changed. Refresh the preview.', 'debugora' ), '', 409 );
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="debugora-report.txt"' );
		header( 'X-Content-Type-Options: nosniff' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed plain text allowlist, already previewed byte for byte.
		echo $report;
		exit;
	}
}
