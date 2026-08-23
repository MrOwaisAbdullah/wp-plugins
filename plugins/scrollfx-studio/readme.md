# ScrollFX Studio

Turns a short uploaded video into a smooth scroll-scrubbed canvas hero (Apple-style frame-sequence technique). Ships as a Gutenberg block, an Elementor widget, and a `[scrollfx_hero]` shortcode, backed by a central **Scroll Sequence library**.

Status: v0.1.0 — in development, unverified in Local.

## Architecture

```
Video upload ──► scfx-extractor.js (in-browser seek→canvas→WebP)
                        │ REST: create → frame ×N → finalize
                        ▼
        scfx_sequence CPT + uploads/scfx-frames/{id}/frame-{ddd}.{ext}
                        │
                        ▼
             ScrollFX_Renderer::render()
             ├── Gutenberg block (render_callback)
             ├── Elementor widget (render())
             └── [scrollfx_hero] shortcode
                        │
                        ▼
          assets/hero.js — vanilla scrub engine (no deps)
```

### Key decisions

| Decision | Rationale |
|---|---|
| Client-side extraction | Works on every host (no ffmpeg/exec); video never leaves the site |
| Central CPT library | One renderer serves block + widget + shortcode; sequences reusable across pages |
| Vanilla JS engine | No GSAP/Lenis/WebGL; CSS-sticky pinning is theme-safe |
| Frames outside media library | No 60-item library pollution; bulk cleanup per sequence |
| Committed `build/` | Local testing needs no node |

### Performance contract

Extraction yields between frames (editor stays responsive); WebP encode with JPEG fallback (Safari). Playback: rAF ticking guard, passive listeners, `createImageBitmap` off-main-thread decode, draw-only-on-index-change, ResizeObserver-cached canvas dims, first frame eager LCP + background preload (concurrency 6), GPU hints on sticky wrapper, reduced-motion static fallback. Budget warning >5 MB desktop / 2 MB mobile.

## File map

- `scrollfx-studio.php` — bootstrap only
- `includes/class-post-types.php` — `scfx_sequence` CPT, meta, list columns, dir cleanup on delete
- `includes/class-rest.php` — `scrollfx-studio/v1`: list/create sequences, upload frame (magic-byte validated), finalize
- `includes/class-renderer.php` — shared markup + arg clamping
- `includes/class-assets.php` — handle registration; conditional enqueue
- `includes/class-shortcode.php`, `includes/class-blocks.php`, `includes/class-elementor.php` + `elementor/class-widget-hero.php`
- `assets/scfx-extractor.js` — extraction engine (global `SCFX_Extractor`)
- `assets/hero.js` / `hero.css` — playback engine + styles
- `src/` — editor bundle sources (`index.js`, `edit.js`, `sequence-panel.js`); build with `npm install && npm run build`
- `uninstall.php` — self-contained cleanup

## Testing (Local)

Junction into the speedline site:

```
cmd.exe /c mklink /J "C:\Users\K TECH\Local Sites\speedline\app\public\wp-content\plugins\scrollfx-studio" "D:\GIAIC\Real World Projects\wp plugins\plugins\scrollfx-studio"
```

Verify at `http://speedline.local`: generate a sequence, insert block + widget, scrub under DevTools CPU throttle (target: no stalls >100ms, LCP ≤2.5s), check reduced-motion + mobile modes, confirm frame dirs vanish when a sequence is deleted.

## Roadmap (v2+)

Act-based text animations synced to progress %, smooth-scroll delay/easing, per-device setting overrides, preload-N-before-reveal option, multiple scenes per sequence, optional server-side ffmpeg accelerator.
