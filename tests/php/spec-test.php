<?php
/**
 * Motion Spec tests (Pixline\Spec): run by tests/php/run.sh inside the dev
 * site's WordPress. Never shipped (/tests is in .distignore).
 *
 *   - every free setting survives settings → Spec → settings unchanged, each
 *     alone and all together, and a Timeline read from page data;
 *   - validate() refuses or cleans what it must (out-of-range numbers,
 *     unknown effects, unsafe selectors, script-ish strings, unclaimed parts,
 *     another version);
 *   - the save guard cleans only what is invalid, keeps unknown plain words.
 *
 * @package Pixline
 */



use Pixline\Spec;
use Pixline\Spec\Fields;
use Pixline\Spec\Mapper;

defined( 'ABSPATH' ) || exit;

$GLOBALS['pixline_failed'] = 0;
$GLOBALS['pixline_ran']    = 0;

/**
 * Check one thing.
 *
 * @param bool   $ok   Whether it holds.
 * @param string $what What it is.
 */
function pixline_test_ok( bool $ok, string $what ): void {
	++$GLOBALS['pixline_ran'];
	if ( ! $ok ) {
		++$GLOBALS['pixline_failed'];
		echo "  FAIL  $what\n";
	}
}

/**
 * Check two values are the same (as JSON).
 *
 * @param mixed  $actual   Got.
 * @param mixed  $expected Wanted.
 * @param string $what     What it is.
 */
function pixline_test_eq( $actual, $expected, string $what ): void {
	$a = wp_json_encode( $actual );
	$e = wp_json_encode( $expected );
	pixline_test_ok( $a === $e, "$what: expected $e, got $a" );
}

/**
 * The codes validate() reported, by path.
 *
 * @param array<string, mixed> $result validate()'s result.
 * @return array<string, string>
 */
function pixline_test_codes( array $result ): array {
	$out = array();
	foreach ( $result['issues'] as $issue ) {
		$out[ $issue['path'] ] = $issue['code'];
	}
	return $out;
}

/**
 * A valid value for a field that is not its default (as the control stores it).
 *
 * @param array<string, mixed> $field The field.
 * @return array<int, mixed> Values to try.
 */
function pixline_test_values( array $field ): array {
	$default = $field['default'];
	switch ( $field['base'] ) {
		case 'enum':
			$out = array();
			foreach ( array_keys( (array) ( $field['options'] ?? array() ) ) as $value ) {
				if ( (string) $value !== (string) $default ) {
					$out[] = (string) $value;
				}
			}
			return $out;
		case 'number':
		case 'int':
			$min = isset( $field['min'] ) ? (float) $field['min'] : 0.0;
			$max = isset( $field['max'] ) ? (float) $field['max'] : $min + 10;
			$mid = 'int' === $field['base'] ? (int) floor( ( $min + $max ) / 2 ) : round( ( $min + $max ) / 2, 2 );
			$mid = Spec\Clean::num( (float) $mid );
			$out = array( $mid, Spec\Clean::num( $min ), Spec\Clean::num( $max ) );
			return array_values( array_filter( $out, static fn( $v ): bool => (string) $v !== (string) $default ) );
		case 'slider':
			return array(
				array(
					'unit'  => 'px',
					'size'  => 7,
					'sizes' => array(),
				),
			);
		case 'bool':
			return array( 'yes' === $default ? '' : (string) ( $field['on'] ?? 'yes' ) );
		case 'selector':
			return array( '.card > img', '#hero .title:hover', '[data-x=1] span' );
		case 'color':
			return array( '#ff0000', 'rgba(0, 0, 0, 0.5)', 'var(--e-global-color-accent)' );
		case 'position':
			return array( '1.25', '0', '2', '<', '+=0.2', '1.2345', ' 0.5' );
		case 'markers':
			return array( '[{"t":0.5,"name":"Start"},{"t":1.2,"name":"Click é / \"go\""}]' );
		case 'off':
			return array( 'loop:yes', 'sticky:yes,appear:reveal' );
		case 'effects':
			// Several settings at once: the values are patches (see pixline_test_set()).
			return array(
				array(
					'pixline_scroll_fx'        => 'yes',
					'pixline_sfx_y'            => 'yes',
					'pixline_sfx_y_dir'        => 'down',
					'pixline_sfx_y_speed'      => 6,
					'pixline_sfx_y_from'       => 10,
					'pixline_sfx_y_to'         => 90,
					'pixline_sfx_fade'         => 'yes',
					'pixline_sfx_fade_dir'     => 'in-out',
					'pixline_sfx_fade_speed'   => 2.5,
					'pixline_sfx_scale'        => 'yes',
				),
				array(
					'pixline_scroll_fx' => 'yes',
					'pixline_sfx_rot'   => 'yes',
				),
			);
		default:
			return array();
	}
}

/**
 * Set a field's test value in some settings: a plain value at the field's key,
 * a patch (several settings: Scroll Effects) merged.
 *
 * @param array<string, mixed> $settings Settings.
 * @param array<string, mixed> $field    The field.
 * @param mixed                $value    A value from pixline_test_values().
 * @return array<string, mixed>
 */
function pixline_test_set( array $settings, array $field, $value ): array {
	if ( 'effects' === $field['base'] ) {
		return array_merge( $settings, $value );
	}

	$settings[ $field['key'] ] = $value;

	return $settings;
}

$pixline_fields = Fields::all();

// ── Round trip, field by field ──────────────────────────────────────────────

$pixline_defaults = array();
foreach ( $pixline_fields as $pixline_field ) {
	if ( 'effects' === $pixline_field['base'] ) {
		// Scroll Effects are stored in many settings; the table names the first.
		$pixline_defaults = array_merge( $pixline_defaults, Mapper::write_effects( array() ) );
		continue;
	}
	$pixline_defaults[ $pixline_field['key'] ] = $pixline_field['default'];
}

