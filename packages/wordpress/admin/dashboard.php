<?php
/**
 * Single-site diagnostics. All sample text is untrusted.
 *
 * @package Debugora
 */

namespace Debugora;

defined( 'ABSPATH' ) || exit;

$debugora_states   = array(
	'ready'      => __( 'Available', 'debugora' ),
	'empty'      => __( 'The log is empty.', 'debugora' ),
	'custom'     => __( 'Unsupported log location', 'debugora' ),
	'missing'    => __( 'No debug log is available. You can still use Website Diagnostics to check your website.', 'debugora' ),
	'unreadable' => __( 'Log cannot be read', 'debugora' ),
	'unsafe'     => __( 'Unsafe log location or file type', 'debugora' ),
	'changed'    => __( 'Log changed during analysis', 'debugora' ),
);
$debugora_guidance = array(
	'empty'      => __( 'Website Diagnostics works without log entries. Refresh the analysis if a new entry appears.', 'debugora' ),
	'custom'     => __( 'Debugora reads only the standard debug.log in the WordPress content directory.', 'debugora' ),
	'missing'    => __( 'No standard debug.log found.', 'debugora' ),
	'unreadable' => __( 'Ask your site operator to check file and directory permissions.', 'debugora' ),
	'unsafe'     => __( 'Ask your site operator to verify that the standard log is a regular file and has no links.', 'debugora' ),
	'changed'    => __( 'Refresh the analysis after log writes or rotation settle.', 'debugora' ),
);
$debugora_levels   = array(
	'fatal'      => __( 'Fatal', 'debugora' ),
	'parse'      => __( 'Parse', 'debugora' ),
	'warning'    => __( 'Warning', 'debugora' ),
	'notice'     => __( 'Notice', 'debugora' ),
	'deprecated' => __( 'Deprecated', 'debugora' ),
	'unknown'    => __( 'Unclassified', 'debugora' ),
);
$debugora_sources  = array(
	'plugin'  => __( 'Plugin', 'debugora' ),
	'theme'   => __( 'Theme', 'debugora' ),
	'core'    => __( 'WordPress core', 'debugora' ),
	'unknown' => __( 'Unknown', 'debugora' ),
);
$debugora_on       = __( 'On', 'debugora' );
$debugora_off      = __( 'Off', 'debugora' );
$debugora_state    = $log['state'];
$debugora_groups   = $sample['groups'] ?? array();
$debugora_total    = $sample ? array_sum( $sample['counts'] ) : 0;
$debugora_status   = array(
	'WP_DEBUG'                       => WP_DEBUG ? $debugora_on : $debugora_off,
	'WP_DEBUG_LOG'                   => WP_DEBUG_LOG ? $debugora_on : $debugora_off,
	'WP_DEBUG_DISPLAY'               => is_bool( WP_DEBUG_DISPLAY ) ? ( WP_DEBUG_DISPLAY ? $debugora_on : $debugora_off ) : __( 'Unconfirmed', 'debugora' ),
	__( 'Log location', 'debugora' ) => 'custom' === $debugora_state ? __( 'Unsupported custom location', 'debugora' ) : __( 'Standard debug.log', 'debugora' ),
	__( 'Readability', 'debugora' )  => $sample ? __( 'Readable', 'debugora' ) : __( 'Unavailable', 'debugora' ),
);
if ( isset( $log['size'] ) ) {
	$debugora_status[ __( 'File size', 'debugora' ) ]           = size_format( $log['size'], 2 );
	$debugora_status[ __( 'Last modified (UTC)', 'debugora' ) ] = gmdate( 'Y-m-d H:i:s', $log['mtime'] );
}
if ( $sample ) {
	$debugora_status[ __( 'Analyzed at (UTC)', 'debugora' ) ] = gmdate( 'Y-m-d H:i:s', $timestamp );
}
?>
<div class="wrap debugora">
	<header class="debugora-header">
		<div>
			<h1><span class="dashicons dashicons-chart-line" aria-hidden="true"></span>Debugora</h1>
			<p class="debugora-tagline"><?php esc_html_e( 'Debug smarter. Build better.', 'debugora' ); ?></p>
		</div>
		<div class="debugora-actions">
			<span>
				<?php
				/* translators: %s: plugin version. */
				echo esc_html( sprintf( __( 'Version %s', 'debugora' ), DEBUGORA_VERSION ) );
				?>
			</span>
		</div>
	</header>

	<?php require __DIR__ . '/scan.php'; ?>
	<div id="debugora-prompt" hidden>
		<div class="debugora-actions">
			<label for="debugora-target"><?php esc_html_e( 'Choose your AI assistant', 'debugora' ); ?></label>
			<select id="debugora-target" autocomplete="off" aria-describedby="debugora-profile">
				<option value="chatgpt"><?php esc_html_e( 'ChatGPT', 'debugora' ); ?></option>
				<option value="codex"><?php esc_html_e( 'Codex', 'debugora' ); ?></option>
				<option value="claude"><?php esc_html_e( 'Claude', 'debugora' ); ?></option>
				<option value="claude-code"><?php esc_html_e( 'Claude Code', 'debugora' ); ?></option>
				<option value="universal" selected><?php esc_html_e( 'Universal AI assistant', 'debugora' ); ?></option>
			</select>
			<button type="button" class="button button-primary" id="debugora-generate">
				<span><?php esc_html_e( 'Generate prompt', 'debugora' ); ?></span>
				<span hidden><?php esc_html_e( 'Regenerate prompt', 'debugora' ); ?></span>
			</button>
			<button type="button" class="button-link" id="debugora-close"><?php esc_html_e( 'Close panel', 'debugora' ); ?></button>
		</div>
		<p id="debugora-profile" aria-live="polite">
			<span><?php esc_html_e( 'Get explanations and step-by-step troubleshooting guidance.', 'debugora' ); ?></span>
			<span hidden><?php esc_html_e( 'Investigate code and propose a repair in an authorized development workspace.', 'debugora' ); ?>
				<strong><?php esc_html_e( 'Grant access only to an authorized development or staging workspace.', 'debugora' ); ?></strong>
			</span>
		</p>
		<div id="debugora-discard" hidden>
			<p role="alert"><?php esc_html_e( 'This will replace your edited prompt. Keep editing or discard your changes?', 'debugora' ); ?></p>
			<button type="button" class="button" id="debugora-keep"><?php esc_html_e( 'Keep editing', 'debugora' ); ?></button>
			<button type="button" class="button-link" id="debugora-replace"><?php esc_html_e( 'Discard edits', 'debugora' ); ?></button>
		</div>
		<div role="status" id="debugora-prompt-status">
			<span data-state="changed" hidden><?php esc_html_e( 'The finding changed or expired. Scan again and review the new results before generating a prompt.', 'debugora' ); ?></span>
			<span data-state="unavailable" hidden><?php esc_html_e( 'Unable to generate this prompt. Check your session and scan again.', 'debugora' ); ?></span>
			<span data-state="loading" hidden><?php esc_html_e( 'Generating prompt…', 'debugora' ); ?></span>
			<span data-state="stale" hidden><?php esc_html_e( 'The sample changed. Refresh the analysis and try again.', 'debugora' ); ?></span>
			<span data-state="failed" hidden><?php esc_html_e( 'Prompt unavailable. Refresh the analysis and try again.', 'debugora' ); ?></span>
			<span data-state="ready" hidden><?php esc_html_e( 'Prompt generated. Review and edit it before copying.', 'debugora' ); ?></span>
			<span data-state="copied" hidden><?php esc_html_e( 'Prompt copied.', 'debugora' ); ?></span>
			<span data-state="manual" hidden><?php esc_html_e( 'Automatic copying is unavailable. Select and copy the prompt manually.', 'debugora' ); ?></span>
		</div>
		<div id="debugora-editor" hidden>
			<label for="debugora-prompt-text"><?php esc_html_e( 'Prompt preview', 'debugora' ); ?></label>
			<strong id="debugora-edited" hidden><?php esc_html_e( 'Edited locally', 'debugora' ); ?></strong>
			<textarea id="debugora-prompt-text" rows="12" dir="ltr" autocomplete="off" spellcheck="false" aria-describedby="debugora-sharing"></textarea>
			<p id="debugora-sharing"><?php esc_html_e( 'Generated locally. Review the prompt before sharing it with an AI assistant.', 'debugora' ); ?><br><?php esc_html_e( 'Masking is best-effort and may miss sensitive information. Debugora does not send this prompt to any AI service.', 'debugora' ); ?>
				<strong><?php esc_html_e( 'Manual edits may introduce sensitive data.', 'debugora' ); ?></strong>
			</p>
			<button type="button" class="button button-primary" id="debugora-copy"><?php esc_html_e( 'Copy prompt', 'debugora' ); ?></button>
		</div>
	</div>

	<div class="debugora-section-title">
		<h2><?php esc_html_e( 'Log Analysis', 'debugora' ); ?></h2>
		<a id="debugora-refresh" class="button" href="<?php echo esc_url( admin_url( 'tools.php?page=debugora' ) ); ?>"><?php esc_html_e( 'Refresh analysis', 'debugora' ); ?></a>
	</div>
	<?php if ( 'ready' !== $debugora_state ) : ?>
		<p class="debugora-panel debugora-log-status">
			<?php echo esc_html( $debugora_states[ $debugora_state ] ); ?>
			<?php echo esc_html( 'missing' === $debugora_state ? '' : $debugora_guidance[ $debugora_state ] ); ?>
		</p>
	<?php endif; ?>
	<?php if ( $sample ) : ?>
		<h2><?php esc_html_e( 'Analysis summary', 'debugora' ); ?></h2>
		<div class="debugora-panel">
			<dl class="debugora-facts">
				<div><dt><?php esc_html_e( 'Entries analyzed', 'debugora' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $debugora_total ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Groups retained', 'debugora' ); ?></dt><dd><?php echo esc_html( number_format_i18n( count( $debugora_groups ) ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Bytes sampled', 'debugora' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $sample['bytes'] ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Sample status', 'debugora' ); ?></dt><dd><?php echo esc_html( $sample['limited'] ? __( 'Partial or adjusted', 'debugora' ) : __( 'No truncation detected', 'debugora' ) ); ?></dd></div>
			</dl>
			<?php if ( $sample['limited'] ) : ?>
				<p><?php esc_html_e( 'Limits or malformed entries may omit older data, discard fragments or shorten long text.', 'debugora' ); ?></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Severity totals cover the analyzed sample, including entries in groups omitted from the list.', 'debugora' ); ?></p>
			<div class="debugora-counts">
				<?php foreach ( $debugora_levels as $debugora_key => $debugora_label ) : ?>
					<button type="button" class="debugora-count" data-filter="<?php echo esc_attr( $debugora_key ); ?>" aria-pressed="false" disabled>
						<?php echo esc_html( $debugora_label ); ?>
						<strong><?php echo esc_html( number_format_i18n( $sample['counts'][ $debugora_key ] ) ); ?></strong>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<h2><?php esc_html_e( 'Error groups', 'debugora' ); ?></h2>
		<?php if ( $sample['hidden'] ) : ?>
			<p><?php esc_html_e( 'The list and report group rows cover the 100 most recently encountered distinct groups. Older groups were omitted.', 'debugora' ); ?></p>
		<?php endif; ?>
		<?php if ( ! $debugora_groups ) : ?>
			<p class="debugora-panel"><?php esc_html_e( 'No entries to display. You can still scan your website.', 'debugora' ); ?></p>
		<?php else : ?>
			<?php if ( $debugora_total === $sample['counts']['unknown'] ) : ?>
				<p><?php esc_html_e( 'No entries matched a recognized PHP severity. Review the unclassified groups below.', 'debugora' ); ?></p>
			<?php endif; ?>
			<p><?php esc_html_e( 'Source categories are inferred from file locations and are only a starting point for investigation.', 'debugora' ); ?></p>
			<noscript><p><?php esc_html_e( 'Enable JavaScript to filter, sort or reveal details. Masked groups and the text report are available below.', 'debugora' ); ?></p></noscript>
			<div class="debugora-filters" hidden>
				<label><?php esc_html_e( 'Search masked messages', 'debugora' ); ?><input type="search" id="debugora-search" maxlength="160" autocomplete="off"></label>
				<?php
				foreach ( array(
					'severity' => $debugora_levels,
					'source'   => $debugora_sources,
				) as $debugora_field => $debugora_choices ) :
					?>
					<label>
						<?php echo esc_html( 'severity' === $debugora_field ? __( 'Severity', 'debugora' ) : __( 'Inferred source', 'debugora' ) ); ?>
						<select id="debugora-<?php echo esc_attr( $debugora_field ); ?>">
							<option value=""><?php esc_html_e( 'All', 'debugora' ); ?></option>
							<?php foreach ( $debugora_choices as $debugora_key => $debugora_label ) : ?>
								<option value="<?php echo esc_attr( $debugora_key ); ?>"><?php echo esc_html( $debugora_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endforeach; ?>
				<label><?php esc_html_e( 'Sort by', 'debugora' ); ?>
					<select id="debugora-sort">
						<option value="severity"><?php esc_html_e( 'Severity priority', 'debugora' ); ?></option>
						<option value="count"><?php esc_html_e( 'Most occurrences', 'debugora' ); ?></option>
					</select>
				</label>
				<button type="button" class="button" id="debugora-reset"><?php esc_html_e( 'Reset filters', 'debugora' ); ?></button>
			</div>
			<?php
			/* translators: 1: matching group count, 2: total number of displayed groups. */
			$debugora_result = __( 'Groups shown (%1$s of %2$s)', 'debugora' );
			?>
			<p id="debugora-results" role="status" data-format="<?php echo esc_attr( $debugora_result ); ?>" hidden></p>
			<p class="debugora-panel" id="debugora-none" hidden><?php esc_html_e( 'No matching groups. Change your search or reset filters.', 'debugora' ); ?></p>
			<div id="debugora-groups">
				<?php foreach ( Admin::group_order( $debugora_groups ) as $debugora_index ) : ?>
					<?php $debugora_group = $debugora_groups[ $debugora_index ]; ?>
					<details class="debugora-group" data-severity="<?php echo esc_attr( $debugora_group['severity'] ); ?>" data-source="<?php echo esc_attr( $debugora_group['source'] ); ?>" data-count="<?php echo esc_attr( $debugora_group['count'] ); ?>">
						<summary>
							<strong class="debugora-severity"><?php echo esc_html( $debugora_levels[ $debugora_group['severity'] ] ); ?></strong>
							<span class="debugora-occurrences">
								<?php
								/* translators: %s: number of occurrences. */
								echo esc_html( sprintf( _n( '%s occurrence', '%s occurrences', $debugora_group['count'], 'debugora' ), number_format_i18n( $debugora_group['count'] ) ) );
								?>
							</span>
							<span class="debugora-source"><?php echo esc_html( $debugora_sources[ $debugora_group['source'] ] ); ?></span>
							<?php if ( '' !== $debugora_group['latest'] ) : ?>
								<span class="debugora-time"><span class="screen-reader-text"><?php esc_html_e( 'Last timestamp in file order', 'debugora' ); ?> </span><bdi><?php echo esc_html( $debugora_group['latest'] ); ?></bdi></span>
							<?php endif; ?>
							<bdi class="debugora-message"><?php echo esc_html( Privacy::message( $debugora_group ) ); ?></bdi>
						</summary>
						<div class="debugora-detail">
							<dl class="debugora-facts">
								<div><dt><?php esc_html_e( 'First timestamp in file order', 'debugora' ); ?></dt><dd><?php echo esc_html( '' === $debugora_group['first'] ? __( 'Unavailable', 'debugora' ) : $debugora_group['first'] ); ?></dd></div>
								<div><dt><?php esc_html_e( 'Last timestamp in file order', 'debugora' ); ?></dt><dd><?php echo esc_html( '' === $debugora_group['latest'] ? __( 'Unavailable', 'debugora' ) : $debugora_group['latest'] ); ?></dd></div>
							</dl>
							<?php if ( $debugora_group['cut'] ) : ?>
								<p><?php esc_html_e( 'Incomplete or adjusted entry', 'debugora' ); ?></p>
							<?php endif; ?>
							<form class="debugora-reveal" hidden action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
								<input type="hidden" name="action" value="debugora_reveal">
								<input type="hidden" name="debugora_snapshot" value="<?php echo esc_attr( $snapshot ); ?>">
								<input type="hidden" name="debugora_selection" value="<?php echo esc_attr( $debugora_index ); ?>">
								<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'debugora_reveal_' . $snapshot . '_' . $debugora_index ) ); ?>">
								<p id="debugora-warning-<?php echo esc_attr( $debugora_index ); ?>"><?php esc_html_e( 'Stop screen sharing before revealing details. This group may contain credentials, personal data, file paths and traces.', 'debugora' ); ?></p>
								<button class="button" type="submit" aria-describedby="debugora-warning-<?php echo esc_attr( $debugora_index ); ?>"><?php esc_html_e( 'Show unmasked details', 'debugora' ); ?></button>
								<button class="button" type="button" hidden><?php esc_html_e( 'Return to masked view', 'debugora' ); ?></button>
								<div class="debugora-feedback" role="status">
									<strong hidden><?php esc_html_e( 'Unmasked details visible', 'debugora' ); ?></strong>
									<span data-pending hidden><?php esc_html_e( 'Requesting unmasked details…', 'debugora' ); ?></span>
									<span data-stale hidden><?php esc_html_e( 'Details unavailable because the sample changed. Refresh the analysis and try again.', 'debugora' ); ?></span>
									<span data-error hidden><?php esc_html_e( 'Details unavailable. Refresh the analysis and try again.', 'debugora' ); ?></span>
								</div>
								<pre dir="ltr" hidden></pre>
							</form>
							<button type="button" class="button debugora-prompt-toggle" hidden aria-expanded="false" aria-controls="debugora-prompt" data-nonce="<?php echo esc_attr( wp_create_nonce( 'debugora_prompt_' . $snapshot . '_' . $debugora_index ) ); ?>"><?php esc_html_e( 'Generate AI Prompt', 'debugora' ); ?></button>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Diagnostic report', 'debugora' ); ?></h2>
		<div class="debugora-panel">
			<p><?php esc_html_e( 'Review before sharing. The report includes software versions, settings, sample limits and counts. It excludes log messages, log timestamps, paths and traces.', 'debugora' ); ?></p>
			<p><?php esc_html_e( 'Totals cover the analyzed sample. Group rows cover the retained groups regardless of filters or sort order.', 'debugora' ); ?></p>
			<details class="debugora-report">
				<summary><?php esc_html_e( 'Preview text report', 'debugora' ); ?></summary>
				<pre id="debugora-preview" dir="ltr"><?php echo esc_html( $report ); ?></pre>
			</details>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="debugora_export">
				<input type="hidden" name="debugora_snapshot" value="<?php echo esc_attr( $snapshot ); ?>">
				<?php $debugora_selection = $timestamp . '_' . hash( 'sha256', $report ); ?>
				<input type="hidden" name="debugora_selection" value="<?php echo esc_attr( $debugora_selection ); ?>">
				<?php wp_nonce_field( 'debugora_export_' . $snapshot . '_' . $debugora_selection, '_wpnonce', false ); ?>
				<button class="button" type="submit"><?php esc_html_e( 'Download text report', 'debugora' ); ?></button>
			</form>
		</div>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Advanced Configuration and Privacy', 'debugora' ); ?></h2>
	<div class="debugora-panel">
		<details>
			<summary><?php esc_html_e( 'Debug configuration and log status', 'debugora' ); ?></summary>
			<p><?php echo esc_html( 'missing' === $debugora_state ? $debugora_guidance['missing'] : $debugora_states[ $debugora_state ] ); ?></p>
			<dl class="debugora-facts">
				<?php foreach ( $debugora_status as $debugora_label => $debugora_value ) : ?>
					<div><dt><?php echo esc_html( $debugora_label ); ?></dt><dd><?php echo esc_html( $debugora_value ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<?php if ( ! WP_DEBUG ) : ?>
				<p><?php esc_html_e( 'With WP_DEBUG off, WordPress ignores the debug display and log settings.', 'debugora' ); ?></p>
			<?php endif; ?>
			<?php if ( ! WP_DEBUG || ! WP_DEBUG_LOG ) : ?>
				<p><?php esc_html_e( 'WordPress debug logging is inactive. An existing standard log can still be reviewed.', 'debugora' ); ?></p>
			<?php endif; ?>
		</details>
		<p><?php esc_html_e( 'Masking is best-effort. Keep diagnostics private because unrecognized secrets can remain visible.', 'debugora' ); ?></p>
		<p><?php esc_html_e( 'Limit production debugging and log retention. Restrict direct web access to debug.log on your server.', 'debugora' ); ?></p>
	</div>
</div>
