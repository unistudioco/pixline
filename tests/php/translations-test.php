<?php
/**
 * Support\Translations finds the JSON files WordPress.org language packs and
 * `wp i18n make-json` write: `<text domain>-<locale>-<md5 of source>.json` in
 * wp-content/languages/plugins. Run by tests/php/run.sh inside the dev site's
 * WordPress. Never shipped (/tests is in .distignore).
 *
 * The rename to Pixline once made this look for `pixline-<locale>-…` (the
 * handle prefix) instead of the text domain, so every JS string stayed in
 * English on translated sites while PHP strings translated.
 *
 * @package Pixline
 */

use Pixline\Support\Translations;

defined( 'ABSPATH' ) || exit;

$GLOBALS['pixline_failed'] = 0;
$GLOBALS['pixline_ran']    = 0;

/**
 * Check a condition.
 *
 * @param bool   $ok   Whether it holds.
 * @param string $what What it is.
 */
function pixline_tr_ok( bool $ok, string $what ): void {
	++$GLOBALS['pixline_ran'];
	if ( ! $ok ) {
		++$GLOBALS['pixline_failed'];
		echo "  FAIL  $what\n";
	}
}

$pixline_locale = 'xx_XX';
$pixline_source = 'assets/src/js/editor/panel.js';
$pixline_dir    = WP_LANG_DIR . '/plugins';
$pixline_file   = $pixline_dir . '/pixline-for-elementor-' . $pixline_locale . '-' . md5( $pixline_source ) . '.json';
$pixline_wrong  = $pixline_dir . '/pixline-' . $pixline_locale . '-' . md5( $pixline_source ) . '.json';
$pixline_made   = ! is_dir( $pixline_dir ) && wp_mkdir_p( $pixline_dir );

$pixline_json = array(
	'domain'      => 'messages',
	'locale_data' => array(
		'messages' => array(
			''        => array( 'domain' => 'messages', 'lang' => $pixline_locale ),
			'Timeline' => array( 'Zeitleiste-test' ),
		),
	),
);

// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture in the dev site only.
file_put_contents( $pixline_file, wp_json_encode( $pixline_json ) );

$pixline_merged = Translations::merge( array( $pixline_source ), $pixline_locale );
pixline_tr_ok( false !== $pixline_merged, 'a language-pack file named after the text domain is found' );
pixline_tr_ok( is_string( $pixline_merged ) && str_contains( $pixline_merged, 'Zeitleiste-test' ), 'its strings are in the merged translations' );

wp_delete_file( $pixline_file );

// The handle prefix alone is not the text domain: such a file is not a language pack.
// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture in the dev site only.
file_put_contents( $pixline_wrong, wp_json_encode( $pixline_json ) );
pixline_tr_ok( false === Translations::merge( array( $pixline_source ), $pixline_locale ), 'a file named with the handle prefix (pixline-) is not read' );
wp_delete_file( $pixline_wrong );

if ( $pixline_made ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- remove the folder this test made.
	rmdir( $pixline_dir );
}

printf( "Translations: %d checks, %d failed\n", (int) $GLOBALS['pixline_ran'], (int) $GLOBALS['pixline_failed'] );

if ( $GLOBALS['pixline_failed'] > 0 ) {
	exit( 1 );
}
