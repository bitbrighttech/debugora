# Debugora for WordPress 1.0.0 local release validation

**Phase 4A · 15 December 2026 · PASS** for the local checks below. [Release notes](wordpress-1.0.0.md) · [Release checklist](release-checklist.md) · [Threat model](threat-model.md)

## Starting point

The clean local `main` and annotated `wordpress-v0.3.0` both identified `5e292dc4cd519f9bd891c36f0e17eff654ca2ad8`. The three earlier checkpoints were present. The local URL for origin matched `https://github.com/bitbrighttech/debugora.git`. Git marked the tracking branch gone, as in the earlier record. This gives no evidence of the actual remote state. No remote project operations were performed.

Before production edits, independent checks reproduced the [Phase 3](phase-3.md) baseline of 60 tracked files, 1,169 runtime lines, 18 PHPUnit tests with 110 assertions on Windows and 113 on each Linux version, and the 13-file, 25,423-byte ZIP with its recorded SHA-256. Strict Composer and platform validation, syntax checks, coding standards, locked installs, audits and whitespace checks passed. The mounted HTTP suite and a clean independent ZIP with HTTP, both browsers and scoped axe checks passed on WordPress 7.2 / PHP 8.4.28. Plugin Check 2.2.0 with its runtime bootstrap reported no errors or warnings on that ZIP.

The original **synthetic** manual sample still matched the recorded SHA-256 over the first 9,396 bytes. An in-place comparison identified the two appended unclassified lines as the start and completion notices from WordPress core's automatic updater. Both matched the literal messages in `WP_Automatic_Updater`. No Debugora fault was indicated. The file was left intact. A separate deterministic test generated 9,396 bytes, 49 entries and 13 groups with 3 fatal, 2 parse, 24 warning, 12 notice, 8 deprecated and 0 unclassified. No live log was copied into the fixture.

## Test matrix

