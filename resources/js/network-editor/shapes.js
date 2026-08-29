// network-editor/shapes.js
// ─────────────────────────────────────────────────────────────────────────────
// Motor de "Shapes" (Fase A). Un Shape es un equipo GENÉRICO definido por
// plantilla (sin marcas): un cuerpo redimensionable con un "look" DECORATIVO de
// N puertos (filas de rectangulitos, puro dibujo) y una etiqueta.
//
// Enfoque draw.io (ver docs/PLAN-SHAPES-MODULAR.md §2b): los N puertos NO son
// anclas. Las conexiones se crean BAJO DEMANDA (Fase D) con snap a puntos
// autogenerados sobre la fila; sólo se guardan las anclas usadas. Aquí sólo
// dibujamos el cuerpo y dejamos el dato (`connectionPoints`, `allowFloating`).
//
// Persistencia: instancias en `canvas_json.devices[]` (los `nodes` SVG no se
// tocan → retrocompatible). El monolito serializa/deserializa (ver Blade).
//
// Usa Fabric global (window.fabric), igual que el monolito.
// ─────────────────────────────────────────────────────────────────────────────

/** @typedef {{portRows:number, portCount:number}} Decor */

// ── Biblioteca de plantillas (genéricas, sin marcas) ─────────────────────────
// A1: estas 7 son la SEMILLA por defecto. El registro vivo `TEMPLATES` se hidrata
// desde datos del servidor (config/shapes.php → NE.boot.shapeTemplates). Si el
// servidor no envía nada, se usan éstas → retrocompatible.
const SEED_TEMPLATES = {
    'switch-24': {
        id: 'switch-24',
        label: 'Switch 24 puertos',
        shortLabel: 'Switch 24',            // nombre por defecto al insertar (Fase C)
        aspect: 'variable',                 // se escala manteniendo proporción (Fase B)
        body: { w: 300, h: 74, fill: '#1f2937', stroke: '#0b1220', radius: 8 },
        accent: '#14b8a6',                  // franja superior (teal) para distinguirlo
        decor: { portRows: 2, portCount: 24, portsAsDrawing: true },
        port: { fill: '#0b1a2b', stroke: '#38bdf8', radius: 2 },
        labelStyle: { fill: '#0f172a' },    // estilo del texto (nombre); NO reusar la clave `label`
        connectionPoints: [],               // vacío = se autogeneran sobre la fila (Fase D)
        allowFloating: true,
    },
    'switch-48': {
        id: 'switch-48',
        label: 'Switch 48 puertos',
        shortLabel: 'Switch 48',
        aspect: 'variable',
        body: { w: 460, h: 74, fill: '#111827', stroke: '#0b1220', radius: 8 },
        accent: '#6366f1',                  // franja superior (indigo) para distinguirlo
        decor: { portRows: 2, portCount: 48, portsAsDrawing: true },
        port: { fill: '#0b1a2b', stroke: '#818cf8', radius: 2 },
        labelStyle: { fill: '#0f172a' },
        connectionPoints: [],
        allowFloating: true,
    },
    'router': {
        id: 'router',
        label: 'Router',
        shortLabel: 'Router',
        aspect: 'variable',
        body: { w: 220, h: 62, fill: '#0f3d2e', stroke: '#0b1220', radius: 8 },
        accent: '#22c55e',                  // verde
        decor: { portRows: 1, portCount: 4 }, // Gi0/0..0/3
        port: { fill: '#0b2a1e', stroke: '#22c55e', radius: 2 },
        labelStyle: { fill: '#0f172a' },
        connectionPoints: [],
        allowFloating: true,
    },
    'firewall': {
        id: 'firewall',
        label: 'Firewall',
        shortLabel: 'Firewall',
        aspect: 'variable',
        body: { w: 250, h: 62, fill: '#3b0d0d', stroke: '#1f0808', radius: 8 },
        accent: '#ef4444',                  // rojo (seguridad)
        decor: { portRows: 1, portCount: 6 }, // wan/lan0/lan1/dmz/mgmt/ha
        port: { fill: '#2a0b0b', stroke: '#f87171', radius: 2 },
        labelStyle: { fill: '#0f172a' },
        connectionPoints: [],
        allowFloating: true,
    },
    'patch-panel': {
        id: 'patch-panel',
        label: 'Patch panel 24',
        shortLabel: 'Patch 24',
        aspect: 'variable',
        body: { w: 470, h: 50, fill: '#334155', stroke: '#1e293b', radius: 5 },
        accent: '#94a3b8',                  // neutro (pasivo, sin inteligencia)
        decor: { portRows: 1, portCount: 24 },
        port: { fill: '#0f172a', stroke: '#cbd5e1', radius: 1.5 },
        labelStyle: { fill: '#0f172a' },
        connectionPoints: [],
        allowFloating: true,
    },
    'access-point': {
        id: 'access-point',
        label: 'Access Point',
        shortLabel: 'AP',
        aspect: 'variable',
        body: { w: 150, h: 58, fill: '#0e3a4a', stroke: '#0b1220', radius: 14 },
        accent: '#06b6d4',                  // cian (wireless)
        decor: { portRows: 1, portCount: 2 }, // eth0 / uplink
        port: { fill: '#0b2530', stroke: '#22d3ee', radius: 2 },
        labelStyle: { fill: '#0f172a' },
        connectionPoints: [],
        allowFloating: true,
    },
    'switch-stack': {
        id: 'switch-stack',
        label: 'Switch en stack (3)',
        shortLabel: 'Stack',
        aspect: 'variable',
        body: { w: 360, h: 120, fill: '#111827', stroke: '#0b1220', radius: 8 },
        accent: '#7c3aed',                  // morado (igual que el preset "stack")
        // 3 miembros apilados; cada uno con su fila de puertos (look de stack).
        decor: { members: 3, portsPerMember: 12, portRowsPerMember: 1, portRows: 1, portCount: 36 },
        port: { fill: '#160a2b', stroke: '#a78bfa', radius: 2 },
        labelStyle: { fill: '#0f172a' },
        connectionPoints: [],
        allowFloating: true,
    },
};

