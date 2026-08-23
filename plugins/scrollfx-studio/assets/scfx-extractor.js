/**
 * ScrollFX Studio — client-side video-to-frames extractor.
 *
 * Runs entirely in the admin's browser: no ffmpeg, no exec(), no cloud
 * upload. Seeks through the source video, draws each sampled frame to a
 * canvas at the target width, encodes WebP (JPEG fallback where the browser
 * cannot encode WebP, e.g. Safari), and hands blobs back for upload.
 *
 * Main-thread hygiene:
 * - Yields to the event loop between every frame so the editor never locks up.
 * - Encoding cost is bounded by drawing at the TARGET width, never source res.
 *
 * Exposed as window.SCFX_Extractor with two methods:
 *   SCFX_Extractor.detectWebpEncode(): Promise<boolean>
 *   SCFX_Extractor.extract(file, options, handlers): Promise<result>
 *
 * options:  { frameCount, targetWidth, quality }
 * handlers: { onPhase(phaseLabel), onProgress(done, total), shouldCancel() }
 * result:   { frames: Array<{ index, blob }>, ext, width, height }
 */
(function (global) {
	'use strict';

	function nextTick() {
		return new Promise(function (resolve) {
			global.setTimeout(resolve, 0);
		});
	}

	function loadVideo(source) {
		return new Promise(function (resolve, reject) {
			// Accepts a File/Blob (object URL is created and revoked here)
			// or a plain URL string (media-library uploads; never revoked).
			var isUrl = typeof source === 'string';
			var url = isUrl ? source : global.URL.createObjectURL(source);
			var video = document.createElement('video');

			video.muted = true;
			video.playsInline = true;
			video.preload = 'auto';

			var cleanup = function () {
				if (!isUrl) {
					global.URL.revokeObjectURL(url);
				}
			};

			video.addEventListener(
				'loadedmetadata',
				function () {
					if (!video.duration || !isFinite(video.duration) || video.duration <= 0) {
						cleanup();
						reject(new Error('Video duration could not be read.'));
						return;
					}
					resolve({ video: video, cleanup: cleanup });
				},
				{ once: true }
			);

			video.addEventListener(
				'error',
				function () {
					cleanup();
					reject(new Error('The video file could not be decoded by this browser.'));
				},
				{ once: true }
			);

			video.src = url;
		});
	}

	function seekTo(video, time) {
		return new Promise(function (resolve, reject) {
			var timer = global.setTimeout(function () {
				cleanup();
				reject(new Error('Timed out while seeking the video.'));
			}, 10000);

			function cleanup() {
				global.clearTimeout(timer);
				video.removeEventListener('seeked', onSeeked);
				video.removeEventListener('error', onError);
			}

			function onSeeked() {
				cleanup();
				resolve();
			}

			function onError() {
				cleanup();
				reject(new Error('The video failed while seeking.'));
			}

			video.addEventListener('seeked', onSeeked);
			video.addEventListener('error', onError);
			video.currentTime = Math.min(time, Math.max(video.duration - 0.05, 0));
		});
	}

	function canvasToBlob(canvas, mime, quality) {
		return new Promise(function (resolve, reject) {
			canvas.toBlob(
				function (blob) {
					if (blob) {
						resolve(blob);
					} else {
						reject(new Error('Frame encoding failed.'));
					}
				},
				mime,
				quality
			);
		});
	}

	function detectWebpEncode() {
		return canvasToBlob(document.createElement('canvas'), 'image/webp', 0.8)
			.then(function (blob) {
				return blob.type === 'image/webp';
			})
			.catch(function () {
				return false;
			});
	}

	/**
	 * Extracts frames from a video file.
	 */
	function extract(file, options, handlers) {
		handlers = handlers || {};

		var frameCount = Math.max(2, Math.min(120, options.frameCount || 60));
		var targetWidth = Math.max(320, Math.min(2560, options.targetWidth || 1280));
		var quality = Math.max(0.5, Math.min(1, (options.quality || 82) / 100));

		return detectWebpEncode().then(function (webpOk) {
			var ext = webpOk ? 'webp' : 'jpeg';
			var mime = webpOk ? 'image/webp' : 'image/jpeg';

			if (handlers.onPhase) {
				handlers.onPhase(ext === 'webp' ? 'Encoding WebP frames' : 'Encoding JPEG frames (WebP not supported here)');
			}

			return loadVideo(file).then(function (loaded) {
				var video = loaded.video;
				var cleanup = loaded.cleanup;

				var ratio = video.videoHeight / video.videoWidth;
				var outWidth = targetWidth;
				var outHeight = Math.max(2, Math.round((targetWidth * ratio) / 2) * 2);

				var canvas = document.createElement('canvas');
				canvas.width = outWidth;
				canvas.height = outHeight;
				var ctx = canvas.getContext('2d');

				var frames = [];
				var cancelled = false;

				function step(i) {
					if (handlers.shouldCancel && handlers.shouldCancel()) {
						cancelled = true;
					}

					if (cancelled) {
						return Promise.reject(new Error('cancelled'));
					}

					var t = (video.duration * i) / frameCount;

					return seekTo(video, t)
						.then(function () {
							ctx.drawImage(video, 0, 0, outWidth, outHeight);
							return canvasToBlob(canvas, mime, quality);
						})
						.then(function (blob) {
							frames.push({ index: i + 1, blob: blob });

							if (handlers.onProgress) {
								handlers.onProgress(i + 1, frameCount);
							}

							// Yield so the editor stays responsive.
							return nextTick();
						});
				}

				var chain = Promise.resolve();

				for (var i = 0; i < frameCount; i++) {
					(function (n) {
						chain = chain.then(function () {
							return step(n);
						});
					})(i);
				}

				return chain
					.then(function () {
						cleanup();
						return { frames: frames, ext: ext, width: outWidth, height: outHeight };
					})
					.catch(function (error) {
						cleanup();
						throw error;
					});
			});
		});
	}

	global.SCFX_Extractor = {
		detectWebpEncode: detectWebpEncode,
		extract: extract,
	};
})(window);
