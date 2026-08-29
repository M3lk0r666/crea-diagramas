// network-editor/commands.js
// ─────────────────────────────────────────────────────────────────────────────
// Command registry (F-UI2). Cada acción del editor = un comando con id, etiqueta,
// atajo (informativo), y opcionalmente enabled()/checked(). La barra de menús, la
// toolbar y (más adelante) el menú contextual invocan el MISMO comando por id.
//
// Los comandos envuelven funciones que YA existen: globales del monolito (save,
// undo, deleteSelected, …) y NE.ui (zoom/pantalla completa). No duplian lógica ni
// atajos de teclado (el monolito ya maneja Ctrl+S/Z/Y/D/A) → sólo muestran el atajo.
// ─────────────────────────────────────────────────────────────────────────────

export function createCommands(NE) {
    const canvas = () => NE.state && NE.state.canvas;
    const hasSel = () => { const c = canvas(); return !!(c && c.getActiveObject()); };
    const call = (name, ...args) => {
        const f = window[name];
        if (typeof f === 'function') return f(...args);
        console.warn('[NE] comando no disponible:', name);
    };
    const chk = (id) => { const e = document.getElementById(id); return !!(e && e.checked); };
    // Un panel (sidebar / props-panel) está visible si NO tiene la clase hidden-panel.
    const panelVisible = (id) => { const e = document.getElementById(id); return !!(e && !e.classList.contains('hidden-panel')); };
    const toggleChk = (id, fn) => { const e = document.getElementById(id); if (!e) return; e.checked = !e.checked; call(fn, e.checked); };
    const url = (k) => (NE.boot && NE.boot[k]) || '';

    // ── Bloqueo (F-CTX, por ahora sólo de sesión: no se persiste al guardar) ──
    const isLocked = (o) => !!(o && o.__locked);
    function setLocked(o, on) {
        if (!o) return;
        if (on) { o.__prevControls = o.hasControls; o.__prevLockR = o.lockRotation; }
        o.__locked = on;
        o.lockMovementX = on; o.lockMovementY = on;
        o.lockScalingX = on; o.lockScalingY = on;
        o.lockRotation = on ? true : (o.__prevLockR || false);
        o.hasControls = on ? false : (o.__prevControls !== undefined ? o.__prevControls : true);
        o.setCoords && o.setCoords();
    }
    function lockTargets() { // objeto activo o los de una selección múltiple
        const c = canvas(); if (!c) return [];
        const a = c.getActiveObject(); if (!a) return [];
        return a.type === 'activeSelection' ? a.getObjects() : [a];
    }
    function toggleLock() {
        const c = canvas(); const list = lockTargets(); if (!list.length) return;
        const anyUnlocked = list.some((o) => !isLocked(o));
        list.forEach((o) => setLocked(o, anyUnlocked)); // si hay alguno sin bloquear → bloquea todos; si todos bloqueados → desbloquea
        c.discardActiveObject(); c.requestRenderAll(); call('pushHistory');
    }
    const orderStep = (fn) => { const c = canvas(); const o = c && c.getActiveObject(); if (!o) return; c[fn](o); if (fn === 'sendBackwards') c.getObjects().filter((e) => e.isEdge).forEach((e) => c.sendToBack(e)); c.requestRenderAll(); call('pushHistory'); };

    const registry = {
        // Archivo
        save:         { label: 'Guardar', shortcut: 'Ctrl+S', run: () => call('save') },
        exportPng:    { label: 'PNG (transparente)', run: () => call('exportPng') },
        exportJpeg:   { label: 'JPEG (fondo blanco)', run: () => call('exportJpeg') },
        exportSvg:    { label: 'SVG', run: () => call('exportSvg') },
        exportPdf:    { label: 'PDF por hojas…', run: () => call('exportPdfPages') },
        exportRegion: { label: 'Región…', run: () => call('startFrameMode') },
        titleBlock:   { label: 'Encabezado del PDF…', run: () => call('openTitleBlock') },
        view3d:       { label: 'Ver en 3D', run: () => { const u = url('iso3dUrl'); if (u) window.open(u, '_blank', 'noopener'); } },
        back:         { label: 'Volver al listado', run: () => { const u = url('indexUrl'); if (u) window.location.href = u; } },

        // Editar
        undo:      { label: 'Deshacer', shortcut: 'Ctrl+Z', run: () => call('undo') },
        redo:      { label: 'Rehacer', shortcut: 'Ctrl+Y', run: () => call('redo') },
        duplicate: { label: 'Duplicar', shortcut: 'Ctrl+D', enabled: hasSel, run: () => call('duplicateActive') },
        del:       { label: 'Eliminar', shortcut: 'Supr', enabled: hasSel, run: () => call('deleteSelected') },
        selectAll: { label: 'Seleccionar todo', shortcut: 'Ctrl+A', run: () => call('selectAllObjects') },

        // Vista
        zoomIn:    { label: 'Acercar', run: () => NE.ui && NE.ui.zoomBy(1.2) },
        zoomOut:   { label: 'Alejar', run: () => NE.ui && NE.ui.zoomBy(1 / 1.2) },
        zoomReset: { label: 'Restablecer zoom (100%)', run: () => NE.ui && NE.ui.zoomReset() },
        fit:       { label: 'Ajustar a contenido', run: () => call('fitToContent') },
        grid:      { label: 'Cuadrícula', checked: () => chk('grid-check'), run: () => toggleChk('grid-check', 'toggleGrid') },
        pages:     { label: 'Hojas (Carta)', checked: () => chk('pages-check'), run: () => toggleChk('pages-check', 'togglePages') },
        leftPanel: { label: 'Panel izquierdo', checked: () => panelVisible('sidebar'), run: () => call('toggleSidebar') },
        rightPanel:{ label: 'Panel derecho', checked: () => panelVisible('props-panel'), run: () => call('toggleProps') },
        fullscreen:{ label: 'Pantalla completa', checked: () => !!(document.fullscreenElement || document.webkitFullscreenElement), run: () => NE.ui && NE.ui.toggleFullscreen() },

        // Organizar / orden
        front:      { label: 'Traer al frente', enabled: hasSel, run: () => call('bringActiveFront') },
        sendBack:   { label: 'Enviar al fondo', enabled: hasSel, run: () => call('sendActiveBack') },
        forward:    { label: 'Hacia adelante', enabled: hasSel, run: () => orderStep('bringForward') },
        backward:   { label: 'Hacia atrás', enabled: hasSel, run: () => orderStep('sendBackwards') },
        lock:       { label: 'Bloquear/Desbloquear', enabled: hasSel, run: toggleLock },
        movePorts:  { label: 'Editar puntos', enabled: () => { const o = canvas() && canvas().getActiveObject(); return !!(o && (o.nodeType === 'switch' || o.elementType === 'entity' || o.elementType === 'device')); }, run: () => call('togglePortEdit') },
        treeLayout: { label: 'Ordenar en árbol…', run: () => call('showModal', 'topo-modal') },
        gridLayout: { label: 'Acomodo en cuadrícula', run: () => call('autoLayout') },

        // Ayuda
        help:      { label: 'Atajos y cómo moverte', shortcut: '?', run: () => call('showModal', 'help-modal') },
    };

    const api = {
        run(id) { const c = registry[id]; if (!c) return; if (c.enabled && !c.enabled()) return; c.run(); },
        get(id) { return registry[id] || null; },
        isEnabled(id) { const c = registry[id]; return !c || !c.enabled || c.enabled(); },
        isChecked(id) { const c = registry[id]; return !!(c && c.checked && c.checked()); },
        isLocked(o) { return isLocked(o); }, // para el label Bloquear/Desbloquear del menú contextual
        register(id, def) { registry[id] = def; }, // para añadir comandos desde otros módulos (clipboard…)
    };
    NE.commands = api;
    return api;
}