// Registro VIVO de plantillas. main.js lo importa POR REFERENCIA (NE.shapes.TEMPLATES),
// así que hydrateTemplates() lo limpia y rellena SIEMPRE sobre el mismo objeto.
export const TEMPLATES = {};

// Estructura mínima: una plantilla parcial (del servidor o del futuro constructor A2)
// se completa con estos valores para no romper el motor de dibujo.
const DEFAULT_TPL = {
    id: '', label: 'Shape', shortLabel: 'Shape', aspect: 'variable',
    body: { w: 240, h: 64, fill: '#1f2937', stroke: '#0b1220', radius: 8 },
    accent: '#14b8a6',
    decor: { portRows: 1, portCount: 4 },
    port: { fill: '#0b1a2b', stroke: '#38bdf8', radius: 2 },
    labelStyle: { fill: '#0f172a' },
    connectionPoints: [], allowFloating: true,
};

function normalizeTpl(t) {
    const b = DEFAULT_TPL;
    return {
        ...b, ...t,
        body: { ...b.body, ...(t.body || {}) },
        decor: { ...b.decor, ...(t.decor || {}) },
        port: { ...b.port, ...(t.port || {}) },
        labelStyle: { ...b.labelStyle, ...(t.labelStyle || {}) },
        connectionPoints: Array.isArray(t.connectionPoints) ? t.connectionPoints : [],
        allowFloating: t.allowFloating != null ? t.allowFloating : true,
    };
}

// Hidrata TEMPLATES desde datos del servidor (array u objeto keyed por id). Sin datos
// válidos → cae a la semilla. Idempotente (limpia y rellena el mismo objeto).
export function hydrateTemplates(src) {
    Object.keys(TEMPLATES).forEach((k) => delete TEMPLATES[k]);
    const list = Array.isArray(src) ? src : (src && typeof src === 'object' ? Object.values(src) : []);
    list.forEach((t) => { if (t && t.id) TEMPLATES[t.id] = normalizeTpl(t); });
    if (!Object.keys(TEMPLATES).length) {
        Object.keys(SEED_TEMPLATES).forEach((k) => { TEMPLATES[k] = SEED_TEMPLATES[k]; });
    }
    return TEMPLATES;
}

// Hidratación inicial: el Blade define window.SHAPE_TEMPLATES / NE.boot.shapeTemplates
// (script clásico y temprano) antes de que carguen los módulos diferidos.
hydrateTemplates(
    (typeof window !== 'undefined' && window.NE && window.NE.boot && window.NE.boot.shapeTemplates) ||
    (typeof window !== 'undefined' && window.SHAPE_TEMPLATES) || null
);

export function getTemplate(id) {
    return TEMPLATES[id] || TEMPLATES['switch-24'] || Object.values(TEMPLATES)[0] || SEED_TEMPLATES['switch-24'];
}

