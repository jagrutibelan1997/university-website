( function () {
	'use strict';

	const config = window.universityTrackingConfig || {};
	const trackEndpoint = config.trackUrl || '';

	if ( ! trackEndpoint ) {
		return;
	}

	function dispatchTracking( body ) {
		try {
			if ( typeof navigator !== 'undefined' && typeof navigator.sendBeacon === 'function' ) {
				const blob = new Blob( [ body ], { type: 'application/json' } );
				const queued = navigator.sendBeacon( trackEndpoint, blob );
				if ( queued ) {
					return;
				}
			}
		} catch {
			// Fall back to keepalive fetch below.
		}

		if ( typeof window.fetch === 'function' ) {
			window
				.fetch( trackEndpoint, {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
					},
					body,
					keepalive: true,
					credentials: 'same-origin',
				} )
				.catch( () => {} );
		}
	}

	document.addEventListener( 'click', ( event ) => {
		const target = event.target instanceof Element ? event.target.closest( '[data-track]' ) : null;
		if ( ! target ) {
			return;
		}

		const rawAttr = target.getAttribute( 'data-track' );
		if ( ! rawAttr ) {
			return;
		}

		let parsed;
		try {
			parsed = JSON.parse( rawAttr );
		} catch {
			return;
		}

		if ( ! parsed || typeof parsed !== 'object' || Array.isArray( parsed ) ) {
			return;
		}

		const payload = {
			...parsed,
			page_url: window.location.href,
		};

		let serialized;
		try {
			serialized = JSON.stringify( payload );
		} catch {
			return;
		}

		dispatchTracking( serialized );
	} );
} )();
