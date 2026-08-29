// network-editor/portmodal.js
// ─────────────────────────────────────────────────────────────────────────────
// Editor de puntos de conexión en VENTANA MODAL (F-PORTS2c / #8), estilo draw.io.
// Muestra el elemento en grande (un CLON en un canvas Fabric) con sus puntos como
// marcas X arrastrables. Herramientas: zoom −/+, ajustar, cuadrícula, añadir (1 o N
// por lado), eliminar (uno o VARIOS seleccionados), campos de posición X/Y (pt y %),
// y Restablecer / Cancelar / Aplicar. Marca azul = punto con conexión (leyenda).
//
// Uniforme para nodos SVG, entidades y devices: los puntos se manejan en COORDS
// LOCALES (lx,ly) y se mapean al preview con la matriz del clon. Al Aplicar:
//   • device → deviceData.connectionPoints=[{id,rx,ry}] → updateDevice
//   • nodo/entidad → ports=[{id,label,ox,oy}] → window.recreateWithPorts
//
// El canvas Fabric se crea PEREZOSAMENTE al abrir (modal visible) y se recalculan
// dimensiones/offset; si se crea oculto, Fabric no dibuja ni mapea el mouse.
// ─────────────────────────────────────────────────────────────────────────────

const CSS = `
.ne-pm-ov{position:fixed;inset:0;z-index:10002;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center}
.ne-pm{width:min(560px,94vw);background:var(--panel-1,#fff);color:var(--text,#1f2937);border:1px solid var(--border-2,#cbd5e1);
  border-radius:12px;box-shadow:0 24px 60px rgba(0,0,0,.35);overflow:hidden;display:flex;flex-direction:column}
.ne-pm-hd{padding:11px 16px;font-weight:700;border-bottom:1px solid var(--border-2,#e5e7eb);display:flex;align-items:center;gap:8px}
.ne-pm-hd .sub{font-weight:400;font-size:12px;color:var(--text-muted,#64748b)}
.ne-pm-stage{padding:14px 16px 6px;display:flex;justify-content:center}
.ne-pm-wrap{border:1px solid var(--border-2,#cbd5e1);border-radius:8px;background:#fff;line-height:0}
.ne-pm-wrap.grid{background-image:linear-gradient(rgba(100,116,139,.18) 1px,transparent 1px),linear-gradient(90deg,rgba(100,116,139,.18) 1px,transparent 1px);background-size:20px 20px}
.ne-pm-legend{display:flex;gap:16px;align-items:center;padding:0 16px 8px;font-size:11px;color:var(--text-muted,#64748b)}
.ne-pm-legend .k{display:inline-flex;align-items:center;gap:5px}
.ne-pm-legend .xm{color:#16A34A;font-weight:800}
.ne-pm-legend .dot{width:11px;height:11px;border-radius:50%;border:2px solid #2563EB;background:rgba(37,99,235,.2);display:inline-block}
.ne-pm-tools{display:flex;align-items:center;gap:6px;padding:0 16px 8px;flex-wrap:wrap}
.ne-pm-tools .tbtn{width:32px;height:30px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--border-2,#cbd5e1);
  border-radius:7px;background:var(--panel-1,#fff);color:var(--text,#1f2937);cursor:pointer;font-size:16px}
.ne-pm-tools .tbtn:hover{background:var(--btn-hover,#eef2ff)}
.ne-pm-tools .tbtn.on{background:#2563EB;border-color:#2563EB;color:#fff}
.ne-pm-tools .sp{flex:1}
.ne-pm-tools .add{display:flex;align-items:center;gap:4px}
.ne-pm-tools .add button{padding:5px 10px;border:1px solid var(--border-2,#cbd5e1);border-radius:7px;background:var(--panel-1,#fff);color:var(--text,#1f2937);cursor:pointer;font-size:13px}
.ne-pm-tools .add button:hover{background:var(--btn-hover,#eef2ff)}
.ne-pm-tools .add input,.ne-pm-tools .add select{padding:4px 6px;border:1px solid var(--border-2,#cbd5e1);border-radius:6px;background:var(--panel-1,#fff);color:var(--text,#1f2937);font-size:13px}
.ne-pm-tools .add input{width:48px}
.ne-pm-pos{display:none;align-items:center;gap:6px;padding:6px 16px 10px;flex-wrap:wrap;font-size:12px;color:var(--text-muted,#64748b);border-top:1px dashed var(--border-2,#e5e7eb);margin-top:2px}
.ne-pm-pos b{color:var(--text,#1f2937)}
.ne-pm-pos input{width:60px;padding:4px 6px;border:1px solid var(--border-2,#cbd5e1);border-radius:6px;background:var(--panel-1,#fff);color:var(--text,#1f2937);font-size:12px}
.ne-pm-ft{display:flex;align-items:center;gap:8px;padding:12px 16px;border-top:1px solid var(--border-2,#e5e7eb)}
.ne-pm-ft .hint{font-size:11px;color:var(--text-muted,#94a3b8);flex:1;line-height:1.4}
.ne-pm-ft button{padding:7px 14px;border:1px solid var(--border-2,#cbd5e1);border-radius:8px;background:var(--panel-1,#fff);color:var(--text,#1f2937);cursor:pointer;font-size:13px}
.ne-pm-ft button:hover{background:var(--btn-hover,#eef2ff)}
.ne-pm-ft .primary{background:#2563EB;border-color:#2563EB;color:#fff}
`;

