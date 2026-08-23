document.addEventListener( 'DOMContentLoaded', function () {
	var form = document.querySelector( '.octively-toggle-form' );
	if ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			var message = form.getAttribute( 'data-confirm' );
			if ( message && ! window.confirm( message ) ) {
				e.preventDefault();
			}
		} );
	}

	var testBtn = document.getElementById( 'octively-test-key' );
	var input = document.getElementById( 'octively-embed-key-input' );
	var result = document.getElementById( 'octively-test-key-result' );
	if ( ! testBtn || ! input || ! result || typeof octivelyAdmin === 'undefined' ) {
		return;
	}

	testBtn.addEventListener( 'click', function () {
		var key = input.value.trim();
		result.textContent = '';
		result.style.color = '';

		if ( ! key ) {
			result.textContent = octivelyAdmin.i18n.enterKeyFirst;
			result.style.color = '#a00';
			return;
		}

		testBtn.disabled = true;
		testBtn.textContent = octivelyAdmin.i18n.testing;

		// Hits the SAME public endpoint the real widget uses (widget-config),
		// directly from this browser — confirms the key resolves to a real
		// bot, AND (since widget-config now returns storeUrl) whether that
		// bot's domain lock actually matches this site. Domain lock itself is
		// still enforced server-side on the chat endpoint, not here — this is
		// a diagnostic read, not the security boundary.
		fetch( octivelyAdmin.widgetConfigUrl + '?key=' + encodeURIComponent( key ) )
			.then( function ( r ) { return r.json().then( function ( body ) { return { ok: r.ok, body: body }; } ); } )
			.then( function ( res ) {
				if ( ! res.ok || ! res.body || ! res.body.botName ) {
					result.textContent = octivelyAdmin.i18n.keyInvalid;
					result.style.color = '#a00';
					return;
				}

				var storeUrl = res.body.storeUrl || '';
				var botLabel = res.body.botName;

				if ( ! storeUrl ) {
					result.textContent = octivelyAdmin.i18n.keyValidNoDomain.replace( '%s', botLabel );
					result.style.color = '#dba617';
					return;
				}

				var storeOrigin;
				try {
					storeOrigin = new URL( storeUrl ).origin;
				} catch ( e ) {
					storeOrigin = '';
				}

				if ( storeOrigin && storeOrigin === window.location.origin ) {
					result.textContent = octivelyAdmin.i18n.keyValidMatch.replace( '%s', botLabel );
					result.style.color = '#00a32a';
				} else {
					result.textContent = octivelyAdmin.i18n.keyValidMismatch
						.replace( '%1$s', botLabel )
						.replace( '%2$s', storeUrl );
					result.style.color = '#a00';
				}
			} )
			.catch( function () {
				result.textContent = octivelyAdmin.i18n.testFailed;
				result.style.color = '#a00';
			} )
			.finally( function () {
				testBtn.disabled = false;
				testBtn.textContent = octivelyAdmin.i18n.testKey;
			} );
	} );
} );
