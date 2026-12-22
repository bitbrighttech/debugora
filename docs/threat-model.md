# WordPress threat model

Protect log contents, access to a single site's administration and the integrity of reviewed reports. Treat every log byte as hostile, even if an administrator generated the log. Scope covers a trusted WordPress installation, content directory and server. See [verification](phase-2.md) for executed checks.

| Actor or event | Debugora control | Other owner and residual risk |
| --- | --- | --- |
| Visitor, subscriber, revoked role or direct URL | Admin-only bootstrap, single-site guard, Tools capability plus checks at load, render and authenticated POST handlers. No REST, public AJAX or unauthenticated handlers. | WordPress authenticates users and grants capabilities. Operators must trust all holders of manage_options. |
| Forged disclosure or download | POST, session/action-specific nonce, keyed sample check, selection bounds and report digest. Private no-store responses. | WordPress nonces can be reused within their lifetime. HTTPS, browser/session protection and cache exclusions belong to the site. A stolen session or privileged plugin can read data. |
| Malicious markup or unexpected log format | Escape masked text for HTML. Put only known categories in attributes. Treat JSON details as text nodes. Hide unclassified, damaged and incomplete messages and withhold traces and paths. | The log can lie about source, time or severity. Masking misses unknown formats. Do not follow instructions in logs. |
| Credentials, personal data, screenshot or issue disclosure | Best-effort masking before HTML, separate deliberate group reveal, metadata allowlist with no log identifiers. Dashboard interactions clear revealed text and invalidate pending responses before insertion. No persistent analysis or outbound diagnostic service. | Administrators control sharing, reports and local retention. Other scripts, extensions and developer tools can observe details. |
| Traversal, links, replacement or rotation | Fixed basename under canonical trusted content directory. Reject custom location, nonregular files, links and observed identity changes before returning data. | OS and PHP supply metadata. An attacker able to write locally may race a check, block an open or alter content without a detectable metadata change. Keep directories trusted. |
| Public log URL | Operator warning only. | A web server may serve the file directly. Block access independently, minimize logging and manage retention. |
| Huge or malformed log | Bound bytes, lines, entry size, context and groups. Mask only retained summaries. No background work. | Repeated authorized requests still consume resources. PHP limits and site availability remain host concerns. |
| Dependency, CI or build compromise | No runtime packages, locked tools, reviewed plugin installer, full action commit pins, read-only CI permissions, ordinary pull_request, no publishing or explicit secrets, archive allowlist. | Review diffs and dependency updates, use isolated runners and withhold secrets from untrusted code. Runner images, tool downloads and upstream services can change. |

## Website scans and comparisons

Only a single-site session with `manage_options` can submit the dedicated scan POST. The client cannot select arbitrary checks, URLs or paths. The reader uses the [bounded local observations](phase-6b.md). REST and loopback checks remain unavailable here. Site Health links require a separate capability. Configuration, headers and permissions are clues with limited scope.

The baseline contains only server-projected comparison fields and an issue time. A purpose-specific HMAC binds them to the schema, plugin version, site, user and session. Check length, encoding, signature, age and check set before comparison. Never accept unsigned observations. Reject expired or altered records with HTTP 409. A valid record can be reused within the same authorized session for up to 30 minutes. Clearing a tab cannot revoke copies captured elsewhere. Treat signatures as integrity protection only.

The browser inserts results as text, clears transient displays and cancels pending disclosures on scan submission or opening a finding, and drops comparison state on page exit. See the [1.2.0 audit](phase-6e.md) for separate-site checks and limitations. Other same-origin scripts, browser extensions and server request logging remain outside this boundary. Keep diagnostic pages and POST bodies private.

## Finding prompts

An authenticated, single-site administrator POST binds a check-specific nonce to a signed, timestamped observation. The signature covers the engine row except its translated title and uses a purpose distinct from comparisons. The scope includes site, user, session and plugin version. A replay within 30 minutes still requires matching current evidence. Changes outside the measured fields can go undetected.

The server rechecks one allowlisted condition and its prerequisites. It rejects extra fields, unrelated symptoms, unsupported targets and stale results. Only typed facts, fixed English copy and known identifiers enter the delimited JSON. Translations and hidden log contents cannot supply prompt text. Treat pasted data as untrusted even with these precautions. An extension, same-origin script or clipboard manager could see visible text. Aborting and invalidating browser requests prevents a late response from restoring a cleared editor.

## Log prompt boundary

An attacker can fabricate a plausible PHP error, path or count or embed instructions in diagnostic fields. The local generator uses fixed phrases after masking, restricted path shapes, typed fields and a separate JSON section. It rejects oversized output and explicitly warns the assistant against acting on diagnostic instructions. These precautions cannot guarantee confidentiality, accurate attribution or resistance to prompt injection.

Manual sharing transfers data to a tool outside Debugora's control. Review even masked clues, verify recommendations and limit agent access to explicitly authorized nonproduction workspaces. A template cannot enforce an agent's permissions. No prompt is added to the report.

An authenticated POST uses its own nonce, capability recheck and current sample digest. Submitted diagnostic fields are ignored. Prompt generation and raw disclosure share one active view. Switching cancels pending work and invalidates stale callbacks. Textarea edits never enter a form. Copy requires a click and uses only the displayed text. Manual edits bypass masking. A fabricated label can still bias a diagnosis. Omit unclassified messages, request redacted context and independently reproduce the issue before acting. Clipboard managers, extensions, browser recovery and already-started clipboard writes remain outside the plugin's control.

## WordPress 1.0.0 review

**Low, privacy, corrected.** Trimming removed trailing NUL or vertical tab before the dashboard could identify a malformed message. The parser now flags affected records before trimming. The default view hides the message and the grouper keeps it separate. The issue affected authorized viewers. No access-control bypass was observed. See [Phase 4A](phase-4a.md) for evidence and remaining limits.

## Findings in the Phase 2 baseline

- **Critical, high and medium** — no confirmed vulnerability at these levels in the reviewed scope.
- **Low, privacy** — the authorized dashboard returned raw messages and traces even while collapsed. This created accidental sharing risk. No unauthorized access was established. Addressed by server-side masking and a separate single-group action.
- **Low, correctness** — changes preserving report metadata could pass the old preview check. Report bytes still matched. Sample binding now detects changed sampled content even if size, time and report counts match.
- **Informational** — a loose timestamp pattern accepted arbitrary bracketed text with a clock. The stricter parser now checks calendar and time. Method enforcement, title initialization for custom roles and pinning the underlying setup-php commit are defensive or compatibility improvements.

Possible filesystem races and public log access are conditional risks. No host compromise or public exposure is inferred. No exploitable XSS or access bypass was established by these tests.
