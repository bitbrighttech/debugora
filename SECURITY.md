# Security

Debugora for WordPress 0.3.0 is a development release candidate. Review targets current development code. A stable maintenance and backport policy is pending.

## Reporting privately

Do not disclose security issues, real logs, credentials, cookies, private URLs or customer data in public issues. If **Report a vulnerability** is available on the repository, use it. Availability has not been confirmed. Otherwise request a private channel from BitBright Technologies without posting technical details publicly. Privately include the affected commit or version, WordPress and PHP versions, required permissions, impact, expected behavior and minimal synthetic reproduction. Rotate exposed credentials through the relevant provider.

## Deployment boundary

- Trust everyone with `manage_options` as a log reader, including custom roles. Use HTTPS, secure admin sessions and exclude admin pages and POST responses from shared caches.
- Block direct HTTP access to debug.log at the server. Limit filesystem access and log retention, review backups and avoid debugging on production sites unless carefully managed. A server may otherwise deliver the entire log without invoking WordPress. Debugora neither probes this URL nor changes permissions or configuration.
- Use single sites and the standard WordPress content directory log only. Protect the directory against untrusted writers. PHP cannot rule out all file races or compromised hosts, plugins, extensions and administrators.
- [Masking](PRIVACY.md) is best-effort. Protect the screen, reports and revealed details. See the [threat model](docs/threat-model.md) and [verification record](docs/phase-2.md).

The maintainer must verify a private reporting route and repository security settings before the first public release. See the [release checklist](docs/release-checklist.md).
