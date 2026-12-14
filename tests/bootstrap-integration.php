<?php
/**
 * The integration suite's bootstrap: WordPress of wp-env's tests site, from
 * inside its container (`npx wp-env run tests-cli`).
 */
require_once dirname( __DIR__ ) . '/vendor/autoload.php';
if ( empty( $_SERVER['HTTP_HOST'] ) ) {
	$host = '';
	if ( is_readable( '/var/www/html/wp-config.php' ) && preg_match( "/define\\(\\s*'DOMAIN_CURRENT_SITE'\\s*,\\s*'([^']+)'/", (string) file_get_contents( '/var/www/html/wp-config.php' ), $m ) ) {
		$host = $m[1];
	}
	$_SERVER['HTTP_HOST'] = '' !== $host ? $host : 'localhost';
}
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['REQUEST_URI'] = '/';
require_once '/var/www/html/wp-load.php';
