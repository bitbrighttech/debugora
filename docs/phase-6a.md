# Phase 6A — One-Click Website Diagnostics

**Design proposal for WordPress 1.2.0 · 21 December 2026**

Maintainer Md Sarwar · BitBright Technologies

A beginner should be able to activate Debugora, open **Tools → Debugora**, and choose **Scan My Website** on a single site. The scan should answer three questions. What did WordPress and PHP report? What might affect my next task? What can I safely try or ask my host to verify?

**First-run requirement.** The acceptance case is a fresh installation with `WP_DEBUG=false`, `WP_DEBUG_LOG=false` and no `debug.log`. There is no prerequisite configuration change, account, subscription, API key or AI service. All findings and instructions must be useful without copying a prompt. This document describes future work. Phase 6A ships no runtime changes.

## Baseline and integration audit

The [latest GitHub release](https://github.com/bitbrighttech/debugora/releases/tag/wordpress-v1.1.0) is 1.1.0. The local tag, main and origin/main resolve to `6d57bc9`, with the same tree as the [Phase 5C candidate](phase-5c.md) at `50f4d57`. Older candidate wording in project materials predates publication. Retain PHP 8.3+, WordPress 6.6+, single-site operation, GPL-2.0-or-later and zero production dependencies. Windows PHP 8.4.28 baseline on 21 December passed 27 PHPUnit tests and 558 assertions.

| Existing component under `packages/wordpress/` | Reuse and boundary |
| --- | --- |
| [Bootstrap](../packages/wordpress/debugora.php) and [Admin](../packages/wordpress/includes/class-admin.php) | Keep the early frontend and multisite returns, Tools page, screen-only assets, capability checks, private no-store headers and authenticated admin-post pattern. Add a scan action. Load its collectors only when needed. |
| `Admin::render()`, `verified_sample()` | Render currently reads the standard log and only creates a sample when bytes are available. The verifier authenticates a particular log snapshot and selection. Keep both log paths intact. Share authorization and POST checks, never require a sample or fake an index for a scan. |
| [Dashboard](../packages/wordpress/admin/dashboard.php) and [admin.js](../packages/wordpress/admin/admin.js) | The sample conditional encloses the log summary, filters and report. The prompt panel is inside the groups branch. JS exits at `if (!filters) return`. Put scan markup and shared prompt controls outside those branches. Initialize scan and log controllers independently and guard optional log elements, including the report form. |
| `Log_Reader`, `Log_Parser`, `Error_Grouper`, `Privacy`, `Report` | Leave log sampling, grouping, masking, reveal, original indices and preview/download digest unchanged. The scan needs no log bytes. Keep log status in the existing section. Never turn a scan finding into a log entry or add scan data to the report. |
| `Context_Builder`, `Prompt_Generator`, shared editor | The builder expects a group. Add a separate allowlisted finding projection. Share the five targets, two instruction profiles, untrusted JSON framing, 8 KiB rejection limit and explicit review/edit/copy workflow. Use finding-specific wording without log counts or an assumed PHP error. |

## What complements Site Health

[Tools → Site Health](https://wordpress.org/documentation/article/site-health-screen/) already provides Status tests, including critical and recommended improvements, plus an extensive Info inventory. Keep it as the destination for core updates, live connectivity, database server recommendations and advanced host details. Debugora should connect a specific observation to a symptom, a low-risk next step, a way to verify it and an optional shareable question. For example, connect a smaller POST limit to a failed media upload without asking someone to enable debugging.

Reuse individual read APIs where their behavior is suitable. Do not run the [Site Health test registry](https://developer.wordpress.org/reference/classes/wp_site_health/get_tests/), copy its HTML, invoke plugin-supplied tests, import its debug dump or trust cached results as fresh evidence. Core includes async tests and a [scheduled routine that saves results](https://developer.wordpress.org/reference/classes/wp_site_health/wp_cron_scheduled_check/). This review compared local WordPress 6.6 and 7.2 core sources with the linked references. Recheck assumptions against both ends of the supported range before release.

### Coverage and decision matrix

Each row defines a stable ID and a narrow question. **Core** means reuse a WordPress observation. **Local** means implement a small read or decision in Debugora. **Refer** means explicitly disclose that no live test ran. Each observation applies to the current admin request unless stated otherwise. Missing, unsupported, malformed or incomplete inputs use Unavailable unless a narrower observation can be stated accurately.

| Category and ID | Site Health overlap | Proposed evidence, decision and limit |
| --- | --- | --- |
| WordPress environment · `wp.environment` | Info and version tests | **Core** — numeric installed version and [environment type](https://developer.wordpress.org/reference/functions/wp_get_environment_type/). Informational. A default production label does not identify the actual deployment. No update requests or claims about the newest version. |
| PHP environment and extensions · `php.extensions` | Server Info, PHP version and modules | **Local** — numeric PHP version and a fixed list via `extension_loaded()`. For example, report whether GD or Imagick is loaded. Neither present is a clue for image issues, not proof thumbnails fail. An optional absent module alone is Informational. No phpinfo dump or full extension inventory. |
| Memory and time · `php.limits` | Server and WordPress constants in Info | **Local** — validate `ini_get()` memory_limit and max_execution_time separately from WP_MEMORY_LIMIT and WP_MAX_MEMORY_LIMIT. Informational. Distinguish memory −1 and execution time 0 from unknown. Avoid universal “too low” thresholds and promises about frontend or host limits. |
| File uploads · `upload.limits` | Upload test and media Info | **Core + local** — file_uploads, upload_max_filesize, post_max_size and [WordPress upload limit](https://developer.wordpress.org/reference/functions/wp_max_upload_size/). Warn if PHP explicitly disables uploads or a finite positive POST ceiling is smaller than a valid file ceiling. Report configured limits, including request overhead, without promising a successful upload. Never upload a test file. |
| Active plugins and themes · `components.minimums` | Versions, updates and inventory | **Core + local** — restrict to ordinary active plugin entry files and current child/parent stylesheets. Read only [declared headers](https://developer.wordpress.org/reference/functions/get_file_data/) for Requires at least and Requires PHP. Compare validated numeric minima with installed versions. Warn on a confirmed shortfall. Missing declarations remain unknown. A match proves only that the declared floors are met. No execution, remote metadata, conflict prediction or automatic deactivation. |
| Database · `database.connection` | SQL server test and Info | **Core + local** — inspect the existing standard `$wpdb` connection's readiness and numeric version metadata if safely supported. Report only whether metadata was available, as Informational. No raw banner, server identity, SQL, table inspection, reconnect, repair or performance claim. Custom drivers may be Unavailable. An outage preventing WordPress startup also prevents this scan. |
| REST API · `rest.availability` | [Authenticated REST test](https://developer.wordpress.org/reference/classes/wp_site_health/get_test_rest_availability/) | **Refer** — Unavailable in the local scan. Direct the user to the native REST test if editor changes fail to save. Resolving a URL or registering a route does not prove HTTP reachability or authorization. |
| WP-Cron · `cron.overdue` | [Scheduled events](https://developer.wordpress.org/reference/classes/wp_site_health/get_test_scheduled_events/) | **Core + local** — inspect only a valid current-format cron option snapshot. Look for nonempty due buckets over one hour old at scan start, using UTC epoch seconds. Warn that work remained scheduled past this proposed grace period. No claim that cron is broken. Disabled traffic-triggered cron is Informational because a system scheduler may exist. No hook names, arguments, callback execution or forced spawn. |
| Server loopback · `loopback.availability` | [Core loopback test](https://developer.wordpress.org/reference/classes/wp_site_health/can_perform_loopback/) | **Refer** — Unavailable in the local scan. Explain what a loopback does and where to check it. A browser reaching wp-admin proves nothing about server-to-self access. Do not call wp-cron.php. |
| HTTPS · `https.configuration` | HTTPS status and support | **Core + local** — compare validated home and site scheme flags with [wp_is_using_https()](https://developer.wordpress.org/reference/functions/wp_is_using_https/). Passed means both configured HTTPS. Warn about confirmed mixed schemes or HTTP on a production-labelled site, with proxy and environment caveats. Local HTTP alone is Informational. No URLs, certificate claims, redirects or changes. |
| Filesystem permissions · `filesystem.uploads` | Filesystem Info | **Core + local** — [wp_get_upload_dir()](https://developer.wordpress.org/reference/functions/wp_get_upload_dir/) avoids creating directories. Inspect only an existing validated standard uploads base using metadata-only predicates. A negative permission hint is Informational, never proof of failed writes. Missing, custom, linked, offloaded or ambiguous paths are Unavailable. Read-only core directories can be intentional. |
| Debug configuration and logs · `debug.configuration` | [Debug mode](https://developer.wordpress.org/reference/functions/wp_debug_mode/) and constants | **Core + local** — report only normalized enabled/disabled flags, display policy and standard/custom/unknown mode. Debugging off or no log is normal. Warn about configured display risk only when debug and display are explicitly enabled on a production-labelled site. Never assert actual public exposure. The separate log section retains missing, empty, changed, custom, unreadable and populated states. |

### Boundaries that affect implementation

- **Versions and limits.** Keep the raw value local, validate syntax and range before conversion and distinguish false, zero, empty and unlimited per [PHP directive](https://www.php.net/manual/en/ini.core.php). Compare version components consistently, including equivalent trailing zeros. Do not treat unknown, prerelease or malformed versions as a mismatch. If a declared minimum exceeds the installed version, show the required and observed versions and a link to the relevant local management screen when authorized. Exclude component names, slugs and paths from prompts. Report checked and unknown counts separately.
- **Bounded reads.** Resolve component files only from WordPress's active inventory within trusted conventional roots. Reject traversal, stream wrappers, nonregular files, links and unexpected roots before access. Never source a path from requests or logs. Use the 8 KiB header read limit. Avoid enumerating all installed extensions with `get_plugins()`. Do not call [wp_is_writable()](https://developer.wordpress.org/reference/functions/wp_is_writable/) for a strict read-only check because [its Windows fallback opens files for append](https://developer.wordpress.org/reference/functions/win_is_writable/). Prefer Unavailable to a write probe.
- **Cron.** [wp_get_ready_cron_jobs()](https://developer.wordpress.org/reference/functions/wp_get_ready_cron_jobs/) uses an internal reader that can [upgrade and persist legacy data](https://developer.wordpress.org/reference/functions/_upgrade_cron_array/). Use a read-only `get_option('cron')` adapter limited to recognized version 2 arrays. Reject old or unexpected shapes without migrating them. Mark replacement scheduling backends Unavailable if the snapshot is not authoritative. Traversal caps apply after WordPress loads an option, not to its original allocation.
- **Network decision.** Recommend no server HTTP probes in 1.2.0. Core's REST and loopback methods can send cookies and authentication headers, use ten-second timeouts and allow local TLS verification to be disabled. Group these two handoffs under “Check in Site Health” and link to the fixed admin screen only for users with `view_site_health_checks`. Never open it automatically. Without access, advise asking a site administrator. If direct probing is later required, first review a fixed, server-configured same-site HTTPS target, DNS and outbound address enforcement, [safe HTTP API](https://developer.wordpress.org/reference/functions/wp_safe_remote_get/), certificate checks, zero redirects, short timeout, bounded response, no credentials or diagnostics and no mutating endpoint. Skip when trust cannot be established. Same hostname alone is insufficient.

## Engine and result contract

Start with a fixed ordered list of IDs, a small WordPress/PHP reader and pure rules in the WordPress package. One scan captures a single time and reads each input once. Pass normalized facts to the rules, then project results through an allowlist before translating and escaping them. A check failure yields a reason code and does not erase successful results. Do not create a public check registry, new service, queue, database schema or per-check class hierarchy.

| Result field | Contract |
| --- | --- |
| `id`, `category` | Unique constant ID from the matrix and fixed category key. Exactly one result per registered ID. Never use card position, a translated title or a client-supplied callback. |
| `status` | One of the five states below. Use stable internal keys and translated labels. |
| `title`, `explanation` | Short task-oriented heading and a plain-language description of the consequence. Choose approved strings by ID and outcome. |
| `evidence` | Per-ID allowlist of typed booleans, bounded numbers, units, normalized versions or enum values. Include scope and coverage when partial. No arbitrary input strings. |
| `possible_causes`, `recommended_actions` | Separate short lists from local guidance. Label uncertainty. Include a reversible next step, when to ask the host and how to verify. An empty list is preferable to speculation. |
| `ai_context` | Optional, narrower projection of this finding's evidence. Build only on request. Lack of safe context hides the prompt action without blocking the explanation. |

| Status | Rule |
| --- | --- |
| Critical | Require direct proof of severe present impact. Reserve this status until a check can demonstrate that standard. None of the initial configuration hints alone qualifies. |
| Warning | An observed mismatch, risk configuration or overdue work with a specific reason. Explain potential impact conditionally. |
| Passed | Complete evidence satisfies the named predicate, for example both configured URL schemes use HTTPS or no overdue work appears in the entire supported schedule. |
| Informational | A verified neutral fact, intentional setting or limited observation, such as debugging being off. |
| Unavailable | Missing access, insufficient evidence, a delegated check, unsupported inputs or exhausted budgets. Show why and what to do next. Exclude from both successes and problems. |

Where a confirmed mismatch exists alongside gaps, report that mismatch and state the incomplete coverage. Never use a partial negative search as proof of success.

### Example first scan

> **Website diagnostics**
>
> Check common WordPress settings without enabling debugging.
>
> **Scan My Website**
>
> **0 critical · 1 warning · 3 passed · 6 informational · 2 unavailable**
>
> **Warning — A request limit may prevent larger uploads**
>
> PHP permits a 32 MiB file but accepts only 8 MiB for the entire request.
>
> **Explain Issue** — The request contains the file and additional form data. A hosting limit may be lower than the file setting.
>
> **How to Fix** — Try a smaller file. If you need larger uploads, ask your host to review both limits. Scan again after any change, then retry the upload yourself.
>
> **Generate AI Prompt** · **Scan Again**
>
> **Check in Site Health** — REST and loopback connectivity were not tested here.
>
> **Log analysis** — Debug logging is off. No standard log was found. You can still scan this website.

The counts above are illustrative. Show a normal empty state before the first request. During the single request, disable duplicate submission, announce “Checking your website…” in a live status region and use indeterminate progress. Do not show guessed percentages. On completion show all five counts, including zero, and a partial-results notice if needed. Prioritize Critical then Warning, followed by collapsed Unavailable, Informational and Passed sections in stable check order. Avoid a health score or an all-clear for skipped checks. Keep **Scan Again** separate from the existing **Refresh analysis** log action.

Use native buttons, labelled controls and accessible disclosures with visible focus, keyboard support, responsive wrapping, RTL spacing and text status labels. Retain the existing navy and teal styling. Move focus to the results heading after a user-initiated scan and return focus to the trigger on panel dismissal. Render only safe plain text. Without JavaScript, preserve log analysis and report preview/download. For a basic scan fallback, submit the same protected form to admin-post and render a standalone safe HTML result with a link back to Tools. Use a fixed response format selected by the request’s Accept header for HTML versus JSON. Do not leave inert controls visible.

## Request flow, privacy and cost

1. **Open the dashboard.** No scan on activation, screen load, frontend requests, timers or cron. Keep the existing GET log review separate. Its bounded log read does not start a site scan. Render the scan control even if the log sample is null. A scan POST never needs to read a log.
2. **Scan.** Use a dedicated authenticated `admin_post_debugora_scan` action for the enhanced flow. Accept only a fixed action and session nonce. Recheck single-site scope, `manage_options`, POST, scalar schema and the exact [action nonce](https://developer.wordpress.org/apis/security/nonces/) before collecting facts. Apply the same checks for a fallback POST. No user-provided network targets, paths, diagnostic values or arbitrary list of checks. Return private no-store responses, safe generic failures and no stack traces. No public route.
3. **Display.** Return only projected evidence and approved copy. Never embed unfiltered values in HTML, hidden controls, data attributes, URLs, logs, console output, browser storage or error bodies. Exclude hostnames, paths, IPs, usernames, database details, cron payloads, secrets and raw PHP/WordPress errors. Mask on the server and escape at each output context. Use text nodes or textarea values in JS. Never persist results, issue transients or generate prompts in bulk.
4. **Explain and share deliberately.** Explanations and steps open locally. For an eligible finding return an opaque server-keyed digest of the check ID, rule version and canonical safe facts with a dedicated session nonce bound to that digest and ID. Exclude volatile display times. A separate protected prompt POST accepts only the action, ID, digest, nonce and allowlisted assistant. Recheck permission and nonce, recollect just that check's bounded inputs, recompute and compare the digest and return a conflict asking for a rescan if changed or unavailable. Never trust client evidence or read raw disclosure DOM. Reuse guidance and coding safeguards with one bounded JSON object. Keep the edited preview browser-local and manual copy explicit. No API keys, outbound AI calls, telemetry or automatic repairs.
5. **Invalidate.** Starting or replacing a scan cancels pending work, clears stale results, previews and raw disclosures and advances a request identity. Switching findings, entering log disclosure, filtering or sorting logs, refresh and page exit clear transient sensitive views. Ignore late completions, including clipboard feedback. A failed scan should offer retry, never present the previous run as current.

**Proposed starting budgets for measurement in 6B.** One local request for 12 results, at most 50 active plugin headers plus two theme headers, 200 cron timestamp buckets and 500 scheduled entries. Skip excess work with an explicit coverage reason. Use a monotonic two-second cooperative budget, checking between operations, and a five-second browser deadline with manual retry. Reserve time for cheap checks by doing header and cron inspection last. Cap response size at 64 KiB with bounded lists, falling back to compact reason codes instead of truncating JSON. Retain the 8 KiB limit per generated prompt. No additional runtime dependencies.

A deadline cannot interrupt blocked storage, core bootstrap, an option already being deserialized or a third-party filter. Browser cancellation does not stop PHP reliably. Profile these cases and omit expensive collectors if necessary. Debugora should make no deliberate persistent writes, file changes, test uploads, configuration edits, plugin state changes or background jobs. WordPress and installed extensions may still do their normal request bookkeeping.

## Implementation sequence and verification

Paths below are relative to `packages/wordpress/` except where stated. These are expected changes, not files created in 6A.

| Phase | Work and likely files | Evidence required before moving on |
| --- | --- | --- |
| **6B — Diagnostic engine** | Start with `includes/class-site-diagnostics.php` for the list, rules and limits and `includes/class-site-environment.php` for bounded observations. Add synthetic `tests/SiteDiagnosticsTest.php` and update `tests/bootstrap.php`. Start with uploads, versions, PHP and HTTPS, then compatibility, cron, database, filesystem and handoffs. | Verify unique IDs, five states, no false passes, malformed inputs, disabled debugging, unknown limits, mismatch and missing headers, threshold boundaries, partial inventories and safe evidence. Use a fixed clock and injected facts. No dashboard or provider dependency. |
| **6C — Dashboard integration** | Wire `debugora.php`, `includes/class-admin.php`, `admin/dashboard.php`, `admin/admin.js` and `admin/admin.css`. Extend root `scripts/smoke.mjs` and `tests/browser.mjs`. Update root `scripts/build.php` and the smoke harness's current 15-file expectation together whenever runtime files are added. | Prove the first-run path end to end with both constants off and the log absent. Check loading, retry, timeouts, duplicate clicks, cancellation, focus, summary counts and existing no-JS behavior. Test anonymous, subscriber, authorized custom role, revoked access, wrong method, nonce and multisite denial. |
| **6D — Explanations and local AI context** | Add translated symptom, cause, action and verification copy. Extend `includes/class-context-builder.php` and `includes/class-prompt-generator.php` with distinct finding entry points, plus the protected handler and shared editor. Extend `tests/PromptTest.php` and browser tests. | All five targets work with no log. Reject changed evidence, cross-action nonces, unsupported targets and tampering. Check privacy canaries, malicious text, size, edited-copy fidelity, fallback and mutual exclusion with log actions. No changes to report bytes for the same sample and time. |
| **6E — Security, tests and release preparation** | Review `tests/benchmark.php`, release docs, privacy and threat model, changelog, plugin header, readme, version assertions and final manifest. Change version only in the authorized release phase. | Run locked installs, validation, audits, benchmarks, isolated HTTP/browser suites, reproducible ZIP checks, clean install, upgrade from 1.1.0, Plugin Check and readme validation. Record actual results and gaps before any release decision. |

**Regression priorities.** Use disposable sites with synthetic data only. Repeat with logging on and off, missing, empty, unreadable, custom, linked, changing and populated logs. Verify every scan state is independent of log availability. Preserve group selection across sort/filter, delayed disclosure cancellation, masked defaults, report digest and preview equivalence. Inspect actual responses, DOM, request destinations and storage. Compare file, configuration, role, schedule and persistent option state before and after. Exercise private paths, oversize cron arrays, read-only hosts, disabled PHP functions, timeouts and unsupported drivers without touching a real site. Test Chrome and Firefox at 320, 375, 768, 1024 and 1440 pixels, keyboard, RTL, zoom and accessibility scans. Cover the exact WordPress 6.6 / PHP 8.3 floor and current supported combinations at release time.

**6A stopping point.** Only the existing unit baseline and documentation checks apply now. No new collector, route, dashboard control, network test, packaging or release action is implemented or verified by this proposal.
