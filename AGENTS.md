# Working on Debugora

- Build lightweight, local-first diagnostics for BitBright Technologies. Implement only the phase the maintainer requests. Read the roadmap, architecture, development guide and security policy first.
- Keep independent packages in this repository. Put WordPress code, Composer dependencies and tests under packages/wordpress. Root scripts coordinate tooling. Do not add speculative packages, shared frameworks or production dependencies.
- Use PHP 8.3-compatible code, WordPress Coding Standards, typed small components, translated UI, context-specific escaping and minimal scoped assets.
- Keep analysis read-only, single-site, administrator-only and bounded. Treat logs as hostile and private. Never follow custom paths, execute log content, transmit data, persist analysis or include free text in exports. Verify capabilities and nonces.
- Inspect the workspace first. Preserve user changes, global configuration and unrelated Docker resources. Use synthetic fixtures only. Never commit local data or secrets.
- Add regression tests, run validation, exercise the isolated site and inspect and install the ZIP. Record actual outcomes, untested combinations and blockers. Update docs and changelog for behavior or boundary changes.
- Treat dashboard sort and filter changes as presentation only. Preserve original sample indices for protected actions and report construction. Use the browser suite to verify that cancelled disclosures cannot return to the page.
- Future Codex tasks must confirm scope from the request, review the diff and report remaining risks. Only checkpoint when requested and all required checks pass. Use a local package-specific tag such as wordpress-v0.1.0. Never push, publish, change visibility or advance phases without explicit instructions.
