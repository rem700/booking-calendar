/** Text made safe for HTML: in an element and in an attribute in double quotes. */
export function esc( s: unknown ): string {
	return String( s ?? '' ).replace( /[&<>"]/g, ( c ) => ENTITIES[ c ] );
}

const ENTITIES: Record< string, string > = {
	'&': '&amp;',
	'<': '&lt;',
	'>': '&gt;',
	'"': '&quot;',
};
