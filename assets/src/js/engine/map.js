/**
 * The motion map: motion for elements whose markup Pixline cannot write.
 *
 * Elementor's V4 (atomic) elements — widgets and containers alike — render
 * from Twig templates and ignore attributes added at render time (checked on
 * Elementor 4.4.2: `Has_Element_Template` empties before_render() for the
 * containers; widgets never read the wrapper). Every one of them prints
 * `data-interaction-id`, though. So PHP prints their motion once, as
 *
 *   <script type="application/json" id="pixline-map">
 *     { "<interaction id>": { "data-pixline-motion": "…", "data-pixline-loop": "…" } }
 *   </script>
 *
 * and hydrateMap() writes those attributes onto every element with that id
 * before the engine runs — so every runtime reads one kind of input, whatever
 * printed it. Every match gets them: a reused component shares its id, and
 * should share its motion.
 *
 * Only `data-pixline-*` attributes are written; anything else in the map is
 * ignored. An attribute the element already has is kept.
 */

const MAP_ID = 'pixline-map';
const NAME = /^data-pixline-[a-z0-9-]+$/;

/**
 * Write the map's attributes onto their elements, once per map.
 *
 * @param {Document|Element} [root] Where to look for the elements.
 * @return {number} How many elements received motion.
 */
export function hydrateMap( root = document ) {
    const script = document.getElementById( MAP_ID );
    if ( ! script || script._pixlineHydrated ) return 0;

    let map;
    try {
        map = JSON.parse( script.textContent || '{}' );
    } catch {
        return 0;
    }
    if ( ! map || 'object' !== typeof map ) return 0;

    let count = 0;
    Object.entries( map ).forEach( ( [ id, attrs ] ) => {
        if ( ! attrs || 'object' !== typeof attrs ) return;
        root.querySelectorAll( `[data-interaction-id="${ CSS.escape( id ) }"]` ).forEach( ( el ) => {
            Object.entries( attrs ).forEach( ( [ name, value ] ) => {
                if ( NAME.test( name ) && ! el.hasAttribute( name ) ) el.setAttribute( name, String( value ) );
            } );
            count++;
        } );
    } );

    script._pixlineHydrated = true;
    return count;
}
