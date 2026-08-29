// network-editor/groups.js
// ─────────────────────────────────────────────────────────────────────────────
// Agrupar / Desagrupar (F-CTX #20) como grupo "SUAVE" por groupId compartido, sin
// contenedores Fabric (que romperían la serialización plana). Al seleccionar un
// miembro, la selección se expande a todo el grupo → se mueven/borran juntos.
//
// Persistencia GRATIS para nodos/entidades/devices: el groupId se guarda dentro de
// su data (nodeData/entityData/deviceData), que ya se serializa por spread. Para
// anotaciones/texto (sin data-object) el grupo es sólo de sesión (se anota abajo).
// ─────────────────────────────────────────────────────────────────────────────

export function createGroups(NE) {
    const fabric = window.fabric;
    const canvas = () => NE.state && NE.state.canvas;
    const call = (name, ...a) => { const f = window[name]; if (typeof f === 'function') return f(...a); };

    const getGid = (o) => (o && ((o.nodeData && o.nodeData.groupId) || (o.entityData && o.entityData.groupId) ||
        (o.deviceData && o.deviceData.groupId) || o.__groupId)) || '';
    const setGid = (o, id) => {
        if (!o) return;
        if (o.nodeData) o.nodeData.groupId = id;          // persiste (spread)
        else if (o.entityData) o.entityData.groupId = id; // persiste (data:)
        else if (o.deviceData) o.deviceData.groupId = id; // persiste (spread)
        else o.__groupId = id;                            // sólo sesión (anotaciones/texto)
    };
    const groupable = (o) => o && o.evented !== false && !o.isHandle && !o.isPortHandle && !o.isPort &&
        !o.isPage && !o.isAnchorLine && o.elementType !== 'badge' && !o.isEdge;
    const selObjs = () => { const c = canvas(); const a = c && c.getActiveObject(); if (!a) return []; return a.type === 'activeSelection' ? a.getObjects() : [a]; };

    function styleGroupSelection(sel) {
        // Contorno punteado azul para indicar que es un grupo (#4).
        sel.set({ borderColor: '#2563EB', borderDashArray: [4, 4], borderScaleFactor: 2, cornerColor: '#2563EB', cornerStrokeColor: '#1e40af', transparentCorners: false });
    }
    function reselect(objs) {
        const c = canvas(); if (!c || !objs.length) return;
        c.discardActiveObject();
        if (objs.length === 1) { c.setActiveObject(objs[0]); c.requestRenderAll(); return; }
        const sel = new fabric.ActiveSelection(objs, { canvas: c });
        styleGroupSelection(sel);
        c.setActiveObject(sel); c.requestRenderAll();
    }

    function group() {
        const objs = selObjs().filter(groupable);
        if (objs.length < 2) return;
        const gid = 'grp_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 6);
        objs.forEach((o) => setGid(o, gid));
        call('pushHistory');
        reselect(objs);
    }
    function ungroup() {
        const gids = new Set(selObjs().map(getGid).filter(Boolean));
        if (!gids.size) return;
        canvas().getObjects().forEach((o) => { if (gids.has(getGid(o))) setGid(o, ''); });
        call('pushHistory');
    }

    // Recalcula los enlaces que tocan a los miembros de una selección múltiple, para
    // que sigan al grupo al mover/escalar (los que están DENTRO de la selección los
    // mueve Fabric; sólo recalculamos los de fuera → sin doble transform). #1/#2.
    function refreshGroupEdges(sel) {
        const c = canvas(); if (!c || !sel || sel.type !== 'activeSelection') return;
        const members = sel.getObjects();
        const inSel = new Set(members);
        const ids = new Set(members.filter((o) => o.connId).map((o) => o.connId));
        if (!ids.size) return;
        c.getObjects().forEach((e) => {
            if (!e.isEdge || inSel.has(e)) return;
            const m = e.edgeMeta || {};
            if (ids.has(m.fromId) || ids.has(m.toId)) { if (typeof window.updateEdgeGeom === 'function') window.updateEdgeGeom(e); }
        });
        c.requestRenderAll();
    }

    // Miembros (mismo groupId) de un objeto, incluido él mismo.
    function membersOf(o) {
        const gid = getGid(o); if (!gid) return [o ? [o] : [], gid];
        const c = canvas(); if (!c) return [[o], gid];
        return [c.getObjects().filter((x) => getGid(x) === gid), gid];
    }
    // Mueve un nodo/entidad/device y recalcula sus enlaces.
    function nudge(o, dx, dy) {
        o.set({ left: o.left + dx, top: o.top + dy });
        o.setCoords();
        if (o.connId && typeof window.updateEdgesForNode === 'function') window.updateEdgesForNode(o);
    }

    // ── Modelo de interacción ROBUSTO ───────────────────────────────────────────
    // Nada de auto-expandir la selección durante el arrastre (eso provocaba saltos
    // erráticos). En su lugar:
    //   • Arrastrar un miembro suelto → sus hermanos se mueven por el MISMO delta
    //     (sin cambiar la selección). Se ven y comportan como un grupo.
    //   • Un CLIC puro (sin arrastre) sobre un miembro → expande la selección a todo
    //     el grupo, mostrando el contorno azul punteado (#4) para escalar/rotar juntos.
    let drag = null; // { obj, lastLeft, lastTop, siblings }
    let downPt = null; // punto de mousedown (para distinguir clic de arrastre)

    if (NE.commands) {
        NE.commands.register('group',   { label: 'Agrupar', shortcut: 'Ctrl+G', enabled: () => selObjs().filter(groupable).length >= 2, run: group });
        NE.commands.register('ungroup', { label: 'Desagrupar', shortcut: 'Ctrl+Shift+G', enabled: () => selObjs().some((o) => getGid(o)), run: ungroup });
    }
    const c = canvas();
    if (c) {
        c.on('mouse:down', (opt) => {
            const t = opt && opt.target;
            downPt = opt && opt.pointer ? { x: opt.pointer.x, y: opt.pointer.y } : null;
            drag = null;
            // Preparar move-together sólo para un miembro individual (no activeSelection).
            if (t && t.type !== 'activeSelection' && getGid(t)) {
                const [sibs] = membersOf(t);
                drag = { obj: t, lastLeft: t.left, lastTop: t.top, siblings: sibs.filter((x) => x !== t) };
            }
        });

        c.on('object:moving', (opt) => {
            const t = opt && opt.target; if (!t) return;
            if (t.type === 'activeSelection') { refreshGroupEdges(t); return; }
            if (drag && t === drag.obj) {
                const dx = t.left - drag.lastLeft, dy = t.top - drag.lastTop;
                if (dx || dy) {
                    drag.moved = true;
                    drag.lastLeft = t.left; drag.lastTop = t.top;
                    drag.siblings.forEach((s) => nudge(s, dx, dy));
                    // el propio target: Fabric ya lo movió; sólo refrescar sus enlaces
                    t.setCoords();
                    if (t.connId && typeof window.updateEdgesForNode === 'function') window.updateEdgesForNode(t);
                    c.requestRenderAll();
                }
            }
        });

        c.on('object:modified', (opt) => {
            const t = opt && opt.target;
            if (t && t.type === 'activeSelection') refreshGroupEdges(t);
            drag = null;
        });

        // CLIC puro (sin arrastre) → expandir al grupo.
        c.on('mouse:up', (opt) => {
            const wasDrag = drag; drag = null;
            const t = opt && opt.target;
            const pt = opt && opt.pointer;
            const moved = downPt && pt && (Math.abs(pt.x - downPt.x) > 4 || Math.abs(pt.y - downPt.y) > 4);
            downPt = null;
            if (moved || (wasDrag && wasDrag.moved)) return; // hubo arrastre → no expandir
            if (!t || t.type === 'activeSelection') return;
            if (!getGid(t)) return;
            const [sibs] = membersOf(t);
            if (sibs.length < 2) return;
            // Expandir sólo si aún no está el grupo completo seleccionado.
            reselect(sibs);
        });
    }

    // Atajos Ctrl+G / Ctrl+Shift+G (ignora edición de texto)
    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey) || (e.key || '').toLowerCase() !== 'g') return;
        const t = e.target;
        if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) return;
        const ao = canvas() && canvas().getActiveObject();
        if (ao && ao.isEditing) return;
        e.preventDefault();
        e.shiftKey ? ungroup() : group();
    });

    NE.groups = { group, ungroup, getGid };
    return NE.groups;
}
