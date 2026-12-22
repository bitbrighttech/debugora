<?php
/**
 * Independent website scan controls. No observations on initial render.
 *
 * @package Debugora
 */

namespace Debugora;

defined( 'ABSPATH' ) || exit;

$debugora_symptoms = array(
	'upload_files'            => array( 'upload', __( 'Unable to upload files', 'debugora' ) ),
	'scheduled_posts'         => array( 'calendar-alt', __( 'Scheduled posts not publishing', 'debugora' ) ),
	'editor'                  => array( 'edit-page', __( 'Editor problems', 'debugora' ) ),
	'component_compatibility' => array( 'admin-plugins', __( 'Plugin or theme compatibility', 'debugora' ) ),
	'resource_limits'         => array( 'performance', __( 'Resource limitations', 'debugora' ) ),
	'https'                   => array( 'lock', __( 'HTTPS problems', 'debugora' ) ),
);
$debugora_changes  = array(
	'new'                => __( 'Newly detected issues', 'debugora' ),
	'worsened'           => __( 'Worsened conditions', 'debugora' ),
	'resolved'           => __( 'Resolved issues', 'debugora' ),
	'improved'           => __( 'Improved conditions', 'debugora' ),
	'persistent'         => __( 'Persistent issues', 'debugora' ),
	'became_unavailable' => __( 'Newly unavailable checks', 'debugora' ),
	'changed'            => __( 'Changed observations', 'debugora' ),
	'not_comparable'     => __( 'Incomparable checks', 'debugora' ),
	'unchanged'          => __( 'Unchanged results', 'debugora' ),
);
$debugora_manual   = array(
	'upload_files'            => __( 'Compare the file size with the limit shown in Media. Try a smaller supported file and note the exact message.', 'debugora' ),
	'scheduled_posts'         => __( 'Check the status under Posts and the time zone in Settings → General. Review scheduled events and loopbacks in Site Health.', 'debugora' ),
	'editor'                  => __( 'Try saving a new test draft. Check the REST API result in Site Health and note whether one post or every post is affected.', 'debugora' ),
	'component_compatibility' => __( 'Review the requirements for the installed versions. Ask a developer to reproduce the issue on a staging copy.', 'debugora' ),
	'resource_limits'         => __( 'Record the task and time of the interruption. Compare Site Health → Info → Server with hosting limits and ask the host to check usage at that time.', 'debugora' ),
	'https'                   => __( 'Check the browser certificate on an affected page and the HTTPS result in Site Health. Ask the host to review redirects before changing addresses.', 'debugora' ),
);
?>
<section class="debugora-site" aria-labelledby="debugora-intro">
	<form id="debugora-scan" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2 id="debugora-intro"><?php esc_html_e( 'Website Diagnostics', 'debugora' ); ?></h2>
		<p><?php esc_html_e( 'Scan your website for common configuration, compatibility and resource issues. No debugging configuration required.', 'debugora' ); ?></p>
		<input type="hidden" name="action" value="debugora_scan">
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'debugora_scan' ) ); ?>">
		<button type="submit" class="button button-primary">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<span><?php esc_html_e( 'Scan My Website', 'debugora' ); ?></span>
			<span hidden><?php esc_html_e( 'Scan Again', 'debugora' ); ?></span>
			<span hidden><?php esc_html_e( 'Retry scan', 'debugora' ); ?></span>
		</button>
		<p class="debugora-local"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span><?php esc_html_e( 'Runs locally. No settings are changed.', 'debugora' ); ?></p>
		<svg class="debugora-illustration" aria-hidden="true" focusable="false" viewBox="0 0 260 160" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round">
			<rect x="22" y="14" width="210" height="128" rx="10" fill="#28475f" />
			<path d="M22 43H232M38 29h1m10 0h1m10 0h1" />
			<path stroke="#73edcf" stroke-width="4" d="M4 94h66l13-23 19 45 22-59 17 37h64" />
			<circle cx="213" cy="119" r="31" stroke="#73edcf" fill="#0f766e" />
			<path stroke="white" stroke-width="5" d="m200 119 9 9 17-19" />
		</svg>
	</form>
	<div id="debugora-scan-feedback" role="status" aria-atomic="true">
		<span hidden data-scan="busy"><progress></progress> <?php esc_html_e( 'Scanning your website…', 'debugora' ); ?></span>
		<span hidden data-scan="error"><?php esc_html_e( 'Unable to complete the scan. Check your connection and retry.', 'debugora' ); ?></span>
		<span hidden data-scan="session"><?php esc_html_e( 'Your session or security check expired. Sign in again if needed and refresh this page.', 'debugora' ); ?></span>
		<span hidden data-scan="expired"><?php esc_html_e( 'The baseline expired or could not be verified. Scan again to start a new comparison.', 'debugora' ); ?></span>
		<span hidden data-scan="timeout"><?php esc_html_e( 'This scan took too long. Please retry.', 'debugora' ); ?></span>
		<span hidden data-scan="complete" class="screen-reader-text"><?php esc_html_e( 'Scan complete', 'debugora' ); ?></span>
		<span hidden data-scan="partial" class="screen-reader-text"><?php esc_html_e( 'Scan partially completed', 'debugora' ); ?></span>
	</div>
	<div id="debugora-symptoms" hidden>
		<div class="debugora-section-title">
			<h2><?php esc_html_e( 'Troubleshoot a Problem', 'debugora' ); ?></h2>
			<button type="button" class="button-link" id="debugora-all" hidden><?php esc_html_e( 'All Results', 'debugora' ); ?></button>
		</div>
		<p><?php esc_html_e( 'What are you experiencing?', 'debugora' ); ?></p>
		<div class="debugora-choices">
			<?php foreach ( $debugora_symptoms as $debugora_key => list( $debugora_icon, $debugora_label ) ) : ?>
				<button type="button" data-symptom="<?php echo esc_attr( $debugora_key ); ?>" data-manual="<?php echo esc_attr( $debugora_manual[ $debugora_key ] ); ?>" aria-pressed="false">
					<span class="dashicons dashicons-<?php echo esc_attr( $debugora_icon ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $debugora_label ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
	<section id="debugora-findings" aria-labelledby="debugora-results-title" hidden>
		<div class="debugora-section-title">
			<h2 id="debugora-results-title" tabindex="-1"><?php esc_html_e( 'Scan Results', 'debugora' ); ?></h2>
			<span><strong id="debugora-completed"></strong> · <time></time></span>
		</div>
		<div class="debugora-totals">
			<?php foreach ( Scan_View::statuses() as $debugora_key => $debugora_label ) : ?>
				<button type="button" data-status="<?php echo esc_attr( $debugora_key ); ?>" class="debugora-count" aria-pressed="false">
					<span><?php echo esc_html( $debugora_label ); ?></span><strong></strong>
				</button>
			<?php endforeach; ?>
		</div>
		<p id="debugora-filter-info" role="status">
			<strong></strong>
			<span hidden><?php esc_html_e( 'These checks could not identify a cause. The problem may still exist.', 'debugora' ); ?></span>
			<span hidden><?php esc_html_e( 'No findings match this status.', 'debugora' ); ?></span>
			<span hidden><?php esc_html_e( 'REST API and loopback verification are available in Site Health.', 'debugora' ); ?></span>
			<span hidden class="debugora-manual"></span>
		</p>
		<div id="debugora-cards"></div>
		<template id="debugora-card">
			<details class="debugora-finding">
				<summary>
					<span class="debugora-severity"></span> <span class="debugora-category"></span>
					<strong></strong>
					<span class="debugora-observation"></span>
				</summary>
				<div class="debugora-detail">
					<div class="debugora-guide"></div>
					<details class="debugora-evidence">
						<summary><?php esc_html_e( 'What we found', 'debugora' ); ?></summary>
						<dl class="debugora-facts"></dl>
					</details>
					<p class="debugora-note"></p>
					<details class="debugora-steps">
						<summary><?php esc_html_e( 'How to fix', 'debugora' ); ?></summary>
						<ol></ol>
					</details>
					<div class="debugora-verify"></div>
					<div class="debugora-check-again">
						<p><?php esc_html_e( 'Make changes in another tab. Return here, scan again and compare results. A baseline lasts 30 minutes and is lost on refresh or navigation. Retest the original problem even if this finding clears.', 'debugora' ); ?></p>
						<button class="button debugora-recheck" type="button"><?php esc_html_e( 'Scan Again', 'debugora' ); ?></button>
					</div>
					<button class="button debugora-prompt-toggle" type="button" aria-expanded="false" aria-controls="debugora-prompt" hidden><?php esc_html_e( 'Generate AI Prompt', 'debugora' ); ?></button>
					<?php if ( current_user_can( 'view_site_health_checks' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Site Health (opens in a new tab)', 'debugora' ); ?></a>
					<?php else : ?>
						<span><?php esc_html_e( 'Ask a site administrator to check Site Health.', 'debugora' ); ?></span>
					<?php endif; ?>
				</div>
			</details>
		</template>
	</section>
	<section id="debugora-comparison" hidden>
		<div class="debugora-section-title">
			<h2><?php esc_html_e( 'Before-and-After Comparison', 'debugora' ); ?></h2>
			<button type="button" class="button" id="debugora-again"><?php esc_html_e( 'Scan Again', 'debugora' ); ?></button>
		</div>
		<div class="debugora-panel">
			<div role="status">
				<strong id="debugora-baseline"><?php esc_html_e( 'Baseline', 'debugora' ); ?> · <time></time></strong>
				<span id="debugora-cleared" hidden><?php esc_html_e( 'Comparison cleared.', 'debugora' ); ?></span>
				<span id="debugora-lost" hidden><?php esc_html_e( 'This baseline expired.', 'debugora' ); ?></span>
			</div>
			<p><?php esc_html_e( 'Keep this tab open. Make changes in another tab, then scan again. Baselines last 30 minutes and are lost on refresh or navigation.', 'debugora' ); ?></p>
			<div class="debugora-actions">
				<button type="button" class="button" id="debugora-compare" aria-expanded="false" aria-controls="debugora-changes" hidden><?php esc_html_e( 'Compare Results', 'debugora' ); ?></button>
				<button type="button" class="button" id="debugora-set" hidden><?php esc_html_e( 'Set as New Baseline', 'debugora' ); ?></button>
				<button type="button" class="button-link" id="debugora-clear"><?php esc_html_e( 'Clear Comparison', 'debugora' ); ?></button>
			</div>
			<div id="debugora-changes" hidden>
				<p><?php esc_html_e( 'Changes cover the full scan. A resolved finding means the check changed. Repeat the original task to see whether the problem remains. Unavailable or incomparable checks do not confirm a resolution.', 'debugora' ); ?></p>
				<?php foreach ( $debugora_changes as $debugora_key => $debugora_label ) : ?>
					<details data-change="<?php echo esc_attr( $debugora_key ); ?>">
						<summary><?php echo esc_html( $debugora_label ); ?> <strong></strong></summary>
						<ul></ul>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
</section>
