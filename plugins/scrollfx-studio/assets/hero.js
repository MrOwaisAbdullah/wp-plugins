/**
 * ScrollFX Studio — dependency-free scroll-scrubbed hero engine.
 *
 * Adapted from the frame-sequence scrubbing technique: pre-extracted still
 * frames are drawn to a <canvas> per scroll position. Never scrubs
 * video.currentTime — seek-driven video decode is what stutters.
 *
 * Performance contract implemented here:
 * - rAF "ticking" guard; passive scroll listener; one layout read per tick.
 * - Frames decoded off the main thread via createImageBitmap().
 * - Canvas draws only when the selected frame index changes.
 * - Canvas pixel size cached and synced via ResizeObserver (no per-draw
 *   clientWidth reads).
 * - First frame loads before anything else (LCP); remaining frames stream in
 *   the background with bounded concurrency (~6 parallel fetches).
 * - Poster <img> stays visible until the first canvas draw completes, so the
 *   section never paints empty.
 * - prefers-reduced-motion and optional mobile mode render a static poster:
 *   no pinning, no canvas work.
 *
 * Config is read from the data-scfx JSON attribute on .scfx-hero:
 *   baseUrl           URL prefix before the zero-padded frame number
 *   frameCount        number of frames in the sequence
 *   framePad          digits in the frame filename (default 3)
 *   frameExt          file extension ('webp' | 'jpeg')
 *   disablePinMobile  static poster below 768px instead of pin+scrub
 *   mobileZoom        1.3x cover-zoom on small screens
 */
