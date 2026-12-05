<?php
/**
 * Script output tests (Support\Assets::as_module() and Support\Json): run by
 * tests/php/run.sh inside the dev site's WordPress. Never shipped (/tests is
 * in .distignore).
 *
 *   - WordPress's real script printing: only the `src` tag of Pixline's own
 *     handles becomes a module; the `before` and `after` inline scripts stay
 *     classic; other handles are untouched;
 *   - JSON printed in an inline script cannot close it, and a value that
 *     cannot be encoded gives {}.
 *
 * @package Pixline
 */

use Pixline\Elementor\Module;
use Pixline\Support\Assets;
use Pixline\Support\Json;

defined( 'ABSPATH' ) || exit;

$GLOBALS['pixline_failed'] = 0;
$GLOBALS['pixline_ran']    = 0;

/**
 * Check two values are the same (as JSON).
 *
 * @param mixed  $actual   Got.
 * @param mixed  $expected Wanted.
 * @param string $what     What it is.
 */
function pixline_so_eq( $actual, $expected, string $what ): void {
	++$GLOBALS['pixline_ran'];

	$a = wp_json_encode( $actual );
	$e = wp_json_encode( $expected );

	if ( $a !== $e ) {
		++$GLOBALS['pixline_failed'];
		echo "  FAIL  $what: expected $e, got $a\n";
	}
}

/**
 * The `<script …>` opening tags in some HTML, each with its text up to `</script>`.
 *
 * @param string $html HTML.
 * @return array<int, array{0: string, 1: string}> Opening tag, body.
 */
function pixline_so_scripts( string $html ): array {
	preg_match_all( '#(<script\b[^>]*>)(.*?)</script>#s', $html, $m, PREG_SET_ORDER );

	return array_map( static fn( array $s ): array => array( $s[1], $s[2] ), $m );
}

// ── The real script_loader_tag output ───────────────────────────────────────

$evil = '</script><script>alert(1)</script>';
add_filter(
	'pixline_frontend_config',
	static function ( $config ) use ( $evil ) {
		$config['evil'] = $evil;
		$config['url']  = 'https://example.test/a?b=1&c=2';

		return $config;
	}
);

// Registered as WordPress registers it on `wp_enqueue_scripts`, in a clean state.
wp_deregister_script( Assets::FRONTEND );
( new ReflectionProperty( Module::class, 'registered' ) )->setValue( null, false );
Module::register_frontend();
wp_add_inline_script( Assets::FRONTEND, 'window.afterRan=1;', 'after' );
wp_register_script( 'pixline-test-other', 'https://example.test/other.js', array(), '1', array( 'in_footer' => true ) );
wp_add_inline_script( 'pixline-test-other', 'window.otherBefore=1;', 'before' );

ob_start();
wp_scripts()->do_items( array( Assets::FRONTEND, 'pixline-test-other' ) );
$html = (string) ob_get_clean();

$scripts = pixline_so_scripts( $html );
$by_id   = array();
foreach ( $scripts as $script ) {
	if ( 1 === preg_match( '/\sid=["\']([^"\']+)["\']/', $script[0], $id ) ) {
		$by_id[ $id[1] ] = $script;
	}
}

pixline_so_eq( isset( $by_id['pixline-frontend-js'] ), true, 'the frontend script tag is printed' );
pixline_so_eq( 1 === preg_match( '/^<script type="module"[^>]*\ssrc="[^"]+"/', $by_id['pixline-frontend-js'][0] ?? '' ), true, 'the src tag is a module' );
pixline_so_eq( substr_count( $by_id['pixline-frontend-js'][0] ?? '', 'type=' ), 1, 'with one type attribute' );
pixline_so_eq( str_contains( $by_id['pixline-frontend-js-before'][0] ?? 'type="module"', 'type=' ), false, 'the before (config) script is a classic script' );
pixline_so_eq( str_contains( $by_id['pixline-frontend-js-before'][1] ?? '', 'window.pixline=' ), true, 'and it holds the config' );
pixline_so_eq( str_contains( $by_id['pixline-frontend-js-after'][0] ?? 'type="module"', 'type=' ), false, 'the after script is a classic script' );
pixline_so_eq( str_contains( $by_id['pixline-test-other-js'][0] ?? 'type="module"', 'type="module"' ), false, "another plugin's script is not touched" );
pixline_so_eq( str_contains( $by_id['pixline-test-other-js-before'][0] ?? 'type="module"', 'type="module"' ), false, "and neither is its inline script" );
pixline_so_eq( substr_count( $html, 'type="module"' ), 1, 'exactly one module in all the output' );

