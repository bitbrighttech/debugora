# Debugora

**Debug smarter. Build better.**

A local-first, open-source developer diagnostics toolkit by BitBright Technologies. The first package, [Debugora for WordPress](packages/wordpress/readme.txt), analyzes the standard debug log under Tools → Debugora. Development version 0.2.0 targets a first stable release of 1.0.0.

On a single site, users with `manage_options` can review a bounded log sample. Best-effort masking happens on the server. Use **Show unmasked details** only in private. Reports omit messages and paths, but versions and counts can still be sensitive. Read the [privacy guide](PRIVACY.md), [limitations](DISCLAIMER.md) and [threat model](docs/threat-model.md).

See the [development guide](docs/development.md), [architecture](docs/architecture.md), [roadmap](docs/roadmap.md), [contribution guide](CONTRIBUTING.md) and [security policy](SECURITY.md).

## Try it locally

With Docker, PHP 8.3 or 8.4, Composer and Node.js 22.13+ installed, run these commands from the repository root.

```sh
npm ci --ignore-scripts
composer --working-dir=packages/wordpress install
npm run validate
npm run wp:start
```

Open [Tools → Debugora](http://localhost:18887/wp-admin/tools.php?page=debugora) using the [local-only login](docs/development.md). Use synthetic data only. The dashboard can reveal secrets. Multisite and custom log locations are unsupported.

Run `npm run build` to produce `dist/debugora-wordpress-0.2.0.zip`. Upload that archive to a test site through Plugins → Add New Plugin. The installed plugin requires WordPress 6.6+ and PHP 8.3+. See the [tested combinations and manual checks](docs/phase-2.md).

[Repository](https://github.com/bitbrighttech/debugora) · [Planned website](https://debugora.bitbright.co/) · [GPL-2.0-or-later](LICENSE)
