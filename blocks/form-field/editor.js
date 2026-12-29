/**
 * Editor for kheroa-core/form-field: a preview of the field and its settings.
 * Plain script (no build step) using the WordPress globals.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, SelectControl, ToggleControl, RangeControl } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	const TYPES = [
		{ value: 'text', label: __( 'Text', 'kheroa-core' ) },
		{ value: 'email', label: __( 'Email', 'kheroa-core' ) },
		{ value: 'tel', label: __( 'Phone', 'kheroa-core' ) },
		{ value: 'url', label: __( 'Website', 'kheroa-core' ) },
		{ value: 'number', label: __( 'Number', 'kheroa-core' ) },
		{ value: 'date', label: __( 'Date', 'kheroa-core' ) },
		{ value: 'time', label: __( 'Time', 'kheroa-core' ) },
		{ value: 'textarea', label: __( 'Long text', 'kheroa-core' ) },
		{ value: 'select', label: __( 'Drop-down', 'kheroa-core' ) },
		{ value: 'radio', label: __( 'Single choice', 'kheroa-core' ) },
		{ value: 'checkbox', label: __( 'Multiple choice', 'kheroa-core' ) },
		{ value: 'rating', label: __( 'Star rating', 'kheroa-core' ) },
		{ value: 'range', label: __( 'Range slider', 'kheroa-core' ) },
		{ value: 'password', label: __( 'Password', 'kheroa-core' ) },
		{ value: 'file', label: __( 'File upload', 'kheroa-core' ) },
		{ value: 'hidden', label: __( 'Hidden value', 'kheroa-core' ) },
		{ value: 'consent', label: __( 'Consent checkbox', 'kheroa-core' ) },
	];
	const CHOICES = [ 'select', 'radio', 'checkbox' ];
	const field = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };
	const NAME = /^[a-z0-9_-]*$/;

	registerBlockType( 'kheroa-core/form-field', {
		edit( { attributes: a, setAttributes } ) {
			const props = useBlockProps( { className: 'is-type-' + a.type } );
			const control = { disabled: true, placeholder: a.placeholder, 'aria-hidden': true, tabIndex: -1 };
			let preview;
			if ( a.type === 'consent' ) {
				preview = el(
					Fragment,
					null,
					el( 'input', { type: 'checkbox', disabled: true, 'aria-hidden': true } ),
					el( RichText, { tagName: 'span', value: a.description || a.label, onChange: ( v ) => setAttributes( { description: v } ), placeholder: __( 'Empty: “I have read the privacy policy.” with a link', 'kheroa-core' ), allowedFormats: [ 'core/link', 'core/bold', 'core/italic' ] } )
				);
			} else {
				const options = ( a.options || '' ).split( '\n' ).filter( ( o ) => o.trim() );
				let input;
				if ( a.type === 'textarea' ) {
					input = el( 'textarea', Object.assign( { rows: a.rows }, control ) );
				} else if ( a.type === 'select' ) {
					input = el( 'select', control, el( 'option', null, a.placeholder || __( 'Choose an option', 'kheroa-core' ) ) );
				} else if ( a.type === 'radio' || a.type === 'checkbox' ) {
					input = el( 'span', { className: 'wp-block-kheroa-core-form-field__choices' }, ( options.length ? options : [ __( 'Add options in the sidebar', 'kheroa-core' ) ] ).map( ( o, i ) => el( 'span', { key: i, className: 'wp-block-kheroa-core-form-field__option' }, el( 'input', { type: a.type, disabled: true, 'aria-hidden': true } ), ' ', o ) ) );
				} else if ( a.type === 'rating' ) {
					input = el( 'span', { 'aria-hidden': true }, '★'.repeat( Number( a.max ) || 5 ) );
				} else if ( a.type === 'hidden' ) {
					input = el( 'code', null, a.name + ' = ' + ( a.value || '' ) );
				} else {
					input = el( 'input', Object.assign( { type: a.type }, control ) );
				}
				preview = el(
					Fragment,
					null,
					el( RichText, { tagName: 'span', className: 'wp-block-kheroa-core-form-field__label', value: a.label, onChange: ( v ) => setAttributes( { label: v } ), placeholder: __( 'Label…', 'kheroa-core' ), allowedFormats: [], withoutInteractiveFormatting: true } ),
					input
				);
			}
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Field', 'kheroa-core' ) },
						el( SelectControl, { label: __( 'Type', 'kheroa-core' ), value: a.type, options: TYPES, onChange: ( v ) => setAttributes( { type: v } ), __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } ),
						el( TextControl, {
							label: __( 'Name', 'kheroa-core' ),
							help: __( 'Lowercase letters, numbers, hyphens and underscores. Used in the email and in [name] placeholders.', 'kheroa-core' ),
							value: a.name,
							onChange: ( v ) => NAME.test( v ) && setAttributes( { name: v } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						a.type !== 'consent' && el( TextControl, { label: __( 'Placeholder', 'kheroa-core' ), value: a.placeholder, onChange: ( v ) => setAttributes( { placeholder: v } ), __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } ),
						el( ToggleControl, { label: __( 'Required', 'kheroa-core' ), checked: a.required, onChange: ( v ) => setAttributes( { required: v } ), __nextHasNoMarginBottom: true } ),
						a.type === 'textarea' && el( RangeControl, { label: __( 'Rows', 'kheroa-core' ), value: a.rows, min: 2, max: 20, onChange: ( v ) => setAttributes( { rows: v } ), __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } ),
						CHOICES.includes( a.type ) && el( TextareaControl, { label: __( 'Options (one per line)', 'kheroa-core' ), value: a.options, onChange: ( v ) => setAttributes( { options: v } ), __nextHasNoMarginBottom: true } ),
						( a.type === 'radio' || a.type === 'checkbox' ) && el( TextareaControl, { label: __( 'Images (one URL per line, same order as the options)', 'kheroa-core' ), value: a.images, onChange: ( v ) => setAttributes( { images: v } ), __nextHasNoMarginBottom: true } ),
						( a.type === 'hidden' || a.type === 'range' ) && el( TextControl, { label: a.type === 'hidden' ? __( 'Value', 'kheroa-core' ) : __( 'Starting value', 'kheroa-core' ), value: a.value, onChange: ( v ) => setAttributes( { value: v } ), ...field } ),
						( a.type === 'number' || a.type === 'range' ) && el( TextControl, { label: __( 'Minimum', 'kheroa-core' ), type: 'number', value: a.min, onChange: ( v ) => setAttributes( { min: v } ), ...field } ),
						( a.type === 'number' || a.type === 'range' || a.type === 'rating' ) && el( TextControl, { label: a.type === 'rating' ? __( 'Number of stars', 'kheroa-core' ) : __( 'Maximum', 'kheroa-core' ), type: 'number', value: a.max, onChange: ( v ) => setAttributes( { max: v } ), ...field } ),
						( a.type === 'number' || a.type === 'range' ) && el( TextControl, { label: __( 'Step', 'kheroa-core' ), type: 'number', value: a.step, onChange: ( v ) => setAttributes( { step: v } ), ...field } ),
						a.type === 'file' && el( TextControl, { label: __( 'Allowed extensions (comma separated)', 'kheroa-core' ), help: __( 'Empty: images, PDF and documents.', 'kheroa-core' ), value: a.accept, onChange: ( v ) => setAttributes( { accept: v } ), ...field } ),
						a.type === 'file' && el( RangeControl, { label: __( 'Maximum size (MB)', 'kheroa-core' ), value: a.maxSize, min: 1, max: 50, onChange: ( v ) => setAttributes( { maxSize: v || 5 } ), ...field } )
					)
				),
				el( 'div', props, preview, a.required && el( 'span', { className: 'wp-block-kheroa-core-form-field__required', 'aria-hidden': true }, ' *' ) )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
