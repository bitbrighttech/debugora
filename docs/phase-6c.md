# Phase 6C — Website Diagnostics dashboard

**Development checkpoint for 1.2.0** · Md Sarwar · BitBright Technologies

The plugin version remains 1.1.0. Open **Tools → Debugora**. No scan runs on activation, page load, timers or the frontend. The initial view has no findings or score. Log analysis stays below the scan, followed by configuration and privacy information.

## Scan and review

1. Choose **Scan My Website** or one of six symptom buttons. [The controller](../packages/wordpress/admin/scan.js) initializes even without log filters. It prevents concurrent submissions, clears any prompt or unmasked details and announces progress. A five-second browser deadline permits retry. Browser cancellation cannot interrupt PHP reliably.
2. The [admin handler](../packages/wordpress/includes/class-admin.php) checks single-site access, `manage_options`, POST, an action nonce and the exact field set. It loads the [12-check engine](phase-6b.md) only for an authorized scan. Private, no-store responses contain translated observations and typed, allowlisted comparison data. JavaScript uses text nodes. Without JavaScript, the same form returns a basic escaped results page.
3. Review the five counts and local completion time. Critical and warning cards come first. Expand other status sections or select a count. Selecting an upload, scheduling, editor, compatibility, resource or HTTPS symptom reuses the current scan. Filters are mutually exclusive. **All Results** resets the view. No match leaves the cause open.
4. A local check with incomplete coverage triggers partial feedback. The two expected Site Health handoffs alone do not. REST and loopback remain Unavailable. No HTTP probe runs. Only users with `view_site_health_checks` see the local Site Health link.

## Comparison

The first successful scan is the baseline. Keep the page open, make any changes independently in another tab, then choose **Scan Again** and **Compare Results**. The comparison always covers the full scan. **Set as New Baseline** replaces the reference with the latest scan. **Clear Comparison** removes the reference and changes while retaining current observations.

Only the latest scan and one reference remain in page memory. The server signs the issue time, check IDs, statuses, finding keys, safe evidence and limitations. The key includes the format, plugin version, site, user and login session. The next scan authenticates the bounded token before decoding it and verifies the timestamp and check set. Changes to the configured site URL or login session can invalidate a comparison. A rejected baseline returns 409 and requires a fresh scan. No unsigned comparison fields are accepted.

The 30-minute lifetime starts at scan creation. Refresh and navigation lose temporary state. Signing provides integrity without confidentiality. Keep results private. No scan history, browser storage, database writes by the engine, remote AI services, automatic fixes or new dependencies were added.

## Verification

The disposable mounted site ran WordPress 7.2 and PHP 8.4.28 with all three debug flags false. See [development instructions](development.md#phase-6c-dashboard).

- PHPUnit passed on Windows (40 tests, 821 assertions) and Linux (40 tests, 824 assertions). Composer validation, platform checks, syntax, WordPress Coding Standards, npm and locked Composer audits passed.
- Activation, anonymous and subscriber rejection, custom and revoked permissions, wrong method, invalid and expired nonces, altered, oversized and cross-user baselines, private headers and the HTML fallback passed. Unit tests cover baseline expiry, future timestamps and incompatible check sets.
- Chrome 159 and Firefox 162 exercised the first scan, duplicate submission, six symptoms, no matches, all counts, baseline replacement and clearing, keyboard, RTL and retry at representative widths. Width checks covered 1440, 1280, 1024, 768, 390 and 320 CSS pixels. Scoped axe checks passed. Browser interception exercised partial output, hostile text, HTTP failures and network interruption. Tests caught and verified fixes for button clipping and the hidden empty-log message.
- Existing log checks passed with missing, unreadable, empty and populated synthetic logs. Regression coverage includes grouping, search, sorting, disclosure cancellation, all five prompt targets, simulated clipboard behavior, 200% CSS zoom, no JavaScript and byte-identical report downloads.
- Seven authenticated localhost POST round trips including WordPress bootstrap, response transfer and verification measured 119–297 ms with a median of 157 ms. These are local observations. The [engine-only measurements](phase-6b.md#limits-and-verification) exclude bootstrap.
- An additional Chrome test varied a PHP requirement in the disposable plugin copy only. The dashboard showed a new warning for a declared 8.5 minimum on PHP 8.4.28. After rebaselining, a missing numeric requirement produced a partial scan and an incomparable check. Restoring the original header produced a resolution. A delayed response triggered the five-second timeout and retry succeeded.
- The separate CLI reader test on this site with no log returned 4,112 bytes. Across 21 warm scans the median was 5.879 ms and maximum was 12.417 ms. WordPress hooks observed no queries, writes or HTTP attempts during these scans.

## Synthetic screenshots

[First run](assets/phase-6c/first-run.png) · [Scan results](assets/phase-6c/results.png) · [Compatibility warning](assets/phase-6c/warning.png) · [Resolved issue](assets/phase-6c/resolved.png) · [Mobile](assets/phase-6c/mobile.png)

## Limits

Checks remain bounded and evidence-based. Live connectivity is delegated. No-JavaScript users get a single scan without interactive filters or comparisons. Manual screen-reader testing, native clipboard testing, the full compatibility matrix, packaged installations and remote CI were outside this run. The future manifest includes 20 files. No archive was generated. Per-finding explanations, remedies and prompt actions are deferred to Phase 6D.
