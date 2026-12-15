# WordPress 0.3.0 Phase 3 verification

The Phase 3 release candidate was verified locally on 2026-12-15. The starting worktree was clean at annotated tag `wordpress-v0.2.0`, commit `e9b8eee65cbb576fc7e71532e852d3c94efd2c17`. The starting tree contained 53 tracked files. The historical [Phase 2 record](phase-2.md) remains available.

## Dashboard

The WordPress Tools page uses system typography, a restrained navy wordmark and teal accents. Text labels identify severity and state. Severity shortcuts are keyboard-operable and synchronize with the select. A selected shortcut can be toggled off. A zero-count shortcut yields an empty result. Search, severity, source and sorting apply to retained groups, and the live result count applies to the current display.

The default sort uses fatal, parse, warning, notice, deprecated and unclassified, with descending count and original sample order for ties. **Most occurrences** uses the default order for ties. Timestamps are shown as logged in file order, with missing values marked unavailable. A chronological sort would require more reliable time-zone and timestamp data.

WordPress owns the menu and the native expandable controls. The page adds wrapped filter controls, a visible focus indicator, compact log and sample facts, a separate pre-disclosure warning and a collapsed report preview. Without JavaScript, the severity-ordered masked groups and report remain available. The multisite Plugins row explains the single-site requirement.

## Screenshots

