/**
 * Editor for kheroa-core/icon: previews the stored SVG and exposes size, label and link.
 * Plain script (no build step) using the WordPress globals.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls, BlockControls, JustifyToolbar } = wp.blockEditor;
	const { PanelBody, TextControl, ToggleControl } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	registerBlockType( 'kheroa-core/icon', {
		edit( { attributes: a, setAttributes } ) {
			const props = useBlockProps( {
				className: [ a.circle ? 'is-style-circle' : '', a.justification ? 'is-justified-' + a.justification : '' ].join( ' ' ).trim(),
				style: { '--kheroa-core-icon-size': a.size },
			} );
			const paths = ( a.paths || [] ).map( ( d, i ) => el( 'path', { key: i, d, transform: a.flip ? 'scale(1 -1)' : undefined } ) );
			return el(
				Fragment,
				null,
				el( BlockControls, null, el( JustifyToolbar, { value: a.justification, onChange: ( v ) => setAttributes( { justification: v || '' } ), allowedControls: [ 'left', 'center', 'right' ] } ) ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Icon', 'kheroa-core' ) },
						el( TextControl, { label: __( 'Size (px, em or rem)', 'kheroa-core' ), value: a.size, onChange: ( v ) => setAttributes( { size: v } ), __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } ),
						el( TextControl, { label: __( 'Accessible label (empty if decorative)', 'kheroa-core' ), value: a.label, onChange: ( v ) => setAttributes( { label: v } ), __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } ),
						el( TextControl, { label: __( 'Link', 'kheroa-core' ), value: a.url, type: 'url', onChange: ( v ) => setAttributes( { url: v } ), __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } ),
						el( ToggleControl, { label: __( 'Open link in a new tab', 'kheroa-core' ), checked: '_blank' === a.linkTarget, onChange: ( v ) => setAttributes( { linkTarget: v ? '_blank' : '' } ), __nextHasNoMarginBottom: true } ),
						el( ToggleControl, { label: __( 'Circle background', 'kheroa-core' ), checked: a.circle, onChange: ( v ) => setAttributes( { circle: v } ), __nextHasNoMarginBottom: true } )
					)
				),
				el( 'div', props, el( 'svg', { viewBox: a.viewBox, width: '1em', height: '1em', fill: 'currentColor', 'aria-hidden': true }, paths ) )
			);
		},
		save: () => null,
	} );
} )( window.wp );