$pixline_paths = array();
foreach ( $pixline_fields as $pixline_path => $pixline_field ) {
	$pixline_paths[] = $pixline_path;
	$pixline_values  = pixline_test_values( $pixline_field );
	pixline_test_ok( array() !== $pixline_values, "$pixline_path has values to test" );

	foreach ( $pixline_values as $pixline_value ) {
		$pixline_settings = pixline_test_set( $pixline_defaults, $pixline_field, $pixline_value );

		$pixline_spec = Spec::from_settings( $pixline_settings );
		pixline_test_ok( count( $pixline_spec ) > 1, "$pixline_path = " . wp_json_encode( $pixline_value ) . ' shows in the Spec' );

		$pixline_valid = Spec::validate( $pixline_spec );
		pixline_test_eq( $pixline_valid['issues'], array(), "$pixline_path = " . wp_json_encode( $pixline_value ) . ': the Spec read from settings is valid' );

		$pixline_back = Spec::to_settings( $pixline_spec );
		unset( $pixline_back['__globals__'] );
		pixline_test_eq( $pixline_back, $pixline_settings, "$pixline_path = " . wp_json_encode( $pixline_value ) . ': settings → Spec → settings' );
	}
}

// Every free setting at once, plus a global colour.
$pixline_all = $pixline_defaults;
foreach ( $pixline_fields as $pixline_field ) {
	$pixline_all = pixline_test_set( $pixline_all, $pixline_field, pixline_test_values( $pixline_field )[0] ?? $pixline_field['default'] );
}
$pixline_all['pixline_loop_shine'] = '';
$pixline_all['__globals__']   = array( 'pixline_loop_shine' => 'globals/colors?id=accent' );
$pixline_spec                 = Spec::from_settings( $pixline_all, 'abc123' );
pixline_test_eq( $pixline_spec['loop']['shine'] ?? null, array( 'global' => 'globals/colors?id=accent' ), 'a global colour reads as { global }' );
pixline_test_eq( Spec::validate( $pixline_spec )['issues'], array(), 'every setting at once: valid' );
pixline_test_eq( Spec::to_settings( $pixline_spec ), $pixline_all, 'every setting at once: settings → Spec → settings, the global colour included' );

// Nothing set: an empty Spec, and back to every default.
pixline_test_eq( Spec::from_settings( $pixline_defaults ), array( 'spec' => 1 ), 'defaults read as an empty Spec' );
$pixline_back = Spec::to_settings( array( 'spec' => 1 ) );
unset( $pixline_back['__globals__'] );
pixline_test_eq( $pixline_back, $pixline_defaults, 'the empty Spec writes every default' );

// Sequence Position: `at` is what the engine plays; text that is not its plain form rides along.
$pixline_cases = array(
	'1.25'   => array( 1.25, null ),
	'<'      => array( 0, '<' ),
	'+=0.2'  => array( 0, '+=0.2' ),
	'1.2345' => array( 1.2345, '1.2345' ),
	' 0.5'   => array( 0.5, ' 0.5' ),
	'abc'    => array( 0, 'abc' ),
);
foreach ( $pixline_cases as $pixline_text => $pixline_want ) {
	$pixline_spec = Spec::from_settings( array( 'pixline_position' => (string) $pixline_text ) );
	pixline_test_eq( $pixline_spec['entrance']['at'] ?? 'none', $pixline_want[0], "position '$pixline_text': at" );
	pixline_test_eq( $pixline_spec['entrance']['position'] ?? null, $pixline_want[1], "position '$pixline_text': its text" );
}
pixline_test_eq( Spec::to_settings( array( 'entrance' => array( 'at' => 1.5 ) ) )['pixline_position'], '1.5', 'at 1.5 writes "1.5"' );
pixline_test_eq( Spec::to_settings( array( 'entrance' => array( 'at' => 0.33333 ) ) )['pixline_position'], '0.333', 'at is written to the millisecond' );
pixline_test_eq(
	Spec::to_settings(
		array(
			'entrance' => array(
				'at'       => 2,
				'position' => '<',
			),
		)
	)['pixline_position'],
	'2',
	'a changed at wins over stale text'
);
pixline_test_eq( Spec::to_settings( array( 'entrance' => array( 'at' => null ) ), array( 'mode' => 'merge' ) ), array( 'pixline_position' => '' ), 'at null: not placed (merge writes only that)' );
pixline_test_eq( Spec::to_settings( array( 'entrance' => array( 'duration' => 2 ) ), array( 'mode' => 'merge' ) ), array( 'pixline_duration' => 2 ), 'merge writes only what is named' );
pixline_test_eq(
	array_keys( Spec::to_settings( array( 'loop' => array( 'on' => true ) ), array( 'scope' => array( 'loop' ) ) ) ),
	array( 'pixline_loop_on', 'pixline_loop', 'pixline_loop_shine', 'pixline_loop_duration', 'pixline_loop_amount', 'pixline_loop_reverse', 'pixline_loop_gap', 'pixline_loop_count', 'pixline_loop_offset', 'pixline_loop_random', 'pixline_loop_organic', 'pixline_loop_origin_x', 'pixline_loop_origin_y', 'pixline_loop_play', 'pixline_loop_wave', 'pixline_loop_wave_delay', '__globals__' ),
	'scope: only that part'
);

// A Timeline read from page data: children in page order, a nested Timeline brings its own.
$pixline_page = array(
	'id'       => 'host1',
	'elType'   => 'container',
	'settings' => array(
		'pixline_type'             => 'timeline',
		'pixline_timeline_trigger' => 'visible',
	),
	'elements' => array(
		array(
			'id'       => 'c1',
			'settings' => array(
				'pixline_type'     => 'reveal',
				'pixline_effect'   => 'fade',
				'pixline_position' => '0',
			),
			'elements' => array(),
		),
		array(
			'id'       => 'wrap',
			'settings' => array( '_title' => 'no motion' ),
			'elements' => array(
				array(
					'id'       => 'c2',
					'settings' => array(
						'pixline_type'     => 'split',
						'pixline_position' => '0.4',
					),
					'elements' => array(),
				),
			),
		),
		array(
			'id'       => 'inner',
			'settings' => array( 'pixline_type' => 'timeline' ),
			'elements' => array(
				array(
					'id'       => 'c3',
					'settings' => array( 'pixline_type' => 'reveal' ),
					'elements' => array(),
				),
			),
		),
	),
);
pixline_test_eq(
	Spec::from_element( $pixline_page ),
	array(
		'spec'     => 1,
		'element'  => 'host1',
		'entrance' => array( 'type' => 'timeline' ),
		'timeline' => array( 'trigger' => 'visible' ),
		'children' => array(
			array(
				'element'  => 'c1',
				'entrance' => array(
					'type'   => 'reveal',
					'effect' => 'fade',
					'at'     => 0,
				),
			),
			array(
				'element'  => 'c2',
				'entrance' => array(
					'type' => 'split',
					'at'   => 0.4,
				),
			),
			array(
				'element'  => 'inner',
				'entrance' => array( 'type' => 'timeline' ),
				'children' => array(
					array(
						'element'  => 'c3',
						'entrance' => array( 'type' => 'reveal' ),
					),
				),
			),
		),
	),
	'from_element: a Timeline and its children'
);

