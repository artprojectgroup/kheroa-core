/* Kheroa Core before/after: the range input (or switch button) moves the clip of the "after" image. */
( function () {
	document.querySelectorAll( '.wp-block-kheroa-core-before-after' ).forEach( ( box ) => {
		const range = box.querySelector( '.kheroa-ba__range' );
		if ( range ) {
			range.addEventListener( 'input', () => box.style.setProperty( '--kheroa-ba', range.value + '%' ) );
		}
		const button = box.querySelector( '.kheroa-ba__switch' );
		if ( button ) {
			button.addEventListener( 'click', () => {
				const on = 'true' !== button.getAttribute( 'aria-pressed' );
				button.setAttribute( 'aria-pressed', String( on ) );
				box.style.setProperty( '--kheroa-ba', on ? '100%' : '0%' );
			} );
		}
	} );
} )();
