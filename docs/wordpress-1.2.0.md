# Debugora for WordPress 1.2.0

## GitHub release draft

**One-Click Website Diagnostics** helps you investigate a problem even when debugging is off and there is no log. Open **Tools → Debugora**, choose one of six symptoms or select **Scan My Website**.

- Review what WordPress and PHP report, which limits might matter, what to try and when to ask your host. REST API and loopback checks point you to Site Health.
- Keep the page open, make a change separately and compare the next scan with your baseline. The baseline expires after 30 minutes or when you leave or reload the page. Retry the original task to confirm the outcome.
- Generate an editable prompt for an eligible finding. Five local templates are available. No AI service or account is required. Review the text before sharing it.
- Continue using the optional log viewer, masked groups, log prompts and metadata-only reports. A new finding closes any open log prompt or disclosure.

### Install or upgrade

Use a single site with WordPress 6.6 or later and PHP 8.3 or later. Back up before upgrading. Check the SHA-256 of `debugora-wordpress-1.2.0.zip` against the matching `.zip.sha256` file. In **Plugins → Add New Plugin → Upload Plugin**, select the installation ZIP. Install and activate or choose **Replace current with uploaded**. Verify 1.2.0 under **Tools → Debugora** and run a scan.

There is no settings migration or saved diagnostic history. To return to 1.1.0, verify the previous installation ZIP, replace the plugin and confirm log review still works. Keep logs private. Masking has limits, and other tools may retain what you paste.

Maintained by Md Sarwar, BitBright Technologies.

## Local release record

[Phase 6E audit and archive digest](phase-6e.md) · [Directory review draft](wordpress-org-submission.md) · [Privacy](../PRIVACY.md)
