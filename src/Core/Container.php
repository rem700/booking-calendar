<?php
/**
 * Service container.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

use Closure;

/**
 * Keeps the plugin's services. Each one is made once, on first use, by its factory.
 *
 * Factories get the container, so a service asks it for the services it depends on:
 *
 *     $c->set( Clock::class, fn () => new SystemClock() );
 *     $c->set( Slots::class, fn ( Container $c ) => new Slots( $c->get( Clock::class ) ) );
 */
final class Container {

	/**
	 * Factories by service id.
	 *
	 * @var array<string, Closure(Container): mixed>
	 */
	private array $factories = array();

	/**
	 * Services already made, by id.
	 *
	 * @var array<string, mixed>
	 */
	private array $instances = array();

	/**
	 * Ids being made right now, to catch a service that needs itself.
	 *
	 * @var array<string, true>
	 */
	private array $resolving = array();

	/**
	 * Registers a service, or replaces it (tests replace services with fakes).
	 *
	 * @param string  $id      Service id, usually the class or interface name.
	 * @param Closure $factory Makes the service from the container.
	 * @phpstan-param Closure(Container): mixed $factory
	 */
	public function set( string $id, Closure $factory ): void {
		$this->factories[ $id ] = $factory;
		unset( $this->instances[ $id ] );
	}

	/**
	 * Whether a service with this id is registered.
	 *
	 * @param string $id Service id.
	 */
	public function has( string $id ): bool {
		return isset( $this->factories[ $id ] ) || array_key_exists( $id, $this->instances );
	}

	/**
	 * Returns the service, making it on first use.
	 *
	 * @template T of object
	 * @param string|class-string<T> $id Service id.
	 * @return ($id is class-string<T> ? T : mixed)
	 * @throws ContainerException When the id is unknown or the service depends on itself.
	 */
	public function get( string $id ): mixed {
		if ( array_key_exists( $id, $this->instances ) ) {
			return $this->instances[ $id ];
		}
		if ( ! isset( $this->factories[ $id ] ) ) {
			throw new ContainerException( sprintf( 'Unknown service "%s".', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- for developers, never shown on a page.
		}
		if ( isset( $this->resolving[ $id ] ) ) {
			throw new ContainerException( sprintf( 'Service "%s" depends on itself.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- for developers, never shown on a page.
		}
		$this->resolving[ $id ] = true;
		try {
			$this->instances[ $id ] = ( $this->factories[ $id ] )( $this );
		} finally {
			unset( $this->resolving[ $id ] );
		}
		return $this->instances[ $id ];
	}
}
