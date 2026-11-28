<?php
/**
 * Tests of the client journal.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Crm;

use PHPUnit\Framework\TestCase;
use Shootbook\Crm\CrmJournal;
use Shootbook\Tests\Fakes\ArraySettings;
use Shootbook\Tests\Fakes\AtEmailCheck;
use Shootbook\Tests\Fakes\FixedClock;
use Shootbook\Tests\Fakes\InMemoryBookings;
use Shootbook\Tests\Fakes\InMemoryClients;
use Shootbook\Tests\Fakes\KeyTexts;
use Shootbook\Tests\Fakes\RecordingHooks;

/**
 * Requests make clients, answers move their stage, and everything goes into the history.
 */
final class CrmJournalTest extends TestCase {

	private InMemoryBookings $bookings;
	private InMemoryClients $clients;
	private RecordingHooks $hooks;
	private ArraySettings $settings;
	private CrmJournal $journal;

	protected function setUp(): void {
		$this->bookings = new InMemoryBookings();
		$this->clients  = new InMemoryClients();
		$this->hooks    = new RecordingHooks();
		$this->settings = new ArraySettings( array( 'crm' => array( 'source' => true ) ) );
		$this->journal  = new CrmJournal( $this->clients, $this->bookings, new KeyTexts(), $this->settings, $this->hooks, new FixedClock( 1800000000 ), new AtEmailCheck() );
	}

	/**
	 * A request of Anna with some fields changed.
	 *
	 * @param array<string, mixed> $more Fields to change.
	 */
	private function request( array $more = array() ): int {
		$id                          = (int) $this->bookings->create(
			array(
				'name'   => 'Anna',
				'email'  => ' Anna@Example.com ',
				'phone'  => '+36 1',
				'slang'  => '',
				'ui'     => 'hu',
				'status' => 'pending',
			),
			1700000000,
			1700003600,
			'standard'
		);
		$this->bookings->rows[ $id ] = array_merge( $this->bookings->rows[ $id ], $more );
		return $id;
	}

	public function test_a_request_makes_a_client_and_a_history_line(): void {
		$id  = $this->request( array( 'src' => array( 'r' => 'instagram.com' ) ) );
		$cid = $this->journal->from_booking( $id );

		$c = $this->clients->find( $cid );
		$this->assertNotNull( $c );
		$this->assertSame( 'anna@example.com', $c['email'] );
		$this->assertSame( 'Instagram', $c['source'] );
		$this->assertSame( 'new', $c['stage'] );
		$this->assertSame( 'hu', $c['lang'] );
		$this->assertSame( '2027-01-15 08:00:00', $c['created'] );
		$this->assertSame( $cid, $this->bookings->client( $id ) );
		$this->assertSame( 'request', $this->clients->events[0]['type'] );
		$this->assertSame( 'request of Anna', $this->clients->events[0]['body'] );
		$this->assertSame( array( 'bkb_crm_event_added' ), $this->hooks->action_names() );
	}

	public function test_no_source_is_a_direct_visit_when_sources_are_on(): void {
		$cid = $this->journal->from_booking( $this->request() );
		$this->assertSame( '[direct_visit]', $this->clients->find( $cid )['source'] ?? null );

		$this->settings->cfg['crm']['source'] = false;
		$other                                = $this->request( array( 'email' => 'b@example.com' ) );
		$this->assertSame( '', $this->clients->find( $this->journal->from_booking( $other ) )['source'] ?? null );
	}

	public function test_the_same_e_mail_is_the_same_client_and_keeps_its_first_source(): void {
		$first  = $this->journal->from_booking( $this->request( array( 'src' => array( 'r' => 'google.com' ) ) ) );
		$second = $this->journal->from_booking(
			$this->request(
				array(
					'name' => 'Anna K',
					'src'  => array( 'r' => 'tiktok.com' ),
				)
			)
		);

		$this->assertSame( $first, $second );
		$this->assertSame( 'Google', $this->clients->find( $first )['source'] ?? null );
		$this->assertSame( 'Anna K', $this->clients->find( $first )['name'] ?? null );
		$this->assertCount( 2, $this->clients->events );
	}

	public function test_no_client_without_a_valid_e_mail(): void {
		$this->assertSame( 0, $this->journal->from_booking( $this->request( array( 'email' => 'nope' ) ) ) );
		$this->assertSame( array(), $this->clients->clients );
	}

	public function test_an_older_request_gets_its_date_and_a_stage_from_its_status(): void {
		$id  = $this->request(
			array(
				'status'  => 'declined',
				'created' => '2025-01-01 10:00:00',
			)
		);
		$cid = $this->journal->from_booking( $id, true );

		$c = $this->clients->find( $cid );
		$this->assertSame( 'lost', $c['stage'] ?? null );
		$this->assertSame( '[declined]', $c['lost_reason'] ?? null );
		$this->assertSame( '2025-01-01 10:00:00', $c['created'] ?? null );
		$this->assertSame( '', $c['source'] ?? null, 'older requests do not guess a direct visit' );
	}

	public function test_confirming_moves_the_stage_and_notes_it(): void {
		$id  = $this->request();
		$cid = $this->journal->from_booking( $id );
		$this->journal->status_changed( $id, 'confirmed' );

		$this->assertSame( 'confirmed', $this->clients->find( $cid )['stage'] ?? null );
		$bodies = array_column( $this->clients->events, 'body' );
		$this->assertSame( array( 'request of Anna', '[confirmed_event][client_mailed]', 'stage:confirmed' ), $bodies );
	}

	public function test_declining_a_request_without_a_client_makes_the_client_first(): void {
		$id = $this->request();
		$this->journal->status_changed( $id, 'declined' );

		$cid = $this->bookings->client( $id );
		$this->assertSame( 'lost', $this->clients->find( $cid )['stage'] ?? null );
		$this->assertSame( '[declined]', $this->clients->find( $cid )['lost_reason'] ?? null );
		$this->assertSame( array( 'request', 'status', 'stage' ), array_column( $this->clients->events, 'type' ) );
	}

	public function test_the_same_stage_again_is_not_noted(): void {
		$cid = $this->journal->from_booking( $this->request() );
		$this->journal->set_stage( $cid, 'new' );
		$this->journal->set_stage( $cid, 'nonsense' );

		$this->assertCount( 1, $this->clients->events );
	}

	public function test_a_move_is_noted_only_for_a_known_client(): void {
		$id = $this->request();
		$this->journal->moved( $id, 'moved' );
		$this->assertSame( array(), $this->clients->events );

		$this->journal->from_booking( $id );
		$this->journal->moved( $id, 'moved' );
		$this->assertSame( array( 'request of Anna', 'moved' ), array_column( $this->clients->events, 'body' ) );
	}
}
