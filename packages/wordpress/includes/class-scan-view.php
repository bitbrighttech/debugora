<?php
/**
 * Project scan results to plain, translated display values.
 *
 * @package Debugora
 */

namespace Debugora;

final class Scan_View {
	public static function statuses(): array {
		return array(
			'critical'      => __( 'Critical', 'debugora' ),
			'warning'       => __( 'Warning', 'debugora' ),
			'passed'        => __( 'Passed', 'debugora' ),
			'informational' => __( 'Informational', 'debugora' ),
			'unavailable'   => __( 'Unavailable', 'debugora' ),
		);
	}

	public static function present( Site_Diagnostics $scan, ?Site_Diagnostics $before ): array {
		$categories = array(
			'wp'         => __( 'WordPress', 'debugora' ),
			'php'        => __( 'PHP', 'debugora' ),
			'resources'  => __( 'Resources', 'debugora' ),
			'upload'     => __( 'Media', 'debugora' ),
			'database'   => __( 'Database', 'debugora' ),
			'rest'       => __( 'Editor', 'debugora' ),
			'loopback'   => __( 'Connectivity', 'debugora' ),
			'https'      => __( 'Security', 'debugora' ),
			'filesystem' => __( 'Storage', 'debugora' ),
			'debug'      => __( 'Debugging', 'debugora' ),
			'components' => __( 'Compatibility', 'debugora' ),
			'cron'       => __( 'Scheduling', 'debugora' ),
		);
		$summaries  = array(
			'environment'              => __( 'WordPress reported its version and environment label.', 'debugora' ),
			'image_extension'          => __( 'An image processing extension is loaded.', 'debugora' ),
			'no_image_extension'       => __( 'Neither GD nor Imagick is loaded for this request.', 'debugora' ),
			'configured_limits'        => __( 'These are the PHP limits and WordPress memory settings reported during this scan.', 'debugora' ),
			'uploads_disabled'         => __( 'PHP has file uploads turned off.', 'debugora' ),
			'post_below_file'          => __( 'The request limit is smaller than the maximum file size.', 'debugora' ),
			'configured_uploads'       => __( 'PHP uploads are enabled and the request limit is at least the configured file limit.', 'debugora' ),
			'metadata_available'       => __( 'The existing database connection returned version information.', 'debugora' ),
			'site_health_required'     => __( 'Live verification is available through WordPress Site Health.', 'debugora' ),
			'mixed_schemes'            => __( 'Your website and WordPress addresses use different HTTP and HTTPS settings.', 'debugora' ),
			'production_http'          => __( 'Both addresses use HTTP on a site labelled production.', 'debugora' ),
			'nonproduction_http'       => __( 'Both addresses use HTTP in a non-production environment.', 'debugora' ),
			'both_https'               => __( 'Both website addresses are configured for HTTPS.', 'debugora' ),
			'positive_permission_hint' => __( 'The uploads folder appears writable.', 'debugora' ),
			'negative_permission_hint' => __( 'The uploads folder may be read-only.', 'debugora' ),
			'production_display'       => __( 'Debug messages are configured to display on a site labelled production.', 'debugora' ),
			'debug_enabled'            => __( 'WordPress debugging is enabled.', 'debugora' ),
			'debug_disabled'           => __( 'Debugging is off. Website diagnostics still work.', 'debugora' ),
			'minimum_not_met'          => __( 'A declared WordPress or PHP requirement exceeds the installed version.', 'debugora' ),
			'incomplete_declarations'  => __( 'Some version requirements were missing or unclear.', 'debugora' ),
			'minimums_met'             => __( 'The checked version requirements are met.', 'debugora' ),
			'events_overdue'           => __( 'Scheduled work is more than one hour overdue.', 'debugora' ),
			'traffic_cron_disabled'    => __( 'Visits do not trigger scheduled tasks.', 'debugora' ),
			'none_overdue'             => __( 'No scheduled work was more than one hour overdue.', 'debugora' ),
			'time_budget'              => __( 'The scan reached its time limit before this check finished.', 'debugora' ),
			'read_failed'              => __( 'This check could not read the required information.', 'debugora' ),
			'unsupported_directory'    => __( 'The standard uploads folder could not be verified.', 'debugora' ),
			'metadata_unavailable'     => __( 'The current connection could not provide supported metadata.', 'debugora' ),
			'unknown_configuration'    => __( 'Some debugging settings could not be verified.', 'debugora' ),
			'unknown_environment'      => __( 'The WordPress environment could not be fully verified.', 'debugora' ),
			'unknown_extensions'       => __( 'PHP version or extension information was unavailable.', 'debugora' ),
			'unknown_limits'           => __( 'Some configured limits could not be verified.', 'debugora' ),
			'uncertain_schemes'        => __( 'The website address settings could not be verified.', 'debugora' ),
			'incomplete_inventory'     => __( 'The active plugin and theme inventory could not be fully checked.', 'debugora' ),
			'unsupported_schedule'     => __( 'The standard WordPress schedule was unavailable.', 'debugora' ),
			'incomplete_schedule'      => __( 'Only part of the schedule could be checked.', 'debugora' ),
		);
		$limits     = array(
			'loaded_only'                => __( 'Loaded extensions do not guarantee that images can be edited.', 'debugora' ),
			'admin_request'              => __( 'Other requests and hosting limits may differ.', 'debugora' ),
			'request_overhead'           => __( 'Form data also takes up space in an upload request.', 'debugora' ),
			'metadata_only'              => __( 'Table integrity and performance were not tested.', 'debugora' ),
			'configuration_only'         => __( 'Settings alone cannot establish what visitors see.', 'debugora' ),
			'no_write_test'              => __( 'No test file was created.', 'debugora' ),
			'log_not_inspected'          => __( 'The website scan does not read the debug log.', 'debugora' ),
			'declarations_only'          => __( 'Version requirements cannot establish whether components work together.', 'debugora' ),
			'partial'                    => __( 'Coverage is incomplete.', 'debugora' ),
			'external_scheduler_unknown' => __( 'A separate scheduler may still run these tasks.', 'debugora' ),
			'site_health_required'       => __( 'No connection was attempted during this scan.', 'debugora' ),
		);
		$rows       = array();
		$partial    = false;
		foreach ( $scan->results as $id => $row ) {
			$delegated = 'site_health_required' === $row['finding'];
			$partial   = $partial || ( 'unavailable' === $row['status'] && ! $delegated ) || in_array( 'partial', $row['limitations'], true );
			$notes     = array_intersect_key( $limits, array_flip( $row['limitations'] ) );
			if ( 'cron.overdue' === $id && 'warning' === $row['status'] ) {
				$notes[] = __( 'This does not establish which task was delayed or why.', 'debugora' );
			}
			if ( 'wp.environment' === $id ) {
				$notes[] = __( 'WordPress may use production as the default label.', 'debugora' );
			}
			$rows[ $id ] = array(
				'title'     => $row['title'],
				'category'  => $categories[ $row['category'] ],
				'status'    => $row['status'],
				'symptoms'  => $row['symptoms'],
				'summary'   => $summaries[ $row['finding'] ] ?? __( 'There was too little information to complete this check.', 'debugora' ),
				'facts'     => self::facts( $id, $row['evidence'] ),
				'note'      => implode( ' ', $notes ),
				'delegated' => $delegated,
				'guide'     => Finding_Guide::help( $row ),
			);
		}
		return array(
			'rows'     => $rows,
			'sections' => Finding_Guide::sections(),
			'counts'   => $scan->summary,
			'partial'  => $partial,
			'changes'  => $before ? Site_Diagnostics::compare( $before, $scan ) : null,
		);
	}

