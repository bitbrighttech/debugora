# Phase 4 release checklist

The maintainer must explicitly authorize Phase 4 and each remote publication step. The Phase 3 candidate is WordPress 0.3.0. The first stable target is WordPress 1.0.0.

- [ ] Review the final source, licenses and dependency locks. Repeat privacy, access-control, masking, stale-action and hostile-input regression checks.
- [ ] Review all reachable Git history and the candidate ZIP for secrets, private logs, customer data and development credentials. Resolve any findings before sharing.
- [ ] Verify README, tested compatibility claims, package docs, changelog, plugin header and stable metadata for 1.0.0.
- [ ] Build the final ZIP, inspect its allowlist, independently install it, run Plugin Check and verify the release SHA-256.
- [ ] With authorization, push to the private GitHub repository and check actual GitHub Actions runs on the release commit.
- [ ] Review branch and release permissions, repository and account security settings, and secret protections available for the repository. Confirm private vulnerability reporting availability and document a real private route before making the repository public. Validate or enable GitHub private vulnerability reporting when available.
- [ ] With authorization, transition repository visibility, create the 1.0.0 GitHub release and publish the verified ZIP and checksum.
- [ ] Assign post-release responsibility to the maintainer for issue triage, private reports, compatibility checks, security fixes and release notes.
- [ ] Review WordPress.org directory requirements, naming, readme, licensing and support readiness before a separately authorized submission.
