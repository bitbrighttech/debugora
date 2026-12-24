# Debugora

## Official WordPress.org Release

Debugora is officially approved and available on the [WordPress.org Plugin Directory](https://wordpress.org/plugins/).

Plugin: [Debugora on WordPress.org](https://wordpress.org/plugins/debugora/)

- **Latest release:** 1.2.2
- **SVN revision:** [3890275](https://plugins.trac.wordpress.org/changeset/3890275/)

Install directly from your WordPress dashboard by searching for **Debugora**.

**Debug smarter. Build better.**

Debugora for WordPress helps administrators troubleshoot a single site even when debugging is off and there is no log. Start with a symptom, see which settings might matter and check the effect of a change. The plugin runs locally and leaves settings and files alone.

Maintained by Md Sarwar at BitBright Technologies. [1.2.0](https://github.com/bitbrighttech/debugora/releases/tag/wordpress-v1.2.0) is the stable release. [1.2.1](docs/wordpress-1.2.1.md) updates the dashboard and Tools menu branding.

[Directory readme](packages/wordpress/readme.txt) · [Roadmap](docs/roadmap.md)

## Install or upgrade

1. Use WordPress **6.6+**, PHP **8.3+** and a trusted account with `manage_options`. Back up before upgrading.
2. Use the installation ZIP and matching `.zip.sha256` file from the same [GitHub release](https://github.com/bitbrighttech/debugora/releases) or local build. For the local build compare `Get-FileHash -Algorithm SHA256 dist/debugora-wordpress-1.2.1.zip` or `sha256sum dist/debugora-wordpress-1.2.1.zip` with the recorded digest. Automatic source archives contain development files.
3. Choose **Plugins → Add New Plugin → Upload Plugin**. Install and activate, or choose **Replace current with uploaded**. Verify the version under **Tools → Debugora**. No migration is needed. Removing the plugin leaves existing logs and site settings in place.

## Troubleshoot a problem

Choose **Scan My Website** or start with uploads, scheduled posts, editor problems, plugin or theme compatibility, resource limits or HTTPS. The same 12 categories are considered each time. A symptom narrows the view. It cannot identify a cause by itself.

For example, a file may fit the upload limit but exceed the limit for the entire request. Expand the finding, compare the figures, try a smaller file and check what to ask your host. REST API and loopback checks require live requests, so open **Tools → Site Health → Status** separately.

Keep Debugora open, test changes separately and choose **Scan Again → Compare Results**. The first scan is your baseline. Replace it with the latest scan or clear it. A baseline expires 30 minutes after its scan and is lost on refresh or navigation. A resolved observation still needs a manual test of the original task.

[First run](wordpress-org-assets/screenshot-1.png) · [Scan results](wordpress-org-assets/screenshot-2.png) · [Compatibility example](wordpress-org-assets/screenshot-3.png) · [Review a prompt](wordpress-org-assets/screenshot-4.png) · [Compare](wordpress-org-assets/screenshot-5.png). These captures use a disposable site and a temporary theme requirement.

## Optional log review and prompts

The dashboard also samples an existing standard `wp-content/debug.log`. Filter masked messages by text, severity or inferred source. Sort repeated entries by count. **Refresh analysis** reloads the page and discards the comparison. Preview a metadata-only report before downloading. It excludes messages, log timestamps, paths, traces, scan results and prompts. Filters do not change the export.

For one eligible finding or log group, choose **Generate AI Prompt**, select an assistant and generate the text. Universal, ChatGPT and Claude request troubleshooting help. Codex and Claude Code ask for an authorized workspace and approval before edits. Review, edit and copy manually. No subscription, API key or external AI service is required. Verify advice independently.

Without JavaScript you can run one scan at a time, read guidance, review masked groups and preview or download reports. Interactive filtering, comparison, prompt editing and deliberate unmasking require JavaScript.

## Privacy and limits

- Results travel between WordPress and your authorized browser. Debugora saves no diagnostic history and sends no telemetry. A signed baseline protects integrity. Its contents remain readable.
- Masking can miss secrets. Reveal only one group in private and review any text you paste elsewhere. Clipboard history and third-party services may retain data.
- The reader samples up to the newest 2 MiB and 4,000 physical lines and retains up to 100 recent groups. Source hints need verification. Multisite and custom log locations are unsupported.
- Restrict direct access to the log on your server. Keep reports and screenshots private. [Privacy guide](PRIVACY.md) · [Security policy](SECURITY.md) · [Limitations](DISCLAIMER.md)

## Develop locally

Use Docker with Linux containers, PHP 8.3–8.5, Composer 2 and Node.js 22.13 or newer. Run these commands from the repository root.

```sh
npm ci --ignore-scripts
composer --working-dir=packages/wordpress install
npm run validate
npm run build
npm run wp:start
```

Open [Tools → Debugora](http://localhost:18887/wp-admin/tools.php?page=debugora) on the local site. Follow the development guide for the isolated login, synthetic fixtures, browser checks and independent ZIP verification. [Development](docs/development.md) · [Architecture](docs/architecture.md)

Read [Contributing](CONTRIBUTING.md) before opening a pull request. Use synthetic examples in public issues and keep confidential logs and credentials private. Choose **Report a vulnerability** in [GitHub Security](https://github.com/bitbrighttech/debugora/security) for security issues. Debugora is licensed [GPL-2.0-or-later](LICENSE).
