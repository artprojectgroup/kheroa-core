/* Kheroa Core carousel arrows: scroll the gallery or the list by one slide. */
( function () {
	document.querySelectorAll( '.kheroa-carousel-nav' ).forEach( ( gallery ) => {
		const wrap = document.createElement( 'div' );
		wrap.className = 'kheroa-carousel-wrap';
		gallery.parentNode.insertBefore( wrap, gallery );
		wrap.appendChild( gallery );
		const step = ( dir ) => {
			const slide = gallery.classList.contains( 'wp-block-gallery' ) ? gallery.querySelector( '.wp-block-image' ) : gallery.firstElementChild;
			gallery.scrollBy( { left: dir * ( slide ? slide.getBoundingClientRect().width : gallery.clientWidth ), behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		};
		[ [ 'prev', -1, '‹', window.kheroaCarousel ? window.kheroaCarousel.prev : 'Previous' ], [ 'next', 1, '›', window.kheroaCarousel ? window.kheroaCarousel.next : 'Next' ] ].forEach( ( [ name, dir, glyph, label ] ) => {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'kheroa-carousel-' + name;
			button.setAttribute( 'aria-label', label );
			button.textContent = glyph;
			button.addEventListener( 'click', () => step( dir ) );
			wrap.appendChild( button );
		} );
		// Nothing to scroll, no arrows.
		new ResizeObserver( () => wrap.classList.toggle( 'kheroa-carousel-still', gallery.scrollWidth <= gallery.clientWidth + 1 ) ).observe( gallery );
	} );
} )();
