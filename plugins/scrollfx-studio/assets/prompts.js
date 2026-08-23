/**
 * ScrollFX Studio — Video Prompts library.
 * Client-side filter/search/copy over SCFX_PROMPTS_DATA.prompts.
 */
(function () {
	'use strict';

	var data = window.SCFX_PROMPTS_DATA || {};
	var prompts = data.prompts || [];
	var app = document.getElementById('scfx-prompts-app');

	if (!app) {
		return;
	}

	var state = { query: '', industry: '' };

	function industries() {
		var seen = {};
		var list = [];
		prompts.forEach(function (p) {
			if (!seen[p.industry]) {
				seen[p.industry] = true;
				list.push(p.industry);
			}
		});
		return list.sort();
	}

	function matches(p) {
		if (state.industry && p.industry !== state.industry) {
			return false;
		}
		if (state.query) {
			var q = state.query.toLowerCase();
			if (
				p.title.toLowerCase().indexOf(q) === -1 &&
				p.text.toLowerCase().indexOf(q) === -1 &&
				p.industry.toLowerCase().indexOf(q) === -1 &&
				(p.startFrame || '').toLowerCase().indexOf(q) === -1 &&
				(p.endFrame || '').toLowerCase().indexOf(q) === -1
			) {
				return false;
			}
		}
		return true;
	}

	function renderToolbar() {
		var wrap = document.createElement('div');
		wrap.className = 'scfxp-toolbar';

		var search = document.createElement('div');
		search.className = 'scfxp-search';
		var input = document.createElement('input');
		input.type = 'search';
		input.placeholder = data.searchPlaceholder || 'Search…';
		input.setAttribute('aria-label', input.placeholder);
		input.addEventListener('input', function () {
			state.query = input.value.trim();
			renderGrid();
		});
		search.appendChild(input);

		var chips = document.createElement('div');
		chips.className = 'scfxp-chips';

		var allChip = document.createElement('span');
		allChip.className = 'scfxp-chip' + (state.industry === '' ? ' is-active' : '');
		allChip.textContent = data.allLabel || 'All';
		allChip.setAttribute('role', 'button');
		allChip.tabIndex = 0;
		allChip.addEventListener('click', function () {
			state.industry = '';
			renderChips(chips);
			renderGrid();
		});
		chips.appendChild(allChip);

		industries().forEach(function (name) {
			var chip = document.createElement('span');
			chip.className = 'scfxp-chip' + (state.industry === name ? ' is-active' : '');
			chip.textContent = name;
			chip.setAttribute('role', 'button');
			chip.tabIndex = 0;
			chip.addEventListener('click', function () {
				state.industry = state.industry === name ? '' : name;
				renderChips(chips);
				renderGrid();
			});
			chips.appendChild(chip);
		});

		wrap.appendChild(search);
		wrap.appendChild(chips);
		app.appendChild(wrap);
	}

	function renderChips(container) {
		Array.prototype.forEach.call(container.children, function (chip, i) {
			var name = i === 0 ? '' : chip.textContent;
			chip.classList.toggle('is-active', state.industry === name);
		});
	}

	function copyText(text, button) {
		function done(ok) {
			button.textContent = ok ? data.copiedLabel || 'Copied!' : 'Ctrl+C';
			button.classList.toggle('is-copied', ok);
			setTimeout(function () {
				button.textContent = data.copyLabel || 'Copy';
				button.classList.remove('is-copied');
			}, 1400);
		}

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(
				function () { done(true); },
				function () { done(fallbackCopy(text)); }
			);
		} else {
			done(fallbackCopy(text));
		}
	}

	function fallbackCopy(text) {
		var ta = document.createElement('textarea');
		ta.value = text;
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild(ta);
		ta.select();
		var ok = false;
		try {
			ok = document.execCommand('copy');
		} catch (e) {
			ok = false;
		}
		document.body.removeChild(ta);
		return ok;
	}

	function renderGrid() {
		var old = app.querySelector('.scfxp-grid');
		var countEl = app.querySelector('.scfxp-count');

		if (old) {
			old.remove();
		}
		if (countEl) {
			countEl.remove();
		}

		var visible = prompts.filter(matches);

		var count = document.createElement('span');
		count.className = 'scfxp-count';
		count.textContent = visible.length + ' / ' + prompts.length;

		var grid = document.createElement('div');
		grid.className = 'scfxp-grid';

		if (!visible.length) {
			var empty = document.createElement('div');
			empty.className = 'scfxp-empty';
			empty.textContent = data.emptyLabel || 'Nothing found.';
			grid.appendChild(empty);
		}

		visible.forEach(function (p) {
			var card = document.createElement('article');
			card.className = 'scfxp-card';

			var head = document.createElement('div');
			head.className = 'scfxp-card-head';

			var ind = document.createElement('span');
			ind.className = 'scfxp-industry';
			ind.textContent = p.industry;

			var title = document.createElement('h3');
			title.className = 'scfxp-title';
			title.textContent = p.title;

			head.appendChild(ind);
			head.appendChild(title);
			card.appendChild(head);

			/* Start Frame. */
			if (p.startFrame) {
				var sfWrap = document.createElement('div');
				sfWrap.className = 'scfxp-frame-block';
				var sfLabel = document.createElement('span');
				sfLabel.className = 'scfxp-frame-label';
				sfLabel.textContent = 'Start Frame';
				var sfText = document.createElement('p');
				sfText.className = 'scfxp-text';
				sfText.textContent = p.startFrame;
				var sfBtn = document.createElement('button');
				sfBtn.type = 'button';
				sfBtn.className = 'scfxp-copy scfxp-copy--sm';
				sfBtn.textContent = data.copyLabel || 'Copy';
				sfBtn.addEventListener('click', function () {
					copyText(p.startFrame, sfBtn);
				});
				sfWrap.appendChild(sfLabel);
				sfWrap.appendChild(sfText);
				sfWrap.appendChild(sfBtn);
				card.appendChild(sfWrap);
			}

			/* End Frame. */
			if (p.endFrame) {
				var efWrap = document.createElement('div');
				efWrap.className = 'scfxp-frame-block';
				var efLabel = document.createElement('span');
				efLabel.className = 'scfxp-frame-label';
				efLabel.textContent = 'End Frame';
				var efText = document.createElement('p');
				efText.className = 'scfxp-text';
				efText.textContent = p.endFrame;
				var efBtn = document.createElement('button');
				efBtn.type = 'button';
				efBtn.className = 'scfxp-copy scfxp-copy--sm';
				efBtn.textContent = data.copyLabel || 'Copy';
				efBtn.addEventListener('click', function () {
					copyText(p.endFrame, efBtn);
				});
				efWrap.appendChild(efLabel);
				efWrap.appendChild(efText);
				efWrap.appendChild(efBtn);
				card.appendChild(efWrap);
			}

			/* Video Prompt. */
			var vpWrap = document.createElement('div');
			vpWrap.className = 'scfxp-frame-block scfxp-frame-block--accent';
			var vpLabel = document.createElement('span');
			vpLabel.className = 'scfxp-frame-label';
			vpLabel.textContent = 'Video Prompt';
			var vpText = document.createElement('p');
			vpText.className = 'scfxp-text';
			vpText.textContent = p.text;
			var vpBtn = document.createElement('button');
			vpBtn.type = 'button';
			vpBtn.className = 'scfxp-copy';
			vpBtn.textContent = data.copyLabel || 'Copy';
			vpBtn.addEventListener('click', function () {
				copyText(p.text, vpBtn);
			});
			vpWrap.appendChild(vpLabel);
			vpWrap.appendChild(vpText);
			vpWrap.appendChild(vpBtn);
			card.appendChild(vpWrap);

			grid.appendChild(card);
		});

		countEl && app.querySelector('.scfxp-toolbar').appendChild(count);
		app.appendChild(grid);
	}

	renderToolbar();
	renderGrid();
})();
