# Privacy in Debugora for WordPress

Debugora processes existing logs on your WordPress server. The plugin needs no BitBright account, collects no telemetry and sends no diagnostics to BitBright Technologies or external APIs. The server sends the page and requested results to your authenticated browser. Debugora does not save a second copy of the analysis, report, searches or reveal preferences. WordPress still manages login sessions. Your server, browser, other plugins and extensions have their own data practices.

## Who can see what

- On single sites, anyone granted `manage_options` can view diagnostics. Grant that capability only to trusted people. Keep screens and sessions private.
- The default page uses best-effort server masking. It withholds parsed paths and traces and hides suspicious text. Unusual formats, bare names, domains, identifiers and unlabelled secrets can survive. A screenshot is still a disclosure.
- **Show unmasked details** requests one recent group, including its bounded message, path and trace when available. Stop sharing your screen first. **Return to masked view**, filtering, sorting, group interaction and leaving or refreshing the page clear the displayed details and cancel pending requests. Browser developer tools or extensions may retain the response. There is no permanent reveal setting.
- The report allows versions, UTC analysis time, debug flags, sample size and limitations, severity totals and retained groups' severity, inferred category and count. It omits log text, timestamps from the log, identifiers and paths. Versions and counts can still identify characteristics of a site. Check the preview and protect downloaded files. The report covers the same sample and groups regardless of the current filters or sorting.

## Operator choices

WordPress, PHP and the host control log creation, access, rotation, backups and retention. Restrict direct web access to debug.log and limit filesystem access. Debugora cannot enforce server rules. Avoid unnecessary production debugging. See [WordPress debugging guidance](https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/).

Do not post real logs, confidential screenshots, session information or credentials in public issues. Use made-up examples. Sharing a report or contacting support is a separate decision subject to the recipient's data handling. For questions about local privacy law, retention or required notices, consult a qualified adviser for your jurisdiction.