// ── A3-B: caché de imágenes para shapes con cuerpo de imagen (SVG/PNG de vendor) ──
// El pipeline de devices es SÍNCRONO; para no volverlo asíncrono en todos los llamadores,
// precargamos las imágenes en una caché de HTMLImageElement y las usamos directo. Si al
// crear un device la imagen aún no está lista, se dibuja un placeholder y se reemplaza al
// cargar (ver createDevice). `crossOrigin='anonymous'` permite exportar miniaturas sin
// "tainting" (las imágenes son del mismo origen: storage/app/public/media).
const _imgCache = {};
function imgEl(url) { const el = url ? _imgCache[url] : null; return (el && el.complete && el.naturalWidth) ? el : null; }
function imgReady(url) { return !!imgEl(url); }

export function preloadShapeImage(url) {
    return new Promise((resolve) => {
        if (!url) { resolve(null); return; }
        const c = _imgCache[url];
        if (c && c.complete && c.naturalWidth) { resolve(c); return; }
        if (c && !c.__failed) { c.addEventListener('load', () => resolve(c), { once: true }); c.addEventListener('error', () => resolve(null), { once: true }); return; }
        const im = new Image();
        _imgCache[url] = im;
        im.onload = () => resolve(im);
        im.onerror = () => { im.__failed = true; resolve(null); };
        try { im.crossOrigin = 'anonymous'; } catch (e) {}
        im.src = url;
    });
}

// Precarga todas las imágenes de las plantillas render:'image' actuales (arranque / al
// crear una nueva). Devuelve una promesa que resuelve cuando terminan (o fallan).
export function preloadAllShapeImages() {
    const urls = Object.values(TEMPLATES)
        .filter((t) => t && t.render === 'image' && t.image && t.image.url)
        .map((t) => t.image.url);
    return Promise.all(urls.map(preloadShapeImage));
}

// Arma los hijos de un shape con cuerpo de IMAGEN (A3-B): imagen escalada a w×h (los
// puntos de conexión son relativos a esa caja) + etiqueta/IP como en el procedural.
function buildImageChildren(tpl, w, h, inst) {
    const fabric = window.fabric;
    const children = [];
    const url = tpl.image && tpl.image.url;
    const el = imgEl(url);
    if (el) {
        const nW = el.naturalWidth || (tpl.image && tpl.image.naturalW) || w;
        const nH = el.naturalHeight || (tpl.image && tpl.image.naturalH) || h;
        children.push(new fabric.Image(el, {
            originX: 'center', originY: 'center', left: 0, top: 0,
            scaleX: w / nW, scaleY: h / nH, selectable: false, evented: false,
        }));
    } else {
        // Placeholder mientras carga (se reemplaza en createDevice al resolver la imagen).
        children.push(new fabric.Rect({
            originX: 'center', originY: 'center', left: 0, top: 0, width: w, height: h, rx: 6, ry: 6,
            fill: 'rgba(148,163,184,0.12)', stroke: '#94a3b8', strokeDashArray: [5, 4], strokeWidth: 1.2,
            selectable: false, evented: false,
        }));
    }
    const labelSize = Number(inst.labelSize) || 12;
    const ipSize = Number(inst.ipSize) || 9;
    const hasIp = !!(inst.ip && String(inst.ip).trim());
    children.push(new fabric.IText(String(inst.label || 'Nuevo shape'), {
        fontSize: labelSize, fontWeight: '600', fill: (tpl.labelStyle && tpl.labelStyle.fill) || '#0f172a',
        textAlign: 'center', originX: 'center', originY: 'top', left: 0, top: h / 2 + 8, editable: false,
    }));
    if (hasIp) {
        children.push(new fabric.Text(String(inst.ip), {
            fontSize: ipSize, fill: '#2563EB', textAlign: 'center',
            originX: 'center', originY: 'top', left: 0, top: h / 2 + 8 + labelSize + 4,
        }));
    }
    return children;
}

// F-DER3 (#9): overrides de color por instancia. Devuelve una COPIA de la plantilla
// con los colores sustituidos (nunca muta la plantilla compartida). `colors` sólo
// lleva las claves que el usuario cambió: { body?, bodyStroke?, accent?, port?,
// portStroke?, label? }. Lo usan buildDeviceChildren y buildDevicePortDots.
export function applyColors(tpl, colors) {
    if (!colors || !Object.keys(colors).length) return tpl;
    return {
        ...tpl,
        body: { ...tpl.body, ...(colors.body ? { fill: colors.body } : {}), ...(colors.bodyStroke ? { stroke: colors.bodyStroke } : {}) },
        accent: colors.accent || tpl.accent,
        port: { ...tpl.port, ...(colors.port ? { fill: colors.port } : {}), ...(colors.portStroke ? { stroke: colors.portStroke } : {}) },
        labelStyle: { ...tpl.labelStyle, ...(colors.label ? { fill: colors.label } : {}) },
    };
}

