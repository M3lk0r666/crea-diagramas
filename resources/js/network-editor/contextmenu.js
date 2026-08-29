// network-editor/contextmenu.js
// ─────────────────────────────────────────────────────────────────────────────
// Menú contextual (clic derecho) del editor (F-CTX), modular y sobre el command
// registry (NE.commands). Sustituye al menú viejo del monolito (que queda
// neutralizado con un guard en el Blade). Se muestra para CUALQUIER elemento y
// para selección múltiple. El pan con clic derecho (canvasnav) tiene prioridad:
// si hubo arrastre, ese módulo suprime el evento antes de llegar aquí.
// ─────────────────────────────────────────────────────────────────────────────

// Colores por variables de tema del Blade (--panel-1/--text/--border-2/--btn-hover)
// para que el menú contextual contraste con el skin activo; fallbacks claros.
const CSS = `
#ne-ctx{position:fixed;z-index:10000;min-width:210px;background:var(--panel-1,#fff);border:1px solid var(--border-2,#cbd5e1);
  border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.3);padding:5px;font-size:13px;color:var(--text,#1f2937);display:none}
#ne-ctx .ci{display:flex;align-items:center;gap:10px;padding:6px 10px;border-radius:6px;cursor:pointer;white-space:nowrap;color:var(--text,#1f2937)}
#ne-ctx .ci:hover{background:var(--btn-hover,#eef2ff)}
#ne-ctx .ci.disabled{opacity:.4;cursor:default}
#ne-ctx .ci.disabled:hover{background:transparent}
#ne-ctx .ci.danger{color:#ef4444}
#ne-ctx .ci.danger:hover{background:rgba(239,68,68,.12)}
#ne-ctx .ci i{width:16px;text-align:center;color:var(--text-muted,#64748b)}
#ne-ctx .ci .sc{margin-left:auto;color:var(--text-muted,#94a3b8);font-size:11px;padding-left:16px}
#ne-ctx .cs{height:1px;background:var(--border,#e5e7eb);margin:4px 6px}
`;

// Icono por comando (Remix Icon)
const ICON = {
    cut: 'ri-scissors-cut-line', copy: 'ri-file-copy-line', duplicate: 'ri-file-copy-2-line',
    paste: 'ri-clipboard-line', lock: 'ri-lock-line', front: 'ri-bring-to-front',
    sendBack: 'ri-send-to-back', forward: 'ri-arrow-up-line', backward: 'ri-arrow-down-line',
    movePorts: 'ri-drag-move-2-line', portsModal: 'ri-focus-2-line', del: 'ri-delete-bin-line',
    group: 'ri-group-line', ungroup: 'ri-group-2-line',
};

export function createContextMenu(NE) {
    const canvas = NE && NE.state && NE.state.canvas;
    const cmds = NE && NE.commands;
    if (!canvas || !cmds) return;
    NE.ctxReady = true; // el Blade desactiva su menú viejo cuando esto existe

    if (!document.getElementById('ne-ctx-style')) {
        const st = document.createElement('style'); st.id = 'ne-ctx-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }
    const menu = document.createElement('div');
    menu.id = 'ne-ctx';
    document.body.appendChild(menu);
    const hide = () => { menu.style.display = 'none'; };

    const isHelper = (o) => !o || o.isHandle || o.isPortHandle || o.isPort || o.isPage || o.isAnchorLine || o.elementType === 'badge';

    function itemsFor(target, multi) {
        const list = ['cut', 'copy', 'duplicate', 'paste', 'sep', 'lock'];
        const grp = [];
        if (cmds.isEnabled('group')) grp.push('group');
        if (cmds.isEnabled('ungroup')) grp.push('ungroup');
        if (grp.length) list.push('sep', ...grp);
        list.push('sep', 'front', 'forward', 'backward', 'sendBack');
        if (!multi && target && (target.nodeType === 'switch' || target.elementType === 'entity' || target.elementType === 'device')) list.push('sep', 'movePorts', 'portsModal');
        list.push('sep', 'del');
        return list;
    }

    function render(target, multi) {
        menu.innerHTML = '';
        itemsFor(target, multi).forEach((id) => {
            if (id === 'sep') { const s = document.createElement('div'); s.className = 'cs'; menu.appendChild(s); return; }
            const c = cmds.get(id); if (!c) return;
            let label = c.label;
            if (id === 'lock' && !multi && target) label = cmds.isLocked(target) ? 'Desbloquear' : 'Bloquear';
            const enabled = cmds.isEnabled(id);
            const row = document.createElement('div');
            row.className = 'ci' + (id === 'del' ? ' danger' : '') + (enabled ? '' : ' disabled');
            row.innerHTML = `<i class="${ICON[id] || 'ri-checkbox-blank-circle-line'}"></i><span class="lbl"></span>` +
                (c.shortcut ? `<span class="sc">${c.shortcut}</span>` : '');
            row.querySelector('.lbl').textContent = label;
            if (enabled) row.addEventListener('click', (e) => { e.stopPropagation(); cmds.run(id); hide(); });
            menu.appendChild(row);
        });
    }

    function show(x, y) {
        menu.style.display = 'block';
        const w = menu.offsetWidth, h = menu.offsetHeight;
        menu.style.left = Math.min(x, window.innerWidth - w - 8) + 'px';
        menu.style.top = Math.min(y, window.innerHeight - h - 8) + 'px';
    }

    canvas.upperCanvasEl.addEventListener('contextmenu', (e) => {
        // Objetivo: el de Fabric o, si falla, el hit-test compartido (canvasnav)
        let target = canvas.findTarget(e) || (NE.pickAt && NE.pickAt(canvas.getPointer(e)));
        const active = canvas.getActiveObject();
        const multi = !!(active && active.type === 'activeSelection' &&
            (!target || active.getObjects().indexOf(target) >= 0));
        if (multi) {
            // mantener la selección múltiple
        } else if (target && !isHelper(target)) {
            canvas.setActiveObject(target); canvas.requestRenderAll();
        } else {
            hide(); return; // vacío → deja el menú nativo (como antes)
        }
        e.preventDefault();
        render(multi ? active : target, multi);
        show(e.clientX, e.clientY);
    });

    document.addEventListener('mousedown', (e) => { if (!menu.contains(e.target)) hide(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') hide(); });
    window.addEventListener('scroll', hide, true);
}
