// network-editor/scratchpad.js
// ─────────────────────────────────────────────────────────────────────────────
// B2 — "Bloc de notas / Scratchpad" (estilo draw.io). Una mini-librería curada por
// el usuario, en la paleta izquierda: guarda referencias a elementos (iconos, imágenes
// personalizadas y shapes) para reutilizarlos rápido. Persiste en el navegador
// (localStorage) y permite Importar/Exportar a JSON. Es una "capa de conveniencia":
// lo verdaderamente reutilizable/compartible vive en el servidor (B1/A2).
//
// Cómo se llenan los ítems:
//   • Arrastrando un botón de la paleta (icono o shape) sobre el bloc.
//   • Con "＋" añade el elemento SELECCIONADO en el lienzo (nodo/imagen/device).
// Cómo se usan: clic para insertar al centro, o arrastrar al lienzo (reusa dropIcon).
//
// El Blade sólo aporta el punto de anclaje <div id="ne-scratchpad"> (costura mínima).
// ─────────────────────────────────────────────────────────────────────────────

const LS_ITEMS = 'ne-scratchpad-v1';
const LS_COLLAPSED = 'ne-scratchpad-collapsed';
const LS_HIDDEN = 'ne-scratchpad-hidden';

const CSS = `
/* Bloc de notas destacado con "rosa mexicano" (colores fijos → resalta igual en los
   temas azul/blanco/negro). Contorno rosa, cabecera sólida y sus iconos en blanco. */
.ne-sp{border:2px solid #E4007C;border-radius:10px;margin:0 2px 10px;background:var(--panel-1,#fff);overflow:hidden;
  box-shadow:0 0 0 1px rgba(228,0,124,.15)}
.ne-sp.drop{outline:2px dashed #E4007C;outline-offset:-3px}
.ne-sp-head{display:flex;align-items:center;gap:4px;padding:7px 6px;cursor:pointer;user-select:none;
  background:#E4007C;color:#fff}
.ne-sp-head .ttl{font-size:12px;font-weight:700;color:#fff;white-space:nowrap;flex-shrink:0}
.ne-sp-head .cnt{font-size:11px;color:rgba(255,255,255,.85);flex-shrink:0}
.ne-sp-tools{margin-left:auto;display:flex;gap:0;flex-shrink:0}
.ne-sp-tools button{border:none;background:none;cursor:pointer;color:#fff;
  width:22px;height:22px;border-radius:6px;font-size:14px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ne-sp-tools button:hover{background:rgba(255,255,255,.22);color:#fff}
.ne-sp-tools button.on{background:#fff;color:#E4007C}
.ne-sp-chev{transition:transform .15s;color:#fff}
.ne-sp.collapsed .ne-sp-chev{transform:rotate(-90deg)}
.ne-sp.collapsed .ne-sp-body{display:none}
.ne-sp-body{padding:8px}
.ne-sp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
.ne-sp-item{position:relative;border:1px solid var(--border,#e5e7eb);border-radius:8px;padding:5px 3px 3px;
  background:var(--panel-2,#f8fafc);display:flex;flex-direction:column;align-items:center;gap:3px;cursor:grab}
.ne-sp-item:hover{border-color:#2563EB}
.ne-sp-item .th{width:100%;height:34px;display:flex;align-items:center;justify-content:center}
.ne-sp-item .th img{max-width:100%;max-height:32px;object-fit:contain;pointer-events:none}
.ne-sp-item .th i{font-size:24px;color:#334155}
.ne-sp-item .nm{font-size:9px;line-height:1.1;text-align:center;color:var(--text,#334155);
  max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ne-sp-del{position:absolute;top:-6px;right:-6px;width:18px;height:18px;border-radius:50%;border:none;
  background:#ef4444;color:#fff;font-size:12px;line-height:1;cursor:pointer;display:none;align-items:center;justify-content:center;
  box-shadow:0 1px 4px rgba(0,0,0,.25)}
.ne-sp.editing .ne-sp-del{display:flex}
.ne-sp.editing .ne-sp-item{cursor:default}
.ne-sp-empty{font-size:11px;color:var(--text-muted,#94a3b8);text-align:center;padding:10px 6px;line-height:1.4}
`;

