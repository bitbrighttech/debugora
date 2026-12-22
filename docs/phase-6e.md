# Phase 6E — One-Click Website Diagnostics release audit

**Debugora for WordPress 1.2.0** · Md Sarwar · BitBright Technologies · 22 December 2026

## Release decision

Local candidate on `feature/website-diagnostics` in `bitbrighttech/debugora`. The commit introducing this record is the Phase 6E checkpoint. To print its ID use `git log -1 --diff-filter=A --format=%H -- docs/phase-6e.md`. Main, all six tags, the previous six archives and the original development site and log were preserved. Four original untracked banner and icon PNGs remain outside Git and the distribution.

| Checkpoint | Scope |
| --- | --- |
| `6d57bc9` | Stable main and `wordpress-v1.1.0` |
| `e49005c` | [6A scope and architecture](phase-6a.md) |
| `a0b64c0` | [6B engine and comparison](phase-6b.md) |
| `593ecb1` | [6C dashboard and symptoms](phase-6c.md) |
| `57a48f2` | [6D guidance and finding prompts](phase-6d.md), accepted starting tree |

Reviewed the implementation from `6d57bc9` through `57a48f2` (41 paths, 3,852 insertions and 112 deletions), production PHP, JavaScript, CSS, assets, tests, build, locks, workflow, architecture, threat model, privacy and release procedures. The 33 paths in Phase 6D comprise 28 text files and five PNGs under `docs/assets/phase-6d/`. The working tree had no tracked edits on entry.

## Corrections

- Opening a finding could leave a log disclosure or editor visible. Toggling the finding now cancels active or pending details. A keyboard regression checks that the previous detail node is empty.
- Empty-log guidance assumed logging would start. The dashboard explains that scans still work, shows the display flag and explains which flags are inactive. A missing or empty log and disabled debugging are neutral.
- Corrected where to check scheduled posts. Clarified the full request limit versus the file limit, component declarations, PHP settings and when to ask the host. Comparison guidance asks users to retry the original task.
- Resolved 16 Plugin Check warnings across eight input reads. Added regressions for altered inputs, prompt isolation, asset contents, empty logs and narrow layouts. The build now rejects inconsistent versions.
- Updated the listing and its five numbered screenshots from the tested dashboard. A temporary theme requirement supplied the example warning. The test restores the original theme bytes and leaves the installed plugin untouched.

## Product and guidance

