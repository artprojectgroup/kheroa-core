/* Kheroa Core tabs: turns the tab titles into an ARIA tab list with arrow-key navigation. */
( function () {
	document.querySelectorAll( '.wp-block-kheroa-core-tabs' ).forEach( ( box, n ) => {
		const panels = Array.from( box.children ).filter( ( el ) => el.matches( '.wp-block-kheroa-core-tab' ) );
		if ( ! panels.length ) {
			return;
		}
		const list = document.createElement( 'div' );
		list.className = 'kheroa-tabs__list';
		list.setAttribute( 'role', 'tablist' );
		if ( box.classList.contains( 'is-vertical' ) ) {
			list.setAttribute( 'aria-orientation', 'vertical' );
		}
		const tabs = panels.map( ( panel, i ) => {
			const title = panel.querySelector( ':scope > .kheroa-tab__title' );
			const id = panel.id || 'kheroa-tabs-' + n + '-' + i;
			panel.id = id;
			const tab = document.createElement( 'button' );
			tab.type = 'button';
			tab.id = id + '-tab';
			tab.className = 'kheroa-tabs__tab';
			tab.setAttribute( 'role', 'tab' );
			tab.setAttribute( 'aria-controls', id );
			tab.innerHTML = title ? title.innerHTML : String( i + 1 );
			if ( title ) {
				title.hidden = true;
			}
			panel.setAttribute( 'role', 'tabpanel' );
			panel.setAttribute( 'aria-labelledby', tab.id );
			panel.tabIndex = 0;
			list.appendChild( tab );
			return tab;
		} );
		const select = ( index, focus ) => {
			tabs.forEach( ( tab, i ) => {
				const on = i === index;
				tab.setAttribute( 'aria-selected', String( on ) );
				tab.tabIndex = on ? 0 : -1;
				panels[ i ].hidden = ! on;
			} );
			if ( focus ) {
				tabs[ index ].focus();
			}
		};
		list.addEventListener( 'click', ( event ) => {
			const tab = event.target.closest( '[role="tab"]' );
			if ( tab ) {
				select( tabs.indexOf( tab ), false );
			}
		} );
		list.addEventListener( 'keydown', ( event ) => {
			const keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
			const current = tabs.indexOf( document.activeElement );
			if ( current < 0 ) {
				return;
			}
			let next = null;
			if ( keys[ event.key ] ) {
				next = ( current + keys[ event.key ] + tabs.length ) % tabs.length;
			} else if ( 'Home' === event.key ) {
				next = 0;
			} else if ( 'End' === event.key ) {
				next = tabs.length - 1;
			}
			if ( null !== next ) {
				event.preventDefault();
				select( next, true );
			}
		} );
		box.prepend( list );
		box.classList.add( 'is-enhanced' );
		const hash = window.location.hash.slice( 1 );
		const start = panels.findIndex( ( panel ) => panel.id === hash );
		select( start > -1 ? start : 0, false );
	} );
} )();
