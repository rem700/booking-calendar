<?php
/**
 * Tests of the price rules.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Pricing;

use PHPUnit\Framework\TestCase;
use Shootbook\Pricing\PriceCalculator;

/**
 * Prices by the day, the time, the location and the length.
 */
final class PriceRulesTest extends TestCase {

	/**
	 * A calculator with a 50 per hour service, a free one, a package and three options.
	 *
	 * @param list<array<string, mixed>> $rules Price rules.
	 */
	private function calc( array $rules ): PriceCalculator {
		return PriceCalculator::from_config(
			array(
				'services'    => array(
					array(
						'id'    => 'standard',
						'price' => 50,
					),
					array(
						'id'    => 'free',
						'price' => 0,
					),
				),
				'packages'    => array(
					array(
						'id'    => 'p5',
						'hours' => 5,
						'price' => 200,
					),
				),
				'options'     => array(
					array(
						'id'    => 'light',
						'type'  => 'yesno',
						'price' => 10,
					),
					array(
						'id'       => 'assistant',
						'type'     => 'yesno',
						'price'    => 20,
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
								'price' => 30,
							),
						),
					),
				),
				'price_rules' => $rules,
			)
		);
	}

	/**
	 * A rule with the defaults filled in.
	 *
	 * @param array<string, mixed> $r What differs.
	 * @return array<string, mixed>
	 */
	private function rule( array $r ): array {
		return $r + array(
			'target'    => 'service',
			'option'    => '',
			'choice'    => '',
			'mode'      => 'percent',
			'value'     => 0,
			'services'  => array(),
			'locations' => array(),
			'days'      => array(),
			'from'      => null,
			'to'        => null,
			'date_from' => '',
			'date_to'   => '',
			'min_hours' => 0,
		);
	}

	public function test_weekend_percent(): void {
		$c = $this->calc(
			array(
				$this->rule(
					array(
						'days'  => array( 6, 7 ),
						'value' => 20,
					)
				),
			)
		);
		// 2026-12-19 is a Saturday, 2026-12-21 a Monday.
		$this->assertSame( 120.0, $c->amount( 'standard', 2, array(), '', '2026-12-19', '10:00' ) );
		$this->assertSame( 100.0, $c->amount( 'standard', 2, array(), '', '2026-12-21', '10:00' ) );
		// No day chosen yet: no weekday rule.
		$this->assertSame( 100.0, $c->amount( 'standard', 2, array() ) );
	}

	public function test_each_part_of_the_session_at_its_own_price(): void {
		$c = $this->calc(
			array(
				$this->rule(
					array(
						'mode'  => 'set',
						'value' => 80,
						'from'  => 18,
						'to'    => 23,
					)
				),
			)
		);
		// 17–19: one hour at 50, one at 80.
		$this->assertSame( 130.0, $c->amount( 'standard', 2, array(), '', '2026-12-21', '17:00' ) );
		// 17:30–18:30: half and half.
		$this->assertSame( 65.0, $c->amount( 'standard', 1, array(), '', '2026-12-21', '17:30' ) );
		// No time (request without a calendar): rules with a time are left out.
		$this->assertSame( 100.0, $c->amount( 'standard', 2, array(), '', '2026-12-21', '' ) );
	}

	public function test_time_past_midnight(): void {
		$c = $this->calc(
			array(
				$this->rule(
					array(
						'mode'  => 'add',
						'value' => 10,
						'from'  => 22,
						'to'    => 6,
					)
				),
			)
		);
		$this->assertSame( 50.0 + 60, $c->amount( 'standard', 2, array(), '', '2026-12-21', '21:00' ) );
		$this->assertSame( 60.0, $c->amount( 'standard', 1, array(), '', '2026-12-21', '05:00' ) );
	}

	public function test_first_set_wins_and_percents_and_sums_add_up(): void {
		$c = $this->calc(
			array(
				$this->rule(
					array(
						'mode'  => 'set',
						'value' => 40,
					)
				),
				$this->rule(
					array(
						'mode'  => 'set',
						'value' => 90,
					)
				),
				$this->rule( array( 'value' => 10 ) ),
				$this->rule( array( 'value' => 15 ) ),
				$this->rule(
					array(
						'mode'  => 'add',
						'value' => -5,
					)
				),
			)
		);
		// (40 × 1.25 − 5) × 2.
		$this->assertSame( 90.0, $c->amount( 'standard', 2, array() ) );
	}

	public function test_conditions_on_service_location_length_and_dates(): void {
		$c = $this->calc(
			array(
				$this->rule(
					array(
						'value'     => -10,
						'min_hours' => 3,
						'services'  => array( 'standard' ),
						'locations' => array( 'hall' ),
					)
				),
				$this->rule(
					array(
						'value'     => 50,
						'date_from' => '2026-12-31',
						'date_to'   => '2027-01-01',
					)
				),
			)
		);
		$this->assertSame( 135.0, $c->amount( 'standard', 3, array(), '', '', '', 'hall' ) );
		$this->assertSame( 150.0, $c->amount( 'standard', 3, array(), '', '', '', 'roof' ) );
		$this->assertSame( 100.0, $c->amount( 'standard', 2, array(), '', '', '', 'hall' ) );
		$this->assertSame( 150.0, $c->amount( 'standard', 2, array(), '', '2026-12-31', '12:00' ) );
		$this->assertSame( 100.0, $c->amount( 'standard', 2, array(), '', '2027-01-02', '12:00' ) );
	}

	public function test_a_rule_can_give_a_price_to_a_service_without_one(): void {
		$c = $this->calc(
			array(
				$this->rule(
					array(
						'mode'     => 'set',
						'value'    => 25,
						'services' => array( 'free' ),
						'days'     => array( 1 ),
					)
				),
			)
		);
		$this->assertSame( 50.0, $c->amount( 'free', 2, array(), '', '2026-12-21', '10:00' ) );
		$this->assertNull( $c->amount( 'free', 2, array(), '', '2026-12-22', '10:00' ) );
	}

	public function test_packages_keep_their_price(): void {
		$c = $this->calc( array( $this->rule( array( 'value' => 50 ) ) ) );
		$this->assertSame( 200.0, $c->amount( 'standard', 5, array(), 'p5' ) );
	}

	public function test_option_rules(): void {
		$c    = $this->calc(
			array(
				$this->rule(
					array(
						'target' => 'option',
						'option' => 'light',
						'mode'   => 'set',
						'value'  => 15,
						'days'   => array( 6 ),
					)
				),
				$this->rule(
					array(
						'target' => 'option',
						'option' => 'assistant',
						'value'  => 50,
						'from'   => 18,
					)
				),
				$this->rule(
					array(
						'target' => 'option',
						'option' => 'bg',
						'choice' => 'chroma',
						'mode'   => 'add',
						'value'  => 5,
					)
				),
				$this->rule(
					array(
						'target' => 'option',
						'option' => 'bg',
						'choice' => 'white',
						'mode'   => 'set',
						'value'  => 0,
					)
				),
			)
		);
		$opts = array(
			'light'     => '1',
			'assistant' => '1',
			'bg'        => 'chroma',
		);
		// Saturday 17–19: 100 for the hours, light 15, assistant 20 + 30, chroma 35.
		$this->assertSame( 100.0 + 15 + 50 + 35, $c->amount( 'standard', 2, $opts, '', '2026-12-19', '17:00' ) );
		// Monday 10–12: light 10, assistant 40, chroma 35.
		$this->assertSame( 100.0 + 10 + 40 + 35, $c->amount( 'standard', 2, $opts, '', '2026-12-21', '10:00' ) );
		// The rule of another choice does not count.
		$this->assertSame( 100.0, $c->amount( 'standard', 2, array( 'bg' => 'white' ), '', '2026-12-21', '10:00' ) );
	}

	public function test_never_below_zero(): void {
		$c = $this->calc(
			array(
				$this->rule(
					array(
						'mode'  => 'add',
						'value' => -80,
					)
				),
			)
		);
		$this->assertSame( 0.0, $c->amount( 'standard', 2, array() ) );
	}
}
