<?php
/**
 * Pixline — the Interaction tab.
 *
 * @package Pixline
 */

declare( strict_types = 1 );

namespace Pixline\Elementor;

use Elementor\Controls_Manager;
use Pixline\Support\Easing;

defined( 'ABSPATH' ) || exit;

/**
 * What an element does under the pointer.
 *
 * Hover or Click (one at a time) moves it to an effect's values and back.
 * "Triggered By: Parent container" lets a card move its title, image and
 * arrow together. The Mouse group follows the pointer (Mouse Track, 3D Tilt,
 * Magnetic — each on its own popover, all off on touch screens).
 *
 * Every effect that can be on or off is a popover toggle, as in Elementor
 * Pro's Mouse Effects: opening it turns the effect on, its reset arrow turns
 * it off, and its options stay out of the panel until then.
 *
 * Extensions add to the tab through `pixline_register_controls` (fired by
 * Module after these controls) and write their attributes through
 * `pixline_resolve`.
 *
 * Writes `data-pixline-trigger` / `-trigger-anim` (engine/interactions.js) and
 * `data-pixline-mouse` (engine/mouse.js).
 */
final class InteractionTab {

	/**
	 * Add the tab's controls (the tab itself is opened by Module).
	 *
	 * @param \Elementor\Controls_Stack $element The control stack being built.
	 */
	public function register( $element ): void {
		$this->register_interaction( $element );
		$this->register_mouse( $element );
	}

