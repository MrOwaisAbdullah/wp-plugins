# WP Plugins

Monorepo for custom WordPress plugins. Each plugin lives under `plugins/<plugin-name>/`.

## Plugins

| Plugin | Status | Spec |
|---|---|---|
| [speedline-tracking](plugins/speedline-tracking/readme.md) | In development | [`docs/speedline--tracking-plugin-plan.md`](docs/speedline--tracking-plugin-plan.md) |
| [octively-chat-widget](plugins/octively-chat-widget/readme.md) | In development, unverified in Local | [`docs/octively-oauth-connect-plugin-tasks.md`](docs/octively-oauth-connect-plugin-tasks.md), [`docs/octively-chat-widget-distribution-plan.md`](docs/octively-chat-widget-distribution-plan.md) |

## Downloading a plugin

Each plugin is released independently as a ready-to-install zip — via this
repo's [Releases page](../../releases), not the repo's own "Code → Download
ZIP" button (that downloads the *entire* monorepo, every plugin included,
which isn't installable as-is in wp-admin).

1. Go to [Releases](../../releases).
2. Find the release tagged `<plugin-slug>-v<version>` (e.g.
   `speedline-tracking-v0.1.0`) for the plugin you want.
3. Download the attached `<plugin-slug>-<version>.zip`.
4. In wp-admin: **Plugins → Add New → Upload Plugin**, select the zip, install and activate.

Each release zip contains only that one plugin's own files (no dev/test
files, no other plugins) — see `scripts/build-plugin-zip.sh` for exactly
what's included, and `.github/workflows/release-plugin-zip.yml` for how a
release gets built automatically when a matching tag is pushed.

### Building a plugin zip locally

```bash
./scripts/build-plugin-zip.sh speedline-tracking
# → dist/speedline-tracking-0.1.0.zip
```

## Local development

Testing is done via Local by Flywheel. Local site roots go under `local-sites/`
(git-ignored) — symlink or copy a plugin's directory into the site's
`wp-content/plugins/` folder to test changes live.
