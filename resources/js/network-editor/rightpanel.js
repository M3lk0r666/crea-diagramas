// network-editor/rightpanel.js
// ─────────────────────────────────────────────────────────────────────────────
// Panel derecho AMPLIADO (F-DER). Decisión del usuario: NO se reestructura a
// pestañas Estilo/Texto/Organizar; se MANTIENE el inspector actual del Blade y se
// le AÑADEN secciones nuevas, aquí, de forma modular (sin lógica nueva en el Blade).
//
// F-DER1 — Geometría del elemento seleccionado: Tamaño (An×Al), Posición (X,Y),
// Rotación (°) y Voltear (H/V). Se renderiza en un contenedor propio `#ne-geom`
// (el Blade sólo aporta ese div), independiente de las pestañas Propiedades/Stats.
//
// Tipo-consciente: los devices (Shapes) se redimensionan con NE.shapes.resizeDevice
// para no distorsionar puertos; el resto de objetos, por escala. Los enlaces (isEdge)
// tienen su propio inspector y no muestran geometría.
//
// F-DER2 — Propiedades del CANVAS (sin selección): cuadrícula (mostrar/tamaño/color)
// y vista de página (hojas). Se renderiza en el mismo `#ne-geom` cuando no hay nada
// seleccionado. Reutiliza window.toggleGrid / window.togglePages del monolito y sólo
// sobreescribe variables CSS (--grid-color / background-size) del #canvas-wrap; nada
// de esto vive en el Blade. (Papel + orientación → F-DER2b, va con el modelo de página.)
// ─────────────────────────────────────────────────────────────────────────────

const GRID_DEFAULT = 24;
const GRID_SWATCHES = ['rgba(148,163,184,.30)', 'rgba(100,116,139,.35)', 'rgba(59,130,246,.28)', 'rgba(16,185,129,.28)', 'rgba(0,0,0,.18)'];

const CSS = `
#ne-geom{margin-top:10px;border-top:1px solid var(--border,#e5e7eb);padding-top:8px}
#ne-geom .gsec{margin-bottom:8px}
#ne-geom .ghd{font-size:10px;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted,#64748b);margin:0 0 4px}
#ne-geom .grow{display:grid;grid-template-columns:1fr 1fr;gap:6px}
#ne-geom .gf{display:flex;align-items:center;gap:4px}
#ne-geom .gf label{font-size:11px;color:var(--text-muted,#64748b);width:14px;flex:0 0 auto}
#ne-geom .gf input{width:100%;min-width:0;box-sizing:border-box;padding:3px 5px;font-size:12px;
  border:1px solid var(--border,#cbd5e1);border-radius:5px;background:var(--panel-1,#fff);color:var(--text,#1f2937)}
#ne-geom .gbtns{display:flex;gap:6px}
#ne-geom .gbtn{flex:1;display:flex;align-items:center;justify-content:center;gap:5px;padding:6px 8px;font-size:12px;font-weight:600;
  border:1.5px solid #2563EB;border-radius:8px;background:transparent;color:#2563EB;cursor:pointer;transition:background .12s,color .12s}
#ne-geom .gbtn:hover{background:#2563EB;color:#fff}
#ne-geom .gbtn.on{background:#2563EB;border-color:#2563EB;color:#fff}
#ne-geom .gtog{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--text,#1f2937);cursor:pointer;padding:2px 0}
#ne-geom .gtog input{width:15px;height:15px;cursor:pointer;accent-color:#2563EB}
#ne-geom .gnum{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text-muted,#64748b);margin-top:5px}
#ne-geom .gnum input{width:64px;box-sizing:border-box;padding:3px 5px;font-size:12px;
  border:1px solid var(--border,#cbd5e1);border-radius:5px;background:var(--panel-1,#fff);color:var(--text,#1f2937)}
#ne-geom .gsw{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;align-items:center}
#ne-geom .gsw button{width:20px;height:20px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px #94a3b8;cursor:pointer;padding:0}
#ne-geom .gsw button.on{box-shadow:0 0 0 2px #2563EB}
#ne-geom .gsw input[type=color]{width:24px;height:24px;padding:0;border:1px solid var(--border,#cbd5e1);border-radius:5px;background:none;cursor:pointer}
#ne-geom .gcf{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;color:var(--text,#1f2937);margin:3px 0}
#ne-geom .gcf input[type=color]{width:36px;height:22px;padding:0;border:1px solid var(--border,#cbd5e1);border-radius:5px;background:none;cursor:pointer}
`;

