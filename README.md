# Debugora

**Debug smarter. Build better.**

Debugora is an open-source developer diagnostics toolkit by BitBright Technologies. [Debugora for WordPress](packages/wordpress/readme.txt), its first integration, helps administrators review recent PHP errors from the standard WordPress debug log. It groups repeated entries, masks common sensitive values and exports a plain-text diagnostic report for review before sharing.

The WordPress integration is available from the [public GitHub repository](https://github.com/bitbrighttech/debugora). Version [1.0.0](docs/wordpress-1.0.0.md) is the first stable release. Version 1.0.1 is the current GitHub release and is awaiting WordPress.org review. The [1.1.0 candidate](docs/wordpress-1.1.0.md) adds local debugging prompts for individual errors. The CLI and other platform integrations are [future possibilities](docs/roadmap.md).

## Install and use

1. Download the `debugora-wordpress-<version>.zip` installation asset and its `.zip.sha256` file from [GitHub Releases](https://github.com/bitbrighttech/debugora/releases). Verify the SHA-256 against the published checksum. GitHub's automatic source archives contain the monorepo. To build from source, check out the corresponding release tag and run `npm run build` after setting up the tools below.
2. On a single site with WordPress **6.6+** and PHP **8.3+**, go to **Plugins → Add New Plugin → Upload Plugin**. Upload and activate the ZIP.
3. Open **Tools → Debugora** as a trusted administrator with `manage_options`. Check log status and choose **Refresh analysis** for a new sample.
4. Filter by severity, inferred source or masked text. Choose **Most occurrences** to surface frequent groups. Expand a group to see its recognized timestamps in file order.
5. In 1.1.0, choose **Generate AI Prompt** in an expanded group. Select ChatGPT, Claude or Universal AI assistant for troubleshooting, or Codex or Claude Code for a repair plan in an authorized workspace. Generate, review and edit the text. Copy and paste manually only if you trust the receiving tool. No API key, provider connection or automated repair is involved.
6. Open **Preview text report** before downloading. The report covers the sampled data and retained groups regardless of screen filters or sorting.

## Privacy and limits

- Debugora processes the standard `debug.log` locally and leaves your settings and files untouched. It has no telemetry, external diagnostic service or stored analysis history.
- The default view masks common credentials and personal data on the server and withholds paths and traces. Masking is best-effort. Reveal one bounded group only in private.
- Reports include versions, debug flags, sample metadata, severity totals and retained group metadata. They exclude log messages, timestamps from the log, paths and traces. Versions and counts can still reveal information about your site.
- Analysis is limited to the latest 2 MiB, 4,000 physical lines and up to 100 retained groups. Inferred sources are clues for investigation. Multisite and custom log paths are unsupported.
- Limit production debugging and restrict direct access to the log at the server. Keep diagnostics and reports private. [Privacy guide](PRIVACY.md) · [Security policy](SECURITY.md) · [Limitations](DISCLAIMER.md)

## Screenshots and verification

See [1.1.0 validation](docs/phase-5c.md), the [assistant selector](docs/assets/phase-5b/expanded.png) and [mobile prompt](docs/assets/phase-5b/mobile.png). These synthetic previews show the feature during development. Masking can miss secrets, edits can introduce them and clipboard history can retain them.

The 1.0.1 screenshots use synthetic log data. View the [dashboard](docs/assets/wordpress/dashboard.png), [filtered groups](docs/assets/wordpress/filtered-details.png), [report preview](docs/assets/wordpress/report.png), [mobile dashboard](docs/assets/wordpress/mobile.png) and [missing log state](docs/assets/wordpress/missing-log.png). See the [1.0.1 validation record](docs/phase-4d.md) and [WordPress.org submission guide](docs/wordpress-org-submission.md).

## Develop locally

Use Docker with Linux containers, PHP 8.3–8.5, Composer 2 and Node.js 22.13 or newer. From the repository root run:

```sh
npm ci --ignore-scripts
composer --working-dir=packages/wordpress install
npm run validate
npm run wp:start
```

Open [Tools → Debugora](http://localhost:18887/wp-admin/tools.php?page=debugora) on the local site. Follow the development guide for the isolated login, synthetic fixtures, browser checks and independent ZIP verification. [Development](docs/development.md) · [Architecture](docs/architecture.md)

Read [Contributing](CONTRIBUTING.md) before opening a pull request. Use synthetic examples in public issues and keep confidential logs and credentials private. Choose **Report a vulnerability** in [GitHub Security](https://github.com/bitbrighttech/debugora/security) for security issues. Debugora is licensed [GPL-2.0-or-later](LICENSE).
