<?php
namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * DiluxOne/.github#1211: the site's own setup (.wp-env.json's afterStart)
 * reached wordpress.org during the start, and the tests cannot reach it.
 */
final class OfflineTest extends TestCase {

	public function test_the_after_start_ran_online(): void {
		$this->assertContains( 'es_AR', get_available_languages(), 'afterStart installed es_AR from wordpress.org' );
	}

	public function test_an_external_request_is_blocked(): void {
		$response = wp_remote_get( 'https://api.wordpress.org/core/version-check/1.7/' );
		$this->assertInstanceOf( \WP_Error::class, $response );
		$this->assertSame( 'dx_offline', $response->get_error_code(), $response->get_error_message() );
	}

	public function test_the_site_itself_is_not_blocked_by_the_plugin(): void {
		$pre = apply_filters( 'pre_http_request', false, array(), home_url( '/' ) );
		$this->assertFalse( $pre );
	}
}
