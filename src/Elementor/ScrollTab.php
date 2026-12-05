<?php
/**
 * Pixline — the Scroll tab.
 *
 * @package Pixline
 */

declare( strict_types = 1 );

namespace Pixline\Elementor;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * What an element does as the page scrolls.
 *
 * Scroll Effects move it with the scroll (ScrollEffects); Sticky pins it; the Scroll Speed group reacts to how fast the page moves
 * (Velocity Skew leans it with the scroll).
 *
 * Everything here runs on the frontend and in Preview only: in the canvas a
 * pin would hold the element you are editing.
 *
 * Extensions add to the tab through `pixline_register_controls` (fired by
 * Module after these controls) and write their attributes through
 * `pixline_resolve`.
 *
 * Writes `data-pixline-scroll` (Scroll Effects), `data-pixline-sticky` (engine/sticky.js) and `data-pixline-velocity-skew`
 * (engine/velocity.js).
 */
final class ScrollTab {

	/**
	 * Add the tab's controls (the tab itself is opened by Module).
	 *
	 * @param \Elementor\Controls_Stack $element   The control stack being built.
	 * @param bool                      $container Whether the element is a Container.
	 */
	public function register( $element, bool $container ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- The signature Module calls; Pixline has no Container-only scroll controls.
		$element->add_control(
			'pixline_scroll_notice',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__(
					'Everything in this tab plays on the frontend and in Preview, so content stays visible and editable while you build. Scroll Effects also play in the canvas when the element\'s Live Preview switch is on.',
					'pixline-for-elementor'
				),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		( new ScrollEffects() )->register( $element );

		$this->register_sticky( $element );
		$this->register_speed( $element );
	}

	/**
	 * Sticky: a scroll scene pin with a boundary.
	 *
	 * @param \Elementor\Controls_Stack $element The control stack being built.
	 */
	private function register_sticky( $element ): void {
		$element->add_control(
			'pixline_sticky',
			array(
				'label'        => esc_html__( 'Sticky', 'pixline-for-elementor' ),
				'type'         => Controls_Manager::POPOVER_TOGGLE,
				'return_value' => 'yes',
				'separator'    => 'before',
			)
		);

		$element->start_popover();

		$on = array( 'pixline_sticky' => 'yes' );

		$element->add_control(
			'pixline_sticky_offset',
			array(
				'label'       => esc_html__( 'Top Offset (px)', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 0,
				'min'         => 0,
				'step'        => 1,
				'description' => esc_html__(
					'Gap kept between the top of the viewport and the element while pinned — e.g. to clear a sticky header.',
					'pixline-for-elementor'
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'pixline_sticky_offset_up',
			array(
				'label'       => esc_html__( 'Offset on Scroll Up (px)', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => '',
				'min'         => 0,
				'step'        => 1,
				'placeholder' => esc_html__( 'Auto', 'pixline-for-elementor' ),
				'description' => esc_html__(
					'Optional. A different top gap while scrolling up; Top Offset applies scrolling down. The element glides between them.',
					'pixline-for-elementor'
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'pixline_sticky_boundary',
			array(
				'label'       => esc_html__( 'Ends At', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'     => esc_html__( 'Parent bottom (Auto)', 'pixline-for-elementor' ),
					'selector' => esc_html__( 'Custom element', 'pixline-for-elementor' ),
				),
				'description' => esc_html__(
					'Auto keeps it pinned until its bottom reaches the bottom of its parent — the classic sticky sidebar.',
					'pixline-for-elementor'
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'pixline_sticky_boundary_selector',
			array(
				'label'       => esc_html__( 'Boundary Selector', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => '.some-section',
				'description' => esc_html__( 'The element or section this sticks within / hands off to — see Release When.', 'pixline-for-elementor' ),
				'ai'          => array( 'active' => false ),
				'condition'   => $on + array( 'pixline_sticky_boundary' => 'selector' ),
			)
		);

		$element->add_control(
			'pixline_sticky_boundary_end',
			array(
				'label'       => esc_html__( 'Release When', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'bottom',
				'options'     => array(
					'bottom' => esc_html__( 'Pin Through', 'pixline-for-elementor' ),
					'top'    => esc_html__( 'Hand Off', 'pixline-for-elementor' ),
				),
				'description' => esc_html__(
					'Pin Through: pins until the element bottom meets the selector bottom. Hand Off: releases when the selector reaches the pin line.',
					'pixline-for-elementor'
				),
				'condition'   => $on + array( 'pixline_sticky_boundary' => 'selector' ),
			)
		);

		$element->add_control(
			'pixline_sticky_pin_spacing',
			array(
				'label'     => esc_html__( 'Placeholder on Sticky', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => $on,
			)
		);

		$element->add_control(
			'pixline_sticky_zindex',
			array(
				'label'       => esc_html__( 'Z-Index While Pinned', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => '',
				'min'         => 0,
				'placeholder' => '10',
				'description' => esc_html__(
					'Optional. While pinned it sits above page content by default. Set 0 to let a following section scroll over it.',
					'pixline-for-elementor'
				),
				'condition'   => $on,
			)
		);

		$element->add_control(
			'pixline_sticky_markers',
			array(
				'label'       => esc_html__( 'Debug Markers', 'pixline-for-elementor' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => '',
				'description' => esc_html__( 'Development only — remove before publishing.', 'pixline-for-elementor' ),
				'condition'   => $on,
			)
		);

		$element->end_popover();
	}

	/**
	 * Velocity Skew — reacts to scroll SPEED.
	 *
	 * @param \Elementor\Controls_Stack $element The control stack being built.
	 */
	private function register_speed( $element ): void {
		$element->add_control(
			'pixline_speed_heading',
			array(
				'label'     => esc_html__( 'Scroll Speed', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$element->add_control(
			'pixline_velocity_skew',
			array(
				'label'        => esc_html__( 'Scroll Speed', 'pixline-for-elementor' ),
				'type'         => Controls_Manager::POPOVER_TOGGLE,
				'return_value' => 'yes',
				'description'  => esc_html__( 'Leans with the scroll — the faster the scroll, the stronger — and settles when it stops.', 'pixline-for-elementor' ),
			)
		);

		$element->start_popover();

		$element->add_control(
			'pixline_velocity_skew_max',
			array(
				'label'     => esc_html__( 'Max Skew (°)', 'pixline-for-elementor' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 8,
				'min'       => 1,
				'max'       => 30,
				'condition' => array( 'pixline_velocity_skew' => 'yes' ),
			)
		);

		$element->end_popover();
	}

	/**
	 * This tab's attributes for the element about to render, name => value.
	 *
	 * A layer the conflict rule switched off (`off`) writes nothing:
	 * Velocity Skew when another layer holds the skew, Sticky when an
	 * extension's own pin takes the element.
	 *
	 * @param \Elementor\Element_Base $element   The element.
	 * @param array<string, mixed>    $settings  Display settings.
	 * @param array<string, mixed>    $resolved  Conflicts::resolve() for this element.
	 * @param string                  $media     Device gate ("Turn off on mobile"), or ''.
	 * @param bool                    $container Whether the element is a Container.
	 * @return array<string, string>
	 */
	public function apply( $element, array $settings, array $resolved, string $media, bool $container ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- The signature Module calls; Pixline has no Container-only scroll effects.
		$attrs = array();
		$off   = (array) ( $resolved['off'] ?? array() );

		$scroll_fx = ScrollEffects::value( $settings, $resolved );

		if ( '' !== $scroll_fx ) {
			$attrs['data-pixline-scroll'] = Dsl::with_media( $scroll_fx, $media );
		}

		if ( 'yes' === ( $settings['pixline_sticky'] ?? '' ) && empty( $off['sticky'] ) ) {
			$attrs['data-pixline-sticky'] = Dsl::with_media( $this->sticky_value( $settings ), $media );
		}

		if ( 'yes' === ( $settings['pixline_velocity_skew'] ?? '' ) && empty( $off['velocity_skew'] ) ) {
			$max = is_numeric( $settings['pixline_velocity_skew_max'] ?? null ) ? (float) $settings['pixline_velocity_skew_max'] : 8;

			$value = 'max: ' . Vocabulary::number( max( 1, min( 30, $max ) ) ) . ';';

			$attrs['data-pixline-velocity-skew'] = Dsl::with_media( $value, $media );
		}

		return $attrs;
	}

	/**
	 * Build the `data-pixline-sticky` value — see engine/sticky.js for how each
	 * key maps to the motion kit's scene.
	 *
	 * @param array<string, mixed> $settings Display settings.
	 */
	private function sticky_value( array $settings ): string {
		$parts = array();

		$offset = (int) ( $settings['pixline_sticky_offset'] ?? 0 );

		if ( $offset > 0 ) {
			$parts[] = 'offset: ' . $offset;
		}

		$offset_up = $settings['pixline_sticky_offset_up'] ?? '';

		if ( '' !== trim( (string) $offset_up ) && is_numeric( $offset_up ) ) {
			$parts[] = 'offsetUp: ' . (int) $offset_up;
		}

		if ( 'selector' === ( $settings['pixline_sticky_boundary'] ?? 'auto' ) ) {
			$boundary = trim( (string) ( $settings['pixline_sticky_boundary_selector'] ?? '' ) );

			if ( '' !== $boundary ) {
				$parts[] = "boundary: '" . Dsl::safe( $boundary ) . "'";

				if ( 'top' === ( $settings['pixline_sticky_boundary_end'] ?? 'bottom' ) ) {
					$parts[] = "boundaryEnd: 'top'";
				}
			}
		}

		$parts[] = 'pinSpacing: ' . ( 'yes' === ( $settings['pixline_sticky_pin_spacing'] ?? '' ) ? 'true' : 'false' );

		$z_index = trim( (string) ( $settings['pixline_sticky_zindex'] ?? '' ) );

		if ( '' !== $z_index && is_numeric( $z_index ) ) {
			$parts[] = 'zIndex: ' . (int) $z_index;
		}

		if ( 'yes' === ( $settings['pixline_sticky_markers'] ?? '' ) ) {
			$parts[] = 'markers: true';
		}

		return Dsl::join( $parts );
	}
}