// ── Validation ──────────────────────────────────────────────────────────────

$pixline_result = Spec::validate(
	array(
		'spec'        => 1,
		'element'     => 'abc"><script>',
		'entrance'    => array(
			'type'     => '<img src=x onerror=alert(1)>',
			'effect'   => 'fade-upp',
			'duration' => 99,
			'delay'    => -3,
			'ease'     => 'smooth',
			'selector' => '<script>alert(1)</script>.card "x"; } body { color: red',
			'at'       => 'soon',
			'tracks'   => array( 'x' => array() ),
		),
		'loop'        => array(
			'on'       => 'yes',
			'motion'   => 'spin',
			'shine'    => 'red; background: url(javascript:alert(1))',
			'strength' => 50,
			'count'    => 2.7,
		),
		'interaction' => array(
			'type'     => 'hover',
			'selector' => 'img',
		),
		'timeline'    => array(
			'markers' => array(
				array(
					't'    => 700,
					'name' => '<b>Bold</b> marker that is far longer than forty characters in all',
				),
				array( 'name' => 'no time' ),
			),
		),
		'off'         => array(
			'loop'        => 'yes',
			'Bad Kind!'   => 'yes',
			'sticky'      => '<script>',
		),
		'cursor'      => array( 'text' => 'Pro part nobody claims' ),
		'children'    => array(
			array( 'entrance' => array( 'type' => 'reveal' ) ),
			array(
				'element'  => 'ok1',
				'entrance' => array(
					'type'     => 'reveal',
					'at'       => 1.5,
					'position' => '<',
				),
			),
		),
	)
);
$pixline_codes  = pixline_test_codes( $pixline_result );
pixline_test_ok( $pixline_result['ok'], 'a Spec with bad parts is still a Spec' );
pixline_test_eq(
	$pixline_codes,
	array(
		'element'                    => 'invalid',
		'entrance.type'              => 'unknown',
		'entrance.effect'            => 'unknown',
		'entrance.duration'          => 'clamped',
		'entrance.delay'             => 'clamped',
		'entrance.selector'          => 'cleaned',
		'entrance.tracks'            => 'unclaimed',
		'loop.on'                    => 'invalid',
		'loop.shine'                 => 'invalid',
		'loop.strength'              => 'clamped',
		'loop.count'                 => 'clamped',
		'timeline.markers'           => 'cleaned',
		'off'                        => 'cleaned',
		'cursor'                     => 'unclaimed',
		'entrance.at'                => 'invalid',
		'children.0'                 => 'invalid',
		'children.1.entrance.position' => 'position',
	),
	'every bad part reported'
);
pixline_test_eq(
	$pixline_result['spec'],
	array(
		'spec'        => 1,
		'entrance'    => array(
			'duration' => 5,
			'delay'    => 0,
			'ease'     => 'smooth',
			'selector' => '.card x body color: red',
		),
		'loop'        => array(
			'motion'   => 'spin',
			'strength' => 10,
			'count'    => 2,
		),
		'interaction' => array(
			'type'     => 'hover',
			'selector' => 'img',
		),
		'timeline'    => array(
			'markers' => array(
				array(
					't'    => 600,
					'name' => 'Bold marker that is far longer than fort',
				),
			),
		),
		'off'         => array( 'loop' => 'yes' ),
		'children'    => array(
			array(
				'element'  => 'ok1',
				'entrance' => array(
					'type' => 'reveal',
					'at'   => 1.5,
				),
			),
		),
	),
	'what is kept, cleaned'
);

pixline_test_ok( ! Spec::validate( array( 'spec' => 2 ) )['ok'], 'another version is refused' );
pixline_test_ok( ! Spec::validate( array( 'entrance' => array() ) )['ok'], 'no version is refused' );
pixline_test_ok( ! Spec::validate( 'a string' )['ok'], 'not an object is refused' );
pixline_test_ok( ! Spec::validate( array( 1, 2 ) )['ok'], 'a list is refused' );
pixline_test_eq( Spec::validate( array( 'spec' => 1, 'loop' => array( 'shine' => array( 'global' => 'globals/colors?id=x"y' ) ) ) )['spec'], array( 'spec' => 1 ), 'a bad global colour is refused' );
pixline_test_eq( Spec::validate( array( 'spec' => 1, 'entrance' => array( 'duration' => '0.5' ) ) )['spec']['entrance']['duration'], 0.5, 'numeric text reads as its number' );
pixline_test_eq( Spec::validate( array( 'spec' => 1, 'entrance' => array( 'duration' => 'NaN' ) ) )['issues'][0]['code'] ?? '', 'invalid', 'NaN is not a number' );
pixline_test_eq( Spec::validate( array( 'spec' => 1, 'entrance' => array( 'duration' => null ) ) )['spec'], array( 'spec' => 1, 'entrance' => array( 'duration' => null ) ), 'null is kept: back to the default' );

