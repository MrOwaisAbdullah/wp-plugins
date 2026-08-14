# WordPress Plugin Review Report

**Plugin:** SpeedLine Tracking
**Version:** 0.1.0
**Author:** Owais Abdullah
**Reviewed:** 2026-08-14
**Review Tool Versions:** None — see "Automated Analysis" note below
**Overall Score:** 68/100 at time of review — see "Fixes Applied" below for current state
**Verdict:** 🟡 Needs Work at time of review — see "Fixes Applied" below

## Fixes Applied (2026-08-14, same day)

Every Medium and Low priority item below was addressed:

| Finding | Outcome |
|---|---|
| Sortable shipment-table headers keyboard-inaccessible (§5.2) | **Fixed** — `tabindex="0"`, `role="button"`, `aria-sort`, and an Enter/Space keydown handler added (`class-admin.php` + `admin-shipments.js`); a `:focus-visible` ring added to `admin-shipments.css`. |
| Inline `style=""` attributes across `class-admin.php` (§2.2) | **Fixed** — extracted into a new `assets/admin-common.css`, enqueued on all three of the plugin's admin screens (Shipments/Settings/Help), which required capturing hook suffixes for Settings and Help the same way Shipments already was. The one remaining inline `style=""` (the health badge's runtime-computed color dot) was intentionally kept — see §1.2, still correctly justified. |
| Zero automated test coverage (§4) | **Partially fixed** — a second sample suite added (`tests/test-ajax-normalization-sample.php`, covering the hyphen/space/case-insensitive tracking-number matching), `normalize_tracking_no()` promoted from `private` to `public static` so it's testable without reflection, plus `tests/bootstrap.php` and `phpunit.xml.dist` so the suite is actually runnable once a WP test environment exists. **Not fully closed**: this environment has no PHP runtime at all, so none of this — old or new — has actually been executed. Treat as "should work, unverified" until run somewhere with PHP + a WP test install. |
| Plugin header missing `License`/`License URI`/`Requires at least` (§3.1, Low #1) | **Fixed** — added `License: GPL-2.0-or-later`, `License URI`, and `Requires at least: 6.0` to `speedline-tracking.php`. **Not fixed**: `Plugin URI`/`Author URI` — left out rather than fabricated, since no real URLs were available. |
| No `LICENSE` file (§3.3) | **Fixed** — `LICENSE.txt` added, fetched verbatim from gnu.org rather than reproduced from memory. |
| No `readme.txt` (§3.2, Low #2) | **Fixed** — added in WordPress.org format. **One placeholder left deliberately**: `Contributors: your-wporg-username` — a real WP.org username wasn't available to fill in; fabricating one would be worse than a visible placeholder. |
| Admin table search results not announced to screen readers (§5.4, Low #3) | **Fixed** — a `role="status" aria-live="polite"` region added next to the search input, updated by `admin-shipments.js` on every filter. |

None of these fixes touched the Security section — it had no findings to fix.

> **Environment note — automated analysis was not run.** This WSL environment
> has no PHP runtime installed (`php -v` → command not found) and no
> passwordless `sudo` to install one, so PHPCS/WPCS, PHPStan, and PHPUnit
> could not be run per the skill's Phase 0/2. Every finding below is from a
> full manual read of all 7 PHP files, both JS files, both CSS files, and
> `uninstall.php` — line-by-line, not sampled. This means indentation/spacing-
> only WPCS violations (the kind a linter catches but a human reading for
> logic tends to skim past) may exist undetected; everything else (security,
> architecture, escaping, i18n, prefixing) was checked directly against the
> WPCS/security-review checklists.

---

## Executive Summary

This plugin's security posture is excellent — genuinely one of the cleaner
manual reviews to write up. Every AJAX handler and admin-post action has the
correct nonce + capability + sanitization triad, every dynamic output is
escaped at the point of echo (not at storage), the one raw SQL query
(`uninstall.php`'s bulk transient cleanup) is properly prepared and
explicitly justified as the one case with no core API alternative, and the
front-end JS renders everything via `textContent`/DOM APIs — zero
`innerHTML`/`eval()` anywhere. No CRITICAL or HIGH security findings.

The gaps are elsewhere: **zero automated test coverage** (no `tests/`
directory, no `phpunit.xml`), **WordPress.org repository-readiness gaps**
(no `readme.txt`, incomplete plugin headers, no `LICENSE` file), a **real
keyboard-accessibility gap** on the admin shipments table's sortable column
headers, and a **handful of inline `style=""` attributes** in admin-rendered
HTML where the repo's own convention elsewhere is to enqueue stylesheets.

Context worth weighing against the score: per this repo's `CLAUDE.md`, this
plugin is private and local-only, not slated for WordPress.org submission.
The Repository Guidelines category — which scores this plugin against .org
submission requirements — is the single biggest drag on the overall number,
and most of its findings are moot unless that changes. Security,
architecture, and the plugin's actual runtime behavior are what matter for
its real use case, and those are strong.

**Estimated effort to address everything below:** Security has nothing to
fix. The accessibility keyboard-sort gap is a ~30-minute fix (fix provided
below). The inline-style cleanup is ~1 hour. A first PHPUnit suite covering
the pure sanitization callbacks (sample provided) is ~1-2 hours to stand up
properly with a WP test bootstrap. The repo-guideline items are only worth
doing if/when public distribution becomes a real possibility.

### Score Breakdown

| Category | Score | Status | Issues Found |
|----------|-------|--------|--------------|
| Security | 25/25 | ✅ | 0 critical, 0 high, 0 medium (1 info-level note) |
| Coding Standards | 21/25 | 🟢 | 0 errors, 1 medium (inline styles), automated linting not run |
| Repository Guidelines | 10/20 | 🟡 | 5 issues — mostly moot for a private plugin (see context above) |
| Unit Tests | 2/15 | 🔴 | No tests exist; sample suite provided below |
| Accessibility | 10/15 | 🟡 | 1 real gap (keyboard sort), 1 unverifiable-statically item (theme-inherited contrast) |

---

## 1. Security Review (25/25)

### 1.1 Input Sanitization
**Status:** ✅

Every superglobal access found is sanitized before use:
- `class-ajax.php:51` — `sanitize_text_field( wp_unslash( $_POST['tracking_no'] ) )`, correct unslash-then-sanitize order.
- `class-ajax.php:119` — `$_SERVER['REMOTE_ADDR']` sanitized the same way before hashing into the rate-limit key.
- `class-admin.php:644` — `$_GET['synced']` is read raw via `isset()` only to toggle a display-only success notice (no data written, no action taken from it) — correctly annotated `// phpcs:ignore WordPress.Security.NonceVerification.Recommended` with the reasoning inline. Not a finding; this is the documented "display-only flag" exception the checklist itself allows.

No red flags found (no `strip_tags()`-as-sanitizer, no custom sanitizers reinventing WP core functions).

### 1.2 Output Escaping
**Status:** ✅

Escaping is consistently late (at the `echo`/`printf` call, not at storage) and consistently context-correct (`esc_html()` in HTML content, `esc_attr()` in attributes, `esc_url()` on URLs, `wp_kses()` with an explicit allowed-tags array for the two places that need an inline `<a>`). Two deliberate, well-justified exceptions to the "always `esc_*()` at echo" rule, both correctly reasoned:

- `class-admin.php:695` — `health_badge_html()`'s output is echoed directly (`// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped`) rather than through `wp_kses_post()`, because `wp_kses_post()` strips the `style` attribute for users without `unfiltered_html` (which `manage_options` doesn't guarantee), which would silently drop the health badge's color. Every dynamic value inside that method is already `esc_attr()`/`esc_html()`'d internally — confirmed by reading `health_badge_html()` itself (`class-admin.php:607-620`). Correct call.
- `class-admin.php:475, 590` — the two `wp_kses( __(...), array('a' => array('href' => array())) )` calls for inline help-page links pass an already-`esc_url()`'d value as the `%s` substitution, with a `phpcs:ignore` comment noting exactly that. Correct.

### 1.3 SQL Injection Prevention
**Status:** ✅

Exactly one place in the plugin touches `$wpdb` directly — `uninstall.php:50-55`, deleting the dynamically-keyed per-IP rate-limit transients (`sl_rl_{md5(ip)}`, which have no fixed name a core API could target). Both queries use `$wpdb->prepare()` with `$wpdb->esc_like()` applied to the pattern *before* it's passed to `prepare()` (the correct order — the checklist's own red-flag list calls out getting this order wrong). Properly commented as the "no core API for bulk transient deletion by key pattern" exception, uninstall-only. This is exactly the correct, minimal use of raw SQL — not a finding.

### 1.4 Nonce Verification (CSRF)
**Status:** ✅

- `class-ajax.php:34` — `check_ajax_referer( SpeedLine_Tracking_Shortcode::NONCE_ACTION, 'nonce' )`, first line of the handler, before any data is touched.
- `class-admin.php:783, 807` — both admin-post handlers (`handle_sync_now`, `handle_export_csv`) call `check_admin_referer()` immediately after the capability check.
- `class-admin.php:715, 720` — both admin-post forms include `wp_nonce_field()`.
- Settings page uses the Settings API's own `settings_fields()` (`class-admin.php:416`), which handles nonce verification internally — correct pattern, not a manual nonce case.

Nonce action strings are specific (`'sl_sync_now'`, `'sl_export_csv'`, `SpeedLine_Tracking_Shortcode::NONCE_ACTION` = `'sl_track_lookup'`), not generic — no red flag.

### 1.5 Capability Checks
**Status:** ✅

Every admin action checks `current_user_can( self::CAPABILITY )` (`manage_options`) — `render_dashboard_page()`, `render_settings_page()`, `render_help_page()`, `handle_sync_now()`, `handle_export_csv()` all check it, and the two `admin-post` handlers correctly `wp_die()` on failure rather than silently continuing. No REST routes in this plugin (all admin interaction is Settings API / admin-post), so no `permission_callback` surface to check.

### 1.6 File Security
**Status:** ✅

Every PHP file has the `ABSPATH` guard except `uninstall.php`, which correctly uses the WordPress-documented alternative for that specific file — a `WP_UNINSTALL_PLUGIN` constant check (`uninstall.php:19`), which is the *correct* pattern for `uninstall.php` specifically, not a deviation from it. No file uploads in this plugin (no upload surface at all), so that sub-checklist doesn't apply.

### 1.7 Data Validation
**Status:** ✅

`sanitize_cache_duration()` (`class-admin.php:280-284`) whitelists against `array(15, 30, 60)`. `sanitize_border_radius()`/`sanitize_button_width()` clamp to explicit numeric ranges with a documented reason for *not* using bare `absint()` (empty-string vs. zero ambiguity — `class-admin.php:298-313`). `sanitize_accent_color()` delegates to WP core's `sanitize_hex_color()`. The CSV header validation in `class-sync.php:58` is a strict array-equality whitelist check against `EXPECTED_HEADERS`. Good validation discipline throughout.

### 1.8 External Requests
**Status:** ✅

The only external call in the plugin is `wp_remote_get()` (`class-sync.php:229`), with a 15s timeout, response-code validation, and an HTML-response sniff (Google returns HTML at HTTP 200 for an unpublished/re-shared sheet — `class-sync.php:248` catches this rather than trusting the status code alone). No raw `curl`/`file_get_contents()` anywhere. This external call is documented in the plugin's Help page (admin-only, user-configured URL) — not undisclosed phoning-home.

**One INFO-level, non-security observation:** rate limiting (`class-ajax.php`) keys on `REMOTE_ADDR` alone, so visitors behind the same NAT/office network share one hourly quota. This is a legitimate, deliberate simplicity tradeoff already documented in the Help page copy itself (`class-admin.php:574`: "tracked by IP address... everyone behind the same network connection... shares one limit") — not a vulnerability, just worth knowing if support tickets ever come in about it.

---

## 2. WordPress Coding Standards (21/25)

### 2.1 Automated PHPCS Results

Not run — see the environment note at the top of this report. No PHP runtime available in this environment to install PHPCS/WPCS against.

### 2.2 Manual Findings

#### Naming Conventions
**Status:** ✅ — Consistent Yoda conditions throughout (`3 === $fail_count`, `'' === $radius`), `snake_case` functions/variables, `Upper_Snake_Case` classes. No issues found.

#### Internationalization
**Status:** ✅ — Every user-facing string in every file reviewed goes through `__()`/`_e()`/`esc_html__()`/`esc_html_e()`/`esc_attr__()`/`esc_attr_e()`, all with the `'speedline-tracking'` text domain consistently applied (grep-verified: 159 occurrences, zero stray/mismatched domains). Translator comments (`/* translators: %s: ... */`) are present on every string with a placeholder.

#### Enqueuing Assets
**Status:** ✅ — All CSS/JS via `wp_enqueue_style()`/`wp_enqueue_script()` with version constants for cache-busting; admin assets are screen-targeted via the captured `$dashboard_hook_suffix` (not loaded plugin-wide); front-end assets are conditionally enqueued only when the shortcode is actually present on the page (`has_shortcode()` check). No hardcoded `<script>`/`<link>` tags found anywhere.

#### WordPress API Usage
**Status:** ✅ — `wp_remote_get()` over raw cURL, Transients API over custom caching, Settings API for the Settings page, `wp_mail()` for the failure alert, `wp_schedule_event()`/`wp_next_scheduled()`/`wp_clear_scheduled_hook()` for cron. No reinvention of WP APIs found.

#### Bundled Libraries Check
**Status:** ✅ — Both JS files are vanilla, no framework, nothing bundled.

#### 🟡 MEDIUM — Inline `style=""` attributes in admin-rendered HTML
**File:** `includes/class-admin.php` (multiple lines: 450, 461, 489, 599-620, 651, 713, 718)

- **Issue:** A number of `style="..."` attributes are written directly into admin page markup (table max-widths, image borders, inline-block form spacing, the health badge's colored dot). The repo's own convention elsewhere is to enqueue a real stylesheet (`admin-shipments.css` already exists for the Shipments page's search/sort UI) — these are a second, parallel styling mechanism on the *same* page.
- **Context:** This is a self-aware tradeoff, not an oversight — `class-admin.php:599-604`'s comment explicitly reasons: *"matching this file's existing convention for the handful of one-off styles on this page rather than enqueueing a whole admin stylesheet for three color states."* It's a real repo-guideline item (checklist: *"No inline JavaScript or CSS in PHP (use wp_add_inline_script/style if needed)"*) but a deliberate, documented one, not a blind violation.
- **Before:**
  ```php
  <table class="widefat" style="max-width:600px;margin-bottom:1.5em;">
  ```
- **After:**
  ```php
  <table class="widefat sl-admin-table">
  ```
  ```css
  /* admin-shipments.css — extend the already-enqueued admin stylesheet */
  .sl-admin-table { max-width: 600px; margin-bottom: 1.5em; }
  ```
  For the Settings/Help pages (which don't currently enqueue *any* custom
  stylesheet), the fix is a small `admin-common.css` enqueued alongside them,
  or accepting the inline styles there specifically since those two pages
  are static/low-complexity enough that a dedicated stylesheet may be
  overkill — a judgment call, not a hard requirement.
- **Fix effort:** ~1 hour to migrate the Shipments-page instances into the existing `admin-shipments.css` (already enqueued on that exact screen); the Settings/Help page instances are a smaller judgment call.

---

## 3. Repository Guidelines (10/20)

> Read this section against the context in the Executive Summary: this
> plugin is private/local-only per `CLAUDE.md`, not a WordPress.org
> submission candidate today. Every finding here is real per the checklist,
> but only actionable-worthy if that changes.

### 3.1 Plugin Headers
**Status:** 🟡

`speedline-tracking.php`'s header (lines 1-11) has `Plugin Name`, `Description`, `Version`, `Requires PHP`, `Author`, `Text Domain` — all correct and accurate. **Missing:** `Requires at least` (minimum WP version), `License`, `License URI`, `Plugin URI`, `Author URI`. None of these block local functionality; `License`/`License URI` are the ones that would actually matter for `.org` submission specifically.

### 3.2 readme.txt
**Status:** 🔴

No `readme.txt` exists — only `readme.md`, which is excellent as project documentation (thorough, accurate, actively maintained across every phase of this plugin's development) but isn't the WordPress.org-format file `.org`'s tooling and reviewers expect. Not a defect for a private plugin; a hard requirement only for `.org` submission.

### 3.3 Licensing
**Status:** 🔴

No `LICENSE`/`LICENSE.txt` file, and no `License:`/`License URI:` header fields. Same context caveat as above.

### 3.4 Prefixing
**Status:** ✅

Exhaustively checked via grep across every function, class, option, transient, AJAX action, and enqueue handle in the plugin — everything is consistently prefixed (`speedline_tracking_*` for global functions, `SpeedLine_Tracking_*` for classes, `sl_*` for options/transients/AJAX actions/nonces). Zero unprefixed globals found. This is the strongest section of the repo-guidelines review.

### 3.5 Data & Privacy
**Status:** ✅

`uninstall.php` is thorough — every option, the shipments transient, every dynamically-keyed rate-limit transient (via the one justified raw-SQL exception), and the cron event are all removed. The one external service (the Google Sheets CSV endpoint) is admin-configured and documented in the Help page, not a surprise/undisclosed call. No tracking, no analytics, no phoning home.

### 3.6 Admin Experience
**Status:** ✅

The `$_GET['synced']` success notice uses `is-dismissible`. No sitewide notices, no upsells, no forced-feedback deactivation flow. The top-level admin menu (vs. a submenu under Settings/Tools) is justified — it hosts three real subpages (Shipments/Settings/Help) with an admin-facing data table, which is a reasonable case for a dedicated top-level menu per the checklist's own guidance ("not top-level unless justified").

---

## 4. Unit Test Coverage (2/15)

### 4.1 Test Existence
**Status:** 🔴 — No `tests/` directory, no `phpunit.xml`/`phpunit.xml.dist` anywhere in the plugin.

### 4.2 Test Quality & Coverage
**Status:** 🔴 — N/A, nothing exists to assess.

### 4.3 Recommended Tests

The most valuable first coverage is the plugin's pure-logic functions — no WP database, no HTTP calls, deterministic input → output, cheap to write and cheap to keep passing:

- [ ] `SpeedLine_Tracking_Admin::sanitize_cache_duration()` — valid values pass through, invalid values fall back to 30
- [ ] `SpeedLine_Tracking_Admin::sanitize_accent_color()` — valid hex passes, invalid discarded to `''`, empty stays empty
- [ ] `SpeedLine_Tracking_Admin::sanitize_border_radius()` — clamping at the 0-50 boundary, empty-stays-empty vs. `0`-is-valid distinction
- [ ] `SpeedLine_Tracking_Admin::sanitize_button_width()` — clamping at the 10-90 boundary
- [ ] The tracking-number normalization in `class-ajax.php` (`normalize_tracking_no()`) — currently `private static`; would need either reflection in the test or (cleaner) promoting it to a small standalone testable helper, since this exact hyphen/space/case-insensitivity behavior is a specifically-requested, easy-to-silently-regress feature
- [ ] `SpeedLine_Tracking_Sync`'s header-mismatch and zero-row guards — these need a `WP_UnitTestCase`-style bootstrap (they call `get_option()`/`set_transient()`), a step up in setup complexity from the pure sanitizers above, but they're the two most important correctness guarantees in the plugin (the "never silently overwrite good cache with bad data" contract) and are exactly the kind of logic that's easy to accidentally break in a future edit without a test catching it

A sample, runnable-once-a-WP-test-bootstrap-exists suite covering the four sanitize callbacks (the easiest, highest-value starting point) has been written to `plugins/speedline-tracking/tests/test-sanitization-sample.php` — see below.

---

## 5. Accessibility (10/15)

### 5.1 ARIA & Semantic HTML
**Status:** 🟢

`aria-live="polite"` on the tracking result region (`class-shortcode.php:155`) is correct for the async lookup result. Forms use real `<label>`/`<input>`/`<button>` elements, not `<div>`-based fake controls — no ARIA roles needed to patch over non-semantic markup because the markup is already semantic.

### 5.2 Keyboard Navigation
**Status:** 🟡

**MEDIUM — Sortable shipment-table column headers are mouse-only**
- **File:** `includes/class-admin.php` (the `<th data-sort-key="...">` elements, ~lines 741-746) and `assets/admin-shipments.js` (`initSort()`)
- **Issue:** Sorting is triggered by a plain `click` listener attached directly to `<th>` elements. A `<th>` is not natively focusable and has no default keyboard-activation behavior — a keyboard-only user tabbing through the Shipments page cannot reach or trigger column sorting at all. There's also no `aria-sort` attribute reflecting the current sort state to assistive tech; the only signal is the visual `::after` arrow (↕/↑/↓) from `admin-shipments.css`, which a screen reader doesn't announce.
- **Before (`admin-shipments.js`):**
  ```js
  headers.forEach( function ( th ) {
      th.addEventListener( 'click', function () {
          // ... sort logic
      } );
  } );
  ```
  ```php
  <th data-sort-key="tracking_no"><?php esc_html_e( 'Tracking No.', 'speedline-tracking' ); ?></th>
  ```
- **After:**
  ```php
  <th data-sort-key="tracking_no" tabindex="0" role="button"
      aria-sort="none"><?php esc_html_e( 'Tracking No.', 'speedline-tracking' ); ?></th>
  ```
  ```js
  headers.forEach( function ( th ) {
      function activate() {
          // ... existing sort logic, then:
          headers.forEach( function ( otherTh ) {
              otherTh.setAttribute( 'aria-sort', 'none' );
          } );
          th.setAttribute( 'aria-sort', 1 === state.dir ? 'ascending' : 'descending' );
      }
      th.addEventListener( 'click', activate );
      th.addEventListener( 'keydown', function ( e ) {
          if ( 'Enter' === e.key || ' ' === e.key ) {
              e.preventDefault(); // stop the page from scrolling on Space
              activate();
          }
      } );
  } );
  ```
- **Fix effort:** ~30 minutes.

The front-end tracking form and the admin search input have no keyboard issues — both are native `<input>`/`<button>` elements with correct `:focus-visible` styling (`tracking.css:62, 127`).

### 5.3 Form Accessibility
**Status:** ✅

The tracking-number input has an associated (visually-hidden but real) `<label for="sl-tracking-number">` (`class-shortcode.php:140-142`). The admin search input has the same pattern (`class-admin.php:726-728`). No unlabeled form controls found.

### 5.4 Screen Reader Support
**Status:** 🟡

`aria-live="polite"` correctly announces new lookup results. Not verified: whether the search box's live-filtering of the shipments table (`admin-shipments.js`'s `initSearch()`, which hides/shows rows via `style.display`) announces the result count to a screen reader — there's a visible "No shipments match your search" paragraph but it's not wired to an `aria-live` region, so a screen reader user filtering the table gets no spoken feedback that results changed. Minor relative to the keyboard-sort gap above (this is an admin-only, low-traffic feature), but a real gap.

**Color contrast:** not fully verifiable in a static review — `tracking.css`'s accent/text colors are intentionally inherited from the active theme via CSS custom properties (`--sl-accent: var(--wp--preset--color--primary, ...)`), which is the correct design choice for a theme-integrated widget, but means actual runtime contrast depends on whatever theme is active. The plugin's own *fallback* values were checked by hand: `--sl-text-muted: #6b7280` on `--sl-surface: #fff` computes to a 4.98:1 contrast ratio, which passes WCAG AA for normal text (≥4.5:1). Recommend a manual contrast check with the specific theme(s) this widget actually ships on, since that's the one thing a code review can't verify for you.

---

## ✅ What's Done Well

- **Security discipline is consistently applied, not just present.** Every nonce check happens before data processing, every capability check is the actually-correct capability, every escape is context-matched. Nothing here reads like security was bolted on after the fact.
- **The "preserve last-good cache on any doubt" pattern in `class-sync.php`** (header mismatch, zero rows, fetch failure — all three abort and keep the existing transient rather than overwriting with something possibly-bad) is a genuinely good architectural instinct for a plugin whose entire value proposition is "don't show customers wrong shipment data."
- **Self-documenting code comments that explain *why*, not *what*** — nearly every non-obvious decision in this codebase (the Yoda-condition-adjacent `3 === $fail_count` once-not-every-time email logic, the empty-string-vs-zero distinction in the border-radius sanitizer, the editor-removal-ordering note that isn't even in this plugin's PHP but was clearly carried over from the Apps Script work) is explained at the point it matters. This is unusually good for a solo/internal project.
- **The rate limiter's fixed-window implementation** (`class-ajax.php:118-161`) correctly avoids the extremely common "TTL keeps resetting on every request" bug that a naive `set_transient()`-based rate limiter falls into — and the code comment explains exactly why, which means a future editor won't accidentally "simplify" it back into the bug.
- **`uninstall.php`'s completeness** — every option, every transient (including the awkward dynamically-keyed ones), and the cron event are all actually cleaned up. This is one of the more commonly half-finished parts of WP plugins generally, and it isn't half-finished here.

---

## Recommended Fixes (Priority Order)

### 🔴 Critical (Must Fix Before Submission)
None.

### 🟠 High Priority (Should Fix)
None.

### 🟡 Medium Priority (Recommended)
1. **Sortable shipment-table headers are keyboard-inaccessible** — `class-admin.php` (`<th data-sort-key>` markup) + `admin-shipments.js` (`initSort()`) — add `tabindex="0"`, `role="button"`, `aria-sort`, and an Enter/Space keydown handler (fix provided in §5.2).
2. **Inline `style=""` attributes scattered through `class-admin.php`** — migrate the Shipments-page instances into the already-enqueued `admin-shipments.css` (fix provided in §2.2).
3. **Zero automated test coverage** — stand up a WP test bootstrap and start with the four pure sanitize callbacks (sample suite provided below) before the codebase grows further.

### 🟢 Low Priority (Nice to Have)
1. **Plugin header is missing `Requires at least`, `License`, `License URI`, `Plugin URI`, `Author URI`** — `speedline-tracking.php:1-11` — only matters if `.org` distribution is ever considered; add `License: GPL-2.0-or-later` / `License URI` at minimum since that's a one-line fix with no downside either way.
2. **No `readme.txt`** — only relevant for `.org` submission; `readme.md` already serves the project-documentation purpose well.
3. **Search results in the admin shipments table aren't announced to screen readers** — `admin-shipments.js`'s `initSearch()` — wire the existing "No shipments match" paragraph (and ideally a result count) to an `aria-live="polite"` region.

---

## Conclusion

This plugin is not ready for WordPress.org submission today — but that's almost entirely a packaging/documentation gap (`readme.txt`, license file, header fields), not a code-quality one, and per this repo's own stated plans, `.org` submission isn't the goal anyway. Judged against what it actually needs to be — a secure, correct, privately-hosted plugin for one team's real shipment-tracking workflow — it's in very good shape. Security has no findings. Architecture is sound and the failure-handling philosophy (never silently show wrong data) is exactly right for the plugin's purpose. The two real, actionable gaps are the keyboard-accessibility issue on the admin sort headers (~30 min fix) and the complete absence of automated tests (a real gap for long-term maintainability, not an urgent one for current functionality).

**Estimated effort for everything realistically worth fixing** (accessibility fix + inline-style cleanup + a first test suite): half a day to a day. The repository-guideline items are effort-zero to defer indefinitely unless public distribution becomes a real plan.

**Verdict:** 🟡 Needs Work — specifically: needs a keyboard-accessibility fix and a first test suite; does *not* need a security pass or an architecture rework.
