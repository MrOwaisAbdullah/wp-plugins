# ScrollFX Studio — Debugging Log

Live-testing pitfalls hit during v0.1.0 development on Local (speedline site,
WP 7.x) and the solutions that actually resolved them. Newest last.

---

## 1. Site stuck in maintenance mode (503)

- **Symptom:** Every page returned "briefly unavailable for scheduled maintenance".
- **Root cause:** Stale `.maintenance` file in site root after an interrupted
  WP core update.
- **Fix:** Delete `C:\Users\K TECH\Local Sites\speedline\app\public\.maintenance`.
- **Lesson:** WP deletes this file automatically only when the update completes;
  a killed update leaves it forever.

## 2. Sequence panel never mounted — classic editor loaded instead

- **Symptom:** No ScrollFX panel on `post-new.php?post_type=scfx_sequence`;
  `enqueue_block_editor_assets` never fired.
- **Root cause:** CPT was registered with `supports => ['title']` only. Without
  `editor` support WP loads the classic editor, so no block editor assets at all.
- **Fix:** Added `'editor'` to `supports` in `class-post-types.php`.

## 3. React error #130 — the long one

- **Symptom:** `Minified React error #130 … args[]=undefined` crashed the whole
  block editor on every sequence screen.
- **Wrong theory #1:** `PluginDocumentSettingPanel` removed from
  `@wordpress/edit-post`. Added a dual-import fallback (`wp.editor` preferred).
  Did **not** fix it — but keep it anyway for cross-version safety.
- **Masking factor:** Assets were versioned with the constant `SCFX_VERSION`
  (`?ver=0.1.0`), identical across rebuilds → browser kept executing the stale
  pre-fix bundle even though the server had new bytes.
  - **Fix (permanent):** All asset versions now use `filemtime()` in
    `class-assets.php` (`ScrollFX_Assets::version()`). Every rebuild busts cache.
- **Actual root cause (found by elimination testing):** WP 7.x **removed**
  `MediaUpload` / `MediaUploadCheck` from `@wordpress/components`. The import
  returned `undefined` → `<undefined>` → #130.
  - Proof: headless Chromium + Playwright route interception — blocking our
    bundle eliminated the error; blocking all Elementor JS did not.
  - **Fix:** Import both from `@wordpress/block-editor` (canonical home since
    WP 6.5+; `wp.editor` still ships deprecated shims that warn).
- **Verified by:** Context7 Gutenberg docs (exact import match), Tavily
  (official package README location), and a live headless test — panel mounts,
  zero console errors.

## 4. Elementor red herring

- **Symptom:** Suspicion that Elementor's ~25 injected admin scripts caused #130.
- **Result:** Not the culprit (see elimination test above), but note: Elementor
  hooks its AI/Gutenberg scripts into every block editor screen, which pollutes
  any debugging session. Block them via route interception when debugging
  editor crashes on sites with Elementor installed.

## 5. `URL.createObjectURL` Overload resolution failed

- **Symptom:** Picking a video then generating threw
  `Failed to execute 'createObjectURL' on 'URL'`.
- **Root cause:** `MediaUpload.onSelect` yields a media-library object
  (`{ id, url, filename, … }`), not a File/Blob. Extractor assumed Blob.
- **Fix:** `scfx-extractor.js#loadVideo()` now accepts a URL string **or**
  File/Blob; object URLs are revoked only if we created them. Panel passes
  `videoFile.url || videoFile`. Media URLs are same-origin uploads, so the
  canvas stays untainted and `toBlob()` keeps working.

## 6. PHP fatal during frame upload — `WP_Filesystem()` undefined

- **Symptom:** First frame POST returned the site-wide "critical error" page;
  log showed `Call to undefined function WP_Filesystem() in class-rest.php:268`.
- **Root cause:** `WP_Filesystem()` is defined in `wp-admin/includes/file.php`,
  which REST requests never load.
- **Fix:** `require_once ABSPATH . 'wp-admin/includes/file.php';` immediately
  before calling `WP_Filesystem()` inside `upload_frame()`.
- **Found via:** Local PHP error log
  (`C:\Users\K TECH\Local Sites\speedline\logs\php\error.log`) — always check
  this first for server-side fatals.

## 7. Frame index off-by-one (test-side)

- **Symptom:** E2E test got "Frame index must be between 1 and 120."
- **Cause:** API validates 1-based indices; extractor emits `index: i + 1`;
  the test hardcoded `index=0`. Plugin itself was consistent.
- **Convention:** Everything is 1-based (API validation, extractor output,
  `frame-001.webp` filenames, hero preload).

## 8. Finalize rejected tiny test frames (by design)

