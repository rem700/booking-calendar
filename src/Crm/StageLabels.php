<?php
/**
 * Names of the stages.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

/**
 * The pipeline stages with their names in the language of the admin.
 */
final class StageLabels {

	/**
	 * Sets up the service.
	 *
	 * @param CrmTexts $texts Texts of the client list.
	 */
	public function __construct(
		private readonly CrmTexts $texts
	) {
	}

	/**
	 * The stages in their order.
	 *
	 * @return array<string, string>
	 */
	public function all(): array {
		$out = array();
		foreach ( Stage::cases() as $stage ) {
			$out[ $stage->value ] = $this->texts->stage( $stage );
		}
		return $out;
	}

	/**
	 * The name of a stage; an unknown code stays as it is.
	 *
	 * @param string $s Code of the stage.
	 */
	public function of( string $s ): string {
		return $this->all()[ $s ] ?? $s;
	}
}
