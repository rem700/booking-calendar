/*
 * What the plugin prints for the scripts, and what the scripts give to the page.
 * The PHP side: bkb_front_config() (window.BKB), SettingsScreen (BKB_ADMIN), EmbedScreen (BKB_EMBED),
 * InstagramScreen (bkbIg).
 */

import type { BookingApi, BookingConfig } from '../booking/types';
import type { AdminConfig } from '../admin/settings/types';

export interface EmbedAdminConfig {
	form: string;
	script: string;
	lang: string;
	copied: string;
	style: { ink: string; paper: string; accent: string };
}

declare global {
	interface Window {
		BKB?: BookingConfig;
		BKB_PREFILL?: string | Record< string, string >;
		BKB_ADMIN?: AdminConfig;
		BKB_EMBED?: EmbedAdminConfig;
		bkbIg?: { ajax: string; nonce: string };
		bkb?: BookingApi;
		Shootbook?: { scan: () => void };
	}
}