- **Symptom:** "Invalid frame count or dimensions." for an 8×8 test frame.
- **Cause:** Validation floor is 16×16 px (class-rest.php). Sane guard; test
  bumped to 32×32.

---

## Tooling & environment pitfalls (Windows + Local)

| Pitfall | Solution that works |
|---|---|
| `Invoke-WebRequest` hangs on `.local` domains (proxy) | `curl.exe --noproxy "*"` |
| REST returns 401/403 with cookies alone | Cookies **and** `X-WP-Nonce` (wp_rest nonce) needed — easiest via `wp.apiFetch` inside an authenticated page |
| `agent-browser` npm wrapper broken on Windows (`/bin/sh`) | Drive bundled `playwright-core` directly from node with `executablePath` = `%LOCALAPPDATA%\ms-playwright\chromium-*\chrome-win64\chrome.exe` |
| Grepping minified JS dumps megabytes into output | Use `[regex]::Matches($js,'pattern').Count` — count only, never print |
| WP-CLI phar hangs against Local (mysqli ext missing) | Abandoned CLI route; headless-browser + curl covers everything |
| `php -l` path errors | Run with `workdir` = plugin dir, relative path like `includes\file.php` |
| Occasional `npm run build` hang | Retry; subsequent builds are fast (~5–20 s) |
| Verifying what the server really serves | MD5-compare local vs downloaded bytes; check junction with `cmd.exe /c dir` |
| False-alarm content checks | Watch for doubled URL paths when reusing regex-matched URL fragments |

## Techniques that cracked the hard bugs

1. **Script-block elimination test** — reload the live page while aborting
   suspect script groups (`ctx.route(pattern, r => r.abort())`). Directly
   identifies the crashing bundle without guessing.
2. **In-page E2E via `page.evaluate`** — login headless, open the real editor,
   call `wp.apiFetch` for create→upload→finalize pipeline (nonces handled),
   generate synthetic video via `canvas.captureStream(30)` +
   `MediaRecorder('video/webm;codecs=vp8')`, feed it to
   `window.SCFX_Extractor.extract()` — full pipeline verified with zero manual
   clicks.
3. **Ground-truth dist checks** — fetch the site's actual
   `wp-includes/js/dist/*.min.js` and count export hits before trusting any
   assumption about where a component lives.
4. **Cleanup of test data** — CPT isn't REST-exposed (by design), so delete
   test sequences by scraping `_wpnonce` row-action links from
   `edit.php` HTML with curl: trash links first, then permanent-delete links
   from the trash view. `before_delete_post` cleanup removes frame dirs.

## Status after all fixes

Full pipeline verified end-to-end headlessly: editor mounts clean, panel
renders, extraction produces frames, REST upload/finalize writes files + meta
and publishes, deletion cleanup removes frame directories.

---

# Round 2 — controls, templates, prompts, dashboard

## 9. Template presets never applied (silent)

- **Symptom:** `template="beauty-editorial"` produced hard-default values;
  only explicit args showed up.
- **Root cause:** Callers (block render, shortcode_atts, Elementor) always pass
  a FULL arg set with defaults filled in, so `array_merge($defaults, preset,
  $args)` let `$args` defaults clobber every preset value.
- **Fix:** Preset applies per-key only when the incoming arg equals its hard
  default ("untouched = not set"). Explicit values always win.
- **Lesson:** With full-set callers, never merge presets wholesale — compare
  per key against known defaults.

## 10. Prompts page → HTTP 500

- **Symptom:** `admin.php?page=scfx-prompts` returned 500.
- **Root cause:** Called private `ScrollFX_Assets::version()` from
  `ScrollFX_Prompts` (fatal: call to private method).
- **Fix:** Made `version()` public static — it's shared infrastructure now.
- **Found via:** Local PHP error log again (always first stop for fatals).

## 11. Dashboard rendered blank dark screen

- **Symptom:** WP chrome hidden, dark background, but no app UI at all.
- **Root cause:** `dashboard/index.jsx` defined and exported `boot()` but
  nothing ever invoked it — valid bundle, dead code path.
- **Fix:** Call `boot()` at module scope (it self-guards on the mount node).

## 12. Elementor typography/colors integration notes (not bugs)

- Group_Control_Typography ×3 with `{{WRAPPER}}` selectors + `global.default`
  set to Global_Typography constants; COLOR controls defaulted to
  Global_Colors (TEXT/ACCENT). Group values are ALSO read back in `render()`
  into renderer args so Gutenberg/shortcode output stays identical — one
  source of truth, native Elementor UX.

## Tooling pitfalls (new ones)

