# ScrollFX Studio — Phase 2 Roadmap & Tasks

Status: **Phases 0–2 SHIPPED** (2026-08-22) — dashboard v1, templates,
prompts library all live. Remaining: Phases 3–6.
Reference: `plugins/scrollfx-studio/DEBUGGING.md` for everything already solved.

## Shipped since this roadmap was written

- **Dashboard v1 LIVE:** Library (posters, budget badges, Edit/Copy/Delete),
  New Sequence converter (in-browser extraction → upload → finalize with
  progress), Templates gallery with copy-snippet actions, Guide walkthrough,
  Settings (budgets + converter defaults persisted). WP sidebar/admin bar
  kept; dark app canvas inside admin content. Dashboard is the first
  menu item.
- **Video Prompts page:** 50 curated prompts / 10 industries, chips + search +
  working one-click copy (clipboard API + execCommand fallback), on-page how-to.
- **Renderer/hero upgrades:** CTA buttons (primary/ghost/pill, WCAG contrast
  solver), template system (5 presets), kicker, two-tone `|` headings, scrim,
  vw sizing, premium text/CTA styling, mobile svh height fix, Elementor
  global colors/fonts integration.
- **WordPress.org:** account approved; name/slug scan clear; zip size audit
  done (~0.9 MB). Remaining pre-submit tasks in DEBUGGING.md "Next steps".

### Earlier in this round

- **CTAs:** primary/ghost/pill styles, secondary button, new-tab + nofollow,
  WCAG contrast solver (`--scfx-accent-contrast`) in renderer
- **Templates:** `ScrollFX_Templates` registry (filterable), applied at render
  time where "untouched default = not set"; explicit args always win.
  Presets modeled on real reference designs:
  `fintech-launch`, `cinematic-statement`, `oversized-editorial`,
  `character-reveal`, `beauty-editorial`
- **Renderer additions:** kicker eyebrow line, two-tone headings via `|`
  (works inside word-split animations via `.scfx-w--alt`), scrim layer
  (0–100%), heading size units px|vw, custom font-family passthrough for
  Elementor typography groups
- **Elementor widget modernized:** content/style tabs, Group_Control_Typography
  ×3 with `{{WRAPPER}}` selectors + Global Typography defaults, Global Colors
  defaults on text/accent, URL controls (is_external/nofollow), CHOOSE align
  control; group values mapped back into renderer args so all three output
  surfaces stay identical
- **Video Prompts page:** ScrollFX Studio → Video Prompts; 50 curated prompts
  across 10 industries, industry chips + search + one-click copy with
  clipboard API + fallback; dark self-contained UI, assets scoped to screen;
  dataset filterable via `scrollfx_studio_video_prompts`

---

## Goal

Turn ScrollFX Studio from a single hero block into a **scroll-section widget
library** with its own modern dashboard — decoupled from the WordPress look —
where video→frames conversion is the easy, primary flow, and pre-built
templates make launching a hero a one-click affair.

## Key architecture decisions (proposed)

| Decision | Choice | Why |
|---|---|---|
| Dashboard stack | **React** compiled through the existing `wp-scripts` pipeline (no `@wordpress/components` UI — custom CSS design system only) | We already run this toolchain; React state pays off for upload/progress/library views; zero new deps to maintain |
| Dashboard mount | `add_menu_page()` rendering an empty `<div id="scfx-dashboard">`; hide admin chrome via CSS on our screen only | Full visual control ("React app" feel, dark theme), still uses WP auth/caps/nonces |
| Data layer | Existing REST namespace `scrollfx-studio/v1`, extended | Nonces handled by `wp.apiFetch`; proven E2E |
| Widget architecture | Registry pattern (`ScrollFX_Widget_Registry`): every section widget = slug + renderer + block + Elementor widget + assets | Future widgets plug in without touching core |
| Output surfaces stay | Gutenberg block + Elementor widget + shortcode | Already working; dashboard becomes the *authoring* surface, not a replacement |
| Frames storage stays | `uploads/scfx-frames/{id}/frame-NNN.{ext}` outside media library | Verified, private-by-default, cleanup hooks proven |

---

## Phase 0 — Prerequisite: CTA buttons in the renderer

Templates need buttons; the renderer doesn't have them yet.

- [ ] Renderer args: `cta_text`, `cta_url`, `cta_target`, `cta_style`
      (`primary|ghost|pill`), optional secondary pair
- [ ] Overlay markup: `<a class="scfx-hero__cta …">` row under subheading;
      escape url via `esc_url`, text via `esc_html`
- [ ] CSS: button variants using existing CSS-var system (accent color reuse)
- [ ] Controls: block (`edit.js` + `block.json`), Elementor (`URL` control),
      shortcode atts
- [ ] Animations: CTAs inherit the chosen text animation window (fade last)

## Phase 1 — Template system + 3 launch templates

Data-driven presets (PHP config array, filterable `scrollfx_studio_templates`),
each preset = complete renderer arg set + copy slots.

- [ ] Template registry + `template` arg accepted by renderer/block/shortcode/
      Elementor; explicit args always override template values
- [ ] Template preview thumbnails in editor + dashboard (static SVG/PNG first)

### The 3 templates (initial pack)