// Colores EFECTIVOS de un device (para poblar el panel): mezcla de plantilla + overrides.
export function effectiveColors(templateId, colors) {
    const t = getTemplate(templateId); const c = colors || {};
    // Los shapes por imagen (A3-B) no tienen body.fill/port; se usan valores por defecto.
    const body = t.body || {}, port = t.port || {}, ls = t.labelStyle || {};
    return {
        body: c.body || body.fill || '#1f2937',
        bodyStroke: c.bodyStroke || body.stroke || '#0b1220',
        accent: c.accent || t.accent || '#14b8a6',
        port: c.port || port.fill || '#0b1a2b',
        portStroke: c.portStroke || port.stroke || '#38bdf8',
        label: c.label || ls.fill || '#0f172a',
    };
}

// Layout interno del cuerpo (proporciones; Fase B las reescala con w,h).
const PAD_X = 10;   // margen lateral dentro del cuerpo
const PAD_TOP = 14; // deja aire para la franja de acento
const PAD_BOT = 10;
const PORT_GAP = 3; // separación horizontal entre puertos
const ROW_GAP = 6;  // separación vertical entre filas
const BAND_GAP = 6; // separación vertical entre miembros del stack

// Fuente ÚNICA de las posiciones de los puertos (centros locales, centrados en 0,0)
// para un tamaño w×h. La usan el dibujo (buildDeviceChildren) y los puntos de
// conexión (buildDevicePortDots), así siempre coinciden. Soporta dos layouts:
//  - normal: rejilla portRows × (portCount/filas)
//  - stack (decor.members>1): N bandas apiladas, cada una con su fila de puertos.
// Devuelve { ports: [{lx,ly,cw,ch}], bands: [{x,y,w,h}] } (bands sólo en stack).
function portCenters(tpl, w, h) {
    const d = tpl.decor || {};
    const innerX0 = -w / 2 + PAD_X;
    const innerW = w - 2 * PAD_X;
    const ports = [], bands = [];

    if (d.members && d.members > 1) {
        const M = d.members;
        const perMember = d.portsPerMember || 12;
        const rowsPer = d.portRowsPerMember || 1;
        const perRow = Math.ceil(perMember / rowsPer);
        const topY = -h / 2 + PAD_TOP;
        const usableH = h - PAD_TOP - PAD_BOT;
        const bandH = (usableH - BAND_GAP * (M - 1)) / M;
        const cellW = (innerW - PORT_GAP * (perRow - 1)) / perRow;
        const cellH = (bandH - 6 - ROW_GAP * (rowsPer - 1)) / rowsPer; // 6 = inset interno
        for (let m = 0; m < M; m++) {
            const bTop = topY + m * (bandH + BAND_GAP);
            bands.push({ x: innerX0, y: bTop, w: innerW, h: bandH });
            for (let k = 0; k < perMember; k++) {
                const row = Math.floor(k / perRow), col = k % perRow;
                ports.push({
                    lx: innerX0 + col * (cellW + PORT_GAP) + cellW / 2,
                    ly: bTop + 3 + row * (cellH + ROW_GAP) + cellH / 2,
                    cw: cellW, ch: cellH,
                });
            }
        }
        return { ports, bands };
    }

    const rows = d.portRows || 2;
    const count = d.portCount || 24;
    const perRow = Math.ceil(count / rows);
    const cellW = (innerW - PORT_GAP * (perRow - 1)) / perRow;
    const cellH = (h - PAD_TOP - PAD_BOT - ROW_GAP * (rows - 1)) / rows;
    const y0 = -h / 2 + PAD_TOP;
    for (let i = 0; i < count; i++) {
        const row = Math.floor(i / perRow), col = i % perRow;
        ports.push({
            lx: innerX0 + col * (cellW + PORT_GAP) + cellW / 2,
            ly: y0 + row * (cellH + ROW_GAP) + cellH / 2,
            cw: cellW, ch: cellH,
        });
    }
    return { ports, bands };
}

// Puntos de conexión SUGERIDOS (snap) en coords relativas 0..1 respecto al
// cuerpo, sobre el centro de cada puerto. Pieza pura; la usará la Fase D.
export function snapPoints(template) {
    const t = typeof template === 'string' ? getTemplate(template) : template;
    const rows = t.decor.portRows || 2;
    const count = t.decor.portCount || 24;
    const perRow = Math.ceil(count / rows);
    const pts = [];
    for (let i = 0; i < count; i++) {
        const row = Math.floor(i / perRow);
        const col = i % perRow;
        pts.push({
            id: 'sp' + (i + 1),
            x: (PAD_X + (col + 0.5) * ((100 - 2 * PAD_X) / perRow)) / 100, // aprox. 0..1
            y: (row + 0.5) / rows,
        });
    }
    return pts;
}

