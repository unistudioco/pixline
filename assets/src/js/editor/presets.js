/**
 * Motion presets: finished looks, each a handful of the settings an effect
 * already has (no setting of their own). Picking one writes them in one undo
 * step. Every value is one of its control's own options.
 *
 * Registered with the panel's registry like Pixline Pro's (its Parallax,
 * the site's saved presets): registry.js registerPreset().
 *
 * Ported from ns-framework assets/src/js/motion-editor/presets.js
 * (@62ac893); Parallax (a Scroll Keyframes recipe) is Pixline Pro's.
 */
import { __ } from '../lib/i18n.js';
import { definePresetGroup, registerPreset } from './registry.js';

export function registerFreePresets() {
	definePresetGroup( 'appear', __( 'Appear', 'pixline-for-elementor' ) );
	definePresetGroup( 'loop', __( 'Loop', 'pixline-for-elementor' ) );
	definePresetGroup( 'interaction', __( 'Interaction', 'pixline-for-elementor' ) );
	definePresetGroup( 'scroll', __( 'Scroll', 'pixline-for-elementor' ) );

	registerPreset( 'appear', { label: __( 'Soft rise', 'pixline-for-elementor' ), icon: 'rise-up', values: { pixline_type: 'reveal', pixline_effect: 'fade-up', pixline_duration: 0.9, pixline_ease: 'smooth' } } );
	registerPreset( 'appear', { label: __( 'Blur in', 'pixline-for-elementor' ), icon: 'blur', values: { pixline_type: 'reveal', pixline_effect: 'blur-in', pixline_duration: 0.8, pixline_ease: 'smooth' } } );
	registerPreset( 'appear', { label: __( 'Pop', 'pixline-for-elementor' ), icon: 'fade', values: { pixline_type: 'reveal', pixline_effect: 'pop', pixline_duration: 0.6, pixline_ease: 'overshoot' } } );
	registerPreset( 'appear', { label: __( 'Words rise', 'pixline-for-elementor' ), icon: 'text-effects', values: { pixline_type: 'split', pixline_split_by: 'words', pixline_effect: 'fade-up', pixline_stagger: 'yes', pixline_stagger_duration: 0.06 } } );
	registerPreset( 'loop', { label: __( 'Gentle float', 'pixline-for-elementor' ), icon: 'loop', values: { pixline_loop_on: 'yes', pixline_loop: 'float' } } );
	registerPreset( 'loop', { label: __( 'Pulse', 'pixline-for-elementor' ), icon: 'loop', values: { pixline_loop_on: 'yes', pixline_loop: 'pulse' } } );
	registerPreset( 'interaction', { label: __( 'Lift on hover', 'pixline-for-elementor' ), icon: 'hover-click', values: { pixline_interaction: 'hover', pixline_interaction_effect: 'lift' } } );
	registerPreset( 'interaction', { label: __( 'Grow on hover', 'pixline-for-elementor' ), icon: 'hover-click', values: { pixline_interaction: 'hover', pixline_interaction_effect: 'grow' } } );
	registerPreset( 'scroll', { label: __( 'Stick to the top', 'pixline-for-elementor' ), icon: 'sticky', values: { pixline_sticky: 'yes', pixline_sticky_offset: 0 } } );
}