// Depth and count limits.
$pixline_deep = array( 'element' => 'd4' );
foreach ( array( 'd3', 'd2', 'd1' ) as $pixline_id ) {
	$pixline_deep = array(
		'element'  => $pixline_id,
		'children' => array( $pixline_deep ),
	);
}
$pixline_codes = pixline_test_codes( Spec::validate( array( 'spec' => 1, 'children' => array( $pixline_deep ) ) ) );
pixline_test_eq( $pixline_codes, array( 'children.0.children.0.children.0.children' => 'depth' ), 'nested too deeply' );
$pixline_many = array();
for ( $pixline_i = 0; $pixline_i < 205; $pixline_i++ ) {
	$pixline_many[] = array( 'element' => 'e' . $pixline_i );
}
$pixline_result = Spec::validate( array( 'spec' => 1, 'children' => $pixline_many ) );
pixline_test_eq( count( $pixline_result['spec']['children'] ), 200, 'at most 200 children' );

// ── Save guard ──────────────────────────────────────────────────────────────

$pixline_stored = array(
	'title'                  => 'Not ours <b>kept</b>',
	'pixline_type'                => 'reveal',
	'pixline_effect'              => 'pro-only-effect',
	'pixline_ease'                => '<img src=x onerror=alert(1)>',
	'pixline_duration'            => 99,
	'pixline_delay'               => '0.5',
	'pixline_selector'            => '<script>alert(1)</script>.a',
	'pixline_position'            => '<',
	'pixline_loop_amount'         => array(
		'unit'  => 'px',
		'size'  => 50,
		'sizes' => array(),
	),
	'pixline_loop_shine'          => 'url(javascript:alert(1))',
	'pixline_timeline_markers'    => 'not json',
	'pixline_mouse_tilt_glare'    => '',
	'pixline_unknown_pro_setting' => '<anything>',
	'__globals__'            => array(
		'pixline_loop_shine' => 'javascript:alert(1)',
		'typography'    => 'globals/typography?id=x',
	),
);
$pixline_saved  = Spec::clean_settings( $pixline_stored );
pixline_test_eq(
	$pixline_saved,
	array(
		'title'                  => 'Not ours <b>kept</b>',
		'pixline_type'                => 'reveal',
		'pixline_effect'              => 'pro-only-effect',
		'pixline_duration'            => 5,
		'pixline_delay'               => '0.5',
		'pixline_selector'            => '.a',
		'pixline_position'            => '<',
		'pixline_loop_amount'         => array(
			'unit'  => 'px',
			'size'  => 10,
			'sizes' => array(),
		),
		'pixline_mouse_tilt_glare'    => '',
		'pixline_unknown_pro_setting' => '<anything>',
		'__globals__'            => array(
			'pixline_loop_shine' => '',
			'typography'    => 'globals/typography?id=x',
		),
	),
	'save: invalid values cleaned or removed, valid ones and others\' kept as they were'
);

$pixline_valid_settings = $pixline_all;
pixline_test_eq( Spec::clean_settings( $pixline_valid_settings ), $pixline_valid_settings, 'save: valid settings untouched' );

// ── describe() ──────────────────────────────────────────────────────────────

$pixline_described = Spec::describe();
pixline_test_eq( array_column( $pixline_described['fields'], 'path' ), $pixline_paths, 'describe() lists every field' );
pixline_test_eq( array_keys( $pixline_described['effects'] ), array_keys( Pixline\Elementor\Vocabulary::PRESETS ), 'describe() lists every free effect' );
pixline_test_eq( array_keys( $pixline_described['easings'] ), array_keys( Pixline\Support\Easing::MOTION ), 'describe() lists every easing' );
pixline_test_eq( $pixline_described['pro'], array(), 'with no extension, nothing needs Pro' );

// An extension's part, through the filter.
add_filter(
	'pixline_spec_schema',
	static function ( array $fields ): array {
		$fields['entrance.keys'] = array(
			'key'   => 'pixline_test_keys',
			'type'  => 'test-keys',
			'base'  => 'json',
			'pro'   => true,
			'clean' => static fn( $v ) => is_array( $v ) ? array_slice( $v, 0, 2 ) : null,
		);
		$fields['entrance.type'] = array(
			'key'  => 'pixline_hijack',
			'type' => 'text',
		);
		$fields['children.x']    = array(
			'key'  => 'pixline_bad',
			'type' => 'text',
		);
		return $fields;
	}
);
Fields::flush();
$pixline_result = Spec::validate( array( 'spec' => 1, 'entrance' => array( 'keys' => array( 1, 2, 3 ) ) ) );
pixline_test_eq( $pixline_result['spec']['entrance']['keys'] ?? null, array( 1, 2 ), "an extension's part is claimed and cleaned by its own cleaner" );
pixline_test_eq( Fields::all()['entrance.type']['key'], 'pixline_type', "an extension cannot change Pixline's fields" );
pixline_test_ok( ! isset( Fields::all()['children.x'] ), 'reserved paths are refused' );
pixline_test_eq( Spec::from_settings( array( 'pixline_test_keys' => '[1,2]' ) )['entrance']['keys'] ?? null, array( 1, 2 ), "an extension's part reads from its setting" );
pixline_test_eq( Spec::to_settings( array( 'entrance' => array( 'keys' => array( 3 ) ) ), array( 'mode' => 'merge' ) ), array( 'pixline_test_keys' => '[3]' ), "and writes to it" );
pixline_test_ok( in_array( 'entrance.keys', Spec::describe()['pro'], true ), 'describe() marks it as Pro' );

