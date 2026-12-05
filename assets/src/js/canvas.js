/**
 * Pixline — the canvas entry: motion in the Elementor editor's canvas
 * (the preview iframe) while you edit. Loaded there only, after the frontend
 * (Elementor\EditorAssets, handle `pixline-canvas`).
 *
 * Adds `pixline.canvas` to the canvas's `window.pixline` (the
 * frontend's; the editor's window has its own, see api.js):
 *
 *   pixline.config.canvas        what PHP prints for it: `vocab`
 *                                   (Vocabulary::export()) and `mobileQuery`
 *                                   (what "Turn off on mobile" runs under)
 *   pixline.canvas.extend( fn )  attributes of an extension's own, the
 *                                   canvas twin of `pixline_resolve`:
 *                                   fn( container, settings, attrs, context )
 *                                   returns name => value to add (null
 *                                   removes); context is { resolved, media,
 *                                   container } (canvas/bridge.js)
 *   pixline.canvas.mediaQuery( fn ) the canvas twin of `pixline_media_query`:
 *                                   fn( query, settings ) returns the query an
 *                                   element's motion runs under; returns a
 *                                   function that removes it
 *   pixline.canvas.timelineTrigger( fn ) the canvas twin of an extension's Timeline
 *                                   trigger: fn( trigger, settings ) returns the
 *                                   `key: value;` fields for data-pixline-timeline ('' for
 *                                   none; any answer stops the default autoplay);
 *                                   returns a function that removes it
 *   pixline.canvas.attributes( settings, { container } )
 *                                   what PHP writes on the page for these
 *                                   display settings (attributes/build.js)
 *   pixline.canvas.settings( container )
 *                                   an element's display settings, as PHP
 *                                   reads them at render (attributes/settings.js)
 *   pixline.canvas.preview( el, settings ) → restore()
 *                                   play an element with settings it does not
 *                                   have yet; restore() puts its own back
 *   pixline.canvas.apply( el )   write an element's attributes now
 *   pixline.canvas.flush()       re-init what waits out the debounce, now
 *   pixline.canvas.rebuild( el ) an edit shown now, its Timeline rebuilt
 *
 * The conflict rules (`pixline.conflicts.register`) and the effect values
 * functions (`pixline.conflicts.effectValues`, the twin of
 * `pixline_effect_values`) are registered once, in the editor's window; the
 * canvas reads them from there (canvas/bridge.js), so the canvas and the
 * conflicts explainer agree.
 *
 * From the editor's window: document.getElementById( 'elementor-preview-iframe' )
 * .contentWindow.pixline.canvas.
 */
import { attributes } from './attributes/build.js';
import { displaySettings } from './attributes/settings.js';
import { apply, effectValues, extend, mediaQuery, mediaQueries, rules, timelineTrigger, timelineTriggers } from './canvas/bridge.js';
import { flush, preview, rebuildNow, startDriver } from './canvas/driver.js';

const pixline = window.pixline || ( window.pixline = {} );

pixline.canvas = Object.assign( pixline.canvas || {}, {
	extend,
	mediaQuery,
	timelineTrigger,
	attributes: ( settings, { container = false } = {} ) => {
		const { vocab, mobileQuery } = pixline.config?.canvas || {};
		return attributes( settings, { vocab, container, mobileQuery, rules: rules(), effectValues: effectValues(), mediaQueries: mediaQueries(), timelineTriggers: timelineTriggers() } );
	},
	settings: ( container ) => displaySettings( container ),
	preview,
	apply,
	flush,
	rebuild: rebuildNow,
} );

startDriver();
