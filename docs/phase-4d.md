# Debugora for WordPress 1.0.1 directory preparation

Verification ran on 16 December 2026. The submission target is Debugora with the desired slug `debugora`. See the [manual submission guide](wordpress-org-submission.md).

## Starting point and directory review

- The local and remote `main` and the peeled `wordpress-v1.0.0` tag matched `d37e65d0f511536197397c2f2987ec7701ca0208` at the start. The public annotated tag object matched locally. The local 1.0.0 installation ZIP matched the public release asset SHA-256 and served as the upgrade baseline. The original release and local ZIP were preserved. [GitHub release](https://github.com/bitbrighttech/debugora/releases/tag/wordpress-v1.0.0)
- The exact plugin directory API lookup for `debugora` returned “Plugin not found.” The review team still assigns the final slug. The plugin header, archive folder, text domain and requested slug agree. The public WordPress.org profile identifies the contributor as `bitbright`. [Submission rules](https://wordpress.org/plugins/developers/add/) · [Naming FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/) · [Contributor profile](https://profiles.wordpress.org/bitbright/)
- The header identifies BitBright Technologies and links to the public repository, maintainer website and GNU license text. All three destinations were verified. The readme uses five tags, a 137-character plain-text summary, the actual WordPress 7.2 test target and Stable Tag 1.0.1. It documents operation, installation from both distribution channels, privacy, support and the sample limits. [Readme handbook](https://developer.wordpress.org/plugins/wordpress-org/how-your-readme-txt-works/) · [WordPress 7.2 release](https://wordpress.org/news/2026/12/vince/)
- The public GitHub Security tab displayed **Report a vulnerability**. The readme and security policy direct users there and ask them to keep confidential data out of public issues. [GitHub Security](https://github.com/bitbrighttech/debugora/security)
- The ZIP ships human-readable PHP, CSS and JavaScript, with a link to the public source and development material. Header, readme and manifests declare GPL-2.0-or-later and the ZIP includes the repository GPL text. No third-party runtime libraries or artwork ship in the ZIP. [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/) · [Common review issues](https://developer.wordpress.org/plugins/wordpress-org/common-issues/)

## Runtime and privacy

The bootstrap changes are the version constant and header metadata. Diagnostic behavior is unchanged. The installed runtime comprises 1,174 physical lines of PHP, CSS and JavaScript. A package regression test compares the plugin header and directory Stable Tag with the version used by the unit tests.

Source and HTTP review covered the single-site capability gate, authenticated POST-only actions, scalar validation, session and sample-bound nonces, context-specific escaping, masked HTML, protected per-group disclosure and fixed-schema report generation. The file reader opens only the standard log in read-only mode, checks type and descriptor identity and rejects custom settings and links. All nine direct PHP URL requests returned empty bodies. The plugin has scoped admin assets, translated interface strings, no global admin notices, no telemetry, no external diagnostic calls and no persistent diagnostic data.

Masking is best-effort. Protect administrator sessions, keep logs inaccessible over HTTP, and use HTTPS and appropriate cache rules. The [threat model](threat-model.md) documents the limits of filesystem race detection, sampling and masking.

## Directory artwork

Five screenshots were captured from the independently installed 1.0.1 interface on the disposable WordPress 7.2 site. The populated views used 49 synthetic entries in 13 groups. The screenshots were inspected for version accuracy and readability, and for the absence of credentials, unmasked sensitive values, private paths and unrelated project material. The directory PNGs match the [GitHub documentation screenshots](../README.md#screenshots-and-verification) and follow the installed readme order.

1. `screenshot-1.png` shows the dashboard, log status and severity counts.
2. `screenshot-2.png` shows severity and source filters with an expanded masked message.
3. `screenshot-3.png` shows the metadata report preview and download button.
4. `screenshot-4.png` shows the dashboard at a 375-pixel viewport.
5. `screenshot-5.png` shows missing log status and operational guidance.

The four supplied PNG originals in `wordpress-org-assets/` match the expected 128×128 and 256×256 icon sizes and 772×250 and 1544×500 banner sizes. The two size variants of each design are visually consistent. The maintainer confirmed the licensing review is pending. The banners contain embedded Canva attribution and account metadata, and the icons contain Adobe provenance metadata. Review those fields for public disclosure as part of confirming GPL-compatible distribution rights. The supplied originals remain local outside the Git checkpoint. [Directory artwork handbook](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)

## Distribution and validation

Two builds produced the same `dist/debugora-wordpress-1.0.1.zip` at **27,311 bytes**. SHA-256 is `a134eda2ce44eb97fb515e66349bfc7fc07a1e02f00d02b9e7dc3e7463e8b970` and matches `dist/debugora-wordpress-1.0.1.zip.sha256`. The 13 allowed files sit under one `debugora/` root. The archive includes the installed readme and GPL text and excludes dependencies, tooling, fixtures, logs, credentials and directory artwork.

| WordPress | Web PHP | Final ZIP verification |
| --- | --- | --- |
| 7.2 | 8.3.37 | Clean ZIP installation, all 13 installed hashes matched, activation and HTTP checks passed. Chromium 159.0.8154.59 and Firefox 162.0 passed the 320–1440 px viewport suite, keyboard interaction, RTL and zoom checks, filtering and sorting, cancellation races, preview and downloads. The dashboard-scoped axe checks reported zero violations. |
| 6.6.12 | 8.3.37 | Replaced active 1.0.0 from the local ZIP. All 13 installed hashes matched. The upgrade and activation cycle preserved the synthetic log bytes and modification time, configuration, 12 table names, roles and 119 persistent settings. WordPress transient and activation bookkeeping was excluded from comparison. No Debugora options or user metadata were created. |

- HTTP checks covered missing and empty logs, anonymous and subscriber denial, custom-role access and revocation, invalid and expired nonces, session isolation, masking and escaping, one-group disclosure, metadata-only download matching the preview and rejection after the sample changed.
- PHP and JavaScript syntax, strict Composer validation and platform checks, WordPress Coding Standards and whitespace validation passed. PHPUnit ran 21 tests with 119 assertions on Windows PHP 8.4.28 and 122 assertions on non-root Linux PHP 8.3.37. npm and Composer audits returned zero known advisories.
- The official Readme Validator processed the final readme and reported no errors or warnings. Its only notes were the absence of the optional donation link and upgrade notice. [Readme Validator](https://wordpress.org/plugins/developers/readme-validator/)
- Official Plugin Check 2.2.0 reported zero errors and zero warnings on the final ZIP installed on WordPress 7.2 with PHP 8.3.37. The CLI ran `wp plugin check debugora --require=./wp-content/plugins/plugin-check/cli.php` with the checker active for static and runtime checks, without exclusions. [Plugin Check](https://wordpress.org/plugins/plugin-check/)
- The original local synthetic manual-testing log retained its SHA-256 during testing. The test sites used distinct loopback-only ports and disposable databases.
- Gitleaks 8.30.1 reported zero findings in the four starting commits and the extracted 1.0.1 ZIP.

The coverage is limited to the recorded WordPress and PHP combinations. No new Safari, physical device, screen-reader, translated locale or production-host tests were run. GitHub lists successful PHP validation and CodeQL for the 1.0.0 commit, plus an earlier PHP validation startup failure. Version 1.0.1 was verified locally. Directory review, SVN and a 1.0.1 GitHub release remain maintainer actions. [PHP validation](https://github.com/bitbrighttech/debugora/actions/runs/49597312810) · [CodeQL](https://github.com/bitbrighttech/debugora/actions/runs/49621359362)
