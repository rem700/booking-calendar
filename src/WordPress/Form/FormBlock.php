<?php
/**
 * The form as a block.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use Shootbook\Texts\FormTexts;
use Shootbook\WordPress\Scripts;
use Shootbook\WordPress\SiteProfile;
use WP_Block_Type_Registry;

/**
 * The "Booking form" block of the WordPress editor: the same form as the shortcode, chosen from a list.
 */
final class FormBlock {

	public const NAME = 'shootbook/form';

	private const SCRIPT = 'shootbook-form-block';

	/**
	 * Sets up the service.
	 *
	 * @param FormView    $view  The HTML of the form.
	 * @param Forms       $forms The forms.
	 * @param SiteProfile $site  Languages of the site.
	 */
	public function __construct(
		private readonly FormView $view,
		private readonly Forms $forms,
		private readonly SiteProfile $site
	) {
	}

	/**
	 * Registers the block, where the platform has blocks.
	 */
	public function register(): void {
		if ( ! function_exists( 'register_block_type' ) || WP_Block_Type_Registry::get_instance()->is_registered( self::NAME ) ) {
			return;
		}
		Scripts::register( self::SCRIPT, 'form-block' );
		wp_set_script_translations( self::SCRIPT, 'shootbook', BKB_DIR . 'languages' );
		register_block_type( BKB_DIR . 'assets/form-block', array( 'render_callback' => $this->render( ... ) ) );
	}

	/**
	 * Gives the editor the forms and the languages to choose from.
	 */
	public function editor_data(): void {
		$names = FormTexts::language_names();
		$data  = array(
			'forms' => $this->forms->names(),
			'langs' => array_map(
				static fn ( string $l ): array => array(
					'id'   => $l,
					'name' => (string) ( $names[ $l ] ?? $l ),
				),
				$this->site->languages()
			),
		);
		wp_add_inline_script( self::SCRIPT, 'window.shootbookFormBlock=' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * The block on the page.
	 *
	 * @param array<string, mixed> $attributes Attributes: form and lang.
	 */
	public function render( array $attributes ): string {
		return '<div ' . get_block_wrapper_attributes() . '>' . $this->view->render( $attributes ) . '</div>';
	}
}