Reviewed all 38 combinations in the [guidance matrix](phase-6d.md), including safe fallbacks, with the linked references, [PHP directives](https://www.php.net/manual/en/ini.core.php), [upload limits](https://www.php.net/manual/en/features.file-upload.common-pitfalls.php), [WordPress debugging](https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/) and [component headers](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/). The 12 categories cover the WordPress environment, image libraries, PHP limits, uploads, component requirements, database metadata, REST, loopback, scheduling, HTTPS, folder access and debugging. REST and loopback require live requests, so their guidance delegates to [Site Health](https://wordpress.org/documentation/article/site-health-screen/).

The six symptom paths direct users to test a small upload, verify a scheduled post, save a draft, check component requirements on staging, retry a resource-intensive operation or verify address schemes. A permission hint, version declaration or overdue event alone cannot establish the cause. The resolved state describes an observation. The original symptom still needs manual verification.

PHPUnit covered all 38 guidance conditions, fallbacks and the nine eligible prompt conditions across Universal, ChatGPT, Claude, Codex and Claude Code (45 combinations). The installed UI exercised all six symptoms and all five templates on a compatibility example. Changing and restoring a theme requirement tested outdated evidence, comparison and a cleared warning. No external model was contacted.

## Compatibility and acceptance

Used the [release archive](https://wordpress.org/download/releases/) and [core compatibility table](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/). The minimum release identifies itself as `6.6`. The latest 6.6 maintenance release was 6.6.12. The latest stable version tested was 7.2. PHP versions came from the running Linux environments.

| WordPress | PHP | Debug and log flags | Final installed result |
| --- | --- | --- | --- |
| 6.6 | 8.3.38 | On | Fresh installation, activation cycle and HTTP passed |
| 6.6.12 | 8.3.38 | On | 1.1.0 upgrade, activation cycle, HTTP and uninstall passed |
| 7.2 | 8.3.38 | Off | Fresh installation, activation cycle, HTTP and extended browser checks passed |
| 7.2 | 8.4.28 | Off | Fresh installation, activation cycle, HTTP, finding workflow, browsers and Plugin Check passed |
| 7.2 | 8.5.14 | On | Fresh installation, activation cycle, HTTP, translated layouts and recovery passed |

Display was off throughout. All three debug flags were false in the off rows. Core lists PHP 8.4 and 8.5 as unsupported for the older 6.6 branch. Those four pairings were omitted. No compatibility is inferred for other untested combinations.

Five independent loopback-only wp-env sites used WordPress's installer via WP-CLI without mounting the source plugin. Each installation passed file checks, dashboard, scans, log states, action authorization and report tests. An initial WordPress core update connection warning interfered with synthetic log checks. Isolated core updater polling in the three debug-enabled test environments and retained the original debug settings and assertions. No warning, notice, deprecation or fatal error attributable to Debugora was observed.

### Upgrade and uninstall

Installed and activated the preserved 1.1.0 ZIP with SHA-256 `368dbba6e2a2f3f0bea0b3a28588117c43ba01e612a7964fba8a733db2077bc0`, confirmed its version and replaced it with the candidate. There was one Tools entry. Synthetic log bytes and modification time, configuration hash, roles, 12 table names and 120 persistent settings matched across upgrade, deactivation and reactivation. The settings comparison excluded transients, cron, recently activated plugins, active plugins and rewrite rules. Activation state was checked separately. Uninstall removed the plugin directory and left the original fixture and settings intact. No Debugora options or user metadata were found.

## Security and privacy

- Reviewed authentication, `manage_options`, POST restrictions, field allowlists, nonce scope, escaping and private/no-store responses against the [WordPress security handbook](https://developer.wordpress.org/plugins/security/). HTTP regressions checked anonymous and subscriber denial, custom roles and revocation, stale and malformed requests, unsupported methods and session changes.
- A signed comparison is readable and scoped to purpose, plugin version, site ID and URL, user and login session. Tests covered malformed, oversized, modified and expired state, including rejection at 1,800 seconds. In independent 6.6 and 6.6.12 installations with separate databases, each accepted its own comparison and rejected the other's nonce (403) and token (409) in both directions. Two sessions for one account rejected each other's state. No live multisite network was tested. Multisite is unsupported.
- Finding requests recheck current evidence. Changed, resolved, unrelated or injected evidence cannot silently replace the original facts. The suites used sensitive synthetic markers to check HTML, collapsed panels, hidden fields, browser state, responses, prompts and reports. Deliberate disclosure exposes one group. Cancellation, changing views and delayed responses were tested. Masking remains best effort. Edits and clipboard history can expose private data.
- Covered missing, empty, unreadable and valid standard logs. Custom and linked paths are excluded. Tested grouping, searching, severity and source filters, ordering, original group indices, log prompts, preview and exact download. Changing sample bytes while preserving size and timestamp invalidated old actions. Reports exclude messages, traces, paths, scan results and prompts.
- Verified dashboard asset URLs, versions and served bytes, plus their absence on the frontend and unrelated admin index. The bootstrap exits outside admin and scanning requires explicit action. No plugin telemetry, remote AI calls, tracking, configuration edits, diagnostic file writes or stored scan history were observed. The supplemental test blocked a WordPress admin bar Gravatar request on page load. Plugin interactions made no external requests. Browser local and session storage remained unchanged after core initialization.
- On PHP 8.5.14, nine repeated authenticated scan/prompt pairs left 126 non-transient options including cron, configuration hash and log absence unchanged. Instrumented database and network counts below cover the engine. Normal WordPress session and housekeeping activity is separate.

## Quality checks

Locked Composer and npm installs in an isolated copy, strict Composer validation, platform requirements, PHP and JavaScript syntax, WordPress Coding Standards 3.4.1 with PHP_CodeSniffer 3.13.6, Git whitespace checks and the build passed. npm and Composer dependency audits reported zero known vulnerabilities. npm emitted a transitive deprecation notice for `@octokit/webhooks-types`. No lockfiles changed.

| PHPUnit 12.5.48 | Tests | Assertions |
| --- | ---: | ---: |
| Windows PHP 8.4.28, source and separate extracted ZIP run | 45 each | 1,368 each |
| Linux PHP 8.3.38, 8.4.28 and 8.5.14, non-root | 45 each | 1,371 each |

Permissions tests depend on operating system support. The existing GitHub Actions workflow uses pinned actions, read-only contents, no persistent checkout credentials, a PHP 8.3/8.4 matrix, locked installs, validation and packaging. Local equivalents ran. Remote CI remains pending.

## Browsers and accessibility

Ran the [ZIP test procedure](development.md#phase-6e-package-checks) and inspected rendered dashboard, results, guidance, prompt, comparison, narrow-screen and RTL screenshots. Chrome 159.0.8154.108 and Firefox 162.0 ran headlessly on Windows. Diagnostic and guidance layouts covered 1440, 1280, 1024, 768, 390 and 320 CSS pixels. Extended the log checks to cover those six widths plus 375.

- Exercised first run, log states, keyboard navigation, focus restoration, symptoms, warnings, editing and regeneration, clipboard fallback, comparison, replacement, clearing, failure recovery and no-script HTML. Simulated expired, session, server and network failures covered the recovery paths. A delayed request tested the five-second timeout and successful retry. The expiration boundary also has a server-side test.
- Checked 200% CSS zoom and representative long German strings via a temporary translation filter with LTR and RTL at all six widths. No material clipping or plugin console errors observed. These checks used viewport sizes and selected strings. Full language packs and physical phones were outside this run.
- Scoped axe rules `wcag2a`, `wcag2aa` and `wcag21aa` reported zero violations in tested dashboard states. Manual screen-reader listening was unavailable. Automated checks cannot establish screen-reader usability.
- Native clipboard tests used isolated Chrome Headless Shell 160.0.8195.19 and Firefox 162.0. In Firefox the edited synthetic text matched after copy, clearing the field and keyboard paste. The regular suite also models rejection and absence. No desktop clipboard manager was tested.
- The initial extra Firefox run on 7.2/8.3 timed out waiting for a scan after a disclosure during concurrent validation. The same workflow passed on 7.2/8.4. The 7.2/8.3 browser suite passed on rerun with unchanged assertions and timeouts. The exact cause of the first timeout is unconfirmed.

## WordPress.org review

Reviewed the [directory guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/), [readme specification](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/) and [official Plugin Check instructions](https://wordpress.org/plugins/plugin-check/). The display name remains Debugora, slug and text domain `debugora`, contributor `bitbright` and author BitBright Technologies. PHP uses the Debugora namespace, scoped identifiers and translatable UI. The GPL-2.0-or-later package includes the license and readable source. No third-party runtime library, promotional notice or unnecessary external resource is bundled.

The 120-character description, four tags, FAQ, privacy, installation, five screenshot captions, changelog and upgrade notice describe the actual features. The listing and [reviewer draft](wordpress-org-submission.md) lead with symptom selection, evidence, manual verification and optional prompts. Readme checking was local.

### Plugin Check 2.2.0

WordPress 7.2 with PHP 8.4.28, Debugora 1.2.0 installed from the ZIP. Loaded the runtime bootstrap with `--require=./wp-content/plugins/plugin-check/cli.php` for both `wp plugin list-checks` and `wp plugin check debugora`. Passed all 36 stable slugs from the JSON list via `--checks`. Included experimental checks and low-severity errors and warnings. No additional experimental checks were registered. The initial run reported 16 warnings in `includes/class-admin.php`, one `MissingUnslash` and one `InputNotSanitized` per read. Handled both nonce reads with unslashing, text sanitization, exact comparison, format and verification. Both action reads and the Accept header now use explicit presence and strict literal checks. The content length is unslashed and converted to an absolute integer. Assistant and symptom keys are unslashed, sanitized, checked for exact preservation and validated before reuse.

**Final result** — 31 static and five runtime checks, zero errors, zero warnings, no informational findings reported. No listed checks were skipped, no exclusions or new suppressions and no unresolved false positives. External AI analysis was not requested. The five runtime checks also ran separately.

- Static checks — `i18n_usage`, `php_error_reporting`, `code_obfuscation`, `plugin_content`, `file_type`, `plugin_header_fields`, `late_escaping`, `safe_redirect`, `plugin_updater`, `plugin_uninstall`, `plugin_review_phpcs`, `direct_db_queries`, `performant_wp_query_params`, `enqueued_scripts_in_footer`, `enqueued_resources`, `plugin_readme`, `localhost`, `no_unfiltered_uploads`, `trademarks`, `offloading_files`, `write_file`, `setting_sanitization`, `prefixing`, `direct_db`, `minified_files`, `direct_file_access`, `external_admin_menu_links`, `menu_image_icon`, `wp_functions_compatibility`, `ai_provider`, `react_usage`.
- Runtime checks — `enqueued_scripts_size`, `enqueued_styles_size`, `enqueued_styles_scope`, `enqueued_scripts_scope`, `non_blocking_scripts`.

## Measurements

These measurements describe small local samples on a Windows host with Linux WordPress containers. Some runs overlapped. Production performance will vary.

| Measurement | Result |
| --- | --- |
| Engine only, WordPress 7.2 / PHP 8.4.28, no log | 21 scans, median 19.872 ms, maximum 35.233 ms |
| Same engine, unreadable log | 21 scans, median 17.907 ms, maximum 32.323 ms |
| Per 21-scan batch | 4,134-byte serialized scan, peak PHP usage 67,024 bytes above the pre-loop level, zero additional WordPress queries, writes or HTTP calls |
| Guidance and focused HTTPS prompt | Zero additional queries and no writes or outbound HTTP |
| Full authenticated scan, 7.2 / 8.4, seven requests | Median 306 ms, range 285–1,823 ms |
| Compatibility warning on 7.2 / 8.4 | 12,402-byte response, 3,984-byte signed baseline. Five prompt profiles took 688–2,257 ms including HTTP |
| Translated warning on 7.2 / 8.5, nine pairs | Scan median 313 ms (265–2,341), prompt median 304 ms (259–1,661) |
| Same translated response bodies | 12,486 bytes for scan, 13,025 with comparison, 1,370 for prompt including 1,263 bytes of prompt text |

A local copy of the [integration harness](../packages/wordpress/tests/site-integration.php) used installed paths and an added PHP peak memory counter. The first attempt overlapped log fixture cleanup and stopped on its missing-file precondition. Repeated both cases with only Debugora active after cleanup. The full HTTP measurements include WordPress startup and response transfer. The response sizes exclude transport headers. Oversized state is rejected. The comparison lifetime is 30 minutes, the snapshot limit 64 KiB and the generated prompt limit 8 KiB. Reloading or navigating away loses the reference.

Ran the [log benchmark](../packages/wordpress/tests/benchmark.php) against the extracted ZIP on Windows PHP 8.4.28. The 100 MiB repeated log read 2,097,152 bytes and 4,000 physical lines. Across five measured runs after warm-up, median read and grouping time was 24.628 ms and masking took 0.057 ms. Peak usage was 12.27 MiB. A 4,000-unique-entry fixture retained 100 groups. The oversized single-line case emitted no partial entry. Raw lines and retained trace context each remain capped at 4,096 bytes.

## Distribution

- Local installation file — `dist/debugora-wordpress-1.2.0.zip` (ignored by Git). Use `Resolve-Path dist/debugora-wordpress-1.2.0.zip` from the repository root to print the absolute path.
- Single `debugora/` root, 21 files, 64,766 bytes on disk and 197,875 bytes expanded
- SHA-256 — `6a212666e8dd525de9b2d5d64de552023f21dfb6c85e30572053f8a4cc855daf`
- Sidecar — `debugora-wordpress-1.2.0.zip.sha256`

Two builds produced identical bytes. The [builder](../scripts/build.php) verifies the allowlist and entry digests. A second reader using .NET ZIP APIs compared the entry list with runtime paths from Git and the root license, then checked every entry against disk by SHA-256. Rechecked the actual installations and confirmed removal on the uninstall site. Gitleaks 8.30.1 reported no findings in the extracted package or reachable history.

| Relative to `debugora/` | Files |
| --- | --- |
| Root | `debugora.php`, `readme.txt`, `LICENSE` |
| `admin/` | `admin.css`, `admin.js`, `dashboard.php`, `scan.js`, `scan.php` |
| `includes/` | `class-admin.php`, `class-context-builder.php`, `class-error-grouper.php`, `class-finding-guide.php`, `class-log-parser.php`, `class-log-reader.php`, `class-privacy.php`, `class-prompt-generator.php`, `class-report.php`, `class-site-diagnostics.php`, `class-site-environment.php`, `class-scan-view.php` |
| `languages/` | `index.php` |

The plugin header, runtime constant, enqueued assets and readme stable tag agree on 1.2.0. Minimums remain WordPress 6.6 and PHP 8.3. Excluded repository metadata, tests, development dependencies and scripts, local configuration, logs, prior releases, credentials, OS files and listing artwork.

## Remaining steps

No confirmed local release blocker remains. [GitHub notes](wordpress-1.2.0.md) and the [WordPress.org reviewer reply](wordpress-org-submission.md) are drafts. Manual screen-reader verification and remote CI are pending. Check artwork rights and metadata before publishing listing assets. Follow the [release checklist](release-checklist.md) only with separate authorization. No push, merge, tag, upload, message or publication was performed.
