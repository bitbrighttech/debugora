# Debugora for WordPress 1.1.0

Local release candidate maintained by BitBright Technologies. The published GitHub release remains 1.0.1 pending separate release steps.

## From an error to a troubleshooting question

Expand one group under **Tools → Debugora** and choose **Generate AI Prompt**. You can do this while details stay masked. Select an assistant and choose **Generate prompt**.

- **Universal AI assistant** (default), **ChatGPT** and **Claude** request a plain-language explanation, evidence and assumptions, likely impact, troubleshooting, verification and rollback.
- **Codex** and **Claude Code** ask an agent to investigate only an authorized local or staging workspace, verify the cause, propose a targeted plan, wait for approval before edits, run regression tests and explain rollback.

Review the editable preview. Regenerating replaces your edits. **Copy prompt** copies the visible text or selects it for manual copying. Paste into a tool you trust only after checking the contents. Debugora uses PHP templates on your site. No API key, provider account or AI service is required for generation. The plugin does not perform AI analysis, execute suggestions or repair files. Product names describe the intended use of each template. No provider endorsement is implied.

## Privacy and limits

The prompt can include versions, debug flags, severity, sample counts and limitations, a recognized message class and masked source clues. Unclassified entries may yield only metadata and a request for redacted context. A clue cannot establish the cause. The separate downloadable report still excludes messages and locations.

Masking is best-effort. Edits can add private information. Closing the panel clears the preview, but clipboard managers and tools you paste into may retain copies. Instructions in malicious data can mislead an assistant. Verify advice independently and limit workspace permissions. See [privacy](../PRIVACY.md) and [security](../SECURITY.md).

Use a single site and the standard WordPress content directory log. Sampling covers at most the newest 2 MiB, 4,000 physical lines and 100 recent groups. JavaScript is required for prompts. A changed sample requires a refresh.

## Installation and upgrade

1. Back up the site before upgrading. Use the installation asset `debugora-wordpress-1.1.0.zip` and its matching checksum. The automatically generated GitHub source archive contains development files.
2. Compare `Get-FileHash -Algorithm SHA256 dist/debugora-wordpress-1.1.0.zip` or `sha256sum dist/debugora-wordpress-1.1.0.zip` with the checksum from the same release.
3. Choose **Plugins → Add New Plugin → Upload Plugin**. Install and activate, or choose **Replace current with uploaded** when updating. Check **Tools → Debugora** for version 1.1.0. No database migration or new settings are required.
4. If necessary, restore the previous verified plugin ZIP and recheck the dashboard. Keep backups and diagnostic logs private.

Minimum versions remain WordPress 6.6 and PHP 8.3. Local ZIP tests covered WordPress 6.6 and 6.6.12 on PHP 8.3.37, and WordPress 7.2 on PHP 8.4.28 and 8.5.13. Use a maintained WordPress release in production. See the [audit and checksum](phase-5c.md) and [manual dashboard walkthrough](phase-5b.md#manual-verification-on-a-disposable-site).