| Pitfall | Solution |
|---|---|
| `(curl.exe …)` result is a string ARRAY in PowerShell; `.Contains('x')` does element-equality → everything FAILs | `-join "`n"` before string ops |
| Playwright `text=…` click matched hidden wp-admin menu link | Scope selectors: `.scfxd-nav-item >> text=Templates` |
| Clipboard API undefined in default headless context | `newContext({ permissions: ['clipboard-read','clipboard-write'] })` + optional chaining guard |
| Editing test files via PS `.Replace()` with nested quotes explodes | Use the Edit tool on temp files instead |

## Verification wins this round (reusable)

- Template/preset E2E: REST-create sequence+page with preset + overrides,
  assert rendered markup needles (incl. entity-encoded `&quot;` inside
  data-scfx attributes)
- Dashboard smoke: assert `#adminmenumain` computed display none + app mounted
  + nav labels present

---

# Round 3 — dashboard v1, converter flow, hero polish

## 13. Dashboard blank screen (dead boot)

Covered as #11; final shape: `boot()` invoked at module scope in
`src/dashboard/index.jsx`.

## 14. Library always empty / "Create sequence" did nothing

- **Root cause:** apiFetch rootURL middleware was seeded with the
  namespace-bearing URL (`…/v1`) while paths also carried `/sequences`, and
  failures were swallowed into `[]` — silent emptiness.
- **Fix:** Canonical pattern — rootURL = plain `rest_url()`, every path
  namespaced (`scrollfx-studio/v1/...`); errors now render in the view
  instead of masquerading as an empty library.

## 15. "Invalid JSON response" during upload

- **Diagnosis:** Network-capture replay of the exact flow (Cinema2.mp4, 60
  frames) succeeded — every call 200 JSON, finalize OK.
- **Cause:** The open tab was executing the pre-fix bundle (stale JS in
  memory). Cache-busting helps across reloads, not within a long-lived tab.
- **Lesson:** After any build, hard-reload before judging; when diagnosing,
  capture responses instead of trusting the error string.

## 16. WP chrome hidden → restored

Initial dashboard hid the admin menu/admin bar ("React look"). User preferred
keeping them; hiding CSS + body-class filter removed. The app now renders as
a rounded dark canvas inside normal wp-admin content — same pattern as the
prompts page. Flush top/right edges fixed via mount margins (16/24/28px).

## 17. Mobile first-load height jump

- **Symptom:** Hero shorter than viewport on first mobile paint; jumps to
  full height after scrolling starts.
- **Root cause:** `100vh` on mobile browsers exceeds the visible viewport
  until the URL toolbar collapses.
- **Fix:** CSS default `--scfx-height:100vh` + `@supports (height:1svh)`
  override to `100svh`; renderer emits the inline var only for non-default
  heights so the svh path applies to standard heroes.

## 18. Premium CTA/text pass

Always-on muddy text-shadow removed (clean type by default, stronger shadow
opt-in via class). CTAs rebuilt: accent fill with layered color-mix
elevation shadows, frosted-glass ghost (blur + translucent border), pill
variant, hover lift, focus-visible ring.

## Submission readiness notes (.org)

- Account **mrowaisabdullah approved** (2026-08-22).
- Name scan: no existing "ScrollFX" plugin on the directory — slug
  `scrollfx-studio` from Plugin Name header is clear.
- Zip budget: repo folder minus node_modules ≈ 0.9 MB — far under the 10 MB
  submission cap (exclude node_modules when zipping).
- Still owed before submit: LICENSE file (GPL-2.0-or-later), run Plugin
  Check (PCP) and clear flags, readme.txt validator pass.

## 19. Dashboard actions + settings (shipped)

- `DELETE /sequences/{id}` route (cap: edit_post) → wp_delete_post force;
  before_delete_post hook cleans frame files. Card action row: Edit (native
  editor), Copy shortcode (clipboard fallback included), Delete (confirm()).
- `GET/POST /settings` route (manage_options): warn_mb / over_mb /
  default_frames / default_width / default_quality persisted to option
  `scfx_settings`; Settings form reads/writes them; New Sequence seeds its
  sliders from saved defaults; Library badges could consume budgets next.
- Verified headlessly: create→delete round trip, settings persist, all views
  render error-free.

## 20. Clipboard on insecure origins

`http://speedline.local` hides `navigator.clipboard`. Any copy feature must
ship the textarea+execCommand fallback AND reflect honest success/failure in
the button label — silent Promise.resolve() made Copy look broken while
copying nothing.

## 21. Dashboard polish round

- **Menu order:** Dashboard now first under ScrollFX Studio via late
  `admin_menu` (99) reorder of `$GLOBALS['submenu'][parent]`.
