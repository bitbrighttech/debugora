# Phase 6B — Website diagnostics engine

The [approved design](phase-6a.md) targets WordPress 1.2.0. This checkpoint keeps the plugin at 1.1.0. Only tests load the two new classes. There is no endpoint, frontend hook, dashboard control or persistent state.

## How a scan works

[Site_Environment::scan()](../packages/wordpress/includes/class-site-environment.php) returns null on multisite or without `manage_options`. It supplies local readings to [Site_Diagnostics::scan()](../packages/wordpress/includes/class-site-diagnostics.php). Tests can supply synthetic readings, a fixed epoch and a monotonic clock. A failed read produces a reason code for just that check. Missing dependencies can narrow later conclusions.

The immutable snapshot has `results` keyed by check ID and a five-count `summary`. Each result includes `id`, `category`, translated `title`, `status`, a check-scoped `finding`, typed `evidence`, an `expected` condition key, possible `symptoms`, a `guidance` key combining ID and finding, and `limitations`. These keys allow later copy changes without changing comparisons. Evidence excludes free text, paths, URLs, server banners, component identifiers and cron payloads.

Results sort by Critical, Warning, Unavailable, Informational and Passed, then in fixed declaration order. Critical is reserved for direct evidence of severe impact. No current rule establishes that. Warning requires a specific observation. Passed requires complete evidence for the named condition. Neutral facts are Informational. Unsupported, missing or skipped checks are Unavailable. A proven warning can survive partial coverage with a limitation.

| Check | Evidence and interpretation |
| --- | --- |
| `wp.environment` | Numeric version and core environment label. The label may default to production. |
| `php.extensions` | PHP version and GD/Imagick loaded flags. Missing optional extensions are informational. |
| `php.limits` | PHP and WordPress memory limits in bytes plus execution seconds. Memory −1 and time 0 mean unlimited. No exhaustion inference. |
| `upload.limits` | Enabled flag, file, POST and WordPress limits in bytes. Warn on disabled uploads or a smaller positive POST ceiling. Zero POST is unlimited. A pass covers configuration only. Requests have overhead. |
| `database.connection` | Only a boolean for numeric metadata on a ready standard connection. No SQL probe, health guarantee or corruption inference. |
| `https.configuration` | Validated home and site schemes cross-checked with core. Pass on both HTTPS. Warn on mixed schemes or production-labelled HTTP. No certificate test. |
| `filesystem.uploads` | Native writability hint on the existing conventional uploads directory only. Skip custom, linked or filtered locations. No write test. |
| `debug.configuration` | Debug and display flags plus log mode. Warn only for explicitly enabled debugging and display on production. Disabled debugging is normal. No log access. |
| `components.minimums` | Numeric WordPress and PHP floors for ordinary active plugins and child/parent themes. Count checked, unknown and unmet declarations separately. Show installed versions, highest unmet floors and affected component kinds. Missing headers cannot pass. A shortfall warns without claiming a conflict. |
| `cron.overdue` | Inspect the version 2 option directly. Count validated entries more than an hour late at scan start. Warn on delayed work. Disabled traffic cron alone is informational. Skip detected replacement readers. No migration, execution or hook disclosure. |
| `rest.availability` and `loopback.availability` | Both return Unavailable with `site_health_required`. Live verification belongs to Site Health. Neither invokes a reader or sends a request. |

## Symptom and comparison rules

These are possible associations. They neither establish that a symptom occurred nor identify its cause.

| Symptom key | Required observation |
| --- | --- |
| `upload_files` | Uploads disabled, smaller POST ceiling or negative permission hint |
| `scheduled_posts` | Overdue work of any kind. No post or hook is identified |
| `editor` | Mixed schemes or neither supported image extension loaded |
| `component_compatibility` | A declared minimum exceeds an installed version |
| `resource_limits` | A smaller POST ceiling constrains the configured file size |
| `https` | Mixed schemes or production-labelled HTTP |

`Site_Diagnostics::compare($before, $after)` takes two same-engine snapshots from the same site in memory. The caller owns that scope. There is no import of browser evidence, history or site identifier. It matches IDs independently of order and ignores translated labels.

- A newly observed warning after a complete neutral result is `new`. A confirmed return to the expected condition is `resolved`. A changed environment label alone cannot clear a production display warning.
- The same issue is `persistent`. Direction can be `improved` or `worsened` for overdue counts, shortfall counts with the same number of checked declarations, or POST capacity with a fixed file ceiling. Equal evidence is `unchanged`. Other movement is `undetermined`. Counts describe the whole check, never a specific component or event.
- Neutral results with the same finding are `unchanged` or `changed`. Lost coverage is `became_unavailable`. Missing rows, prior unavailability, partial evidence or unrelated issue identifiers give `not_comparable`. An unexecuted check cannot resolve an issue.

## Limits and verification

One cooperative two-second budget covers the scan. Headers and cron run last. Read up to 8 KiB per header for 50 plugins and two themes in conventional roots. Visit at most 200 timestamp buckets and 500 events. The 64 KiB JSON budget uses compact ID labels if needed. A deadline cannot preempt blocked storage, third-party filters or WordPress option deserialization. Filesystem metadata is a point-in-time observation.

- `npm run validate` passed on Windows PHP 8.4.28, including 38 tests and 759 assertions. Linux PHP 8.4.28 passed 38 tests and 762 assertions. Both dependency audits and the existing log benchmark completed.
- Run [the CLI integration check](../packages/wordpress/tests/site-integration.php) from a disposable WordPress root with admin ID 1, only Debugora active, a standard theme declaring both minima, existing uploads directory and all three debug flags false. Use `php wp-content/plugins/debugora/tests/site-integration.php missing`. Repeat as an unprivileged process with a deliberately unreadable synthetic fixture and argument `unreadable`. Never use an existing development log.
- WordPress 7.2 with PHP 8.4.28 in the disposable Linux container returned 12 results and 4,112 bytes. Across 21 scans per case, missing-log median was 6.349 ms and unreadable-log median was 12.114 ms. Maximum observed was 31.013 ms. Measurements exclude WordPress bootstrap and reuse a warm request. WordPress hooks observed zero scan queries and zero HTTP attempts. Anonymous access was denied. Filtered paths, a replacement scheduler, an oversized inventory and oversized translated labels were also exercised.

Phase 6C owns the protected POST, nonce, no-store response, browser timeout, temporary snapshot lifecycle and dashboard. Phase 6D owns explanation copy and separately authorized local prompt creation. Browser, full compatibility and release checks remain deferred. The build manifest stays unchanged until integration.
