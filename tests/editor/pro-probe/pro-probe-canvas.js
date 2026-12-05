/**
 * Pixline Pro Probe — the canvas half: writes its attribute in the editor
 * canvas through `pixline.canvas.extend` only, the same value its PHP
 * writes on the page (pro-probe.php, `pixline_resolve`).
 *
 * Tests only (tests/editor/run.mjs); never shipped.
 */
window.pixline.canvas.extend( ( container, settings ) => (
	'yes' === settings.pixline_probe_on ? { 'data-pixline-probe': 'amount: ' + ( Math.trunc( parseFloat( settings.pixline_probe_amount ?? 5 ) ) || 0 ) + ';' } : {}
) );

window.pixlineProbeCanvas = true;
