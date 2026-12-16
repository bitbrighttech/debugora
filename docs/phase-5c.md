# WordPress 1.1.0 local release audit

Reviewed on 17 December 2026 for BitBright Technologies. The starting branch was `feature/ai-context` at d2a0e58, after b1d60df. The 1.0.1 tag and main resolved to 7117e51. The independent 1.0.1 ZIP matched its recorded SHA-256, `a134eda2ce44eb97fb515e66349bfc7fc07a1e02f00d02b9e7dc3e7463e8b970`. All write-based tests used new loopback-only sites in an ignored workspace. No original development log was used.

## Findings and prompt quality

Reviewed the changes from 1.0.1 across the builder, generator, administrative actions, template, scoped styles, browser lifecycle, tests and build allowlist. The reader, parser, grouper, dashboard masking and metadata report are unchanged. Runtime PHP, CSS and JavaScript grew by 434 lines added and four removed. No new runtime dependencies or settings were needed.

The earlier prompt omitted the classification for common deprecated function notices and failed includes. The memory label stopped at “Allowed memory size” and a missing classification left coding agents without a specific request for more evidence. Fixed those cases with bounded recognition of masked prefixes and a fixed request for a redacted summary and reproduction steps. No variable arguments, memory values or function names were added.

The 12 synthetic cases below ran against ChatGPT, Claude, Universal AI assistant, Codex and Claude Code (60 combinations). The first three use guidance. The last two require an explicitly authorized workspace, verified cause, a plan, approval, minimal edits, tests and rollback. Evaluation covered generated text only. No external model received a prompt.

| Synthetic input class | Output clue before the fixed details-hidden marker |
| --- | --- |
| Undefined key or variable | Undefined array key / Undefined variable |
| Missing function or invalid PHP type | Call to undefined function / TypeError |
| Memory limit or deprecated function | Memory exhausted / Deprecated function |
| Plugin require warning | File inclusion, plugin and masked relative location |
| Theme method call on null | Call to a member function, theme and masked relative location |
| Parser error | syntax error |
| Database diagnostic, unclassified text or malformed bytes | No message. Requests redacted evidence before diagnosis |

For a synthetic theme warning, the 1.1.0 templates produced the following diagnostic fields in both profiles (excerpt).

```json
{
    "severity": "warning",
    "sample_occurrences": 1,
    "masked_message": "Undefined array key [details hidden]",
    "inferred_source": "theme",
    "masked_location": "wp-content/themes/[dir]/functions.php",
    "line": 42
}
```

For an unclassified database error the additional instruction was “No reliable message classification is available. Ask for a redacted error summary and reproduction steps before diagnosing.” See [full profile examples from development](phase-5a.md) and the [release notes](wordpress-1.1.0.md).

## Compatibility and upgrade

