# Debugora for WordPress 1.2.1

This branding patch replaces the chart beside Debugora with the supplied 36 px full-color mark. The monochrome mark follows the link color under Tools, including the flyout when the sidebar is collapsed. The Tools parent keeps its WordPress icon. Both marks are decorative and the text labels remain intact.

The two transparent SVGs retain the original paths and square 512-unit viewBox. The header uses navy `#183247` and teal `#2dd4bf`. The white menu artwork supplies the mask. Runtime copies omit Adobe metadata, the provenance URL and the unpainted rectangle. Neither includes scripts, external resources or raster content. Only [directory screenshot 1](../wordpress-org-assets/screenshot-1.png) contains the changed header.

## Local validation

- Two builds of `debugora-wordpress-1.2.1.zip` produced 66,843 bytes and SHA-256 `d4e4e871f27894a98ca3c83f0b8ed6cb7313b86e9a53d1f3f32c6ebf517533f1`. All 24 files matched the source and the installed package. The ZIP excludes listing assets and development files.
- Upgraded 1.2.0 on the isolated WordPress 7.2 site with PHP 8.4.28. Activation, synthetic log review, protected actions, scans, comparisons, guided troubleshooting and prompt tests passed. No migration is required.
- PHP and JavaScript syntax, Composer checks, PHPUnit (45 tests and 1,368 assertions) and WordPress Coding Standards passed.
- Chrome 159 and Firefox 162 passed the browser suite at 320–1440 CSS pixels, including keyboard, RTL, zoom, cancellation and dashboard-scoped axe-core 4.10.3 checks. The desktop first-run capture matched 1.2.0 below the header.
- Inspected desktop and mobile captures and the normal, hover, active and collapsed Tools menu. The mask matched the link color in the default admin scheme. The collapsed flyout was verified at the automatic 900 px viewport breakpoint.
- Official Plugin Check 2.2.0 completed all 36 registered checks with the runtime bootstrap and low-severity findings enabled. The five runtime checks also passed separately. Neither run reported errors or warnings.

The minimum requirements remain WordPress 6.6 and PHP 8.3 on a single site. This patch did not repeat the full 1.2.0 compatibility matrix, physical-device or screen-reader testing. No remote CI or publication was performed.
