/**
 * Editor for the Kheroa Core blocks (no build step, WordPress globals only).
 *
 * The block definitions come from block.json on the server. Settings are
 * built from the attributes with native controls; blocks without inner
 * blocks are previewed with their real server render.
 */
( function ( wp ) {
	const { registerBlockType, getBlockType } = wp.blocks;
	const { useBlockProps, useInnerBlocksProps, InnerBlocks, InspectorControls, MediaUpload, MediaUploadCheck, RichTextToolbarButton } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, ToggleControl, SelectControl, RangeControl, Button, Placeholder, Popover } = wp.components;
	const { createElement: el, Fragment, useState } = wp.element;
	const { __ } = wp.i18n;
	const ServerSideRender = wp.serverSideRender;

	const labels = {
		end: __( 'End date and time (YYYY-MM-DD HH:MM)', 'kheroa-core' ),
		timezone: __( 'Time zone', 'kheroa-core' ),
		showWeeks: __( 'Show weeks', 'kheroa-core' ),
		heading: __( 'Heading', 'kheroa-core' ),
		subheading: __( 'Subheading', 'kheroa-core' ),
		linkText: __( 'Link text', 'kheroa-core' ),
		linkUrl: __( 'Link', 'kheroa-core' ),
		linkTarget: __( 'Open link in a new tab', 'kheroa-core' ),
		hideWhenEnded: __( 'Hide when the time is up', 'kheroa-core' ),
		justify: __( 'Alignment', 'kheroa-core' ),
		direction: __( 'Direction', 'kheroa-core' ),
		minHeight: __( 'Minimum height', 'kheroa-core' ),
		beforeLabel: __( 'Before label', 'kheroa-core' ),
		afterLabel: __( 'After label', 'kheroa-core' ),
		beforeAlt: __( 'Before image alternative text', 'kheroa-core' ),
		afterAlt: __( 'After image alternative text', 'kheroa-core' ),
		imageAlt: __( 'Alternative text', 'kheroa-core' ),
		offset: __( 'Starting position (%)', 'kheroa-core' ),
		orientation: __( 'Orientation', 'kheroa-core' ),
		mode: __( 'Mode', 'kheroa-core' ),
		points: __( 'Points (JSON: x, y, title, text, link)', 'kheroa-core' ),
		name: __( 'Name (links to #name open it)', 'kheroa-core' ),
		title: __( 'Title', 'kheroa-core' ),
		size: __( 'Size', 'kheroa-core' ),
		value: __( 'Value', 'kheroa-core' ),
		prefix: __( 'Text before the number', 'kheroa-core' ),
		unit: __( 'Unit', 'kheroa-core' ),
		unitPosition: __( 'Unit position', 'kheroa-core' ),
		delimiter: __( 'Thousands separator', 'kheroa-core' ),
		label: __( 'Label', 'kheroa-core' ),
		shape: __( 'Shape', 'kheroa-core' ),
		filledColor: __( 'Filled colour (CSS)', 'kheroa-core' ),
		unfilledColor: __( 'Unfilled colour (CSS)', 'kheroa-core' ),
		max: __( 'Maximum', 'kheroa-core' ),
		showValue: __( 'Show value', 'kheroa-core' ),
		striped: __( 'Striped', 'kheroa-core' ),
		vertical: __( 'Vertical tabs', 'kheroa-core' ),
		text: __( 'Text', 'kheroa-core' ),
		path: __( 'Path', 'kheroa-core' ),
		url: __( 'Link', 'kheroa-core' ),
		startOffset: __( 'Start offset (%)', 'kheroa-core' ),
		position: __( 'Position', 'kheroa-core' ),
		height: __( 'Height', 'kheroa-core' ),
		color: __( 'Colour (CSS)', 'kheroa-core' ),
		flip: __( 'Flip horizontally', 'kheroa-core' ),
		repeat: __( 'Repeat', 'kheroa-core' ),
		networks: __( 'Networks (JSON list)', 'kheroa-core' ),
		tagline: __( 'Tagline', 'kheroa-core' ),
		description: __( 'Description', 'kheroa-core' ),
		levels: __( 'Heading levels (JSON list)', 'kheroa-core' ),
		ordered: __( 'Numbered list', 'kheroa-core' ),
		progressColor: __( 'Bar colour (CSS)', 'kheroa-core' ),
		trackColor: __( 'Track colour (CSS)', 'kheroa-core' ),
		show: __( 'Counters (JSON list: total, today)', 'kheroa-core' ),
		separator: __( 'Separator', 'kheroa-core' ),
		labels: __( 'Show labels', 'kheroa-core' ),
		rating: __( 'Rating', 'kheroa-core' ),
		showText: __( 'Show text', 'kheroa-core' ),
		type: __( 'Type', 'kheroa-core' ),
		datasets: __( 'Data sets (JSON: label, values, colors)', 'kheroa-core' ),
		legend: __( 'Legend', 'kheroa-core' ),
		xLabel: __( 'Category axis label', 'kheroa-core' ),
		yLabel: __( 'Value axis label', 'kheroa-core' ),
		src: __( 'Lottie JSON file URL', 'kheroa-core' ),
		loop: __( 'Loop', 'kheroa-core' ),
		trigger: __( 'Play', 'kheroa-core' ),
		speed: __( 'Speed', 'kheroa-core' ),
		reverse: __( 'Play backwards', 'kheroa-core' ),
		maxWidth: __( 'Maximum width', 'kheroa-core' ),
		postType: __( 'Post type', 'kheroa-core' ),
		number: __( 'Number of items', 'kheroa-core' ),
		showDate: __( 'Show date', 'kheroa-core' ),
		form: __( 'Form', 'kheroa-core' ),
		redirect: __( 'Redirect to (URL)', 'kheroa-core' ),
		sidebar: __( 'Widget area ID', 'kheroa-core' ),
		homeLabel: __( 'Home label', 'kheroa-core' ),
	};

	const options = {
		timezone: [ [ 'site', __( 'Site time zone', 'kheroa-core' ) ], [ 'user', __( 'Visitor time zone', 'kheroa-core' ) ] ],
		justify: [ [ '', __( 'Center', 'kheroa-core' ) ], [ 'left', __( 'Left', 'kheroa-core' ) ], [ 'right', __( 'Right', 'kheroa-core' ) ], [ 'space-between', __( 'Space between', 'kheroa-core' ) ] ],
		direction: [ [ 'right', __( 'Right', 'kheroa-core' ) ], [ 'left', __( 'Left', 'kheroa-core' ) ], [ 'up', __( 'Up', 'kheroa-core' ) ], [ 'down', __( 'Down', 'kheroa-core' ) ] ],
		orientation: [ [ 'horizontal', __( 'Horizontal', 'kheroa-core' ) ], [ 'vertical', __( 'Vertical', 'kheroa-core' ) ] ],
		mode: [ [ 'slider', __( 'Slider', 'kheroa-core' ) ], [ 'switch', __( 'Switch', 'kheroa-core' ) ] ],
		size: [ [ 'small', __( 'Small', 'kheroa-core' ) ], [ 'large', __( 'Large', 'kheroa-core' ) ] ],
		unitPosition: [ [ 'suffix', __( 'After', 'kheroa-core' ) ], [ 'prefix', __( 'Before', 'kheroa-core' ) ] ],
		shape: {
			'kheroa-core/counter': [ [ 'box', __( 'Number', 'kheroa-core' ) ], [ 'circle', __( 'Circle', 'kheroa-core' ) ] ],
			'kheroa-core/shape-divider': [ 'triangle', 'bigtriangle', 'slant', 'rounded-split', 'curved', 'big-half-circle', 'horizon', 'hills', 'hills_opacity', 'waves', 'waves_opacity', 'clouds', 'pyramids', 'paper', 'grunge', 'circles', 'squares' ].map( ( v ) => [ v, v.replace( /[-_]/g, ' ' ) ] ),
		},
		path: [ 'wave_1', 'wave_2', 'arc', 'arc_bottom', 'circle', 'oval', 'star', 'heart' ].map( ( v ) => [ v, v.replace( '_', ' ' ) ] ),
		position: {
			'kheroa-core/shape-divider': [ [ 'bottom', __( 'Bottom edge', 'kheroa-core' ) ], [ 'top', __( 'Top edge', 'kheroa-core' ) ] ],
			'kheroa-core/scroll-progress': [ [ 'flow', __( 'In the content', 'kheroa-core' ) ], [ 'top', __( 'Fixed at the top', 'kheroa-core' ) ], [ 'bottom', __( 'Fixed at the bottom', 'kheroa-core' ) ] ],
		},
		type: [ [ 'bar', __( 'Bars', 'kheroa-core' ) ], [ 'horizontalBar', __( 'Horizontal bars', 'kheroa-core' ) ], [ 'line', __( 'Lines', 'kheroa-core' ) ], [ 'area', __( 'Area', 'kheroa-core' ) ], [ 'pie', __( 'Pie', 'kheroa-core' ) ], [ 'doughnut', __( 'Doughnut', 'kheroa-core' ) ], [ 'polarArea', __( 'Polar area', 'kheroa-core' ) ] ],
		legend: [ [ 'top', __( 'Top', 'kheroa-core' ) ], [ 'bottom', __( 'Bottom', 'kheroa-core' ) ], [ 'off', __( 'Hidden', 'kheroa-core' ) ] ],
		trigger: [ [ 'autoplay', __( 'Automatically', 'kheroa-core' ) ], [ 'viewport', __( 'When visible', 'kheroa-core' ) ], [ 'hover', __( 'On hover', 'kheroa-core' ) ], [ 'click', __( 'On click', 'kheroa-core' ) ], [ 'scroll', __( 'With scrolling', 'kheroa-core' ) ] ],
		form: [ [ 'login', __( 'Log in', 'kheroa-core' ) ], [ 'register', __( 'Register', 'kheroa-core' ) ], [ 'lostpassword', __( 'Lost password', 'kheroa-core' ) ] ],
	};

	const templates = {
		'kheroa-core/flip-box': [ [ 'core/group', { metadata: { name: __( 'Front', 'kheroa-core' ) } }, [ [ 'core/heading', {} ] ] ], [ 'core/group', { metadata: { name: __( 'Back', 'kheroa-core' ) } }, [ [ 'core/paragraph', {} ] ] ] ],
		'kheroa-core/modal': [ [ 'core/paragraph', {} ] ],
		'kheroa-core/tabs': [ [ 'kheroa-core/tab', {} ], [ 'kheroa-core/tab', {} ] ],
		'kheroa-core/tab': [ [ 'core/paragraph', {} ] ],
	};

	const field = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };

	/** Media picker for an "xId"/"xUrl" attribute pair. */
	function mediaControl( prefix, a, set ) {
		const id = prefix + 'Id';
		const url = prefix + 'Url';
		const alt = prefix + 'Alt';
		const title = { before: __( 'Before image', 'kheroa-core' ), after: __( 'After image', 'kheroa-core' ), image: __( 'Image', 'kheroa-core' ) }[ prefix ];
		return el(
			MediaUploadCheck,
			{ key: prefix },
			el( MediaUpload, {
				allowedTypes: [ 'image' ],
				value: a[ id ],
				onSelect: ( media ) => set( { [ id ]: media.id, [ url ]: media.url, [ alt ]: a[ alt ] || media.alt || '' } ),
				render: ( { open } ) =>
					el(
						'div',
						{ className: 'kheroa-editor-media' },
						el( 'p', null, title ),
						a[ url ] ? el( 'img', { src: a[ url ], alt: '', style: { maxWidth: '100%', display: 'block', marginBottom: '8px' } } ) : null,
						el( Button, { variant: 'secondary', onClick: open }, a[ url ] ? __( 'Replace', 'kheroa-core' ) : __( 'Choose image', 'kheroa-core' ) )
					),
			} )
		);
	}

	/** JSON text area for array attributes; keeps the text until it parses. */
	function JsonControl( { label, value, onChange } ) {
		const [ text, setText ] = useState( JSON.stringify( value, null, 1 ) );
		const [ error, setError ] = useState( false );
		return el( TextareaControl, {
			label,
			value: text,
			rows: 6,
			help: error ? __( 'Not valid JSON yet.', 'kheroa-core' ) : undefined,
			onChange: ( v ) => {
				setText( v );
				try {
					const parsed = JSON.parse( v );
					if ( Array.isArray( parsed ) ) {
						setError( false );
						onChange( parsed );
						return;
					}
				} catch ( e ) {}
				setError( true );
			},
			__nextHasNoMarginBottom: true,
		} );
	}

	function controls( name, attributes, a, set ) {
		const out = [];
		const media = [];
		Object.keys( attributes ).forEach( ( key ) => {
			const def = attributes[ key ];
			if ( /Id$/.test( key ) && attributes[ key.replace( /Id$/, 'Url' ) ] ) {
				media.push( key.replace( /Id$/, '' ) );
				return;
			}
			if ( /Url$/.test( key ) && attributes[ key.replace( /Url$/, 'Id' ) ] ) {
				return;
			}
			if ( ! labels[ key ] || [ 'lock', 'metadata', 'className', 'anchor', 'style' ].includes( key ) ) {
				return;
			}
			const label = labels[ key ];
			let opts = options[ key ];
			if ( opts && ! Array.isArray( opts ) ) {
				opts = opts[ name ];
			}
			if ( 'linkTarget' === key ) {
				out.push( el( ToggleControl, { key, label, checked: '_blank' === a[ key ], onChange: ( v ) => set( { [ key ]: v ? '_blank' : '' } ), __nextHasNoMarginBottom: true } ) );
			} else if ( opts ) {
				out.push( el( SelectControl, { key, label, value: a[ key ], options: opts.map( ( o ) => ( { value: o[ 0 ], label: o[ 1 ] } ) ), onChange: ( v ) => set( { [ key ]: v } ), ...field } ) );
			} else if ( 'boolean' === def.type ) {
				out.push( el( ToggleControl, { key, label, checked: !! a[ key ], onChange: ( v ) => set( { [ key ]: v } ), __nextHasNoMarginBottom: true } ) );
			} else if ( 'number' === def.type && [ 'offset', 'startOffset' ].includes( key ) ) {
				out.push( el( RangeControl, { key, label, value: a[ key ], min: 0, max: 100, onChange: ( v ) => set( { [ key ]: v || 0 } ), ...field } ) );
			} else if ( 'number' === def.type ) {
				out.push( el( TextControl, { key, label, type: 'number', value: a[ key ], onChange: ( v ) => set( { [ key ]: '' === v ? 0 : Number( v ) } ), ...field } ) );
			} else if ( 'array' === def.type ) {
				out.push( el( JsonControl, { key, label, value: a[ key ], onChange: ( v ) => set( { [ key ]: v } ) } ) );
			} else if ( [ 'text', 'description', 'label' ].includes( key ) && 'kheroa-core/text-path' !== name ) {
				out.push( el( TextareaControl, { key, label, value: a[ key ], onChange: ( v ) => set( { [ key ]: v } ), __nextHasNoMarginBottom: true } ) );
			} else {
				out.push( el( TextControl, { key, label, value: a[ key ], type: /url$|Url$|^src$|^redirect$/.test( key ) ? 'url' : 'text', onChange: ( v ) => set( { [ key ]: v } ), ...field } ) );
			}
		} );
		return media.map( ( prefix ) => mediaControl( prefix, a, set ) ).concat( out );
	}

	function makeEdit( name ) {
		const inner = !! templates[ name ];
		return function Edit( { attributes: a, setAttributes } ) {
			const type = getBlockType( name );
			const attributes = type.attributes || {};
			const settings = controls( name, attributes, a, setAttributes );
			const panel = settings.length ? el( InspectorControls, null, el( PanelBody, { title: __( 'Settings', 'kheroa-core' ) }, el( 'div', { style: { display: 'grid', gap: '16px' } }, settings ) ) ) : null;
			if ( inner ) {
				const blockProps = useBlockProps( { className: 'kheroa-editor-inner' } );
				const innerProps = useInnerBlocksProps( blockProps, {
					template: templates[ name ],
					allowedBlocks: 'kheroa-core/tabs' === name ? [ 'kheroa-core/tab' ] : undefined,
					renderAppender: 'kheroa-core/tabs' === name ? InnerBlocks.ButtonBlockAppender : undefined,
				} );
				const caption = 'kheroa-core/tab' === name ? a.title : 'kheroa-core/modal' === name ? ( a.title || a.name ) : '';
				return el(
					Fragment,
					null,
					panel,
					el( 'div', innerProps, caption ? el( 'p', { className: 'kheroa-editor-caption' }, ( 'kheroa-core/modal' === name ? '#' + a.name + ' · ' : '' ) + caption ) : null, innerProps.children )
				);
			}
			const blockProps = useBlockProps();
			return el(
				Fragment,
				null,
				panel,
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: name,
						attributes: a,
						skipBlockSupportAttributes: true,
						EmptyResponsePlaceholder: () => el( Placeholder, { label: type.title, instructions: __( 'Nothing to show yet: fill in the settings in the sidebar.', 'kheroa-core' ) } ),
					} )
				)
			);
		};
	}

	[ 'countdown', 'flip-box', 'before-after', 'hotspots', 'modal', 'counter', 'progress', 'tabs', 'tab', 'text-path', 'shape-divider', 'share', 'toc', 'scroll-progress', 'views', 'rating', 'chart', 'lottie', 'ticker', 'login', 'widget-area', 'breadcrumbs' ].forEach( ( slug ) => {
		const name = 'kheroa-core/' + slug;
		registerBlockType( name, {
			edit: makeEdit( name ),
			save: templates[ name ] ? () => el( InnerBlocks.Content ) : () => null,
		} );
	} );

	/* Tooltip format: <span class="kheroa-tip" data-tip="…" tabindex="0">. */
	const { registerFormatType, applyFormat, removeFormat, getActiveFormat } = wp.richText;
	registerFormatType( 'kheroa-core/tooltip', {
		title: __( 'Tooltip', 'kheroa-core' ),
		tagName: 'span',
		className: 'kheroa-tip',
		attributes: { tip: 'data-tip', tabindex: 'tabindex' },
		edit( { isActive, value, onChange, contentRef } ) {
			const [ open, setOpen ] = useState( false );
			const active = getActiveFormat( value, 'kheroa-core/tooltip' );
			const [ text, setText ] = useState( '' );
			return el(
				Fragment,
				null,
				el( RichTextToolbarButton, {
					icon: 'admin-comments',
					title: __( 'Tooltip', 'kheroa-core' ),
					isActive,
					onClick: () => {
						setText( active ? active.attributes.tip : '' );
						setOpen( true );
					},
				} ),
				open
					? el(
						Popover,
						{ anchor: contentRef.current, onClose: () => setOpen( false ), placement: 'bottom' },
						el(
							'div',
							{ style: { padding: '12px', minWidth: '260px', display: 'grid', gap: '8px' } },
							el( TextareaControl, { label: __( 'Tooltip text', 'kheroa-core' ), value: text, onChange: setText, __nextHasNoMarginBottom: true } ),
							el(
								'div',
								{ style: { display: 'flex', gap: '8px' } },
								el( Button, { variant: 'primary', onClick: () => {
									onChange( text ? applyFormat( value, { type: 'kheroa-core/tooltip', attributes: { tip: text, tabindex: '0' } } ) : removeFormat( value, 'kheroa-core/tooltip' ) );
									setOpen( false );
								} }, __( 'Apply', 'kheroa-core' ) ),
								isActive ? el( Button, { variant: 'secondary', onClick: () => {
									onChange( removeFormat( value, 'kheroa-core/tooltip' ) );
									setOpen( false );
								} }, __( 'Remove', 'kheroa-core' ) ) : null
							)
						)
					)
					: null
			);
		},
	} );
} )( window.wp );
