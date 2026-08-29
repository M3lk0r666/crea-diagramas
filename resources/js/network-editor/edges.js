// network-editor/edges.js
// ─────────────────────────────────────────────────────────────────────────────
// Propiedades de LÍNEA (F-DER4 / #12): grosor + estilo de esquina (recto /
// redondeado / curvo), de forma modular. El monolito sigue dueño del modelo del
// enlace (fabric.Polyline con anclas + bends lógicos); aquí sólo:
//   • transformamos los puntos MOSTRADOS (shapePoints) sin tocar el modelo lógico
//     → los tiradores azules, los bends y las etiquetas siguen operando sobre la
//     ruta recta; sólo cambia el dibujo (redondeado/curvo).
//   • guardamos el grosor y el modo en edgeMeta (width/curve) → persiste con el
//     spread de edgeMeta en buildSaveJson; el Blade lo restaura.
//
// El Blade delega el dibujo en NE.edges.shapePoints(line, pts) dentro de
// updateEdgeGeom, y applyEdgeStyle respeta edgeMeta.width. Todo el cálculo de la
// curva vive aquí.
// ─────────────────────────────────────────────────────────────────────────────

const ROUND_R = 16;   // radio del fileteado de esquina (redondeado)
const ROUND_STEPS = 6;
const CURVE_STEPS = 12;

// Filetea cada vértice interior con una bézier cuadrática (esquinas redondeadas).
function roundCorners(pts, r, steps) {
    if (!pts || pts.length < 3) return pts;
    const out = [pts[0]];
    for (let i = 1; i < pts.length - 1; i++) {
        const a = pts[i - 1], v = pts[i], b = pts[i + 1];
        const la = Math.hypot(v.x - a.x, v.y - a.y) || 1;
        const lb = Math.hypot(b.x - v.x, b.y - v.y) || 1;
        const ra = Math.min(r, la / 2), rb = Math.min(r, lb / 2);
        const p1 = { x: v.x + (a.x - v.x) / la * ra, y: v.y + (a.y - v.y) / la * ra };
        const p2 = { x: v.x + (b.x - v.x) / lb * rb, y: v.y + (b.y - v.y) / lb * rb };
        out.push(p1);
        for (let s = 1; s < steps; s++) {
            const t = s / steps, u = 1 - t;
            out.push({ x: u * u * p1.x + 2 * u * t * v.x + t * t * p2.x,
                       y: u * u * p1.y + 2 * u * t * v.y + t * t * p2.y });
        }
        out.push(p2);
    }
    out.push(pts[pts.length - 1]);
    return out;
}

// Suaviza toda la polilínea con spline Catmull-Rom (curvo).
function smooth(pts, steps) {
    if (!pts || pts.length < 3) return pts;
    const out = [pts[0]];
    for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
        for (let s = 1; s <= steps; s++) {
            const t = s / steps, t2 = t * t, t3 = t2 * t;
            out.push({
                x: 0.5 * (2 * p1.x + (-p0.x + p2.x) * t + (2 * p0.x - 5 * p1.x + 4 * p2.x - p3.x) * t2 + (-p0.x + 3 * p1.x - 3 * p2.x + p3.x) * t3),
                y: 0.5 * (2 * p1.y + (-p0.y + p2.y) * t + (2 * p0.y - 5 * p1.y + 4 * p2.y - p3.y) * t2 + (-p0.y + 3 * p1.y - 3 * p2.y + p3.y) * t3),
            });
        }
    }
    return out;
}

export function createEdges(NE) {
    const canvas = () => NE.state && NE.state.canvas;
    const call = (name, ...a) => { const f = window[name]; if (typeof f === 'function') return f(...a); };

    // Llamado por el Blade en updateEdgeGeom: devuelve los puntos a DIBUJAR según el
    // modo de esquina del enlace (recto = tal cual; redondeado; curvo).
    function shapePoints(line, pts) {
        const mode = line && line.edgeMeta && line.edgeMeta.curve;
        if (!pts || pts.length < 3 || !mode || mode === 'straight') return pts;
        if (mode === 'rounded') return roundCorners(pts, ROUND_R, ROUND_STEPS);
        if (mode === 'curved') return smooth(pts, CURVE_STEPS);
        return pts;
    }

    function setWidth(line, w) {
        if (!line || !line.isEdge) return;
        w = Math.max(1, Math.min(12, w | 0));
        line.edgeMeta.width = w;
        call('applyEdgeStyle', line);       // respeta edgeMeta.width (Blade)
        const c = canvas(); if (c) c.requestRenderAll();
        call('pushHistory');
    }
    function setCurve(line, mode) {
        if (!line || !line.isEdge) return;
        line.edgeMeta.curve = mode || 'straight';
        call('updateEdgeGeom', line);       // re-dibuja con shapePoints
        const c = canvas(); if (c) c.requestRenderAll();
        call('pushHistory');
    }
    function getStyle(line) {
        const m = (line && line.edgeMeta) || {};
        return { width: m.width || (line && line.strokeWidth) || 2, curve: m.curve || 'straight' };
    }

    NE.edges = { shapePoints, setWidth, setCurve, getStyle };
    return NE.edges;
}
