=== Debugora ===
Contributors: bitbright
Tags: diagnostics, troubleshooting, debugging, debug log
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.2.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Check WordPress settings without a debug log. Pick a symptom, follow practical steps and compare results after a change.

== Description ==

Open **Tools → Debugora** and choose **Scan My Website**. You can start on a fresh site with debugging off. If you already know what went wrong, select a symptom to see related findings first.

For example, when an upload fails, compare the size allowed for one file with the limit for the whole request. A smaller request limit can block the upload. Debugora shows the observed values, suggests a smaller test file and explains what to ask your host. After a change, scan again and retry the upload.

= What you can check =

* Choose from six symptoms covering uploads, scheduled posts, the editor, plugin or theme compatibility, resource limits and HTTPS.
* Review WordPress and PHP versions, image libraries, memory and execution settings, uploads, declared plugin and theme requirements, database connection metadata, scheduled work, address schemes, folder access hints and debugging settings.
* See why the REST API and loopback checks need a separate visit to WordPress Site Health. Debugora makes no live connectivity requests.
* Expand a finding for the evidence, possible impact, next steps and ways to verify it. An unavailable check leaves the question open. Even a passed check covers only the specific observation.

= Compare changes =

Keep the dashboard open and make any changes separately. Back up first and test risky changes on staging. Choose **Scan Again** and **Compare Results** to see what changed across the full scan. Repeat the original task even if the warning clears.

= Optional local prompts =

Choose **Generate AI Prompt** on a supported finding or a single log group. Select Universal AI assistant, ChatGPT or Claude for troubleshooting guidance. Codex and Claude Code request investigation in an authorized development or staging workspace and approval before edits. Choose **Generate prompt**, review the English preview and edit or copy it yourself.

Templates run on your site. No AI provider, subscription, account or API key is needed. Debugora does not send prompts, execute advice or imply a provider endorsement. Check any advice independently.

= Optional log analysis =

When a standard `debug.log` exists in the WordPress content directory, Debugora groups repeated PHP errors and masks common sensitive values. Search masked messages, filter by severity or inferred source and sort by frequency. Use **Refresh analysis** to read a new sample. This reloads the page and clears any comparison.

Only the newest 2 MiB and up to 4,000 physical lines are sampled. Raw lines and retained trace context are each capped at 4,096 bytes. At most 100 recent distinct groups are retained. Truncation, malformed data and concurrent writes can affect counts. Source hints cannot establish the cause.

= Privacy and external services =

Diagnostics move between your site and your authorized browser. Debugora has no telemetry, external diagnostic service or saved analysis history. Only trusted users with `manage_options` should have access. Use HTTPS, keep admin responses out of shared caches and block public access to log files at the server.

Masking can miss secrets. **Show unmasked details** can expose a message, file path and trace for one group. Stop screen sharing first. Return to the masked view when finished. Browser extensions, developer tools and clipboard managers can retain sensitive data.

A finding prompt uses selected facts from one rechecked observation and an optional matching symptom. A log prompt may contain versions, debug flags, counts, a recognized error phrase, masked relative location and line. Edits stay in the browser. Review the text before pasting it anywhere. Sharing it subjects the text to the receiving tool's policies.

