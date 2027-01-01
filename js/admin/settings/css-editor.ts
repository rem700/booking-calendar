/* The CSS editor of WordPress (CodeMirror) on the Own CSS tab; a plain text box when it is off. */

interface CodeMirror {
	save: () => void;
	getValue: () => string;
	setValue: ( v: string ) => void;
	focus: () => void;
	lineCount: () => number;
	setCursor: ( line: number, ch: number ) => void;
	on: ( event: string, fn: () => void ) => void;
}

interface CodeEditor {
	initialize: (
		el: HTMLTextAreaElement,
		settings: unknown
	) => { codemirror: CodeMirror };
}

export class CssEditor {
	private cm: CodeMirror | null = null;

	constructor(
		private readonly area: HTMLTextAreaElement,
		settings: unknown
	) {
		const lib = (
			window as unknown as { wp?: { codeEditor?: CodeEditor } }
		 ).wp?.codeEditor;
		if ( lib && settings ) {
			this.cm = lib.initialize( area, settings ).codemirror;
			this.cm.on( 'change', () => {
				this.cm!.save();
				this.changed();
			} );
		}
	}

	private changed(): void {
		this.area.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	/**
	 * Adds a piece of CSS at the end and puts the cursor in it.
	 *
	 * @param css  The CSS.
	 * @param back How many lines before the end the cursor goes.
	 */
	add( css: string, back: number ): void {
		const old = (
			this.cm ? this.cm.getValue() : this.area.value
		).trimEnd();
		const all = ( old ? old + '\n\n' : '' ) + css + '\n';
		if ( this.cm ) {
			this.cm.setValue( all );
			this.cm.focus();
			this.cm.setCursor( this.cm.lineCount() - 1 - back, 99 );
			return;
		}
		this.area.value = all;
		this.area.focus();
		this.changed();
	}
}
