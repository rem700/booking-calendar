/** One thing to choose: a service, a location, a choice of an option, a session language. */
export interface Choice {
	id: string;
	label: string;
	labels: Record< string, string >;
	price?: number;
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

/** A field the owner added to the form: a line, a longer text, a list, a tick or a number. */
export interface CustomField {
	id: string;
	type: 'text' | 'textarea' | 'choice' | 'check' | 'number';
	label: string;
	placeholder: string;
	required: boolean;
	choices: Choice[];
}

/** window.BKB, printed by bkb_front_config() and the "bkb_front_config" filter. */
export interface BookingConfig {
	lang: string;
	/** Code of the form: "main" or one of the added forms. */
	form?: string;
	/** "all": every step at once; "steps": one step after another; "request": a day without a time. */
	layout?: string;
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
	};
	slang: string;
	/** In the widget for other sites: the page that shows it and the visit source (embed/frame.ts). */
	page?: string;
	src?: string;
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
