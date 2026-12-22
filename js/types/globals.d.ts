/*
 * What the plugin prints for the scripts, and what the scripts give to the page.
 * The PHP side: bkb_front_config() (window.BKB), SettingsScreen (BKB_ADMIN),
 * InstagramScreen (bkbIg).
 */

import type { BookingApi, BookingConfig } from '../booking/types';
import type { AdminConfig } from '../admin/settings/types';

declare global {
	interface Window {
		BKB?: BookingConfig;
		BKB_PREFILL?: string | Record< string, string >;
		BKB_ADMIN?: AdminConfig;
		bkbIg?: { ajax: string; nonce: string };
		bkb?: BookingApi;
	}
}