/**
 * Crea un device (fabric.Group) desde una instancia y lo agrega al canvas.
 * @param {fabric.Canvas} canvas
 * @param {Object} inst  { id, template, left, top, w?, h?, label?, ip?, layer?,
 *                         anchors?, connectionPoints?, allowFloating? }
 * @returns {fabric.Group|null}
 */
// A3/Opción A: dibuja UN puerto con aspecto de RJ45 (jaula oscura + boca clara +
// pestaña inferior), respetando los colores de la plantilla. Para celdas muy chicas
// (muchos puertos / poco espacio) cae a un rectángulo simple (rendimiento + limpieza).
// Devuelve un array de objetos Fabric a añadir al grupo del device.
function buildPortGlyph(fabric, p, tpl) {
    const cw = Math.max(3, p.cw), ch = Math.max(3, p.ch);
    const cageFill = tpl.port.fill, cageStroke = tpl.port.stroke;
    const rx = Math.min(tpl.port.radius || 2, 2.5);
    // Jaula (contorno del conector)
    const cage = new fabric.Rect({
        left: p.lx, top: p.ly, originX: 'center', originY: 'center',
        width: cw, height: ch, rx, ry: rx,
        fill: cageFill, stroke: cageStroke, strokeWidth: 0.75,
        selectable: false, evented: false,
    });
    if (cw < 7 || ch < 7) return [cage]; // celda pequeña → sólo la jaula
    // Boca del RJ45 (parte superior, clara) + pestaña inferior centrada.
    const face = 'rgba(233,238,245,0.95)';
    const mouthH = ch * 0.60, mouthW = cw * 0.76;
    const mouth = new fabric.Rect({
        left: p.lx, top: p.ly - ch * 0.10, originX: 'center', originY: 'center',
        width: mouthW, height: mouthH, rx: 1, ry: 1,
        fill: face, stroke: null, selectable: false, evented: false,
    });
    const tab = new fabric.Rect({
        left: p.lx, top: p.ly + ch * 0.30, originX: 'center', originY: 'center',
        width: cw * 0.40, height: ch * 0.22, rx: 0.5, ry: 0.5,
        fill: face, stroke: null, selectable: false, evented: false,
    });
    return [cage, mouth, tab];
}

// Arma los hijos del device (cuerpo + acento + puertos decorativos + etiqueta)
// para un tamaño w×h dado. Centrados en (0,0), como los grupos del monolito.
// Reutilizado por createDevice y por el re-layout de resizeDevice (Fase B).
export function buildDeviceChildren(tpl, w, h, inst) {
    const fabric = window.fabric;
    // A3-B: shape con cuerpo de imagen (SVG/PNG de vendor).
    if (tpl.render === 'image') return buildImageChildren(tpl, w, h, inst);
    const children = [];

    // Cuerpo
    children.push(new fabric.Rect({
        left: 0, top: 0, originX: 'center', originY: 'center',
        width: w, height: h, rx: tpl.body.radius, ry: tpl.body.radius,
        fill: tpl.body.fill, stroke: tpl.body.stroke, strokeWidth: 1.5,
    }));

    // Franja de acento (arriba del cuerpo)
    children.push(new fabric.Rect({
        left: 0, top: -h / 2 + 3, originX: 'center', originY: 'top',
        width: w - 8, height: 4, rx: 2, ry: 2,
        fill: tpl.accent, stroke: null, selectable: false, evented: false,
    }));

    const { ports, bands } = portCenters(tpl, w, h);

    // Bandas de miembro (stack): sub-rectángulos que hacen ver los equipos apilados.
    bands.forEach((b) => {
        children.push(new fabric.Rect({
            left: b.x, top: b.y, originX: 'left', originY: 'top',
            width: b.w, height: b.h, rx: 4, ry: 4,
            fill: 'rgba(255,255,255,0.05)', stroke: 'rgba(255,255,255,0.18)', strokeWidth: 1,
            selectable: false, evented: false,
        }));
    });

    // Puertos DECORATIVOS con aspecto RJ45 (no son anclas). Posiciones desde portCenters
    // → coinciden con los puntos de conexión y se recalculan al redimensionar (Fase B).
    ports.forEach((p) => {
        buildPortGlyph(fabric, p, tpl).forEach((o) => children.push(o));
    });

    // Etiqueta (nombre) debajo del cuerpo; IP opcional en azul (como los nodes).
    // Tamaños de fuente configurables desde el inspector (Fase C.1), persistidos.
    const labelSize = Number(inst.labelSize) || 12;
    const ipSize = Number(inst.ipSize) || 9;
    const hasIp = !!(inst.ip && String(inst.ip).trim());
    children.push(new fabric.IText(String(inst.label || 'Nuevo switch'), {
        fontSize: labelSize, fontWeight: '600', fill: tpl.labelStyle.fill, textAlign: 'center',
        originX: 'center', originY: 'top', left: 0, top: h / 2 + 8, editable: false,
    }));
    if (hasIp) {
        children.push(new fabric.Text(String(inst.ip), {
            fontSize: ipSize, fill: '#2563EB', textAlign: 'center',
            originX: 'center', originY: 'top', left: 0, top: h / 2 + 8 + labelSize + 4,
        }));
    }
    return children;
}

