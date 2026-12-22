<?php
/**
 * Local help for one observed condition. Only the selected match arm is translated.
 *
 * @package Debugora
 */

namespace Debugora;

final class Finding_Guide {
	public static function sections(): array {
		return array(
			'meaning'     => __( 'What this means', 'debugora' ),
			'impact'      => __( 'Why it matters', 'debugora' ),
			'cause'       => __( 'Possible causes', 'debugora' ),
			'steps'       => __( 'How to fix', 'debugora' ),
			'investigate' => __( 'What to check', 'debugora' ),
			'host'        => __( 'When to contact your host', 'debugora' ),
			'verify'      => __( 'How to verify', 'debugora' ),
		);
	}

	public static function help( array $row ): array {
		$id    = $row['id'] . '.' . $row['finding'];
		$facts = $row['evidence'] ?? array();
		if ( 'critical' === $row['status'] ) {
			return array(
				'meaning' => __( 'Review the confirmed impact shown above with your site administrator immediately.', 'debugora' ),
				'steps'   => array( __( 'Pause further changes. Ask the host or developer to confirm a recovery plan and a working backup before intervening.', 'debugora' ) ),
				'verify'  => __( 'Recheck the affected service and scan again after recovery.', 'debugora' ),
			);
		}
		$guide = match ( $id ) {
			'wp.environment.environment' => array(
				'meaning' => __( 'The version identifies the WordPress software running here. The environment label describes how this installation is intended to be used.', 'debugora' ),
				'verify'  => __( 'Compare the version under Dashboard → Updates. Ask the site owner if you are unsure which copy is live.', 'debugora' ),
			),
			'wp.environment.unknown_environment' => array(
				'meaning' => __( 'The installed version or site label was unclear. Compatibility may need a manual check.', 'debugora' ),
				'verify'  => __( 'Look up the version in Tools → Site Health → Info. Ask the site owner to confirm whether this is a test site.', 'debugora' ),
			),
			'php.extensions.image_extension' => array(
				'meaning' => __( 'A PHP image library is loaded. Support for a specific image format or size still depends on the server.', 'debugora' ),
				'verify'  => __( 'If an image fails, try a small copy in a common supported format in Media → Add New Media File.', 'debugora' ),
			),
			'php.extensions.no_image_extension' => array(
				'meaning' => __( 'WordPress normally uses GD or Imagick to resize images and create thumbnails.', 'debugora' ),
				'impact'  => __( 'Image editing may be limited even when the original file uploads.', 'debugora' ),
				'related' => __( 'Missing image tools may affect image editing. This does not establish why a post failed to save.', 'debugora' ),
				'steps'   => array(
					__( 'Check Tools → Site Health → Info → Media Handling for the active image editor.', 'debugora' ),
					__( 'Try editing a small test image on staging.', 'debugora' ),
				),
				'verify'  => __( 'Rescan and check whether a new test image gets a thumbnail.', 'debugora' ),
				'host'    => __( 'If no editor is available, ask which image library the host supports for the PHP version serving this site.', 'debugora' ),
			),
			'php.extensions.unknown_extensions' => array(
				'meaning' => __( 'Debugora could not confirm the PHP version and available image tools.', 'debugora' ),
				'verify'  => __( 'Check Server and Media Handling in Site Health → Info. Ask the host which extensions run on web requests if details are missing.', 'debugora' ),
			),
			'php.limits.configured_limits' => array(
				'meaning' => __( 'PHP runs WordPress code. Memory is the space a request can use while it runs. Execution time limits how long a script can run.', 'debugora' ),
				'impact'  => __( 'A configured limit alone does not show that a task ran out of resources. Even an unlimited setting can be subject to hosting restrictions.', 'debugora' ),
				'verify'  => __( 'If a task stops, record the time and task. Ask your host to check for a matching timeout or memory error before changing limits.', 'debugora' ),
			),
			'php.limits.unknown_limits' => array(
				'meaning' => __( 'Some memory or execution settings could not be read reliably. Actual capacity is unknown.', 'debugora' ),
				'verify'  => __( 'Compare Site Health → Info → Server with the PHP settings in your hosting panel.', 'debugora' ),
				'host'    => __( 'Ask the host to confirm effective limits for web requests if the values are missing or disagree.', 'debugora' ),
			),
			'upload.limits.uploads_disabled' => array(
				'meaning' => __( 'PHP is configured to reject file uploads for this request.', 'debugora' ),
				'impact'  => __( 'Adding media through WordPress may fail.', 'debugora' ),
				'related' => __( 'The upload form depends on the server accepting files.', 'debugora' ),
				'cause'   => __( 'The hosting plan or PHP configuration may restrict uploads.', 'debugora' ),
				'steps'   => array(
					__( 'Check Media → Add New Media File for an upload notice.', 'debugora' ),
					__( 'Review the file_uploads setting for this site in your hosting panel. Check with the site owner before changing an intentional restriction.', 'debugora' ),
				),
				'verify'  => __( 'Rescan, then try a small permitted file in the Media Library.', 'debugora' ),
				'host'    => __( 'Ask the host whether uploads are allowed if you cannot view or manage this setting.', 'debugora' ),
			),
			'upload.limits.post_below_file' => array(
				'impact'  => __( 'The request includes the file and form data. A larger upload may be rejected even if the file alone fits.', 'debugora' ),
				'related' => __( 'The smaller request limit can constrain how much data reaches WordPress.', 'debugora' ),
				'cause'   => __( 'The hosting panel may set the file and request limits separately.', 'debugora' ),
				'steps'   => array(
					__( 'Check the maximum size shown in Media → Add New Media File and try a smaller copy.', 'debugora' ),
					__( 'Compare the file limit (upload_max_filesize) and total request limit (post_max_size) in the hosting panel.', 'debugora' ),
					__( 'If larger uploads are necessary, agree on supported limits with the host. Leave room for form data and test on staging first.', 'debugora' ),
				),
				'verify'  => __( 'Rescan, then repeat the original upload with a permitted file. Other server limits can still apply.', 'debugora' ),
				'host'    => __( 'If the settings are locked or a smaller upload still fails, ask about web server limits and storage quotas.', 'debugora' ),
			),
			'upload.limits.configured_uploads' => array(
				'meaning' => __( 'PHP accepts uploads. If the two limits are equal, a file at the maximum size can still fail because the form also uses space. WordPress, storage and file type restrictions may further limit uploads.', 'debugora' ),
				'verify'  => __( 'For a failed upload, compare the file with the limit in Media → Add New Media File and try a smaller copy.', 'debugora' ),
			),
			'upload.limits.unknown_limits' => array(
				'meaning' => __( 'The effective upload allowance could not be established from all the available settings.', 'debugora' ),
				'verify'  => __( 'Check the size displayed by Media → Add New Media File. Ask the host to confirm the file and total request limits.', 'debugora' ),
			),
			'components.minimums.minimum_not_met' => array(
				'impact'  => __( 'A feature may stop working if it needs code missing from the installed version.', 'debugora' ),
				'related' => __( 'A plugin or theme may expect a newer version of WordPress or PHP.', 'debugora' ),
				'cause'   => __( 'A component may have raised its requirements since the site was set up.', 'debugora' ),
				'steps'   => array(
					__( 'Compare the installed and required versions in the finding. Identify active plugins and themes under Plugins and Appearance → Themes, then check their published requirements.', 'debugora' ),
					__( 'Make a restorable backup before changes. Ask a developer to test a compatible combination on a staging copy.', 'debugora' ),
					__( 'After testing, arrange the smallest compatible update with the site owner. Keep a rollback plan.', 'debugora' ),
				),
				'verify'  => __( 'Rescan after the update and repeat the task that originally failed.', 'debugora' ),
				'host'    => __( 'If PHP is below the declared minimum, ask the host about supported versions and a way to revert before switching.', 'debugora' ),
			),
			'components.minimums.minimums_met' => array(
				'meaning' => __( 'The checked declarations fit the installed WordPress and PHP versions. This check does not test how plugins and themes interact.', 'debugora' ),
			),
			'components.minimums.incomplete_declarations' => array(
				'meaning' => __( 'Some active components did not supply readable minimum versions. A matching declaration elsewhere cannot fill that gap.', 'debugora' ),
				'verify'  => __( 'Check the documentation for the exact plugin and theme versions in use. Ask the developer about missing requirements.', 'debugora' ),
			),
			'components.minimums.incomplete_inventory' => array(
				'meaning' => __( 'Some active files or version declarations could not be checked within the supported locations and scan limits.', 'debugora' ),
				'verify'  => __( 'Compare active plugins and the active theme, including its parent, with their published WordPress and PHP requirements.', 'debugora' ),
			),
			'database.connection.metadata_available' => array(
				'meaning' => __( 'The existing connection supplied version information. This does not test stored records, table integrity or speed.', 'debugora' ),
			),
			'database.connection.metadata_unavailable' => array(
				'meaning' => __( 'The database stores posts and settings. The current connection did not provide usable version information. A custom database driver can cause this.', 'debugora' ),
				'verify'  => __( 'Review Site Health → Info → Database without sharing connection details.', 'debugora' ),
				'host'    => __( 'If pages also show connection errors, give the host the time and affected task. Ask them to check availability before considering any repair.', 'debugora' ),
			),
			'rest.availability.site_health_required' => array(
				'meaning' => __( 'The REST API lets the editor exchange data with WordPress. This scan cannot tell whether saving will work.', 'debugora' ),
				'verify'  => __( 'In Site Health → Status, check the REST API result. Try saving a test draft.', 'debugora' ),
				'host'    => __( 'If Site Health reports blocked requests, ask the host to inspect the corresponding access rules without disabling protections.', 'debugora' ),
			),
			'loopback.availability.site_health_required' => array(
				'meaning' => __( 'A loopback is a request the site makes to itself. WordPress can use these requests to start scheduled work.', 'debugora' ),
				'verify'  => __( 'Open Site Health → Status and check the loopback result. Recheck the affected scheduled task separately.', 'debugora' ),
				'host'    => __( 'If the live check fails, ask the host to check name resolution, secure connections and access rules for requests from this server.', 'debugora' ),
			),
			'cron.overdue.events_overdue' => array(
				'impact'  => __( 'Scheduled work can include publishing posts or running maintenance. The scan does not identify which job is late.', 'debugora' ),
				'related' => __( 'A delayed task might affect scheduled publishing. The overdue entries may belong to a different task.', 'debugora' ),
				'cause'   => __( 'Few visits, an unavailable loopback or a delayed server scheduler can leave work waiting.', 'debugora' ),
				'steps'   => array(
					__( 'Check the status and scheduled time under Posts. Confirm the site time zone in Settings → General.', 'debugora' ),
					__( 'Review scheduled event and loopback results in Site Health → Status.', 'debugora' ),
					__( 'If visits do not start scheduled work, confirm with the host whether a separate scheduler runs it.', 'debugora' ),
				),
				'verify'  => __( 'Rescan after the next expected run. On staging, check that a test post publishes at its scheduled time.', 'debugora' ),
				'host'    => __( 'If overdue work persists, ask the host for the last successful scheduler run and any matching server errors.', 'debugora' ),
			),
			'cron.overdue.traffic_cron_disabled' => array(
				'meaning' => __( 'Visits do not start the built-in scheduler. A host-managed scheduler may run instead.', 'debugora' ),
				'verify'  => __( 'Confirm the schedule with the host before changing anything. Check a scheduled post after its due time.', 'debugora' ),
			),
			'cron.overdue.none_overdue' => array(
				'meaning' => __( 'The checked schedule contained no work more than one hour late. Shorter delays or a missed publication can still occur.', 'debugora' ),
			),
			'cron.overdue.unsupported_schedule' => array(
				'meaning' => __( 'The standard schedule was unavailable or a different scheduler may be in use. Task timing remains unknown.', 'debugora' ),
				'verify'  => __( 'Review scheduled events in Site Health → Status. Ask the site developer or host which scheduler is active.', 'debugora' ),
			),
			'cron.overdue.incomplete_schedule' => array(
				'meaning' => __( 'Only part of the schedule could be validated within the scan limits. Unchecked tasks could still be overdue.', 'debugora' ),
				'verify'  => __( 'Check the specific post and Site Health → Status. Ask the host to check the task schedule if delays continue.', 'debugora' ),
			),
			'https.configuration.mixed_schemes' => array(
				'meaning' => __( 'One configured address uses HTTPS, which protects data in transit. The other uses HTTP.', 'debugora' ),
				'impact'  => __( 'Links, sign-in or editor requests may switch between connection types.', 'debugora' ),
				'related' => __( 'An address mismatch could affect secure connections or editor requests.', 'debugora' ),
				'cause'   => __( 'A partial migration or an upstream service handling HTTPS may explain the difference.', 'debugora' ),
				'steps'   => array(
					__( 'Review both addresses in Settings → General without changing them.', 'debugora' ),
					__( 'Ask the host to verify certificate coverage and how secure traffic reaches WordPress.', 'debugora' ),
					__( 'Back up first. Have a developer test consistent addresses and redirects on staging with a recovery plan.', 'debugora' ),
				),
				'verify'  => __( 'Rescan and test HTTPS, sign-in and saving a draft. Check for certificate or redirect warnings.', 'debugora' ),
				'host'    => __( 'Get help before changing addresses if a proxy handles HTTPS, settings are locked or access could be lost.', 'debugora' ),
			),
			'https.configuration.production_http' => array(
				'meaning' => __( 'Both configured addresses use HTTP. WordPress labels this site as production, which can be a default.', 'debugora' ),
				'impact'  => __( 'If visitors actually use HTTP, the connection may expose submitted data.', 'debugora' ),
				'related' => __( 'These settings can lead to insecure links even when a certificate is available.', 'debugora' ),
				'cause'   => __( 'HTTPS may be managed outside WordPress or the site may still use older addresses.', 'debugora' ),
				'steps'   => array(
					__( 'Confirm this is the live site. Review Settings → General and the HTTPS check in Site Health.', 'debugora' ),
					__( 'Ask the host to confirm HTTPS works for the site before changing addresses.', 'debugora' ),
					__( 'Back up the site and ask a developer to test the migration and rollback on staging.', 'debugora' ),
				),
				'verify'  => __( 'Rescan and check that public pages and sign-in load over HTTPS without warnings.', 'debugora' ),
				'host'    => __( 'Ask the host to review the certificate and redirect setup before switching a live site.', 'debugora' ),
			),
			'https.configuration.nonproduction_http' => array(
				'meaning' => __( 'HTTP can be intentional on a local test copy. Confirm HTTPS before handling private information or going live.', 'debugora' ),
			),
			'https.configuration.both_https' => array(
				'meaning' => __( 'Both addresses specify encrypted connections. This does not test certificate validity, redirects or every page resource.', 'debugora' ),
			),
			'https.configuration.uncertain_schemes' => array(
				'meaning' => __( 'The saved website addresses could not be checked consistently. The connection visitors receive is unknown.', 'debugora' ),
				'verify'  => __( 'Review Settings → General without changing addresses. Check HTTPS in Site Health and confirm any proxy settings with the host.', 'debugora' ),
			),
			'filesystem.uploads.positive_permission_hint' => array(
				'meaning' => __( 'The server reports that the uploads folder appears writable. Storage quotas and actual file creation were not tested.', 'debugora' ),
			),
			'filesystem.uploads.negative_permission_hint' => array(
				'meaning' => __( 'The server did not report write access to the usual media folder.', 'debugora' ),
				'impact'  => __( 'Saving new media may be affected. An external media storage setup could behave differently.', 'debugora' ),
				'related' => __( 'A server that cannot save a new file may reject an otherwise valid upload.', 'debugora' ),
				'cause'   => __( 'File ownership, storage restrictions or a read-only deployment could contribute.', 'debugora' ),
				'steps'   => array(
					__( 'Check Site Health → Info → Filesystem Permissions and confirm where this site stores media.', 'debugora' ),
					__( 'Ask the host to review ownership and the minimum access the web process needs. Avoid granting everyone write access.', 'debugora' ),
				),
				'verify'  => __( 'Rescan and test a small permitted file through Media on staging.', 'debugora' ),
				'host'    => __( 'Contact the host if uploads still fail or the storage location is managed for you.', 'debugora' ),
			),
			'filesystem.uploads.unsupported_directory' => array(
				'meaning' => __( 'A missing, linked, custom or externally managed folder cannot be assessed by this check.', 'debugora' ),
				'verify'  => __( 'Check Site Health → Info → Filesystem Permissions and ask your host where uploads are stored. A skipped check does not establish a permissions fault.', 'debugora' ),
			),
			'debug.configuration.production_display' => array(
				'meaning' => __( 'Debugging and display are both enabled on a site labelled production.', 'debugora' ),
				'impact'  => __( 'If errors appear on public pages, visitors could see technical details. Actual exposure has not been tested.', 'debugora' ),
				'cause'   => __( 'A troubleshooting setting may have been left on, or the environment label may be inaccurate.', 'debugora' ),
				'steps'   => array(
					__( 'Confirm whether this site is public. Check the debugging settings under Advanced Configuration and Privacy.', 'debugora' ),
					__( 'Have the site administrator or host prevent public error display. Use a private staging copy for diagnosis.', 'debugora' ),
					__( 'If configuration edits are necessary, ask a developer to back up and test a reversible change before deployment.', 'debugora' ),
				),
				'verify'  => __( 'Rescan and check public pages without triggering errors. Keep logs private.', 'debugora' ),
				'host'    => __( 'Ask the host to confirm the effective display policy if it is managed outside WordPress.', 'debugora' ),
			),
			'debug.configuration.debug_enabled' => array(
				'meaning' => __( 'Debug mode can collect troubleshooting detail. Logging and showing messages are separate settings.', 'debugora' ),
				'verify'  => __( 'Only use debugging when needed. Check Log Analysis for availability and keep logs out of public access.', 'debugora' ),
			),
			'debug.configuration.debug_disabled' => array(
				'meaning' => __( 'This scan works with debugging off. WordPress ignores the debug display and log settings in this mode. An older log can still appear in Log Analysis.', 'debugora' ),
			),
			'debug.configuration.unknown_configuration' => array(
				'meaning' => __( 'The active debugging or display policy is unclear. Log availability is reported separately.', 'debugora' ),
				'verify'  => __( 'Review Advanced Configuration and Privacy. Ask the host whether public error display is disabled.', 'debugora' ),
			),
			'https.configuration.unknown_environment' => array(
				'meaning' => __( 'Both addresses use HTTP but the site label is unclear. Confirm which copy visitors use before assessing the risk.', 'debugora' ),
				'verify'  => __( 'Check HTTPS in Site Health and confirm the environment with the site owner.', 'debugora' ),
			),
			'debug.configuration.insufficient_data' => array(
				'meaning' => __( 'WordPress did not report a recognizable debug or display setting.', 'debugora' ),
				'verify'  => __( 'Ask the administrator to confirm the display policy. You can still use the other website checks.', 'debugora' ),
			),
			default => self::fallback( $row['finding'] ),
		};
		if ( 'upload.limits.post_below_file' === $id && isset( $facts['file'], $facts['post'] ) ) {
			$guide['meaning'] = sprintf(
				/* translators: 1: maximum individual file size, 2: total request limit. */
				__( 'The file limit is %1$s, but the entire upload request is limited to %2$s.', 'debugora' ),
				size_format( $facts['file'], 2 ),
				size_format( $facts['post'], 2 )
			);
		}
		if ( 'cron.overdue.events_overdue' === $id && isset( $facts['overdue'] ) ) {
			$guide['meaning'] = sprintf(
				/* translators: %s: number of late scheduled entries observed. */
				__( 'The number of scheduled entries more than one hour past due was %s.', 'debugora' ),
				number_format_i18n( $facts['overdue'] )
			);
		}
		if ( 'components.minimums.minimum_not_met' === $id ) {
			$lines = array();
			foreach ( $facts['required'] ?? array() as $platform => $version ) {
				if ( ! isset( $facts['installed'][ $platform ] ) ) {
					continue;
				}
				$lines[] = sprintf(
					/* translators: 1: software platform, 2: installed version, 3: highest required version. */
					__( 'This site runs %1$s %2$s. An active component requires at least %3$s.', 'debugora' ),
					'php' === $platform ? 'PHP' : 'WordPress',
					$facts['installed'][ $platform ],
					$version
				);
			}
			if ( $lines ) {
				$guide['meaning'] = implode( ' ', $lines );
			}
		}
		if ( 'passed' === $row['status'] || 'unavailable' === $row['status'] ) {
			unset( $guide['steps'], $guide['cause'] );
		}
		return $guide;
	}

	private static function fallback( string $finding ): array {
		return array(
			'meaning' => match ( $finding ) {
				'time_budget' => __( 'The scan stopped waiting for this check. Its result is still unknown.', 'debugora' ),
				'read_failed' => __( 'WordPress could not supply this observation. That alone does not indicate a website fault.', 'debugora' ),
				default => __( 'There is no specific guidance for this observation. Avoid making changes based on it alone.', 'debugora' ),
			},
			'verify'  => __( 'Retry the scan. If the result remains unclear, check Tools → Site Health or ask your site administrator.', 'debugora' ),
		);
	}
}
