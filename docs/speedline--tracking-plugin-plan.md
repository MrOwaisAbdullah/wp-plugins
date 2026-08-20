## SpeedLine Tracking — Plugin Spec

### Overview
A WordPress plugin that pulls shipment data from a published Google Sheet CSV on a cron schedule, caches it locally, and serves it to customers via a tracking shortcode. Staff manage all data in the sheet — WordPress is display-only.

---

### Phase 1 — Core sync + admin panel

**Goal:** Sheet → WP cache pipeline working, visible in admin.

Features:
- Register plugin, create options on activation (`sl_csv_url`, `sl_cache_duration`)
- `SpeedLine_Tracking_Sync` class — fetch CSV from configured URL, validate headers, parse into keyed array, store in transient `speedline_shipments`
- Header validation — if column order doesn't match expected schema, abort sync and preserve last good cache. Log the mismatch.
- `SpeedLine_Tracking_Cron` class — register `sl_every_30_min` interval, schedule `sl_sync_event` on activation, clear on deactivation
- `SpeedLine_Tracking_Admin` class — WP admin menu page showing: last sync time, next scheduled sync, cached shipment count, full shipments table, "Sync Now" button with nonce
- Settings sub-page: CSV URL input, cache duration (15 / 30 / 60 min), toggle for debug logging

Deliverable: activate plugin → paste CSV URL in settings → data appears in admin table within 30 min (or immediately via Sync Now).

---

### Phase 2 — Customer tracking shortcode

**Goal:** Public-facing tracking page works end to end.

Features:
- `SpeedLine_Tracking_Shortcode` class — registers `[speedline_track]`
- Enqueue `tracking.js` and `tracking.css` only on pages that use the shortcode (use `has_shortcode` check)
- `SpeedLine_Tracking_Ajax` class — `wp_ajax_nopriv_sl_track` handler, reads from transient, returns JSON. No Google call at this point.
- Basic IP-based rate limiting: max 20 lookups per IP per hour, stored in a transient `sl_rl_{hash(ip)}`
- Front end: tracking number input + button, AJAX lookup, 3-step progress indicator (registered → china → pakistan), date shown under each completed step, notes shown if present
- "Last updated" footer note on the shortcode output, pulled from `sl_last_sync` option

Deliverable: paste `[speedline_track]` on any page → customer can look up their shipment.

---

### Phase 3 — Sheet-side guards (Apps Script)

**Goal:** The Google Sheet can't be accidentally broken by staff.

This phase is documented in the plugin's `readme.md` as a companion setup — it's not PHP, but it's part of the system.

Features:
- `onEdit` trigger: lock header row edits, prevent tracking_no changes on existing rows, block duplicate tracking numbers, validate status values (`pending` / `china` / `pakistan`)
- Daily integrity check function: emails admin if headers drift, duplicates exist, or invalid statuses found
- Status column dropdown validation (Data → Validation in Sheets)
- Protected ranges on header row and tracking_no column

Deliverable: sheet is self-defending. Sync layer can trust the data it receives.

---

### Phase 4 — Hardening + UX polish

**Goal:** Production-ready.

Features:
- Admin: sync health indicator (green/amber/red based on last sync age), sync failure counter in options, email alert to admin email if 3 consecutive syncs fail
- Admin: bulk CSV export of cached data (in case sheet is ever unavailable and you need a snapshot)
- Front end: loading state on the Track button, error state if AJAX fails (with "try again" message), mobile-responsive layout
- Accessibility: proper label on the input, keyboard-submittable (Enter key), ARIA live region on the result div
- WP debug mode aware: extra logging when `WP_DEBUG` is true, suppressed in production
- Clean uninstall: `register_uninstall_hook` removes all options, transients, and cron events

---

### Sheet schema (frozen, never changes)

| Column | Key | Values |
|---|---|---|
| A | `s_no` | Internal reference, e.g. `SM1001` |
| B | `inbound_date` | Date string, e.g. `04 Aug 2026` |
| C | `client_name` | Free text |
| D | `china_tracking` | Unique, e.g. `DPK212654261638` |
| E | `status` | `pending` / `china` / `pakistan` |
| F | `vendors` | Vendor name |

This schema reflects the client's actual Google Sheet structure. The plugin has been updated to use `china_tracking` as the customer-facing tracking number key, `inbound_date` for the China warehouse arrival date, and the `status` column controls the 3-step progress indicator (`pending` → `china` → `pakistan`).