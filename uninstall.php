<?php
/**
 * Runs when Pixline is deleted from wp-admin → Plugins.
 *
 * Settings are removed only if "Delete data on uninstall" is on (Pixline →
 * Settings). Motion saved in Elementor pages is never touched.
 *
 * @package Pixline
 */

defined( 'ABSPATH' ) || exit;
// WordPress defines this only while it deletes the plugin: no other request runs this file.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	return;
}
require_once __DIR__ . '/vendor/autoload.php';

Pixline\Install\Uninstaller::run();
