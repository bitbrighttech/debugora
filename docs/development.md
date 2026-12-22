# Development

## Setup

Use PHP 8.3, 8.4 or 8.5 with CLI, DOM, mbstring, XML and ZIP, Composer 2, Node.js 22.13 or newer, npm, and Docker with Linux containers and a recent Compose supporting COMPOSE_ENV_FILES. Docker Desktop needs access to this checkout. Run from the repository root. On PowerShell use `npm.cmd` if script execution policy blocks npm.ps1.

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

The launcher isolates WP_ENV_HOME under ignored `.local/`, clears inherited wp-env and Compose overrides in its child environment, and passes numeric ports to wp-env and loopback-qualified bindings to Compose. It rejects local config overrides, checks Compose interpolation before launch and inspects published bindings after startup. Check `docker ps` for 127.0.0.1 only. See [Docker port publishing](https://docs.docker.com/engine/network/port-publishing/). If the ports are occupied, stop the Debugora launch and arrange unused ports in the relevant config. The smoke script reads the configured HTTP port. Leave unrelated projects alone. Do not use global Docker cleanup commands.

## Commands

| Command | Effect |
| --- | --- |
| `npm run wp:start` / `npm run wp:stop` | Start or stop the mounted development site |
| `npm test` | Run package PHPUnit tests |
| `npm run standards` | Check runtime PHP and admin styles with WordPress Core and Extra rules |
| `npm run validate` | Validate Composer metadata and platform, lint PHP and JS, run PHPUnit and coding standards |
| `npm run smoke` | Exercise the running development site over local HTTP and WP-CLI |
| `npm run build` | Build and reopen the versioned ZIP, verify the allowlist and SHA-256 of every entry, then write the adjacent `.zip.sha256` file |
| `npm run zip:start` | Start the isolated compatibility site |
| `npm run zip:smoke` | Install or replace Debugora on that site from the built ZIP, compare installed checksums and repeat smoke checks |
| `npm run zip:stop` | Stop only the ZIP site |

Run smoke tests only on the dedicated synthetic sites. The harness checks site URL and binding, refuses an existing debug.log, cycles activation, creates a temporary subscriber, a custom role and short-lived sessions, and exercises missing, empty and populated logs. It removes its own unchanged fixtures and test user. A changed log is preserved. Investigate unexpected site output before rerunning. To test the UI manually, use a synthetic sample from the fixtures in an isolated site, open Tools → Debugora and try filtering warnings by plugin and expanding a row with Enter.

For a complete distribution check, run build, zip:start, zip:smoke and zip:stop in that order. The ignored ZIP contains one debugora directory with the entry point, admin assets, includes, languages placeholder, readme.txt and LICENSE. Never distribute the full development checkout.

## Regression and release checks

See [1.0.0 validation](phase-4a.md), [Phase 3 results and manual steps](phase-3.md) and the [Phase 2 baseline](phase-2.md). Run `npm run benchmark` for disposable local samples up to 100 MiB. Run `npm audit`, `composer --working-dir=packages/wordpress audit --locked` and `git diff --check` separately.

For optional headless tests use a disposable site with no log. Install Chrome and put Playwright in ignored storage. These PowerShell variables apply to the current shell. No plugin dependencies are added.

```powershell
npm.cmd install --prefix .local/browser --ignore-scripts playwright@1.66.0
$env:NODE_PATH = (Resolve-Path .local/browser/node_modules).Path
$env:PLAYWRIGHT_BROWSERS_PATH = Join-Path $PWD '.local/browsers'
node .local/browser/node_modules/playwright/cli.js install firefox
npm.cmd run smoke -- --browser
```

For a dashboard-scoped accessibility scan, install `axe-core` into ignored local storage and point `DEBUGORA_AXE` to its `axe.min.js` before running the browser suite. Use `npm run zip:smoke -- --browser` on a disposable ZIP site to test the installed plugin. Browser coverage includes 320, 390, 768, 1024, 1280 and 1440 CSS pixels, with an extra 375-pixel log check, keyboard interaction, RTL direction, CSS zoom, filters, sorting, cancellation races and report equivalence. Review the active page manually as well.

Use a fresh checkout or ignored archive copy for other pairs. In the copy only, vary the WordPress release in `core` (for example `WordPress/WordPress#6.6`), PHP version and two free numeric ports in .wp-env.zip.json. Use the existing wrapper sequence. The smoke harness uses the resolved port, verifies the actual URL and binding and reports installed versions. Confirm the versions match the intended pair. Keep historical sites isolated and stop them promptly.

To run [Plugin Check](https://wordpress.org/plugins/plugin-check/) on a disposable, independently installed ZIP, use that site's CLI container after ZIP smoke. Run `wp plugin install plugin-check --activate` and `wp plugin check debugora --require=./wp-content/plugins/plugin-check/cli.php` inside the container. This requests runtime checks in addition to static checks. Review the actual output, including warnings. Do not include the tool in the archive.

## Branding checks

For 1.2.1, follow the disposable ZIP procedure below. Inspect the 36 px mark at desktop and mobile widths and check the Debugora submenu under Tools in normal, hover, active and collapsed states. Only the submenu stylesheet and monochrome mask are shared across eligible admin screens. Keep the original artwork outside the ZIP.

## Phase 6E package checks

Run the normal validation and audit commands before building. The build checks version agreement and a closed 24-file manifest. Build twice and compare the adjacent checksums. Independently compare the installed files with the reviewed checkout.

Use a separate copy under `.local/phase6e/stable` with its own dependencies and wp-env home. Use WordPress 7.2, the Ipsum theme, PHP 8.4, ports 19401 and 19402, no plugin mapping, no existing log and all debug flags false in the ZIP config. Run `npm run zip:start` and `npm run zip:smoke -- --findings --browser` in that copy. The opt-in fixture temporarily varies the disposable theme's PHP requirement, checks the previous bytes on each change and restores it in a finally block. The installed plugin remains unchanged. Run Plugin Check separately and finish with `npm run zip:stop`.

Use different copies and ports for the other pairs in the [release record](phase-6e.md). For upgrade testing install and activate the verified 1.1.0 ZIP before replacement. Compare synthetic log bytes and modification time, roles, tables, settings and activation state. Keep updater traffic and ordinary WordPress housekeeping separate from diagnostic measurements. Never reuse a development log.

## Phase 5A foundation

Run `npm test` for synthetic cases and `npm run validate` before checkpointing. See [generated examples and observed checks](phase-5a.md).

Call `Prompt_Generator::generate( $target, $sample, $index, $environment )` with an Error_Grouper result, the original integer index and server-derived environment values. Supply `wordpress` and boolean debug flags from the [allowlist](architecture.md#local-debugging-prompts-phase-5a). Supported IDs are `chatgpt`, `claude`, `universal`, `codex` and `claude-code`. Treat null as failure. Never substitute raw data. Unknown message formats may yield metadata alone.

## Phase 5B dashboard

Run the HTTP and browser suites on a disposable mounted site with no existing log. See [Phase 5B checks](phase-5b.md). Set `DEBUGORA_CAPTURE` to a dedicated development screenshot directory to capture the synthetic Chrome examples. By default the browser suite substitutes a Clipboard API test double for deterministic success, denial and absence without reading or changing the operator's clipboard. Verify native clipboard behavior manually on a trusted device. Keep both helpers in the build allowlist because the bootstrap requires them. See the [1.1.0 verification record](phase-5c.md) for the independent 15-file ZIP and upgrade checks.

For an isolated, disposable browser session only, set `DEBUGORA_NATIVE_CLIPBOARD=1` for the Chrome clipboard round trip. It writes synthetic text, waits for a successful copy and compares the resulting clipboard text in the browser. The test verifies the visible string and allows native Windows CRLF representation. It can replace clipboard contents. Leave it unset on a personal desktop. Firefox and the default suite use test doubles. Use `npm run zip:smoke -- --browser` after the independent install. Run activation and HTTP checks before installing Plugin Check or deactivate the checker before repeating them.

## Phase 6C dashboard

Use the [website diagnostics test plan](phase-6c.md) on a disposable mounted copy with a separate wp-env home, free loopback ports and all three debug flags false. Keep the original development log untouched. Run `npm run validate` and `npm run smoke -- --browser` with the browser setup above. Set `DEBUGORA_SITE_CAPTURE` to a development screenshot folder for the scan views. The existing `DEBUGORA_CAPTURE` variable still controls log prompt captures. Set `DEBUGORA_AXE` to include dashboard accessibility checks.

The HTTP harness expects a clean site, tests the protected HTML and JSON flows and temporarily makes its own synthetic log unreadable. Use an unprivileged Linux web process with a permissions-aware volume. The future archive manifest now lists 20 runtime files. Do not build a release over the existing 1.1.0 ZIP.

## Phase 6D guidance

Run `npm run validate` and the [Phase 6D checks](phase-6d.md). For the optional HTTP fixture, use a **copy** under `.local/phase6d` with its own wp-env home, ports 19331/19332, PHP 8.4, debugging off and no log. Run `npm run smoke -- --findings --browser` from that copy. The harness temporarily raises the copied plugin's declared PHP minimum and restores it in a finally block. Never point the copy at a development plugin mount.

Use the Phase 6C Playwright and axe setup. Set `DEBUGORA_SITE_CAPTURE` to a disposable screenshot directory. Only set `DEBUGORA_HEADLESS_SHELL` to a verified standalone Chrome Headless Shell with an isolated clipboard. This extra test writes and reads synthetic text. Leave desktop clipboard testing off on shared machines. Run `php wp-content/plugins/debugora/tests/site-integration.php missing` as an unprivileged user from the disposable WordPress root to measure query and HTTP behavior.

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
