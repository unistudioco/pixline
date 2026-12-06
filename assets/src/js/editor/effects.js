/**
 * The Motion panel's effects: what each one is in the element's settings.
 *
 * An effect is not stored as an effect. It is the settings that already
 * exist: an Appear is the Entrance type, Sticky is its switch. So the list is
 * read from the settings each time, and adding, editing or removing an effect
 * writes those same settings. Hiding one (the eye) switches it off and
 * remembers, in the hidden `pixline_off`, the value that switches it back on — so
 * an effect hidden with the eye writes nothing on the page: its switch is
 * off.
 *
 * The kinds are registered with the panel's registry (registry.js), Pixline
 * Pro's beside these: what a kind is is documented there.
 *
 * Scroll Effects and SVG Draw are kinds like the others, edited in the same
 * editor: Scroll Effects' six rows are popovers (as Stagger is), SVG Draw's
 * rows are laid out as Appear's, with the notes the canvas gives.
 *
 * Ported from ns-framework assets/src/js/motion-editor/effects.js
 * (@62ac893), free kinds only: Leave (Animation Out), Cursor, Scroll
 * Keyframes, Scroll Pin, Horizontal Track, Text on Scroll, Image Distortion
 * and the Custom (Keyframes) entrance are Pixline Pro's, registered by it.
 */
import { __, _n, sprintf } from '../lib/i18n.js';
import { controlsOf, get, optionLabel, visible, write } from './elementor.js';
import { allKinds, defineAddGroup, addEntry, addList, extraConflict, kindOf, registerEffectKind } from './registry.js';

const prefix = ( ...list ) => ( name ) => list.some( ( p ) => name === p || name.startsWith( p + '_' ) );

/** The icon an Appear reads as. */
function appearIcon( c ) {
	if ( 'split' === get( c, 'pixline_type' ) ) return 'text-effects';
	const effect = String( get( c, 'pixline_effect' ) || '' );
	if ( effect.startsWith( 'blur' ) ) return 'blur';
	if ( /-up$|^rise|^slide/.test( effect ) ) return 'rise-up';
	return 'fade';
}

