/* The lists of the "Booking form" block. */

export interface Choice {
	id: string;
	name: string;
}

export interface Option {
	value: string;
	label: string;
}

const option = ( c: Choice ): Option => ( { value: c.id, label: c.name } );

// A value that is no longer in the settings stays in the list, so opening the page does not change it.
const keep = ( list: Option[], value: string ): Option[] =>
	list.some( ( o ) => o.value === value )
		? list
		: [ ...list, { value, label: value } ];

// The main form is saved as an empty value, like the shortcode without "form".
export const formOptions = ( forms: Choice[], value: string ): Option[] =>
	keep(
		forms.map( ( f ) =>
			f.id === 'main' ? { value: '', label: f.name } : option( f )
		),
		value
	);

export const languageOptions = (
	langs: Choice[],
	value: string,
	auto: string
): Option[] =>
	keep( [ { value: '', label: auto }, ...langs.map( option ) ], value );
