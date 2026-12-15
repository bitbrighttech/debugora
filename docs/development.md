# Development

## Setup

Use PHP 8.3 or 8.4 with CLI, DOM, mbstring, XML and ZIP, Composer 2, Node.js 22.13 or newer, npm, and Docker with Linux containers and a recent Compose supporting COMPOSE_ENV_FILES. Docker Desktop needs access to this checkout. Run from the repository root. On PowerShell use `npm.cmd` if script execution policy blocks npm.ps1.

```sh
npm ci --ignore-scripts
composer --working-dir=packages/wordpress install
npm run validate
npm run wp:start
```

Commit both lockfiles. The root pins @wordpress/env 12.3.0 and overrides vulnerable transitive versions of ws, qs and rimraf. Review the overrides on upgrades. The WordPress package resolves Composer tools against PHP 8.3.0. PHPUnit 12.5.48 runs framework-independent tests. WordPress Coding Standards 3.4.1 runs through PHP_CodeSniffer 3.13.6 and the allowed Dealerdirect installer 1.2.1 registers the standards locally. Composer can display a root version inference warning on an empty repository. The plugin header determines the artifact version.

## Isolated sites

Use the npm wrappers. Direct wp-env startup skips the loopback checks. The [official wp-env configuration](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) maps the source package to the debugora slug and activates it after startup. The development site resolves the current stable WordPress core with PHP 8.4. Upstream core and image versions can change. The separate ZIP site uses WordPress 6.6.12 and PHP 8.3 without mounting the plugin. Keep this older compatibility site stopped outside testing.

| Site | Access | Database port |
| --- | --- | --- |
| Development | [Tools → Debugora](http://localhost:18887/wp-admin/tools.php?page=debugora) | 18888 |
| ZIP verification | [WordPress admin](http://localhost:18889/wp-admin/) | 18890 |

Use the public wp-env defaults `admin` and `password` only for these isolated local sites. Never reuse them, store real data or expose the sites. The plugin provides no credentials of its own. Debug logging is enabled with display disabled in both development configs. Missing logs are expected on a fresh site.

The launcher isolates WP_ENV_HOME under ignored `.local/`, clears inherited wp-env and Compose overrides in its child environment, and passes numeric ports to wp-env and loopback-qualified bindings to Compose. It rejects local config overrides, checks Compose interpolation before launch and inspects published bindings after startup. Check `docker ps` for 127.0.0.1 only. See [Docker port publishing](https://docs.docker.com/engine/network/port-publishing/). If the ports are occupied, stop the Debugora launch and arrange unused ports in the relevant config and smoke script. Leave unrelated projects alone. Do not use global Docker cleanup commands.

## Commands

| Command | Effect |
| --- | --- |
| `npm run wp:start` / `npm run wp:stop` | Start or stop the mounted development site |
| `npm test` | Run package PHPUnit tests |
| `npm run standards` | Check runtime PHP and admin styles with WordPress Core and Extra rules |
| `npm run validate` | Validate Composer metadata, lint PHP including scripts and tests, run PHPUnit and coding standards |
| `npm run smoke` | Exercise the running development site over local HTTP and WP-CLI |
| `npm run build` | Build and reopen the versioned ZIP, verify the allowlist and SHA-256 of every entry |
| `npm run zip:start` | Start the isolated compatibility site |
| `npm run zip:smoke` | Install or replace Debugora on that site from the built ZIP, compare installed checksums and repeat smoke checks |
| `npm run zip:stop` | Stop only the ZIP site |

Run smoke tests only on the dedicated synthetic sites. The harness checks site URL and binding, refuses an existing debug.log, cycles activation, creates a temporary subscriber and short-lived sessions, and exercises missing, empty and populated logs. It removes its own unchanged fixtures and test user. A changed log is preserved. Investigate unexpected site output before rerunning. To test the UI manually, use a synthetic sample from the fixtures in an isolated site, open Tools → Debugora and try filtering warnings by plugin and expanding a row with Enter.

For a complete distribution check, run build, zip:start, zip:smoke and zip:stop in that order. The ignored ZIP contains one debugora directory with the entry point, admin assets, includes, languages placeholder, readme.txt and LICENSE. Never distribute the full development checkout.

## Phase 1 verification

Recorded locally on 2026-12-15. These are observed results for the specified builds only.

| Check | Result |
| --- | --- |
| Windows PHP 8.4.28 | PASS — strict Composer validation, platform requirements, PHP lint, PHPUnit 10 tests / 52 assertions, WordPress coding standards |
| Linux container PHP 8.3.37 | PASS — PHPUnit 10 tests / 52 assertions and WordPress coding standards |
| WordPress 7.2 / PHP 8.4.28 | PASS — mounted package and HTTP smoke suite, narrow Chrome layout, search, severity and source filters, keyboard expansion |
| WordPress 6.6.12 / PHP 8.3.37 | PASS — independent ZIP installation, 12 installed file checksums and HTTP smoke suite |
| Both HTTP suites | PASS — activation cycle, admin access, anonymous and subscriber denial, missing and empty states, synthetic analysis, escaping, no-store, nonce rejection, preview equivalence and changed-report rejection |
| Dependency checks | PASS — npm ci, Composer install, npm and Composer audits with zero reported advisories. npm warns about a deprecated transitive @octokit/webhooks-types package |
| Remote GitHub Actions | NOT RUN — workflow configured for PHP 8.3 and 8.4, no push |
| Other WordPress/PHP pairs, full browser matrix, hostile local filesystem races | NOT RUN — reserved for Phase 2 |

PHP 8.3 and WordPress 6.6 are declared minimums. The 6.6 test used patch 12. No results are inferred for 6.6.0, other patch releases or other combinations. Consult the [upstream PHP compatibility table](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) when extending coverage.
