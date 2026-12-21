# Architecture

Debugora is a local-first toolkit maintained by BitBright Technologies. Every package lives in this repository unless the maintainer changes that policy. Each package owns its language, dependencies, tests, distribution and version. Root npm commands coordinate development only. Extract shared code only after multiple integrations need the same behavior.

## WordPress

A small bootstrap registers the Tools page on single sites. Any trusted user granted `manage_options` can analyze the standard log, including a custom role. The reader takes a trusted content directory from WordPress. It never accepts a request path. A bounded tail feeds a PHP parser and grouper independent of WordPress. A small Privacy class masks messages after grouping. The view escapes masked text at output. The report builder projects the analysis onto a fixed set of safe fields. Session nonces bind each protected action to its sample and selection. No diagnostic storage, external service or runtime package manager is required.

The ZIP is assembled from explicit runtime paths plus the repository license. Tests, tooling and development credentials stay outside the distribution.

## Website diagnostics engine

The [Phase 6B engine](phase-6b.md) implements the [Phase 6A design](phase-6a.md) inside the WordPress package. `Site_Environment` gates local reads on single-site scope and `manage_options`. `Site_Diagnostics` evaluates injected observations, projects bounded evidence and compares two in-memory snapshots. Neither component reads the log, depends on a log selection or changes the report.

The [Phase 6C dashboard](phase-6c.md) places a scan form above the independent log view. The authenticated `admin_post_debugora_scan` action loads the full engine. `admin_post_debugora_finding` rechecks one eligible observation and its prerequisites. The handler reuses the POST and access guard, verifies a dedicated nonce and accepts an optional signed baseline. `Scan_View` converts evidence into translated observations for plain-text DOM rendering or a basic HTML response. Symptom and status filters never change the underlying scan.

The first scan supplies the baseline for the current tab. A subsequent request returns a server-side comparison. The signing scope includes the snapshot format, plugin version, site, user and login session. The server rejects invalid or expired baselines before reading the environment. Nothing is persisted. The following sections describe the existing log workflow.

## Reading and grouping

