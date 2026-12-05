<?php
/**
 * Plugin Name:       Pixline – Timeline Animations & Scroll Effects for Elementor
 * Plugin URI:        https://pixline.unistudio.co/
 * Description:       Timeline, entrance, hover and scroll animation for Elementor, in a visual motion panel.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  elementor
 * Author:            UniStudio
 * Author URI:        https://unistudio.co
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pixline-for-elementor
 * Domain Path:       /languages
 *
 * @package Pixline
 */

defined( 'ABSPATH' ) || exit;

// Keep this file parseable on any PHP: WordPress refuses activation below
// "Requires PHP", but a site that already runs Pixline can still be moved
// to an older PHP. Typed code starts in src/.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	return;
}

define( 'PIXLINE_VERSION', '1.0.0' );
define( 'PIXLINE_FILE', __FILE__ );
define( 'PIXLINE_PATH', plugin_dir_path( __FILE__ ) );
define( 'PIXLINE_URL', plugin_dir_url( __FILE__ ) );

if ( ! is_readable( PIXLINE_PATH . 'vendor/autoload.php' ) ) {
	return;
}

require_once PIXLINE_PATH . 'vendor/autoload.php';

Pixline\Plugin::boot();
