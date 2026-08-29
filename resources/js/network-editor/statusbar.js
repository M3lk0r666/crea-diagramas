// network-editor/statusbar.js
// ─────────────────────────────────────────────────────────────────────────────
// Barra de estado inferior (F-DER #16 + extras). Muestra, de forma modular:
//   • Izquierda: pista contextual / info de la selección (nombre y tipo del elemento,
//     "clic derecho para más opciones"; nº de elementos si es selección múltiple;
//     atajos útiles cuando no hay nada seleccionado).
//   • Derecha: coordenadas del cursor · Nodos · Shapes · Conexiones · Capa · Zoom%.
// El Blade sólo aporta el contenedor `<div id="ne-statusbar">` (markup); toda la
// lógica vive aquí. En el futuro, las pestañas de páginas (F-PAGES) irán a la izquierda.
// ─────────────────────────────────────────────────────────────────────────────

const CSS = `
#ne-statusbar{height:34px;flex-shrink:0;display:flex;align-items:center;justify-content:space-between;gap:14px;
  padding:0 14px;font-size:12.5px;color:var(--text-muted,#64748b);background:var(--panel-2,#f8fafc);
  border-top:1px solid var(--border-2,#e5e7eb);user-select:none;white-space:nowrap;overflow:hidden}
#ne-statusbar i{font-size:15px}
#ne-statusbar .sb-left{display:flex;align-items:center;gap:6px;min-width:0;overflow:hidden;text-overflow:ellipsis}
#ne-statusbar .sb-left b{color:var(--text,#1f2937)}
#ne-statusbar .sb-right{display:flex;align-items:center;gap:12px;flex-shrink:0}
#ne-statusbar .sb-i{display:inline-flex;align-items:center;gap:5px}
#ne-statusbar .sb-i b{color:var(--text,#1f2937);font-weight:700}
#ne-statusbar .sb-sep{width:1px;height:18px;background:var(--border-2,#cbd5e1);display:inline-block}
#ne-statusbar .sb-div{color:var(--border-2,#cbd5e1);margin:0 2px}
#ne-statusbar .sb-act{color:#2563EB;cursor:pointer}
#ne-statusbar .sb-act:hover{text-decoration:underline}
#ne-statusbar .sb-zoom{cursor:pointer;padding:2px 8px;border-radius:6px}
#ne-statusbar .sb-zoom:hover{background:var(--btn-hover,#eef2ff)}
`;

