<?php
/**
 * The assistant's settings in an option.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Ai\AiSettings;
use Shootbook\Ai\KeyBox;
use Shootbook\Ai\Models;
use Shootbook\Core\Mail\Outbox;
use Shootbook\Core\Settings;

/**
 * Keeps the key (encrypted), the model, the limit, this month's spending and the journal
 * in the option bkb_ai. It is not part of the settings export. A key in the constant
 * SHOOTBOOK_ANTHROPIC_KEY in wp-config.php is used instead of a saved one.
 */
final class OptionAiSettings implements AiSettings {

	public const OPTION = 'bkb_ai';

	/** How many calls the journal keeps. */
	public const JOURNAL = 100;

	/**
	 * Sets up the service.
	 *
	 * @param Settings    $settings The settings.
	 * @param Outbox      $outbox E-mails.
	 * @param SiteProfile $site Name, languages and addresses of the site.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly Outbox $outbox,
		private readonly SiteProfile $site
	) {
	}

	/**
	 * The option with all its fields.
	 *
	 * @return array{key: string, model: string, limit: float, tokens: int, mask: bool, month: string, spent: float, used: int, warned: string, journal: list<array<string, mixed>>}
	 */
	public static function get(): array {
		$o = (array) get_option( self::OPTION, array() );
		return array(
			'key'     => (string) ( $o['key'] ?? '' ),
			'model'   => Models::valid( (string) ( $o['model'] ?? '' ) ),
			'limit'   => max( 0.0, (float) ( $o['limit'] ?? 0 ) ),
			'tokens'  => max( 0, (int) ( $o['tokens'] ?? 0 ) ),
			'mask'    => (bool) ( $o['mask'] ?? true ),
			'month'   => (string) ( $o['month'] ?? '' ),
			'spent'   => (float) ( $o['spent'] ?? 0 ),
			'used'    => (int) ( $o['used'] ?? 0 ),
			'warned'  => (string) ( $o['warned'] ?? '' ),
			'journal' => array_values( (array) ( $o['journal'] ?? array() ) ),
		);
	}

	/**
	 * Changes some fields.
	 *
	 * @param array<string, mixed> $data Fields to change.
	 */
	public static function set( array $data ): void {
		update_option( self::OPTION, array_merge( self::get(), $data ), false );
	}

	/** The box that encrypts the key with the site's salt. */
	public static function box(): KeyBox {
		return new KeyBox( wp_salt( 'auth' ) );
	}

	/** Whether the key comes from wp-config.php. */
	public static function key_in_config(): bool {
		return defined( 'SHOOTBOOK_ANTHROPIC_KEY' ) && '' !== (string) constant( 'SHOOTBOOK_ANTHROPIC_KEY' );
	}

	/**
	 * Saves a new key, encrypted; '' removes it.
	 *
	 * @param string $key The API key.
	 */
	public static function save_key( string $key ): void {
		self::set( array( 'key' => self::box()->seal( $key ) ) );
	}

	/** The current month, like 2026-12, in the site's time zone. */
	private static function month(): string {
		return (string) wp_date( 'Y-m' );
	}

	/** The API key, or ''. */
	public function key(): string {
		if ( self::key_in_config() ) {
			return (string) constant( 'SHOOTBOOK_ANTHROPIC_KEY' );
		}
		return self::box()->open( self::get()['key'] );
	}

	/** The model id. */
	public function model(): string {
		return self::get()['model'];
	}

	/** The monthly limit in dollars; 0 for none. */
	public function monthly_limit(): float {
		return self::get()['limit'];
	}

	/** The monthly limit in tokens; 0 for none. */
	public function token_limit(): int {
		return self::get()['tokens'];
	}

	/** Tokens used this month. */
	public function tokens_used(): int {
		$o = self::get();
		return self::month() === $o['month'] ? $o['used'] : 0;
	}

	/** Whether contacts are hidden from the model. */
	public function mask_contacts(): bool {
		return self::get()['mask'];
	}

	/** Dollars spent this month. */
	public function spent(): float {
		$o = self::get();
		return self::month() === $o['month'] ? $o['spent'] : 0.0;
	}

	/**
	 * Notes one call.
	 *
	 * @param array{feature: string, model: string, input: int, output: int, cost: float, client: int, error: string} $entry The call.
	 */
	public function record( array $entry ): void {
		$o     = self::get();
		$month = self::month();
		$same  = $month === $o['month'];
		$spent = ( $same ? $o['spent'] : 0.0 ) + $entry['cost'];
		$used  = ( $same ? $o['used'] : 0 ) + $entry['input'] + $entry['output'];
		array_unshift( $o['journal'], array( 'time' => time() ) + $entry );
		$data = array(
			'month'   => $month,
			'spent'   => $spent,
			'used'    => $used,
			'journal' => array_slice( $o['journal'], 0, self::JOURNAL ),
		);
		$near = ( $o['limit'] > 0 && $spent >= 0.8 * $o['limit'] ) || ( $o['tokens'] > 0 && $used >= 0.8 * $o['tokens'] );
		if ( $near && $o['warned'] !== $month ) {
			$data['warned'] = $month;
			$this->warn( $spent, $used, $o['limit'], $o['tokens'] );
		}
		self::set( $data );
	}

	/**
	 * Tells the admin by e-mail that 80% of a monthly limit is used.
	 *
	 * @param float $spent  Dollars spent this month.
	 * @param int   $used   Tokens used this month.
	 * @param float $limit  The limit in dollars, or 0.
	 * @param int   $tokens The limit in tokens, or 0.
	 */
	private function warn( float $spent, int $used, float $limit, int $tokens ): void {
		$to = (string) $this->settings->get( 'notify' );
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$this->outbox->send(
			$to,
			/* translators: %s: site name */
			sprintf( __( '%s: the AI assistant has used most of its monthly limit', 'shootbook' ), $this->site->name() ),
			sprintf(
				/* translators: 1: tokens used, 2: token limit, 3: dollars spent, 4: limit in dollars */
				__( "The AI assistant has used most of its monthly limit.\nTokens: %1\$s of %2\$s.\nCost: about \$%3\$s of \$%4\$s.\nWhen a limit is reached, the assistant buttons stop working until the next month. You can change the limits on the AI assistant page.", 'shootbook' ),
				number_format_i18n( $used ),
				$tokens > 0 ? number_format_i18n( $tokens ) : '—',
				number_format( $spent, 2 ),
				$limit > 0 ? number_format( $limit, 2 ) : '—'
			) . "\n\n" . admin_url( 'edit.php?post_type=bk_booking&page=bkb-ai' )
		);
	}
}
