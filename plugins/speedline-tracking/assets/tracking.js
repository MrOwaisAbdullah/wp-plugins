/* SpeedLine Tracking — front-end shortcode behavior (Phase 2) */
( function () {
	'use strict';

	function onSubmit( event ) {
		event.preventDefault();

		var form = event.target;
		var input = form.querySelector( '.sl-tracking__input' );
		var value = input.value.trim();

		if ( ! value ) {
			return;
		}

		performLookup( form, value );
	}

	/**
	 * The actual fetch-and-render logic, pulled out of onSubmit() so the
	 * "Try Again" button in an error state (see showError()) can re-run
	 * exactly the same lookup without duplicating this chain.
	 */
	function performLookup( form, value ) {
		var result = form.parentElement.querySelector( '.sl-tracking__result' );

		setFormBusy( form, true );
		showLoading( result );

		var body = new URLSearchParams();
		body.set( 'action', 'sl_track' );
		body.set( 'nonce', window.speedlineTracking.nonce );
		body.set( 'tracking_no', value );

		fetch( window.speedlineTracking.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString()
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( response ) {
				if ( response && response.success ) {
					setFormBusy( form, false );
					renderShipment( result, response.data, value );
				} else if ( response && response.data && response.data.retry_after > 0 ) {
					// showRateLimited() manages the form's disabled state itself,
					// tied to its own countdown — don't also clear it here.
					var limitMessage = response.data.message || window.speedlineTracking.i18n.error;
					showRateLimited( form, result, response.data.retry_after, limitMessage );
				} else {
					// A well-formed response the server deliberately sent — "no
					// shipment found", "enter a tracking number" — not a failure
					// of the AJAX call itself, just an expected negative answer.
					// No retry button: retrying the identical tracking number
					// would just fail identically; editing the input and
					// resubmitting (already possible without any extra UI) is
					// the real "retry" here.
					setFormBusy( form, false );
					var message = response && response.data && response.data.message
						? response.data.message
						: window.speedlineTracking.i18n.error;
					showMessage( result, message );
				}
			} )
			.catch( function () {
				// The AJAX call itself failed (network error, non-JSON response,
				// etc.) — this is the literal "if AJAX fails" case, unlike the
				// branch above, so offer a real retry instead of just a message.
				setFormBusy( form, false );
				showError( result, window.speedlineTracking.i18n.error, function () {
					performLookup( form, value );
				} );
			} );
	}

	/**
	 * Disables the input/button while a lookup is in flight (and shows a
	 * loading state on the button itself, not just the results area) so
	 * there's no way to fire a second overlapping request by clicking twice.
	 */
	function setFormBusy( form, busy ) {
		var input = form.querySelector( '.sl-tracking__input' );
		var submit = form.querySelector( '.sl-tracking__submit' );
		input.disabled = busy;
		submit.disabled = busy;
		submit.classList.toggle( 'is-loading', busy );
	}

	function renderShipment( container, shipment, trackingNo ) {
		var i18n = window.speedlineTracking.i18n;
		var steps = [
			{ label: i18n.stepRegistered, date: '' },
			{ label: i18n.stepChina, date: shipment.china_date },
			{ label: i18n.stepPakistan, date: shipment.pak_date }
		];

		// "pending" means only the first step (Registered) is reached yet;
		// "china"/"pakistan" reach further. Anything unrecognized falls back
		// to just the first step rather than guessing.
		var reachedIndex = { pending: 0, china: 1, pakistan: 2 };
		var currentIndex = Object.prototype.hasOwnProperty.call( reachedIndex, shipment.status )
			? reachedIndex[ shipment.status ]
			: 0;

		// The connecting line between two dots is its own signal, separate
		// from "is this step's own dot reached" — a line should only read as
		// fully filled once BOTH ends are reached, not just the one it starts
		// from (that was the original bug: China reached, Pakistan not, but
		// the China→Pakistan line still rendered fully filled).
		//
		// Driven by `status` alone, not date presence: staff pre-fill planned/
		// estimated dates (a future pak_date entered while still in transit
		// through China, for example) ahead of the leg actually completing,
		// so "this date field has a value" is not proof the step happened —
		// only the status field is. An earlier version of this trusted a
		// present date as a fallback signal and re-introduced the exact same
		// bug via a different path (a pre-filled future pak_date made the
		// line render fully filled early) — status is the only source of
		// truth for "reached", full stop.
		var lineFill = [
			currentIndex >= 1 ? 'full' : 'none',
			currentIndex >= 2 ? 'full' : ( currentIndex >= 1 ? 'half' : 'none' )
		];

		clearContainer( container );

		var heading = document.createElement( 'p' );
		heading.className = 'sl-tracking__result-heading';
		heading.textContent = i18n.trackingLabel + ' ' + trackingNo;
		container.appendChild( heading );

		var summary = document.createElement( 'p' );
		summary.className = 'sl-tracking__summary';
		summary.textContent = summaryFor( shipment.status );
		container.appendChild( summary );

		var list = document.createElement( 'ol' );
		list.className = 'sl-tracking__steps';

		steps.forEach( function ( step, index ) {
			var li = document.createElement( 'li' );
			var classes = [ 'sl-tracking__step' ];
			if ( index <= currentIndex ) {
				classes.push( 'is-complete' );
			}
			if ( 'full' === lineFill[ index ] ) {
				classes.push( 'is-line-full' );
			} else if ( 'half' === lineFill[ index ] ) {
				classes.push( 'is-line-half' );
			}
			li.className = classes.join( ' ' );

			var label = document.createElement( 'span' );
			label.className = 'sl-tracking__step-label';
			label.textContent = step.label;
			li.appendChild( label );

			if ( index <= currentIndex && step.date ) {
				var date = document.createElement( 'span' );
				date.className = 'sl-tracking__step-date';
				// Only China/Pakistan steps carry a date at all (Registered
				// has no date column in the sheet), so the "Arrived" label
				// is unambiguous here — it's never applied to a dateless step.
				date.textContent = i18n.arrivedLabel + ' ' + step.date;
				li.appendChild( date );
			}

			list.appendChild( li );
		} );

		container.appendChild( list );

		if ( shipment.notes ) {
			var notesBox = document.createElement( 'div' );
			notesBox.className = 'sl-tracking__notes';

			var notesLabel = document.createElement( 'span' );
			notesLabel.className = 'sl-tracking__notes-label';
			notesLabel.textContent = i18n.notesLabel;
			notesBox.appendChild( notesLabel );

			var notesText = document.createElement( 'p' );
			notesText.className = 'sl-tracking__notes-text';
			notesText.textContent = shipment.notes;
			notesBox.appendChild( notesText );

			container.appendChild( notesBox );
		}
	}

	/**
	 * A plain-language one-line summary of where the shipment stands, to sit
	 * above the step indicator — the dots communicate progress at a glance,
	 * this says the same thing in words for anyone who wants it spelled out.
	 */
	function summaryFor( status ) {
		var i18n = window.speedlineTracking.i18n;
		var map = {
			pending: i18n.summaryPending,
			china: i18n.summaryChina,
			pakistan: i18n.summaryPakistan
		};
		return Object.prototype.hasOwnProperty.call( map, status ) ? map[ status ] : i18n.summaryPending;
	}

	function showLoading( container ) {
		clearContainer( container );
		var p = document.createElement( 'p' );
		p.className = 'sl-tracking__message';

		var spinner = document.createElement( 'span' );
		spinner.className = 'sl-tracking__spinner';
		spinner.setAttribute( 'aria-hidden', 'true' );
		p.appendChild( spinner );

		p.appendChild( document.createTextNode( window.speedlineTracking.i18n.loading ) );
		container.appendChild( p );
	}

	function showMessage( container, message ) {
		clearContainer( container );
		var p = document.createElement( 'p' );
		p.className = 'sl-tracking__message';
		p.textContent = message;
		container.appendChild( p );
	}

	/**
	 * Like showMessage(), but for a genuine AJAX failure — adds a "Try Again"
	 * button that re-runs the exact same lookup, since (unlike a plain
	 * "not found" result) retrying a network blip has a real chance of
	 * succeeding the second time.
	 */
	function showError( container, message, onRetry ) {
		clearContainer( container );

		var p = document.createElement( 'p' );
		p.className = 'sl-tracking__message sl-tracking__message--error';
		p.textContent = message;
		container.appendChild( p );

		var retryButton = document.createElement( 'button' );
		retryButton.type = 'button';
		retryButton.className = 'sl-tracking__retry';
		retryButton.textContent = window.speedlineTracking.i18n.tryAgain;
		retryButton.addEventListener( 'click', onRetry );
		container.appendChild( retryButton );
	}

	/**
	 * Shows a live countdown to when the rate limit resets, and disables the
	 * form for the duration so there's no point mashing Track while blocked
	 * (blocked attempts don't count against the limit server-side either way,
	 * but there's nothing to gain from letting someone keep firing them).
	 *
	 * @param {HTMLFormElement} form           The form to disable/re-enable.
	 * @param {HTMLElement}     container      The .sl-tracking__result to render into.
	 * @param {number}          retryAfterSecs Seconds until the window resets.
	 * @param {string}          limitMessage   Server-provided message stating the
	 *                                         actual limit (e.g. "You've reached
	 *                                         the limit of 20 lookups per hour."),
	 *                                         so the number stays in one place
	 *                                         (the RATE_LIMIT constant in
	 *                                         class-ajax.php) instead of being
	 *                                         duplicated into JS-only copy.
	 */
	function showRateLimited( form, container, retryAfterSecs, limitMessage ) {
		var i18n = window.speedlineTracking.i18n;
		var input = form.querySelector( '.sl-tracking__input' );
		var submit = form.querySelector( '.sl-tracking__submit' );

		// A previous countdown on this same form (e.g. a second blocked
		// attempt before the first one finished ticking down) must not keep
		// running in the background updating a paragraph that's about to be
		// replaced — clear it before starting the new one.
		if ( form._slRateLimitTimer ) {
			clearInterval( form._slRateLimitTimer );
		}

		clearContainer( container );
		var p = document.createElement( 'p' );
		p.className = 'sl-tracking__message';
		container.appendChild( p );

		input.disabled = true;
		submit.disabled = true;

		var remaining = retryAfterSecs;

		function render() {
			if ( remaining <= 0 ) {
				p.textContent = i18n.rateLimitReady;
				input.disabled = false;
				submit.disabled = false;
				clearInterval( form._slRateLimitTimer );
				form._slRateLimitTimer = null;
				return;
			}
			p.textContent = limitMessage + ' ' + i18n.rateLimitPrefix + ' ' + formatDuration( remaining ) + '.';
		}

		render();
		form._slRateLimitTimer = setInterval( function () {
			remaining -= 1;
			render();
		}, 1000 );
	}

	/**
	 * Formats a duration in seconds as "MM:SS" (the rate-limit window is a
	 * fixed hour, so this never needs to go past 59:59).
	 */
	function formatDuration( totalSeconds ) {
		var minutes = Math.floor( totalSeconds / 60 );
		var seconds = totalSeconds % 60;
		return minutes + ':' + ( seconds < 10 ? '0' : '' ) + seconds;
	}

	function clearContainer( container ) {
		while ( container.firstChild ) {
			container.removeChild( container.firstChild );
		}
	}

	/**
	 * Formats a Unix timestamp (seconds) as "X minutes/hours/days ago",
	 * matching the style of WordPress's own human_time_diff(). Kept as a
	 * small hand-rolled formatter (rather than Intl.RelativeTimeFormat) so
	 * the wording matches the PHP-rendered initial string exactly and the
	 * unit labels stay translatable via the existing i18n object.
	 */
	function formatAgo( unixSeconds ) {
		var i18n = window.speedlineTracking.i18n;
		var diff = Math.max( 0, Math.floor( Date.now() / 1000 ) - unixSeconds );

		if ( diff < 60 ) {
			return i18n.justNow;
		}

		var minutes = Math.floor( diff / 60 );
		if ( minutes < 60 ) {
			return pluralize( minutes, i18n.minute, i18n.minutes ) + ' ' + i18n.ago;
		}

		var hours = Math.floor( minutes / 60 );
		if ( hours < 24 ) {
			return pluralize( hours, i18n.hour, i18n.hours ) + ' ' + i18n.ago;
		}

		var days = Math.floor( hours / 24 );
		return pluralize( days, i18n.day, i18n.days ) + ' ' + i18n.ago;
	}

	function pluralize( count, singular, plural ) {
		return count + ' ' + ( 1 === count ? singular : plural );
	}

	/**
	 * The PHP-rendered "Last updated X ago" text is only ever computed once,
	 * at page load — it doesn't know time has passed unless something
	 * refreshes it. This re-derives it client-side from the raw timestamp
	 * every 30s so it keeps ticking forward for as long as the page is open,
	 * instead of looking frozen (or, worse, wrong, on a page-cached site).
	 */
	function startUpdatedTicker() {
		var nodes = document.querySelectorAll( '.sl-tracking__updated[data-last-sync]' );
		if ( ! nodes.length ) {
			return;
		}

		function tick() {
			nodes.forEach( function ( node ) {
				var timestamp = parseInt( node.getAttribute( 'data-last-sync' ), 10 );
				if ( ! timestamp ) {
					return;
				}
				node.textContent = window.speedlineTracking.i18n.lastUpdatedPrefix + ' ' + formatAgo( timestamp ) + '.';
			} );
		}

		tick();
		setInterval( tick, 30000 );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var forms = document.querySelectorAll( '.sl-tracking__form' );
		forms.forEach( function ( form ) {
			form.addEventListener( 'submit', onSubmit );
		} );

		startUpdatedTicker();
	} );
} )();
