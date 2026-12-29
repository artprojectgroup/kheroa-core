/* Kheroa Core countdown: updates the units printed by the server once a second. */
( function () {
	const sizes = { weeks: 604800, days: 86400, hours: 3600, minutes: 60, seconds: 1 };
	document.querySelectorAll( '.wp-block-kheroa-core-countdown[data-end]' ).forEach( ( box ) => {
		const end = new Date( box.dataset.end ).getTime();
		if ( Number.isNaN( end ) ) {
			return;
		}
		const cells = box.querySelectorAll( '[data-unit]' );
		const tick = () => {
			let rest = Math.max( 0, Math.floor( ( end - Date.now() ) / 1000 ) );
			cells.forEach( ( cell ) => {
				const value = Math.floor( rest / sizes[ cell.dataset.unit ] );
				rest -= value * sizes[ cell.dataset.unit ];
				cell.textContent = String( value ).padStart( 2, '0' );
			} );
			if ( end <= Date.now() ) {
				clearInterval( timer );
				if ( box.dataset.hide ) {
					box.hidden = true;
				}
			}
		};
		const timer = setInterval( tick, 1000 );
		tick();
	} );
} )();
