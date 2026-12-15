# WordPress Phase 2 verification

Local review on 2026-12-15. This is AI-assisted engineering verification. No independent professional security audit or formal legal assessment was performed.

## Before edits

PASS on clean main at e2052d7a5675f7b12cf112adbe45c139af313961, also the peeled local wordpress-v0.1.0 tag. One reachable commit, 43 tracked files, 621 physical lines across the entry point, includes, admin PHP/CSS/JS and languages placeholder. The tracking branch was already marked gone.

- Windows PHP 8.4.28 passed strict Composer validation, platform checks, lint, PHPUnit (10 tests / 52 assertions), WPCS and admin JS syntax. Linux PHP 8.3.37 passed the same PHPUnit counts and WPCS with a read-only package mount.
- Clean lockfile installs in an ignored archive copy succeeded with npm 11.17.0 and Composer 2.11.4. Both online audits reported zero advisories. Node 24.19.0, Git 2.56.1, Docker Engine 29.10.1 and Compose 5.8.1.
- Original synthetic local sample, read only for aggregate comparison, matched 9,396 bytes, 49 entries and 13 groups. Fatal 3, parse 2, warning 24, notice 12, deprecated 8, unknown 0. No fixture copied to Git.
- Original smoke suite passed on WordPress 7.2 / PHP 8.4.28 in an archived checkout with only test ports changed to 18901/18902. The 18887 site already had a log, so the destructive parts of the harness never targeted it. The separate 6.6.12 / 8.3.37 site passed ZIP replacement, all 12 installed hashes and smoke. Rebuilding the 18,219-byte ZIP reproduced SHA-256 `de65c8cbb61ca41bdd77cb07145b146d5a5b892faa0d8b1a3f7e087bbc794a3b`.
- Runtime inspection found no telemetry, outbound diagnostic calls, custom tables, analysis writes or production dependencies. Confirmed the dashboard emitted raw escaped messages, locations and traces even when collapsed.

## WordPress 0.2.0 results

