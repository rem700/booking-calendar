<?php
/**
 * The forms of the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use Shootbook\Core\Labels;
use Shootbook\Core\Settings;
use Shootbook\WordPress\Settings\DefaultSettings;
use Shootbook\WordPress\Settings\FormCleaner;

/**
 * The main form and the ones added next to it, with their fields, look and lists.
 */
final class Forms {

	/**
	 * Sets up the service.
	 *
	 * @param Settings $settings The settings.
	 */
	public function __construct(
		private readonly Settings $settings
	) {
	}

	/**
	 * A form by its code. An unknown or empty code gives the main form, so old pages keep working.
	 *
	 * @param mixed $id Code of the form.
	 * @return array{id: string, name: string, fields: array<string, mixed>, style: array<string, mixed>, only: array<string, list<string>>, layout: string, sections: list<string>, rows: list<string>, thanks: array<string, string>, texts: array<string, array<string, string>>}
	 */
	public function find( mixed $id = '' ): array {
		$id = (string) $id;
		if ( '' !== $id && 'main' !== $id ) {
			$f = Labels::find( $this->settings->get( 'forms' ), $id );
			if ( $f ) {
				$def = DefaultSettings::all();
				// An added form saved before 2.12 keeps the classic look.
				$def['style']['theme'] = 'classic';
				return array(
					'id'     => (string) $f['id'],
					'name'   => (string) $f['name'],
					'fields' => DefaultSettings::merge( $def['fields'], (array) ( $f['fields'] ?? array() ) ),
					'style'  => DefaultSettings::merge( $def['style'], (array) ( $f['style'] ?? array() ) ),
					'only'   => FormCleaner::only( $f['only'] ?? array() ),
					'layout' => FormCleaner::layout( $f['layout'] ?? '' ),
					'texts'  => (array) ( $f['texts'] ?? array() ),
				) + FormCleaner::structure( $f );
			}
		}
		return array(
			'id'     => 'main',
			'name'   => __( 'Main', 'shootbook' ),
			'fields' => (array) $this->settings->get( 'fields' ),
			'style'  => (array) $this->settings->get( 'style' ),
			'only'   => FormCleaner::only( array() ),
			'layout' => FormCleaner::layout( $this->settings->get( 'layout' ) ),
			'texts'  => array(),
		) + FormCleaner::structure( (array) $this->settings->all() );
	}

	/**
	 * The forms to choose from: the main one, then the added ones.
	 *
	 * @return list<array{id: string, name: string}>
	 */
	public function names(): array {
		$out = array();
		foreach ( array_merge( array( 'main' ), array_column( (array) $this->settings->get( 'forms' ), 'id' ) ) as $id ) {
			$form  = $this->find( $id );
			$out[] = array(
				'id'   => $form['id'],
				'name' => '' !== $form['name'] ? $form['name'] : $form['id'],
			);
		}
		return $out;
	}

	/**
	 * The items of a list ("services", "locations", "packages", "options") that a form shows.
	 *
	 * @param array<string, mixed> $form A form from find().
	 * @param string               $kind The list.
	 * @param mixed                $items The items, each with an "id".
	 * @return list<array<string, mixed>>
	 */
	public static function items( array $form, string $kind, mixed $items ): array {
		$only = (array) ( $form['only'][ $kind ] ?? array() );
		if ( ! $only ) {
			return array_values( (array) $items );
		}
		return array_values( array_filter( (array) $items, fn( $x ) => in_array( (string) ( $x['id'] ?? '' ), $only, true ) ) );
	}
}
