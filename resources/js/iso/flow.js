// Animación de flujo: los GUIONES de cada conexión "corren" a lo largo de la línea
// (estilo isoflow). Apagado por defecto; se enciende con el botón "Flujo" (global) o
// al seleccionar un elemento/enlace (resaltado de un subconjunto).
const SPEED = 1.6; // desplazamiento del patrón por segundo (unidades de mundo)

/**
 * @param {Array<{line:object, material:object, edgeIndex:number}>} lines
 */
export function createFlow(lines) {
    lines = lines || [];
    let enabled = false;      // botón "Flujo" (global)
    let highlight = null;     // Set<edgeIndex> | null (resaltado por selección)

    function isActive(edgeIndex) {
        return highlight ? highlight.has(edgeIndex) : enabled;
    }

    // Enciende/apaga los guiones de cada línea según el estado actual
    function apply() {
        lines.forEach((l) => {
            const on = isActive(l.edgeIndex);
            if (l.material.dashed !== on) { l.material.dashed = on; l.material.needsUpdate = true; }
            if (!on) l.material.dashOffset = 0;
        });
    }

    function update(dt) {
        lines.forEach((l) => {
            if (l.material.dashed) l.material.dashOffset -= SPEED * dt; // corre hacia el destino
        });
    }

    function setEnabled(on) { enabled = !!on; apply(); }
    function isEnabled() { return enabled; }
    function setHighlight(set) { highlight = (set && set.size) ? set : null; apply(); }

    return { update, setEnabled, isEnabled, setHighlight };
}