(function (global) {
	'use strict';

	var MOBILE_QUERY = '(max-width: 767px)';
	var PRELOAD_CONCURRENCY = 6;
	var MOBILE_ZOOM = 1.3;

	function clamp(value, min, max) {
		return Math.max(min, Math.min(max, value));
	}

	var EASINGS = {
		linear: function (t) {
			return t;
		},
		easeIn: function (t) {
			return t * t;
		},
		easeOut: function (t) {
			return 1 - (1 - t) * (1 - t);
		},
		easeInOut: function (t) {
			return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
		},
	};

	/* Deterministic pseudo-random in [0,1) so word scatter vectors are
	 * stable across frames and reloads without storing state. */
	function seededRandom(i) {
		var x = Math.sin((i + 1) * 127.1) * 43758.5453;
		return x - Math.floor(x);
	}

	/* Text-animation timing window (% of the pinned scroll range). */
	var ANIM_START = 6;
	var ANIM_STAGGER_MAX = 6;
	var ANIM_DURATION = 22;

	function ScfxHero(root) {
		this.root = root;

		var raw = root.getAttribute('data-scfx') || '{}';
		try {
			this.config = JSON.parse(raw);
		} catch (e) {
			this.config = {};
		}

		this.wrapper = root.querySelector('.scfx-hero__pin') || root;
		this.canvas = root.querySelector('.scfx-hero__canvas');
		this.ctx = this.canvas
			? this.canvas.getContext('2d', { desynchronized: true })
			: null;

		this.frames = [];
		this.frameNumbers = [];
		this.currentFrameIndex = -1;
		this.ticking = false;
		this.started = false;
		this.anim = null;

		this.staticMode =
			global.matchMedia('(prefers-reduced-motion: reduce)').matches ||
			(!!this.config.disablePinMobile && global.matchMedia(MOBILE_QUERY).matches);

		this.canvasWidth = 0;
		this.canvasHeight = 0;

		this._onScroll = this._onScroll.bind(this);
		this._raf = this._raf.bind(this);
		this._onResize = this._onResize.bind(this);
	}

	ScfxHero.prototype.init = function () {
		if (this.staticMode || !this.canvas || !this.ctx || !(this.config.frameCount > 0)) {
			this.root.classList.add('scfx-hero--static');
			return this;
		}

		var self = this;

		this._buildIndices();
		this._initOverlayAnim();

		if ('ResizeObserver' in global) {
			this.resizeObserver = new global.ResizeObserver(function () {
				self._syncCanvasSize();
				self._redrawCurrent();
			});
			this.resizeObserver.observe(this.canvas);
		} else {
			global.addEventListener('resize', this._onResize, { passive: true });
		}

		var observer = new IntersectionObserver(
			function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting && !self.started) {
						self.started = true;
						self._start();
					}
				});
			},
			{ rootMargin: '200px 0px' }
		);
		observer.observe(this.wrapper);

		return this;
	};

	ScfxHero.prototype._onResize = function () {
		this._syncCanvasSize();
		this._redrawCurrent();
	};

	ScfxHero.prototype._start = function () {
		this._syncCanvasSize();
		this._preloadFrames();
		global.addEventListener('scroll', this._onScroll, { passive: true });
		this._onScroll();
	};

	ScfxHero.prototype._onScroll = function () {
		if (this.ticking) {
			return;
		}
		this.ticking = true;
		global.requestAnimationFrame(this._raf);
	};

	ScfxHero.prototype._raf = function () {
		this.ticking = false;

		var rect = this.wrapper.getBoundingClientRect();
		var scrollableDistance = this.wrapper.offsetHeight - global.innerHeight;
		var scrolled = clamp(-rect.top, 0, Math.max(scrollableDistance, 0));
		var progress = scrollableDistance > 0 ? scrolled / scrollableDistance : 0;

		// Frame scrub honors reverse + easing; overlay fades stay tied to
		// physical scroll so text timing feels anchored to the page.
		var frameProgress = this.config.reverse ? 1 - progress : progress;
		var ease = EASINGS[this.config.easing];
		if (ease) {
			frameProgress = ease(frameProgress);
		}

		this._renderFrame(frameProgress);
		this._updateOverlays(progress * 100);
	};

	ScfxHero.prototype._frameUrl = function (n) {
		var padded = String(n);
		var pad = this.config.framePad || 3;
		while (padded.length < pad) {
			padded = '0' + padded;
		}
		return this.config.baseUrl + padded + '.' + this.config.frameExt;
	};

	/* Frame numbers actually used: every Nth frame on mobile (stride) so
	 * phones download a fraction of the sequence. The final frame is always
	 * included so the scrub ends on the true last frame. */
	ScfxHero.prototype._buildIndices = function () {
		var count = this.config.frameCount || 0;
		var stride = parseInt(this.config.mobileStride, 10) || 1;

		if (stride > 1 && !global.matchMedia(MOBILE_QUERY).matches) {
			stride = 1;
		}

		var nums = [];
		for (var n = 1; n <= count; n += stride) {
			nums.push(n);
		}
		if (count > 0 && nums[nums.length - 1] !== count) {
			nums.push(count);
		}

		this.frameNumbers = nums;
	};

	ScfxHero.prototype._preloadFrames = function () {
		var self = this;
		var numbers = this.frameNumbers;

		function loadOne(n) {
			return global
				.fetch(self._frameUrl(n))
				.then(function (response) {
					return response.blob();
				})
				.then(function (blob) {
					return global.createImageBitmap(blob);
				})
				.then(function (bitmap) {
					self.frames[n - 1] = bitmap;
				})
				.catch(function () {
					/* Missing frame: the draw step skips it. */
				});
		}

		if (!numbers.length) {
			return;
		}

		// First usable frame unblocks the first animated paint; everything
		// else streams in behind it with bounded concurrency so the
		// connection queue never saturates.
		loadOne(numbers[0]).then(function () {
			var next = 1;
			var active = 0;

			function pump() {
				while (active < PRELOAD_CONCURRENCY && next < numbers.length) {
					(function (n) {
						active++;
						loadOne(numbers[n]).then(function () {
							active--;
							pump();
						});
					})(next);
					next++;
				}
			}

			pump();
		});
	};

	ScfxHero.prototype._renderFrame = function (progress) {
		var nums = this.frameNumbers;

		if (!nums.length) {
			return;
		}

		var pos = clamp(Math.round(progress * (nums.length - 1)), 0, nums.length - 1);
		var num = nums[pos];

		if (num === this.currentFrameIndex) {
			return;
		}

		var bitmap = this.frames[num - 1];

		if (!bitmap || !this.ctx) {
			return;
		}

		this.currentFrameIndex = num;
		this._drawToCanvas(bitmap);
	};

	ScfxHero.prototype._redrawCurrent = function () {
		var bitmap = this.frames[this.currentFrameIndex];

		if (bitmap) {
			this._drawToCanvas(bitmap);
		}
	};

	ScfxHero.prototype._syncCanvasSize = function () {
		var dpr = global.devicePixelRatio || 1;
		var cssWidth = this.canvas.clientWidth;
		var cssHeight = this.canvas.clientHeight;
		var targetWidth = Math.round(cssWidth * dpr);
		var targetHeight = Math.round(cssHeight * dpr);

		if (targetWidth < 1 || targetHeight < 1) {
			return;
		}

		if (this.canvas.width !== targetWidth || this.canvas.height !== targetHeight) {
			this.canvas.width = targetWidth;
			this.canvas.height = targetHeight;
		}

		this.canvasWidth = targetWidth;
		this.canvasHeight = targetHeight;
	};

	ScfxHero.prototype._drawToCanvas = function (bitmap) {
		var width = this.canvasWidth;
		var height = this.canvasHeight;

		if (!width || !height) {
			this._syncCanvasSize();
			width = this.canvasWidth;
			height = this.canvasHeight;

			if (!width || !height) {
				return;
			}
		}

		var zoom =
			this.config.mobileZoom && global.matchMedia(MOBILE_QUERY).matches
				? MOBILE_ZOOM
				: 1;

		var canvasRatio = width / height;
		var bitmapRatio = bitmap.width / bitmap.height;
		var dw;
		var dh;
		var dx;
		var dy;

		if (bitmapRatio > canvasRatio) {
			dh = height * zoom;
			dw = dh * bitmapRatio;
		} else {
			dw = width * zoom;
			dh = dw / bitmapRatio;
		}

		dx = (width - dw) / 2;
		dy = (height - dh) / 2;

		this.ctx.clearRect(0, 0, width, height);
		this.ctx.drawImage(bitmap, dx, dy, dw, dh);

		// First successful draw retires the poster image.
		this.root.classList.add('scfx-hero--ready');
	};

	/* Collects animated-overlay elements once so the per-frame work is a
	 * plain loop over cached refs. */
	ScfxHero.prototype._initOverlayAnim = function () {
		var container = this.root.querySelector('.scfx-anim');

		if (!container) {
			return;
		}

		var heading = container.querySelector('.scfx-hero__heading');
		var words = [].slice.call(container.querySelectorAll('.scfx-w'));
		var anim = {
			container: container,
			heading: heading,
			words: [],
			ctas: container.querySelector('.scfx-hero__ctas'),
			ctaStart: 0,
		};

		// The animation type lives in the renderer's class, single-sourced.
		var match = /scfx-anim--([a-zA-Z]+)/.exec(container.className);
		anim.type = match ? match[1] : '';

		if (!anim.type || (!words.length && !anim.ctas)) {
			return;
		}

		var stagger = words.length
			? Math.min(ANIM_STAGGER_MAX, 46 / words.length)
			: 0;

		for (var i = 0; i < words.length; i++) {
			anim.words.push({
				el: words[i],
				block: words[i].querySelector('.scfx-w__block'),
				start: ANIM_START + i * stagger,
				dx: (seededRandom(i) - 0.5) * 260,
				dy: 300 + seededRandom(i + 97.3) * 420,
				dr: (seededRandom(i + 31.7) - 0.5) * 720,
			});
		}

		// CTAs enter after the last word finishes its window.
		anim.ctaStart = ANIM_START + words.length * stagger + 4;

		this.anim = anim;
	};

	ScfxHero.prototype._updateOverlays = function (progressPct) {
		var overlays = this.root.querySelectorAll('[data-act]');

		for (var i = 0; i < overlays.length; i++) {
			var el = overlays[i];
			var start = parseFloat(el.getAttribute('data-start') || '0');
			var end = parseFloat(el.getAttribute('data-end') || '100');
			el.classList.toggle(
				'is-visible',
				progressPct >= start && progressPct <= end
			);
		}

		if (!this.anim) {
			return;
		}

		var pct = clamp(progressPct, 0, 100);
		var anim = this.anim;
		var j;
		var t;

		switch (anim.type) {
			case 'fadeUp':
				t = clamp((pct - 0) / 16, 0, 1);
				anim.container.style.opacity = String(t);
				anim.container.style.transform =
					'translateY(' + ((1 - t) * 42).toFixed(2) + 'px)';
				break;

			case 'wordRise':
				for (j = 0; j < anim.words.length; j++) {
					t = clamp((pct - anim.words[j].start) / ANIM_DURATION, 0, 1);
					anim.words[j].el.style.opacity = String(t);
					anim.words[j].el.style.transform =
						'translateY(' + ((1 - t) * 1.35).toFixed(3) + 'em)';
				}
				this._animateCtas(pct, true);
				break;

			case 'blurFocus':
				if (anim.heading) {
					t = clamp((pct - 8) / 48, 0, 1);
					anim.heading.style.opacity = String(0.25 + 0.75 * t);
					anim.heading.style.filter = 'blur(' + ((1 - t) * 14).toFixed(2) + 'px)';
					anim.heading.style.transform = 'scale(' + (0.96 + 0.04 * t).toFixed(4) + ')';
				}
				this._animateCtas(pct, false);
				break;

			case 'fall':
				for (j = 0; j < anim.words.length; j++) {
					if (!anim.words[j].block) {
						continue;
					}
					t = clamp((pct - anim.words[j].start) / ANIM_DURATION, 0, 1);
					var w = anim.words[j];
					w.block.style.opacity = String(1 - t);
					w.block.style.transform =
						'translate3d(' + (w.dx * t).toFixed(1) + 'px,' +
						(w.dy * t).toFixed(1) + 'px,0) rotate(' +
						(w.dr * t).toFixed(1) + 'deg)';
				}
				this._animateCtas(pct, true);
				break;
		}
	};

	/* CTA row entrance shared by the per-word effects (fadeUp and blurFocus
	 * handle the whole container/heading instead). */
	ScfxHero.prototype._animateCtas = function (pct, rise) {
		var ctas = this.anim.ctas;

		if (!ctas) {
			return;
		}

		var t = clamp((pct - this.anim.ctaStart) / ANIM_DURATION, 0, 1);
		ctas.style.opacity = String(t);

		if (rise && t < 1) {
			ctas.style.transform = 'translateY(' + ((1 - t) * 18).toFixed(2) + 'px)';
		} else {
			ctas.style.transform = '';
		}
	};

	global.ScrollFXHero = ScfxHero;

	function boot() {
		document.querySelectorAll('.scfx-hero[data-scfx]').forEach(function (root) {
			new ScfxHero(root).init();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})(window);
