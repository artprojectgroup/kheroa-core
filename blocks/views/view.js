/* Kheroa Core views counter: counts this visit once per page load (works with page caching) and shows the new totals. */
( function () {
	const box = document.querySelector( '.wp-block-kheroa-core-views[data-endpoint]' );
	if ( ! box || ! window.fetch ) {
		return;
	}
	fetch( box.dataset.endpoint, { method: 'POST', credentials: 'omit' } )
		.then( ( response ) => ( response.ok ? response.json() : null ) )
		.then( ( counts ) => {
			if ( ! counts ) {
				return;
			}
			document.querySelectorAll( '.wp-block-kheroa-core-views[data-post="' + box.dataset.post + '"] [data-views]' ).forEach( ( el ) => {
				if ( undefined !== counts[ el.dataset.views ] ) {
					el.textContent = Number( counts[ el.dataset.views ] ).toLocaleString( document.documentElement.lang || undefined );
				}
			} );
		} )
		.catch( () => {} );
} )();
