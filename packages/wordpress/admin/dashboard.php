<?php
/**
 * Single-site diagnostics. All sample text is untrusted.
 *
 * @package Debugora
 */

namespace Debugora;

defined( 'ABSPATH' ) || exit;

$states  = array(
	'ready'      => __( 'Available', 'debugora' ),
	'empty'      => __( 'The log is empty.', 'debugora' ),
	'custom'     => __( 'Custom log locations are unsupported. Only the standard debug.log can be read.', 'debugora' ),
	'missing'    => __( 'No standard debug.log found.', 'debugora' ),
	'unreadable' => __( 'The log or content directory is inaccessible.', 'debugora' ),
	'unsafe'     => __( 'Refused an unsafe location, link or file type.', 'debugora' ),
	'changed'    => __( 'The log changed or could not be read consistently. Refresh to retry.', 'debugora' ),
);
$levels  = array(
	'fatal'      => __( 'Fatal', 'debugora' ),
	'parse'      => __( 'Parse', 'debugora' ),
	'warning'    => __( 'Warning', 'debugora' ),
	'notice'     => __( 'Notice', 'debugora' ),
	'deprecated' => __( 'Deprecated', 'debugora' ),
	'unknown'    => __( 'Unclassified', 'debugora' ),
);
$sources = array(
	'plugin'  => __( 'Plugin', 'debugora' ),
	'theme'   => __( 'Theme', 'debugora' ),
	'core'    => __( 'WordPress core', 'debugora' ),
	'unknown' => __( 'Unknown', 'debugora' ),
);
$on      = __( 'On', 'debugora' );
$off     = __( 'Off', 'debugora' );
?>
<div class="wrap debugora">
	<h1>Debugora</h1>
	<p><?php esc_html_e( 'Review recent WordPress errors. Debugora never changes the log or your debug settings.', 'debugora' ); ?></p>
	<div class="notice notice-warning inline"><p><?php esc_html_e( 'Log details may contain confidential information. Keep this screen private and review reports before sharing.', 'debugora' ); ?></p></div>
	<h2><?php esc_html_e( 'Debug configuration', 'debugora' ); ?></h2>
	<div class="debugora-panel">
		<p><strong>WP_DEBUG</strong> <?php echo esc_html( WP_DEBUG ? $on : $off ); ?> · <strong>WP_DEBUG_LOG</strong> <?php echo esc_html( WP_DEBUG_LOG ? $on : $off ); ?></p>
		<p><strong><?php esc_html_e( 'Standard location', 'debugora' ); ?></strong>
			<?php echo esc_html( 'custom' === $log['state'] ? __( 'Unsupported', 'debugora' ) : ( WP_DEBUG && WP_DEBUG_LOG ? __( 'Configured', 'debugora' ) : __( 'Logging inactive', 'debugora' ) ) ); ?>
		</p>
		<p><strong>debug.log</strong> <?php echo esc_html( $states[ $log['state'] ] ); ?>
			· <strong><?php esc_html_e( 'Readable', 'debugora' ); ?></strong>
			<?php echo esc_html( $sample ? __( 'Yes', 'debugora' ) : __( 'No or unavailable', 'debugora' ) ); ?>
		</p>
		<?php if ( isset( $log['size'] ) ) : ?>
			<p><strong><?php esc_html_e( 'File size', 'debugora' ); ?></strong> <?php echo esc_html( size_format( $log['size'], 2 ) ); ?>
			· <strong><?php esc_html_e( 'Last modified', 'debugora' ); ?></strong> <?php echo esc_html( gmdate( 'Y-m-d H:i:s', $log['mtime'] ) ); ?> UTC</p>
		<?php endif; ?>
		<a class="button" href="<?php echo esc_url( admin_url( 'tools.php?page=debugora' ) ); ?>"><?php esc_html_e( 'Refresh analysis', 'debugora' ); ?></a>
	</div>
	<?php if ( $sample ) : ?>
		<h2><?php esc_html_e( 'Recent sample', 'debugora' ); ?></h2>
		<p>
			<?php
			/* translators: 1: bytes read, 2: entries analyzed. */
			echo esc_html( sprintf( __( '%1$s bytes read · %2$s entries analyzed. Counts apply only to this sample.', 'debugora' ), number_format_i18n( $sample['bytes'] ), number_format_i18n( array_sum( $sample['counts'] ) ) ) );
			?>
		</p>
		<?php if ( $sample['limited'] ) : ?>
			<p><strong><?php esc_html_e( 'Partial or adjusted sample. Older data, incomplete lines, invalid characters or long text may have been omitted or shortened.', 'debugora' ); ?></strong></p>
		<?php endif; ?>
		<div class="debugora-counts">
			<?php foreach ( $levels as $key => $label ) : ?>
				<div class="debugora-panel"><?php echo esc_html( $label ); ?><strong><?php echo esc_html( number_format_i18n( $sample['counts'][ $key ] ) ); ?></strong></div>
			<?php endforeach; ?>
		</div>
		<h2><?php esc_html_e( 'Grouped errors', 'debugora' ); ?></h2>
		<?php if ( $sample['hidden'] ) : ?>
			<p><?php esc_html_e( 'Showing only the 100 most recent distinct groups. Filters apply to these groups.', 'debugora' ); ?></p>
		<?php endif; ?>
		<?php if ( ! $sample['groups'] ) : ?>
			<p><?php esc_html_e( 'No entries to display.', 'debugora' ); ?></p>
		<?php else : ?>
			<div class="debugora-filters" hidden>
				<label><?php esc_html_e( 'Search messages and files', 'debugora' ); ?><input type="search" id="debugora-search" maxlength="160" autocomplete="off"></label>
				<?php
				foreach ( array(
					'severity' => $levels,
					'source'   => $sources,
				) as $field => $choices ) :
					?>
					<label><?php echo esc_html( 'severity' === $field ? __( 'Severity', 'debugora' ) : __( 'Inferred source', 'debugora' ) ); ?>
						<select id="debugora-<?php echo esc_attr( $field ); ?>">
							<option value=""><?php esc_html_e( 'All', 'debugora' ); ?></option>
							<?php foreach ( $choices as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endforeach; ?>
			</div>
			<p role="status" id="debugora-none" hidden><?php esc_html_e( 'No matching groups.', 'debugora' ); ?></p>
			<?php foreach ( $sample['groups'] as $group ) : ?>
				<details class="debugora-panel" data-severity="<?php echo esc_attr( $group['severity'] ); ?>" data-source="<?php echo esc_attr( $group['source'] ); ?>">
					<summary>
						<strong><?php echo esc_html( $levels[ $group['severity'] ] . ' × ' . $group['count'] ); ?></strong>
						· <?php esc_html_e( 'Inferred source', 'debugora' ); ?> <?php echo esc_html( $sources[ $group['source'] ] ); ?>
						<span class="debugora-message"><?php echo esc_html( $group['message'] ); ?></span>
					</summary>
					<p><?php esc_html_e( 'First observed', 'debugora' ); ?> <?php echo esc_html( $group['first'] ? $group['first'] : '—' ); ?> · <?php esc_html_e( 'Latest observed', 'debugora' ); ?> <?php echo esc_html( $group['latest'] ? $group['latest'] : '—' ); ?></p>
					<code><?php echo esc_html( $group['file'] ? $group['file'] . ':' . $group['line'] : '—' ); ?></code>
					<?php
					if ( $group['cut'] ) :
						?>
						<p><?php esc_html_e( 'Incomplete or adjusted entry', 'debugora' ); ?></p><?php endif; ?>
					<?php
					if ( $group['context'] ) :
						?>
						<pre><?php echo esc_html( $group['context'] ); ?></pre><?php endif; ?>
				</details>
			<?php endforeach; ?>
		<?php endif; ?>
		<h2><?php esc_html_e( 'Diagnostic report preview', 'debugora' ); ?></h2>
		<p><?php esc_html_e( 'Includes versions, settings and sample metadata for all displayed groups regardless of filters. Messages, paths and traces are excluded.', 'debugora' ); ?></p>
		<pre class="debugora-panel" id="debugora-preview"><?php echo esc_html( $report ); ?></pre>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="debugora_export">
			<input type="hidden" name="debugora_time" value="<?php echo esc_attr( $timestamp ); ?>">
			<?php $digest = hash( 'sha256', $report ); ?>
			<input type="hidden" name="debugora_hash" value="<?php echo esc_attr( $digest ); ?>">
			<?php wp_nonce_field( 'debugora_export_' . $timestamp . '_' . $digest, '_wpnonce', false ); ?>
			<?php submit_button( __( 'Download text report', 'debugora' ) ); ?>
		</form>
	<?php endif; ?>
</div>
