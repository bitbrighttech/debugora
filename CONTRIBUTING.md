# Contributing

Read the [development guide](docs/development.md) and [security policy](SECURITY.md). Discuss a focused change before introducing dependencies or changing package boundaries. Keep development tools out of runtime code. Use synthetic examples and add regression coverage. Include a description, steps to reproduce, tested versions, validation results and relevant documentation in pull requests. Keep reports and screenshots free of private data. Contributions use GPL-2.0-or-later.

Review the [privacy boundary](PRIVACY.md) and [threat model](docs/threat-model.md) before changing display, file access or export behavior. Check the actual HTML and DOM as well as visible text. For prompt changes, verify both instruction profiles, server allowlists, response cancellation and exact copy behavior. Never send fixtures to an AI provider for validation. Keep canaries fictional and generated logs, dependency directories, reports and browser traces out of Git. Review lockfile sources, CI pins and distribution contents before checkpointing.

Use a focused branch and an imperative commit subject that identifies the change. Start with `npm run validate`, then run relevant HTTP and browser checks on a disposable site. Document the checks you ran, their versions and any gaps. Leave stable tags for the reviewed integration commit on main after maintainer authorization. Stable releases follow the [release checklist](docs/release-checklist.md).

Keep new integrations self-contained under `packages/` with their own dependencies, tests and distribution when the roadmap authorizes them. Root scripts coordinate development. [Architecture](docs/architecture.md)