Debugora is maintained by BitBright Technologies. [Source and development instructions](https://github.com/bitbrighttech/debugora)

== Installation ==

1. Use a single WordPress site running WordPress 6.6 or later and PHP 8.3 or later. Back up before upgrading.
2. For manual installation use the plugin ZIP, such as `debugora-wordpress-1.2.2.zip`. For [GitHub releases](https://github.com/bitbrighttech/debugora/releases), verify the attached ZIP against its matching SHA-256 file. The automatic source archives contain development files.
3. Open **Plugins → Add New Plugin → Upload Plugin**. Install and activate Debugora, or choose **Replace current with uploaded** for an upgrade.
4. Open **Tools → Debugora** and select a symptom or choose **Scan My Website**.

== Frequently Asked Questions ==

= Do I need to enable debugging or create a log? =

No. A missing or empty log is normal on many sites. The scan works independently. Existing standard logs can be reviewed even when logging is off. Custom paths and linked files are unsupported.

= Does Debugora change my settings or fix problems? =

No. It reads selected settings and local evidence on demand. No changes, test uploads or background monitoring are performed. A finding is a starting point for investigation.

= How long does a comparison last? =

The first scan becomes a temporary baseline in this page. Each baseline expires 30 minutes after its scan. Refreshing, navigating away or closing the tab loses it. Use **Set as New Baseline** to use the latest scan or **Clear Comparison** to remove the reference. A session or site change may require a fresh scan.

= Why are REST API and loopback results unavailable? =

These need live requests. Use **Tools → Site Health → Status** for WordPress's own tests, or ask a site administrator. Debugora does not treat skipped tests as successes or failures.

= Do diagnostics leave my site or require an AI subscription? =

Your site returns results to your browser. A comparison sends signed observations back to that site. No external AI service or subscription is needed. You decide whether to copy and share a prompt.

= What does the downloadable report contain? =

Preview the log report before downloading it. It contains software versions, debug flags, analysis time, sample limits and group statistics. It excludes messages, log timestamps, paths, traces, website scan results and prompts. Filters do not affect it. Keep downloads private.

= Does Debugora work without JavaScript? =

You can run a basic scan, read guidance, review masked log groups and download a previewed report. Interactive filters, comparisons, unmasked disclosure and prompts require JavaScript.

= Does Debugora support multisite? =

No. Diagnostics run only on single sites. Removing the plugin leaves your existing logs and settings alone.

= Where can I report a problem? =

Use [GitHub Issues](https://github.com/bitbrighttech/debugora/issues) with synthetic examples. Report security concerns privately through [GitHub Security](https://github.com/bitbrighttech/debugora/security). Keep logs, credentials and confidential screenshots out of public issues.

== Screenshots ==

1. First run with debugging off, six symptom choices and no log.
2. Scan results with a Site Health handoff and a temporary baseline.
3. A sample compatibility warning with evidence and troubleshooting steps.
4. Editable prompt for the selected compatibility finding.
5. Comparison after the sample requirement is met.

== Changelog ==

= 1.2.2 =
* Fixed compatibility with custom WordPress content, plugin, theme and uploads directories.
* Improved directory resolution using WordPress APIs and configured paths while retainging filesystem safety checks.

= 1.2.1 =
* Added the Debugora logo to the dashboard header and a matching monochrome icon under Tools.

= 1.2.0 =
* Scan without a log, narrow results by symptom, review guidance and compare two scans.
* Generate a local prompt for one supported finding. Log analysis and reports remain separate.

= 1.1.0 =
* Prepare, edit and manually copy local debugging prompts for one error group. The downloadable report remains metadata-only.

= 1.0.1 =
* Updated plugin metadata, WordPress.org contributor attribution and directory documentation.
* Updated private vulnerability reporting instructions.
* Captured updated directory screenshots using synthetic data.

= 1.0.0 =
* First stable WordPress release with bounded read-only analysis, server-side masking, protected group details and metadata-only reports.
* Hide malformed records containing NUL or vertical tab even when trimming would remove the control character.

= 0.3.0 =
* Refined the dashboard, log status, accessible severity shortcuts, filtering, sorting and masked group details.
* Added a compact report preview and strengthened clearing of revealed details on interaction.
* Expanded documentation and release candidate verification.

= 0.2.0 =
* Added server masking, protected per-group disclosure and sample-bound report downloads. Improved compatibility, keyboard access and regression coverage.

= 0.1.0 =
* Initial development version.

== Upgrade Notice ==

= 1.2.2 =
Improves diagnostic compatibility with custom WordPress directory configurations.

= 1.2.1 =
Branding update only. Diagnostics, log analysis, prompts and settings are unchanged.

= 1.2.0 =
Adds website diagnostics and temporary comparisons. No settings change or log setup is required. Open Tools → Debugora to start.