export function createScratchpad(NE) {
    const host = document.getElementById('ne-scratchpad');
    if (!host) return null; // sin costura → no-op

    if (!document.getElementById('ne-sp-style')) {
        const st = document.createElement('style'); st.id = 'ne-sp-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    const ls = {
        get() { try { const v = JSON.parse(localStorage.getItem(LS_ITEMS) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; } },
        set(a) { try { localStorage.setItem(LS_ITEMS, JSON.stringify(a)); } catch (e) {} },
        collapsed() { try { return localStorage.getItem(LS_COLLAPSED) === '1'; } catch (e) { return false; } },
        setCollapsed(v) { try { localStorage.setItem(LS_COLLAPSED, v ? '1' : '0'); } catch (e) {} },
        hidden() { try { return localStorage.getItem(LS_HIDDEN) === '1'; } catch (e) { return false; } },
        setHidden(v) { try { localStorage.setItem(LS_HIDDEN, v ? '1' : '0'); } catch (e) {} },
    };

    let items = ls.get();
    let editing = false;

    host.className = 'ne-sp' + (ls.collapsed() ? ' collapsed' : '');
    host.innerHTML =
        '<div class="ne-sp-head" data-toggle>' +
            '<span class="ne-sp-chev"><i class="ri-arrow-down-s-line"></i></span>' +
            '<span class="ttl">Bloc de notas</span>' +
            '<span class="cnt" data-cnt></span>' +
            '<span class="ne-sp-tools">' +
                '<button data-add title="Añadir la selección del lienzo"><i class="ri-add-line"></i></button>' +
                '<button data-edit title="Editar (eliminar ítems)"><i class="ri-edit-line"></i></button>' +
                '<button data-import title="Importar (JSON)"><i class="ri-upload-2-line"></i></button>' +
                '<button data-export title="Exportar (JSON)"><i class="ri-download-2-line"></i></button>' +
                '<button data-close title="Ocultar (Vista → Bloc de notas para volver a mostrar)"><i class="ri-close-line"></i></button>' +
            '</span>' +
        '</div>' +
        '<div class="ne-sp-body"><div class="ne-sp-grid" data-grid></div></div>';

    const grid = host.querySelector('[data-grid]');
    const cntEl = host.querySelector('[data-cnt]');

    const iconNames = () => window.ICON_NAMES || {};
    const icons = () => window.ICONS || {};
    const shapeThumb = (id) => (window.NE && NE.shapeBuilder && NE.shapeBuilder.thumb) ? NE.shapeBuilder.thumb(id) : null;

    function persist() { ls.set(items); }
    function itemKeyExists(kind, key) { return items.some((it) => it.kind === kind && it.key === key); }

    function thumbHtml(it) {
        if (it.kind === 'icon') {
            const url = icons()[it.key];
            return url ? '<img src="' + url + '" alt="">' : '<i class="ri-image-line"></i>';
        }
        const url = shapeThumb(it.key);
        return url ? '<img src="' + url + '" alt="">' : '<i class="ri-router-line"></i>';
    }

    function render() {
        cntEl.textContent = items.length ? String(items.length) : '';
        if (!items.length) {
            grid.innerHTML = '<div class="ne-sp-empty">Arrastra aquí un elemento de la paleta, o usa ＋ para guardar el elemento seleccionado.</div>';
            return;
        }
        grid.innerHTML = items.map((it, i) =>
            '<div class="ne-sp-item" data-i="' + i + '" draggable="true" title="' + escapeAttr(it.name || it.key) + '">' +
                '<button class="ne-sp-del" data-del="' + i + '" title="Quitar">&times;</button>' +
                '<div class="th">' + thumbHtml(it) + '</div>' +
                '<div class="nm">' + escapeHtml(it.name || it.key) + '</div>' +
            '</div>'
        ).join('');
    }

    function escapeHtml(s) { const d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; }
    function escapeAttr(s) { return escapeHtml(s).replace(/"/g, '&quot;'); }

    // ── Añadir / quitar ────────────────────────────────────────────────────────
    function addItem(kind, key, name) {
        if (!kind || !key) return false;
        if (itemKeyExists(kind, key)) return false;
        items.push({ kind, key, name: name || key });
        persist(); render();
        return true;
    }
    function removeAt(i) { items.splice(i, 1); persist(); render(); }

    function addFromDataTransfer(text) {
        if (!text) return false;
        if (text.indexOf('shape:') === 0) {
            const id = text.slice(6);
            const t = (window.NE && NE.shapes) ? NE.shapes.getTemplate(id) : null;
            return addItem('shape', id, (t && (t.shortLabel || t.label)) || id);
        }
        if (icons()[text]) return addItem('icon', text, iconNames()[text] || text);
        return false;
    }

    function addSelection() {
        const canvas = window.NE && NE.state && NE.state.canvas;
        const o = canvas && canvas.getActiveObject && canvas.getActiveObject();
        if (!o) { toast('Selecciona un elemento en el lienzo primero.'); return; }
        if (o.elementType === 'device' && o.deviceData && o.deviceData.template) {
            const t = (window.NE && NE.shapes) ? NE.shapes.getTemplate(o.deviceData.template) : null;
            if (addItem('shape', o.deviceData.template, (t && (t.shortLabel || t.label)) || o.deviceData.template)) return;
        } else if (o.nodeData && o.nodeData.iconKey) {
            if (addItem('icon', o.nodeData.iconKey, o.nodeData.label || iconNames()[o.nodeData.iconKey] || o.nodeData.iconKey)) return;
        } else {
            toast('Ese elemento no se puede guardar en el bloc.'); return;
        }
        toast('Ya estaba en el bloc.');
    }

    // ── Insertar en el lienzo ──────────────────────────────────────────────────
    function insert(it) {
        if (!it) return;
        if (it.kind === 'shape' && typeof window.addShapeToCanvas === 'function') window.addShapeToCanvas(it.key);
        else if (it.kind === 'icon' && typeof window.addIconToCanvas === 'function') window.addIconToCanvas(it.key);
    }

    // ── Import / Export ────────────────────────────────────────────────────────
    function exportJson() {
        const data = JSON.stringify(items, null, 2);
        const blob = new Blob([data], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = 'bloc-de-notas.json';
        document.body.appendChild(a); a.click();
        setTimeout(() => { URL.revokeObjectURL(url); a.remove(); }, 100);
    }
    function importJson() {
        const inp = document.createElement('input');
        inp.type = 'file'; inp.accept = '.json,application/json';
        inp.addEventListener('change', () => {
            const f = inp.files && inp.files[0]; if (!f) return;
            const rd = new FileReader();
            rd.onload = () => {
                try {
                    const arr = JSON.parse(String(rd.result || '[]'));
                    if (!Array.isArray(arr)) { toast('Archivo no válido.'); return; }
                    const clean = arr.filter((x) => x && (x.kind === 'icon' || x.kind === 'shape') && x.key)
                        .map((x) => ({ kind: x.kind, key: String(x.key), name: String(x.name || x.key) }));
                    // Fusiona sin duplicar.
                    clean.forEach((x) => { if (!itemKeyExists(x.kind, x.key)) items.push(x); });
                    persist(); render();
                    toast(clean.length + ' ítem(s) importados.');
                } catch (e) { toast('No se pudo leer el archivo.'); }
            };
            rd.readAsText(f);
        });
        inp.click();
    }

    function toast(msg) {
        if (typeof window.flashMsg === 'function') { window.flashMsg(msg); return; }
        console.info('[NE][bloc]', msg);
    }

    // ── Eventos ────────────────────────────────────────────────────────────────
    host.querySelector('[data-toggle]').addEventListener('click', (e) => {
        if (e.target.closest('.ne-sp-tools')) return; // los botones no colapsan
        host.classList.toggle('collapsed');
        ls.setCollapsed(host.classList.contains('collapsed'));
    });
    host.querySelector('[data-add]').addEventListener('click', (e) => { e.stopPropagation(); addSelection(); });
    host.querySelector('[data-edit]').addEventListener('click', (e) => {
        e.stopPropagation(); editing = !editing;
        host.classList.toggle('editing', editing);
        e.currentTarget.classList.toggle('on', editing);
    });
    host.querySelector('[data-import]').addEventListener('click', (e) => { e.stopPropagation(); importJson(); });
    host.querySelector('[data-export]').addEventListener('click', (e) => { e.stopPropagation(); exportJson(); });
    host.querySelector('[data-close]').addEventListener('click', (e) => { e.stopPropagation(); hide(); });

    // ── Mostrar / ocultar (botón × y toggle desde Vista → Bloc de notas) ─────────
    function isVisible() { return host.style.display !== 'none'; }
    function show() { host.style.display = ''; ls.setHidden(false); }
    function hide() { host.style.display = 'none'; ls.setHidden(true); }
    function toggle() { if (isVisible()) hide(); else show(); }
    if (ls.hidden()) host.style.display = 'none';

    grid.addEventListener('click', (e) => {
        const del = e.target.closest('[data-del]');
        if (del) { removeAt(parseInt(del.getAttribute('data-del'), 10)); return; }
        if (editing) return;
        const item = e.target.closest('.ne-sp-item');
        if (item) insert(items[parseInt(item.getAttribute('data-i'), 10)]);
    });
    grid.addEventListener('dragstart', (e) => {
        const item = e.target.closest('.ne-sp-item'); if (!item) return;
        const it = items[parseInt(item.getAttribute('data-i'), 10)]; if (!it) return;
        e.dataTransfer.setData('text/plain', it.kind === 'shape' ? ('shape:' + it.key) : it.key);
        e.dataTransfer.effectAllowed = 'copy';
    });

    // El bloc entero es zona para SOLTAR botones de la paleta y guardarlos.
    host.addEventListener('dragover', (e) => { e.preventDefault(); host.classList.add('drop'); });
    host.addEventListener('dragleave', (e) => { if (!host.contains(e.relatedTarget)) host.classList.remove('drop'); });
    host.addEventListener('drop', (e) => {
        e.preventDefault(); e.stopPropagation(); host.classList.remove('drop');
        const text = e.dataTransfer.getData('text/plain');
        if (!addFromDataTransfer(text)) toast('Ese elemento no se puede guardar en el bloc.');
    });

    render();

    // Comando para el menú Vista (mostrar/ocultar el bloc, con check del estado).
    if (NE.commands && NE.commands.register) {
        NE.commands.register('scratchpad', {
            label: 'Bloc de notas', checked: () => isVisible(), run: () => toggle(),
        });
    }

    NE.scratchpad = { add: addItem, render, addFromDataTransfer, show, hide, toggle, isVisible };
    return NE.scratchpad;
}
