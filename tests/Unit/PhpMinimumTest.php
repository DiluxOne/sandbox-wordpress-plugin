<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The plugin supports only PHP versions PHP itself still supports: 8.3 and newer (#71).
 */
class PhpMinimumTest extends TestCase {
	const MINIMUM = '8.3';

	private static function root(): string {
		return dirname( __DIR__, 2 );
	}

	private static function composer(): array {
		return json_decode( (string) file_get_contents( self::root() . '/composer.json' ), true );
	}

	/**
	 * `Requires PHP` as scripts/php-versions.py reads it, from a file's header.
	 */
	private static function requires_php( string $file ): ?string {
		$text = (string) file_get_contents( self::root() . '/' . $file );
		if ( preg_match( '/^[ \t\/*#@]*Requires PHP:[ \t]*(\S+)/im', $text, $m ) ) {
			return $m[1];
		}
		return null;
	}

	public function test_the_checks_read_php_8_3_as_the_plugins_minimum() {
		// scripts/php-versions.py reads the main file first: the shared checks start there.
		$this->assertSame( self::MINIMUM, self::requires_php( 'diluxone-sandbox.php' ) );

		$composer = self::composer();
		$this->assertSame( '>=' . self::MINIMUM, $composer['require']['php'] ?? null );
		// Composer resolves the dev tools for the oldest supported PHP, even on the tools' PHP.
		$this->assertSame( self::MINIMUM, $composer['config']['platform']['php'] ?? null );
	}

	public function test_the_readme_and_the_main_file_both_require_php_8_3() {
		$this->assertSame( self::MINIMUM, self::requires_php( 'readme.txt' ) );
		$this->assertSame( self::MINIMUM, self::requires_php( 'diluxone-sandbox.php' ) );
	}

	public function test_the_changelog_announces_the_breaking_change() {
		$fragment = self::root() . '/changelog.d/71.md';
		$this->assertFileExists( $fragment );

		$lines = file( $fragment, FILE_IGNORE_NEW_LINES );
		$first = (string) ( $lines[0] ?? '' );
		$this->assertStringStartsWith( '* Breaking changes:', $first );
		$this->assertStringContainsString( 'PHP ' . self::MINIMUM, $first );
	}

	/**
	 * Whether a Composer `php` constraint as packages write it (`>=7.3`,
	 * `^7.2 || ^8.0`, `^7.4|^8.0`, `~8.1`, `8.*`) accepts a version.
	 */
	private static function accepts( string $constraint, string $version ): bool {
		foreach ( preg_split( '/\s*\|\|?\s*/', trim( $constraint ) ) as $alternative ) {
			$all = true;
			foreach ( preg_split( '/\s*,\s*|\s+/', $alternative ) as $term ) {
				if ( ! self::accepts_term( $term, $version ) ) {
					$all = false;
					break;
				}
			}
			if ( $all ) {
				return true;
			}
		}
		return false;
	}

	private static function accepts_term( string $term, string $version ): bool {
		if ( '*' === $term ) {
			return true;
		}
		if ( ! preg_match( '/^(>=|<=|>|<|==|=|!=|\^|~)?v?(\d+(?:\.(?:\d+|\*))*)$/', $term, $m ) ) {
			self::fail( "Unread php constraint term: {$term}" );
		}
		list( , $op, $bound ) = $m;
		$parts = explode( '.', $bound );
		if ( in_array( '*', $parts, true ) ) {
			$fixed = array_slice( $parts, 0, (int) array_search( '*', $parts, true ) );
			$given = array_slice( explode( '.', $version ), 0, count( $fixed ) );
			return $fixed === $given;
		}
		switch ( $op ) {
			case '^':
				$next = ( '0' === $parts[0] && isset( $parts[1] ) ) ? '0.' . ( (int) $parts[1] + 1 ) : ( (int) $parts[0] + 1 ) . '.0';
				return version_compare( $version, $bound, '>=' ) && version_compare( $version, $next, '<' );
			case '~':
				$keep = max( 1, count( $parts ) - 1 );
				$head = array_slice( $parts, 0, $keep );
				$head[ $keep - 1 ] = (int) $head[ $keep - 1 ] + 1;
				return version_compare( $version, $bound, '>=' ) && version_compare( $version, implode( '.', $head ), '<' );
			case '':
			case '=':
			case '==':
				return version_compare( $version, $bound, '==' );
			default:
				return version_compare( $version, $bound, $op );
		}
	}

	public function test_no_npm_manifest_and_every_dev_tool_resolves_on_php_8_3() {
		foreach ( array( 'package.json', 'package-lock.json', 'npm-shrinkwrap.json', 'yarn.lock', 'pnpm-lock.yaml' ) as $manifest ) {
			$this->assertFileDoesNotExist( self::root() . '/' . $manifest );
		}

		// Composer resolves for 8.3, whatever PHP it runs on.
		$this->assertSame( self::MINIMUM, self::composer()['config']['platform']['php'] ?? null );

		// The committed lock, not vendor/: the tools installed where the suite
		// runs may have been resolved elsewhere (the base's manifest, another PHP).
		$lock_file = self::root() . '/composer.lock';
		$this->assertFileExists( $lock_file, 'composer.lock pins the dev tools resolved for PHP 8.3.' );
		$lock = json_decode( (string) file_get_contents( $lock_file ), true );
		$this->assertSame( self::MINIMUM, $lock['platform-overrides']['php'] ?? null );
		$packages = array_merge( $lock['packages'] ?? array(), $lock['packages-dev'] ?? array() );
		$this->assertNotEmpty( $packages );
		foreach ( $packages as $package ) {
			$php = $package['require']['php'] ?? '*';
			$this->assertTrue(
				self::accepts( $php, self::MINIMUM . '.0' ),
				"{$package['name']} {$package['version']} needs PHP {$php}, which 8.3 does not meet."
			);
		}
	}

	public function test_the_suite_runs_on_every_supported_php_and_none_older() {
		$php = self::composer()['require']['php'] ?? '';
		foreach ( array( '8.3.0', '8.4.0', '8.5.0' ) as $supported ) {
			$this->assertTrue( self::accepts( $php, $supported ), "composer.json's php ({$php}) refuses {$supported}." );
		}
		foreach ( array( '7.4.0', '8.0.0', '8.1.0', '8.2.0' ) as $unsupported ) {
			$this->assertFalse( self::accepts( $php, $unsupported ), "composer.json's php ({$php}) still accepts {$unsupported}." );
		}
		// The PHP this suite runs on, 8.3 or the tools' 8.5, is one the plugin supports.
		$this->assertTrue( self::accepts( $php, PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION ), 'This PHP, ' . PHP_VERSION . ', is not one the plugin supports.' );
	}

	public function test_the_constraint_reader_agrees_with_composer() {
		$this->assertTrue( self::accepts( '>=7.3', '8.3.0' ) );
		$this->assertTrue( self::accepts( '^7.2 || ^8.0', '8.3.0' ) );
		$this->assertTrue( self::accepts( '^7.4|^8.0', '8.3.0' ) );
		$this->assertTrue( self::accepts( '~8.1', '8.3.0' ) );
		$this->assertTrue( self::accepts( '8.*', '8.3.0' ) );
		$this->assertTrue( self::accepts( '>=8.1 <8.5', '8.3.0' ) );
		$this->assertFalse( self::accepts( '>=8.4', '8.3.0' ) );
		$this->assertFalse( self::accepts( '^7.4', '8.3.0' ) );
		$this->assertFalse( self::accepts( '~8.4.0', '8.3.0' ) );
		$this->assertFalse( self::accepts( '>=7.4, <8.3', '8.3.0' ) );
	}
}
