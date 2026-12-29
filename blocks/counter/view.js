/* Kheroa Core counter: counts to the printed value once it scrolls into view (skipped when motion is reduced). */
( function () {
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}
	const format = ( n, el ) => {
		const parts = n.toFixed( Number( el.dataset.decimals ) ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, el.dataset.delimiter || '' );
		return parts.join( '.' );
	};
	const run = ( el ) => {
		const to = Number( el.dataset.to );
		const from = el.dataset.down ? to * 2 : 0;
		const start = performance.now();
		const box = el.closest( '.wp-block-kheroa-core-counter' );
		box.classList.add( 'is-animating' );
		const step = ( now ) => {
			const t = Math.min( 1, ( now - start ) / 1500 );
			el.textContent = format( from + ( to - from ) * ( 1 - Math.pow( 1 - t, 3 ) ), el );
			if ( t < 1 ) {
				requestAnimationFrame( step );
			}
		};
		requestAnimationFrame( step );
	};
	const observer = new IntersectionObserver( ( entries ) => {
		entries.forEach( ( entry ) => {
			if ( entry.isIntersecting ) {
				observer.unobserve( entry.target );
				run( entry.target );
			}
		} );
	}, { threshold: 0.5 } );
	document.querySelectorAll( '.wp-block-kheroa-core-counter .kheroa-counter__value' ).forEach( ( el ) => {
		el.textContent = format( el.dataset.down ? Number( el.dataset.to ) * 2 : 0, el );
		observer.observe( el );
	} );
} )();
