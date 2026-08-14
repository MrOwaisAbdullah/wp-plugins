/* SpeedLine Tracking — admin Shipments page: search + sort */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var table = document.getElementById( 'sl-shipments-table' );
		if ( ! table ) {
			return;
		}

		var tbody = table.querySelector( 'tbody' );
		var rows = Array.prototype.slice.call( tbody.querySelectorAll( 'tr[data-row]' ) );
		var noResults = document.getElementById( 'sl-shipments-no-results' );

		if ( ! rows.length ) {
			return; // Only the "no cached shipments yet" placeholder row exists.
		}

		initSearch( rows, noResults );
		initSort( table, tbody, rows );
	} );

	function initSearch( rows, noResults ) {
		var input = document.getElementById( 'sl-shipments-search' );
		if ( ! input ) {
			return;
		}

		input.addEventListener( 'input', function () {
			var term = input.value.trim().toLowerCase();
			var visibleCount = 0;

			rows.forEach( function ( row ) {
				var matches = ! term || row.textContent.toLowerCase().indexOf( term ) !== -1;
				row.style.display = matches ? '' : 'none';
				if ( matches ) {
					visibleCount += 1;
				}
			} );

			if ( noResults ) {
				noResults.hidden = visibleCount > 0;
				// The visible/hidden toggle alone is silent to a screen
				// reader — announceResultCount() (below) is the only thing
				// that actually speaks the filtered count.
			}
			announceResultCount( visibleCount, rows.length );
		} );
	}

	/**
	 * Speaks the filtered row count to assistive tech via the visually-
	 * hidden aria-live region rendered in class-admin.php. Kept separate
	 * from the visible "No shipments match" paragraph (noResults above)
	 * since that one is only shown/hidden, never itself re-announced on
	 * every keystroke — a screen reader needs a live region that changes
	 * text to trigger an announcement at all.
	 */
	function announceResultCount( visibleCount, totalCount ) {
		var liveRegion = document.getElementById( 'sl-shipments-search-status' );
		if ( ! liveRegion ) {
			return;
		}
		liveRegion.textContent = visibleCount === totalCount
			? ''
			: visibleCount + ' of ' + totalCount + ' shipments shown.';
	}

	function initSort( table, tbody, rows ) {
		var headers = Array.prototype.slice.call( table.querySelectorAll( 'thead th[data-sort-key]' ) );
		var state = { key: null, dir: 1 };

		headers.forEach( function ( th ) {
			function activate() {
				var key = th.getAttribute( 'data-sort-key' );
				state.dir = state.key === key ? -state.dir : 1;
				state.key = key;

				headers.forEach( function ( otherTh ) {
					otherTh.removeAttribute( 'data-sort-active' );
					otherTh.setAttribute( 'aria-sort', 'none' );
				} );
				var ariaDir = 1 === state.dir ? 'asc' : 'desc';
				th.setAttribute( 'data-sort-active', ariaDir );
				th.setAttribute( 'aria-sort', 1 === state.dir ? 'ascending' : 'descending' );

				// Plain case-insensitive string comparison for every column,
				// dates included — the date columns are free-text ("10 Aug
				// 2026", not a strict machine format; see the plan's schema),
				// so a real chronological sort would need to parse an
				// inconsistently-formatted string, which is a good way to
				// silently mis-sort rows that don't match the assumed
				// pattern. String order groups same-month dates sensibly and
				// is always predictable; it just isn't guaranteed calendar
				// order across different months. A worthwhile follow-up if
				// that turns out to matter in practice, not assumed here.
				var sorted = rows.slice().sort( function ( a, b ) {
					var aCell = a.querySelector( '[data-col="' + key + '"]' );
					var bCell = b.querySelector( '[data-col="' + key + '"]' );
					var aVal = aCell ? aCell.textContent.trim().toLowerCase() : '';
					var bVal = bCell ? bCell.textContent.trim().toLowerCase() : '';
					return aVal.localeCompare( bVal ) * state.dir;
				} );

				sorted.forEach( function ( row ) {
					tbody.appendChild( row );
				} );
			}

			th.addEventListener( 'click', activate );
			// th is not natively focusable/activatable — tabindex="0" and
			// role="button" (set in class-admin.php's markup) make it
			// reachable by keyboard, but Enter/Space still need to be
			// wired up by hand; a <th> has no built-in activation behavior
			// the way a real <button> does.
			th.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) {
					e.preventDefault(); // Space must not also scroll the page.
					activate();
				}
			} );
		} );
	}
} )();