// The config's text stays inside its one script.
$config_body = $by_id['pixline-frontend-js-before'][1] ?? '';
pixline_so_eq( str_contains( $config_body, '</script' ) || str_contains( $config_body, '<script' ), false, 'a </script> in the filtered config does not appear in the inline script' );
pixline_so_eq( str_contains( $html, 'alert(1)</script>' ), false, 'and cannot close it' );
pixline_so_eq( str_contains( $config_body, '\u003C/script\u003E' ), true, 'it is written as an escape' );
pixline_so_eq( str_contains( $config_body, 'https://example.test/a?b=1\u0026c=2' ), true, 'slashes are left as they are, & is escaped' );

// as_module() on its own: attribute order, a type WordPress wrote, and non-source scripts.
pixline_so_eq( Assets::as_module( '<script src="x.js" id="pixline-frontend-js" defer></script>', Assets::FRONTEND ), '<script type="module" src="x.js" id="pixline-frontend-js" defer></script>', 'as_module: src first' );
pixline_so_eq( Assets::as_module( "<script type='text/javascript' src='x.js'></script>", Assets::FRONTEND ), '<script type="module" src=\'x.js\'></script>', 'as_module: a text/javascript type gives way' );
pixline_so_eq( Assets::as_module( '<script type="module" src="x.js"></script>', Assets::FRONTEND ), '<script type="module" src="x.js"></script>', 'as_module: a module stays one module' );
pixline_so_eq( Assets::as_module( '<script data-src="y" id="a"></script>', Assets::FRONTEND ), '<script data-src="y" id="a"></script>', 'as_module: data-src is not src' );
pixline_so_eq( Assets::as_module( '<script src="x.js"></script>', 'jquery' ), '<script src="x.js"></script>', 'as_module: not ours, not touched' );

// ── Json::object_for_script() ───────────────────────────────────────────────

$json = Json::object_for_script( array( 'a' => $evil, 'b' => '<!-- x -->', 'u' => 'a/b' ) );
pixline_so_eq( str_contains( $json, '<' ) || str_contains( $json, '>' ), false, 'no < or > survives' );
pixline_so_eq( json_decode( $json, true ), array( 'a' => $evil, 'b' => '<!-- x -->', 'u' => 'a/b' ), 'and the value decodes to the same' );
pixline_so_eq( str_contains( $json, 'a/b' ), true, 'slashes are not escaped' );
pixline_so_eq( Json::object_for_script( array() ), '{}', 'an empty array is an object' );
pixline_so_eq( Json::object_for_script( array( 'a', 'b' ) ), '{"0":"a","1":"b"}', 'a list is an object too' );
pixline_so_eq( Json::object_for_script( array( 'x' => INF ) ), '{}', 'INF cannot be encoded: {}' );
pixline_so_eq( Json::object_for_script( array( 'x' => NAN ) ), '{}', 'NAN cannot be encoded: {}' );
pixline_so_eq( Json::object_for_script( 'not an array' ), '{}', 'not an array: {}' );
pixline_so_eq( Json::object_for_script( null ), '{}', 'null: {}' );

echo "Script output: {$GLOBALS['pixline_ran']} checks, {$GLOBALS['pixline_failed']} failed\n";

if ( $GLOBALS['pixline_failed'] > 0 ) {
	exit( 1 );
}