- **Settings inputs rendered white:** wp-admin core input styles (0,1,1)
  beat single-class `.scfxd-input`. Fix: re-assert as `.scfxd-app
  input.scfxd-input…` + `color-scheme: dark` on the app root so native
  widgets (selects, scrollbars) render dark too.
- **Prompts guide contrast:** guide panel is dark-boxed, so its text must
  use light tokens (`--scfxp-text/muted/accent`) — initial version reused
  light-theme grays and was unreadable.
- **Guides added:** new "Guide" view (4-step walkthrough) + "On this page"
  strips on Templates and Prompts pages; shared accent-edge styling.

## 22. Sequence actions + settings (shipped)

- `DELETE /sequences/{id}` (cap edit_post) → force delete; cleanup hook
  removes frame files. Library card footer: Edit / Copy shortcode / Delete.
- `GET/POST /settings` (manage_options): warn_mb, over_mb, default_frames,
  default_width, default_quality → option `scfx_settings`; Settings form +
  New Sequence defaults + (future) badge budgets read from it.
- Verified headlessly: delete round trip, settings persistence, all views
  error-free.

## 23. Native CPT pages competing with dashboard

- **Symptom:** ScrollFX Studio menu showed redundant "All Scroll Sequences" /
  "Add New" subpages alongside our custom dashboard. "Edit" in the dashboard
  opened the blank WP block editor with no sequence settings.
- **Root cause:** CPT registered with `show_ui => true` (shows native admin
  pages) and `supports => ['title', 'editor']` (opens block editor on edit).
  The REST `edit_url` pointed to `post.php?post=...&action=edit`.
- **Initial wrong fix:** Set `show_ui => false` → removed the parent menu
  entirely, blank dashboard page because `add_submenu_page` has nothing to
  attach to. `show_ui => false` + `add_submenu_page` on the same CPT = no
  parent menu = blank page.
- **Correct fix:**
  1. Keep `show_ui => true` so the parent CPT menu exists.
  2. Removed `'editor'` from `supports` — sequences have no block-editor
     content; all editing happens in our dashboard.
  3. `hide_native_submenus()` method on Dashboard class (priority 5) removes
     the native "All Scroll Sequences" and "Add New" entries from
     `$GLOBALS['submenu']`, keeping only our dashboard + prompts items.
  4. `edit_url` → `admin.php?page=scrollfx-studio#edit/${id}`.
  5. Added `EditSequence` React view in dashboard (hash-routed `#/edit/<id>`):
     title + status editable, frames/dimensions/storage read-only, Save via
     REST PATCH, poster preview, back-to-library link.
  6. Edit button href in Library changed from `post.php?...` to `#/edit/${id}`.
- **Prevention:** When a CPT has `show_ui => true`, never use
  `show_ui => false` to hide native pages — use submenu filtering instead.
  `show_ui => false` removes the parent menu entry entirely, breaking any
  `add_submenu_page` that uses the CPT as parent.

## 24. Admin classes load on every page request (performance)

- **Symptom:** `ScrollFX_Dashboard`, `ScrollFX_Prompts`, `ScrollFX_Rest` etc.
  all instantiated on `plugins_loaded` for every frontend page load, not just
  admin/REST/CLI/cron.
- **Root cause:** `scfx_init()` unconditionally loads all classes; no context
  guard.
- **Rule (from skill §3):** Admin/REST surface should only load when needed:
  `is_admin() || wp_doing_cron() || self::is_rest_request() || WP_CLI`.
  Frontend hooks (asset registration, shortcode, render callbacks) stay cheap
  and always load.
- **Status:** Known improvement — low priority for a Local/dev plugin; matters
  for production scale. Not blocking .org submission.

# Next steps (priority order)

1. **Plugin Check run** — install Plugin Check on speedline, run against
   ScrollFX Studio, fix flags. Also serves as the official readme validation
   (the old .org validator form was retired into PCP tooling).
2. ~~**LICENSE file**~~ ✅ DONE — canonical GPL-2.0-or-later text added to
   plugin root.
3. ~~**readme.txt validation**~~ ✅ DONE (manual standard pass) — removed
   markdown `**`/backticks that render literally on .org, subsections use
   `= Title =`, tags capped at 5, Tested up to bumped to 7.1, How-to updated
   for dashboard flow, dashboard/prompts/templates mentioned in Description.
4. **Submission zip** — exclude node_modules/src/.git; verify <10 MB.
5. **Mobile svh confirmation** — user to re-test hero height on a phone.
6. **Frontend style iteration** — user reviews premium CTA/text pass on live
   hero; tune from screenshots.
7. **Phase 3+** — dashboard upload chunking for large videos, sequence
   replace/regenerate action, widget registry refactor (roadmap Phases 3–6).