	private static function facts( string $id, array $evidence ): array {
		$labels = array(
			'wordpress'           => __( 'WordPress version', 'debugora' ),
			'type'                => __( 'Environment label', 'debugora' ),
			'php'                 => __( 'PHP version', 'debugora' ),
			'gd'                  => __( 'GD loaded', 'debugora' ),
			'imagick'             => __( 'Imagick loaded', 'debugora' ),
			'memory'              => __( 'PHP memory', 'debugora' ),
			'wp_memory'           => __( 'WordPress memory', 'debugora' ),
			'wp_max'              => __( 'WordPress maximum memory', 'debugora' ),
			'seconds'             => __( 'Execution time (seconds)', 'debugora' ),
			'enabled'             => __( 'Uploads enabled', 'debugora' ),
			'file'                => __( 'Maximum file size', 'debugora' ),
			'post'                => __( 'Maximum request size', 'debugora' ),
			'wordpress_upload'    => __( 'WordPress upload limit', 'debugora' ),
			'metadata'            => __( 'Connection metadata available', 'debugora' ),
			'home'                => __( 'Website scheme', 'debugora' ),
			'site'                => __( 'WordPress scheme', 'debugora' ),
			'writable'            => __( 'Appears writable', 'debugora' ),
			'debug'               => __( 'Debugging enabled', 'debugora' ),
			'display'             => __( 'Display setting enabled', 'debugora' ),
			'mode'                => __( 'Debug log setting', 'debugora' ),
			'checked'             => __( 'Requirements checked', 'debugora' ),
			'unknown'             => __( 'Unknown requirements', 'debugora' ),
			'shortfalls'          => __( 'Unmet requirements', 'debugora' ),
			'installed_wordpress' => __( 'Installed WordPress', 'debugora' ),
			'installed_php'       => __( 'Installed PHP', 'debugora' ),
			'required_wordpress'  => __( 'Required WordPress', 'debugora' ),
			'required_php'        => __( 'Required PHP', 'debugora' ),
			'affected'            => __( 'Affected component types', 'debugora' ),
			'entries'             => __( 'Events checked', 'debugora' ),
			'overdue'             => __( 'Over an hour late', 'debugora' ),
			'disabled'            => __( 'Traffic scheduling disabled', 'debugora' ),
		);
		$values = array(
			'unlimited'   => __( 'Unlimited', 'debugora' ),
			'local'       => __( 'Local', 'debugora' ),
			'production'  => __( 'Production', 'debugora' ),
			'development' => __( 'Development', 'debugora' ),
			'staging'     => __( 'Staging', 'debugora' ),
			'disabled'    => __( 'Disabled', 'debugora' ),
			'standard'    => __( 'Standard', 'debugora' ),
			'custom'      => __( 'Custom', 'debugora' ),
			'unknown'     => __( 'Unknown', 'debugora' ),
			'plugins'     => __( 'Plugins', 'debugora' ),
			'themes'      => __( 'Themes', 'debugora' ),
			'http'        => __( 'HTTP', 'debugora' ),
			'https'       => __( 'HTTPS', 'debugora' ),
		);
		$facts  = array();
		foreach ( $evidence as $key => $value ) {
			// phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Exact engine evidence key.
			if ( 'upload.limits' === $id && 'wordpress' === $key ) {
				$key = 'wordpress_upload';
			}
			if ( 'installed' === $key || 'required' === $key ) {
				foreach ( $value as $platform => $version ) {
					$facts[] = array( $labels[ $key . '_' . $platform ], $version ?? $values['unknown'] );
				}
				continue;
			}
			if ( 'affected' === $key ) {
				if ( ! $value ) {
					continue;
				}
				$text = implode( ', ', array_intersect_key( $values, array_flip( $value ) ) );
			} elseif ( is_bool( $value ) ) {
				$text = $value ? __( 'Yes', 'debugora' ) : __( 'No', 'debugora' );
			} elseif ( is_int( $value ) ) {
				$text = in_array( $key, array( 'file', 'post', 'wordpress_upload', 'memory', 'wp_memory', 'wp_max' ), true )
					? size_format( $value, 2 ) : number_format_i18n( $value );
			} else {
				$text = $values[ $value ] ?? $value ?? $values['unknown'];
			}
			$facts[] = array( $labels[ $key ], $text );
		}
		return $facts;
	}