// A json part kept as an array in its setting (`store => 'array'`, N-08 widened).
add_filter(
	'pixline_spec_schema',
	static function ( array $fields ): array {
		$fields['probe.clips']     = array(
			'key'   => 'pixline_test_clips',
			'type'  => 'test-clips',
			'base'  => 'json',
			'store' => 'array',
		);
		$fields['probe.clip_text'] = array(
			'key'   => 'pixline_test_clip_text',
			'type'  => 'json',
			'store' => 'yes',
		);
		$fields['probe.not_json']  = array(
			'key'   => 'pixline_test_not_json',
			'type'  => 'text',
			'store' => 'array',
		);
		return $fields;
	}
);
Fields::flush();
$pixline_clips = array( array( 'at' => 0.5, 'to' => 'x' ), array( 'at' => 1 ) );
pixline_test_eq( Spec::to_settings( array( 'probe' => array( 'clips' => $pixline_clips ) ), array( 'mode' => 'merge' ) ), array( 'pixline_test_clips' => $pixline_clips ), "store 'array': the setting is the array itself" );
pixline_test_eq( Spec::from_settings( array( 'pixline_test_clips' => $pixline_clips ) )['probe']['clips'] ?? null, $pixline_clips, 'and reads back from the array' );
pixline_test_eq( Spec::from_settings( array( 'pixline_test_clips' => '[{"at":1}]' ) )['probe']['clips'] ?? null, array( array( 'at' => 1 ) ), 'and from JSON text an older version stored' );
pixline_test_eq( Mapper::to_setting( Fields::all()['probe.clips'], null ), array(), 'no value is an empty array' );
pixline_test_eq( Spec::to_settings( array( 'probe' => array( 'clip_text' => array( 1 ) ) ), array( 'mode' => 'merge' ) ), array( 'pixline_test_clip_text' => '[1]' ), 'another store value keeps JSON text' );
pixline_test_ok( ! isset( Fields::all()['probe.clip_text']['store'] ) && ! isset( Fields::all()['probe.not_json']['store'] ), "store is kept only as 'array', on a json field" );
$pixline_described_clips = array_column( Spec::describe()['fields'], null, 'path' );
pixline_test_eq( $pixline_described_clips['probe.clips']['store'] ?? null, 'array', 'describe() prints it, for the editor' );

// ── Scroll Effects (Q-023c) ─────────────────────────────────────────────────

$pixline_fx_stored = array(
	'pixline_scroll_fx'    => 'yes',
	'pixline_sfx_y'        => 'yes',
	'pixline_sfx_y_dir'    => 'up',
	'pixline_sfx_y_speed'  => '4',
	'pixline_sfx_y_from'   => '0',
	'pixline_sfx_y_to'     => '100',
	'pixline_sfx_fade'     => 'yes',
	'pixline_sfx_fade_dir' => 'in-out',
	'pixline_sfx_fade_speed' => '2.5',
	'pixline_sfx_fade_from'  => '20',
	'pixline_sfx_fade_to'    => '80',
	'pixline_sfx_blur'     => '',
	'pixline_sfx_relative' => 'page',
);
$pixline_fx_spec   = array(
	'type'  => 'y',
	'dir'   => 'up',
	'speed' => 4,
	'range' => array( 0, 100 ),
);

pixline_test_eq(
	Spec::from_settings( $pixline_fx_stored )['scroll'] ?? null,
	array(
		'effects'  => array(
			$pixline_fx_spec,
			array(
				'type'  => 'fade',
				'dir'   => 'in-out',
				'speed' => 2.5,
				'range' => array( 20, 80 ),
			),
		),
		'relative' => 'page',
	),
	'Scroll Effects read as a list of { type, dir, speed, range } plus relative'
);

$pixline_back = Spec::to_settings( Spec::from_settings( $pixline_fx_stored ) );
pixline_test_eq( $pixline_back['pixline_scroll_fx'], 'yes', 'the master switch is written on' );
pixline_test_eq( array( $pixline_back['pixline_sfx_y'], $pixline_back['pixline_sfx_x'], $pixline_back['pixline_sfx_fade'], $pixline_back['pixline_sfx_fade_speed'], $pixline_back['pixline_sfx_fade_from'], $pixline_back['pixline_sfx_relative'] ), array( 'yes', '', 'yes', 2.5, 20, 'page' ), 'rows in the list are on, the others off' );
pixline_test_eq( Spec::from_settings( $pixline_back ), Spec::from_settings( $pixline_fx_stored ), 'settings → Spec → settings → Spec: the same Spec' );

// Master off: nothing plays, so nothing is in the Spec.
pixline_test_eq( Spec::from_settings( array( 'pixline_sfx_y' => 'yes' ) ), array( 'spec' => 1 ), 'a row on under a master that is off is not in the Spec' );

// Validation: allow-lists, clamps, duplicates, defaults.
$pixline_result = Spec::validate(
	array(
		'spec'   => 1,
		'scroll' => array(
			'effects'  => array(
				array(
					'type'  => 'scale',
					'dir'   => 'sideways',
					'speed' => 99,
					'range' => array( 80, 20 ),
				),
				array( 'type' => 'y' ),
				array( 'type' => 'y', 'dir' => 'down' ),
				array( 'type' => 'spin' ),
				'not an item',
			),
			'relative' => 'moon',
		),
	)
);
pixline_test_eq(
	$pixline_result['spec']['scroll']['effects'] ?? null,
	array(
		array(
			'type'  => 'y',
			'dir'   => 'up',
			'speed' => 4,
			'range' => array( 0, 100 ),
		),
		array(
			'type'  => 'scale',
			'dir'   => 'up',
			'speed' => 10,
			'range' => array( 80, 81 ),
		),
	),
	'effects: rows in their own order, duplicates and unknown types dropped, directions allow-listed, speed clamped, range from below to'
);
pixline_test_eq( pixline_test_codes( $pixline_result ), array( 'scroll.effects' => 'cleaned', 'scroll.relative' => 'unknown' ), 'effects: reported as cleaned; an unknown Relative to is refused' );

$pixline_result = Spec::validate( array( 'spec' => 1, 'scroll' => array( 'effects' => array( array( 'type' => 'x', 'speed' => 12, 'range' => array( -5, 140 ) ) ) ) ) );
pixline_test_eq( $pixline_result['spec']['scroll']['effects'] ?? null, array( array( 'type' => 'x', 'dir' => 'left', 'speed' => 10, 'range' => array( 0, 100 ) ) ), 'speed and range are clamped' );
pixline_test_eq( pixline_test_codes( $pixline_result ), array( 'scroll.effects' => 'clamped' ), 'clamped is reported as clamped' );
pixline_test_eq( pixline_test_codes( Spec::validate( array( 'spec' => 1, 'scroll' => array( 'effects' => 'y' ) ) ) ), array( 'scroll.effects' => 'invalid' ), 'effects that is not a list is refused' );
pixline_test_eq( pixline_test_codes( Spec::validate( array( 'spec' => 1, 'scroll' => array( 'effects' => array( $pixline_fx_spec ), 'relative' => 'viewport' ) ) ) ), array(), 'a clean list is valid as it is' );

