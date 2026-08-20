# SpeedLine Tracking

WordPress plugin that syncs shipment data from a published Google Sheet CSV on a
cron schedule, caches it locally, and serves it to customers via a `[speedline_track]`
shortcode. Staff manage all data in the sheet — WordPress is display-only.

Full phased spec: [`docs/speedline--tracking-plugin-plan.md`](../../docs/speedline--tracking-plugin-plan.md).

Full plugin review (security/WPCS/repo-guidelines/tests/accessibility,
2026-08-14 — no security findings; every other flagged item fixed same-day,
see the report's "Fixes Applied" section for exact outcomes; the WP.org
username placeholder in `readme.txt` is now resolved — `Contributors:
mrowaisabdullah`, the real account (pending approval as of 2026-08-19) —
and `Plugin URI`/`Author URI` remain left out of the plugin header rather
than fabricated):
[`docs/speedline-tracking-review-report.md`](../../docs/speedline-tracking-review-report.md).
PHPUnit starting points for the plugin's pure-logic functions are at
[`tests/`](tests/) (`test-sanitization-sample.php`,
`test-ajax-normalization-sample.php`) — runnable via `phpunit.xml.dist` once
a WP PHPUnit test environment exists; unverified in this repo since this
WSL environment has no PHP runtime at all.

## Brand assets

`assets/icon.svg` (+ rasterized `icon-128x128.png` / `icon-256x256.png`, per WP.org's plugin-icon
convention) is the full-colour mark: a tilted pin with a checkmark cut out of its head — location +
"status confirmed," which is what the plugin actually does — trailed by three tapered speed lines
that mirror the pin's own silhouette. Palette is fixed: `#0F172A` (background), `#FFA11E` (pin +
trail), white/negative-space (checkmark). The wp-admin menu icon (`class-admin.php`'s `menu_icon()`)
is a separate, simplified single-colour variant of just the pin+checkmark (no trail — too fine-
grained a detail to survive 20px) — a true SVG-mask cutout rather than a colour-matched knockout, so
it reads correctly on every wp-admin colour scheme, not just the default dark sidebar.

## Status

All four phases of the plan are implemented.

- Phase 1 (core sync + admin panel) — verified working in Local.
- Phase 2 (customer tracking shortcode) — verified working in Local.
- Phase 3 (sheet-side Apps Script guards) — run against the live sheet and
  verified: header lock, tracking-number-change guard, duplicate blocking,
  status dropdown, and the daily integrity check are all confirmed working.
- Phase 4 (hardening + UX polish) — implemented and largely verified in
  Local: sync health indicator, bulk CSV export, front-end loading/error/
  retry states, mobile-responsive layout, ARIA live region on the tracking
  result, admin shipments table search + sort. The consecutive-failure
  counter itself is verified (5 forced 404s via a broken `sl_csv_url`
  correctly incremented the counter each time); the admin email alert fires
  correctly at exactly 3 failures (`record_failure()` calls `wp_mail()` once,
  not on every failure past 3), but `wp_mail()` reliably returns `false` on
  Local by Flywheel because Local has no real mail transport configured by
  default — a known Local limitation, not a plugin bug. `record_failure()`
  now logs `wp_mail()`'s actual return value (gated on `sl_debug_logging`,
  same as the rest of the plugin's logging) so this is confirmable from the
  log rather than guessed at. To actually see the alert email in Local,
  open the site's **Utilities → Mailhog** tab in the Local app (catches
  outgoing mail without a real mail transport); on a real host, a working
  `wp_mail()` will deliver it normally. Still unverified: `WP_DEBUG`-gated
  verbose logging and the `uninstall.php` cleanup path.

## Google Sheet setup (Phase 3, companion to this plugin)

The source Google Sheet can be accidentally broken by anyone with edit
access — a renamed header, a duplicate tracking number, a typo'd status —
and this plugin's sync layer has no way to fix bad data, only to detect it
and refuse to sync (see `class-sync.php`'s header-mismatch handling). These
guards live *in the sheet itself* so bad data mostly can't get entered in
the first place, rather than relying on the plugin to catch it after the
fact.

**What it does:**

- **Header row locked.** Nobody but the sheet owner can edit row 1.
- **China Tracking numbers can't be changed once set.** Editing an existing
  `china_tracking` cell reverts the edit — the row has to be deleted and
  re-added instead. Adding a *new* row with a new tracking number still
  works normally.
- **Duplicate tracking numbers are blocked** at entry time, matched the
  same way the plugin's own front-end lookup matches them — ignoring case,
  spaces, and hyphens, so `DPK212654261638` and `dpk 2126 5426 1638` are
  correctly treated as the same number.
- **Status is a dropdown**, restricted to `pending` / `china` / `pakistan`
  — typing anything else is rejected.
- **A daily email** to the admin address if the header has drifted, a
  duplicate slipped through some other way (a paste, an API edit), or an
  invalid status is found — silent on a clean day.

**Setup** (one-time, done directly in the Google Sheet, not in WordPress):

1. Open the sheet → **Extensions → Apps Script**.
2. Delete any starter code in the editor, paste in the full contents of
   [`apps-script/sheet-guards.gs`](apps-script/sheet-guards.gs) from this
   plugin.
3. Near the top of the pasted script, change `ADMIN_EMAIL` from the
   placeholder to a real address.
4. Save the project (any name is fine).
5. Run each of these once, via the function picker at the top of the
   editor → **Run**: `setupProtectedRanges()`, then `setupStatusDropdown()`,
   then `createDailyIntegrityTrigger()`. The first run will prompt you to
   authorize the script against your Google account — approve it; without
   that, none of this can edit the sheet or send mail on your behalf.
   **Don't run `onEdit` or `dailyIntegrityCheck` from this picker** — those
   two aren't setup functions, they're meant to fire automatically (on a
   real edit, and on the daily schedule, respectively). Manually running
   `onEdit` this way calls it with no event data and throws a `TypeError:
   Cannot read properties of undefined (reading 'range')` — harmless, but
   it's not a real test of anything; it just means you clicked Run on the
   wrong function.

After that one-time setup, the header lock / china-tracking-number guard / status
dropdown are all live immediately, and the daily check runs on its own
schedule — nothing further to do from either the sheet or WordPress side.
To actually verify `onEdit` works, go to the spreadsheet itself (not the
script editor) and try editing row 1 or an existing `china_tracking` — that's
a real edit event, which is what triggers it correctly.

Re-running any of the three setup functions later (e.g. after adding many
new rows and wanting the tracking-number protection's row headroom
extended) is safe — each one is idempotent.
