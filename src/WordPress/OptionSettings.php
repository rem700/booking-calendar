<?php
/**
 * Settings from the bkb_config option.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Labels;
use Shootbook\Core\Settings;
use Shootbook\WordPress\Settings\DefaultSettings;

/**
 * The saved settings merged over the defaults, read once per page load.
 */
final class OptionSettings implements Settings {

	/**
	 * The settings, once read.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $settings = null;

	/**
	 * One part of the settings, or null.
	 *
	 * @param string $key Top-level key.
	 */
	public function get( string $key ): mixed {
		return $this->all()[ $key ] ?? null;
	}

	/**
	 * All settings.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( null === $this->settings ) {
			$saved = get_option( 'bkb_config', array() );
			$saved = is_array( $saved ) ? $saved : array();
			// A look saved before 2.12 has no theme and stays classic.
			if ( $saved && empty( $saved['style']['theme'] ) ) {
				$saved['style']          = (array) ( $saved['style'] ?? array() );
				$saved['style']['theme'] = 'classic';
			}
			$this->settings = DefaultSettings::merge( DefaultSettings::all(), $saved );
		}
		return $this->settings;
	}

	/**
	 * A location of the settings by id, or null.
	 *
	 * @param string $id Location id.
	 * @return array<string, mixed>|null
	 */
	public function location( string $id ): ?array {
		return '' === $id ? null : Labels::find( $this->get( 'locations' ), $id );
	}

	/**
	 * Reads the settings again after they were changed in this request.
	 */
	public function reset(): void {
		$this->settings = null;
	}
}
