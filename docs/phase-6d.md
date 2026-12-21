# Phase 6D — Guided troubleshooting and finding prompts

**Development checkpoint for 1.2.0** · Md Sarwar · BitBright Technologies · Runtime version 1.1.0

## Review and verify

In **Tools → Debugora**, run a scan or choose a symptom. Expand a finding to see its meaning, potential impact, evidence and any relevant steps, hosting questions and verification advice. Guidance works locally with debugging off and no log. The basic HTML scan includes readable guidance without JavaScript.

Keep this tab open. Make any changes separately, with a [recoverable backup](https://developer.wordpress.org/advanced-administration/security/backup/) and staging test where needed. Return within 30 minutes, choose **Scan Again** and **Compare Results**, then repeat the original task. Refreshing or leaving loses the temporary baseline. A resolved observation does not prove that the symptom disappeared. An unavailable check cannot establish resolution.

Uploads use file acceptance, request limits and folder access hints. Scheduling uses late entries. Editor problems use image-library and address mismatches. Compatibility uses declared minimums. Resources use the request/file limit mismatch. HTTPS uses address schemes and the site label. With no match, each filter offers a relevant manual check. **All Results** restores the full list.

## Coverage and maintenance references

[Finding_Guide](../packages/wordpress/includes/class-finding-guide.php) selects local translated text by check and finding. The [scan view](../packages/wordpress/includes/class-scan-view.php) supplies only matched guidance. It formats observed sizes, version differences and overdue counts when available. Passed checks have no repairs. Informational steps are investigative. Unavailable checks offer another way to verify. REST and loopback stay delegated to [Site Health](https://wordpress.org/documentation/article/site-health-screen/).

All 38 check/finding pairs below have specific guidance. **Bold** identifies the nine conditions eligible for an optional prompt. Reference links are for maintainers. The plugin never fetches them.

| Check | Finding identifiers | References |
| --- | --- | --- |
| `wp.environment` | `environment`, `unknown_environment` | [Environment](https://developer.wordpress.org/reference/functions/wp_get_environment_type/) |
| `php.extensions` | `image_extension`, **`no_image_extension`**, `unknown_extensions` | [Image editors](https://developer.wordpress.org/reference/functions/wp_image_editor_supports/) |
| `php.limits` | `configured_limits`, `unknown_limits` | [PHP limits](https://www.php.net/manual/en/ini.core.php), [Execution time](https://www.php.net/manual/en/info.configuration.php), [WordPress settings](https://developer.wordpress.org/apis/wp-config-php/) |
| `upload.limits` | **`uploads_disabled`**, **`post_below_file`**, `configured_uploads`, `unknown_limits` | [Upload pitfalls](https://www.php.net/manual/en/features.file-upload.common-pitfalls.php), [WordPress limit](https://developer.wordpress.org/reference/functions/wp_max_upload_size/) |
| `components.minimums` | **`minimum_not_met`**, `minimums_met`, `incomplete_declarations`, `incomplete_inventory` | [Plugin headers](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/), [Theme headers](https://developer.wordpress.org/themes/core-concepts/main-stylesheet/) |
| `database.connection` | `metadata_available`, `metadata_unavailable` | [Connection metadata](https://developer.wordpress.org/reference/classes/wpdb/db_version/) |
| `rest.availability` | `site_health_required` | [REST test](https://developer.wordpress.org/reference/classes/wp_site_health/get_test_rest_availability/) |
| `loopback.availability` | `site_health_required` | [Loopbacks](https://developer.wordpress.org/reference/classes/wp_site_health/can_perform_loopback/) |
| `cron.overdue` | **`events_overdue`**, `traffic_cron_disabled`, `none_overdue`, `unsupported_schedule`, `incomplete_schedule` | [WP-Cron](https://developer.wordpress.org/plugins/cron/) |
| `https.configuration` | **`mixed_schemes`**, **`production_http`**, `nonproduction_http`, `both_https`, `uncertain_schemes`, `unknown_environment` | [HTTPS](https://developer.wordpress.org/advanced-administration/security/https/), [Scheme check](https://developer.wordpress.org/reference/functions/wp_is_using_https/) |
| `filesystem.uploads` | `positive_permission_hint`, **`negative_permission_hint`**, `unsupported_directory` | [File permissions](https://developer.wordpress.org/advanced-administration/server/file-permissions/) |
| `debug.configuration` | **`production_display`**, `debug_enabled`, `debug_disabled`, `unknown_configuration`, `insufficient_data` | [Debugging](https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/) |

Read failures and time limits have shared retry guidance. Unknown identifiers receive a conservative fallback. No current rule reports a critical condition. The critical fallback prioritizes recovery and a backup. Neither declared versions nor permission hints establish the cause of a runtime failure.

## Optional prompts

**Generate AI Prompt** opens the shared editor. Universal, ChatGPT and Claude request guidance. Codex and Claude Code first require an authorized local or staging workspace, investigation and separate approval before edits. Review the English preview before copying. Changing target or regenerating asks before discarding edits. Other view changes can clear drafts. No AI service, history or dependencies were added.

Only **Generate prompt** submits a private administrator POST with an action, check ID, signed reference, dedicated nonce, assistant and optional matching symptom. The handler limits the body to 1 KiB and validates each field. The reference covers current typed evidence, status, finding, limitations and issue time, bound to site, login session, user, version and purpose. It is independent of the comparison baseline. A fresh read of the check and required inputs must match within 30 minutes. Changed, unavailable, expired or resolved findings require review of a fresh scan. Rescans cancel generation and invalidate late responses.

The builder selects relevant flags, counts, sizes, versions, component types or schemes from the current row. It excludes translated free text, inventories, URLs, credentials, log data and unrelated rows. Instructions precede untrusted JSON. The complete prompt must fit 8 KiB. Review remains essential because configuration details can be private and instructions cannot guarantee safe AI behavior.

## Verification

Synthetic screenshots show the [explanation](assets/phase-6d/explanation.png), [steps](assets/phase-6d/solution.png), [comparison](assets/phase-6d/verification.png), [preview](assets/phase-6d/prompt.png) and [mobile card](assets/phase-6d/mobile.png). The higher PHP requirement was a temporary test fixture on the disposable copy.

See the [development guide](development.md#phase-6d-guidance) for the harness.

- Windows and Linux PHP 8.4.28 passed 44 PHPUnit tests with 1,044 and 1,047 assertions respectively. PHP and JavaScript syntax, WPCS, strict Composer validation and platform checks passed. Both dependency audits returned zero advisories. The future manifest has 21 source files. No distribution was built.
- Disposable WordPress 7.2 on PHP 8.4.28 passed the HTTP and browser suites with debugging disabled. Tests exercised activation, missing, unreadable, empty and populated logs, authorization, cross-user rejection, nonce expiry, tampering, changed and resolved findings, comparison, disclosure and report equality. A CLI test varied the site URL to verify distinct signing keys. It did not deploy a second site.
- Chrome 159 and Firefox 162 passed the guided warning workflow at 1440, 1280, 768, 390 and 320 px, all six symptom filters, all five assistant selections, keyboard focus, RTL, delayed response cancellation, edit protection, manual fallback and scoped axe checks. The existing regressions also covered CSS zoom and JavaScript-free scans. Desktop clipboard success and denial were simulated. An isolated Chrome Headless Shell 160 used the native Clipboard API to copy and read back a synthetic edit. No personal clipboard was inspected.
- A final wording and incomplete-evidence adjustment was followed by unit, standards, HTML response and focused Chrome and Firefox checks. The full log browser pass preceded this adjustment. Screen-reader listening, native Firefox clipboard, the release matrix, remote CI and distribution validation were not run.

## Local timings

| Measurement | Phase 6C | Phase 6D |
| --- | --- | --- |
| Engine medians, three alternating batches of 21 | 10.40–13.71 ms | 10.09–12.98 ms |
| Warm scan POST median, 11 requests after warmup | 258 ms | 220 ms |
| Scan JSON, debugging off and no log | 8,104 bytes | 11,162 bytes |
| Finding POST, one per assistant | — | 259 ms median, 1,371–1,771 response bytes |

The view adds about 3 KiB on this fixture. Local HTTP timings varied substantially, including responses above one second. These samples do not establish a speedup. After WordPress initialization, the CLI monitor saw zero queries for the warm engine, guidance projection and focused HTTPS prompt, with no writes or WordPress HTTP requests. This excludes core bootstrap and authentication. The log benchmark retained its 2 MiB, 4,000-line and 100-group bounds.
