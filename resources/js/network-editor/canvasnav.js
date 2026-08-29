// network-editor/canvasnav.js
// ─────────────────────────────────────────────────────────────────────────────
// Interacción con el lienzo (F-SEL, modular):
//   #18  Fallback de selección: si al hacer CLIC (sin arrastrar) en modo selección
//        Fabric no seleccionó nada pero el puntero está dentro del área de un
//        elemento, lo selecciona (hit-test con bounding-rect fresco). Evita el
//        "hay que clicar varias veces". Actúa en mouse:up para NO pelear con el
//        rubber-band.
//   #13  Pan con clic DERECHO arrastrando (como Espacio+arrastre). Si sólo se hace
//        clic derecho sin mover, se deja pasar el menú contextual del monolito.
// ─────────────────────────────────────────────────────────────────────────────

export function initCanvasNav(NE) {
    const canvas = NE && NE.state && NE.state.canvas;
    if (!canvas) return;
    const elUpper = canvas.upperCanvasEl;

    // ── #18 Fallback de selección ────────────────────────────────────────────
    const isSelectableEl = (o) => o && o.evented !== false && o.selectable !== false &&
        !o.isHandle && !o.isPortHandle && !o.isPort && !o.isPage && !o.isAnchorLine && o.elementType !== 'badge';

    function topmostAt(p) {
        const objs = canvas.getObjects();
        for (let i = objs.length - 1; i >= 0; i--) { // de arriba (topmost) hacia abajo
            const o = objs[i];
            if (!isSelectableEl(o)) continue;
            o.setCoords();
            const r = o.getBoundingRect(true, true); // absoluto (coords de escena), recalculado
            if (p.x >= r.left && p.x <= r.left + r.width && p.y >= r.top && p.y <= r.top + r.height) return o;
        }
        return null;
    }
    NE.pickAt = (p) => topmostAt(p); // hit-test compartido (lo usa el menú contextual)

    let downP = null;
    canvas.on('mouse:down', (opt) => {
        downP = (opt.e && opt.e.button === 0) ? { x: opt.e.clientX, y: opt.e.clientY } : null;
    });
    canvas.on('mouse:up', (opt) => {
        const d = downP; downP = null;
        if (!d || !opt.e || opt.e.button !== 0) return;
        if (Math.hypot(opt.e.clientX - d.x, opt.e.clientY - d.y) > 4) return; // fue arrastre, no clic
        if (canvas.selection !== true) return;   // sólo en modo selección
        if (opt.target || canvas.getActiveObject()) return; // Fabric ya resolvió la selección
        const hit = topmostAt(canvas.getPointer(opt.e));
        if (hit) { canvas.setActiveObject(hit); canvas.requestRenderAll(); }
    });

    // ── #13 Pan con clic derecho ─────────────────────────────────────────────
    let rDown = false, rMoved = false, lastX = 0, lastY = 0;

    elUpper.addEventListener('mousedown', (e) => {
        if (e.button !== 2) return;
        rDown = true; rMoved = false; lastX = e.clientX; lastY = e.clientY;
    });
    window.addEventListener('mousemove', (e) => {
        if (!rDown) return;
        const dx = e.clientX - lastX, dy = e.clientY - lastY;
        if (!rMoved && Math.hypot(e.clientX - lastX, e.clientY - lastY) < 4) return; // umbral para distinguir clic de arrastre
        rMoved = true;
        const vpt = canvas.viewportTransform;
        vpt[4] += dx; vpt[5] += dy;
        lastX = e.clientX; lastY = e.clientY;
        canvas.requestRenderAll();
        elUpper.style.cursor = 'grabbing';
    });
    window.addEventListener('mouseup', (e) => {
        if (e.button !== 2 || !rDown) return;
        rDown = false;
        elUpper.style.cursor = '';
    });
    // Si hubo pan con el derecho, suprime el menú contextual. Va en DOCUMENT y en fase
    // de CAPTURA: así corre ANTES que el handler del monolito (que está en el mismo
    // canvas, donde el orden sería por registro), y detiene la propagación al canvas.
    // Si NO hubo pan, no hace nada → el menú contextual del monolito funciona igual.
    document.addEventListener('contextmenu', (e) => {
        if (rMoved) { e.preventDefault(); e.stopPropagation(); rMoved = false; }
    }, true);
}
