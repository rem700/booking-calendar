/** The answer of wp_send_json_success() and wp_send_json_error(). */
export interface AjaxAnswer {
	success: boolean;
	data?: string;
}

/**
 * Sends a form to admin-ajax.php with the cookies of the admin.
 *
 * @param url    The admin-ajax.php address.
 * @param fields The form fields, in this order.
 */
export function postForm(
	url: string,
	fields: Record< string, string >
): Promise< AjaxAnswer > {
	const fd = new FormData();
	Object.keys( fields ).forEach( ( k ) => fd.append( k, fields[ k ] ) );
	return fetch( url, {
		method: 'POST',
		body: fd,
		credentials: 'same-origin',
	} ).then( ( r ) => r.json() );
}