The [WordPress release archive](https://wordpress.org/download/releases/) listed 7.2 as stable and 6.6.12 as the latest 6.6 patch. Reviewed [WordPress compatibility](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) and [PHP support dates](https://www.php.net/supported-versions.php). PHP 8.3 remains in security support. WordPress 6.6 is a compatibility floor. Use a maintained version in production.

| WordPress | Web PHP | Independent ZIP exercise |
| --- | --- | --- |
| 6.6 | 8.3.37 | Clean install at the exact minimum |
| 6.6.12 | 8.3.37 | Active 1.0.1 replaced with 1.1.0 |
| 7.2 | 8.4.28 | Plugin Check, reinstall, HTTP and browser suites |
| 7.2 | 8.5.13 | Clean install |

The upgrade compared SHA-256 of the synthetic log and wp-config.php, log modification time, 12 table names, roles, active plugins and 117 persistent settings through replacement, deactivation and reactivation. No differences beyond expected activation state and no Debugora options or user metadata were found. The comparison excluded transients, cron, recent activation records and rewrite rules. It did not compare every table row.

The ZIP harness checks each installed file against source, activation cycles, missing and empty logs, analysis, all five targets, disclosure and exact report preview/download equivalence. It exercises anonymous and subscriber denial, a custom capability role and revocation, POST enforcement, invalid, expired, missing and cross-action nonces, invalid selections, target rejection, session isolation and sample change with identical size, mtime and report metadata. It checks private no-store responses and sensitive canaries. The sample HMAC covers the selected tail, not all historic bytes.

## Browser and privacy checks

On the installed 7.2 / PHP 8.4.28 ZIP, Chrome 159.0.8154.59 and Firefox 162.0 passed at 320, 375, 768, 1024 and 1440 CSS pixels. Checks covered all five choices, explicit generation, loading, regeneration, editing, target changes, Escape and focus, keyboard navigation, raw disclosure exclusion, filtering, sorting, delayed responses, errors, page exit, no-JavaScript behavior and exact report downloads. RTL direction and 200% CSS zoom fit the tested layout. Dashboard-scoped axe WCAG 2 A, AA and 2.1 AA checks returned zero violations. The [development screenshots](phase-5b.md#synthetic-screenshots) and fresh synthetic captures showed the same layout and readable wrapping. No redesign was needed.

The native Chrome test initially detected a newline difference. A separate synthetic probe confirmed CRLF transport on Windows. The revised test accepts only the original or the exact Windows line-ending conversion and verifies textarea equality after normalization. Chrome passed. A separate disposable-site run in both Firefox and Chrome exercised native Copy followed by Ctrl+V into an empty editor. The pasted synthetic edited prompt matched exactly in both browsers. Switching between two expanded groups and refreshing cleared edits. Both engines also passed separate test doubles for exact write arguments, permission denial and unavailable API fallback.

No prompt is generated on page load. The request contains action, nonce, keyed snapshot, original index and target, with no preview, raw details or client-supplied diagnostic metadata. Responses render only as text. A request identity and abort signal prevent late restoration. Browser edits are outside all forms. Review even masked text before sharing, restrict agent permissions and check recommendations independently. Neither masking nor JSON separation guarantees confidentiality or prompt-injection resistance. Clipboard sync, extensions and receiving tools can retain copies.

## Engineering and performance

- Baseline Windows PHP 8.4.28 passed 26 tests and 317 assertions. Final PHPUnit passed 27 tests with 558 assertions on Windows and 561 each on non-root Linux PHP 8.3.37, 8.4.28 and 8.5.13.
- Clean npm and Composer installs used an isolated checkout with byte-identical locks. Both audits returned zero advisories. npm flagged deprecated transitive @octokit/webhooks-types. Composer strict validation and platform requirements, PHP and JS syntax checks and WordPress Coding Standards passed.
- Gitleaks 8.30.1 reported zero findings for reachable Git history, the tracked candidate file snapshot and the extracted ZIP. Git whitespace and relative documentation links were checked.
- The workflow uses read-only contents, pinned checkout and setup actions, disabled persisted checkout credentials, PHP 8.3 and 8.4, locked installs, validation and a local build. It does not run the browser matrix. Remote CI on this checkpoint was not run.

Windows PHP 8.4.28 benchmark figures are medians of five alternating runs of each checkout's existing suite after the initial comparison. Times are milliseconds for reading and analysis. Local timing varies with machine load.

| Case | 1.0.1 | 1.1.0 |
| --- | ---: | ---: |
| Small | 0.658 | 0.744 |
| 100 MiB | 13.816 | 13.407 |
| 4,000 unique entries | 9.378 | 9.540 |
| Privacy fixture | 10.627 | 10.327 |

The 100 MiB peak rose from 11.84 to 11.88 MiB. No consistent slowdown was observed. Limits remain 2 MiB, 4,000 physical lines, 4,096 bytes per raw line and retained trace, 100 groups and 8 KiB per generated prompt. The theme example took 6.62 µs for ChatGPT (1,065 bytes) and 7.09 µs for Codex (1,152 bytes) per generation on an already grouped sample, median of five 1,000-call batches after warmup. This excludes HTTP, authorization and sample reanalysis. Initial rendering creates nonces and one empty editor. Only an explicit POST generates a prompt.

## Distribution and directory review

Two builds yielded **33,517 bytes** and the same SHA-256.

```text
368dbba6e2a2f3f0bea0b3a28588117c43ba01e612a7964fba8a733db2077bc0  debugora-wordpress-1.1.0.zip
```

The complete allowlist under `debugora/` contains 15 files.

```text
debugora.php
admin/dashboard.php
admin/admin.css
admin/admin.js
includes/class-admin.php
includes/class-context-builder.php
includes/class-error-grouper.php
includes/class-log-parser.php
includes/class-log-reader.php
includes/class-privacy.php
includes/class-prompt-generator.php
includes/class-report.php
languages/index.php
readme.txt
LICENSE
```

The build reopened each ZIP and compared every entry with source, including GPL text. No tests, development dependencies, fixtures, logs, credentials, private configuration, Git data, listing assets or internal docs were included.

Reviewed the [directory guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/), [header requirements](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/), [readme rules](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/), [internationalization](https://developer.wordpress.org/plugins/internationalization/how-to-internationalize-your-plugin/) and [escaping guidance](https://developer.wordpress.org/apis/security/escaping/). The public [bitbright profile](https://profiles.wordpress.org/bitbright/) matches contributor attribution. Version 1.1.0 agrees across header, constant, Stable tag, tests and artifact. Tested up to 7.2 reflects actual installations. The GPL-2.0-or-later package includes readable source, translated interface strings and scoped assets. Assistant names describe template choices. No partnership, remote scripts, API credentials, tracking, outbound diagnostic service or executable suggestions are involved.

[Plugin Check](https://wordpress.org/plugins/plugin-check/) 2.2.0 ran on the independent 7.2 installation with `wp plugin check debugora --require=./wp-content/plugins/plugin-check/cli.php` for static and runtime checks. It reported no errors or warnings. The [Readme Validator](https://wordpress.org/plugins/developers/readme-validator/) received only readme text and returned only optional donation-link and upgrade-notice notes. Directory approval remains pending. The four untracked branding originals remain outside distribution pending rights and metadata review.

## Remaining limits

No remote CI, release publication, WordPress.org submission update, production deployment or stable tag was attempted. No external assistant, Safari, physical mobile device, screen reader, translated locale, actual permission-denial dialog or other runtime combination was tested. Automated accessibility checks are scoped to the dashboard. Test clipboard and keyboard behavior on target devices using the [manual steps](phase-5b.md#manual-verification-on-a-disposable-site). See the [release checklist](release-checklist.md) before publication.