/** The free kinds, in the Add list's order. */
export function registerFreeKinds() {
	defineAddGroup( 'appear', __( 'Appear & leave', 'pixline-for-elementor' ) );
	defineAddGroup( 'loop', __( 'Loop', 'pixline-for-elementor' ) );
	defineAddGroup( 'sequence', __( 'Sequence', 'pixline-for-elementor' ) );
	defineAddGroup( 'interaction', __( 'Interaction', 'pixline-for-elementor' ) );
	defineAddGroup( 'scroll', __( 'Scroll', 'pixline-for-elementor' ) );

	const timing = __( 'Timing', 'pixline-for-elementor' );
	const advanced = __( 'Advanced', 'pixline-for-elementor' );

	registerEffectKind( 'appear', {
		label: __( 'Appear', 'pixline-for-elementor' ),
		key: 'pixline_type',
		on: 'reveal',
		active: ( c ) => [ 'reveal', 'split' ].includes( get( c, 'pixline_type' ) ),
		icon: appearIcon,
		name: ( c ) => {
			if ( 'split' === get( c, 'pixline_type' ) ) return __( 'Text Effects', 'pixline-for-elementor' );
			return optionLabel( c, 'pixline_effect', get( c, 'pixline_effect' ) ) || __( 'Appear', 'pixline-for-elementor' );
		},
		owns: prefix( 'pixline_type', 'pixline_effect', 'pixline_split', 'pixline_duration', 'pixline_delay', 'pixline_ease', 'pixline_plays', 'pixline_selector', 'pixline_stagger' ),
		groups: [
			[ '', [ 'pixline_effect', '@textfx', 'pixline_split_mask', 'pixline_plays' ] ],
			[ timing, [ 'pixline_duration', 'pixline_delay', 'pixline_ease' ] ],
			[ advanced, [ 'pixline_stagger', 'pixline_selector', 'pixline_position' ] ],
		],
		playable: true,
	} );
	// The Add list's Appear entries: each an effect from the library.
	addEntry( 'appear', { kind: 'appear', label: __( 'Fade in', 'pixline-for-elementor' ), icon: 'fade', values: { pixline_type: 'reveal', pixline_effect: 'fade' } } );
	addEntry( 'appear', { kind: 'appear', label: __( 'Rise in', 'pixline-for-elementor' ), icon: 'rise-up', values: { pixline_type: 'reveal', pixline_effect: 'fade-up' } } );
	addEntry( 'appear', { kind: 'appear', label: __( 'Text Effects', 'pixline-for-elementor' ), icon: 'text-effects', values: { pixline_type: 'split' } } );

	// A Container that plays its children in order: the Timeline (the same
	// setting as Appear, pixline_type, so a Container has one or the other). The
	// Sequence section and the Timeline dock show what it plays.
	registerEffectKind( 'timeline', {
		label: __( 'Timeline', 'pixline-for-elementor' ),
		group: 'sequence',
		key: 'pixline_type',
		on: 'timeline',
		active: ( c ) => 'timeline' === get( c, 'pixline_type' ),
		icon: () => 'clips',
		owns: prefix( 'pixline_timeline' ),
		groups: [
			[ '', [ 'pixline_timeline_trigger', 'pixline_timeline_replay', 'pixline_timeline_delay' ] ],
			[ __( 'Repeat', 'pixline-for-elementor' ), [ '@repeat', 'pixline_timeline_hold', 'pixline_timeline_fade', 'pixline_timeline_gap' ] ],
			[ advanced, [ 'pixline_timeline_reduced' ] ],
		],
		// Containers only: a Timeline plays the elements inside it.
		needs: ( c ) => 'container' === c.model?.get?.( 'elType' ),
		needsText: __( 'Only a Container can be a Timeline', 'pixline-for-elementor' ),
		elsewhere: ( c ) => ( 'container' === c?.model?.get?.( 'elType' ) ? '' : __( 'For Containers: a Timeline plays the elements inside one', 'pixline-for-elementor' ) ),
	} );

	registerEffectKind( 'loop', {
		label: __( 'Loop', 'pixline-for-elementor' ),
		group: 'loop',
		key: 'pixline_loop_on',
		icon: () => 'loop',
		name: ( c ) => optionLabel( c, 'pixline_loop', get( c, 'pixline_loop' ) ) || __( 'Loop', 'pixline-for-elementor' ),
		owns: prefix( 'pixline_loop' ),
		groups: [
			[ '', [ 'pixline_loop', 'pixline_loop_amount', 'pixline_loop_shine', 'pixline_loop_reverse' ] ],
			[ timing, [ 'pixline_loop_duration', 'pixline_loop_gap', 'pixline_loop_count', 'pixline_loop_offset', 'pixline_loop_random' ] ],
			// Wave Through Children: not in the source panel, which left it in Elementor's panel only.
			[ advanced, [ 'pixline_loop_organic', 'pixline_loop_origin_x', 'pixline_loop_origin_y', 'pixline_loop_play', 'pixline_loop_wave', 'pixline_loop_wave_delay' ] ],
		],
		playable: true,
	} );

	registerEffectKind( 'hover', {
		label: __( 'Hover / Click', 'pixline-for-elementor' ),
		group: 'interaction',
		key: 'pixline_interaction',
		on: 'hover',
		active: ( c ) => !! get( c, 'pixline_interaction' ),
		icon: () => 'hover-click',
		name: ( c ) => optionLabel( c, 'pixline_interaction_effect', get( c, 'pixline_interaction_effect' ) ) || __( 'Hover / Click', 'pixline-for-elementor' ),
		owns: prefix( 'pixline_interaction' ),
		groups: [
			[ '', [ 'pixline_interaction', 'pixline_interaction_effect', 'pixline_interaction_on', 'pixline_interaction_hidden', 'pixline_interaction_hidden_touch' ] ],
			[ timing, [ 'pixline_interaction_duration', 'pixline_interaction_ease' ] ],
			[ advanced, [ 'pixline_interaction_selector' ] ],
		],
	} );
	registerEffectKind( 'follow', {
		label: __( 'Mouse Follow', 'pixline-for-elementor' ),
		group: 'interaction',
		key: 'pixline_mouse_track',
		icon: () => 'mouse-follow',
		owns: prefix( 'pixline_mouse_track' ),
		groups: [ [ '', [ 'pixline_mouse_track_dir', 'pixline_mouse_track_strength', 'pixline_mouse_track_rel', 'pixline_mouse_track_smooth' ] ] ],
	} );
	registerEffectKind( 'tilt', {
		label: __( '3D Tilt', 'pixline-for-elementor' ),
		group: 'interaction',
		key: 'pixline_mouse_tilt',
		icon: () => 'perspective',
		owns: prefix( 'pixline_mouse_tilt' ),
		groups: [ [ '', [ 'pixline_mouse_tilt_max', 'pixline_mouse_tilt_scale', 'pixline_mouse_tilt_speed', 'pixline_mouse_tilt_glare', 'pixline_mouse_tilt_depth' ] ] ],
	} );
	registerEffectKind( 'magnet', {
		label: __( 'Magnetic', 'pixline-for-elementor' ),
		group: 'interaction',
		key: 'pixline_mouse_magnet',
		icon: () => 'magnet',
		owns: prefix( 'pixline_mouse_magnet' ),
		groups: [ [ '', [ 'pixline_mouse_magnet_strength', 'pixline_mouse_magnet_reach' ] ] ],
	} );

	registerEffectKind( 'sticky', {
		label: __( 'Sticky', 'pixline-for-elementor' ),
		group: 'scroll',
		key: 'pixline_sticky',
		icon: () => 'sticky',
		owns: prefix( 'pixline_sticky' ),
		pins: ( c ) => isOn( c, 'sticky' ),
		groups: [
			[ '', [ 'pixline_sticky_offset', 'pixline_sticky_offset_up', 'pixline_sticky_boundary', 'pixline_sticky_boundary_selector', 'pixline_sticky_boundary_end' ] ],
			[ advanced, [ 'pixline_sticky_pin_spacing', 'pixline_sticky_zindex', 'pixline_sticky_markers' ] ],
		],
	} );
	registerEffectKind( 'speed', {
		label: __( 'Scroll Speed', 'pixline-for-elementor' ),
		group: 'scroll',
		key: 'pixline_velocity_skew',
		icon: () => 'caret-circle-double-down',
		owns: prefix( 'pixline_velocity_skew' ),
		groups: [ [ '', [ 'pixline_velocity_skew_max' ] ] ],
	} );
	// Six fixed rows, each a popover (direction, speed or level, range) as
	// Stagger is; turning one on or off never takes the effect off the list,
	// only removing it there does.
	registerEffectKind( 'scrollfx', {
		label: __( 'Scroll Effects', 'pixline-for-elementor' ),
		group: 'scroll',
		key: 'pixline_scroll_fx',
		icon: () => 'scroll-effects',
		owns: prefix( 'pixline_scroll_fx', 'pixline_sfx' ),
		groups: [
			[ '', [ 'pixline_sfx_y', 'pixline_sfx_x', 'pixline_sfx_fade', 'pixline_sfx_blur', 'pixline_sfx_rot', 'pixline_sfx_scale' ] ],
			[ advanced, [ 'pixline_sfx_relative' ] ],
		],
	} );

	// Listed in the Appear group, after Text Effects.
	registerEffectKind( 'draw', {
		label: __( 'SVG Draw', 'pixline-for-elementor' ),
		group: 'appear',
		key: 'pixline_draw',
		icon: () => 'scribble',
		owns: prefix( 'pixline_draw' ),
		groups: [
			[ '', [ 'pixline_draw_start', 'pixline_draw_dir', 'pixline_draw_fill', 'pixline_draw_once' ] ],
			[ timing, [ 'pixline_draw_duration', 'pixline_draw_delay', 'pixline_draw_ease' ] ],
			[ advanced, [ 'pixline_draw_stagger', 'pixline_draw_target' ] ],
		],
		notes: drawNotes,
		playable: true,
	} );
}

