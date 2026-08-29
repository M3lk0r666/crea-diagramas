// network-editor/menubar.js
// ─────────────────────────────────────────────────────────────────────────────
// Barra de menús estilo draw.io (F-UI2): Archivo, Editar, Vista, Organizar, Ayuda.
// Se construye por JS dentro de #menubar (el Blade sólo aporta ese contenedor vacío)
// y cada item invoca un comando del registry (NE.commands). Sólo se incluyen
// opciones aplicables hoy; las que llegan en bloques futuros (cortar/copiar/pegar,
// agrupar, capas flotante…) se añaden luego registrando su comando.
//
// Definición de item:  { cmd:'id' } | { sep:true } | { label, children:[ids] }
// ─────────────────────────────────────────────────────────────────────────────

const MENUS = [
    { label: 'Archivo', items: [
        { cmd: 'save' },
        { sep: true },
        { label: 'Exportar', children: ['exportPng', 'exportJpeg', 'exportSvg', 'exportHtml', 'exportPdf', 'exportRegion'] },
        { cmd: 'titleBlock' },
        { sep: true },
        { cmd: 'view3d' },
        { cmd: 'back' },
    ] },
    { label: 'Editar', items: [
        { cmd: 'undo' }, { cmd: 'redo' },
        { sep: true },
        { cmd: 'cut' }, { cmd: 'copy' }, { cmd: 'paste' }, { cmd: 'duplicate' }, { cmd: 'del' },
        { sep: true },
        { cmd: 'selectAll' },
    ] },
    { label: 'Vista', items: [
        // Paneles (mostrar/ocultar), estilo draw.io.
        { cmd: 'rightPanel' },   // Formato (panel derecho)
        { cmd: 'layers' },       // Capas
        { cmd: 'searchShapes' }, // Buscar formas
        { cmd: 'scratchpad' },   // Bloc de notas
        { cmd: 'leftPanel' },    // Formas (panel izquierdo)
        { sep: true },
        { cmd: 'tooltips' },     // Descripciones emergentes (preview)
        { sep: true },
        // Lienzo (ayudas visuales).
        { cmd: 'grid' },         // Cuadrícula
        { cmd: 'guides' },       // Guías
        { cmd: 'pages' },        // Hojas
        { cmd: 'connPoints' },   // Puntos de conexión
        { sep: true },
        // Zoom.
        { cmd: 'zoomIn' }, { cmd: 'zoomOut' }, { cmd: 'zoomReset' }, { cmd: 'fit' },
        { cmd: 'fullscreen' },
    ] },
    { label: 'Organizar', items: [
        { cmd: 'group' }, { cmd: 'ungroup' },
        { sep: true },
        { cmd: 'front' }, { cmd: 'forward' }, { cmd: 'backward' }, { cmd: 'sendBack' },
        { sep: true },
        { cmd: 'lock' },
        { sep: true },
        { cmd: 'treeLayout' }, { cmd: 'gridLayout' },
    ] },
    { label: 'Ayuda', items: [ { cmd: 'help' } ] },
];

// Colores tomados de las variables de tema del Blade (--panel-2/--text/--border-2/
// --btn-hover, por skin blue/white/black) para que la barra y los menús contrasten
// con el tema activo. Fallbacks claros para el caso sin tema.
const CSS = `
#menubar{display:flex;align-items:center;gap:2px;height:34px;padding:0 8px;flex-shrink:0;
  background:var(--panel-2,#fff);border-bottom:1px solid var(--border-2,#E5E7EB);color:var(--text,#1f2937);font-size:13px;position:relative;z-index:60}
#menubar .mb-top{padding:5px 10px;border-radius:6px;cursor:pointer;color:var(--text,#1f2937);user-select:none;white-space:nowrap}
#menubar .mb-top:hover,#menubar .mb-top.open{background:var(--btn-hover,#eef2f7)}
.mb-pop{position:fixed;min-width:220px;background:var(--panel-1,#fff);border:1px solid var(--border-2,#cbd5e1);border-radius:8px;
  box-shadow:0 10px 30px rgba(0,0,0,.3);padding:5px;z-index:9999;font-size:13px;color:var(--text,#1f2937)}
.mb-item{display:flex;align-items:center;gap:10px;padding:6px 10px;border-radius:6px;cursor:pointer;white-space:nowrap;color:var(--text,#1f2937)}
.mb-item:hover{background:var(--btn-hover,#eef2ff)}
.mb-item.disabled{opacity:.4;cursor:default}
.mb-item.disabled:hover{background:transparent}
.mb-item .mb-check{width:14px;flex-shrink:0;color:#6366f1}
.mb-item .mb-label{flex:1}
.mb-item .mb-sc{color:var(--text-muted,#94a3b8);font-size:11px;margin-left:16px}
.mb-item .mb-arrow{color:var(--text-muted,#94a3b8);margin-left:12px}
.mb-sep{height:1px;background:var(--border,#e5e7eb);margin:4px 6px}
`;

