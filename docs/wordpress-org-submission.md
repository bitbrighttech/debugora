# Debugora WordPress.org submission guide

Continue the existing review of the original 1.0.1 submission. Keep all correspondence in that thread. For a separately authorized update, use `dist/debugora-wordpress-1.2.0.zip` and verify it against `dist/debugora-wordpress-1.2.0.zip.sha256`. See the [validation record](phase-6e.md). The ZIP contains the `debugora/` plugin directory. Keep the separate `wordpress-org-assets/` directory for the listing. The maintainer must confirm that the supplied banners and icons, including any third-party elements, can be distributed under GPL-compatible terms before publishing them.

## Draft response for the existing review

Thank you for reviewing Debugora. Version 1.2.0 adds a troubleshooting workflow that works on a fresh single site with debugging disabled and no log. In Tools → Debugora, choose a symptom such as an upload problem. The scan can show how the file and total request limits relate, suggest a smaller test file and explain what to verify with the host. Keep the tab open, scan again after a change and compare the observations before retrying the upload.

The comparison lasts up to 30 minutes. REST and loopback verification stays in Site Health. For selected findings, an administrator can generate and edit a prompt locally. No AI service is contacted. Existing log review remains optional.

Md Sarwar · BitBright Technologies · WordPress.org account bitbright

## Update the pending review

1. Sign in to WordPress.org as [bitbright](https://profiles.wordpress.org/bitbright/) using a current account email and [two-factor authentication](https://make.wordpress.org/meta/handbook/tutorials-guides/configuring-two-factor-authentication/). WordPress.org requires 2FA for owners and committers. Use the account settings to create a separate SVN password for later commits. [Submission checks and account requirements](https://make.wordpress.org/plugins/2024/10/01/plugin-check-and-2fa-now-mandatory-for-new-plugin-submissions/)
2. Follow the review team’s instructions on [Add your Plugin](https://wordpress.org/plugins/developers/add/) to replace the ZIP only when requested and authorized. Describe the symptom-led scan, guided verification, temporary comparisons and optional local prompts. The display name is **Debugora**. Confirm the proposed slug is `debugora` before approval. WordPress.org assigns the slug based on the plugin name and may change it to resolve conflicts. If assigned another slug, raise it before approval so the folder, text domain and upgrade path can be reconciled. [Plugin Developer FAQ](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/)
3. Monitor the submitting account’s inbox and spam folder. Reply to the review email in the existing thread. For each finding, describe the fix and provide the revised ZIP through the submission page as directed by the review team. Use synthetic data and keep logs and credentials private. Wait for approval and the SVN repository details. [Submission and review instructions](https://wordpress.org/plugins/developers/add/)

## Publish after approval and maintainer authorization

1. Check out the SVN URL in the approval email. Copy the contents of the verified ZIP’s `debugora/` directory directly into `trunk/` so `trunk/debugora.php`, `trunk/readme.txt` and `trunk/LICENSE` sit at its root. Use the ZIP only for review and manual installation.
2. After confirming rights and reviewing embedded metadata, put the four cleared branding PNGs and `screenshot-1.png` through `screenshot-5.png` in the checkout’s top-level `assets/` folder, alongside `trunk/` and `tags/`. Use `image/png` for the SVN MIME type and keep the numbered screenshots in readme order. [Directory artwork instructions](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/)
3. Verify the plugin header version, runtime version and `Stable tag: 1.2.0` in `trunk/readme.txt`. Use `svn copy trunk tags/1.2.0` to create the release snapshot. Review `svn status` and `svn diff` before committing. Complete any release confirmation in the WordPress.org dashboard, then verify the published listing and generated installation ZIP. [Subversion handbook](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/) · [Release confirmations](https://developer.wordpress.org/plugins/wordpress-org/release-confirmation-emails/)
4. After reviewing the final integration on main and obtaining authorization, use the future `wordpress-v1.2.0` tag as the source of the GitHub ZIP and checksum. Keep GitHub and WordPress.org version metadata, runtime files and notes aligned. Compare extracted runtime files because the directory generates its own ZIP. Publish the GitHub release only with separate maintainer authorization.
