/**
 * Editor for kheroa-core/form: fields as inner blocks, email settings in the sidebar.
 * Plain script (no build step) using the WordPress globals.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, TextareaControl, ToggleControl } = wp.components;
	const { createElement: el, Fragment, useEffect } = wp.element;
	const { useSelect } = wp.data;
	const { __ } = wp.i18n;

	const newId = () => 'f' + Math.random().toString( 36 ).slice( 2, 10 );
	const field = ( type, name, label, required ) => [ 'kheroa-core/form-field', { type, name, label, required } ];
	const TEMPLATE = [
		field( 'text', 'name', __( 'Name', 'kheroa-core' ), true ),
		field( 'email', 'email', __( 'Email', 'kheroa-core' ), true ),
		field( 'textarea', 'message', __( 'Message', 'kheroa-core' ), true ),
	];
	const text = ( label, value, onChange, help ) =>
		el( TextControl, { label, value, onChange, help, __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } );

	registerBlockType( 'kheroa-core/form', {
		edit( { attributes: a, setAttributes, clientId } ) {
			// Every form needs its own ID: new forms and duplicates get a fresh one.
			const duplicated = useSelect(
				( select ) => {
					// Only the later copy changes: the first form in document order keeps its ID.
					const store = select( 'core/block-editor' );
					const ids = store.getClientIdsWithDescendants();
					const own = ids.indexOf( clientId );
					return ids.some( ( id, i ) => i < own && store.getBlockName( id ) === 'kheroa-core/form' && store.getBlockAttributes( id ).formId === a.formId );
				},
				[ clientId, a.formId ]
			);
			useEffect( () => {
				if ( ! a.formId || duplicated ) {
					setAttributes( { formId: newId() } );
				}
			}, [ a.formId, duplicated ] );

			const blockProps = useBlockProps( { className: [ a.buttonAlign && 'is-button-' + a.buttonAlign, a.inline && 'is-inline' ].filter( Boolean ).join( ' ' ) } );
			const innerProps = useInnerBlocksProps( blockProps, { template: TEMPLATE, templateLock: false } );
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Email', 'kheroa-core' ) },
						text( __( 'Send to', 'kheroa-core' ), a.emailTo, ( v ) => setAttributes( { emailTo: v } ), __( 'Separate several addresses with commas. Empty: the recipient in Settings → Kheroa Core.', 'kheroa-core' ) ),
						text( __( 'Subject', 'kheroa-core' ), a.subject, ( v ) => setAttributes( { subject: v } ), __( 'Use [field name] to insert a value, for example [subject].', 'kheroa-core' ) ),
						text( __( 'Reply-to field', 'kheroa-core' ), a.replyToField, ( v ) => setAttributes( { replyToField: v } ), __( 'Name of the email field the reply goes to.', 'kheroa-core' ) )
					),
					el(
						PanelBody,
						{ title: __( 'Button and messages', 'kheroa-core' ), initialOpen: false },
						text( __( 'Button text', 'kheroa-core' ), a.submitLabel, ( v ) => setAttributes( { submitLabel: v } ) ),
						el( SelectControl, {
							label: __( 'Button position', 'kheroa-core' ),
							value: a.buttonAlign,
							options: [
								{ value: '', label: __( 'Left', 'kheroa-core' ) },
								{ value: 'center', label: __( 'Center', 'kheroa-core' ) },
								{ value: 'right', label: __( 'Right', 'kheroa-core' ) },
								{ value: 'full', label: __( 'Full width', 'kheroa-core' ) },
							],
							onChange: ( v ) => setAttributes( { buttonAlign: v } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, { label: __( 'Fields and button in one line', 'kheroa-core' ), checked: a.inline, onChange: ( v ) => setAttributes( { inline: v } ), __nextHasNoMarginBottom: true } ),
						el( TextareaControl, { label: __( 'Message when sent', 'kheroa-core' ), value: a.successMessage, onChange: ( v ) => setAttributes( { successMessage: v } ), __nextHasNoMarginBottom: true } ),
						el( TextareaControl, { label: __( 'Message on error', 'kheroa-core' ), value: a.errorMessage, onChange: ( v ) => setAttributes( { errorMessage: v } ), __nextHasNoMarginBottom: true } )
					)
				),
				el(
					'div',
					innerProps,
					innerProps.children,
					el(
						'div',
						{ className: 'wp-block-buttons' },
						el( 'div', { className: 'wp-block-button' }, el( 'span', { className: 'wp-block-button__link wp-element-button', 'aria-hidden': true }, a.submitLabel || __( 'Send', 'kheroa-core' ) ) )
					)
				)
			);
		},
		save() {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
