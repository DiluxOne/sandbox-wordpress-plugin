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
}
