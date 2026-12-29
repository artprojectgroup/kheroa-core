/* Kheroa Core modal: any link to "#name" opens the dialog with that id; clicking the backdrop closes it. */
( function () {
	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( 'a[href^="#"]' );
		if ( ! link || link.getAttribute( 'href' ).length < 2 ) {
			return;
		}
		const dialog = document.getElementById( decodeURIComponent( link.getAttribute( 'href' ).slice( 1 ) ) );
		if ( dialog && dialog.matches( 'dialog.wp-block-kheroa-core-modal' ) ) {
			event.preventDefault();
			dialog.showModal();
		}
	} );
	document.querySelectorAll( 'dialog.wp-block-kheroa-core-modal' ).forEach( ( dialog ) => {
		dialog.addEventListener( 'click', ( event ) => {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );
	} );
} )();
