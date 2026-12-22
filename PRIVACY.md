# Privacy in Debugora for WordPress

Debugora checks selected settings on your WordPress server and can separately analyze an existing log. The plugin needs no BitBright account, collects no telemetry and sends no diagnostics to BitBright Technologies or external APIs. The server sends the page and requested results to your authenticated browser. Debugora does not save a second copy of the analysis, report, searches or reveal preferences. WordPress still manages login sessions. Your server, browser, other plugins and extensions have their own data practices.

## Who can see what

- On single sites, anyone granted `manage_options` can view diagnostics. Grant that capability only to trusted people. Keep screens and sessions private.
- The default page uses best-effort server masking. It withholds parsed paths and traces and hides suspicious text. Unusual formats, bare names, domains, identifiers and unlabelled secrets can survive. A screenshot is still a disclosure.
- **Show unmasked details** requests one recent group, including its bounded message, path and trace when available. Stop sharing your screen first. **Return to masked view**, filtering, sorting, group interaction and leaving or refreshing the page clear the displayed details and cancel pending requests. Browser developer tools or extensions may retain the response. There is no permanent reveal setting.
- The report allows versions, UTC analysis time, debug flags, sample size and limitations, severity totals and retained groups' severity, inferred category and count. It omits log text, timestamps from the log, identifiers and paths. Versions and counts can still identify characteristics of a site. Check the preview and protect downloaded files. The report covers the same sample and groups regardless of the current filters or sorting.

## Website diagnostics

Choosing **Scan My Website** or a symptom before the first scan requests local checks from your WordPress site. A scan reads selected configuration, active component requirements, schedule counts and permission hints. It does not read the log, contact an AI service or change settings. Log analysis remains separate. Live REST and loopback checks require a separate visit to WordPress Site Health.

The open page keeps the latest results and a temporary baseline in memory. Scanning again sends the signed baseline back to the same site for comparison. It includes selected version, configuration and count data. The signature detects changes and does not encrypt these values. Use **Clear Comparison** to discard the baseline while keeping current findings. Baselines expire after 30 minutes. Leaving or refreshing the page clears this state. Debugora stores no scan history. A new login or a change to the site address can invalidate a signed reference. Deactivation and deletion leave existing logs in place. Neither action clears copies you downloaded or shared.

### Optional finding prompts

Guidance runs on the site. For supported findings, **Generate prompt** sends a check reference, a nonce, your assistant choice and optional symptom ID to your own WordPress installation. Debugora rechecks that observation. The preview can include configuration limits, version numbers, counts and other relevant facts. It excludes logs, site addresses, names of installed components and comparison history.

Review every preview and any edits before sharing. Configuration details can be private. Only copy to a destination you trust. Assistant changes and regeneration ask before replacing edits. Closing, filtering, rescanning or leaving the page can discard your draft. Clipboard contents may outlive the page.

## Log debugging prompts

Expand a group and choose **Generate AI Prompt**. Select an assistant and choose **Generate prompt**. Local PHP templates use the current server sample independently of unmasked details. Unlike the metadata-only report, a prompt may contain a recognized error phrase, masked WordPress-relative location and line. Masking is best-effort. Even limited clues can reveal details about a site. Debugora sends nothing to an AI provider and stores no prompt history.

Review the preview carefully. Edits stay in the browser and can introduce private information. **Regenerate prompt** replaces edits. **Copy prompt** copies the visible text or selects it for manual copying. Only paste into a tool you trust. Clipboard history and synchronization can retain copies after you close the panel. Debugora cannot erase those copies.

Changing assistants clears the preview. Closing the panel, interacting with another group, revealing details, changing filters or sort order, refreshing or leaving clears the prompt. Reopening starts with Universal AI assistant. A request for redacted context is never permission to share original logs. The browser, extensions and other scripts may still observe text.

Review the complete text and remove confidential details before sharing it manually. Pasting into another tool subjects the text to that tool's retention and processing practices. Diagnostic information can be misleading and an assistant may follow malicious instructions despite warnings. Verify advice independently and restrict any coding agent's permissions.

## Operator choices

WordPress, PHP and the host control log creation, access, rotation, backups and retention. Restrict direct web access to debug.log and limit filesystem access. Debugora cannot enforce server rules. Avoid unnecessary production debugging. See [WordPress debugging guidance](https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/).

Do not post real logs, confidential screenshots, session information or credentials in public issues. Use made-up examples. Sharing a report or contacting support is a separate decision subject to the recipient's data handling. For questions about local privacy law, retention or required notices, consult a qualified adviser for your jurisdiction.
