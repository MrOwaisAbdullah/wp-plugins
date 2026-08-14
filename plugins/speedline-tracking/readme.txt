=== SpeedLine Tracking ===
Contributors: your-wporg-username
Tags: shipment-tracking, google-sheets, tracking, logistics, csv
Requires at least: 6.0
Tested up to: 7.0
Stable tag: 0.1.0
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Syncs shipment data from a published Google Sheet CSV and serves it to customers via a tracking shortcode.

== Description ==

SpeedLine Tracking syncs shipment data from a published Google Sheet CSV on a cron schedule, caches it locally, and serves it to customers via a `[speedline_track]` shortcode. Staff manage all shipment data directly in the Google Sheet — WordPress is display-only.

Features:

* Automatic sync from a published Google Sheet CSV, on a configurable interval
* A `[speedline_track]` shortcode with a tracking-number lookup form, a 3-step progress indicator (Registered → China → Pakistan), and theme-aware styling with optional color/radius/button-width overrides
* An admin dashboard showing sync health, cached shipment count, and a searchable/sortable shipments table
* Per-IP rate limiting on the public lookup endpoint
* A sync-health indicator and an email alert after repeated sync failures
* Bulk CSV export of the currently cached data
* Optional Google Apps Script guards (included) that lock the sheet's header row, block edits to existing tracking numbers, reject duplicate tracking numbers, and restrict the status column to a dropdown

This plugin is developed and used privately for one organization's own shipment-tracking workflow; it is not currently distributed via the WordPress.org plugin directory.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/speedline-tracking/`, or install the plugin through the WordPress admin's Plugins screen.
2. Activate the plugin through the "Plugins" screen in WordPress.
3. Go to SpeedLine Tracking → Settings and enter your published Google Sheet CSV URL.
4. Go to SpeedLine Tracking → Help for the full setup guide, including how to publish a Google Sheet as CSV and the optional Apps Script guards.
5. Add the `[speedline_track]` shortcode to any page or post to let customers look up their shipment.

== Frequently Asked Questions ==

= Where does the shipment data come from? =

A Google Sheet you publish to the web as CSV. The plugin fetches it on a schedule (WP-Cron, every 30 minutes) and caches it locally — the public tracking form never contacts Google directly.

= What columns does the sheet need? =

Exactly: `tracking_no, customer_name, status, china_date, pak_date, notes`, in that order, in row 1. The `status` column must be one of `pending`, `china`, or `pakistan`. Full setup instructions are on the plugin's Help page.

= Can I customize the tracking widget's appearance? =

Yes — by default it inherits your active theme's colors, corner radius, and button sizing. Optional overrides for accent color, border radius, and button width are available under Settings.

= What happens if the Google Sheet has bad data? =

If the header row doesn't match the expected schema, or a sync produces zero rows, the sync is aborted and the last successfully-synced data is kept — nothing is overwritten with bad or empty data.

== Screenshots ==

1. Admin dashboard showing sync health, the shipments table, and Sync Now / Export CSV actions.
2. The `[speedline_track]` front-end shortcode with the 3-step progress indicator.

== Changelog ==

= 0.1.0 =
* Initial release: core sync + admin panel, customer tracking shortcode, Google Apps Script sheet guards, hardening (health indicator, failure alerts, CSV export, rate limiting, accessibility improvements).

== Upgrade Notice ==

= 0.1.0 =
Initial release.
