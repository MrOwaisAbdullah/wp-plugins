# Octively – AI Chatbot, Live Chat & Lead Capture

Author: Owais Abdullah

WordPress plugin companion to [Octively](https://octively.com), a white-label AI
chatbot builder for freelancers and agencies. Closes the "manual script paste
required" gap tracked in the main app's competitive analysis
(`docs/octively-usp-competitive-analysis.md`) by giving WordPress users a
proper settings screen instead of needing a header/footer plugin or theme
editing to install the widget.

One setting: the embed key from the dashboard's Bot → Settings → Embed
Script panel. Everything else about the widget's appearance and behavior is
fetched live from the Octively dashboard at run time (see
`embed/src/embed.js` in the main app repo — it reads only the `data-key`
attribute the script tag carries, then pulls the rest from
`/api/v1/widget-config`), so there is deliberately nothing else to configure
here.

## Brand assets

`assets/icon.svg` (+ rasterized `icon-128x128.png` / `icon-256x256.png`, per
WP.org's plugin-icon convention) reproduces Octively's own compass-burst
mark exactly as it appears in the main app repo's `public/favicon.svg` — 8
blades radiating from a hub, alternating full/55% opacity, Sky-Teal
(`#0EA5E9`) on transparent. The wp-admin menu icon (`class-admin.php`'s
`menu_icon()`) is a simplified single-color variant: same 8 blades and hub,
opacity flattened to solid fill since the alternating-opacity detail doesn't
survive at the ~20px this renders at, in the neutral grey (`#a7aaad`)
WP's own dashicons use so it reads correctly against every wp-admin color
scheme.

## Status

v0.1.0 (2026-08-19): settings page (embed key field, active/inactive status
card, troubleshooting list adapted from `docs/embed-installation.md`),
front-end script injection via `wp_enqueue_script()` +
the `wp_script_attributes` filter (not a hardcoded `<script>` tag), format
validation on the embed key (`pk_` prefix — there is no public endpoint to
verify a specific key against, so this is a format check only, not a live
lookup), and an activation-redirect to Settings on first install.

v0.2.0 (2026-08-19): optional OAuth-style Connect flow per
[ADR-0005](../../../Owflex%20Chatbot%20Saas/history/adr/0005-wordpress-plugin-oauth-connect-flow.md)
in the main app repo — `includes/class-oauth.php` (Connect button, the
`octively/v1/oauth/callback` REST route, server-to-server token exchange,
Disconnect), `includes/class-status.php` (status fetch with a 60s transient
cache, the toggle-active admin-post handler), and `class-admin.php`'s new
"Bot Status & Control" section (Connect / Connected two-step wizard). Uses a
second credential (`octively_status_token`), separate from the public embed
key, scoped to read-status + toggle-active only for one bot — never rendered
in page HTML, held only by WP's PHP backend. Backend counterpart (migration,
`lib/oauth/wordpress.ts`, the authorize consent page, and the three new
`/api/v1/oauth/*` + `/api/v1/wp-plugin/status` routes) lives in the main app
repo, same commit-adjacent work. See task list:
`docs/octively-oauth-connect-plugin-tasks.md`.

**Unverified in Local** — this WSL environment has no PHP runtime; needs a
manual pass in the `speedline` Local site (junctioned) against a real
Octively deployment before treating either version as confirmed working
end-to-end. Also not yet done: a `wp-security-review` pass on the new OAuth
code specifically (nonce/capability checks are in place per this repo's own
conventions, but a dedicated pass hasn't run), the Connected Sites dashboard
UI (backend query helper exists, UI deferred — ADR-0005 task 1.10), and a
full `wp-plugin-review` pass — see `plugins/speedline-tracking`'s own review
report for the shape that takes.