// Puntos-puerto del device. Por defecto = rejilla determinista de la plantilla
// (ids `p0..pN`, estables → no rompen conexiones). F-PORTS2b: si el device tiene
// puntos PERSONALIZADOS (deviceData.connectionPoints = [{id, rx, ry}] relativos al
// cuerpo), se usan ÉSOS en su lugar; al ser relativos escalan con el tamaño (resize).
// Son aros OCULTOS; sólo se muestran los usados (updateUsedPortDots, en el Blade).
export function buildDevicePortDots(tpl, w, h, custom) {
    const fabric = window.fabric;
    // Los shapes por imagen (A3-B) no tienen `port`; usa un color por defecto.
    const portStroke = (tpl && tpl.port && tpl.port.stroke) || '#2563EB';
    let pts;
    if (Array.isArray(custom) && custom.length && custom[0] && typeof custom[0].rx === 'number') {
        pts = custom.map((cp, i) => ({ id: cp.id || ('c' + i), lx: (cp.rx || 0) * w, ly: (cp.ry || 0) * h }));
    } else {
        pts = portCenters(tpl, w, h).ports.map((p, i) => ({ id: 'p' + i, lx: p.lx, ly: p.ly }));
    }
    const dots = [], portPos = [];
    pts.forEach((p, i) => {
        const dot = new fabric.Circle({
            radius: 3, left: p.lx, top: p.ly, originX: 'center', originY: 'center',
            fill: 'rgba(255,255,255,.95)', stroke: portStroke, strokeWidth: 2,
            selectable: false, evented: false, visible: false,
        });
        dot.isPort = true;
        dots.push(dot);
        portPos.push({ id: p.id || ('p' + i), label: String(i + 1), lx: p.lx, ly: p.ly });
    });
    return { dots, portPos };
}

