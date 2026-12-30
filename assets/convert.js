/**
 * Conversion from the dashboard: asks the website for one post at a time.
 *
 * @package KheroaCore
 */
( function ( settings ) {
	'use strict';

	const root = document.getElementById( 'kheroa-convert' );
	if ( ! settings || ! root ) {
		return;
	}
	const text = settings.texts;
	const design = root.querySelector( '[data-section="design"]' );
	const templates = root.querySelector( '[data-section="templates"]' );
	const pages = root.querySelector( '[data-section="pages"]' );
	const number = ( value ) => Number( value ).toLocaleString( settings.locale );
	// The values go in through a function: a title can have "$&", which replace() would read as an order.
	const fill = ( pattern, ...values ) => pattern.replace( /%(?:(\d)\$)?s/g, ( all, index ) => values[ ( index || 1 ) - 1 ] );
	const list = { view: 'pending', page: 1, search: '', pages: 1 };
	let items = [];
	let busy = false;
	let stop = false;

	/** Create an element; everything inside is text or another element, never HTML. */
	function el( tag, attributes, ...children ) {
		const node = document.createElement( tag );
		Object.entries( attributes || {} ).forEach( ( [ name, value ] ) => {
			if ( 'onclick' === name ) {
				node.addEventListener( 'click', value );
			} else if ( true === value ) {
				node.setAttribute( name, '' );
			} else if ( false !== value && '' !== value ) {
				node.setAttribute( name, value );
			}
		} );
		node.append( ...children.filter( Boolean ) );
		return node;
	}

	/** Ask for a step. It always resolves: a failure is an answer with a message. */
	async function ask( step, data ) {
		const body = new URLSearchParams( { action: settings.action, nonce: settings.nonce, step, ...data } );
		try {
			const answer = await ( await fetch( settings.url, { method: 'POST', credentials: 'same-origin', body } ) ).json();
			return { ok: true === answer.success, data: answer.data || {}, message: ( answer.data && answer.data.message ) || text.failed };
		} catch ( error ) {
			return { ok: false, data: {}, message: text.failed };
		}
	}

	function notice( kind, ...children ) {
		return el( 'div', { class: 'notice inline notice-' + kind }, ...children );
	}

	/** Warning about the fonts that were not downloaded whole, if any. Each family comes with whether it failed. */
	function fontsNotice( fonts ) {
		const names = Object.keys( fonts || {} ).filter( ( name ) => fonts[ name ] );
		return names.length ? [ notice( 'warning', el( 'p', {}, fill( text.failedFonts, names.join( ', ' ) ) ) ) ] : [];
	}

	/** While something runs, nothing else can start. */
	function setBusy( value ) {
		busy = value;
		root.setAttribute( 'aria-busy', String( value ) );
		root.querySelectorAll( 'button:not([data-stop]), input' ).forEach( ( node ) => {
			node.disabled = value;
		} );
		if ( ! value ) {
			refresh();
		}
	}

	/** Which buttons can be used now. */
	function refresh() {
		const off = busy || ! settings.licensed;
		const some = pages.querySelectorAll( '[data-rows] input:checked' ).length > 0;
		design.querySelector( '[data-do="import"]' ).disabled = off;
		templates.querySelector( '[data-do="create"]' ).disabled = off || ! chosen().length;
		pages.querySelector( '[data-do="selected"]' ).disabled = off || ! some;
		pages.querySelector( '[data-do="all"]' ).disabled = off || ! pages.querySelector( '[data-rows] input' );
		pages.querySelectorAll( '[data-convert]' ).forEach( ( node ) => {
			node.disabled = off;
		} );
		pages.querySelector( '[data-go="-1"]' ).disabled = busy || list.page <= 1;
		pages.querySelector( '[data-go="1"]' ).disabled = busy || list.page >= list.pages;
	}

	/* Reports. */

	/** Add the report of a page to the one of all of them. */
	function add( total, report ) {
		Object.entries( report.elements || {} ).forEach( ( [ tag, counts ] ) => {
			total.elements[ tag ] = total.elements[ tag ] || {};
			Object.entries( counts ).forEach( ( [ status, count ] ) => {
				total.elements[ tag ][ status ] = ( total.elements[ tag ][ status ] || 0 ) + count;
			} );
		} );
		[ 'unconverted_params', 'notes' ].forEach( ( group ) => {
			Object.entries( report[ group ] || {} ).forEach( ( [ tag, values ] ) => {
				total[ group ][ tag ] = Object.assign( total[ group ][ tag ] || {}, values );
			} );
		} );
	}

	function reportView( report ) {
		const box = el( 'div', { class: 'kheroa-convert-report' } );
		[ 'unsupported', 'approximated', 'kept', 'converted' ].forEach( ( status ) => {
			const found = Object.entries( report.elements || {} ).filter( ( [ , counts ] ) => counts[ status ] );
			if ( found.length ) {
				box.append( el( 'h4', {}, text[ status ] ), el( 'ul', { class: 'kheroa-convert-tags' }, ...found.map( ( [ tag, counts ] ) => el( 'li', {}, el( 'code', {}, tag ), ' × ' + number( counts[ status ] ) ) ) ) );
			}
		} );
		[ [ 'unconverted_params', 'params', ( key, value ) => key + ': ' + value ], [ 'notes', 'notes', ( key ) => key ] ].forEach( ( [ group, title, write ] ) => {
			const found = Object.entries( report[ group ] || {} );
			if ( found.length ) {
				box.append( el( 'details', {}, el( 'summary', {}, text[ title ] ), el( 'ul', {}, ...found.map( ( [ tag, values ] ) => el( 'li', {}, el( 'code', {}, tag ), ' ' + Object.entries( values ).map( ( [ key, value ] ) => write( key, value ) ).join( ', ' ) ) ) ) ) );
			}
		} );
		return box;
	}

	/* Many posts, one after another. */

	async function runAll( section, step, todo, data ) {
		const progress = section.querySelector( '[data-progress]' );
		const bar = progress.querySelector( 'progress' );
		const result = section.querySelector( '[data-result]' );
		const total = { elements: {}, unconverted_params: {}, notes: {} };
		const errors = [];
		const fonts = {};
		let done = 0;
		stop = false;
		setBusy( true );
		result.replaceChildren();
		progress.hidden = false;
		progress.querySelector( '[data-stop]' ).disabled = false;
		bar.max = todo.length;
		for ( const [ index, item ] of todo.entries() ) {
			bar.value = index;
			progress.querySelector( '[data-step]' ).textContent = fill( text.progress, number( index + 1 ), number( todo.length ) );
			const answer = await ask( step, { id: item.id, ...data } );
			if ( answer.ok ) {
				++done;
				add( total, answer.data.report || {} );
				// A font that failed with one post can arrive with the next.
				Object.assign( fonts, answer.data.failed_fonts );
			} else {
				errors.push( el( 'li', {}, ( item.title || item.id ) + ': ' + answer.message ) );
			}
			if ( stop ) {
				break;
			}
		}
		progress.hidden = true;
		setBusy( false );
		if ( done ) {
			result.append( notice( 'success', el( 'p', {}, fill( text.finished, number( done ) ) + ( stop && done + errors.length < todo.length ? ' ' + text.stopped : '' ) ) ) );
		}
		if ( errors.length ) {
			result.append( notice( 'error', el( 'p', {}, fill( text.errors, number( errors.length ) ) ), el( 'ul', {}, ...errors ) ) );
		}
		if ( done ) {
			result.append( ...fontsNotice( fonts ), reportView( total ) );
		}
	}

	/* Design. */

	function designView( data ) {
		const fonts = Object.entries( data.fonts || {} );
		if ( ! data.colors.length && ! fonts.length && ! data.styles.length ) {
			return el( 'p', {}, text.emptyDesign );
		}
		const swatch = ( color ) => {
			const mark = el( 'i', { 'aria-hidden': 'true' } );
			mark.style.background = color.color;
			return el( 'li', {}, mark, color.name );
		};
		return el( 'div', { class: 'kheroa-convert-report' },
			data.colors.length && el( 'h4', {}, text.colors ),
			data.colors.length && el( 'ul', { class: 'kheroa-convert-colors' }, ...data.colors.map( swatch ) ),
			fonts.length && el( 'h4', {}, text.fonts ),
			fonts.length && el( 'ul', {}, ...fonts.map( ( [ name, status ] ) => el( 'li', {}, name + ' (' + ( text[ status ] || status ) + ')' ) ) ),
			data.styles.length && el( 'h4', {}, text.styles ),
			data.styles.length && el( 'p', {}, data.styles.join( ', ' ) )
		);
	}

	async function designStep( step ) {
		const result = design.querySelector( '[data-result]' );
		const parts = design.querySelector( '[data-parts]' );
		if ( 'import' === step && ! window.confirm( text.confirmDesign ) ) {
			return;
		}
		setBusy( true );
		result.replaceChildren( el( 'p', {}, text.working ) );
		const answer = await ask( step, parts && parts.checked ? { parts: 1 } : {} );
		setBusy( false );
		if ( ! answer.ok ) {
			result.replaceChildren( notice( 'error', el( 'p', {}, answer.message ) ) );
		} else if ( 'design' === step ) {
			result.replaceChildren( designView( answer.data ) );
		} else {
			result.replaceChildren( notice( 'success', el( 'p', {}, 'import' === step ? text.imported : text.undone ) ), ...fontsNotice( answer.data.failed_fonts ) );
			design.querySelector( '[data-do="undo"]' ).hidden = 'import' !== step;
		}
	}

	/* Templates. */

	/** Templates still to be created. Some only make sense in the theme ("only"). */
	function chosen( theme = templates.querySelector( '[data-theme]' ).checked ) {
		return items.filter( ( item ) => ! item.made && ( ! item.only || ( theme && item.place ) ) );
	}

	async function loadTemplates() {
		const rows = templates.querySelector( '[data-rows]' );
		rows.replaceChildren( el( 'tr', {}, el( 'td', { colspan: 5 }, text.loading ) ) );
		const answer = await ask( 'templates' );
		items = answer.data.items || [];
		rows.replaceChildren( ...items.map( ( item ) => el( 'tr', {},
			el( 'td', { class: 'kheroa-convert-main' }, item.title ),
			el( 'td', {}, el( 'code', {}, item.type ) ),
			el( 'td', {}, text[ item.kind ] ),
			el( 'td', {}, 'pattern' === item.kind ? '—' : ( item.place ? el( 'code', {}, item.place ) : text.byHand ) ),
			el( 'td', {}, item.made ? text.created : '—', item.edit && ' ', item.edit && el( 'a', { href: item.edit }, text.edit ) )
		) ) );
		if ( ! items.length ) {
			rows.append( el( 'tr', {}, el( 'td', { colspan: 5 }, answer.ok ? text.noTemplates : answer.message ) ) );
		}
		templates.querySelector( '[data-theme-option]' ).hidden = ! chosen( true ).some( ( item ) => item.place );
		refresh();
	}

	/* Pages. */

	function detail( row, ...children ) {
		if ( row.nextElementSibling && row.nextElementSibling.classList.contains( 'kheroa-convert-detail' ) ) {
			row.nextElementSibling.remove();
		}
		row.after( el( 'tr', { class: 'kheroa-convert-detail' }, el( 'td', { colspan: 5, role: 'status' }, ...children ) ) );
	}

	async function rowStep( step, item, row ) {
		if ( 'restore' === step && ! window.confirm( fill( text.confirmOne, item.title ) ) ) {
			return;
		}
		setBusy( true );
		detail( row, text.working );
		const answer = await ask( step, { id: item.id } );
		setBusy( false );
		if ( ! answer.ok ) {
			detail( row, notice( 'error', el( 'p', {}, answer.message ) ) );
		} else if ( 'preview' === step ) {
			detail( row, reportView( answer.data.report ) );
		} else {
			const done = text[ 'convert' === step ? 'done' : 'restored' ];
			await loadPages();
			pages.querySelector( '[data-result]' ).replaceChildren( notice( 'success', el( 'p', {}, item.title + ': ' + done + ' ', item.view && el( 'a', { href: item.view, target: '_blank' }, text.view ) ) ), ...fontsNotice( answer.data.failed_fonts ), ...( answer.data.report ? [ reportView( answer.data.report ) ] : [] ) );
		}
	}

	function pageRow( item ) {
		const pending = 'pending' === list.view;
		const row = el( 'tr', {} );
		const button = ( step, label ) => el( 'button', { type: 'button', class: 'button button-small', 'aria-label': label + ': ' + item.title, 'data-convert': 'convert' === step, onclick: () => rowStep( step, item, row ) }, label );
		const box = pending && el( 'input', { type: 'checkbox', value: item.id, 'data-title': item.title, 'aria-label': fill( text.select, item.title ) } );
		row.append(
			el( 'td', { class: 'check-column' }, box ),
			el( 'td', { class: 'kheroa-convert-main' }, item.edit ? el( 'a', { href: item.edit }, item.title ) : item.title ),
			el( 'td', {}, item.type ),
			el( 'td', {}, item.status ),
			el( 'td', {}, el( 'div', { class: 'kheroa-convert-actions' },
				...( pending ? [ button( 'preview', text.preview ), button( 'convert', text.convert ) ] : [ button( 'restore', text.restore ) ] ),
				item.view && el( 'a', { href: item.view, target: '_blank' }, text.view )
			) )
		);
		return row;
	}

	async function loadPages() {
		const rows = pages.querySelector( '[data-rows]' );
		const pagination = pages.querySelector( '[data-pagination]' );
		const pending = 'pending' === list.view;
		const wanted = JSON.stringify( [ list.view, list.page, list.search ] );
		if ( ! rows.children.length ) {
			rows.append( el( 'tr', {}, el( 'td', { colspan: 5 }, text.loading ) ) );
		}
		const answer = await ask( 'list', { page: list.page, search: list.search, ...( pending ? {} : { done: 1 } ) } );
		if ( wanted !== JSON.stringify( [ list.view, list.page, list.search ] ) ) {
			return; // Another view was chosen meanwhile.
		}
		const data = answer.data;
		list.pages = data.pages || 1;
		list.pending = data.pending || 0;
		if ( answer.ok && list.page > list.pages ) {
			list.page = list.pages;
			return loadPages();
		}
		rows.replaceChildren( ...( data.rows || [] ).map( pageRow ) );
		if ( ! rows.children.length ) {
			rows.append( el( 'tr', {}, el( 'td', { colspan: 5 }, answer.ok ? ( list.search ? text.noFound : ( pending ? text.noPending : text.noConverted ) ) : answer.message ) ) );
		}
		[ 'pending', 'converted' ].forEach( ( view ) => {
			pages.querySelector( '[data-count="' + view + '"]' ).textContent = answer.ok ? '(' + number( data[ view ] ) + ')' : '';
			pages.querySelector( '[data-view="' + view + '"]' ).setAttribute( 'aria-pressed', String( view === list.view ) );
		} );
		pages.querySelector( '[data-all]' ).checked = false;
		pages.querySelector( '[data-all]' ).hidden = ! pending;
		pages.querySelector( '[data-bulk]' ).hidden = ! pending;
		pagination.hidden = list.pages < 2;
		pagination.querySelector( '[data-page]' ).textContent = fill( text.page, number( list.page ), number( list.pages ) );
		refresh();
	}

	async function convertMany( todo ) {
		if ( ! todo.length || ! window.confirm( fill( text.confirmMany, number( todo.length ) ) ) ) {
			return;
		}
		await runAll( pages, 'convert', todo );
		await loadPages();
	}

	/* Events. */

	root.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest( 'button' );
		if ( ! button ) {
			return;
		}
		const step = button.dataset.do;
		if ( button.hasAttribute( 'data-stop' ) ) {
			stop = true;
			button.disabled = true;
		} else if ( [ 'design', 'import', 'undo' ].includes( step ) ) {
			designStep( step );
		} else if ( 'create' === step ) {
			await runAll( templates, 'create', chosen(), templates.querySelector( '[data-theme]' ).checked ? { theme: 1 } : {} );
			loadTemplates();
		} else if ( 'selected' === step ) {
			convertMany( [ ...pages.querySelectorAll( '[data-rows] input:checked' ) ].map( ( box ) => ( { id: box.value, title: box.dataset.title } ) ) );
		} else if ( 'all' === step ) {
			setBusy( true );
			const answer = await ask( 'ids', { search: list.search } );
			setBusy( false );
			if ( answer.ok ) {
				convertMany( answer.data.ids.map( ( id ) => ( { id } ) ) );
			} else {
				pages.querySelector( '[data-result]' ).replaceChildren( notice( 'error', el( 'p', {}, answer.message ) ) );
			}
		} else if ( button.dataset.view ) {
			Object.assign( list, { view: button.dataset.view, page: 1 } );
			loadPages();
		} else if ( button.dataset.go ) {
			list.page += Number( button.dataset.go );
			loadPages();
		}
	} );

	templates.addEventListener( 'change', refresh );

	pages.addEventListener( 'change', ( event ) => {
		if ( event.target.matches( '[data-all]' ) ) {
			pages.querySelectorAll( '[data-rows] input' ).forEach( ( box ) => {
				box.checked = event.target.checked;
			} );
		}
		refresh();
	} );

	pages.querySelector( '[data-search]' ).addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		Object.assign( list, { search: pages.querySelector( '#kheroa-convert-search' ).value.trim(), page: 1 } );
		loadPages();
	} );

	window.addEventListener( 'beforeunload', ( event ) => {
		if ( busy ) {
			event.preventDefault();
		}
	} );

	loadTemplates();
	loadPages();
}( window.kheroaConvert ) );
