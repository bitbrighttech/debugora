# Architecture

Debugora is a local-first toolkit maintained by BitBright Technologies. Every package lives in this repository unless the maintainer changes that policy. Each package owns its language, dependencies, tests, distribution and version. Root npm commands coordinate development only. Extract shared code only after multiple integrations need the same behavior.

## WordPress 0.1.0

A small bootstrap registers the Tools page on single sites. Only administrators with manage_options can analyze the standard log. The reader takes a trusted content directory from WordPress. It never accepts a request path. A bounded tail feeds a PHP parser and grouper independent of WordPress. The view escapes confidential sample details at output. The report builder projects the analysis onto a fixed set of safe fields. A nonce ties export to the preview. No database state, external service or runtime package manager is required.

The ZIP is assembled from explicit runtime paths plus the repository license. Tests, tooling and development credentials stay outside the distribution.

## Reading and grouping

1. The bootstrap returns immediately outside admin requests or on multisite. WordPress registers the Tools page for users with `manage_options`. The load hook sets private, no-store headers before output. CSS and vanilla JavaScript load only on that screen.
2. The reader considers only `WP_CONTENT_DIR/debug.log`. Existing standard logs can be inspected when logging is off. A nonstandard configured path disables reading even if the standard file exists. The plugin never modifies debug settings or files. See [WordPress debug mode](https://developer.wordpress.org/reference/functions/wp_debug_mode/).
3. The trusted directory is canonicalized. The reader rejects nonregular files, links and path mismatches. It compares device, inode, size and modification and change times on the open handle and the named file. Detected changes discard the sample. Native read-only PHP streams allow seeking and descriptor checks. Expected filesystem warnings are suppressed locally to avoid leaking paths or feeding failures into the log.
4. Only the newest 2 MiB are read. A reverse scan takes up to 4,000 physical lines including blanks. It discards a possible leading fragment at a byte boundary and marks an unterminated last line incomplete. Each raw line and retained trace context is capped at 4,096 bytes. UTF-8 repair can expand text. Long lines, incomplete entries, skipped orphan frames and invalid characters trigger a limitation notice.
5. The parser recognizes bracketed timestamps, common PHP severity prefixes and file/line suffixes. It attaches common trace frames to the preceding message. Other text may appear as unclassified entries. Source labels are hints based on conventional directory segments. They cannot establish root cause or identify every custom layout.
6. Newest entries are processed first. A SHA-256 fingerprint includes exact parsed severity, trimmed message, file, line, inferred category and retained context. Timestamp is excluded. Incomplete or repaired entries remain separate. First and latest refer to nonempty timestamps in file order, without clock sorting. Exact matching may split related errors and identical messages without location may collide.
7. Counts cover parsed entries in the sample. Only the 100 most recently encountered distinct groups are shown. Older matches still increment those groups. Search and filters run locally on the displayed groups and leave counts and reports unchanged.

## Privacy boundary

The view escapes untrusted text and hides recognized stack frames in native disclosure controls. Search input stays in the browser. The fixed English report schema allows numerical versions, a UTC analysis time, settings flags, sample counts, bounded severity names and inferred source categories. It accepts no arbitrary log text or file names. It makes no guarantee about the sensitivity of version or count information.

Download requires an authenticated admin POST. A WordPress nonce covers the analysis time and SHA-256 digest of the preview. The server checks capability independently, rebuilds from the current sample using the original time, and sends the bytes only if the digest matches. A changed report requires a new preview. No sample, report or user search is saved. See [WordPress nonces](https://developer.wordpress.org/apis/security/nonces/) and [output escaping](https://developer.wordpress.org/apis/security/escaping/).

The trusted filesystem must prevent hostile local writers. Portable PHP checks cannot eliminate all races, including replacements with identical metadata or in-place edits within the filesystem time resolution. No lock is taken on the writer. Missing and permission-denied states may be indistinguishable on restricted hosts. The plugin cannot prevent direct HTTP access to server log files. See [SECURITY.md](../SECURITY.md).
