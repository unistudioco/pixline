<?php
/**
 * Pixline in the Elementor editor: the Motion panel, and motion in the
 * canvas.
 *
 * @package Pixline
 */

declare( strict_types = 1 );

namespace Pixline\Elementor;

use Pixline\Admin\ProLink;
use Pixline\Spec;
use Pixline\Support\Assets;
use Pixline\Support\Easing;
use Pixline\Support\Json;
use Pixline\Support\Translations;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the Motion panel (the `editor` build entry, handle
 * `pixline-editor`) in the Elementor editor's window, and hands it the
 * tables PHP renders from: the effect library (Vocabulary::export()) and the
 * easings (Easing::CURVES). Printing them rather than restating them in
 * JavaScript means a preset can never look one way in the panel and another
 * on the page. The panel's bundle also carries the conflicts explainer
 * (assets/src/js/editor/conflicts.js), which reads the same tables.
 *
 * The canvas half: in Elementor's preview iframe, the frontend and the
 * `canvas` entry (handle `pixline-canvas`), which writes each element's
 * attributes from its settings and plays them while you edit — Elementor
 * draws the document being edited in JavaScript, so the render hook that
 * writes them on the page (Module::apply_attributes()) never runs there.
 * The canvas gets the same tables (canvas_config()).
 *
 * The panel's words are translated in JavaScript (wp.i18n, with
 * wp_set_script_translations() and Support\Translations), not printed here.
 *
 * Ported from ns-framework src/Modules/Elementor/Motion/
 * EditorAssets.php (@62ac893): the panel's part and print_preview_vocabulary().
 * The Timeline dock (its own task), Scroll Keyframes' recipes, clips,
 * keyframes and the keyframe route are not in it (Pixline Pro's). The
 * conflicts explainer's words are translated in JavaScript, not printed.
 */
final class EditorAssets {

	/**
	 * The panel's script and style handle.
	 */
	public const HANDLE = 'pixline-editor';

	/**
	 * The canvas script's handle.
	 */
	public const CANVAS = 'pixline-canvas';

	/**
	 * Whether the handle is registered.
	 *
	 * @var bool
	 */
	private static bool $registered = false;

	/**
	 * Hook the editor.
	 *
	 * The style has its own hook: Elementor prints the editor's styles before
	 * `after_enqueue_scripts` fires, so a style enqueued there never reaches
	 * the page.
	 */
	public static function register(): void {
		add_action( 'elementor/editor/after_enqueue_styles', array( self::class, 'enqueue_styles' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( self::class, 'enqueue_scripts' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( self::class, 'enqueue_canvas' ) );
		Translations::register();
	}

	/**
	 * Register the `editor` build entry once: after Elementor's editor script,
	 * with WordPress's i18n for its words.
	 */
	private static function register_handle(): void {
		if ( self::$registered ) {
			return;
		}
		self::$registered = true;

		Assets::register( 'editor', array( 'elementor-editor', 'wp-i18n' ) );
	}

	/**
	 * The panel's stylesheet.
	 */
	public static function enqueue_styles(): void {
		self::register_handle();
		wp_enqueue_style( self::HANDLE );
	}

	/**
	 * The panel's script, its config and its translations.
	 */
	public static function enqueue_scripts(): void {
		self::register_handle();

		wp_enqueue_script( self::HANDLE );
		wp_set_script_translations( self::HANDLE, 'pixline-for-elementor', PIXLINE_PATH . 'languages' );
		wp_add_inline_script(
			self::HANDLE,
			'window.pixline=Object.assign(window.pixline||{},{config:' . Json::object_for_script( self::config() ) . '});',
			'before'
		);
	}

	/**
	 * In the editor canvas (Elementor's preview, `wp_enqueue_scripts`): the
	 * frontend — the kit, the engine, and Pixline Pro's runtime with it
	 * (`pixline_enqueue_frontend`) — and the canvas script after it.
	 *
	 * The frontend is otherwise enqueued only when PHP renders an element
	 * with motion, which never happens for the document being edited.
	 */
	public static function enqueue_canvas(): void {
		Module::enqueue_frontend();

		Assets::register( 'canvas', array( Assets::FRONTEND ) );
		wp_enqueue_script( self::CANVAS );

		wp_add_inline_script(
			self::CANVAS,
			'window.pixline=window.pixline||{};window.pixline.config=Object.assign(window.pixline.config||{},{canvas:' . Json::object_for_script( self::canvas_config() ) . '});',
			'before'
		);
	}

	/**
	 * What the canvas writes attributes from: `pixline.config.canvas`.
	 *
	 * @return array<string, mixed>
	 */
	public static function canvas_config(): array {
		return array(
			// The effect library, interactions, loops and easings PHP renders from.
			'vocab'       => Vocabulary::export(),
			// The gate "Turn off on mobile" writes (Module::media_query()).
			'mobileQuery' => Module::mobile_query(),
		);
	}

	/**
	 * The editor config: `window.pixline.config` in the editor's window.
	 *
	 * @return array<string, mixed>
	 */
	public static function config(): array {
		$config = array(
			'version' => PIXLINE_VERSION,
			// The effect library, for the Preset list's tiles.
			'vocab'   => Vocabulary::export(),
			// The easings as CSS, for the easing view's picture: the table the frontend plays.
			'easings' => Easing::CURVES,
			// The Motion Spec's table and vocabulary: pixline.spec (assets/src/js/spec/).
			'spec'    => Spec::describe(),
			// Pixline Pro, shown sparingly inside the panel (D-42, D-52): the
			// address is the one the settings screen uses (ProLink::url(), empty
			// when it is hidden), the teasers are listed below.
			'pro'     => array(
				'url'     => ProLink::url(),
				'teasers' => self::pro_teasers(),
			),
		);

		/**
		 * Data for the Motion panel: `window.pixline.config` in the editor.
		 *
		 * Pixline Pro adds what its panel parts need here, and empties
		 * `pro.teasers` (the dimmed "Pro" entries of the Add list) while it is
		 * active.
		 *
		 * @param array<string, mixed> $config The config.
		 */
		return self::array_or( apply_filters( 'pixline_editor_config', $config ), $config );
	}

	/**
	 * The Pro features the panel shows, dimmed with the Pro crown (D-42, D-52, D-59),
	 * and the single place that lists them.
	 *
	 * Each is { id, label, icon, group, summary, soon? }: `group` is the Add list
	 * category it sits in (`appear`, `sequence`, `interaction`, `scroll`, or ''
	 * for the top of the list); `icon` names one of the panel's own icons;
	 * `summary` is the one line shown when the entry is pressed. `soon` marks a
	 * feature that is not in Pixline Pro yet: its row says "Soon" where the
	 * others show the crown, and its line is in the future tense, so nothing
	 * reads as available that is not. No entry uses it today: the AI teaser was
	 * taken out before 1.0 so free users are not promised a feature that does
	 * not exist yet. Nothing here is a control: pressed, an
	 * entry shows its line and a link, never a popup, never on its own.
	 *
	 * When Pixline Pro registers an effect kind with the same id as an entry
	 * (`pixline.panel.registerEffectKind`), the real one replaces the entry;
	 * with Pro active the whole list is empty (`pixline_editor_config`).
	 *
	 * @return array<int, array<string, string|bool>>
	 */
	private static function pro_teasers(): array {
		return array(
			array(
				'id'      => 'custom',
				'label'   => __( 'Custom', 'pixline-for-elementor' ),
				'icon'    => 'faders-horizontal',
				'group'   => 'appear',
				'summary' => __( 'Customize an effect: tune where it comes from — distance, scale, rotation, blur and clip — beyond the presets.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'leave',
				'label'   => __( 'Leave', 'pixline-for-elementor' ),
				'icon'    => 'arrow-fat-lines-down',
				'group'   => 'appear',
				'summary' => __( 'Animation Out: play an effect as the element leaves, with its own duration, delay and easing.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'motionpath',
				'label'   => __( 'Motion Path', 'pixline-for-elementor' ),
				'icon'    => 'motion-path',
				'group'   => 'appear',
				'summary' => __( 'Send an element along a path, in step with the timeline or the scroll.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'morph',
				'label'   => __( 'Morph', 'pixline-for-elementor' ),
				'icon'    => 'bounding-box',
				'group'   => 'appear',
				'summary' => __( 'Morph one shape into another, point by point.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'keyframes',
				'label'   => __( 'Keyframes', 'pixline-for-elementor' ),
				'icon'    => 'diamonds-four',
				'group'   => 'sequence',
				'summary' => __( 'Move an element through keyframes on the Timeline, with a track per property and curves you draw.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'cursor',
				'label'   => __( 'Cursor Effects', 'pixline-for-elementor' ),
				'icon'    => 'cursor-click',
				'group'   => 'interaction',
				'summary' => __( 'Change the cursor over this element, or show a label or media preview that follows it.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'scrollkeys',
				'label'   => __( 'Scroll Keyframes', 'pixline-for-elementor' ),
				'icon'    => 'arrows-out-line-vertical',
				'group'   => 'scroll',
				'summary' => __( 'Animate any property across the scroll with keyframes and curves, scrubbed by the scrollbar.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'scrolldraw',
				'label'   => __( 'Scroll Draw', 'pixline-for-elementor' ),
				'icon'    => 'escalator-down',
				'group'   => 'scroll',
				'summary' => __( 'Draw an SVG outline as the page scrolls, stroke by stroke.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'scrollpin',
				'label'   => __( 'Scroll Pin', 'pixline-for-elementor' ),
				'icon'    => 'map-pin-simple-line',
				'group'   => 'scroll',
				'summary' => __( 'Pin an element while the page scrolls and play scenes over the pinned stretch.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'hscroll',
				'label'   => __( 'Horizontal Track', 'pixline-for-elementor' ),
				'icon'    => 'horizontal-track',
				'group'   => 'scroll',
				'summary' => __( 'Pin a container and slide its row sideways while the page scrolls down.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'textscroll',
				'label'   => __( 'Text on Scroll', 'pixline-for-elementor' ),
				'icon'    => 'scroll-text',
				'group'   => 'scroll',
				'summary' => __( 'Each word of a heading or paragraph reaches its colour as you scroll past it.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'distort',
				'label'   => __( 'Image Distortion', 'pixline-for-elementor' ),
				'icon'    => 'panorama',
				'group'   => 'scroll',
				'summary' => __( 'Distort an image with the speed of the scroll, and let it settle when the page stops.', 'pixline-for-elementor' ),
			),
			array(
				'id'      => 'pagebg',
				'label'   => __( 'Page Background', 'pixline-for-elementor' ),
				'icon'    => 'paint-bucket',
				'group'   => 'scroll',
				'summary' => __( 'Fade the page background to a colour while this container fills the screen, and back as it leaves.', 'pixline-for-elementor' ),
			),
		);
	}

	/**
	 * What a filter returned, when it is an array; else the value before it.
	 *
	 * @param mixed                $filtered What the filter returned.
	 * @param array<string, mixed> $fallback The value before the filter.
	 * @return array<string, mixed>
	 */
	private static function array_or( mixed $filtered, array $fallback ): array {
		return is_array( $filtered ) ? $filtered : $fallback;
	}
}
