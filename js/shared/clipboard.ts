/**
 * Copies the text of a field. Without the clipboard API, or when it says no,
 * the text is selected and copied the old way.
 *
 * @param field The field with the text.
 * @param done  Called once the text is copied.
 */
export function copyField(
	field: HTMLTextAreaElement,
	done: () => void
): void {
	const old = () => {
		field.select();
		document.execCommand( 'copy' );
		done();
	};
	if ( navigator.clipboard ) {
		navigator.clipboard.writeText( field.value ).then( done, old );
	} else {
		old();
	}
}
