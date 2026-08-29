// network-editor/hoverports.js
// ─────────────────────────────────────────────────────────────────────────────
// Afordancia de conexión al pasar el mouse (F-PORTS2d / #8), estilo draw.io.
// Al pasar el cursor sobre un elemento conectable (nodo SVG, entidad o device) se
// dibujan sus puntos de conexión como X VERDES TENUES; al acercarse a uno, esa X se
// resalta y el cursor cambia a un "círculo verde de conectar". Es sólo una guía
// visual: no agrega objetos, no persiste, no interfiere con el guardado.
//
// Se pinta en `canvas.contextTop` (before:render limpia, after:render dibuja),
// aplicando el viewportTransform → correcto con zoom/paneo. Mismo patrón que guides.js;
// no hay conflicto porque hover actúa al pasar el mouse y guides al arrastrar.
// ─────────────────────────────────────────────────────────────────────────────

const GREEN = '#16A34A';

export function createHoverPorts(NE) {
    const fabric = window.fabric;
    const canvas = () => NE.state && NE.state.canvas;
    if (!fabric) return;

    const connectable = (o) => !!(o && (o.nodeType === 'switch' || o.elementType === 'entity' || o.elementType === 'device'));

    // Cursor "conectar" (círculo verde), como data-URI SVG.
    const CURSOR = 'url("data:image/svg+xml,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"><circle cx="9" cy="9" r="6" fill="rgba(22,163,74,0.25)" stroke="#16A34A" stroke-width="2"/></svg>'
    ) + '") 9 9, crosshair';

    let pts = [], nearest = -1;
    // Toggle "Puntos de conexión" (menú Vista); recordado por navegador.
    let enabled = true;
    try { enabled = localStorage.getItem('ne-hoverports') !== '0'; } catch (e) {}

    // Posición ABSOLUTA de cada puerto: se usa el aro-puerto real (dotWorldPos, su
    // matriz incluye el transform del grupo) para que coincida exacto — en devices el
    // centro del grupo queda más abajo (por la etiqueta), así que transformar lx,ly por
    // la matriz del grupo desalinea; el dot sí da la posición correcta.
    function elemPorts(o) {
        const arr = o._portPos || [], m = o.calcTransformMatrix(), out = [];
        for (let i = 0; i < arr.length; i++) {
            const w = (window.dotWorldPos && window.dotWorldPos(o, i)) || fabric.util.transformPoint({ x: arr[i].lx, y: arr[i].ly }, m);
            out.push(w);
        }
        return out;
    }
    // Limpia el overlay al dejar de mostrar (si no, la última X queda "fantasma" porque
    // before:render ya no limpia cuando pts está vacío).
    function reset() {
        if (!pts.length) return;
        pts = []; nearest = -1;
        const c = canvas(); if (c) { c.clearContext(c.contextTop); c.requestRenderAll(); }
    }

    const c = canvas();
    if (!c) return;

    c.on('mouse:move', (opt) => {
        if (!enabled) { reset(); return; } // desactivado desde Vista → Puntos de conexión
        if (opt.e && opt.e.buttons) { reset(); return; } // arrastrando/paneando: sin hover
        const t = c.findTarget(opt.e) || (NE.pickAt && NE.pickAt(c.getPointer(opt.e)));
        if (!connectable(t)) { reset(); return; }
        pts = elemPorts(t);
        if (!pts.length) { nearest = -1; c.requestRenderAll(); return; }
        const ptr = c.getPointer(opt.e), z = c.getZoom() || 1;
        let bd = 12 / z; nearest = -1;
        pts.forEach((p, i) => { const d = Math.hypot(p.x - ptr.x, p.y - ptr.y); if (d <= bd) { bd = d; nearest = i; } });
        if (nearest >= 0) c.upperCanvasEl.style.cursor = CURSOR; // sólo forzamos el cursor cerca de un punto
        c.requestRenderAll();
    });
    if (c.upperCanvasEl) c.upperCanvasEl.addEventListener('mouseleave', reset);

    c.on('before:render', () => { const cc = canvas(); if (cc && pts.length) cc.clearContext(cc.contextTop); });
    c.on('after:render', () => {
        const cc = canvas(); if (!cc || !pts.length) return;
        const ctx = cc.contextTop, vpt = cc.viewportTransform, z = cc.getZoom() || 1;
        ctx.save();
        ctx.transform(vpt[0], vpt[1], vpt[2], vpt[3], vpt[4], vpt[5]);
        ctx.lineCap = 'round';
        const s = 4 / z;
        pts.forEach((p, i) => {
            const near = i === nearest;
            ctx.strokeStyle = near ? GREEN : 'rgba(22,163,74,0.5)';
            ctx.lineWidth = (near ? 2.2 : 1.4) / z;
            ctx.beginPath();
            ctx.moveTo(p.x - s, p.y - s); ctx.lineTo(p.x + s, p.y + s);
            ctx.moveTo(p.x - s, p.y + s); ctx.lineTo(p.x + s, p.y - s);
            ctx.stroke();
            if (near) {
                ctx.beginPath(); ctx.arc(p.x, p.y, 8 / z, 0, 2 * Math.PI);
                ctx.fillStyle = 'rgba(22,163,74,0.18)'; ctx.fill();
                ctx.lineWidth = 2 / z; ctx.strokeStyle = GREEN; ctx.stroke();
            }
        });
        ctx.restore();
    });

    function setEnabled(on) {
        enabled = !!on;
        try { localStorage.setItem('ne-hoverports', on ? '1' : '0'); } catch (e) {}
        if (!enabled) reset();
    }

    NE.hoverPorts = { reset, isEnabled: () => enabled, setEnabled };

    // Toggle en el menú Vista (Puntos de conexión).
    if (NE.commands && NE.commands.register) {
        NE.commands.register('connPoints', { label: 'Puntos de conexión', checked: () => enabled, run: () => setEnabled(!enabled) });
    }
    return NE.hoverPorts;
}
