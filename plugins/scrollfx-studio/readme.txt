=== ScrollFX Studio ===
Contributors: mrowaisabdullah
Tags: scroll animation, hero, video, canvas, elementor
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn a short video into a smooth scroll-scrubbed hero — right in your browser. Gutenberg block, Elementor widget, and shortcode included.

== Description ==

ScrollFX Studio converts an uploaded video into an image-frame sequence entirely in your browser, then plays it back as a buttery, scroll-scrubbed canvas hero — the Apple-style technique, with zero dependencies.

= Why it's different =

* One video in, no prep work. Competing plugins make you convert frames on external sites, compress them by hand, upload via FTP, then type folder paths, filename prefixes, digit counts, and extensions into settings. ScrollFX Studio does all of it from one upload.
* Private and free. Frame extraction runs locally in your browser — your video is never uploaded to anyone's cloud.
* Works everywhere. No ffmpeg, no exec(), no server requirements beyond WordPress itself.

= Performance built in =

* Canvas frame-sequence playback (never laggy video seeking)
* First frame loads eagerly for fast LCP; the rest stream in behind it
* Off-main-thread frame decoding, rAF-batched drawing, DPR-sharp rendering
* prefers-reduced-motion visitors get a calm static poster
* Optional static-poster mode on mobile, plus mobile frame stride to halve downloads

= Built-in templates =

Five ready-made hero presets modeled on proven designs — Fintech Launch, Cinematic Statement, Oversized Editorial, Character Reveal, and Beauty Editorial — each with its own typography, motion, and CTA styling. Your own settings always win over preset values.

= Outputs =

* Gutenberg block with live preview
* Elementor widget (own category)
* [scrollfx_hero] shortcode
* Custom dashboard with sequence library, guided conversion flow, and a curated video-prompt library by industry

= How to use =

1. Open ScrollFX Studio → Dashboard. Name a new sequence, pick a short video (5–15 seconds), choose frame count / width / quality, and click Generate frames. Everything runs in your browser.
2. Edit any page: add the ScrollFX Hero block (or Elementor widget), select your sequence, pick a template, then tune overlay text, CTA buttons, animations, easing, and mobile behavior in the sidebar.

Shortcode alternative: [scrollfx_hero id="123"] — copy it straight from the dashboard library.

== Installation ==

1. Install the plugin via Plugins → Add New → Upload Plugin (or unzip into /wp-content/plugins/).
2. Activate the plugin.
3. Open ScrollFX Studio → Dashboard and follow the built-in Guide.

== Frequently Asked Questions ==

= Does my video get uploaded anywhere? =

No. Extraction happens in your browser; only the generated WebP/JPEG frames are stored on your own site under wp-content/uploads/scfx-frames/.

= What video formats work? =

Any format your browser can play — MP4/H.264 is the safe choice. Keep clips short (5–15 seconds).

= How many frames should I generate? =

40–80 suits most heroes. More frames means smoother scrubbing but a larger download; the dashboard warns you when a sequence exceeds your performance budget.

== Changelog ==

= 0.1.0 =
* Initial release: custom dashboard with guided video→frames conversion, sequence library, prompt library, five hero templates, Gutenberg block, Elementor widget, shortcode, scroll text animations, CTA buttons.