// Write: replace, merge, scope, null.
$pixline_two = array( 'scroll' => array( 'effects' => array( array( 'type' => 'rot', 'dir' => 'ccw', 'speed' => 7, 'range' => array( 10, 60 ) ) ) ) );
$pixline_out = Spec::to_settings( $pixline_two, array( 'mode' => 'merge' ) );
pixline_test_eq( array_keys( $pixline_out ), array_keys( Mapper::write_effects( array() ) ), 'merge with scroll.effects writes the effects settings only' );
pixline_test_eq( array( $pixline_out['pixline_scroll_fx'], $pixline_out['pixline_sfx_rot'], $pixline_out['pixline_sfx_rot_dir'], $pixline_out['pixline_sfx_rot_speed'], $pixline_out['pixline_sfx_rot_from'], $pixline_out['pixline_sfx_rot_to'] ), array( 'yes', 'yes', 'ccw', 7, 10, 60 ), 'a row is written on with its values' );
pixline_test_eq( Spec::to_settings( array( 'scroll' => array( 'effects' => null ) ), array( 'mode' => 'merge' ) )['pixline_scroll_fx'] ?? null, '', 'null switches them all off' );
pixline_test_eq( Spec::to_settings( array( 'entrance' => array( 'duration' => 2 ) ), array( 'mode' => 'merge' ) ), array( 'pixline_duration' => 2 ), 'merge without scroll.effects leaves them alone' );
pixline_test_ok( array_key_exists( 'pixline_sfx_y', Spec::to_settings( array( 'spec' => 1 ), array( 'scope' => array( 'scroll' ) ) ) ), 'scope scroll replaces the effects' );
pixline_test_ok( ! array_key_exists( 'pixline_sfx_y', Spec::to_settings( array( 'spec' => 1 ), array( 'scope' => array( 'entrance' ) ) ) ), 'scope entrance leaves them alone' );

// describe(): the rows, their directions and every stored setting.
$pixline_row = array_values( array_filter( Spec::describe()['fields'], static fn( array $f ): bool => 'scroll.effects' === $f['path'] ) )[0] ?? array();
pixline_test_eq( $pixline_row['rows'] ?? null, \Pixline\Elementor\ScrollEffects::ROWS, 'describe() lists the rows and their directions' );
pixline_test_eq( array_slice( $pixline_row['keys'] ?? array(), 0, 6 ), array( 'pixline_scroll_fx', 'pixline_sfx_y', 'pixline_sfx_y_dir', 'pixline_sfx_y_speed', 'pixline_sfx_y_from', 'pixline_sfx_y_to' ), 'and the settings they are stored in' );
pixline_test_ok( ! isset( $pixline_row['when'] ), 'effects has no when' );
pixline_test_ok( ! isset( Fields::all()['scroll.relative']['when'] ), 'Relative to has no condition a Spec path could say' );

// The save guard repairs only what is invalid.
$pixline_guard = Spec::clean_settings(
	array(
		'pixline_scroll_fx'       => 'yes',
		'pixline_sfx_y'           => 'yes',
		'pixline_sfx_y_dir'       => '<b>',
		'pixline_sfx_y_speed'     => '4',
		'pixline_sfx_y_from'      => '70',
		'pixline_sfx_y_to'        => '30',
		'pixline_sfx_x_speed'     => '99',
		'pixline_sfx_fade_speed'  => 'fast',
		'pixline_sfx_fade_dir'    => 'out',
	)
);
pixline_test_eq(
	array( $pixline_guard['pixline_sfx_y_dir'], $pixline_guard['pixline_sfx_y_speed'], $pixline_guard['pixline_sfx_y_from'], $pixline_guard['pixline_sfx_y_to'], $pixline_guard['pixline_sfx_x_speed'], isset( $pixline_guard['pixline_sfx_fade_speed'] ), $pixline_guard['pixline_sfx_fade_dir'] ),
	array( 'up', '4', '70', 71, 10, false, 'out' ),
	'the save guard fixes a direction, a range and a speed that are invalid, and leaves a valid value as stored'
);

// ── SVG Draw (Q-071a) ───────────────────────────────────────────────────────

$pixline_draw_stored = array(
	'pixline_draw'          => 'yes',
	'pixline_draw_start'    => 'load',
	'pixline_draw_dir'      => 'in-out',
	'pixline_draw_duration' => '2.5',
	'pixline_draw_stagger'  => '0.1',
	'pixline_draw_fill'     => 'fade',
	'pixline_draw_once'     => '',
	'pixline_draw_target'   => '.logo path',
);
pixline_test_eq(
	Spec::from_settings( $pixline_draw_stored )['draw'] ?? null,
	array(
		'on'       => true,
		'start'    => 'load',
		'dir'      => 'in-out',
		'duration' => 2.5,
		'stagger'  => 0.1,
		'fill'     => 'fade',
		'once'     => false,
		'target'   => '.logo path',
	),
	'SVG Draw reads as a draw object (keys at their default are left out)'
);
$pixline_back = Spec::to_settings( Spec::from_settings( $pixline_draw_stored ) );
pixline_test_eq( Spec::from_settings( $pixline_back ), Spec::from_settings( $pixline_draw_stored ), 'draw: settings → Spec → settings → Spec: the same Spec' );