The [WordPress archive](https://wordpress.org/download/releases/) listed 7.2 as current and 6.6.12 as the last 6.6 maintenance release. The [core PHP table](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) lists 7.2 with PHP 8.3–8.5. [PHP support windows](https://www.php.net/supported-versions.php) put 8.3 in security support and 8.4 and 8.5 in active support on the test date. The minimum-series tests establish compatibility only. Deploy maintained versions.

| WordPress | Web PHP | 1.0.0 installation | HTTP, Chrome, Firefox and scoped axe |
| --- | --- | --- | --- |
| 6.6 initial release | 8.3.37 | Clean ZIP | PASS |
| 6.6.12 | 8.3.37 | Clean ZIP | PASS |
| 7.2 | 8.3.37 | Clean ZIP, also Plugin Check | PASS |
| 7.2 | 8.4.28 | ZIP replacing active 0.3.0 | PASS |
| 7.2 | 8.5.13 | Clean ZIP | PASS |

Each disposable wp-env site used loopback-only HTTP and database bindings. The harness checked the core version with WP-CLI and PHP in the web container. All five installations had no plugin source mount and matched all 13 installed file hashes. Each exercised deactivation, reactivation, dashboard access, sampling, masking, disclosure, sorting, filtering, report export and denial cases. The mounted 7.2 / 8.4.28 build also passed HTTP checks and additional state tests. Disposable sites were stopped after testing.

**Upgrade — PASS.** The baseline ZIP was installed first. The [WP-CLI installer](https://developer.wordpress.org/cli/commands/plugin/install/) replaced it using the local 1.0.0 ZIP with `--force --activate`. An exclusively created synthetic log retained its hash and modification time across replacement, deactivation and reactivation. The configuration file hash, 12 table names, roles and hashes of 121 persistent settings were unchanged. Active plugins matched the expected state. The comparison excluded WordPress transients, cron, rewrite rules and recent activation bookkeeping. There were no Debugora-named options or user metadata. The installed header, dashboard and report all identified 1.0.0. No migration was needed.

## Security and privacy

| Area | Evidence |
| --- | --- |
| Source review | PASS. Reviewed the bootstrap, all six classes, view, CSS, JavaScript and language placeholder. No confirmed critical, high or medium finding. No production package dependencies, telemetry, external diagnostic calls, diagnostic writes or custom tables were found. |
| Low severity, corrected | FAIL on 0.3.0 with two new synthetic cases. Trimming discarded trailing NUL and vertical tab before masking. An authorized viewer could see text expected to be hidden. The parser now flags these records before trimming. PASS for both cases and an ordinary CRLF control in PHPUnit, and for the new canaries in HTTP and browser checks. |
| Access and request integrity | PASS. Nine direct PHP requests had empty bodies. Frontend and multisite bootstrap tests registered no diagnostic hooks. Anonymous, subscriber and revoked-role requests were denied. A custom role with read and manage_options worked. GET, missing, invalid and expired nonces, cross-session reuse, altered selection and snapshot were rejected in the tested cases. |
| File integrity and limits | PASS. Fixed canonical content-directory path, regular-file and link checks, descriptor identity checks before and after reading, path recheck and change rejection. Tests covered traversal, custom settings, hard links, Linux symlinks, permissions, FIFO, append, truncation and rotation. Raw line and retained context limits are each 4,096 bytes. Invalid UTF-8 repair can expand the decoded string. |
| Masked dashboard | PASS. Checked the response, served script and serialized DOM for supported synthetic values, including paths and traces. Hostile markup remained escaped. Search covered masked text only. Sorting and filtering preserved sample indices and report scope. The mounted site also covered inactive logging, custom location, unclassified-only input, truncation and unreadable files. |
| Protected details | PASS. Private no-store dashboard and responses. Authorized POST returned one selected group's bounded JSON with nosniff. The browser inserted plain text. Return to masked view and refresh cleared details. Delayed responses completed after search, cancellation, reordering or another group opening without restoring the cleared text. |
| Reports | PASS. Changing all free-text fields left the metadata projection unchanged. No messages, log timestamps, identifiers, paths, credentials, traces or fingerprints appeared in the report. The nosniff text attachment matched the preview byte for byte, including with filters and alternate order. Changing sampled content while preserving size, mtime and report metadata caused both old actions to return 409. |

**Informational and residual risks.** Unknown formats and unlabelled secrets can evade masking. Anyone granted `manage_options` is a trusted reader. Nonces can be reused during their validity period. Browser tools can retain disclosed data. Protect sessions, use HTTPS and exclude admin responses from shared caches. Protect the content directory from untrusted writers. Portable file checks cannot prevent every race, and changes outside the sample with unchanged size and time can go undetected. Block public log access independently at the server. See [Privacy](../PRIVACY.md), [Security](../SECURITY.md) and [Limitations](../DISCLAIMER.md).

## Browser and accessibility coverage

**PASS.** Playwright 1.66.0 ran Chrome 158.0.8127.108 and Firefox 162.0. Each exercised the populated dashboard at 320, 375, 768, 1024 and 1440 CSS pixels, including overflow, combined search and filters, counts, Tab navigation, visible focus, keyboard expansion, reveal, wrapping and focus restoration. Per-engine tests also covered severity buttons, ordering, reset, delayed responses, stale feedback, reload, no JavaScript, preview and download. Missing and empty states ran at 375 px. Both browsers additionally displayed the custom-location and unreadable states on the mounted site.

Forced RTL at 320 px and 200% CSS zoom at 1024 px were representative layout checks. Dashboard-scoped axe-core 4.10.3 scans with the preview open returned zero violations for the selected WCAG 2.0 A/AA and 2.1 AA rule tags. This is limited automated evidence.

## Local benchmark

**PASS.** Windows CLI PHP 8.4.28, using the existing [benchmark](../packages/wordpress/tests/benchmark.php). Initial isolated timings varied under load, so three alternating runs of the archived candidate and final package followed. Each run used one warm-up and five timed iterations per case. Times below are medians of the three medians. Peak is maximum PHP used memory in the comparison runs. Read plus analysis covers file checks, sampling, parsing and grouping. Masking covers retained summaries. Fixture creation, WordPress bootstrap, HMAC, page rendering and network time are excluded.

| Input | 0.3.0 ms | 1.0.0 ms | Mask ms, 1.0.0 | Bytes sampled | Lines | Groups | Peak MiB |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Small | 0.623 | 0.732 | 0.020 | 602 | 11 | 6 | 0.54 |
| 2 MiB | 12.357 | 11.981 | 0.026 | 2,097,152 | 4,000 | 1 | 11.83 |
| 10 MiB | 11.906 | 11.618 | 0.026 | 2,097,152 | 4,000 | 1 | 11.83 |
| 100 MiB | 11.741 | 11.584 | 0.025 | 2,097,152 | 4,000 | 1 | 11.83 |
| Repeated | 8.907 | 9.049 | 0.021 | 256,000 | 4,000 | 1 | 4.33 |
| Unique | 8.527 | 8.715 | 0.213 | 78,890 | 4,000 | 100 | 3.66 |
| Privacy-intensive | 9.633 | 8.802 | 0.326 | 254,890 | 4,000 | 100 | 4.33 |

The largest file took 11.584 ms compared with 11.296 ms recorded in Phase 3. The earlier standalone 1.0.0 benchmark peaked at 11.84 MiB for each large input. Read volume and peak memory stayed flat as the repeated file grew fiftyfold. The small case varied by fractions of a millisecond. No sustained large-file regression was evident. An empty input read zero bytes and a single 10 MiB line yielded no complete entry.

## Tools, distribution and disclosure

- **PASS** for PHP and JavaScript syntax, Composer strict validation and platform requirements, WordPress Coding Standards and whitespace checks. PHPUnit 12.5.48 ran 20 tests with 117 assertions on Windows PHP 8.4.28 and 120 on each non-root Linux PHP 8.3.37 and 8.5.13 run.
- **PASS** for clean locked installs with npm 11.17.0 and Composer 2.11.4. Both audits reported zero known advisories before and after changes. Both lockfiles stayed unchanged. Audits have limited coverage. All 360 npm packages were development-only with registry URLs and SHA-512 integrity. All 30 Composer development packages had matching distribution and source references. Composer reported no runtime packages.
- **Informational.** Deprecated `@octokit/webhooks-types@7.6.1` is pinned by `@octokit/webhooks@12.3.2` through Octokit, Playground and wp-env. Track the upstream replacement. No dependency change was warranted. Development license metadata included MIT, BSD, ISC, Apache, PSF, Blue Oak, Zlib, GPL and LGPL terms. The two missing npm license fields for `@php-wasm/util` and `@wp-playground/blueprints` were checked against their installed GPL v2 texts.
- **PASS** for local workflow review. Both action pins matched their upstream checkout v6.0.2 and setup-php 2.36.0 commits. Ordinary push and pull request events run a fixed PHP 8.3/8.4 matrix with read-only contents, no persisted checkout credentials, event-text interpolation, explicit secrets, uploads or publication steps.
- **PASS** for [Plugin Check](https://wordpress.org/plugins/plugin-check/) 2.2.0 on the independently installed 1.0.0 ZIP on 7.2 / 8.3.37. Ran `wp plugin check debugora --require=./wp-content/plugins/plugin-check/cli.php` with the checker active for standard static and runtime checks. No errors or warnings reported, no exclusions or exceptions added. WordPress.org approval has not been sought.
- **PASS** for the local disclosure review. Checked all three existing commits, 106 distinct reachable file blobs, branch and annotated tag metadata, release changes, documentation, templates, scripts, fixtures, workflow, locks, ZIP and all five screenshots including PNG chunks. Author, committer and tagger metadata used the maintainer's GitHub noreply address. Composer includes public upstream author contacts. Test credentials, canaries and paths are synthetic or public wp-env defaults. Historical documentation labels the proposed website as planned. No real project credential, customer record, private log, unrelated private project or unmasked sensitive screenshot was identified.
- **PASS** for licensing and distribution. The manifests, header and installed readme agree on GPL-2.0-or-later. The [build manifest](../scripts/build.php) contains one `debugora/` root with 11 runtime files, installed operational and privacy guidance in `readme.txt` and the repository GPL text. No development dependencies, tests, logs, fixtures, screenshots, Git or Docker files are included. Third-party runtime notices are **NOT APPLICABLE** because no third-party runtime libraries or assets ship.

Two local builds of `dist/debugora-wordpress-1.0.0.zip` matched at **25,757 bytes**. The adjacent `.zip.sha256` file records SHA-256 `d3bf23d3fce9dbd3f912b35fa166e144770c6ce54eb9cf2a47dd6004a3787241`. Production PHP, JavaScript and CSS total **1,171 physical lines**, two more than the candidate. The only integration is under `packages/wordpress/`, including its tests and Composer tools. Root scripts coordinate development, `docs/` holds records and screenshots, `.github/` holds templates and CI, and `dist/` and `.local/` stay ignored.

## Remaining boundaries

Public visibility would expose pushed branch and tag history, identities, messages, source, synthetic tests, documentation, screenshots and workflow definitions. Remote issues, pull requests, Actions logs and artifacts need a separate private preflight. Ignored local labs and logs stay outside Git. Distribute the validated plugin ZIP and checksum separately.

- **NOT RUN** for Safari, physical devices, screen readers, a translated RTL locale and comprehensive accessibility testing. This lab used desktop Chrome and Firefox with simulated widths and direction.
- **NOT RUN** for other platform pairs, native Windows WordPress, full multisite deployment, hostile filesystem stress and production server exposure. The test boundary was isolated single-site Linux containers, unit tests and synthetic data.
- **NOT RUN** for remote verification, push, GitHub Actions execution, repository settings, private reporting availability, visibility changes and release publication. These require separate authorization. No professional security certification or formal legal clearance is implied.