export function createDevice(canvas, inst) {
    const fabric = window.fabric;
    if (!fabric || !canvas || !inst) return null;
    const tpl = getTemplate(inst.template);
    const w = Number(inst.w) || tpl.body.w;
    const h = Number(inst.h) || tpl.body.h;

    // F-DER3: aplica overrides de color (si los hay) sobre una copia de la plantilla.
    const colors = inst.colors || {};
    const eff = applyColors(tpl, colors);
    const children = buildDeviceChildren(eff, w, h, inst);
    // F-PORTS2b: puntos personalizados (relativos {id,rx,ry}) si los hay; si no, plantilla.
    const custom = Array.isArray(inst.connectionPoints) ? inst.connectionPoints : (tpl.connectionPoints || []);
    const { dots, portPos } = buildDevicePortDots(eff, w, h, custom); // puntos de conexión (ocultos)
    const group = new fabric.Group(children.concat(dots), {
        left: inst.left, top: inst.top,
        subTargetCheck: false, hasControls: true, objectCaching: false,
        // Fase B: escalado HABILITADO. Con canvas.uniformScaling (default) las
        // esquinas mantienen proporción (Shift = libre) y los lados estiran un eje.
        // La rotación queda bloqueada por ahora.
        lockRotation: true,
    });
    if (group.setControlsVisibility) {
        // Sin tirador de rotación. Los shapes por IMAGEN sólo se redimensionan por las
        // ESQUINAS (proporción bloqueada); se ocultan los tiradores laterales para que no
        // se deformen (una imagen estirada se ve "aplastada").
        const vis = { mtr: false };
        if (tpl.render === 'image') { vis.ml = false; vis.mr = false; vis.mt = false; vis.mb = false; }
        group.setControlsVisibility(vis);
    }
    if (tpl.render === 'image') group.lockUniScaling = true; // esquinas = proporción

    // Puntos de conexión (Fase D): mismos campos que los nodos → reusa
    // portWorldPos/hitPort/usedPortIds/updateUsedPortDots/drawEdge tal cual.
    group._portPos = portPos;
    group._portDots = dots;
    // Referencia al CUERPO (primer hijo: rect o imagen). El editor de puntos calcula
    // rx,ry relativos a este cuerpo (no al centro del grupo, que la etiqueta desplaza),
    // para que coincidan al recrear el device. (A3-B: crítico con imágenes bajas.)
    group._bodyRef = children[0] || null;

    // Metadatos del device (fuente de verdad para serializar en el Blade)
    group.elementType = 'device';
    group.connId = inst.id;
    group.deviceW = w;
    group.deviceH = h;
    group.deviceAnchors = Array.isArray(inst.anchors) ? inst.anchors : [];
    group.layer = inst.layer || (window.NE && window.NE.state && window.NE.state.activeLayerId) || 'layer1';
    group.deviceData = {
        id: inst.id,
        template: tpl.id,
        label: inst.label || '',
        ip: inst.ip || '',
        labelSize: Number(inst.labelSize) || 12,
        ipSize: Number(inst.ipSize) || 9,
        groupId: inst.groupId || '', // grupo "suave" (F-CTX #20); persiste con deviceData
        colors: colors,             // F-DER3 (#9): overrides de color; persiste con deviceData
        connectionPoints: custom,   // F-PORTS2b (#8): puntos personalizados {id,rx,ry}; persiste
        allowFloating: inst.allowFloating != null ? inst.allowFloating : tpl.allowFloating,
    };

    canvas.add(group);

    // A3-B: si el cuerpo es imagen y aún no estaba en caché, se dibujó un placeholder;
    // al cargar la imagen recreamos el device en su sitio (sin ensuciar el historial).
    if (tpl.render === 'image' && tpl.image && tpl.image.url && !imgReady(tpl.image.url)) {
        preloadShapeImage(tpl.image.url).then((el) => {
            if (!el || group.canvas !== canvas) return;
            if (!canvas.contextContainer) return; // canvas desechado (p. ej. miniatura)
            const center = group.getCenterPoint();
            const prev = window.__neDeviceRebuild;
            window.__neDeviceRebuild = true;
            canvas.remove(group);
            const ng = createDevice(canvas, inst);
            if (ng) { ng.setPositionByOrigin(center, 'center', 'center'); ng.setCoords(); }
            window.__neDeviceRebuild = prev;
            frontEdges(canvas);
            canvas.requestRenderAll();
        });
    }
    return group;
}

/**
 * Redimensiona un device (Fase B): recrea sus hijos al nuevo w×h para que los
 * puertos queden NÍTIDOS (en vez de estirar el grupo), conservando id/metadatos/
 * capa/anclas y el CENTRO en pantalla. Devuelve el nuevo grupo.
 * El Blade lo llama en object:modified tras escalar, y resetea la escala a 1.
 */
// Mantiene las conexiones (y los handles de edición) POR ENCIMA tras recrear un device
// (al recrearlo con canvas.add quedaría sobre la línea y la taparía, sobre todo si es
// una imagen opaca). Coincide con la política del Blade: edges en frente por defecto.
function frontEdges(canvas) {
    if (!canvas || !canvas.getObjects) return;
    canvas.getObjects().forEach((o) => { if (o.isEdge) canvas.bringToFront(o); });
    canvas.getObjects().forEach((o) => { if (o.isHandle || o.isPortHandle) canvas.bringToFront(o); });
}

export function resizeDevice(canvas, group, w, h) {
    const fabric = window.fabric;
    if (!fabric || !canvas || !group || group.elementType !== 'device') return null;
    const center = group.getCenterPoint();
    const dd = group.deviceData || {};
    const inst = {
        id: group.connId,
        template: dd.template,
        left: group.left, top: group.top, // provisional; luego reposicionamos por centro
        w, h,
        label: dd.label,
        ip: dd.ip,
        labelSize: dd.labelSize,
        ipSize: dd.ipSize,
        groupId: dd.groupId,
        colors: dd.colors,
        layer: group.layer,
        anchors: group.deviceAnchors,
        connectionPoints: dd.connectionPoints,
        allowFloating: dd.allowFloating,
    };
    canvas.remove(group);
    const ng = createDevice(canvas, inst); // nace con escala 1 → puertos nítidos
    if (ng) {
        ng.setPositionByOrigin(center, 'center', 'center');
        ng.setCoords();
    }
    frontEdges(canvas);
    return ng;
}

/**
 * Actualiza datos editables de un device recreándolo (Fase C/C.1). `patch` =
 * { label?, ip?, labelSize?, ipSize?, template? }. Mantiene posición (centro).
 * Si cambia la plantilla (24↔48), reajusta el tamaño al de la nueva plantilla
 * (cambia el nº de puertos); si no, conserva el tamaño actual. Devuelve el grupo.
 */
