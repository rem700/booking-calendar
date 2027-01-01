/*
 * The settings as the editor keeps them (bkb_default_config() and bkb_sanitize_config() on the PHP side).
 * The editor changes them by path ("services.0.label.en"), so the shapes are kept loose.
 */

export type Labels = Record< string, string >;
/** Opening hours of a day as [from, to] in hours, or null when closed. */
export type Day = [ number, number ] | null;

export interface Item {
	id: string;
	label: Labels;
	price?: number | '';
	desc?: Labels;
	image?: string;
}

export interface PackageItem extends Item {
	hours: number;
	locations?: string[];
}

export interface LocationItem extends Item {
	address?: string;
	capacity?: number;
	days?: Record< string, Day >;
}

export interface OptionItem extends Item {
	type: 'yesno' | 'choice';
	note?: Labels;
	default?: string;
	locations?: string[];
	choices?: Item[];
	per_hour?: boolean;
}

/** A price rule (bkb_clean_price_rules() on the PHP side). */
export interface PriceRuleItem {
	name?: string;
	target?: 'service' | 'option';
	option?: string;
	choice?: string;
	mode?: 'set' | 'percent' | 'add';
	value?: number | '';
	services?: string[];
	locations?: string[];
	days?: Array< number | string >;
	from?: number | null;
	to?: number | null;
	date_from?: string;
	date_to?: string;
	min_hours?: number | '';
}

export interface SlangChoice extends Item {
	hide?: string[];
}

/** A field the owner adds to a form. */
export interface CustomField {
	id: string;
	type: string;
	label: Labels;
	placeholder?: Labels;
	help?: Labels;
	width?: string;
	required?: boolean;
	choices?: Item[];
	services?: string[];
	locations?: string[];
}

/** A form added next to the main one, with its own fields and look. */
export interface FormItem {
	id: string;
	name: string;
	fields: Settings[ 'fields' ];
	style: Record< string, unknown >;
	layout?: string;
	sections?: string[];
	rows?: string[];
	/** Codes of the services, locations, packages and options it shows; empty: all. */
	only?: Record< string, string[] >;
}

export interface Reply {
	id: string;
	title: string;
	text: Labels;
}

export interface Settings {
	languages?: string[];
	schedule: {
		days: Record< string, Day >;
		step: number;
		durations?: number[];
		parallel?: boolean;
		[ key: string ]: unknown;
	};
	services?: Item[];
	price?: { currency?: string; before?: boolean };
	locations?: LocationItem[];
	packages?: PackageItem[];
	options?: OptionItem[];
	price_rules?: PriceRuleItem[];
	fields: {
		slang?: { on?: boolean; choices?: SlangChoice[] };
		[ key: string ]: unknown;
	};
	texts?: Record< string, Labels >;
	style?: Record< string, unknown >;
	forms?: FormItem[];
	replies?: Reply[] | null;
	admin_lang?: string;
	ics?: string;
	[ key: string ]: unknown;
}

/** window.BKB_ADMIN, printed by SettingsScreen::scripts(). */
export interface AdminConfig {
	config: Settings;
	langs: Record< string, string >;
	texts: Record< string, Labels >;
	icsStatus: number[];
	replies: Reply[];
	/** The colours of the neutral look by scheme (Shootbook\Form\Look). */
	palettes: Record< string, Record< string, string > >;
	/** Ready pieces of CSS; %form% stands for the selector of the form. */
	recipes: Array< { title: string; css: string } >;
	/** Settings of the WordPress code editor, or null when the user has it off. */
	editor: unknown;
	guideUrl: string;
	exportUrl: string;
	/** The form page and the nonce for the preview of the form being edited. */
	preview?: { url: string; nonce: string };
}
