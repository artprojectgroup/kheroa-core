/* Kheroa Core Lottie: loads each animation with lottie-web; motion is paused when the visitor prefers less. */
( function () {
	if ( ! window.lottie ) {
		return;
	}
	const still = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	document.querySelectorAll( '.wp-block-kheroa-core-lottie[data-src]' ).forEach( ( box ) => {
		const d = box.dataset;
		const anim = window.lottie.loadAnimation( {
			container: box.querySelector( '.kheroa-lottie__player' ),
			renderer: 'svg',
			loop: !! d.loop,
			autoplay: false,
			path: d.src,
		} );
		anim.setSpeed( Number( d.speed ) || 1 );
		anim.setDirection( d.reverse ? -1 : 1 );
		if ( still ) {
			anim.addEventListener( 'DOMLoaded', () => anim.goToAndStop( d.reverse ? anim.totalFrames - 1 : 0, true ) );
			return;
		}
		if ( 'hover' === d.trigger ) {
			box.addEventListener( 'mouseenter', () => anim.play() );
			box.addEventListener( 'mouseleave', () => anim.pause() );
		} else if ( 'click' === d.trigger ) {
			box.addEventListener( 'click', () => ( anim.isPaused ? anim.play() : anim.pause() ) );
		} else if ( 'scroll' === d.trigger ) {
			const update = () => {
				const r = box.getBoundingClientRect();
				const p = Math.min( 1, Math.max( 0, ( window.innerHeight - r.top ) / ( window.innerHeight + r.height ) ) );
				anim.goToAndStop( p * ( anim.totalFrames - 1 ), true );
			};
			anim.addEventListener( 'DOMLoaded', update );
			window.addEventListener( 'scroll', update, { passive: true } );
		} else if ( 'viewport' === d.trigger && 'IntersectionObserver' in window ) {
			new IntersectionObserver( ( entries ) => entries.forEach( ( e ) => ( e.isIntersecting ? anim.play() : anim.pause() ) ) ).observe( box );
		} else {
			anim.play();
		}
	} );
} )();
