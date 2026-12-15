=== Debugora ===
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Debug smarter. Build better. Local, read-only diagnostics for the standard WordPress debug log.

== Description ==

Debugora for WordPress by BitBright Technologies is a development preview. Go to Tools → Debugora with the manage_options capability on a single site. Check debug settings, review grouped errors, search and filter locally, and preview a plain-text metadata report. No data is sent to BitBright Technologies.

Default masking runs on the server and is best-effort. Unusual secrets can remain visible. Search uses masked messages. Expand a group and choose Show unmasked details only in private. This requests one bounded message, location and trace. Return to masked view clears the display. Search and individual disclosure require JavaScript. No analysis history is stored.

Reports include software versions, debug flags, analysis time, sampling information and aggregate diagnostic metadata regardless of filters. Review this information before sharing. Never post real logs in public issues.

Restrict web access to debug.log at the server. The plugin cannot protect a publicly accessible log. Manage production debugging and retention carefully. Debugora does not enable logging, change files or analyze custom log locations. Source labels are estimates.

Analysis uses at most the newest 2 MiB and 4,000 physical lines, with limits on long entries. At most 100 groups appear. Counts describe the sample only. Refresh to see changes. If a download would differ from the preview, refresh and review it again.

== Installation ==

1. Upload the distribution ZIP under Plugins → Add New Plugin → Upload Plugin.
2. Activate Debugora on a single site.
3. Open Tools → Debugora.

== Changelog ==

= 0.2.0 =
* Added server masking, protected per-group disclosure and sample-bound report downloads. Improved compatibility, keyboard access and regression coverage.

= 0.1.0 =
* Initial development version.