	/**
	 * Hover / Click.
	 *
	 * @param \Elementor\Controls_Stack $element The control stack being built.
	 */
	private function register_interaction( $element ): void {
		$on = array( 'pixline_interaction!' => '' );

		$element->add_control(
			'pixline_interaction',
			array(
				'label'   => esc_html__( 'Interaction', 'pixline-for-elementor' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''      => esc_html__( 'None', 'pixline-for-elementor' ),
					'hover' => esc_html__( 'Hover', 'pixline-for-elementor' ),
					'click' => esc_html__( 'Click', 'pixline-for-elementor' ),
				),
			)
		);

		$element->add_control(
			'pixline_interaction_on',
			array(
				'label'       => esc_html__( 'Triggered By', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''       => esc_html__( 'This element', 'pixline-for-elementor' ),
					'parent' => esc_html__( 'Parent container', 'pixline-for-elementor' ),
				),
				'description' => esc_html__(
					'Parent container: plays when the container around this element is hovered or clicked, so a whole card can move its parts together.',
					'pixline-for-elementor'
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'pixline_interaction_effect',
			array(
				'label'     => esc_html__( 'Effect', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'grow',
				'options'   => array(
					'grow'   => esc_html__( 'Grow', 'pixline-for-elementor' ),
					'shrink' => esc_html__( 'Shrink', 'pixline-for-elementor' ),
					'lift'   => esc_html__( 'Lift Up', 'pixline-for-elementor' ),
					'sink'   => esc_html__( 'Sink Down', 'pixline-for-elementor' ),
					'tilt'   => esc_html__( 'Tilt', 'pixline-for-elementor' ),
					'pop'    => esc_html__( 'Pop (lift + grow)', 'pixline-for-elementor' ),
					'fade'   => esc_html__( 'Fade Only', 'pixline-for-elementor' ),
				),
				'condition' => $on,
			)
		);

		// Rests at opacity 0 and fades in on the trigger — "show this when the
		// card is hovered". CSS hides it (apply() adds pixline-reveal-hidden), so it
		// is hidden before any script runs. Where "Turn off on mobile" can switch the
		// interaction off, CSS hides it only while the interaction is running.
		$element->add_control(
			'pixline_interaction_hidden',
			array(
				'label'        => esc_html__( 'Hidden Until Triggered', 'pixline-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Invisible until the trigger, then fades in with the effect. Keyboard focus shows it too.', 'pixline-for-elementor' ),
				'condition'    => $on,
			)
		);

		$element->add_control(
			'pixline_interaction_hidden_touch',
			array(
				'label'        => esc_html__( 'Hidden on Touch Screens', 'pixline-for-elementor' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'A phone cannot hover, so by default it stays visible there. On, it waits for a tap.', 'pixline-for-elementor' ),
				'condition'    => $on + array( 'pixline_interaction_hidden' => 'yes' ),
			)
		);

		$element->add_control(
			'pixline_interaction_duration',
			array(
				'label'     => esc_html__( 'Duration (s)', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 0.3,
				'min'       => 0.1,
				'max'       => 3,
				'step'      => 0.1,
				'condition' => $on,
			)
		);

		$element->add_control(
			'pixline_interaction_ease',
			array(
				'label'     => esc_html__( 'Easing', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '',
				'options'   => array( '' => esc_html__( 'Default', 'pixline-for-elementor' ) ) + Easing::options(),
				'condition' => $on,
			)
		);

		$element->add_control(
			'pixline_interaction_selector',
			array(
				'label'       => esc_html__( 'Target Selector', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Leave empty for this element', 'pixline-for-elementor' ),
				'description' => esc_html__( 'Move a nested child instead — hover the card, grow the image inside it.', 'pixline-for-elementor' ),
				'ai'          => array( 'active' => false ),
				'condition'   => $on,
			)
		);
	}

	/**
	 * Mouse Track, 3D Tilt, Magnetic.
	 *
	 * @param \Elementor\Controls_Stack $element The control stack being built.
	 */
	private function register_mouse( $element ): void {
		$element->add_control(
			'pixline_mouse_heading',
			array(
				'label'     => esc_html__( 'Mouse', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$element->add_control(
			'pixline_mouse_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Follows the pointer. Off on touch screens.', 'pixline-for-elementor' ),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$element->add_control(
			'pixline_mouse_track',
			array(
				'label'        => esc_html__( 'Mouse Follow', 'pixline-for-elementor' ),
				'type'         => Controls_Manager::POPOVER_TOGGLE,
				'return_value' => 'yes',
			)
		);

		$element->start_popover();

		$track = array( 'pixline_mouse_track' => 'yes' );

		$element->add_control(
			'pixline_mouse_track_dir',
			array(
				'label'     => esc_html__( 'Direction', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'with',
				'options'   => array(
					'with'    => esc_html__( 'With the pointer', 'pixline-for-elementor' ),
					'against' => esc_html__( 'Against the pointer', 'pixline-for-elementor' ),
				),
				'condition' => $track,
			)
		);

		$element->add_control(
			'pixline_mouse_track_strength',
			array(
				'label'     => esc_html__( 'Strength (px)', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 24,
				'min'       => 1,
				'max'       => 300,
				'condition' => $track,
			)
		);

		$element->add_control(
			'pixline_mouse_track_rel',
			array(
				'label'       => esc_html__( 'Relative To', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'parent',
				'options'     => array(
					'element' => esc_html__( 'This element', 'pixline-for-elementor' ),
					'parent'  => esc_html__( 'Parent container', 'pixline-for-elementor' ),
					'page'    => esc_html__( 'Whole page', 'pixline-for-elementor' ),
				),
				'description' => esc_html__(
					'Parent container: moves while the pointer is anywhere over the container around it, so shapes in a hero react together.',
					'pixline-for-elementor'
				),
				'condition'   => $track,
			)
		);

		$element->add_control(
			'pixline_mouse_track_smooth',
			array(
				'label'     => esc_html__( 'Smoothing (s)', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 0.6,
				'min'       => 0,
				'max'       => 3,
				'step'      => 0.1,
				'condition' => $track,
			)
		);

		$element->end_popover();

		$element->add_control(
			'pixline_mouse_tilt',
			array(
				'label'        => esc_html__( '3D Tilt', 'pixline-for-elementor' ),
				'type'         => Controls_Manager::POPOVER_TOGGLE,
				'return_value' => 'yes',
			)
		);

		$element->start_popover();

		$tilt = array( 'pixline_mouse_tilt' => 'yes' );

		$element->add_control(
			'pixline_mouse_tilt_max',
			array(
				'label'     => esc_html__( 'Max Angle (°)', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 10,
				'min'       => 1,
				'max'       => 45,
				'condition' => $tilt,
			)
		);

		$element->add_control(
			'pixline_mouse_tilt_scale',
			array(
				'label'     => esc_html__( 'Scale', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 1.03,
				'min'       => 0.8,
				'max'       => 1.5,
				'step'      => 0.01,
				'condition' => $tilt,
			)
		);

		$element->add_control(
			'pixline_mouse_tilt_speed',
			array(
				'label'     => esc_html__( 'Speed (ms)', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 400,
				'min'       => 50,
				'max'       => 3000,
				'step'      => 50,
				'condition' => $tilt,
			)
		);

		$element->add_control(
			'pixline_mouse_tilt_glare',
			array(
				'label'     => esc_html__( 'Glare', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => $tilt,
			)
		);

		$element->add_control(
			'pixline_mouse_tilt_depth',
			array(
				'label'       => esc_html__( 'Depth Layers', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '.elementor-widget-image',
				'description' => esc_html__(
					'Children matching this selector drift the other way as it tilts, for depth. Leave empty for none.',
					'pixline-for-elementor'
				),
				'ai'          => array( 'active' => false ),
				'condition'   => $tilt,
			)
		);

		$element->end_popover();

		$element->add_control(
			'pixline_mouse_magnet',
			array(
				'label'        => esc_html__( 'Magnetic', 'pixline-for-elementor' ),
				'type'         => Controls_Manager::POPOVER_TOGGLE,
				'return_value' => 'yes',
			)
		);

		$element->start_popover();

		$magnet = array( 'pixline_mouse_magnet' => 'yes' );

		$element->add_control(
			'pixline_mouse_magnet_strength',
			array(
				'label'     => esc_html__( 'Pull Strength', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 0.4,
				'min'       => 0.05,
				'max'       => 1,
				'step'      => 0.05,
				'condition' => $magnet,
			)
		);

		$element->add_control(
			'pixline_mouse_magnet_reach',
			array(
				'label'       => esc_html__( 'Reach (px)', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 60,
				'min'         => 0,
				'max'         => 400,
				'step'        => 10,
				'description' => esc_html__( 'How far beyond its edges the pointer starts pulling it.', 'pixline-for-elementor' ),
				'condition'   => $magnet,
			)
		);

		$element->end_popover();
	}

	/**
	 * This tab's attributes for the element about to render, name => value.
	 *
	 * @param \Elementor\Element_Base $element  The element.
	 * @param array<string, mixed>    $settings Display settings.
	 * @param array<string, mixed>    $resolved Conflicts::resolve() for this element.
	 * @param string                  $media    Device gate ("Turn off on mobile"), or ''.
	 * @return array<string, string>
	 */
	public function apply( $element, array $settings, array $resolved, string $media ): array {
		$attrs = array();
		$type  = (string) ( $settings['pixline_interaction'] ?? '' );

		if ( in_array( $type, array( 'hover', 'click' ), true ) ) {
			$value = $this->interaction_value( $settings, $resolved );

			if ( '' !== $value ) {
				$attrs['data-pixline-trigger']      = $type;
				$attrs['data-pixline-trigger-anim'] = Dsl::with_media( $value, $media );

				if ( self::hidden( $settings ) ) {
					$classes = array( 'pixline-reveal-hidden' );

					if ( 'yes' === ( $settings['pixline_interaction_hidden_touch'] ?? '' ) ) {
						$classes[] = 'pixline-reveal-touch';
					}

					// With "Turn off on mobile" the interaction only exists
					// where its media query matches; elsewhere nothing would
					// ever show the element. So CSS hides a gated element only
					// while the engine holds the page and once the interaction
					// is live (engine/interactions.js adds pixline-reveal-live).
					if ( '' !== $media ) {
						$classes[] = 'pixline-reveal-gated';
					}

					$attrs['class'] = implode( ' ', $classes );
				}
			}
		}

		$mouse = $this->mouse_value( $settings, $resolved );

		if ( '' !== $mouse ) {
			$attrs['data-pixline-mouse'] = Dsl::with_media( $mouse, $media );
		}

		return $attrs;
	}

	/**
	 * Whether a Hover / Click interaction starts hidden.
	 *
	 * @param array<string, mixed> $settings Display settings.
	 */
	private static function hidden( array $settings ): bool {
		return 'yes' === ( $settings['pixline_interaction_hidden'] ?? '' );
	}

	/**
	 * Build the `data-pixline-trigger-anim` value — the state the element moves
	 * to and back from, minus whatever a Mouse effect or a pin owns.
	 *
	 * @param array<string, mixed> $settings Display settings.
	 * @param array<string, mixed> $resolved Conflicts::resolve() result.
	 */
	private function interaction_value( array $settings, array $resolved ): string {
		$state = Vocabulary::motion_vars( Conflicts::interaction_values( $settings ) );
		$vars  = $state['vars'];

		// Hidden until triggered: the end state is fully visible.
		if ( self::hidden( $settings ) ) {
			$vars['opacity'] = 1;
		}

		foreach ( (array) ( $resolved['skip']['interaction'] ?? array() ) as $prop ) {
			foreach ( 'skew' === $prop ? array( 'skewX', 'skewY' ) : array( (string) $prop ) as $key ) {
				unset( $vars[ $key ] );
			}
		}

		if ( array() === array_diff( array_keys( $vars ), array( 'transformOrigin', 'transformPerspective' ) ) ) {
			return '';
		}

		$parts   = array( 'to: ' . Vocabulary::literal( $vars ) );
		$parts[] = 'duration: ' . Vocabulary::number( (float) ( $settings['pixline_interaction_duration'] ?? 0.3 ) );

		$ease = Vocabulary::ease( (string) ( $settings['pixline_interaction_ease'] ?? '' ) );

		if ( '' !== $ease ) {
			$parts[] = "ease: '" . $ease . "'";
		}

		$selector = trim( (string) ( $settings['pixline_interaction_selector'] ?? '' ) );

		if ( '' !== $selector ) {
			$parts[] = "selector: '" . Dsl::safe( $selector ) . "'";
		}

		if ( 'parent' === ( $settings['pixline_interaction_on'] ?? '' ) ) {
			$parts[] = "on: 'parent'";
		}

		return Dsl::join( $parts );
	}

	/**
	 * Build the `data-pixline-mouse` value — flat keys for engine/mouse.js —
	 * leaving out whatever the conflict rule switched off.
	 *
	 * @param array<string, mixed> $settings Display settings.
	 * @param array<string, mixed> $resolved Conflicts::resolve() result.
	 */
	private function mouse_value( array $settings, array $resolved ): string {
		$parts = array();
		$on    = static fn( string $key ): bool => 'yes' === ( $settings[ 'pixline_mouse_' . $key ] ?? '' ) && ! isset( $resolved['skip'][ $key ] );
		$value = static fn( string $key, float $fallback ): float => is_numeric( $settings[ $key ] ?? null ) ? (float) $settings[ $key ] : $fallback;
		$num   = static fn( string $key, float $fallback ): string => Vocabulary::number( $value( $key, $fallback ) );

		if ( $on( 'track' ) ) {
			$rel = (string) ( $settings['pixline_mouse_track_rel'] ?? 'parent' );

			$parts[] = 'track: true';
			$parts[] = 'trackDir: ' . ( 'against' === ( $settings['pixline_mouse_track_dir'] ?? 'with' ) ? 'against' : 'with' );
			$parts[] = 'trackStrength: ' . $num( 'pixline_mouse_track_strength', 24 );
			$parts[] = 'trackRel: ' . ( in_array( $rel, array( 'element', 'parent', 'page' ), true ) ? $rel : 'parent' );
			$parts[] = 'trackSmooth: ' . $num( 'pixline_mouse_track_smooth', 0.6 );
		}

		if ( $on( 'tilt' ) ) {
			$parts[] = 'tilt: true';
			$parts[] = 'tiltMax: ' . $num( 'pixline_mouse_tilt_max', 10 );
			$parts[] = 'tiltScale: ' . $num( 'pixline_mouse_tilt_scale', 1.03 );
			$parts[] = 'tiltSpeed: ' . Vocabulary::number( $value( 'pixline_mouse_tilt_speed', 400 ) / 1000 );
			$parts[] = 'tiltGlare: ' . ( 'yes' === ( $settings['pixline_mouse_tilt_glare'] ?? 'yes' ) ? 'true' : 'false' );

			$depth = trim( (string) ( $settings['pixline_mouse_tilt_depth'] ?? '' ) );

			if ( '' !== $depth ) {
				$parts[] = 'tiltDepth: ' . Dsl::safe( $depth );
			}
		}

		if ( $on( 'magnet' ) ) {
			$parts[] = 'magnet: true';
			$parts[] = 'magnetStrength: ' . $num( 'pixline_mouse_magnet_strength', 0.4 );
			$parts[] = 'magnetReach: ' . $num( 'pixline_mouse_magnet_reach', 60 );
		}

		return Dsl::join( $parts );
	}
}
