<?php
/**
 * Tests of the price.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Pricing;

use PHPUnit\Framework\TestCase;
use Shootbook\Pricing\PriceCalculator;

/**
 * Price per hour, packages and options.
 */
final class PriceCalculatorTest extends TestCase {

	private function calc(): PriceCalculator {
		return PriceCalculator::from_config(
			array(
				'services' => array(
					array(
						'id'    => 'standard',
						'price' => 50,
					),
					array(
						'id'    => 'free',
						'price' => 0,
					),
				),
				'packages' => array(
					array(
						'id'    => 'p10',
						'hours' => 10,
						'price' => 400,
					),
					array(
						'id'    => 'p0',
						'hours' => 5,
						'price' => 0,
					),
				),
				'options'  => array(
					array(
						'id'    => 'light',
						'type'  => 'yesno',
						'price' => 10,
					),
					array(
						'id'       => 'assistant',
						'type'     => 'yesno',
						'price'    => 15.5,
						'per_hour' => true,
					),
					array(
						'id'      => 'bg',
						'type'    => 'choice',
						'choices' => array(
							array(
								'id'    => 'white',
								'price' => 0,
							),
							array(
								'id'    => 'chroma',
								'price' => 20,
							),
						),
					),
				),
			)
		);
	}

	public function test_price_per_hour(): void {
		$this->assertSame( 100.0, $this->calc()->amount( 'standard', 2, array() ) );
	}

	public function test_no_price_without_a_priced_service_or_package(): void {
		$this->assertNull( $this->calc()->amount( 'free', 2, array( 'light' => '1' ) ) );
		$this->assertNull( $this->calc()->amount( 'unknown', 2, array() ) );
	}

	public function test_a_package_replaces_the_price_per_hour(): void {
		$this->assertSame( 400.0, $this->calc()->amount( 'standard', 10, array(), 'p10' ) );
	}

	public function test_a_package_without_price_falls_back_to_the_service(): void {
		$this->assertSame( 250.0, $this->calc()->amount( 'standard', 5, array(), 'p0' ) );
	}

	public function test_options_once_or_per_hour(): void {
		$opts = array(
			'light'     => '1',
			'assistant' => '1',
			'bg'        => 'chroma',
		);

		$this->assertSame( 100.0 + 10 + 31 + 20, $this->calc()->amount( 'standard', 2, $opts ) );
		$this->assertSame( 400.0 + 10 + 155 + 20, $this->calc()->amount( 'standard', 10, $opts, 'p10' ) );
	}

	public function test_an_unticked_option_or_unknown_choice_adds_nothing(): void {
		$opts = array(
			'light' => '0',
			'bg'    => 'neon',
		);

		$this->assertSame( 100.0, $this->calc()->amount( 'standard', 2, $opts ) );
	}

	public function test_rounded_to_cents(): void {
		$this->assertSame( 51.67, $this->calc()->amount( 'standard', 1.0333333, array() ) );
	}
}