The [release archive](https://wordpress.org/download/releases/) and [core version service](https://api.wordpress.org/core/stable-check/1.0/) showed 7.2 as current and 6.6.12 as the last 6.6 maintenance release. Historical releases were used only for compatibility on loopback. See [WordPress PHP compatibility](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) and [PHP support windows](https://www.php.net/supported-versions.php). These observations do not recommend running old versions in production.

| Installed WordPress | Web PHP | Test site | Result |
| --- | --- | --- | --- |
| 6.6 (exact initial release) | 8.3.37 | Independent ZIP, 18903 | PASS |
| 6.6.12 | 8.3.37 | Independent ZIP, 18889 | PASS |
| 7.2 | 8.3.37 | Independent ZIP, 18905 | PASS |
| 7.2 | 8.4.28 | Mounted isolated copy, 18901 | PASS |
| 7.2 | 8.5.13 | Fresh independent ZIP, 18907 | PASS |

Used the project wrappers, separate wp-env homes and loopback-only HTTP and database bindings. The extra ZIP configurations in ignored copies varied core, PHP and ports and resolved the existing wp-env binary from the root. WP-CLI reported core versions, and PHP in the web container reported its actual version. Each row exercised activation, deactivation, admin access, missing, empty and populated logs, analysis, disclosure, export, custom permissions, nonce failures and stale actions. ZIP tests checked for a plugin mount and compared all 13 installed files to their sources.

| Check | Outcome and evidence |
| --- | --- |
| PHP and JavaScript syntax, Composer strict validation and platform | PASS on Windows PHP 8.4.28. Linted plugin, tests, benchmark and PHP scripts. Node checked admin, smoke, browser and environment scripts. |
| PHPUnit | PASS, 17 tests on each. 104 assertions on Windows 8.4.28 and 107 each on non-root Linux 8.3.37 and 8.5.13. Three additional Linux assertions cover permission denial and FIFO creation and refusal. |
| WordPress Coding Standards | PASS on 8.3 and 8.4. The screen-title fallback initializes a missing WordPress global only on the authorized Tools page. This documented exception prevents a core strip_tags(null) deprecation when the role lacks edit_posts. The fixed text export and native bounded file handles retain their specific justified exceptions. |
| Authorization and routes | PASS. Anonymous dashboard redirected, anonymous actions returned 400, subscriber requests and revoked capabilities returned 403. A temporary read + manage_options role could open the page and perform both actions. The bootstrap test registers no hooks for frontend or multisite. Source review found no public REST or AJAX diagnostics. |
| Method and nonce | PASS. Authenticated GET to each action returned 405. Missing, invalid, cross-session and expired nonces, changed selections and changed snapshot tokens returned 403. Expiry used a synthetic session with a nonce from two ticks earlier. Error bodies excluded canaries and diagnostic results. |
| Masking, source and XSS | PASS. Checked full HTTP HTML, headers, served admin JS and serialized browser DOM, including expanded details. No supported canary survived on the default screen. Quoted markup, scripts, SVG, handlers, malformed input, invalid UTF-8, controls, Unicode, traces, credential assignments, path and key examples were synthetic. PCRE failure returned a generic summary. |
| Protected disclosure | PASS. Only the requested group's message, file/line and trace appeared in the private no-store JSON. The browser inserted plain text without child markup or dialogs. Hiding and refreshing cleared details. Static review found no storage, URL or search index for raw text. |
| Metadata and stale actions | PASS. Replacing every free field left the report unchanged. SHA-256 matched the preview. Downloaded bytes matched it exactly with a fixed filename, text/plain, nosniff and private no-store. Same-length changed content returned 409 for both actions. A second 7.2 / 8.3.37 run fixed mtime on both newly generated fixtures and confirmed that the normalized previews still matched while both old actions were rejected. No report fingerprint or log text was exported. |
| Reader, concurrency and rotation | PASS. Missing, empty, custom, traversal, directory, invalid base, hard link, Linux symlink, non-root unreadable and FIFO cases. A test-only PHP function wrapped the real stream read and synchronized append, truncate and same-size rename/replacement before final identity checks. Each discarded the sample. A following read after rotation saw the new file. See [PHP fstat](https://www.php.net/manual/en/function.fstat.php). |
| Parser and groups | PASS. All severities, PHP prefixes, paths, conservative sources, trace caps, malformed, absent and out-of-order timestamps, invalid and truncated records, repeated versus distinct messages and more than 100 groups. Counts include omitted groups. Re-reading the unchanged original synthetic file produced exactly the baseline totals and 13 groups. Five groups received masking placeholders. |
| Browser and accessibility | PASS for the tested interactions on WordPress 7.2 / 8.4.28, Chrome 158.0.8127.108 and Firefox 162.0, Playwright 1.66.0. At 320, 375, 768, 1024 and 1440 CSS pixels, document and dashboard overflow stayed within two pixels. Checked keyboard focus and expansion, labels, severity text, warning, long wrapping, masked search, both filters, no matches, reveal and return. Checked missing and empty states, reload, simulated 409 feedback and a real download in both engines. |
| Git hygiene and CI review | PASS locally. Checked tracking, ignore rules, whitespace, diffs, filenames and common secret patterns across reachable history and candidate changes. Reviewed synthetic hits. No real credential identified. Verified checkout v6.0.2 and setup-php 2.36.0 refs against their upstream Git repositories. Corrected the latter from a tag object to its peeled commit per [GitHub guidance](https://docs.github.com/en/actions/reference/security/secure-use). Workflow uses read-only contents, no persisted checkout credentials, static PHP 8.3/8.4 matrix, locked installs, push and pull_request, no event text interpolation, publishing or repository secret references. |
| Remote GitHub Actions | NOT RUN. No push or remote changes. |
| Additional environments | NOT RUN for other pairs including PHP 8.6, native Windows WordPress, full multisite deployment, Safari, mobile devices, screen readers, exhaustive WCAG review, real hostile writer stress or production server exposure. The multisite restriction was unit tested. |
| Third-party runtime notices | NOT APPLICABLE. No third-party package or asset is bundled. GPL-2.0-or-later matches the npm and Composer manifests, plugin header and readme. The archive contains the repository GPL text unchanged. No independent provenance or legal certification is implied. |

### Dependencies and Plugin Check

PASS for reproducibility and dependency audits. Clean `npm ci --ignore-scripts` and Composer install from the locks succeeded. The npm lock had 360 resolved development packages with registry integrity metadata and Composer had 30 development packages and no runtime packages. No dependency versions or lockfiles changed. Final npm and Composer locked audits reported no known advisories. Audits cannot establish absence of vulnerabilities. Deprecated @octokit/webhooks-types 7.6.1 is pinned by @octokit/webhooks 12.3.2 via Octokit, Playground and wp-env. No low-risk supported override was established. Track upstream and keep these tools out of distribution.

PASS for [Plugin Check](https://wordpress.org/plugins/plugin-check/) 2.2.0 on the 7.2 / 8.3.37 ZIP installation with the CLI runtime bootstrap. The interim build lacked Tested up to and triggered input handling and template-variable prefix warnings. Added the tested header, used explicit input handling and prefixed template variables even though the view runs inside a method. The final run reported no errors or warnings. This does not constitute WordPress.org approval.

### Benchmarks

PASS on Windows CLI PHP 8.4.28. Run `npm run benchmark`. Fixtures were generated in a private temporary directory, outside the timed sections and removed afterward. One warm-up then five timed runs per case. Times are medians from hrtime. Read + analysis includes opening, metadata checks, sampling, parsing and grouping. Mask time covers all retained messages with an identity translation stub. Peak is maximum PHP-reported used memory across measured iterations after resetting the peak counter. Bytes are delivered sample bytes, not OS cache traffic. Shown means summaries prepared for the unfiltered view. WordPress bootstrap, HMAC, HTML rendering and network latency were excluded.

| Input | Bytes read | Lines | Entries | Retained / shown | Read + analysis ms | Mask ms | Peak MiB | Limit observed |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| Empty | 0 | 0 | 0 | 0 / 0 | 0.833 | 0.001 | 0.49 | None |
| Small, 602 bytes | 602 | 11 | 7 | 6 / 6 | 0.951 | 0.029 | 0.50 | None |
| 2 MiB | 2,097,152 | 4,000 | 4,000 | 1 / 1 | 15.076 | 0.035 | 11.80 | Lines |
| 10 MiB | 2,097,152 | 4,000 | 4,000 | 1 / 1 | 14.091 | 0.033 | 11.80 | Tail and lines |
| 100 MiB | 2,097,152 | 4,000 | 4,000 | 1 / 1 | 14.188 | 0.030 | 11.80 | Tail and lines |
| One 10 MiB line | 2,097,152 | 0 | 0 | 0 / 0 | 3.625 | 0.011 | 8.49 | Only a fragment, discarded |
| Repeated | 256,000 | 4,000 | 4,000 | 1 / 1 | 10.159 | 0.028 | 4.29 | None omitted |
| Unique | 78,890 | 4,000 | 4,000 | 100 / 100 | 10.130 | 0.247 | 3.62 | Older groups omitted |
| Privacy | 254,890 | 4,000 | 4,000 | 100 / 100 | 10.663 | 0.435 | 4.29 | Older groups omitted |

These are local measurements, not guaranteed performance. The three repeated-line files from 2 to 100 MiB had identical read volume and peak memory. Unit tests separately verify 4,096-byte line and trace limits.

### Package and scope

PASS for repeatability, manifest and installed integrity. Two local builds of `dist/debugora-wordpress-0.2.0.zip` produced 21,649 bytes and SHA-256 `630a37bc5fa716d25195e7b39be0caaf9f5e6739311fe52a8182d3ccca775c3e`. The [closed build list](../scripts/build.php) contains only debugora.php, three admin files, six include classes, languages/index.php, readme.txt and LICENSE under debugora/. Distribution stays ignored.

Runtime grew from 621 to 793 physical lines using the same PHP, CSS and JavaScript scope. The increase covers the masking class, POST validation and group disclosure, sample binding, accessible controls, browser clearing and parser/reader corrections. No shared framework or runtime dependency was added. See the [threat model](threat-model.md), [privacy guide](../PRIVACY.md) and [limitations](../DISCLAIMER.md). Phase 3 retains visual refinement, branding, severity sorting, dashboard enhancements, documentation polish and open-source readiness.

## Manual verification

1. On the existing synthetic development site, open [Tools → Debugora](http://localhost:18887/wp-admin/tools.php?page=debugora). Leave its log in place. If it is still the original sample, expect 49 occurrences and 13 groups. Use a fresh disposable site for fixture changes or smoke tests.
2. On a disposable site with no log, use a copy of `packages/wordpress/tests/fixtures/canaries.txt` as the standard debug.log. Check the warning and expand a group with Tab and Enter. Search the HTML response and rendered DOM for `zxCanary` before revealing anything. Expect no matches.
3. Search for “Broken callback”, choose Fatal and Theme, then check that counts and the report preview stay unchanged. Stop screen sharing and choose **Show unmasked details**. Only the selected group should reveal text. Return to masked view and refresh. Repeat as a subscriber to verify denial.
4. Compare the downloaded text with the preview. Change one synthetic message on the disposable site and retry the old form. Expect rejection until you refresh. Do not share developer-tool captures or session cookies.
5. For repeatable checks follow the [development guide](development.md). Stop disposable sites after testing. Do not use smoke on a site containing a log you need to preserve.
