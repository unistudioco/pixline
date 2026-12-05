<?php
/**
 * `pixline_resolve`'s fourth argument (N-10a): run by tests/php/run.sh
 * inside the dev site's WordPress. Never shipped (/tests is in .distignore).
 *
 *   - a callback registered for four arguments gets { resolved, media,
 *     container }: the same conflict rule Conflicts::resolve() gives, the
 *     media query the element's own attributes carry (after
 *     `pixline_media_query`), and whether it is a Container;
 *   - a callback registered for three arguments still runs as before.
 *
 * @package Pixline
 */

use Pixline\Elementor\Conflicts;
use Pixline\Elementor\Module;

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
function pixline_ctx_eq( $actual, $expected, string $what ): void {
	++$GLOBALS['pixline_ran'];

	$a = wp_json_encode( $actual );
	$e = wp_json_encode( $expected );

	if ( $a !== $e ) {
		++$GLOBALS['pixline_failed'];
		echo "  FAIL  $what: expected $e, got $a\n";
	}
}

/**
 * Render one element's attributes, as Elementor would before it prints it.
 *
 * @param array<string, mixed> $settings Display settings.
 * @param string               $name     The element's name.
 * @return array<string, string> What it wrote on its wrapper.
 */
function pixline_ctx_render( array $settings, string $name = 'heading' ): array {
	$element = new class( $settings, $name ) {
		/** @var array<string, string> */
		public array $written = array();

		/**
		 * @param array<string, mixed> $settings Display settings.
		 * @param string               $name     Name.
		 */
		public function __construct( private array $settings, private string $name ) {}

		/** Settings. */
		public function get_settings_for_display(): array {
			return $this->settings;
		}

		/** Name. */
		public function get_name(): string {
			return $this->name;
		}

		/**
		 * Record a render attribute.
		 *
		 * @param string $key   Element key.
		 * @param string $name  Attribute.
		 * @param string $value Value.
		 */
		public function add_render_attribute( $key, $name, $value ): void {
			$this->written[ $name ] = $value;
		}
	};

	Module::apply_attributes( $element );

	return $element->written;
}

$pixline_seen = array();
$pixline_four = static function ( array $attrs, array $settings, $element, array $context ) use ( &$pixline_seen ): array {
	$pixline_seen[] = $context;
	return $attrs;
};
$pixline_three = static function ( array $attrs, array $settings, $element ): array {
	$attrs['data-pixline-probe-three'] = 'yes';
	return $attrs;
};

add_filter( 'pixline_resolve', $pixline_four, 10, 4 );
add_filter( 'pixline_resolve', $pixline_three, 10, 3 );

// An Entrance that a pin partly holds, off on mobile.
$pixline_settings = array(
	'pixline_type'       => 'reveal',
	'pixline_effect'     => 'fade-up',
	'pixline_sticky'     => 'yes',
	'pixline_mobile_off' => 'yes',
);

$pixline_written = pixline_ctx_render( $pixline_settings );
$pixline_context = $pixline_seen[0] ?? array();

pixline_ctx_eq( array_keys( $pixline_context ), array( 'resolved', 'media', 'container' ), 'the fourth argument has resolved, media and container' );
pixline_ctx_eq( $pixline_context['resolved'] ?? null, ( new Conflicts() )->resolve( $pixline_settings, false ), 'resolved is the conflict rule' );
pixline_ctx_eq( $pixline_context['resolved']['skip']['entrance'] ?? null, array( 'y' ), 'the pin takes the entrance’s rise (y), which the extension can see' );
pixline_ctx_eq( '' !== ( $pixline_context['media'] ?? '' ) && str_contains( $pixline_written['data-pixline-motion'] ?? '', "media: '" . $pixline_context['media'] . "'" ), true, 'media is the query the element’s own attribute carries' );
pixline_ctx_eq( $pixline_context['container'] ?? null, false, 'a widget is not a Container' );
pixline_ctx_eq( $pixline_written['data-pixline-probe-three'] ?? null, 'yes', 'a three-argument callback still runs' );

// The media query after `pixline_media_query`, and a Container.
$pixline_query = static fn(): string => '(min-width: 1200px)';
add_filter( 'pixline_media_query', $pixline_query );
$pixline_seen = array();
pixline_ctx_render( array( 'pixline_type' => 'reveal' ), 'container' );
remove_filter( 'pixline_media_query', $pixline_query );

pixline_ctx_eq( $pixline_seen[0]['media'] ?? null, '(min-width: 1200px)', 'media follows pixline_media_query' );
pixline_ctx_eq( $pixline_seen[0]['container'] ?? null, true, 'a Container says so' );

// No motion at all: still called, with an empty query.
$pixline_seen = array();
pixline_ctx_render( array() );
pixline_ctx_eq( array( $pixline_seen[0]['media'] ?? null, $pixline_seen[0]['resolved']['pin'] ?? null ), array( '', '' ), 'an element without motion: no query, no pin' );

remove_filter( 'pixline_resolve', $pixline_four, 10 );
remove_filter( 'pixline_resolve', $pixline_three, 10 );

printf( "Resolve context: %d checks, %d failed\n", (int) $GLOBALS['pixline_ran'], (int) $GLOBALS['pixline_failed'] );

if ( $GLOBALS['pixline_failed'] > 0 ) {
	exit( 1 );
}