export function createStatusBar(NE) {
    const canvas = NE.state && NE.state.canvas;
    const bar = document.getElementById('ne-statusbar');
    if (!canvas || !bar) return;

    if (!document.getElementById('ne-sb-style')) {
        const st = document.createElement('style'); st.id = 'ne-sb-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    bar.innerHTML =
        '<div class="sb-left"><span id="sb-hint"></span></div>' +
        '<div class="sb-right">' +
            '<span id="sb-cursor" class="sb-i" title="Posición del cursor">x: 0, y: 0</span>' +
            '<span class="sb-sep"></span>' +
            '<span class="sb-i" title="Nodos"><i class="ri-computer-line"></i> <b id="sb-nodes">0</b></span>' +
            '<span class="sb-i" title="Shapes"><i class="ri-router-line"></i> <b id="sb-devices">0</b></span>' +
            '<span class="sb-i" title="Conexiones"><i class="ri-share-line"></i> <b id="sb-edges">0</b></span>' +
            '<span class="sb-sep"></span>' +
            '<span class="sb-i" title="Capa activa"><i class="ri-stack-line"></i> <b id="sb-layer">—</b></span>' +
            '<span class="sb-sep"></span>' +
            '<span id="sb-zoom" class="sb-i sb-zoom" title="Zoom (clic = 100%)">100%</span>' +
        '</div>';

    const set = (id, v) => { const el = document.getElementById(id); if (el && el.textContent !== String(v)) el.textContent = v; };

    function counts() {
        let n = 0, d = 0, e = 0;
        canvas.getObjects().forEach((o) => {
            if (o.nodeType === 'switch') n++;
            else if (o.elementType === 'device') d++;
            else if (o.isEdge) e++;
        });
        set('sb-nodes', n); set('sb-devices', d); set('sb-edges', e);
    }
    let lastZoom = -1;
    function zoom() { const z = Math.round((canvas.getZoom() || 1) * 100); if (z !== lastZoom) { lastZoom = z; set('sb-zoom', z + '%'); } }
    function layerName() {
        // La capa activa vive en un `let` del Blade; la leemos del DOM (fila activa).
        const row = document.querySelector('#layers-list .layer-row.active .lname');
        set('sb-layer', (row && row.textContent.trim()) || '—');
    }
    function labelOf(o) {
        if (o.nodeType === 'switch') return (o.nodeData && o.nodeData.label) || 'Nodo';
        if (o.elementType === 'device') return (o.deviceData && o.deviceData.label) || 'Shape';
        if (o.elementType === 'entity') return (o.entityData && o.entityData.name) || 'Entidad';
        if (o.isEdge) return 'Conexión';
        if (o.elementType === 'vlanTable') return 'Tabla VLAN';
        if (o.elementType === 'infoBox') return 'Info Box';
        if (o.elementType === 'legend') return 'Leyenda';
        if (o.isFreeLabel) return 'Texto';
        return 'Elemento';
    }
    function hint() {
        const el = document.getElementById('sb-hint'); if (!el) return;
        const a = canvas.getActiveObject();
        if (!a) {
            el.innerHTML = '<i class="ri-lightbulb-flash-line"></i> Rueda = zoom · Espacio+arrastrar = mover · clic derecho = menú';
        } else if (a.type === 'activeSelection') {
            el.innerHTML = `<i class="ri-checkbox-multiple-blank-line"></i> <b>${a.getObjects().length}</b> elementos seleccionados · clic derecho para más opciones`;
        } else {
            const esc = (s) => String(s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
            el.innerHTML = `<i class="ri-focus-3-line"></i> <b>${esc(labelOf(a))}</b> — clic derecho para más opciones ` +
                `<span class="sb-div">|</span> <span class="sb-act" id="sb-edit">Editar en el panel</span>`;
            const be = document.getElementById('sb-edit');
            if (be) be.addEventListener('click', focusProps);
        }
    }
    // Asegura el panel derecho visible y enfoca el primer campo del inspector.
    function focusProps() {
        const panel = document.getElementById('props-panel');
        if (panel && panel.classList.contains('hidden-panel') && NE.commands && NE.commands.run) NE.commands.run('rightPanel');
        const inp = document.querySelector('#props-body input, #props-body select');
        if (inp) { inp.focus(); if (inp.select) inp.select(); }
    }

    // ── Eventos ──────────────────────────────────────────────────────────────────
    canvas.on('object:added', counts);
    canvas.on('object:removed', counts);
    canvas.on('selection:created', hint);
    canvas.on('selection:updated', hint);
    canvas.on('selection:cleared', hint);
    canvas.on('after:render', zoom);
    canvas.on('mouse:move', (opt) => {
        const p = canvas.getPointer(opt.e);
        set('sb-cursor', 'x: ' + Math.round(p.x) + ', y: ' + Math.round(p.y));
    });
    // La capa puede cambiar sin evento de canvas → refresco ligero al hacer clic/soltar.
    document.addEventListener('click', layerName, true);
    canvas.on('mouse:up', layerName);
    if (NE.bus) NE.bus.on('canvas:restored', () => { counts(); layerName(); });

    // Clic en el zoom = 100%
    const zbtn = document.getElementById('sb-zoom');
    if (zbtn) zbtn.addEventListener('click', () => { if (NE.ui && NE.ui.zoomReset) NE.ui.zoomReset(); else { canvas.setZoom(1); canvas.requestRenderAll(); } });

    counts(); zoom(); hint(); layerName();

    NE.statusbar = { counts, zoom, hint, layerName };
    return NE.statusbar;
}
