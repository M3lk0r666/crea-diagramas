// network-editor/layerswin.js
// ─────────────────────────────────────────────────────────────────────────────
// Capas como VENTANA FLOTANTE (F-PORTS / #6), abierta desde el menú Vista → Capas.
//
// En vez de duplicar la lista (imposible leer `window.layers`: es `let` en el Blade,
// no queda en window), MOVEMOS el DOM real de Capas (#layers-list + sus botones)
// desde el panel derecho a la ventana flotante y ocultamos la tarjeta vacía. Así:
//   • `renderLayers()` del monolito sigue funcionando (mismo #layers-list) →
//     sincronía automática, sin duplicar lógica ni estado.
//   • El panel derecho ya no muestra Capas (se pasó a la ventana, como se pidió).
// Nada nuevo en el Blade.
// ─────────────────────────────────────────────────────────────────────────────

const CSS = `
#ne-lw{position:fixed;z-index:9998;width:300px;max-height:72vh;display:none;flex-direction:column;
  background:var(--panel-1,#fff);color:var(--text,#1f2937);border:1px solid var(--border-2,#cbd5e1);
  border-radius:10px;box-shadow:0 16px 40px rgba(0,0,0,.3);overflow:hidden;font-size:13px}
#ne-lw .lw-head{display:flex;align-items:center;gap:8px;padding:9px 12px;font-weight:700;cursor:move;
  background:var(--panel-2,#f8fafc);border-bottom:1px solid var(--border-2,#e5e7eb);user-select:none}
#ne-lw .lw-head .ti{color:#6366F1}
#ne-lw .lw-head .hbtns{margin-left:auto;display:flex;align-items:center;gap:2px}
#ne-lw .lw-head button{border:none;background:none;font-size:18px;line-height:1;cursor:pointer;color:var(--text-muted,#64748b);padding:0 4px;border-radius:5px}
#ne-lw .lw-head button:hover{background:var(--btn-hover,#eef2ff);color:var(--text,#1f2937)}
#ne-lw .lw-body{overflow-y:auto;padding:10px 12px}
#ne-lw.min .lw-body{display:none}
/* Destaca la capa activa (la clase .active la pone renderLayers del monolito) */
#ne-lw .layer-row.active{background:rgba(99,102,241,.14);box-shadow:inset 3px 0 0 #6366F1}
#ne-lw .layer-row.active .lname{font-weight:700;color:var(--text,#1f2937)}
#ne-lw .layer-row.active .lname::after{content:'activa';margin-left:8px;font-size:9px;font-weight:700;
  text-transform:uppercase;letter-spacing:.04em;color:#6366F1;background:rgba(99,102,241,.16);
  padding:1px 6px;border-radius:8px;vertical-align:middle}
`;

export function createLayersWindow(NE) {
    if (!document.getElementById('ne-lw-style')) {
        const st = document.createElement('style'); st.id = 'ne-lw-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    const win = document.createElement('div');
    win.id = 'ne-lw';
    win.innerHTML =
        '<div class="lw-head"><i class="ri-stack-line ti"></i> Capas ' +
            '<span class="hbtns"><button data-min title="Minimizar"><i class="ri-subtract-line"></i></button>' +
            '<button data-x title="Cerrar">&times;</button></span></div>' +
        '<div class="lw-body"></div>';
    document.body.appendChild(win);
    const body = win.querySelector('.lw-body');
    win.querySelector('[data-x]').addEventListener('click', close);
    const minBtn = win.querySelector('[data-min]');
    minBtn.addEventListener('click', () => {
        const min = win.classList.toggle('min');
        minBtn.innerHTML = min ? '<i class="ri-add-line"></i>' : '<i class="ri-subtract-line"></i>';
        minBtn.title = min ? 'Expandir' : 'Minimizar';
    });

    // ── Reubica el UI real de Capas desde el panel derecho a la ventana ──────────
    let moved = false;
    function relocate() {
        if (moved) return;
        const list = document.getElementById('layers-list');
        if (!list) return; // aún no está el DOM; se reintenta al abrir
        const card = list.closest('.panel-card') || list.parentElement;
        body.appendChild(list); // mueve la lista (renderLayers seguirá apuntando aquí)
        if (card) {
            // mueve los botones de acción (Nueva capa / Mover selección aquí)
            [...card.querySelectorAll('button.mini-btn')].forEach((b) => body.appendChild(b));
            card.style.display = 'none'; // oculta la tarjeta vacía del panel derecho
        }
        moved = true;
    }
    relocate();

    // ── Arrastre por la cabecera ─────────────────────────────────────────────────
    let drag = null;
    win.querySelector('.lw-head').addEventListener('mousedown', (e) => {
        if (e.target.closest('[data-x]')) return;
        const r = win.getBoundingClientRect();
        drag = { dx: e.clientX - r.left, dy: e.clientY - r.top };
        e.preventDefault();
    });
    window.addEventListener('mousemove', (e) => {
        if (!drag) return;
        const x = Math.max(0, Math.min(window.innerWidth - 60, e.clientX - drag.dx));
        const y = Math.max(0, Math.min(window.innerHeight - 40, e.clientY - drag.dy));
        win.style.left = x + 'px'; win.style.top = y + 'px'; win.style.right = 'auto';
    });
    window.addEventListener('mouseup', () => { drag = null; });

    let opened = false;
    function open() {
        relocate(); // por si el DOM no estaba listo en el arranque
        if (!win.style.left) { win.style.left = Math.round(window.innerWidth / 2 - 150) + 'px'; win.style.top = '90px'; }
        win.style.display = 'flex'; opened = true;
    }
    function close() { win.style.display = 'none'; opened = false; }
    function toggle() { opened ? close() : open(); }

    if (NE.commands) {
        NE.commands.register('layers', { label: 'Capas…', checked: () => opened, run: toggle });
    }

    NE.layersWindow = { open, close, toggle };
    return NE.layersWindow;
}