$pixline_result = Spec::validate( array( 'spec' => 1, 'draw' => array( 'on' => true, 'duration' => 50, 'delay' => 99, 'stagger' => -1, 'target' => 'a;b' ) ) );
pixline_test_eq( $pixline_result['spec']['draw'] ?? null, array( 'on' => true, 'duration' => 10, 'delay' => 10, 'stagger' => 0, 'target' => 'ab' ), 'draw: numbers clamped, selector cleaned' );
pixline_test_eq( pixline_test_codes( $pixline_result ), array( 'draw.duration' => 'clamped', 'draw.delay' => 'clamped', 'draw.stagger' => 'clamped', 'draw.target' => 'cleaned' ), 'draw: clamped and cleaned are reported' );
pixline_test_eq( pixline_test_codes( Spec::validate( array( 'spec' => 1, 'draw' => array( 'dir' => 'sideways', 'start' => 'scrub', 'on' => 'yes' ) ) ) ), array( 'draw.dir' => 'unknown', 'draw.start' => 'unknown', 'draw.on' => 'invalid' ), 'draw: unknown choices and a non-boolean switch are refused' );
pixline_test_eq( pixline_test_codes( Spec::validate( array( 'spec' => 1, 'draw' => 'on' ) ) ), array( 'draw' => 'unclaimed' ), 'draw that is not an object is refused' );
pixline_test_eq( Spec::to_settings( array( 'draw' => array( 'dir' => 'out' ) ), array( 'mode' => 'merge' ) ), array( 'pixline_draw_dir' => 'out' ), 'draw: merge writes only the keys given' );

$pixline_guard = Spec::clean_settings( array( 'pixline_draw' => 'yes', 'pixline_draw_duration' => '40', 'pixline_draw_dir' => 'in', 'pixline_draw_target' => str_repeat( 'a', 300 ), 'pixline_draw_scrub' => '1' ) );
pixline_test_eq( array( $pixline_guard['pixline_draw_duration'], $pixline_guard['pixline_draw_dir'], strlen( $pixline_guard['pixline_draw_target'] ), $pixline_guard['pixline_draw_scrub'] ), array( 10, 'in', 120, '1' ), 'draw: the save guard clamps and caps, keeps a valid value and an unknown key as stored' );

// SVG Draw inside a Timeline (Q-077, D-54): a child with an Appear and a Draw,
// and one with only a Draw, are both the Timeline's children; the Draw keeps
// its own Delay (counted from the In's start, or the Timeline's, by the engine).
$pixline_draw_page = array(
	'id'       => 'dt',
	'settings' => array( 'pixline_type' => 'timeline' ),
	'elements' => array(
		array(
			'id'       => 'dt2',
			'settings' => array(
				'pixline_type'          => 'reveal',
				'pixline_effect'        => 'fade',
				'pixline_position'      => '0.5',
				'pixline_draw'          => 'yes',
				'pixline_draw_duration' => 1.5,
				'pixline_draw_delay'    => 0.25,
			),
			'elements' => array(),
		),
		array(
			'id'       => 'dt3',
			'settings' => array(
				'pixline_draw'       => 'yes',
				'pixline_draw_delay' => 1,
				'pixline_draw_ease'  => 'linear',
			),
			'elements' => array(),
		),
	),
);
pixline_test_eq(
	Spec::from_element( $pixline_draw_page )['children'] ?? null,
	array(
		array(
			'element'  => 'dt2',
			'entrance' => array(
				'type'   => 'reveal',
				'effect' => 'fade',
				'at'     => 0.5,
			),
			'draw'     => array(
				'on'    => true,
				'delay' => 0.25,
			),
		),
		array(
			'element' => 'dt3',
			'draw'    => array(
				'on'    => true,
				'delay' => 1,
				'ease'  => 'linear',
			),
		),
	),
	'from_element: a Timeline lists its Draw children, a Draw-only child included, each with its Draw Delay'
);
$pixline_back = Spec::to_settings( Spec::from_element( $pixline_draw_page )['children'][1] );
pixline_test_eq( array( $pixline_back['pixline_draw'] ?? null, $pixline_back['pixline_draw_delay'] ?? null, $pixline_back['pixline_draw_ease'] ?? null ), array( 'yes', 1, 'linear' ), 'a Draw-only child writes back its Draw and its Delay' );

// ── list: a multiple SELECT's array of strings (N-08) ──────────────────────

// Registration: a list names its allowed strings, or it is not registered.
$pixline_list_bad = array(
	'no options'      => array(),
	'empty options'   => array( 'options' => array() ),
	'text options'    => array( 'options' => 'desktop' ),
	'a number inside' => array( 'options' => array( 'desktop', 7 ) ),
	'an empty string' => array( 'options' => array( 'desktop', '' ) ),
);

add_filter(
	'pixline_spec_schema',
	static function ( array $fields ) use ( $pixline_list_bad ): array {
		foreach ( $pixline_list_bad as $name => $own ) {
			$fields[ 'bad.' . str_replace( ' ', '_', $name ) ] = array(
				'key'  => 'pixline_bad_' . str_replace( ' ', '_', $name ),
				'type' => 'list',
			) + $own;
		}
		$fields['bad.own_type'] = array(
			'key'  => 'pixline_bad_own_type',
			'type' => 'devices-type',
			'base' => 'list',
		);
		$fields['devices']      = array(
			'key'     => 'pixline_devices',
			'type'    => 'list',
			'options' => array( 'desktop', 'tablet', 'mobile', 'tablet' ),
			'pro'     => true,
		);
		return $fields;
	}
);
Fields::flush();

$pixline_fields = Fields::all();
pixline_test_eq( array_values( array_filter( array_keys( $pixline_fields ), static fn( string $path ): bool => str_starts_with( $path, 'bad.' ) ) ), array(), 'a list without a non-empty list of strings as options is not registered (also as a type of its own)' );
pixline_test_eq( $pixline_fields['devices']['options'] ?? null, array( 'desktop', 'tablet', 'mobile' ), 'a list keeps its options, each once' );
pixline_test_eq( $pixline_fields['devices']['default'] ?? null, array(), "a list with no control defaults to the empty list" );

$pixline_devices = static fn( $value ): array => Spec::validate( array( 'spec' => 1, 'devices' => $value ) );

$pixline_result = $pixline_devices( array( 'mobile', 'nope', 'desktop', 'mobile', 7, array( 'x' ) ) );
pixline_test_eq( $pixline_result['spec']['devices'] ?? null, array( 'desktop', 'mobile' ), 'clean: only the allowed strings, each once, in the options order' );
pixline_test_eq( pixline_test_codes( $pixline_result ), array( 'devices' => 'cleaned' ), 'clean: reported as cleaned' );
pixline_test_eq( $pixline_devices( array( 'tablet', 'desktop' ) )['spec']['devices'] ?? null, array( 'desktop', 'tablet' ), 'clean: the same picks in another order are put in the options order' );