/** The element as drawn in the canvas, or null. */
const canvasEl = ( c ) => c?.view?.el || null;

/**
 * What SVG Draw's editor says under its rows, from the element as the canvas
 * drew it:
 *   - it holds an `<img src="….svg">` and no inline `<svg>`: the browser
 *     gives page script no access to an SVG loaded as an image, so it cannot
 *     be drawn (and what to do instead);
 *   - the engine left shapes undrawn for want of a stroke
 *     (`data-pixline-draw-skipped`): fill-only artwork has no outline to draw.
 *
 * @param {Object} c The element's container.
 * @return {string[]}
 */
function drawNotes( c ) {
	const el = canvasEl( c );
	if ( ! el?.querySelector ) return [];
	const notes = [];
	const image = ! el.querySelector( 'svg' ) && Array.from( el.querySelectorAll( 'img' ) ).some( ( img ) => /\.svg(\?|#|$)|^data:image\/svg\+xml/i.test( img.getAttribute( 'src' ) || '' ) );
	if ( image ) {
		notes.push( __( 'This SVG is an image and cannot be drawn — use the Icon widget with an uploaded SVG, or paste the SVG into an HTML widget', 'pixline-for-elementor' ) );
	}
	const skipped = parseInt( el.getAttribute( 'data-pixline-draw-skipped' ) || '0', 10 );
	if ( Number.isFinite( skipped ) && skipped > 0 ) {
		/* translators: %d: how many shapes have no stroke. */
		notes.push( sprintf( _n( 'Needs a stroke: %d shape has no stroke and is not drawn. Fill-only artwork has no outline to draw.', 'Needs a stroke: %d shapes have no stroke and are not drawn. Fill-only artwork has no outline to draw.', skipped, 'pixline-for-elementor' ), skipped ) );
	}
	return notes;
}

const keyOf = ( kind, c ) => ( 'function' === typeof kind.key ? kind.key( c ) : kind.key );
const onOf = ( kind, c ) => ( 'function' === typeof kind.on ? kind.on( c ) : ( kind.on || 'yes' ) );
const valuesOf = ( v, c ) => ( 'function' === typeof v ? v( c ) : v ) || {};

/**
 * Why a kind the element has no controls for still shows, dimmed, in the Add
 * list ('' when it does not show: either it applies here, or it gives no reason).
 */
export function elsewhere( c, id ) {
	const kind = kindOf( id );
	if ( ! c || ! kind || 'function' !== typeof kind.elsewhere || supports( c, id ) ) return '';
	return String( kind.elsewhere( c ) || '' );
}

/** Whether the element has the kind's controls at all. */
export function supports( c, id ) {
	const kind = kindOf( id );
	if ( ! kind || ! controlsOf( c )[ keyOf( kind, c ) ] ) return false;
	return 'timeline' !== id || 'container' === c.model?.get?.( 'elType' );
}

export function isOn( c, id ) {
	const kind = kindOf( id );
	if ( ! kind ) return false;
	if ( kind.active ) return !! kind.active( c );
	return 'yes' === get( c, keyOf( kind, c ) ) && visible( c, keyOf( kind, c ) );
}

/** The kinds switched off with the eye, and the value each comes back with. */
function hidden( c ) {
	const out = {};
	String( get( c, 'pixline_off' ) || '' ).split( ',' ).forEach( ( pair ) => {
		const at = pair.indexOf( ':' );
		if ( at > 0 ) out[ pair.slice( 0, at ) ] = pair.slice( at + 1 );
	} );
	return out;
}

const hiddenValue = ( map ) => Object.keys( map ).map( ( k ) => k + ':' + map[ k ] ).join( ',' );

/**
 * The element's effects, in the Add list's order: on ones, and the ones the
 * eye switched off (`off: true`).
 *
 * @return {{ id: string, name: string, icon: string, off: boolean, playable: boolean }[]}
 */
export function effectsOf( c ) {
	if ( ! c ) return [];
	const off = hidden( c );
	return allKinds().filter( ( [ id ] ) => supports( c, id ) && ( isOn( c, id ) || off[ id ] ) ).map( ( [ id, kind ] ) => ( {
		id,
		// A hidden effect keeps its settings, so its name too.
		name: kind.name ? kind.name( c ) : kind.label,
		icon: kind.icon( c ),
		off: ! isOn( c, id ),
		playable: !! kind.playable,
	} ) );
}

/**
 * Whether the element has motion to copy or remove: an effect in the list
 * (Scroll Effects and SVG Draw are effects of it like the others).
 */
export function hasMotionSet( c ) {
	return !! c && effectsOf( c ).length > 0;
}

/** Whether something on the element pins it (Sticky, or a kind that says so). */
const pinner = ( c, except ) => allKinds().find( ( [ id, kind ] ) => id !== except && kind.pins && supports( c, id ) && kind.pins( c ) );
const mouse = ( c ) => [ 'follow', 'tilt', 'magnet' ].some( ( id ) => isOn( c, id ) );

/**
 * Effects that cannot run together, as Elementor\Conflicts decides at render
 * time (the whole effect is skipped, not one property): one pin per element;
 * no Mouse effect on a pinned element; Mouse Follow or Magnetic. What is
 * already on wins, so the Add list greys out the other and says why.
 */
const CONFLICTS = {
	// One setting: a Container is a Timeline or has an Appear, not both.
	timeline: ( c ) => isOn( c, 'appear' ) && __( 'Remove its Appear effect first: a Timeline replaces it', 'pixline-for-elementor' ),
	appear: ( c ) => 'timeline' === get( c, 'pixline_type' ) && __( 'This Container is a Timeline: it plays the elements inside it', 'pixline-for-elementor' ),
	sticky: ( c ) => {
		const pin = pinner( c, 'sticky' );
		/* translators: %s: the effect that pins the element, e.g. Scroll Pin. */
		if ( pin ) return sprintf( __( '%s already pins this element', 'pixline-for-elementor' ), pin[ 1 ].label );
		return mouse( c ) && __( 'A Mouse effect moves this element: a pin would switch it off', 'pixline-for-elementor' );
	},
	follow: ( c ) => ( pinner( c ) && __( 'This element is pinned: Mouse effects would not run', 'pixline-for-elementor' ) )
		|| ( isOn( c, 'magnet' ) && __( 'Magnetic already moves this element', 'pixline-for-elementor' ) ),
	magnet: ( c ) => ( pinner( c ) && __( 'This element is pinned: Mouse effects would not run', 'pixline-for-elementor' ) )
		|| ( isOn( c, 'follow' ) && __( 'Mouse Follow already moves this element', 'pixline-for-elementor' ) ),
	tilt: ( c ) => pinner( c ) && __( 'This element is pinned: Mouse effects would not run', 'pixline-for-elementor' ),
};

/**
 * Why the kind cannot be added next to what is on, or ''.
 *
 * @param {Object} c
 * @param {string} id
 * @param {Object} [entry] The Add entry (a kind can have several).
 */
export function blockedBy( c, id, entry ) {
	const kind = kindOf( id );
	const rule = CONFLICTS[ id ];
	return ( rule && rule( c ) ) || ( kind?.blockedBy && kind.blockedBy( c ) ) || extraConflict( id, c, entry ) || '';
}

/** Whether the kind can be added now (no conflict, what it needs is there). */
export function canAdd( c, id ) {
	const kind = kindOf( id );
	if ( ! kind || ! supports( c, id ) || isOn( c, id ) || blockedBy( c, id ) ) return false;
	return ! kind.needs || kind.needs( c );
}

/** The Add list's groups and their entries. */
export const addGroups = () => addList();

/** Add an effect: its switch on, plus what the kind and the Add entry write. */
export function add( c, entry ) {
	const kind = kindOf( entry.kind );
	const values = Object.assign( { [ keyOf( kind, c ) ]: onOf( kind, c ) }, valuesOf( kind.add, c ), valuesOf( entry.values, c ) );
	const off = hidden( c );
	if ( off[ entry.kind ] ) {
		delete off[ entry.kind ];
		values.pixline_off = hiddenValue( off );
	}
	write( c, values );
}

/** The eye: switch an effect off and remember how to switch it back on, or the reverse. */
export function toggle( c, id ) {
	const kind = kindOf( id );
	const off = hidden( c );
	const key = keyOf( kind, c );
	if ( off[ id ] ) {
		const value = off[ id ];
		delete off[ id ];
		write( c, { [ key ]: value, pixline_off: hiddenValue( off ) } );
	} else {
		off[ id ] = String( get( c, key ) || onOf( kind, c ) );
		write( c, { [ key ]: '', pixline_off: hiddenValue( off ) } );
	}
}

/** Remove an effect: every setting it owns back to its default. */
export function remove( c, id ) {
	const kind = kindOf( id );
	const controls = controlsOf( c );
	const values = {};
	Object.keys( controls ).forEach( ( name ) => {
		if ( kind.owns( name ) && controls[ name ] && undefined !== controls[ name ].default && 'section' !== controls[ name ].type ) {
			values[ name ] = JSON.parse( JSON.stringify( controls[ name ].default ) );
		}
	} );
	values[ keyOf( kind, c ) ] = 'yes' === onOf( kind, c ) ? '' : ( controls[ keyOf( kind, c ) ]?.default ?? '' );
	const off = hidden( c );
	if ( off[ id ] ) {
		delete off[ id ];
		values.pixline_off = hiddenValue( off );
	}
	write( c, values );
}