export function createMenuBar(NE) {
    const host = document.getElementById('menubar');
    if (!host || !NE.commands) return;
    const cmds = NE.commands;

    if (!document.getElementById('mb-style')) {
        const st = document.createElement('style'); st.id = 'mb-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    let openPop = null, openTop = null;
    const closeAll = () => {
        document.querySelectorAll('.mb-pop').forEach((p) => p.remove());
        if (openTop) openTop.classList.remove('open');
        openPop = null; openTop = null;
    };

    // Construye un popover a partir de una lista de items; anchor = elemento base.
    function buildPop(items, anchor, isSub) {
        const pop = document.createElement('div');
        pop.className = 'mb-pop';
        items.forEach((it) => {
            if (it.sep) { const s = document.createElement('div'); s.className = 'mb-sep'; pop.appendChild(s); return; }
            const c = it.cmd ? cmds.get(it.cmd) : null;
            const label = it.label || (c && c.label) || it.cmd;
            const row = document.createElement('div');
            row.className = 'mb-item';
            const checked = it.cmd ? cmds.isChecked(it.cmd) : false;
            const enabled = it.cmd ? cmds.isEnabled(it.cmd) : true;
            const sc = c && c.shortcut ? c.shortcut : '';
            row.innerHTML = `<span class="mb-check">${checked ? '✓' : ''}</span>` +
                `<span class="mb-label"></span>` +
                (it.children ? `<span class="mb-arrow">▸</span>` : `<span class="mb-sc">${sc}</span>`);
            row.querySelector('.mb-label').textContent = label;
            if (!enabled) row.classList.add('disabled');

            if (it.children) {
                row.addEventListener('mouseenter', () => openSub(row, it.children)); // submenú al pasar el mouse
            } else if (enabled) {
                row.addEventListener('click', (e) => { e.stopPropagation(); cmds.run(it.cmd); closeAll(); });
            }
            pop.appendChild(row);
        });
        document.body.appendChild(pop);
        // Posición: bajo el anchor (top-level) o a la derecha (submenú)
        const r = anchor.getBoundingClientRect();
        if (isSub) { pop.style.left = r.right + 'px'; pop.style.top = r.top + 'px'; }
        else { pop.style.left = r.left + 'px'; pop.style.top = r.bottom + 4 + 'px'; }
        // No salir de la pantalla por la derecha
        const pr = pop.getBoundingClientRect();
        if (pr.right > window.innerWidth - 6) pop.style.left = Math.max(6, window.innerWidth - pr.width - 6) + 'px';
        return pop;
    }

    let curSub = null;
    function openSub(row, ids) {
        if (curSub) { curSub.remove(); curSub = null; }
        curSub = buildPop(ids.map((id) => ({ cmd: id })), row, true);
    }

    function openMenu(menu, topEl) {
        closeAll();
        openTop = topEl; topEl.classList.add('open');
        curSub = null;
        openPop = buildPop(menu.items, topEl, false);
    }

    // Barra superior
    host.innerHTML = '';
    MENUS.forEach((menu) => {
        const b = document.createElement('div');
        b.className = 'mb-top';
        b.textContent = menu.label;
        b.addEventListener('click', (e) => {
            e.stopPropagation();
            if (openTop === b) { closeAll(); } else { openMenu(menu, b); }
        });
        // Si un menú ya está abierto, pasar el mouse cambia a otro (estilo draw.io)
        b.addEventListener('mouseenter', () => { if (openTop && openTop !== b) openMenu(menu, b); });
        host.appendChild(b);
    });

    document.addEventListener('click', closeAll);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
}
