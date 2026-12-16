# Phase 5B dashboard verification

The dashboard reuses the [Phase 5A templates](phase-5a.md) on one original group index. Universal AI assistant, ChatGPT and Claude provide guidance. Codex and Claude Code request an investigation in an authorized workspace, approval before edits and regression tests. Debugora neither contacts a provider nor performs repairs. The plugin version stays at 1.0.1.

## Design decisions

- One movable panel keeps the initial page small. It starts hidden and contains no generated prompt. Without JavaScript, group summaries and report preview and download remain available.
- A dedicated authenticated POST verifies the session nonce, capability, sample digest and original selection. The browser supplies a target identifier. The server resolves all diagnostics again. See [architecture](architecture.md#dashboard-prompts-phase-5b).
- Prompt and unmasked views are mutually exclusive. Cancelled requests cannot populate a new view. The editable plain-text preview has no form field name and sits outside the disclosure form. Regenerating replaces all edits. Only a deliberate copy reads the current textarea value.
- Masking can miss secrets. Review edits and check the recipient's data practices. A coding agent can disregard instructions. Limit permissions independently. See [privacy](../PRIVACY.md) and the [threat model](threat-model.md#prompt-boundary).

## Synthetic screenshots

[Expanded panel](assets/phase-5b/expanded.png) · [ChatGPT](assets/phase-5b/chatgpt.png) · [Codex](assets/phase-5b/codex.png) · [375 px mobile](assets/phase-5b/mobile.png)

## Verification

The baseline was b1d60df on feature/ai-context with 25 tests and 314 Windows assertions. A separate ignored checkout copy used loopback ports 19157 and 19158. The harness created and removed only synthetic fixtures and temporary test access on that site.

| Check | Observed result |
| --- | --- |
| Windows PHP 8.4.28 | Composer metadata and platform checks, PHP and JavaScript syntax, PHPUnit (26 tests, 317 assertions) and WordPress Coding Standards passed |
| WordPress 7.2 with PHP 8.4.28 | Mounted HTTP suite passed all five targets, server-derived context, private no-store success responses, size, canary checks and report byte equivalence |
| Access controls | Anonymous, subscriber, wrong method, missing, invalid, expired and cross-action nonces, cross-session requests, revoked capability and invalid inputs rejected. Changing bytes with the same size, mtime and report metadata returned 409 |
| Chrome 159.0.8154.59 and Firefox 162.0 | Passed 320, 375, 768, 1024 and 1440 px, RTL direction, 200% CSS zoom, keyboard, profile switching, editing, regeneration, disclosure clearing, late responses, filters, sort, errors, no-JS report preview and exact report download |
| Clipboard test doubles | Exact edited string received on click. Rejection and absent API selected the text with manual instructions and no success message |
| Accessibility | Dashboard-scoped axe checks for WCAG 2 A, AA and 2.1 AA tags reported no violations in either browser with the editor open |

## Manual verification on a disposable site

1. Follow the [development guide](development.md) in an isolated copy using free ports. Use only a new synthetic log. For example, create a complete line ending in a newline with `Warning: Undefined array key "layout" in /srv/wp-content/themes/demo/functions.php:42`. Never replace an existing log.
2. Open Tools → Debugora as an administrator. Expand the warning and choose **Generate AI Prompt** without revealing details. Check the Universal default. Select ChatGPT and generate. Verify the masked key and relative location. Change to Codex and confirm the preview clears before regeneration.
3. Edit the preview with synthetic text. Copy it into an empty local editor to compare the exact text. Deny clipboard permission and check manual selection. Regenerate and confirm the edit disappears.
4. Use Escape and check focus returns to the trigger. Repeat with another group, search, sorting, refresh, and raw disclosure. Check that neither view restores private text after closing. Change the synthetic sample after loading and confirm generation asks for a refresh.
5. Check narrow screens, keyboard-only navigation and the report preview and download. Use the browser suite to repeat delayed-response races.

## Limits

Native system clipboard contents and permission prompts, physical mobile devices, assistive technology sessions, translated locales and third-party AI responses were not tested. Clipboard API absence represents the insecure-context fallback. Automated scans do not establish full accessibility. The build manifest includes both required helpers. ZIP creation, installation, Plugin Check and the wider compatibility matrix remain for Phase 5C.