$pixline_result = $pixline_devices( array( 'desktop', 'tablet', 'mobile' ) );
pixline_test_eq( array( $pixline_result['spec']['devices'] ?? null, $pixline_result['issues'] ), array( array( 'desktop', 'tablet', 'mobile' ), array() ), 'clean: a clean list is untouched' );

$pixline_result = $pixline_devices( array() );
pixline_test_eq( array( $pixline_result['spec']['devices'] ?? 'missing', $pixline_result['issues'] ), array( array(), array() ), 'clean: an empty list is a value' );

foreach ( array( 'a string' => 'desktop', 'a number' => 3, 'an object' => array( 'a' => 'desktop' ), 'true' => true ) as $pixline_what => $pixline_garbage ) {
	$pixline_result = $pixline_devices( $pixline_garbage );
	pixline_test_eq( array( isset( $pixline_result['spec']['devices'] ), pixline_test_codes( $pixline_result ) ), array( false, array( 'devices' => 'invalid' ) ), "clean: $pixline_what is refused" );
}

pixline_test_ok( array_key_exists( 'devices', Spec::validate( array( 'spec' => 1, 'devices' => null ) )['spec'] ) && null === Spec::validate( array( 'spec' => 1, 'devices' => null ) )['spec']['devices'], 'null is kept as null (back to the default), as for every field' );

// Settings ⇄ Spec: the setting is the array, and so is the Spec value.
pixline_test_eq( Spec::from_settings( array( 'pixline_devices' => array( 'mobile', 'desktop' ) ) )['devices'] ?? null, array( 'desktop', 'mobile' ), 'from_settings: the stored array, cleaned into the options order' );
pixline_test_ok( ! isset( Spec::from_settings( array( 'pixline_devices' => array() ) )['devices'] ), 'from_settings: none picked is the default, so not in the Spec' );
pixline_test_ok( ! isset( Spec::from_settings( array( 'pixline_devices' => '' ) )['devices'] ), 'from_settings: an empty text (a control never set) is the default too' );
pixline_test_ok( ! isset( Spec::from_settings( array( 'pixline_devices' => 'desktop' ) )['devices'] ), 'from_settings: text that is not an array cannot be read, so nothing is invented' );
pixline_test_eq( Spec::to_settings( array( 'devices' => array( 'tablet' ) ) )['pixline_devices'] ?? null, array( 'tablet' ), 'to_settings: the setting is the array' );
pixline_test_eq( Spec::to_settings( array() )['pixline_devices'] ?? null, array(), 'to_settings: a Spec that leaves it out resets it to the empty list' );
pixline_test_eq( Spec::to_settings( array( 'devices' => null ), array( 'mode' => 'merge' ) )['pixline_devices'] ?? 'missing', array(), 'to_settings: null in merge mode is back to the default' );
pixline_test_ok( ! array_key_exists( 'pixline_devices', Spec::to_settings( array( 'entrance' => array( 'type' => 'reveal' ) ), array( 'mode' => 'merge' ) ) ), 'to_settings: merge leaves it alone when the Spec does not name it' );
pixline_test_eq( Spec::to_settings( array( 'devices' => array() ), array( 'mode' => 'merge' ) )['pixline_devices'] ?? 'missing', array(), 'to_settings: an empty list is written as the empty list' );

$pixline_stored = array( 'pixline_devices' => array( 'tablet', 'mobile' ) );
pixline_test_eq( Spec::to_settings( Spec::from_settings( $pixline_stored ) )['pixline_devices'] ?? null, array( 'tablet', 'mobile' ), 'round trip: settings → Spec → settings keeps the array' );

// The save guard: what is invalid goes, a valid value stays as it was.
pixline_test_eq( Spec::clean_settings( array( 'pixline_devices' => array( 'mobile', 'x', 'desktop' ) ) ), array( 'pixline_devices' => array( 'desktop', 'mobile' ) ), 'save: a list is cleaned to the allowed strings in order' );
pixline_test_eq( Spec::clean_settings( array( 'pixline_devices' => array( 'desktop', 'mobile' ) ) ), array( 'pixline_devices' => array( 'desktop', 'mobile' ) ), 'save: a valid list is untouched' );
pixline_test_eq( Spec::clean_settings( array( 'pixline_devices' => array() ) ), array( 'pixline_devices' => array() ), 'save: an empty list is untouched' );
pixline_test_eq( Spec::clean_settings( array( 'pixline_devices' => '' ) ), array( 'pixline_devices' => '' ), 'save: an empty text is untouched' );
pixline_test_eq( Spec::clean_settings( array( 'pixline_devices' => 'desktop' ) ), array(), 'save: text that is not a list is removed (the default applies)' );

// describe() presents the options as it does an enum's.
$pixline_row = null;
foreach ( Spec::describe()['fields'] as $pixline_candidate ) {
	if ( 'devices' === $pixline_candidate['path'] ) {
		$pixline_row = $pixline_candidate;
	}
}
pixline_test_eq(
	$pixline_row['options'] ?? null,
	array(
		array(
			'value' => 'desktop',
			'label' => 'desktop',
		),
		array(
			'value' => 'tablet',
			'label' => 'tablet',
		),
		array(
			'value' => 'mobile',
			'label' => 'mobile',
		),
	),
	'describe(): a list prints its options as { value, label }, like an enum'
);
pixline_test_eq( array( $pixline_row['base'] ?? null, $pixline_row['default'] ?? 'missing', $pixline_row['pro'] ?? null ), array( 'list', array(), true ), 'describe(): base list, empty default, Pro' );
pixline_test_ok( in_array( 'devices', Spec::describe()['pro'], true ), 'describe(): the Pro list names it' );

$pixline_failed = $GLOBALS['pixline_failed'];
$pixline_ran    = $GLOBALS['pixline_ran'];
echo $pixline_failed ? "\n$pixline_failed of $pixline_ran failed\n" : "\nall $pixline_ran passed\n";
if ( $pixline_failed ) {
	exit( 1 );
}
