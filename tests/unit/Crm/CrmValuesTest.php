<?php
/**
 * Tests of the client list's small values.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Crm;

use PHPUnit\Framework\TestCase;
use Shootbook\Crm\InstagramHandle;
use Shootbook\Crm\Stage;
use Shootbook\Crm\VisitSource;

/**
 * Stages, Instagram handles and visit sources.
 */
final class CrmValuesTest extends TestCase {

	public function test_stages_in_order(): void {
		$this->assertSame( array( 'new', 'replied', 'confirmed', 'prepaid', 'done', 'photos', 'review', 'lost' ), array_map( static fn ( Stage $s ) => $s->value, Stage::cases() ) );
		$this->assertTrue( Stage::Replied->is_waiting() );
		$this->assertFalse( Stage::Confirmed->is_waiting() );
	}

	public function test_stage_of_an_older_request(): void {
		$this->assertSame( Stage::Done, Stage::from_old_request( 'confirmed', true ) );
		$this->assertSame( Stage::Confirmed, Stage::from_old_request( 'confirmed', false ) );
		$this->assertSame( Stage::Lost, Stage::from_old_request( 'declined', false ) );
		$this->assertSame( Stage::New, Stage::from_old_request( 'pending', true ) );
	}

	public function test_instagram_handles(): void {
		$this->assertSame( 'studio.kate', InstagramHandle::normalize( ' @Studio.Kate ' ) );
		$this->assertSame( 'studio_kate', InstagramHandle::normalize( 'https://www.instagram.com/studio_kate/?hl=en' ) );
		$this->assertSame( 'kate', InstagramHandle::normalize( 'kate!' ) );
		$this->assertSame( '', InstagramHandle::normalize( '@' ) );
	}

	public function test_a_visit_record_keeps_known_fields_cut_to_150(): void {
		$json = (string) json_encode( // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- no WordPress in unit tests.
			array(
				's' => 'newsletter',
				'x' => 'unknown',
				'l' => str_repeat( 'a', 200 ),
				'r' => '',
			)
		);

		$this->assertSame(
			array(
				's' => 'NEWSLETTER',
				'l' => str_repeat( 'A', 150 ),
			),
			VisitSource::clean( $json, 'strtoupper' )
		);
		$this->assertSame( array(), VisitSource::clean( 'not json', 'strval' ) );
	}

	public function test_source_labels(): void {
		$this->assertSame(
			'newsletter / email',
			VisitSource::label(
				array(
					's' => 'newsletter',
					'm' => 'email',
				)
			)
		);
		$this->assertSame( 'Google Ads', VisitSource::label( array( 'g' => '1' ) ) );
		$this->assertSame( 'Instagram', VisitSource::label( array( 'r' => 'l.instagram.com' ) ) );
		$this->assertSame( 'Google', VisitSource::label( array( 'r' => 'www.google.hu' ) ) );
		$this->assertSame( 'Claude', VisitSource::label( array( 'r' => 'claude.ai' ) ) );
		$this->assertSame( 'blog.example.com', VisitSource::label( array( 'r' => 'www.blog.example.com' ) ) );
		$this->assertSame( 'Facebook / Instagram', VisitSource::label( array( 'f' => '1' ) ) );
		$this->assertNull( VisitSource::label( array( 'l' => '/book/' ) ), 'a direct visit' );
	}
}
