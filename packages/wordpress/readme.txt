=== Debugora ===
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Debug smarter. Build better. Local, read-only diagnostics for the standard WordPress debug log.

== Description ==

Debugora 0.3.0 by BitBright Technologies is a development release candidate. Open Tools → Debugora with the manage_options capability on a single site. Check debug settings, review severity counts and grouped entries, and filter or sort locally. Source labels are inferred from file locations and can help narrow an investigation.

Default masking runs on the server and is best-effort. Keep diagnostics private. Only reveal an individual group after you stop sharing your screen. Return to masked view removes the displayed revealed text. Changing filters or sort order, expanding another group and refreshing also clear the revealed view. Browser developer tools or extensions can still retain a response. Filters, alternate sorting and disclosure require JavaScript.

Restrict direct web access to debug.log at the server, limit production debugging and manage file access and retention. Report security issues privately using the security policy at https://github.com/bitbrighttech/debugora/blob/main/SECURITY.md. Use synthetic examples in public issues.

== Installation ==

1. Upload the distribution ZIP under Plugins → Add New Plugin → Upload Plugin.
2. Activate Debugora on a single site.
3. Open Tools → Debugora. Choose Refresh analysis when the log changes. Review the preview before downloading or sharing the report.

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

The plain-text report includes software versions, debug flags, UTC analysis time, sampling metadata, severity totals and the severity, inferred category and count for retained groups. It excludes log messages, log timestamps, paths and traces. Visual filters and sorting leave its scope unchanged. Refresh and review the preview again if your report expires or the log changes.

= Are custom log paths supported? =

No. Only the standard debug.log is supported. Unsafe locations and links are rejected.

= Is multisite supported? =

No. Use Debugora on a single-site WordPress installation.

= Can Debugora analyze large logs? =

Debugora samples up to the newest 2 MiB and 4,000 physical lines. Long raw lines and retained trace context are capped at 4,096 bytes each. The dashboard shows at most 100 recently encountered distinct groups. Totals count entries in the sample.

== Changelog ==

= 0.3.0 =
* Refined the dashboard, log status, accessible severity shortcuts, filtering, sorting and masked group details.
* Added a compact report preview and strengthened clearing of revealed details on interaction.
* Expanded documentation and release candidate verification.

= 0.2.0 =
* Added server masking, protected per-group disclosure and sample-bound report downloads. Improved compatibility, keyboard access and regression coverage.

= 0.1.0 =
* Initial development version.
