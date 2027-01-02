/* The "Booking form" block: which form and language to show. The page gets the form from PHP. */
import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import { Placeholder, SelectControl } from '@wordpress/components';
import { createElement } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { formOptions, languageOptions, type Choice } from './options';

interface Attributes {
	form: string;
	lang: string;
}

const data = (
	window as unknown as {
		shootbookFormBlock?: { forms: Choice[]; langs: Choice[] };
	}
 ).shootbookFormBlock || { forms: [], langs: [] };

function Edit( {
	attributes,
	setAttributes,
}: {
	attributes: Attributes;
	setAttributes: ( next: Partial< Attributes > ) => void;
} ) {
	return createElement(
		'div',
		useBlockProps(),
		createElement(
			Placeholder,
			{
				icon: 'calendar-alt',
				label: __( 'Booking form', 'shootbook' ),
				instructions: __(
					'The form is shown on the page. Its look and fields are set in Requests → Settings.',
					'shootbook'
				),
				isColumnLayout: true,
			},
			createElement( SelectControl, {
				label: __( 'Form', 'shootbook' ),
				value: attributes.form,
				options: formOptions( data.forms, attributes.form ),
				onChange: ( form: string ) => setAttributes( { form } ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			createElement( SelectControl, {
				label: __( 'Language', 'shootbook' ),
				value: attributes.lang,
				options: languageOptions(
					data.langs,
					attributes.lang,
					__( 'As on the page', 'shootbook' )
				),
				onChange: ( lang: string ) => setAttributes( { lang } ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} )
		)
	);
}

registerBlockType< Attributes >( 'shootbook/form', {
	edit: Edit,
	save: () => null,
} );