export function updateDevice(canvas, group, patch) {
    const fabric = window.fabric;
    if (!fabric || !canvas || !group || group.elementType !== 'device') return null;
    const center = group.getCenterPoint();
    const dd = group.deviceData || {};
    const p = patch || {};
    const tplChanged = p.template && p.template !== dd.template;
    const tpl = getTemplate(tplChanged ? p.template : dd.template);
    const inst = {
        id: group.connId,
        template: tpl.id,
        left: group.left, top: group.top,
        w: tplChanged ? tpl.body.w : group.deviceW,
        h: tplChanged ? tpl.body.h : group.deviceH,
        label: p.label != null ? p.label : dd.label,
        ip: p.ip != null ? p.ip : dd.ip,
        labelSize: p.labelSize != null ? p.labelSize : dd.labelSize,
        ipSize: p.ipSize != null ? p.ipSize : dd.ipSize,
        groupId: dd.groupId,
        colors: p.colors != null ? p.colors : dd.colors, // F-DER3: overrides de color
        layer: group.layer,
        anchors: group.deviceAnchors,
        connectionPoints: dd.connectionPoints,
        allowFloating: dd.allowFloating,
    };
    canvas.remove(group);
    const ng = createDevice(canvas, inst);
    if (ng) {
        ng.setPositionByOrigin(center, 'center', 'center');
        ng.setCoords();
    }
    frontEdges(canvas);
    return ng;
}

// Comando de validación (temporal): inserta un device al centro del lienzo.
// Uso en consola: NE.shapes.demo()  ·  NE.shapes.demo('switch-48')
export function demo(templateId) {
    const NE = window.NE || {};
    const canvas = NE.state && NE.state.canvas;
    if (!canvas) { console.warn('[NE] canvas no disponible'); return null; }
    const vpt = canvas.viewportTransform;
    const cx = (canvas.width / 2 - vpt[4]) / vpt[0];
    const cy = (canvas.height / 2 - vpt[5]) / vpt[3];
    const tpl = getTemplate(templateId);
    const g = createDevice(canvas, {
        id: 'dev_' + Date.now(),
        template: tpl.id,
        left: cx - tpl.body.w / 2,
        top: cy - tpl.body.h / 2,
        label: tpl.label,
    });
    if (g) {
        canvas.setActiveObject(g);
        canvas.requestRenderAll();
        NE.bus && NE.bus.emit('device:added', g); // → el monolito hace pushHistory/updateStats
    }
    return g;
}

// A3-B (validación): registra una plantilla temporal render:'image' usando una imagen
// existente e inserta un device. Uso en consola:
//   NE.shapes.demoImage()                         // usa un ícono del catálogo
//   NE.shapes.demoImage('/storage/media/mi.svg')  // usa una URL propia
export function demoImage(url) {
    const NE = window.NE || {};
    const canvas = NE.state && NE.state.canvas;
    if (!canvas) { console.warn('[NE] canvas no disponible'); return null; }
    if (!url) {
        const ic = (typeof window !== 'undefined' && window.ICONS) || {};
        url = ic.core_switch || ic.access_switch || Object.values(ic)[0];
    }
    if (!url) { console.warn('[NE] no hay imagen para la demo'); return null; }
    const id = '__img_demo__';
    TEMPLATES[id] = normalizeTpl({
        id, label: 'Imagen demo', shortLabel: 'Imagen', render: 'image',
        image: { url }, body: { w: 160, h: 120 },
        // Convención CENTRADA (−0.5..+0.5) — igual que el editor de puntos (lx/w con lx
        // centrado). Izquierda/derecha/arriba/abajo en los bordes de la imagen.
        connectionPoints: [
            { id: 'l', rx: -0.5, ry: 0 }, { id: 'r', rx: 0.5, ry: 0 },
            { id: 't', rx: 0, ry: -0.5 }, { id: 'b', rx: 0, ry: 0.5 },
        ],
    });
    preloadShapeImage(url).then(() => {
        const vpt = canvas.viewportTransform;
        const cx = (canvas.width / 2 - vpt[4]) / vpt[0];
        const cy = (canvas.height / 2 - vpt[5]) / vpt[3];
        const tpl = getTemplate(id);
        const g = createDevice(canvas, {
            id: 'dev_' + Date.now(), template: id,
            left: cx - tpl.body.w / 2, top: cy - tpl.body.h / 2, label: tpl.shortLabel,
        });
        if (g) { canvas.setActiveObject(g); canvas.requestRenderAll(); NE.bus && NE.bus.emit('device:added', g); }
    });
    return true;
}

// Precarga de imágenes al cargar el módulo (para que la inserción sea instantánea).
try { preloadAllShapeImages(); } catch (e) {}
