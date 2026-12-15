# Debugora for WordPress 1.0.0

**Debug smarter. Build better.**

This is the first stable WordPress integration from BitBright Technologies. Open **Tools → Debugora** to review recent PHP errors on a single site. Debugora reads the standard WordPress content directory's `debug.log` locally. It leaves the log and debug settings unchanged.

## What you can do

- Review fatal errors, parse errors, warnings, notices, deprecations and unclassified entries. Expand repeated errors to see their counts and recognized timestamps in file order.
- Search masked messages, filter by severity or inferred source and sort by severity or occurrence count in a responsive WordPress admin page. Source labels are clues. Confirm the cause before acting.
- Reveal one bounded group in private, then return to the masked view. In 1.0.0, messages containing NUL or vertical tab stay hidden even when those characters occur at the edge of a line.
- Preview and download a metadata-only text report. It covers the sample and retained groups regardless of filters and sorting. If the sample changes, refresh and review the new preview.

## Installation and upgrade

1. Use a single site with WordPress 6.6 or later and PHP 8.3 or later. Prefer maintained versions. Make a backup before upgrading.
2. Obtain `debugora-wordpress-1.0.0.zip` and its `.sha256` file from a trusted source. Compare the archive digest with the checksum. Use the plugin ZIP for installation. The automatic source archives contain the monorepo.
3. Under **Plugins → Add New Plugin → Upload Plugin**, select the ZIP. When upgrading from 0.3.0, check the versions and choose **Replace current with uploaded**. Activate Debugora if necessary.
4. Open **Tools → Debugora** with the `manage_options` capability. Select **Refresh analysis** for a new sample. The plugin never enables logging. JavaScript enables filters, sorting and disclosure.

Local verification covered WordPress 6.6 and 6.6.12 on PHP 8.3.37 and WordPress 7.2 on PHP 8.3.37, 8.4.28 and 8.5.13. See the [validation record](phase-4a.md) for installation methods and coverage limits.

The verified installation ZIP is 25,757 bytes. Its SHA-256 is `d3bf23d3fce9dbd3f912b35fa166e144770c6ce54eb9cf2a47dd6004a3787241`.

## Privacy and limitations

Only grant `manage_options` to people trusted with the full log. Block direct HTTP access to the file at the server. Use HTTPS, exclude admin responses from shared caches and limit production debugging and retention. Multisite and custom log paths are unsupported.

The newest 2 MiB and up to 4,000 physical lines are sampled. Raw lines and retained trace context are each capped at 4,096 bytes. Only the 100 most recently encountered distinct groups are retained. Totals include sampled entries outside those groups. Incomplete records, unusual formats and concurrent writes can affect results.

Server-side masking is best-effort. Keep the screen private and stop sharing before revealing a message, path or trace. Browser tools may retain responses. The plugin has no telemetry, external diagnostic service or stored analysis history. Reports exclude messages, log timestamps, paths and traces. Versions, debug flags, times and counts can still reveal site characteristics. Review reports before sharing.

The CLI and additional platform integrations remain future plans. This release is licensed [GPL-2.0-or-later](../LICENSE). Read the [privacy guide](../PRIVACY.md), [security policy](../SECURITY.md) and [limitations](../DISCLAIMER.md).