const CW = 440, CH = 330, PAD = 0.8;

export function createPortModal(NE) {
    const fabric = window.fabric;
    const canvas = () => NE.state && NE.state.canvas;
    const call = (name, ...a) => { const f = window[name]; if (typeof f === 'function') return f(...a); };
    if (!fabric) return;

    if (!document.getElementById('ne-pm-style')) {
        const st = document.createElement('style'); st.id = 'ne-pm-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    const ov = document.createElement('div');
    ov.className = 'ne-pm-ov';
    ov.innerHTML =
        '<div class="ne-pm">' +
            '<div class="ne-pm-hd"><i class="ri-focus-2-line" style="color:#16A34A"></i> Puntos de conexión <span class="sub">arrastra las X · doble clic añade/quita</span></div>' +
            '<div class="ne-pm-stage"><div id="ne-pm-wrap" class="ne-pm-wrap"><canvas id="ne-pm-canvas" width="' + CW + '" height="' + CH + '"></canvas></div></div>' +
            '<div class="ne-pm-legend"><span class="k"><span class="xm">✕</span> punto de conexión</span><span class="k"><span class="dot"></span> punto con conexión (tiene una línea)</span></div>' +
            '<div class="ne-pm-tools">' +
                '<button class="tbtn" data-z="out" title="Alejar"><i class="ri-zoom-out-line"></i></button>' +
                '<button class="tbtn" data-z="in" title="Acercar"><i class="ri-zoom-in-line"></i></button>' +
                '<button class="tbtn" data-fit title="Ajustar"><i class="ri-focus-3-line"></i></button>' +
                '<button class="tbtn" data-grid title="Cuadrícula"><i class="ri-grid-line"></i></button>' +
                '<button class="tbtn" data-del title="Eliminar punto(s) seleccionado(s)"><i class="ri-delete-bin-line"></i></button>' +
                '<span class="sp"></span>' +
                '<span class="add"><button data-add>Añadir</button><input type="number" min="1" max="24" value="1" data-n><select data-side>' +
                    '<option value="left">Izquierda</option><option value="right">Derecha</option><option value="top">Arriba</option><option value="bottom">Abajo</option><option value="center">Centro</option>' +
                '</select></span>' +
            '</div>' +
            '<div class="ne-pm-pos">' +
                '<b>X</b><input type="number" step="0.1" data-xp> pt<input type="number" step="0.1" data-xpc> %' +
                '&nbsp;&nbsp;<b>Y</b><input type="number" step="0.1" data-yp> pt<input type="number" step="0.1" data-ypc> %' +
            '</div>' +
            '<div class="ne-pm-ft"><span class="hint">Arrastra para mover · recuadro = seleccionar varias · Supr borra · doble clic añade/quita · rueda = zoom · <b>Espacio+arrastrar</b> = desplazar.</span>' +
                '<button data-cancel>Cancelar</button><button data-reset>Restablecer</button><button class="primary" data-apply>Aplicar</button></div>' +
        '</div>';
    document.body.appendChild(ov);

    const cvEl = ov.querySelector('#ne-pm-canvas');
    const wrapEl = ov.querySelector('#ne-pm-wrap');
    const posRow = ov.querySelector('.ne-pm-pos');
    let pcanvas = null, target = null, clone = null, S = 1, snapshot = null, spaceDown = false;

    // ── Geometría (clon ↔ local) ────────────────────────────────────────────────
    const M = () => clone.calcTransformMatrix();
    const toPreview = (lx, ly) => fabric.util.transformPoint({ x: lx, y: ly }, M());
    const toLocal = (px, py) => fabric.util.transformPoint({ x: px, y: py }, fabric.util.invertTransform(M()));
    const elemWH = () => ({ W: (target && target.deviceW) || (clone && clone.width) || 1, H: (target && target.deviceH) || (clone && clone.height) || 1 });

    function makeMarker(lx, ly, pid, plabel, connected) {
        const s = 2.5; // X de ~5px; el aro de agarre invisible es mayor para poder tomarla
        const parts = [new fabric.Circle({ radius: 8, fill: 'rgba(22,163,74,0.001)', originX: 'center', originY: 'center', left: 0, top: 0 })];
        if (connected) parts.push(new fabric.Circle({ radius: 4, fill: 'rgba(37,99,235,0.20)', stroke: '#2563EB', strokeWidth: 1.25, originX: 'center', originY: 'center', left: 0, top: 0 }));
        parts.push(new fabric.Path(`M ${-s} ${-s} L ${s} ${s} M ${-s} ${s} L ${s} ${-s}`,
            { stroke: '#16A34A', strokeWidth: 1.75, fill: '', strokeLineCap: 'round', originX: 'center', originY: 'center', left: 0, top: 0 }));
        const m = new fabric.Group(parts, { originX: 'center', originY: 'center', hasControls: false, hasBorders: true, borderColor: '#2563EB', hoverCursor: 'move' });
        m.isMarker = true; m.lx = lx; m.ly = ly; m.pid = pid || null; m.plabel = plabel || ''; m.connected = !!connected;
        const p = toPreview(lx, ly); m.set({ left: p.x, top: p.y }); m.setCoords();
        return m;
    }
    const markers = () => pcanvas.getObjects().filter((o) => o.isMarker);
    const usedSet = () => (window.usedPortIds && target) ? window.usedPortIds(target) : new Set();

    function fitScale() { const bw = clone.width || 1, bh = clone.height || 1; return Math.max(0.1, Math.min(CW * PAD / bw, CH * PAD / bh)); }
    // Coloca el clon a escala base (fit) y centrado, y posiciona las X. El zoom/pan
    // posteriores usan el VIEWPORT del canvas (no re-escalan el clon), así el zoom es
    // hacia el cursor/punto y se puede desplazar (pan) para llegar a los bordes.
    function layoutClone() {
        if (!clone) return;
        clone.set({ scaleX: S, scaleY: S }); clone.setCoords();
        pcanvas.centerObject(clone); clone.setCoords();
        markers().forEach((m) => { const p = toPreview(m.lx, m.ly); m.set({ left: p.x, top: p.y }); m.setCoords(); });
        pcanvas.requestRenderAll();
    }
    function zoomAbout(pt, factor) {
        if (!pcanvas) return;
        let z = pcanvas.getZoom() * factor;
        z = Math.max(0.25, Math.min(8, z));
        pcanvas.zoomToPoint(pt, z);
    }
    function resetView() { if (pcanvas) { pcanvas.setViewportTransform([1, 0, 0, 1, 0, 0]); pcanvas.requestRenderAll(); } }

    // ── Campos de posición X/Y (pt y %) del punto seleccionado ───────────────────
    const activeMarker = () => { const a = pcanvas && pcanvas.getActiveObject(); return (a && a.isMarker) ? a : null; };
    function updatePosFields() {
        const m = activeMarker();
        if (!m || !clone) { posRow.style.display = 'none'; return; }
        posRow.style.display = 'flex';
        const { W, H } = elemWH();
        const r1 = (v) => Math.round(v * 10) / 10;
        ov.querySelector('[data-xp]').value = r1(m.lx);
        ov.querySelector('[data-yp]').value = r1(m.ly);
        ov.querySelector('[data-xpc]').value = r1((m.lx / W + 0.5) * 100);
        ov.querySelector('[data-ypc]').value = r1((m.ly / H + 0.5) * 100);
    }
    function applyPosField(which) {
        const m = activeMarker(); if (!m) return;
        const { W, H } = elemWH();
        const val = (sel) => parseFloat(ov.querySelector(sel).value) || 0;
        if (which === 'xp') m.lx = val('[data-xp]');
        else if (which === 'yp') m.ly = val('[data-yp]');
        else if (which === 'xpc') m.lx = (val('[data-xpc]') / 100 - 0.5) * W;
        else if (which === 'ypc') m.ly = (val('[data-ypc]') / 100 - 0.5) * H;
        const p = toPreview(m.lx, m.ly); m.set({ left: p.x, top: p.y }); m.setCoords();
        pcanvas.requestRenderAll(); updatePosFields();
    }

    // ── Canvas Fabric (perezoso) ─────────────────────────────────────────────────
    function ensureCanvas() {
        if (pcanvas) return pcanvas;
        pcanvas = new fabric.Canvas(cvEl, { selection: true, selectionColor: 'rgba(37,99,235,.08)', selectionBorderColor: '#2563EB', selectionLineWidth: 1 });
        // Al mover (una o varias X) recalcular lx,ly de TODAS desde su matriz absoluta.
        pcanvas.on('object:moving', () => {
            if (!clone) return;
            markers().forEach((m) => { const mm = m.calcTransformMatrix(); const loc = toLocal(mm[4], mm[5]); m.lx = loc.x; m.ly = loc.y; });
            updatePosFields();
        });
        pcanvas.on('mouse:dblclick', (opt) => {
            if (!clone) return;
            const m = opt.target;
            if (m && m.isMarker) { pcanvas.remove(m); pcanvas.requestRenderAll(); updatePosFields(); return; }
            const p = pcanvas.getPointer(opt.e); const loc = toLocal(p.x, p.y);
            const nm = makeMarker(loc.x, loc.y, null, '', false);
            pcanvas.add(nm); pcanvas.setActiveObject(nm); pcanvas.requestRenderAll(); updatePosFields();
        });
        pcanvas.on('selection:created', updatePosFields);
        pcanvas.on('selection:updated', updatePosFields);
        pcanvas.on('selection:cleared', updatePosFields);
        // Rueda = zoom hacia el cursor
        pcanvas.on('mouse:wheel', (opt) => {
            zoomAbout({ x: opt.e.offsetX, y: opt.e.offsetY }, Math.pow(0.999, opt.e.deltaY));
            opt.e.preventDefault(); opt.e.stopPropagation();
        });
        // Espacio + arrastrar = desplazar (pan) el lienzo del preview
        let panning = false, panLast = null;
        pcanvas.on('mouse:down', (opt) => { if (spaceDown) { panning = true; panLast = { x: opt.e.clientX, y: opt.e.clientY }; pcanvas.setCursor('grabbing'); } });
        pcanvas.on('mouse:move', (opt) => {
            if (!panning) return;
            const e = opt.e; const vpt = pcanvas.viewportTransform.slice();
            vpt[4] += e.clientX - panLast.x; vpt[5] += e.clientY - panLast.y;
            panLast = { x: e.clientX, y: e.clientY };
            pcanvas.setViewportTransform(vpt);
        });
        pcanvas.on('mouse:up', () => { if (panning) { panning = false; pcanvas.setCursor(spaceDown ? 'grab' : 'default'); } });
        return pcanvas;
    }

    function build(o) {
        target = o;
        pcanvas.clear();
        clone = null;
        snapshot = (o._portPos || []).map((p) => ({ id: p.id, label: p.label || '', lx: p.lx, ly: p.ly }));
        try {
            o.clone((cl) => {
                clone = cl;
                clone.set({ selectable: false, evented: false, opacity: 0.96, angle: 0, flipX: false, flipY: false });
                pcanvas.add(clone);
                S = fitScale();
                const used = usedSet();
                snapshot.forEach((p) => pcanvas.add(makeMarker(p.lx, p.ly, p.id, p.label, p.id && used.has(p.id))));
                layoutClone();
                resetView(); // arranca sin zoom/pan
                pcanvas.renderAll();
                updatePosFields();
            });
        } catch (e) { console.error('[NE] portModal clone error', e); }
    }

    function addPoints(n, side) {
        if (!clone) return;
        const bw = clone.width || 1, bh = clone.height || 1, hx = bw / 2, hy = bh / 2;
        let last = null;
        for (let i = 0; i < n; i++) {
            const t = n > 1 ? (i + 1) / (n + 1) : 0.5;
            let lx = 0, ly = 0;
            if (side === 'left') { lx = -hx; ly = -hy + t * bh; }
            else if (side === 'right') { lx = hx; ly = -hy + t * bh; }
            else if (side === 'top') { ly = -hy; lx = -hx + t * bw; }
            else if (side === 'bottom') { ly = hy; lx = -hx + t * bw; }
            else { lx = (t - 0.5) * bw * 0.4; ly = 0; }
            last = makeMarker(lx, ly, null, '', false); pcanvas.add(last);
        }
        if (last && n === 1) pcanvas.setActiveObject(last);
        pcanvas.requestRenderAll(); updatePosFields();
    }

    function delSelected() {
        if (!pcanvas) return;
        const act = pcanvas.getActiveObjects().filter((a) => a.isMarker);
        if (!act.length) return;
        act.forEach((a) => pcanvas.remove(a));
        pcanvas.discardActiveObject();
        pcanvas.requestRenderAll(); updatePosFields();
    }

    function apply() {
        if (!target) { close(); return; }
        const pts = markers().map((m) => ({ id: m.pid, label: m.plabel, lx: m.lx, ly: m.ly }));
        const o = target, c = canvas();
        if (o.elementType === 'device') {
            const w = o.deviceW || 1, h = o.deviceH || 1;
            o.deviceData.connectionPoints = pts.map((p, i) => ({ id: p.id || ('c' + Date.now() + i), rx: p.lx / w, ry: p.ly / h }));
            window.__neDeviceRebuild = true;
            const ng = (NE.shapes && NE.shapes.updateDevice) ? NE.shapes.updateDevice(c, o, {}) : null;
            window.__neDeviceRebuild = false;
            if (ng) { call('refreshAllEdges'); call('updateUsedPortDots', ng); c.setActiveObject(ng); }
            call('pushHistory');
        } else {
            const cen = o._portCenter || { cx: 0, cy: 0 };
            const ports = pts.map((p, i) => ({ id: p.id || ('port_' + Date.now() + '_' + i), label: p.label || '', ox: p.lx - cen.cx, oy: p.ly - cen.cy }));
            call('recreateWithPorts', o, ports);
        }
        c && c.requestRenderAll();
        close();
    }

    function resetPoints() {
        if (!pcanvas) return;
        markers().forEach((m) => pcanvas.remove(m));
        const used = usedSet();
        (snapshot || []).forEach((p) => pcanvas.add(makeMarker(p.lx, p.ly, p.id, p.label, p.id && used.has(p.id))));
        pcanvas.discardActiveObject();
        pcanvas.requestRenderAll(); updatePosFields();
    }

    // ── Botones / campos ─────────────────────────────────────────────────────────
    ov.querySelector('[data-z="in"]').addEventListener('click', () => zoomAbout({ x: CW / 2, y: CH / 2 }, 1.2));
    ov.querySelector('[data-z="out"]').addEventListener('click', () => zoomAbout({ x: CW / 2, y: CH / 2 }, 1 / 1.2));
    ov.querySelector('[data-fit]').addEventListener('click', () => { if (!clone) return; S = fitScale(); layoutClone(); resetView(); });
    const gridBtn = ov.querySelector('[data-grid]');
    gridBtn.addEventListener('click', () => { wrapEl.classList.toggle('grid'); gridBtn.classList.toggle('on', wrapEl.classList.contains('grid')); });
    ov.querySelector('[data-del]').addEventListener('click', delSelected);
    ov.querySelector('[data-add]').addEventListener('click', () => {
        const n = Math.max(1, Math.min(24, parseInt(ov.querySelector('[data-n]').value, 10) || 1));
        addPoints(n, ov.querySelector('[data-side]').value);
    });
    [['[data-xp]', 'xp'], ['[data-yp]', 'yp'], ['[data-xpc]', 'xpc'], ['[data-ypc]', 'ypc']].forEach(([sel, key]) => {
        const inp = ov.querySelector(sel);
        inp.addEventListener('change', () => applyPosField(key));
        inp.addEventListener('keydown', (e) => { if (e.key === 'Enter') inp.blur(); });
    });
    ov.querySelector('[data-apply]').addEventListener('click', apply);
    ov.querySelector('[data-reset]').addEventListener('click', resetPoints);
    ov.querySelector('[data-cancel]').addEventListener('click', close);
    // NO cerrar al hacer clic fuera del modal: sólo Cancelar / Aplicar (o Esc).
    document.addEventListener('keydown', (e) => {
        if (ov.style.display !== 'flex') return;
        const tag = (e.target.tagName || '').toLowerCase();
        if (e.key === 'Escape') close();
        else if ((e.key === 'Delete' || e.key === 'Backspace') && tag !== 'input') delSelected();
        else if (e.code === 'Space' && tag !== 'input' && !spaceDown) {
            spaceDown = true; e.preventDefault();
            if (pcanvas) { pcanvas.selection = false; pcanvas.defaultCursor = 'grab'; pcanvas.setCursor('grab'); }
        }
    });
    document.addEventListener('keyup', (e) => {
        if (e.code === 'Space' && spaceDown) {
            spaceDown = false;
            if (pcanvas) { pcanvas.selection = true; pcanvas.defaultCursor = 'default'; pcanvas.setCursor('default'); }
        }
    });

    function open(o) {
        if (!o || !(o.nodeType === 'switch' || o.elementType === 'entity' || o.elementType === 'device')) return;
        ov.style.display = 'flex';
        ensureCanvas();
        requestAnimationFrame(() => {
            pcanvas.setDimensions({ width: CW, height: CH });
            pcanvas.calcOffset();
            build(o);
        });
    }
    function close() { ov.style.display = 'none'; spaceDown = false; if (pcanvas) { pcanvas.clear(); pcanvas.selection = true; pcanvas.defaultCursor = 'default'; } clone = null; target = null; posRow.style.display = 'none'; }

    if (NE.commands) {
        NE.commands.register('portsModal', {
            label: 'Editor de puntos…',
            enabled: () => { const o = canvas() && canvas().getActiveObject(); return !!(o && (o.nodeType === 'switch' || o.elementType === 'entity' || o.elementType === 'device')); },
            run: () => { const o = canvas() && canvas().getActiveObject(); open(o); },
        });
    }

    NE.portModal = { open };
    return NE.portModal;
}