	/** Basic, non-interactive results for a form submission without JavaScript. */
	public static function fallback( array $data ): void {
		$statuses = self::statuses();
		header( 'Content-Type: text/html; charset=UTF-8' );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
		<title><?php esc_html_e( 'Website Diagnostics', 'debugora' ); ?></title></head>
		<body><main>
		<h1><?php echo esc_html( $data['partial'] ? __( 'Scan partially completed', 'debugora' ) : __( 'Scan complete', 'debugora' ) ); ?></h1>
		<a href="<?php echo esc_url( admin_url( 'tools.php?page=debugora' ) ); ?>"><?php esc_html_e( 'Return to Debugora', 'debugora' ); ?></a>
		<ul>
		<?php foreach ( $statuses as $status => $label ) : ?>
			<li><?php echo esc_html( $label . ' (' . $data['counts'][ $status ] . ')' ); ?></li>
		<?php endforeach; ?>
		</ul>
		<?php foreach ( $data['rows'] as $row ) : ?>
			<h2><?php echo esc_html( $row['title'] . ' — ' . $statuses[ $row['status'] ] ); ?></h2>
			<p><?php echo esc_html( $row['summary'] . ' ' . $row['note'] ); ?></p>
			<?php foreach ( $row['facts'] as list( $label, $value ) ) : ?>
				<div><?php echo esc_html( $label . ' — ' . $value ); ?></div>
			<?php endforeach; ?>
			<?php foreach ( $data['sections'] as $key => $label ) : ?>
				<?php if ( ! empty( $row['guide'][ $key ] ) ) : ?>
					<h3><?php echo esc_html( 'steps' === $key && 'informational' === $row['status'] ? $data['sections']['investigate'] : $label ); ?></h3>
					<?php if ( 'steps' === $key ) : ?>
						<ol>
						<?php foreach ( $row['guide'][ $key ] as $step ) : ?>
							<li><?php echo esc_html( $step ); ?></li>
						<?php endforeach; ?>
						</ol>
					<?php else : ?>
						<p><?php echo esc_html( $row['guide'][ $key ] ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
			<?php endforeach; ?>
		<?php endforeach; ?>
		<?php if ( current_user_can( 'view_site_health_checks' ) ) : ?>
			<a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'Open Site Health', 'debugora' ); ?></a>
		<?php endif; ?>
		</main></body></html>
		<?php
	}
}
