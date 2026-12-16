=== Debugora ===
Contributors: bitbright
Tags: debugging, debug log, error log, diagnostics, developer tools
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Group WordPress errors, prepare masked debugging prompts for manual sharing and download metadata reports. Processing stays on your site.

== Description ==

Debugora helps you see which PHP errors are recurring in the WordPress debug log and which are most frequent. It is the first integration in the open-source Debugora project by BitBright Technologies. Debug smarter. Build better.

= Key features =

* Review counts of fatal errors, parse errors, warnings, notices, deprecations and unclassified entries.
* Group repeated errors and inspect recognized first and last timestamps in file order.
* Search masked messages, filter by severity or inferred source and sort by severity or occurrence count.
* Review masked messages in a responsive WordPress admin dashboard. Use a protected action to reveal details for one group when needed.
* Preview and download a metadata-only text report for the sample and its retained groups.

* Generate a masked debugging prompt for one group, edit it in your browser and copy it manually.

= Local debugging prompts =

Expand a group and choose **Generate AI Prompt**. Choose ChatGPT, Claude or Universal AI assistant for explanations and troubleshooting steps. Codex and Claude Code use instructions for investigating an authorized development or staging workspace, with approval before edits. Choose **Generate prompt**, review the preview and use **Copy prompt** or copy manually. Paste only into a tool you trust.

Debugora uses local templates. It does not contact AI providers, require API keys, execute suggestions or repair your site. The assistant names identify instruction styles and imply no affiliation. Prompts may include a recognized error phrase, masked relative location and line. Edits stay in the browser and can introduce secrets. Review the text before sharing. Your clipboard and the receiving service may retain copies. Verify any advice independently.

= Who should use Debugora =

WordPress administrators, developers and site operators can use Debugora to triage a recent error log on a site they manage and decide what to investigate next.

= How Debugora works =

Open **Tools → Debugora** to check the status of the log. **Refresh analysis** reads a bounded tail of the standard `debug.log` in the WordPress content directory. Debugora recognizes common PHP error formats, groups repeated entries and infers source categories such as plugin, theme or WordPress core from file locations. The plugin leaves debug settings and files untouched.

= Privacy and security =

Debugora processes diagnostics on your own site with access limited to trusted users granted the `manage_options` capability. It has no telemetry, external diagnostic services or stored analysis history. Treat anyone with this capability as a trusted reader of the log.

Server-side masking is best-effort. Unrecognized secrets can remain, even in the default view. Stop sharing your screen before using **Show unmasked details**. This deliberate action can expose confidential messages, paths and traces for one group. Returning to the masked view, changing filters or sort order, opening another group or refreshing clears the displayed details. Browser developer tools and extensions can retain a response.

Use HTTPS and exclude admin pages and POST responses from shared caches. Block direct HTTP access to `debug.log` at the server because a public log can bypass WordPress access checks. Limit production debugging and manage file access, retention and backups.

= Supported environments =

Use a single-site WordPress installation with WordPress 6.6 or later and PHP 8.3 or later. Filters, alternate sorting, prompts and per-group disclosure require JavaScript.

= Limitations =

Debugora reads up to the newest 2 MiB and 4,000 physical lines of the standard log. Raw lines and retained multiline context are each capped at 4,096 bytes. It retains at most 100 recently encountered distinct groups. Counts cover parsed entries in the sample, including entries in omitted groups. Sampling, truncation, malformed entries and concurrent log writes can affect results. Inferred sources are clues. Verify the cause before acting.

Reports omit log messages, log timestamps, paths and traces. Software versions, debug flags and counts still reveal information about the site. Review the preview and keep downloaded reports private.

= Open-source development =

The [public GitHub repository](https://github.com/bitbrighttech/debugora) contains the human-readable source and GitHub releases for the WordPress integration. See the [contribution guide](https://github.com/bitbrighttech/debugora/blob/main/CONTRIBUTING.md) for development and synthetic examples. Debugora uses the GPL-2.0-or-later license. The CLI and other platform integrations are future plans.

== Installation ==

= WordPress.org installation =

After Debugora is published in the Plugin Directory, open **Plugins → Add New Plugin**, search for **Debugora** by BitBright Technologies, choose **Install Now** and activate it.

= Manual installation and upgrades =

1. Open [GitHub Releases](https://github.com/bitbrighttech/debugora/releases). Download the `debugora-wordpress-<version>.zip` installation asset and its matching `.zip.sha256` file. GitHub's automatic source archives contain the monorepo. Use the separately attached installation ZIP.
2. Verify the ZIP's SHA-256 digest against the checksum from the same release. Use `sha256sum`, `shasum -a 256` or PowerShell's `Get-FileHash -Algorithm SHA256`, depending on your system.
3. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**. Upload the verified ZIP and activate it. When upgrading, back up your site, review both versions and choose **Replace current with uploaded**.
4. Open **Tools → Debugora**. Choose **Refresh analysis** when the log changes. Review the preview before downloading or sharing a report.

== Frequently Asked Questions ==

= Does Debugora enable debugging automatically? =

No. It reads the existing log and leaves debug settings and files untouched.

= Why is my debug log missing? =

WordPress normally creates it when it records a message with debug logging enabled. Check the dashboard status and your site's logging configuration. Debugora only reads the standard debug.log in the WordPress content directory.

= Does Debugora upload diagnostic information? =

No. The plugin sends diagnostics only from your site to your authorized browser. It has no external service, telemetry or stored analysis history.

= Can Debugora automatically fix errors? =

No. Use the severity and inferred source to investigate and verify errors independently.

= Does masking remove every sensitive value? =

No. Recognized patterns are masked on the server. Unusual formats and unrecognized secrets can remain. One deliberate disclosure can include a bounded message, location and trace.

= What does the diagnostic report contain? =

The plain-text report includes software versions, debug flags, UTC analysis time, sampling metadata, severity totals and the severity, inferred category and count for retained groups. It excludes log messages, log timestamps, paths and traces. Versions and counts can still reveal site characteristics. Keep downloads private. Visual filters and sorting leave its scope unchanged. Refresh and review the preview again if your report expires or the log changes.

= Are custom log paths supported? =

No. Only the standard debug.log is supported. Unsafe locations and links are rejected.

= Is multisite supported? =

No. Use Debugora on a single-site WordPress installation.

= Can Debugora analyze large logs? =

Debugora samples up to the newest 2 MiB and 4,000 physical lines. Long raw lines and retained trace context are capped at 4,096 bytes each. The dashboard shows at most 100 recently encountered distinct groups. Totals count entries in the sample.

= Where can I report a bug? =

Use [GitHub Issues](https://github.com/bitbrighttech/debugora/issues) with your WordPress, PHP and Debugora versions and steps using synthetic examples. Keep confidential logs, screenshots and credentials out of public issues.

= How can I privately report a vulnerability? =

Choose **Report a vulnerability** in [Debugora's GitHub Security tab](https://github.com/bitbrighttech/debugora/security).

== Screenshots ==

1. Dashboard showing debug log status and counts by PHP error severity.
2. Filtered error groups with a masked message and recognized timestamps.
3. Metadata-only diagnostic report preview and download.
4. Responsive dashboard at a mobile viewport width.
5. Missing debug log state with guidance on how WordPress creates the log.

== Changelog ==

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