| # | Name | Look | Copy slots | Motion |
|---|---|---|---|---|
| 1 | **Product Reveal** | Heavy display font, centered mid-screen, huge heading, two CTAs (primary + ghost) | Heading, subheading, CTA×2 | `fadeUp`, linear, reverse off |
| 2 | **Story Intro** | Elegant serif, left/bottom aligned, no button clutter, one quiet link-CTA | Heading, subheading, CTA | `wordRise`, easeInOut, uppercase off |
| 3 | **Launch / App** | Mono/display, uppercase tracked heading, top-center position, single pill CTA | Heading, subheading, CTA | `blurFocus`, easeOut, strong shadow |

- [ ] Each template ships default heading/subheading placeholder copy
- [ ] Docs snippet per template in `readme.txt`

## Phase 2 — Dashboard shell ("ScrollFX Studio" admin app)

- [ ] Top-level menu item with custom icon; screen renders bare container +
      our bundle; admin-notices suppressed on this screen
- [ ] Design system: dark theme tokens (CSS vars), sidebar nav, cards,
      buttons — no WP skin anywhere
- [ ] Hash-routed views: **Library · New Sequence · Templates · Settings**
- [ ] Capability gate: `upload_files` (+ `edit_posts`) enforced server-side too
- [ ] i18n via `wp_set_script_translations`

## Phase 3 — Video upload & conversion flow (the core UX win)

Replace "create post → pick video in sidebar" with a guided dashboard flow.

- [ ] Drag-and-drop upload (chunked if >8 MB) straight into a temp dir;
      never touches media library
- [ ] Client-side extraction runs in the dashboard (reuse
      `scfx-extractor.js`): live thumbnail strip of extracted frames,
      frame-count / width / quality sliders with live size estimate
- [ ] One POST creates the sequence + uploads frames + finalizes (existing
      REST endpoints; add `/sequences` bulk-create variant if sequential
      per-frame posts prove slow)
- [ ] Cancel + resume; WebP-support fallback banner (JPEG mode auto-detect
      already exists)
- [ ] Success → jump to template picker with live preview of chosen template

## Phase 4 — Sequence library view

- [ ] Card grid: poster (frame-001), title, frames count, total bytes,
      width×height, date; performance-budget badge (>5 MB amber, >10 MB red)
- [ ] Actions: re-generate (re-run extractor), replace video, duplicate,
      delete (existing cleanup hook removes files)
- [ ] Search/sort; pagination via REST `per_page/page`

## Phase 5 — Widget library refactor

Restructure so new section widgets are drop-in:

```
plugins/scrollfx-studio/
├── widgets/
│   ├── hero/            (current hero moves here)
│   │   ├── class-widget.php     # registry entry: meta + render callback
│   │   ├── block/               # block.json + edit.js
│   │   └── elementor.php        # Elementor widget class
│   └── _registry.php
├── includes/            # framework: registry, assets, rest, renderer-base
```

- [ ] `ScrollFX_Widget_Registry::register( $slug, $config )`; blocks/Elementor/
      shortcode auto-derived from registry entries
- [ ] Shared renderer base class; per-widget renderer subclasses
- [ ] Asset handles namespaced per widget (`scfx-<widget>-…`)
- [ ] Back-compat: existing `[scrollfx_hero]`, block name, Elementor widget
      keep working

## Phase 6 — Widget backlog (from scroll-story technique catalog)

Each becomes a registry entry once Phase 5 lands. Ordered by demand guess:

| Widget | Technique source | Notes |
|---|---|---|
| Text Scene (pinned typographic interlude) | Fall Text / Scatter Text adapted | Pure DOM, cheap; pairs between heroes |
| Image Reveal (pixelation scrub) | Pixel Image | Canvas 2D, single image input |
| Before/After Dissolve | Shader dissolve | Needs WebGL path + two images; biggest lift |
| Convergence Gallery | Card convergence | DOM transforms, 4–8 images |
| Marquee/Logo Strip | (new) | Simplest; good early win |

## Explicit non-goals (for now)

- No GSAP/Lenis/WebGL dependencies in v2 widgets unless a widget truly needs
  WebGL (dissolve) — keep the vanilla-scrub contract
- No front-end page builder inside the dashboard — section composition still
  happens in Gutenberg/Elementor
- No cloud/CDN processing — everything stays client-side + local uploads

## Definition of done (Phase 2–4 slice)

A user who has never seen wp-admin's editor can: open **ScrollFX Studio**,
drop a video, watch frames extract, pick **Product Reveal**, hit publish,
and paste the generated `[scrollfx_hero]` (or add the block) — all without
the WordPress look flashing once.

---

## Release readiness blockers

- [ ] **WordPress.org account `mrowaisabdullah` still unverified** (registered
      ~2026-08-19, no approval after ~1 week). Action: check spam for the
      activation mail from wordpress.org → try logging in at
      login.wordpress.org to confirm state → if still stuck, email
      plugins@wordpress.org with username + registered address asking for
      account status. Blocks .org submission (readme.txt Contributors field
      already uses this slug).

---

## Open questions to settle when work starts

1. Chunked upload threshold and temp-dir lifecycle (who garbage-collects?)
2. Should templates be editable/duplicable in the dashboard, or code-only?
3. Elementor container-experiment compatibility check for widget registry
4. Bundle splitting: dashboard JS must not load on regular admin pages