export function createRightPanel(NE) {
    const canvas = () => NE.state && NE.state.canvas;
    const call = (name, ...a) => { const f = window[name]; if (typeof f === 'function') return f(...a); };
    const pushHistory = () => call('pushHistory');
    const refreshEdges = (o) => { if (o && o.connId) call('updateEdgesForNode', o); };

    if (!document.getElementById('ne-rp-style')) {
        const st = document.createElement('style'); st.id = 'ne-rp-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    const host = () => document.getElementById('ne-geom');
    const isHelper = (o) => !o || o.isHandle || o.isPortHandle || o.isPort || o.isPage ||
        o.isAnchorLine || o.elementType === 'badge';
    // Geometría aplica a objetos "reales" con caja; los enlaces tienen su inspector propio.
    const hasGeometry = (o) => o && !isHelper(o) && !o.isEdge && o.type !== 'activeSelection';

    // ── Lectura de dimensiones (tipo-consciente) ─────────────────────────────────
    function dimsOf(o) {
        if (o.elementType === 'device') return { w: o.deviceW || Math.round(o.getScaledWidth()), h: o.deviceH || Math.round(o.getScaledHeight()) };
        return { w: Math.round(o.getScaledWidth()), h: Math.round(o.getScaledHeight()) };
    }

    // ── Aplicadores ──────────────────────────────────────────────────────────────
    function applySize(o, w, h) {
        w = Math.max(4, w | 0); h = Math.max(4, h | 0);
        const c = canvas(); if (!c) return;
        if (o.elementType === 'device' && NE.shapes && typeof NE.shapes.resizeDevice === 'function') {
            NE.shapes.resizeDevice(c, o, w, h);
        } else {
            if (o.width) o.scaleX = w / o.width;
            if (o.height) o.scaleY = h / o.height;
            o.setCoords();
        }
        refreshEdges(o); c.requestRenderAll(); pushHistory();
    }
    function applyPos(o, x, y) {
        const c = canvas(); if (!c) return;
        o.set({ left: x, top: y }); o.setCoords();
        refreshEdges(o); c.requestRenderAll(); pushHistory();
    }
    function applyAngle(o, deg) {
        const c = canvas(); if (!c) return;
        deg = ((deg % 360) + 360) % 360;
        if (typeof o.rotate === 'function') o.rotate(deg); else o.set('angle', deg);
        o.setCoords(); refreshEdges(o); c.requestRenderAll(); pushHistory();
    }
    function applyFlip(o, axis) {
        const c = canvas(); if (!c) return;
        const key = axis === 'h' ? 'flipX' : 'flipY';
        o.set(key, !o[key]); o.setCoords(); c.requestRenderAll(); pushHistory();
        renderFlipState(o);
    }

    // F-DER3 (#9): cambia un color del device recreándolo (updateDevice) y reselecciona
    // el nuevo grupo, igual que el inspector del Blade. `nextColors` = objeto completo
    // de overrides ({} = restablecer a la plantilla).
    function applyDeviceColors(o, nextColors) {
        const c = canvas(); if (!c || !NE.shapes || typeof NE.shapes.updateDevice !== 'function') return;
        window.__neDeviceRebuild = true;
        const ng = NE.shapes.updateDevice(c, o, { colors: nextColors });
        window.__neDeviceRebuild = false;
        if (!ng) return;
        c.setActiveObject(ng);
        call('refreshAllEdges');
        call('updateUsedPortDots', ng);
        c.requestRenderAll();
        pushHistory();
        render(ng); // repuebla el panel con el grupo recreado
    }

    // ── Render ─────────────────────────────────────────────────────────────────
    function numField(id, label, val) {
        return `<div class="gf"><label>${label}</label><input type="number" id="${id}" value="${val}"></div>`;
    }
    function colorField(id, label, val) {
        return `<div class="gcf"><span>${label}</span><input type="color" id="${id}" value="${val}"></div>`;
    }
    // Sección de colores para un device (cuerpo/acento/puerto) + Restablecer.
    function deviceColorsHtml(o) {
        if (!o || o.elementType !== 'device' || !NE.shapes || typeof NE.shapes.effectiveColors !== 'function') return '';
        const dd = o.deviceData || {};
        const ec = NE.shapes.effectiveColors(dd.template, dd.colors);
        return '<div class="gsec"><p class="ghd">Colores del Shape</p>' +
            colorField('ne-dc-body', 'Cuerpo', ec.body) +
            colorField('ne-dc-accent', 'Acento', ec.accent) +
            colorField('ne-dc-port', 'Puerto', ec.port) +
            '<button class="gbtn" id="ne-dc-reset" style="margin-top:6px"><i class="ri-refresh-line"></i> Restablecer colores</button>' +
        '</div>';
    }
    function wireDeviceColors(o) {
        if (!o || o.elementType !== 'device') return;
        const dd = o.deviceData || {};
        const bind = (id, key) => {
            const inp = document.getElementById(id); if (!inp) return;
            inp.addEventListener('change', () => {
                const cur = { ...(o.deviceData && o.deviceData.colors || {}) };
                cur[key] = inp.value;
                applyDeviceColors(o, cur);
            });
        };
        bind('ne-dc-body', 'body');
        bind('ne-dc-accent', 'accent');
        bind('ne-dc-port', 'port');
        const rst = document.getElementById('ne-dc-reset');
        if (rst) rst.addEventListener('click', () => applyDeviceColors(o, {}));
    }
    function render(o) {
        const el = host(); if (!el) return;
        if (o && o.isEdge) { renderEdge(o); return; } // F-DER4: propiedades de línea
        if (!hasGeometry(o)) { el.innerHTML = ''; return; }
        const d = dimsOf(o);
        const x = Math.round(o.left || 0), y = Math.round(o.top || 0), a = Math.round(o.angle || 0);
        el.innerHTML =
            '<div class="gsec"><p class="ghd">Tamaño</p><div class="grow">' +
                numField('ne-g-w', 'An', d.w) + numField('ne-g-h', 'Al', d.h) + '</div></div>' +
            '<div class="gsec"><p class="ghd">Posición</p><div class="grow">' +
                numField('ne-g-x', 'X', x) + numField('ne-g-y', 'Y', y) + '</div></div>' +
            '<div class="gsec"><p class="ghd">Rotación</p><div class="grow">' +
                numField('ne-g-a', '°', a) + '<div></div></div></div>' +
            '<div class="gsec"><p class="ghd">Voltear</p><div class="gbtns">' +
                `<button class="gbtn${o.flipX ? ' on' : ''}" id="ne-g-fh"><i class="ri-flip-horizontal-line"></i> Horiz.</button>` +
                `<button class="gbtn${o.flipY ? ' on' : ''}" id="ne-g-fv"><i class="ri-flip-vertical-line"></i> Vert.</button>` +
            '</div></div>' +
            deviceColorsHtml(o); // F-DER3: colores del Shape (sólo devices)

        const num = (id) => { const n = parseFloat((document.getElementById(id) || {}).value); return isNaN(n) ? null : n; };
        const bindNum = (id, fn) => {
            const inp = document.getElementById(id); if (!inp) return;
            const commit = () => { const active = c0(); if (!active) return; fn(active); };
            inp.addEventListener('change', commit);
            inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') inp.blur(); });
        };
        const c0 = () => { const c = canvas(); return c && c.getActiveObject() === o ? o : (canvas() && canvas().getActiveObject()); };
        // Tamaño: al cambiar An/Al reescala respetando el otro campo.
        const applySizeFromInputs = (ob) => { const w = num('ne-g-w'), h = num('ne-g-h'); if (w != null && h != null) applySize(ob, w, h); };
        bindNum('ne-g-w', applySizeFromInputs);
        bindNum('ne-g-h', applySizeFromInputs);
        bindNum('ne-g-x', (ob) => { const x2 = num('ne-g-x'), y2 = num('ne-g-y'); if (x2 != null && y2 != null) applyPos(ob, x2, y2); });
        bindNum('ne-g-y', (ob) => { const x2 = num('ne-g-x'), y2 = num('ne-g-y'); if (x2 != null && y2 != null) applyPos(ob, x2, y2); });
        bindNum('ne-g-a', (ob) => { const a2 = num('ne-g-a'); if (a2 != null) applyAngle(ob, a2); });
        const fh = document.getElementById('ne-g-fh'); if (fh) fh.addEventListener('click', () => applyFlip(o, 'h'));
        const fv = document.getElementById('ne-g-fv'); if (fv) fv.addEventListener('click', () => applyFlip(o, 'v'));
        wireDeviceColors(o); // F-DER3
    }

    function renderFlipState(o) {
        const fh = document.getElementById('ne-g-fh'), fv = document.getElementById('ne-g-fv');
        if (fh) fh.classList.toggle('on', !!o.flipX);
        if (fv) fv.classList.toggle('on', !!o.flipY);
    }

    // F-DER4 (#12): sección "Línea" para un enlace (grosor + estilo de esquina).
    // El color, el tipo (preset) y recto/ortogonal siguen en el inspector del Blade.
    function renderEdge(o) {
        const el = host(); if (!el) return;
        if (!NE.edges || typeof NE.edges.getStyle !== 'function') { el.innerHTML = ''; return; }
        const st = NE.edges.getStyle(o);
        const modes = [['straight', 'Recto', 'ri-subtract-line'], ['rounded', 'Redondeado', 'ri-corner-up-right-line'], ['curved', 'Curvo', 'ri-flip-horizontal-line']];
        el.innerHTML =
            '<div class="gsec"><p class="ghd">Línea · grosor</p>' +
                `<div class="gnum"><input type="number" id="ne-l-w" min="1" max="12" value="${st.width}"> px</div></div>` +
            '<div class="gsec"><p class="ghd">Estilo de esquina</p><div class="gbtns">' +
                modes.map(([k, l, ic]) => `<button class="gbtn${st.curve === k ? ' on' : ''}" data-mode="${k}" title="${l}"><i class="${ic}"></i></button>`).join('') +
            '</div></div>';

        const w = document.getElementById('ne-l-w');
        if (w) {
            const commit = () => { const e = curEdge(); if (e) NE.edges.setWidth(e, parseInt(w.value, 10) || 2); };
            w.addEventListener('change', commit);
            w.addEventListener('keydown', (e) => { if (e.key === 'Enter') w.blur(); });
        }
        el.querySelectorAll('.gbtn[data-mode]').forEach((b) => b.addEventListener('click', () => {
            const e = curEdge(); if (!e) return;
            NE.edges.setCurve(e, b.getAttribute('data-mode'));
            renderEdge(e); // refresca el estado activo de los botones
        }));
    }
    const curEdge = () => { const c = canvas(); const a = c && c.getActiveObject(); return a && a.isEdge ? a : null; };

    // Actualiza SÓLO los valores mostrados (sin reconstruir) durante arrastre/escala.
    function refreshValues(o) {
        if (!hasGeometry(o) || !host()) return;
        const d = dimsOf(o);
        const set = (id, v) => { const el = document.getElementById(id); if (el && document.activeElement !== el) el.value = v; };
        set('ne-g-w', d.w); set('ne-g-h', d.h);
        set('ne-g-x', Math.round(o.left || 0)); set('ne-g-y', Math.round(o.top || 0));
        set('ne-g-a', Math.round(o.angle || 0));
    }

    // ── F-DER2: Propiedades del CANVAS (sin selección) ───────────────────────────
    const wrap = () => document.getElementById('canvas-wrap');
    const ls = { get: (k, d) => { try { const v = localStorage.getItem(k); return v == null ? d : v; } catch (e) { return d; } },
                 set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} } };

    function applyGridSize(px) {
        const w = wrap(); if (!w) return;
        px = Math.max(4, Math.min(200, px | 0));
        w.style.backgroundSize = px + 'px ' + px + 'px';
        ls.set('editor-grid-size', String(px));
    }
    function applyGridColor(col) {
        const w = wrap(); if (!w) return;
        if (col) { w.style.setProperty('--grid-color', col); ls.set('editor-grid-color', col); }
    }
    // Aplica las preferencias guardadas (tamaño/color) al cargar.
    function applyGridPrefs() {
        const sz = parseInt(ls.get('editor-grid-size', ''), 10);
        if (!isNaN(sz)) applyGridSize(sz);
        const col = ls.get('editor-grid-color', '');
        if (col) applyGridColor(col);
    }

    function gridIsOn() { const w = wrap(); return !!(w && w.classList.contains('grid-on')); }
    function pagesIsOn() { const c = canvas(); return !!(c && c.getObjects().some((o) => o.isPage)); }

    function renderCanvas() {
        const el = host(); if (!el || single()) return; // sólo si NO hay selección
        const gridOn = gridIsOn();
        const gridSize = parseInt(ls.get('editor-grid-size', String(GRID_DEFAULT)), 10) || GRID_DEFAULT;
        const curCol = ls.get('editor-grid-color', '');
        const sw = GRID_SWATCHES.map((c2) =>
            `<button data-col="${c2}" class="${curCol === c2 ? 'on' : ''}" style="background:${c2}" title="Color de cuadrícula"></button>`).join('');
        el.innerHTML =
            '<div class="gsec"><p class="ghd">Cuadrícula</p>' +
                `<label class="gtog"><input type="checkbox" id="ne-c-grid"${gridOn ? ' checked' : ''}> Mostrar cuadrícula</label>` +
                `<div class="gnum">Tamaño <input type="number" id="ne-c-gsize" min="4" max="200" value="${gridSize}"> px</div>` +
                `<div class="gsw">${sw}<input type="color" id="ne-c-gcol" title="Color personalizado"></div>` +
            '</div>' +
            '<div class="gsec"><p class="ghd">Vista de página</p>' +
                `<label class="gtog"><input type="checkbox" id="ne-c-pages"${pagesIsOn() ? ' checked' : ''}> Mostrar hojas</label>` +
            '</div>' +
            (NE.guides ? '<div class="gsec"><p class="ghd">Alineación</p>' +
                `<label class="gtog"><input type="checkbox" id="ne-c-guides"${NE.guides.isEnabled() ? ' checked' : ''}> Guías de alineación (snap)</label>` +
            '</div>' : '');

        const grid = document.getElementById('ne-c-grid');
        if (grid) grid.addEventListener('change', () => call('toggleGrid', grid.checked));
        const gs = document.getElementById('ne-c-gsize');
        if (gs) { const commit = () => applyGridSize(parseInt(gs.value, 10) || GRID_DEFAULT);
            gs.addEventListener('change', commit); gs.addEventListener('keydown', (e) => { if (e.key === 'Enter') gs.blur(); }); }
        el.querySelectorAll('.gsw button[data-col]').forEach((b) => b.addEventListener('click', () => {
            applyGridColor(b.getAttribute('data-col')); renderCanvas();
        }));
        const gc = document.getElementById('ne-c-gcol');
        if (gc) gc.addEventListener('input', () => { applyGridColor(gc.value); });
        const pg = document.getElementById('ne-c-pages');
        if (pg) pg.addEventListener('change', () => call('togglePages', pg.checked));
        const gu = document.getElementById('ne-c-guides');
        if (gu && NE.guides) gu.addEventListener('change', () => NE.guides.setEnabled(gu.checked));
    }

    // ── Eventos del canvas ───────────────────────────────────────────────────────
    const single = () => { const c = canvas(); const a = c && c.getActiveObject(); return a && a.type !== 'activeSelection' ? a : null; };
    const c = canvas();
    if (c) {
        const onSel = () => render(single());
        c.on('selection:created', onSel);
        c.on('selection:updated', onSel);
        c.on('selection:cleared', () => renderCanvas());
        // Refrescar valores en vivo mientras se manipula el objeto seleccionado.
        ['object:moving', 'object:scaling', 'object:rotating'].forEach((ev) =>
            c.on(ev, (opt) => { const t = opt && opt.target; if (t && t === single()) refreshValues(t); }));
        c.on('object:modified', (opt) => { const t = opt && opt.target; if (t && t === single()) render(t); });
    }

    applyGridPrefs();          // respeta tamaño/color guardados al cargar
    if (!single()) renderCanvas(); // estado inicial: sin selección → props del canvas

    NE.rightpanel = { render, refreshValues, renderCanvas };
    return NE.rightpanel;
}
