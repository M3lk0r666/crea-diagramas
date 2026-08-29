// network-editor/guides.js
// ─────────────────────────────────────────────────────────────────────────────
// Guías de alineación inteligentes + snap (F-CANVAS / #14), estilo draw.io.
// Al mover un objeto, si alguno de sus bordes o su centro coincide (dentro de un
// umbral) con los de OTRO objeto, se ajusta la posición (snap) y se dibujan líneas
// guía H/V. Todo modular: nada nuevo en el Blade.
//
// Dibujo sin ensuciar el modelo: se pinta en `canvas.contextTop` (el canvas
// superior) en el ciclo de render (before:render limpia, after:render dibuja) y se
// borra al soltar. Así las guías NO son objetos → no entran a guardar/seleccionar/
// exportar ni disparan historial.
//
// Coordenadas: se calcula en coords de ESCENA (getBoundingRect absoluto) y se dibuja
// aplicando el viewportTransform al contexto → correcto con zoom y paneo.
// ─────────────────────────────────────────────────────────────────────────────

const COLOR = '#EC4899';       // rosa (buen contraste en los 3 temas)
const THRESHOLD = 6;           // px de pantalla para enganchar
const LS_KEY = 'editor-guides';

export function createGuides(NE) {
    const canvas = () => NE.state && NE.state.canvas;
    const call = (name, ...a) => { const f = window[name]; if (typeof f === 'function') return f(...a); };

    let enabled = true;
    try { const v = localStorage.getItem(LS_KEY); if (v === '0') enabled = false; } catch (e) {}
    const persist = () => { try { localStorage.setItem(LS_KEY, enabled ? '1' : '0'); } catch (e) {} };

    let segs = []; // segmentos guía a dibujar (coords de escena): {x1,y1,x2,y2}

    const isHelper = (o) => !o || o.isHandle || o.isPortHandle || o.isPort || o.isPage ||
        o.isAnchorLine || o.isGuide || o.elementType === 'badge';

    function candidates(moving) {
        const c = canvas(); if (!c) return [];
        return c.getObjects().filter((o) => o !== moving && o.visible !== false && !isHelper(o) && !o.isEdge);
    }
    // Bordes y centro de una caja: x=[izq, centro, der], y=[arriba, medio, abajo].
    const refs = (b) => ({ x: [b.left, b.left + b.width / 2, b.left + b.width],
                           y: [b.top, b.top + b.height / 2, b.top + b.height] });

    function onMoving(opt) {
        const t = opt && opt.target; if (!t || !enabled) return;
        const c = canvas(); if (!c) return;
        const thr = THRESHOLD / (c.getZoom() || 1);
        const mb = t.getBoundingRect(true, true);
        const mr = refs(mb);
        let bestX = null, bestY = null;

        candidates(t).forEach((o) => {
            const cb = o.getBoundingRect(true, true), cr = refs(cb);
            mr.x.forEach((mx) => cr.x.forEach((cx) => {
                const d = cx - mx;
                if (Math.abs(d) <= thr && (!bestX || Math.abs(d) < Math.abs(bestX.d)))
                    bestX = { d, x: cx, oTop: cb.top, oBot: cb.top + cb.height };
            }));
            mr.y.forEach((my) => cr.y.forEach((cy) => {
                const d = cy - my;
                if (Math.abs(d) <= thr && (!bestY || Math.abs(d) < Math.abs(bestY.d)))
                    bestY = { d, y: cy, oLeft: cb.left, oRight: cb.left + cb.width };
            }));
        });

        let moved = false;
        if (bestX) { t.left += bestX.d; moved = true; }
        if (bestY) { t.top += bestY.d; moved = true; }
        if (moved) t.setCoords();

        segs = [];
        const nb = t.getBoundingRect(true, true);
        if (bestX) segs.push({ x1: bestX.x, y1: Math.min(nb.top, bestX.oTop), x2: bestX.x, y2: Math.max(nb.top + nb.height, bestX.oBot) });
        if (bestY) segs.push({ x1: Math.min(nb.left, bestY.oLeft), y1: bestY.y, x2: Math.max(nb.left + nb.width, bestY.oRight), y2: bestY.y });

        if (moved && t.connId) call('updateEdgesForNode', t); // los enlaces siguen al snap
        c.requestRenderAll();
    }

    function draw() {
        const c = canvas(); if (!c || !segs.length) return;
        const ctx = c.contextTop, vpt = c.viewportTransform, z = c.getZoom() || 1;
        ctx.save();
        ctx.transform(vpt[0], vpt[1], vpt[2], vpt[3], vpt[4], vpt[5]);
        ctx.lineWidth = 1 / z;
        ctx.strokeStyle = COLOR;
        ctx.setLineDash([5 / z, 4 / z]);
        segs.forEach((s) => { ctx.beginPath(); ctx.moveTo(s.x1, s.y1); ctx.lineTo(s.x2, s.y2); ctx.stroke(); });
        ctx.restore();
    }
    function clearGuides() {
        segs = [];
        const c = canvas(); if (c) { c.clearContext(c.contextTop); c.requestRenderAll(); }
    }

    const c = canvas();
    if (c) {
        c.on('object:moving', onMoving);
        c.on('before:render', () => { const cc = canvas(); if (cc && segs.length) cc.clearContext(cc.contextTop); });
        c.on('after:render', draw);
        c.on('mouse:up', clearGuides);
        c.on('object:modified', clearGuides);
    }

    NE.guides = {
        isEnabled: () => enabled,
        setEnabled: (on) => { enabled = !!on; persist(); if (!enabled) clearGuides(); },
    };

    // Toggle en el menú Vista (Guías).
    if (NE.commands && NE.commands.register) {
        NE.commands.register('guides', { label: 'Guías', checked: () => enabled, run: () => NE.guides.setEnabled(!enabled) });
    }
    return NE.guides;
}
