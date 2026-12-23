# Changelog

## WordPress 1.2.2 - 2026-12-23

### Fixed

- Resolve uploads directories using `wp_get_upload_dir()`.
- Respect custom `WP_CONTENT_DIR` and `WP_PLUGIN_DIR` configurations.
- Resolve active and parent theme directories using WordPress APIs.
- Support valid local upload directory filters and trailing directory separators.
- Retain filesystem safety checks for unsupported directory paths.

## WordPress 1.2.1 - 2026-12-22

- Replaced the dashboard chart icon with the full-color Debugora logo. The new monochrome icon beside Tools > Debugora follows the admin color scheme.

## WordPress 1.2.0 - 2026-12-22

- Clarified empty logs, inactive debug settings, scheduling, upload limits and verification. Opening a finding clears any displayed log disclosure or prompt.
- Added local explanations, ordered troubleshooting and verification steps, symptom-specific help and optional prompts for selected website findings. Prompt regeneration and assistant changes ask before discarding edits.
- Added on-demand website diagnostics, symptom and status filters, expandable findings and temporary before-and-after comparisons. Scans work with debugging disabled and without a log. The existing log review, report and prompt tools remain available separately.

## WordPress 1.1.0

- Added local, single-group debugging prompts for ChatGPT, Codex, Claude, Claude Code and a universal assistant. Administrators can generate, review, edit and deliberately copy a prompt. The diagnostic report remains metadata-only.
- Retain fixed clues for deprecated functions, file inclusion and exhausted memory. Ask for redacted context when message classification is unavailable.

## WordPress 1.0.1

- Updated plugin metadata, WordPress.org contributor attribution and directory readme.
- Updated private vulnerability reporting instructions.
- Captured updated documentation screenshots using synthetic data and prepared the WordPress.org submission guide.

## WordPress 1.0.0

- First stable WordPress integration. See the [release notes](docs/wordpress-1.0.0.md) for installation, verified environments and limitations.
- Hide malformed records containing NUL or vertical tab before trimming can remove evidence of the control character.
- Add regression coverage for malformed message edges, the original manual sample totals and installed version consistency. Generate a SHA-256 file with each validated distribution ZIP.

## WordPress 0.3.0 (release candidate)

- Refined the Tools dashboard with log status, sample facts, severity buttons, clear empty states and a compact report preview.
- Order retained groups by severity and occurrence count. Filter and sort the masked display locally while keeping report rows and protected group selections in their original sample order.
- Clear temporary unmasked content on filter and sort changes, group interaction and navigation. Ignore responses arriving after a disclosure was cancelled.
- Expanded installed documentation, compatibility and browser regressions, contributor guidance and the first stable release checklist.

## WordPress 0.2.0 (development)

- Mask common sensitive values on the server, keep locations and traces off the default page and restrict search to masked messages.
- Offer deliberate, temporary access to one group with authorization, POST, nonce and current sample checks. Recheck the preview digest and sampled content before download.
- Validate timestamps, retain valid UTF-8 at trace limits, support standard native Windows paths and avoid a missing admin title for restricted custom roles.
- Add keyboard, browser, privacy, filesystem and compatibility regressions, a bounded benchmark, private reporting guidance and an explicit threat model.

## WordPress 0.1.0 (development)

- Established the modular repository and local tooling.
- Added bounded, read-only log diagnostics and plain-text metadata reports.
