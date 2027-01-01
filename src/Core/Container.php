<?php
/**
 * Service container.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Keeps the plugin's services. Each one is made once, on first use.
 *
 * A class whose constructor asks only for other services needs no registration: the container
 * reads the types and passes them in. A factory is for the rest: which class stands behind an
 * interface, and classes that need plain values.
 *
 *     $c->set( Clock::class, fn () => new SystemClock() ); // An interface.
 *     $c->get( Slots::class );                            // Made by itself, with the clock above.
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
		if ( ! isset( $this->factories[ $id ] ) && ! class_exists( $id ) ) {
			throw new ContainerException( sprintf( 'Unknown service "%s".', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- for developers, never shown on a page.
		}
		if ( isset( $this->resolving[ $id ] ) ) {
			throw new ContainerException( sprintf( 'Service "%s" depends on itself.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- for developers, never shown on a page.
		}
		$this->resolving[ $id ] = true;
		try {
			$this->instances[ $id ] = isset( $this->factories[ $id ] ) ? ( $this->factories[ $id ] )( $this ) : $this->make( $id );
		} finally {
			unset( $this->resolving[ $id ] );
		}
		return $this->instances[ $id ];
	}

	/**
	 * Makes an object of a class, with the services its constructor asks for.
	 *
	 * @param string $class_name A class that exists.
	 * @throws ContainerException When the class cannot be made from services alone.
	 */
	private function make( string $class_name ): object {
		$class = class_exists( $class_name ) ? new ReflectionClass( $class_name ) : null;
		if ( ! $class?->isInstantiable() ) {
			throw new ContainerException( sprintf( '"%s" cannot be made without a factory.', $class_name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- for developers, never shown on a page.
		}
		$args = array();
		foreach ( $class->getConstructor()?->getParameters() ?? array() as $param ) {
			$type = $param->getType();
			if ( ! $type instanceof ReflectionNamedType || $type->isBuiltin() ) {
				throw new ContainerException( sprintf( '"%s" needs a factory: $%s is not a service.', $class_name, $param->getName() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- for developers, never shown on a page.
			}
			$args[] = $this->get( $type->getName() );
		}
		return $class->newInstanceArgs( $args );
	}
}