1. The bootstrap returns immediately outside admin requests or on multisite. WordPress registers the Tools page for users with `manage_options`. The load hook sets private, no-store headers before output. CSS and vanilla JavaScript load only on that screen.
2. The reader considers only `WP_CONTENT_DIR/debug.log`. Existing standard logs can be inspected when logging is off. A nonstandard configured path disables reading even if the standard file exists. The plugin never modifies debug settings or files. See [WordPress debug mode](https://developer.wordpress.org/reference/functions/wp_debug_mode/).
3. The trusted directory is canonicalized. The reader rejects nonregular files, links and path mismatches. It compares device, inode, size and modification and change times on the open handle and the named file. Detected changes discard the sample. Native read-only PHP streams allow seeking and descriptor checks. Expected filesystem warnings are suppressed locally to avoid leaking paths or feeding failures into the log.
4. Only the newest 2 MiB are read. A reverse scan takes up to 4,000 physical lines including blanks. It discards a possible leading fragment at a byte boundary and marks an unterminated last line incomplete. Each raw line and retained trace context is capped at 4,096 bytes. UTF-8 repair can expand text. Long lines, incomplete entries, skipped orphan frames and invalid characters trigger a limitation notice.
5. The parser recognizes bracketed PHP timestamps (English DD-Mon-YYYY HH:MM:SS, optional UTC, GMT or numeric offset), common PHP severity prefixes and file/line suffixes. It attaches common trace frames to the preceding message. Other text may appear as unclassified entries. Source labels are hints based on conventional directory segments. They cannot establish root cause or identify every custom layout.
6. Newest entries are processed first. A SHA-256 fingerprint includes exact parsed severity, trimmed message, file, line, inferred category and retained context. Timestamp is excluded. Incomplete or repaired entries remain separate. First and latest refer to nonempty timestamps in file order, without clock sorting. Exact matching may split related errors and identical messages without location may collide.
7. Counts cover parsed entries in the sample. Only the 100 most recently encountered distinct groups are retained. Older matches still increment those groups. The view orders the retained indices by severity, then descending count, then original sample order. An alternate order prioritizes count and uses the default order for ties. Timestamp sorting is omitted because time zones can be absent and timestamps can run out of order. Severity shortcuts, masked search, source filtering and alternate sorting run locally on the displayed groups. Protected selections and report rows still use the original sample order.

## Local debugging prompts (Phase 5A)

`Prompt_Generator` selects a fixed PHP template. ChatGPT, Claude and Universal request guidance without assuming file access. Codex and Claude Code request investigation in an explicitly authorized local or staging workspace, a plan, approval before edits, regression tests and rollback guidance. Debugora performs no repair, tool execution or network call.

`Context_Builder` selects one original group from the existing analysis. Its allowlist covers numeric PHP, Debugora and WordPress versions, boolean WP_DEBUG, WP_DEBUG_LOG and WP_DEBUG_DISPLAY, severity, sample occurrences, partial or adjusted sample and recent-groups-only flags, a masked message, inferred source category, masked location and positive line number. Optional clues can be absent.

After dashboard masking, only recognized PHP error phrases survive. Variable arguments are discarded. A lexical check accepts bounded PHP paths under conventional WordPress directories, removes absolute prefixes, replaces component directories and masks filenames outside a short list. A line requires an accepted location. No logged path is opened. Source hints can be forged.

File inclusion, deprecated functions and memory exhaustion use fixed classifications without arguments, identifiers or byte counts. When no reliable message class survives, both profiles ask for a redacted summary and reproduction steps. The generator appends one untrusted JSON object and rejects output over 8 KiB as a whole. This projection is independent of the metadata-only report and the unmasked disclosure.

## Dashboard prompts (Phase 5B)

One initially hidden panel moves into the selected group. The browser posts only the action, session nonce, keyed snapshot, original group index and assistant ID to the authenticated [admin-post hook](https://developer.wordpress.org/reference/hooks/admin_post_action/). The dedicated debugora_prompt nonce binds the snapshot and index. The shared verifier checks single-site scope, manage_options, POST, exact fields and the current sample HMAC before regrouping. The generator validates the selected group and target using server versions and settings. Responses are private and no-store. A changed sample returns HTTP 409.

The initial HTML contains no prompt. JavaScript writes the response to an unnamed textarea outside all forms. Regeneration and assistant switches ask before discarding edits. Only an explicit copy reads the visible value into the Clipboard API. If unavailable or denied, the panel selects the text for manual copying. The shared active-view cleanup excludes simultaneous disclosures, aborts requests and invalidates late responses. A revision counter suppresses outdated clipboard feedback. No selection or edit is saved.

## Privacy boundary

**Default view.** The server groups first to keep distinct errors distinct. It masks common credential assignments, headers, URLs, addresses and other recognized patterns in at most 100 bounded messages. It may hide the whole suffix. The parser flags NUL and vertical tab before trimming. Unclassified, incomplete or repaired entries, messages with remaining control characters and regex failures get a generic label. Parsed filenames and trace text never enter default HTML. Timestamp fields have a restricted format and calendar validation. Free text may still contain sensitive data.

**One group.** When an administrator chooses disclosure, JavaScript makes a same-origin authenticated POST to admin-post.php. This keeps the main page a masked GET, including on refresh. The server checks single-site scope, manage_options, method, fields and a session nonce bound to the action, keyed sample identifier and group index. Only then does it read the current log and compare an HMAC over size, modification time and sampled bytes. A mismatch or missing group requires a refresh. Only the selected parsed message, location and bounded trace are returned in private no-store JSON. The page uses textContent, aborts pending requests and clears details when hidden, replaced, filtered or navigated away. Without JavaScript the reveal controls stay hidden.

**Report.** The fixed plain-text schema allows numeric versions, UTC analysis time, settings flags, sample bytes and adjustment flag, enumerated severity totals and recent group severity, inferred category and count. No arbitrary text, log timestamps, identifiers, hashes or paths enter the export. The same protected POST flow binds a separate nonce to the sample, analysis time and SHA-256 preview digest. The server rebuilds the report with that time and requires an exact digest match before returning the attachment. Filters and reveal state are irrelevant. A change outside the bounded sample with unchanged size and time may go unnoticed. No sample or preference is saved. See [WordPress nonces](https://developer.wordpress.org/apis/security/nonces/) and [escaping](https://developer.wordpress.org/apis/security/escaping/).

The trusted filesystem must prevent hostile local writers. Portable PHP checks cannot eliminate all races, including replacements with identical metadata or in-place edits within the filesystem time resolution. No lock is taken on the writer. Missing and permission-denied states may be indistinguishable on restricted hosts. The plugin cannot prevent direct HTTP access to server log files. See [SECURITY.md](../SECURITY.md).

## Guided troubleshooting

[Phase 6D](phase-6d.md) adds translated guidance to the scan view by check and finding ID. The dashboard renders plain text and ordered steps. The JavaScript-free response uses escaped HTML. Guidance stays out of the signed comparison and report. **Scan Again** uses the same scan form.

Each eligible current result has a separate short-lived reference and nonce. The finding action rechecks the original evidence before projecting a narrower subset through `Context_Builder`. The log and finding paths share instruction profiles, JSON formatting, the size limit and one transient editor. Neither action accepts a draft or rendered guidance from the browser.
