# Debugora

**Debug smarter. Build better.**

Debugora is an open-source developer diagnostics toolkit by BitBright Technologies. [Debugora for WordPress](packages/wordpress/readme.txt), its first integration, helps administrators review recent PHP errors from the standard WordPress debug log. It groups repeated entries, masks common sensitive values and exports a plain-text diagnostic report for review before sharing.

**Debugora for WordPress 1.0.0** is the first stable integration. See the [release notes](docs/wordpress-1.0.0.md) and [local validation record](docs/phase-4a.md). The CLI and other platform integrations are [future possibilities](docs/roadmap.md).

## Install and use

1. Obtain `debugora-wordpress-1.0.0.zip` from your maintainer or run `npm run build` from this version's checkout after setting up the tools below. Verify the SHA-256 against the trusted checksum. GitHub's source archives contain the entire repository and cannot be uploaded as the plugin.
2. On a single site with WordPress **6.6+** and PHP **8.3+**, go to **Plugins → Add New Plugin → Upload Plugin**. Upload and activate the ZIP.
3. Open **Tools → Debugora** as a trusted administrator with `manage_options`. Check log status and choose **Refresh analysis** for a new sample.
4. Filter by severity, inferred source or masked text. Choose **Most occurrences** to surface frequent groups. Expand a group to see its recognized timestamps in file order.
5. Open **Preview text report** before downloading. The report covers the sampled data and retained groups regardless of screen filters or sorting.

## Privacy and limits

- Debugora processes the standard `debug.log` locally and leaves your settings and files untouched. It has no telemetry, external diagnostic service or stored analysis history.
- The default view masks common credentials and personal data on the server and withholds paths and traces. Masking is best-effort. Reveal one bounded group only in private.
- Reports include versions, debug flags, sample metadata, severity totals and retained group metadata. They exclude log messages, timestamps from the log, paths and traces. Versions and counts can still reveal information about your site.
- Analysis is limited to the latest 2 MiB, 4,000 physical lines and up to 100 retained groups. Inferred sources are clues for investigation. Multisite and custom log paths are unsupported.
- Limit production debugging and restrict direct access to the log at the server. Keep diagnostics and reports private. [Privacy guide](PRIVACY.md) · [Security policy](SECURITY.md) · [Limitations](DISCLAIMER.md)

## Screenshots and verification

See the [tested WordPress and PHP combinations](docs/phase-4a.md) and [dashboard screenshots](docs/phase-3.md#screenshots). The screenshots show the 0.3.0 dashboard with a synthetic log.

## Develop locally

Use Docker with Linux containers, PHP 8.3–8.5, Composer 2 and Node.js 22.13 or newer. From the repository root run:

```sh
npm ci --ignore-scripts
composer --working-dir=packages/wordpress install
npm run validate
npm run wp:start
```

Open [Tools → Debugora](http://localhost:18887/wp-admin/tools.php?page=debugora) on the local site. Follow the development guide for the isolated login, synthetic fixtures, browser checks and independent ZIP verification. [Development](docs/development.md) · [Architecture](docs/architecture.md)

Read [Contributing](CONTRIBUTING.md) before opening a pull request. Report security issues through the [private reporting process](SECURITY.md). Debugora is licensed [GPL-2.0-or-later](LICENSE).
