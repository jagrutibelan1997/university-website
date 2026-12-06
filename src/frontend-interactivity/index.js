import { store, getContext } from '@wordpress/interactivity';

const cache = new Map();
let activeController = null;

function getAllowedSlugs() {
	const links = document.querySelectorAll( '.university-route-nav [data-filter-slug]' );
	return Array.from( links )
		.map( ( el ) => el.getAttribute( 'data-filter-slug' ) || '' )
		.filter( Boolean );
}

function getFilterFromLocation() {
	const allowed = getAllowedSlugs();
	const params = new URLSearchParams( window.location.search );
	const queryType = ( params.get( 'type' ) || '' ).trim().toLowerCase();

	if ( queryType && allowed.includes( queryType ) ) {
		return queryType;
	}

	const path = window.location.pathname.replace( /\/+$/, '' );
	const match = path.match( /\/programmes\/([^/]+)$/ );
	if ( match && allowed.includes( match[ 1 ] ) ) {
		return match[ 1 ];
	}

	return 'all';
}

function applyPayload( data, targetUrl, pushHistory ) {
	const gridEl = document.querySelector( '[data-university-program-grid]' );
	const breadcrumbsSlot = document.querySelector( '[data-university-breadcrumbs-slot]' );

	if ( gridEl && typeof data.cardsHtml === 'string' ) {
		gridEl.innerHTML = data.cardsHtml;
	}

	if ( breadcrumbsSlot && typeof data.breadcrumbsHtml === 'string' ) {
		breadcrumbsSlot.innerHTML = data.breadcrumbsHtml;
	}

	state.activeFilter = data.activeFilter || 'all';
	state.heading = data.heading || 'Programmes';
	state.count = Number.isFinite( Number( data.count ) ) ? Number( data.count ) : 0;
	state.statusMessage =
		state.count === 1
			? `Showing 1 programme in ${ state.heading }.`
			: `Showing ${ state.count } programmes in ${ state.heading }.`;

	if ( data.documentTitle ) {
		document.title = data.documentTitle;
	}

	if ( pushHistory && window.history?.pushState ) {
		const nextUrl = targetUrl || data.url || window.location.href;
		if ( nextUrl !== window.location.href ) {
			window.history.pushState(
				{ ...( window.history.state || {} ), filter: state.activeFilter },
				data.documentTitle || '',
				nextUrl
			);
		}
	}
}

const { state } = store( 'university/programs', {
	state: {
		get isCurrentFilter() {
			const ctx = getContext();
			return ctx?.slug === state.activeFilter ? 'page' : false;
		},
		get isFilterPressed() {
			const ctx = getContext();
			return ctx?.slug === state.activeFilter ? 'true' : 'false';
		},
		get isEmpty() {
			return ! state.isLoading && Number( state.count ) === 0;
		},
	},
	actions: {
		async filterPrograms( event ) {
			if (
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey ||
				event.button !== 0
			) {
				return;
			}

			event.preventDefault();

			const ctx = getContext();
			const slug = typeof ctx?.slug === 'string' && ctx.slug ? ctx.slug : 'all';
			const targetUrl = typeof ctx?.url === 'string' && ctx.url ? ctx.url : state.archiveUrl;

			if ( slug === state.activeFilter && ! state.isLoading ) {
				return;
			}

			await loadFilter( slug, targetUrl, true );
		},
	},
} );

async function loadFilter( slug, targetUrl, pushHistory ) {
	const allowed = getAllowedSlugs();
	const safeSlug = allowed.includes( slug ) ? slug : 'all';

	if ( cache.has( safeSlug ) ) {
		state.isLoading = false;
		applyPayload( cache.get( safeSlug ), targetUrl, pushHistory );
		return;
	}

	if ( ! state.listEndpoint || typeof window.fetch !== 'function' ) {
		if ( targetUrl ) {
			window.location.href = targetUrl;
		}
		return;
	}

	if ( activeController ) {
		activeController.abort();
	}
	activeController = new AbortController();

	state.isLoading = true;
	state.statusMessage = 'Loading programmes...';

	try {
		const sep = state.listEndpoint.includes( '?' ) ? '&' : '?';
		const requestUrl = `${ state.listEndpoint }${ sep }type=${ encodeURIComponent( safeSlug ) }`;
		const response = await window.fetch( requestUrl, {
			method: 'GET',
			credentials: 'same-origin',
			signal: activeController.signal,
		} );

		if ( ! response.ok ) {
			throw new Error( `HTTP ${ response.status }` );
		}

		const data = await response.json();
		cache.set( safeSlug, data );
		state.isLoading = false;
		applyPayload( data, targetUrl, pushHistory );
	} catch ( error ) {
		if ( error?.name === 'AbortError' ) {
			return;
		}
		state.isLoading = false;
		if ( targetUrl && pushHistory ) {
			window.location.href = targetUrl;
		}
	}
}

// Seed initial server-rendered state in cache for instant Back/Forward restoration.
const initialGrid = document.querySelector( '[data-university-program-grid]' );
const initialBreadcrumbs = document.querySelector( '[data-university-breadcrumbs-slot]' );
if ( initialGrid ) {
	cache.set( state.activeFilter || 'all', {
		activeFilter: state.activeFilter || 'all',
		heading: state.heading || 'Programmes',
		documentTitle: document.title,
		url: window.location.href,
		count: Number( state.count ) || 0,
		cardsHtml: initialGrid.innerHTML,
		breadcrumbsHtml: initialBreadcrumbs ? initialBreadcrumbs.innerHTML : '',
	} );
}

window.addEventListener( 'popstate', () => {
	const slug = getFilterFromLocation();
	loadFilter( slug, window.location.href, false );
} );
