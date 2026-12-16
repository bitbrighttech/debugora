# Security

Security review targets the latest public Debugora for WordPress release and current development code. Earlier versions have no promised backports.

## Reporting privately

Choose **Report a vulnerability** in [Debugora’s GitHub Security tab](https://github.com/bitbrighttech/debugora/security). Privately include the affected commit or version, WordPress and PHP versions, required permissions, impact, expected behavior and a minimal synthetic reproduction. Keep security details, confidential logs, credentials, cookies, private URLs and customer data out of public issues. Rotate exposed credentials through the relevant provider.

## Deployment boundary

- Trust everyone with `manage_options` as a log reader, including custom roles. Use HTTPS, secure admin sessions and exclude admin pages and POST responses from shared caches.
- Block direct HTTP access to debug.log at the server. Limit filesystem access and log retention, review backups and avoid debugging on production sites unless carefully managed. A server may otherwise deliver the entire log without invoking WordPress. Debugora neither probes this URL nor changes permissions or configuration.
- Use single sites and the standard WordPress content directory log only. Protect the directory against untrusted writers. PHP cannot rule out all file races or compromised hosts, plugins, extensions and administrators.
- [Masking](PRIVACY.md) is best-effort. Protect the screen, reports, prompts and revealed details. Treat assistant output as untrusted. Before sharing, review the edited text for secrets and check clipboard synchronization. Grant coding tools access only to an authorized development or staging workspace. See the [threat model](docs/threat-model.md) and [release checklist](docs/release-checklist.md).
