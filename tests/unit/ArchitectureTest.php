<?php
/**
 * The borders between the parts of the plugin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests;

use PhpToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionFunction;
use ReflectionParameter;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Plugin;
use SplFileInfo;

/**
 * The rules of the plugin do not know about WordPress: it is reached through interfaces, and the
 * classes behind them live in src/WordPress. Translations are the only exception.
 *
 * The bkb_* functions are for the site's own code: the classes of the plugin do not use them.
 */
final class ArchitectureTest extends TestCase {

	private const TRANSLATIONS = array( '__', '_x', '_n' );

	/**
	 * Every class file of the plugin.
	 *
	 * @return iterable<string, array{string}>
	 */
	public static function files(): iterable {
		$src = dirname( __DIR__, 2 ) . '/src/';
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $src, RecursiveDirectoryIterator::SKIP_DOTS ) ) as $file ) {
			if ( $file instanceof SplFileInfo && 'php' === $file->getExtension() ) {
				$name = substr( $file->getPathname(), strlen( $src ) );
				yield $name => array( $name );
			}
		}
	}

	#[DataProvider( 'files' )]
	public function test_keeps_its_borders( string $name ): void {
		$code  = (string) file_get_contents( dirname( __DIR__, 2 ) . '/src/' . $name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the plugin.
		$calls = self::calls( $code );
		if ( ! str_starts_with( $name, 'WordPress/' ) && 'Plugin.php' !== $name ) {
			$this->assertSame( array(), self::platform_names( $code ), 'Names of src/WordPress outside it.' );
			$this->assertSame( array(), array_values( array_filter( $calls, self::foreign( ... ) ) ), 'Functions of WordPress outside src/WordPress.' );
		}
		$this->assertSame( array(), array_values( array_filter( $calls, static fn ( string $f ): bool => str_starts_with( $f, 'bkb_' ) ) ), 'bkb_* functions: ask for the class in the constructor.' );
	}

	/**
	 * The container finds a class for everything the constructors ask for.
	 */
	public function test_every_constructor_can_be_served(): void {
		$classes = array();
		foreach ( self::files() as list( $name ) ) {
			$class = 'Shootbook\\' . str_replace( '/', '\\', substr( $name, 0, -4 ) );
			if ( ctype_upper( basename( $name )[0] ) && class_exists( $class ) ) {
				$classes[] = new ReflectionClass( $class );
			}
		}
		$container = new Container();
		$container->set( Plugin::class, static fn () => null );
		foreach ( $classes as $class ) {
			if ( $class->implementsInterface( ServiceProvider::class ) ) {
				$provider = $class->newInstance();
				$this->assertInstanceOf( ServiceProvider::class, $provider );
				$provider->register( $container );
			}
		}
		$missing = array();
		foreach ( $classes as $class ) {
			$wanted = $class->getConstructor()?->getParameters() ?? array();
			$types  = array_map( static fn ( ReflectionParameter $p ): string => ltrim( (string) $p->getType(), '?' ), $wanted );
			foreach ( $types as $type ) {
				if ( interface_exists( $type ) && str_starts_with( $type, 'Shootbook\\' ) && ! $container->has( $type ) ) {
					$missing[] = $class->getName() . ' needs ' . $type;
				}
			}
		}
		$this->assertSame( array(), $missing );
	}

	/**
	 * Functions called in the code, without methods and constructors.
	 *
	 * @param string $code PHP code.
	 * @return list<string>
	 */
	private static function calls( string $code ): array {
		$tokens = array_values( array_filter( PhpToken::tokenize( $code ), static fn ( PhpToken $t ): bool => ! $t->isIgnorable() ) );
		$out    = array();
		foreach ( $tokens as $i => $t ) {
			if ( ! $t->is( array( T_STRING, T_NAME_FULLY_QUALIFIED ) ) || '(' !== ( $tokens[ $i + 1 ]->text ?? '' ) ) {
				continue;
			}
			if ( $i > 0 && $tokens[ $i - 1 ]->is( array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NEW, T_FUNCTION, T_CASE, '#[', T_ATTRIBUTE ) ) ) {
				continue;
			}
			$out[] = ltrim( $t->text, '\\' );
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Names from the Shootbook\WordPress namespace.
	 *
	 * @param string $code PHP code.
	 * @return list<string>
	 */
	private static function platform_names( string $code ): array {
		$names = array();
		foreach ( PhpToken::tokenize( $code ) as $t ) {
			if ( $t->is( array( T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED ) ) && str_starts_with( ltrim( $t->text, '\\' ), 'Shootbook\\WordPress' ) ) {
				$names[] = $t->text;
			}
		}
		return $names;
	}

	/**
	 * Whether the function is neither PHP's own nor a translation.
	 *
	 * @param string $name Function.
	 */
	private static function foreign( string $name ): bool {
		return ! in_array( $name, self::TRANSLATIONS, true ) && ( ! function_exists( $name ) || ! ( new ReflectionFunction( $name ) )->isInternal() );
	}
}
