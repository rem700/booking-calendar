/** One thing to choose: a service, a location, a choice of an option, a session language. */
export interface Choice {
	id: string;
	label: string;
	labels: Record< string, string >;
	price?: number;
	/** Shown on the card of a service or a location. */
	desc?: string;
	image?: string;
}

export interface Package extends Choice {
	hours: number;
	price: number;
	locations: string[];
}

export interface Option extends Choice {
	type: 'yesno' | 'choice';
	note: string;
	default: string;
	locations: string[];
	choices: Choice[];
	price: number;
	per_hour: boolean;
}

/** A price rule from the settings (Shootbook\Pricing\PriceCalculator on the server). */
export interface PriceRule {
	target: 'service' | 'option';
	option: string;
	choice: string;
	mode: 'set' | 'percent' | 'add';
	value: number;
	services: string[];
	locations: string[];
	/** 1 Monday … 7 Sunday. */
	days: number[];
	/** Time of day in hours, or null. */
	from: number | null;
	to: number | null;
	date_from: string;
	date_to: string;
	min_hours: number;
}

/** The texts of the form in its language (bkb_t()). */
export type Texts = Record< string, string > & {
	wd: string[];
	months: string[];
};

/** A field the owner added to the form; "note" is a text between the fields and asks for nothing. */
export interface CustomField {
	id: string;
	type:
		| 'text'
		| 'textarea'
		| 'choice'
		| 'radio'
		| 'multi'
		| 'check'
		| 'number'
		| 'tel'
		| 'url'
		| 'date'
		| 'time'
		| 'note';
	label: string;
	placeholder: string;
	required: boolean;
	choices: Choice[];
	/** Shown only for these services and locations; empty: always. */
	services?: string[];
	locations?: string[];
}

/** How one field is shown, in the order of the form. Own fields are "x-" and the field code. */
export interface FieldView {
	name: string;
	label: string;
	placeholder: string;
	help: string;
	width: 'half' | 'full';
	required: boolean;
}

/** window.BKB, printed by bkb_front_config() and the "bkb_front_config" filter. */
export interface BookingConfig {
	lang: string;
	/** Code of the form: "main" or one of the added forms. */
	form?: string;
	/** "all": every step at once; "steps": one step after another; "request": a day without a time. */
	layout?: string;
	/** "classic", "neutral" or "bare". */
	theme?: string;
	/** The order of the steps: session, slot, details. */
	sections?: string[];
	/** The order of the rows of the first step: service, location, hours, options. */
	rows?: string[];
	/** How services, locations and the rest are chosen: "buttons", "cards" or "list". */
	choices?: string;
	/** false: the form shows no price. */
	showPrice?: boolean;
	/** The page to go to after sending; empty: a message in place of the form. */
	thanks?: string;
	/** Drawn in the preview of the settings page: nothing is sent. */
	preview?: boolean;
	/** Layout "request": the first and the last day a request can ask for, YYYY-MM-DD. */
	days?: [ string, string ];
	api: string;
	t: Texts;
	privacy: string;
	services: Choice[];
	money: { currency: string; before: boolean; dec: string; thou: string };
	locations: Choice[];
	packages: Package[];
	options: Option[];
	/** Price rules; older add-ons may print a config without them. */
	rules?: PriceRule[];
	durations: number[];
	duration: number;
	prep: number;
	fields: {
		phone: boolean;
		details: {
			on: boolean;
			required: boolean;
			label: string;
			placeholder: string;
		};
		message: boolean;
		slang: Choice[];
		/** The form's own fields, in their order. */
		custom: CustomField[];
		/** All the fields in their order. */
		list?: FieldView[];
	};
	slang: string;
}

/** What the visitor has chosen. Add-ons read it as bkb.state. */
export interface BookingState {
	service: string;
	location: string;
	hours: number;
	/** Package id, or ''. */
	pack: string;
	opts: Record< string, string >;
	slang: string;
	date: string;
	time: string;
}

export type PriceFn = ( state: BookingState ) => string;

/** window.bkb, for site add-ons. */
export interface BookingApi {
	state: BookingState;
	config: BookingConfig;
	form: HTMLFormElement;
	setPrice: ( fn: PriceFn | null ) => void;
	refresh: () => void;
	recap: () => string[];
	dateLabel: ( date: string ) => string;
	endTime: ( time: string ) => string;
}
