# WordPress 1.2.1 release checklist

- Check the [branding validation record](wordpress-1.2.1.md), 24-file ZIP and matching checksum. Preserve the 1.2.0 release.
- Check the installed header, Tools submenu and first directory screenshot. Verify artwork rights before publication.
- Obtain separate authorization for any push, integration, tag, publication or directory submission.

## WordPress 1.2.0 release checklist (historical)

- Review the [audit](phase-6e.md), [draft notes](wordpress-1.2.0.md), [directory submission steps](wordpress-org-submission.md) and remaining manual checks.
- Compare the candidate ZIP with its adjacent SHA-256 file. Reproduce it from the approved source and repeat affected tests if the bytes change.
- Obtain authorization before pushing, merging, tagging or publishing. Confirm actual GitHub Actions results for the proposed integration and review the final diff against main.
- Keep the 21-file installable archive separate from directory artwork. Confirm rights and metadata for any branding before publishing. Use the existing review thread and account.

## WordPress 1.1.0 release checklist (historical)

- Review the [local evidence](phase-5c.md), [release notes](wordpress-1.1.0.md), manual checks and known limitations.
- Before publication, review the final integration commit on main and its actual remote CI results. Require separate authorization for merging, pushing, tagging and publishing. The feature checkpoint has no stable tag.
- Rebuild from the approved commit. Compare the 15 runtime files, license, checksums and versions with the verified candidate. Repeat affected tests if any files change. Preserve previous releases.
- Publish the verified ZIP and checksum together only when authorized. Follow the [directory guide](wordpress-org-submission.md) for the pending submission. Confirm artwork rights separately.

## Phase 4 release checklist (historical)

The [local validation record](phase-4a.md) and [release notes](wordpress-1.0.0.md) cover WordPress 1.0.0. The maintainer must separately authorize private push and remote validation in Phase 4B and public publication in Phase 4C.

- [x] Review the final source, licenses and dependency locks. Repeat privacy, access-control, masking, stale-action and hostile-input regression checks.
- [x] Review local reachable Git history and the candidate ZIP for secrets, private logs, customer data and development credentials.
- [x] Verify README, tested compatibility claims, package docs, changelog, plugin header and stable metadata for 1.0.0.
- [x] Build the final ZIP twice, inspect its allowlist, independently install it, test the upgrade, run Plugin Check and verify the release SHA-256.
- [ ] With authorization, push to the private GitHub repository and check actual GitHub Actions runs on the release commit.
- [ ] Review branch and release permissions, repository and account security settings, and secret protections available for the repository. Confirm private vulnerability reporting availability and document a real private route before making the repository public. Validate or enable GitHub private vulnerability reporting when available.
- [ ] With authorization, transition repository visibility, create the 1.0.0 GitHub release and publish the verified ZIP and checksum.
- [ ] Assign post-release responsibility to the maintainer for issue triage, private reports, compatibility checks, security fixes and release notes.
- [ ] Review WordPress.org directory requirements, naming, readme, licensing and support readiness before a separately authorized submission.

## WordPress.org directory preparation

Use the [submission guide](wordpress-org-submission.md) for the 1.0.1 ZIP, contributor account, review correspondence and post-approval SVN layout. See the [Phase 4D verification record](phase-4d.md) for local results and outstanding items. Confirm GPL-compatible artwork rights and the assigned slug before their respective publication steps. Directory review and GitHub release publication require separate maintainer authorization.
