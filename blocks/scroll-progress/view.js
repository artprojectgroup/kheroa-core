/* Kheroa Core scroll progress: only for browsers without scroll-driven animations. */
( function () {
	if ( window.CSS && CSS.supports( 'animation-timeline: scroll()' ) ) {
		return;
	}
	const bars = document.querySelectorAll( '.wp-block-kheroa-core-scroll-progress > span' );
	const update = () => {
		const max = document.documentElement.scrollHeight - window.innerHeight;
		const value = max > 0 ? window.scrollY / max : 0;
		bars.forEach( ( bar ) => ( bar.style.transform = 'scaleX(' + value + ')' ) );
	};
	window.addEventListener( 'scroll', update, { passive: true } );
	update();
} )();