The images below show Debugora 1.0.1 on WordPress 7.2 with synthetic data. The original release candidate captures are in the [WordPress 0.3.0 tag](https://github.com/bitbrighttech/debugora/tree/wordpress-v0.3.0/docs/assets/wordpress).

![Debugora dashboard with log status, sample counts, filters and the first error groups](assets/wordpress/dashboard.png)

![Warning filter selected with expanded masked diagnostic details and disclosure warning](assets/wordpress/filtered-details.png)

![Expanded plain-text metadata report preview and its download button](assets/wordpress/report.png)

![Log status and stacked severity buttons at a 375-pixel viewport](assets/wordpress/mobile.png)

![Debugora when the standard debug log is missing](assets/wordpress/missing-log.png)

## Executed checks

| Check | Result |
| --- | --- |
| Phase 2 baseline rerun | PHP and JavaScript lint, Composer strict validation and platform check, WordPress Coding Standards, 17 PHPUnit tests / 104 assertions on Windows PHP 8.4.28. The existing HTTP and Chrome/Firefox browser suite passed on the isolated WordPress 7.2 lab. |
| Phase 3 local validation | PHP and JavaScript lint, Composer strict validation and platform check, WordPress Coding Standards, Git whitespace and 18 PHPUnit tests / 110 assertions on Windows PHP 8.4.28. PHP 8.3.37 and 8.5.13 each passed 18 tests / 113 assertions in non-root Linux containers. The Linux tests also exercise permission denial and FIFO rejection. |
| WordPress 6.6 / PHP 8.3.37 | Fresh independent ZIP installation on the exact minimum WordPress release. Activation/deactivation, all 13 installed file hashes and HTTP smoke suite passed. |
| WordPress 7.2 / PHP 8.4.28 | Mounted build on the current stable WordPress version. Full HTTP, Chrome and Firefox suites passed. |
| WordPress 7.2 / PHP 8.3.37 | Independent ZIP upgrade on the isolated site, all 13 installed file hashes and HTTP smoke suite passed. Official Plugin Check 2.2.0 with its CLI runtime bootstrap completed successfully with no errors or warnings reported. |
| WordPress 7.2 / PHP 8.5.13 | Independent ZIP upgrade on the isolated site, all 13 installed file hashes and HTTP smoke suite passed. |
| Browser layout | Chrome 158.0.8127.108 and Firefox 162.0 at 320, 375, 768, 1024 and 1440 CSS pixels. Dashboard and page overflow stayed within two pixels. Long masked and revealed content wrapped. A forced RTL direction at 320 px and a representative 200% CSS zoom check passed in both engines. |
| Accessibility | Keyboard checks used Tab, Enter and Space on actual controls. Visible focus, expansion, shortcut selection, labels, result counts, reveal and focus restoration passed. Dashboard-scoped axe-core 4.10.3 checks for selected WCAG 2.0 A/AA and 2.1 AA rules returned zero violations in both engines. Severity foreground/tint pairs measured at least 6.72:1. |
| Empty and error states | Missing and empty logs passed in both browsers. Isolated HTTP checks covered disabled logging, custom location, unreadable log, unclassified-only entries and sample truncation. Reader tests discarded samples during append, truncate and rotation. Simulated disclosure 409 feedback and real stale disclosure and report rejection passed. The bootstrap test confirms multisite registers only its explanatory plugin-row filter. |
| Report and privacy | Full default response, administration JavaScript and serialized DOM excluded supported synthetic canaries. Markup was escaped and disclosed data rendered as text. The report allowed only documented metadata, excluded the sample's exact messages, and matched the downloaded bytes. Filters and sorting preserved the report scope and original protected selections. |
| Protected actions | Anonymous and unauthorized clients, revoked capabilities, unsupported GET, missing, invalid, expired and cross-session nonces, changed snapshot and changed selection were rejected. A trusted custom role worked. Private no-store headers and bounded one-group JSON passed. A same-size, same-mtime synthetic update invalidated both old actions. |
| Disclosure lifecycle | Both engines cleared output on return to masked view and refresh. The delayed-response regression forced an in-flight response to complete after search, sorting, closing the reveal or opening another group. Raw output stayed absent. |
| Dependency reproducibility | Locked `npm ci --ignore-scripts` and Composer installation passed in ignored scratch storage. npm reported zero vulnerabilities and Composer reported zero known advisories. The existing deprecated development-only `@octokit/webhooks-types` dependency remains pinned through wp-env. Both lockfiles and the zero-runtime-dependency boundary were preserved. |

## Preserved manual-testing sample

An in-place check of the original 9,396 bytes matched the SHA-256 recorded before development, `c06215548ea3cb19db4812e91c57a875d06413c52f49ac41e5ba97e27252631b`. Those bytes still yielded **49 entries across 13 groups**, with **3 fatal, 2 parse, 24 warning, 12 notice, 8 deprecated and 0 unclassified**. Inferred sources were six plugin, four theme and three core groups. Five groups received masking placeholders.

The live file later contained two appended unclassified lines, so a live refresh can show 51 entries and 15 groups. The entire original sample matched the first checksum, and the new lines were preserved. No fixture test or screenshot capture used the populated site. Automatic approval review rejected copying the entire existing log because of log privacy. Verification ran in place and returned only numeric metadata and checksums.

## Performance and distribution

The production PHP, CSS and JavaScript increased from 793 to **1,169 physical lines**. The increase covers the dashboard markup, scoped presentation, controls and cancellation handling. The analysis, retention policy, report schema and request authorization stay in the existing WordPress package. The reader, parser, grouping, privacy and report classes have the same implementations as Phase 2.

Windows PHP 8.4.28 median read and analysis times, from one warm-up and five measured iterations, are in milliseconds. The benchmark excludes WordPress boot, network and browser rendering.

| Fixture | Phase 2 baseline rerun | Phase 3 |
| --- | ---: | ---: |
| Small, 602 bytes | 1.592 | 0.756 |
| 2 MiB | 16.351 | 12.125 |
| 10 MiB | 12.770 | 11.679 |
| 100 MiB | 12.135 | 11.296 |
| Repeated groups | 10.183 | 10.099 |
| Unique groups | 9.416 | 9.274 |
| Masking fixture | 9.473 | 9.562 |

The 100 MiB case still read 2,097,152 bytes and analyzed 4,000 physical lines. Peak used memory was 11.84 MiB, versus 11.80 MiB in the baseline. The test bootstrap now loads the admin class for the ordering test. Measured masking for the privacy fixture was 0.369 ms, versus 0.358 ms. The small timing differences do not establish a parser speed change. Browser verification exercised interactivity and overflow. Browser rendering time was outside the benchmark.

Two builds of `dist/debugora-wordpress-0.3.0.zip` produced the same **25,423-byte** archive with SHA-256 `77eb854c15a4a5102c75b0bf8b6e0d2b591bce39bb8930562d4be05b2dc2b500`. All 13 paths were inspected against the closed build manifest. The ZIP contains runtime PHP, CSS and JS, the languages placeholder, installed readme and the repository GPL license. The distribution excludes fixtures, development dependencies, logs and screenshots. The checksum accompanies the archive in `dist/debugora-wordpress-0.3.0.zip.sha256`.

## Manual verification and remaining scope

1. Install the ZIP on an isolated single site. Open **Tools → Debugora** as a trusted administrator.
2. Use a synthetic log. Select **Warning**, combine a masked search with the inferred source filter and try **Most occurrences**. Check the result count, reset and use Tab and Enter to expand a group.
3. Stop sharing your screen before requesting unmasked details. Choose **Return to masked view**, then repeat with sorting or refresh to verify that the raw text clears.
4. Open **Preview text report**, apply filters and sort the list, and verify that the downloaded text still matches the preview. On the disposable site, change the synthetic log and submit the old report form to check stale rejection.
5. Check **Tools → Debugora** at narrow widths and review the [development guide](development.md) for automated reproduction.

Remote GitHub Actions, Safari, physical mobile devices, screen readers, a translated WordPress RTL locale, full multisite deployment and production server exposure were outside the executed coverage. Other WordPress/PHP pairs remain unverified. Local checks found no unresolved critical or high-severity issue within the reviewed scope. Best-effort masking and filesystem race limitations remain as documented in the [threat model](threat-model.md).

The candidate is ready for final release validation. The [Phase 4 checklist](release-checklist.md) covers the final review, repository settings and private reporting, remote CI, 1.0.0 metadata, artifact publication and future WordPress.org readiness.
