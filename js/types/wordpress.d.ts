/* The parts of the WordPress editor that the block uses. WordPress gives the scripts; they are not installed here. */
declare module '@wordpress/blocks' {
	export function registerBlockType< A >(
		name: string,
		settings: {
			edit: ( props: {
				attributes: A;
				setAttributes: ( next: Partial< A > ) => void;
			} ) => unknown;
			save: () => null;
		}
	): void;
}

declare module '@wordpress/block-editor' {
	export function useBlockProps(): Record< string, unknown >;
}

declare module '@wordpress/components' {
	export const Placeholder: unknown;
	export const SelectControl: unknown;
}

declare module '@wordpress/element' {
	export function createElement(
		type: unknown,
		props?: Record< string, unknown > | null,
		...children: unknown[]
	): unknown;
}
