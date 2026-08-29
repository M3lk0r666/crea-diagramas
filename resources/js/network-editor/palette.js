// network-editor/palette.js
// ─────────────────────────────────────────────────────────────────────────────
// Paleta izquierda (F-IZQ). Dos cosas, de forma modular (el Blade sólo aporta los
// botones que llaman a NE.palette / funciones ya existentes):
//   • #3  Set de categorías por defecto + modal "Categorías" (checkbox + preview de
//         iconos) para elegir cuáles se muestran. La visibilidad se guarda en
//         localStorage y se aplica con la clase `.ne-cat-hidden` (display:none
//         !important) para que NO la pise `filterIcons` del monolito (que resetea
//         el display inline al buscar).
//   • #17 lo resuelve el Blade (texto en Expandir/Colapsar) sobre expandAllCats().
//
// No tocamos el sistema de ★ favoritas (que sólo REORDENA); esto es una capa
// aparte de MOSTRAR/OCULTAR categorías.
// ─────────────────────────────────────────────────────────────────────────────

// Categorías visibles por defecto (primer arranque). Slugs reales del catálogo.
const DEFAULT_VISIBLE = ['anotaciones', 'shapes', 'switching', 'routing', 'seguridad', 'personalizados'];
const LS_KEY = 'palette-cats-visible';
const LS_KNOWN = 'palette-cats-known';

const CSS = `
.ne-cat-hidden{display:none !important}
.ne-cm-overlay{position:fixed;inset:0;z-index:10001;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center}
.ne-cm{width:min(520px,92vw);max-height:82vh;display:flex;flex-direction:column;background:var(--panel-1,#fff);color:var(--text,#1f2937);
  border:1px solid var(--border,#cbd5e1);border-radius:12px;box-shadow:0 20px 50px rgba(0,0,0,.3);overflow:hidden}
.ne-cm-head{display:flex;align-items:center;gap:8px;padding:12px 16px;border-bottom:1px solid var(--border,#e5e7eb);font-weight:700}
.ne-cm-head .sub{font-weight:400;font-size:12px;color:var(--text-muted,#64748b)}
.ne-cm-head button{margin-left:auto;border:none;background:none;font-size:20px;line-height:1;cursor:pointer;color:var(--text-muted,#64748b)}
.ne-cm-body{overflow-y:auto;padding:6px}
.ne-cm-row{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;cursor:pointer}
.ne-cm-row:hover{background:var(--btn-hover,#eef2ff)}
.ne-cm-row input{width:16px;height:16px;accent-color:#2563EB;cursor:pointer;flex:0 0 auto}
.ne-cm-row .nm{font-size:13px;font-weight:600;flex:0 0 auto}
.ne-cm-row .ct{font-size:11px;color:var(--text-muted,#94a3b8)}
.ne-cm-prev{margin-left:auto;display:flex;gap:3px;align-items:center;opacity:.9}
.ne-cm-prev img{width:18px;height:18px;object-fit:contain}
.ne-cm-prev i{font-size:16px;color:#64748b}
.ne-cm-foot{display:flex;gap:8px;padding:12px 16px;border-top:1px solid var(--border,#e5e7eb)}
.ne-cm-foot button{padding:6px 12px;font-size:13px;border:1px solid var(--border,#cbd5e1);border-radius:8px;background:var(--panel-1,#fff);color:var(--text,#1f2937);cursor:pointer}
.ne-cm-foot button:hover{background:var(--btn-hover,#eef2ff)}
.ne-cm-foot .primary{margin-left:auto;background:#2563EB;border-color:#2563EB;color:#fff}
.ne-iprev{position:fixed;z-index:10050;pointer-events:none;display:none;background:var(--panel-1,#fff);
  color:var(--text,#1f2937);border:1px solid var(--border,#cbd5e1);border-radius:10px;padding:8px;
  box-shadow:0 12px 32px rgba(0,0,0,.28);width:132px;text-align:center}
.ne-iprev .thumb{width:112px;height:112px;display:flex;align-items:center;justify-content:center;
  background:var(--panel-2,#f8fafc);border-radius:8px;margin-bottom:6px}
.ne-iprev .thumb img{max-width:100px;max-height:100px;object-fit:contain}
.ne-iprev .thumb i{font-size:72px;color:#334155}
.ne-iprev .cap{font-size:12px;font-weight:600;line-height:1.2;word-break:break-word}
/* Shapes: preview más ancho y nítido (se regenera con el motor, no es la miniatura chica) */
.ne-iprev.wide{width:224px}
.ne-iprev.wide .thumb{width:204px;height:134px}
.ne-iprev.wide .thumb img{max-width:196px;max-height:124px}
/* Gestor de imágenes personalizadas (B1b) */
.ne-mm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(104px,1fr));gap:10px}
.ne-mm-item{position:relative;border:1px solid var(--border,#e5e7eb);border-radius:10px;padding:8px 6px 6px;
  background:var(--panel-2,#f8fafc);display:flex;flex-direction:column;align-items:center;gap:6px}
.ne-mm-item .th{width:100%;height:72px;display:flex;align-items:center;justify-content:center;
  background:var(--panel-1,#fff);border-radius:8px}
.ne-mm-item .th img{max-width:64px;max-height:64px;object-fit:contain}
.ne-mm-item .nm{font-size:12px;font-weight:600;text-align:center;line-height:1.2;word-break:break-word;
  cursor:text;width:100%;border-radius:5px;padding:2px 3px}
.ne-mm-item .nm:hover{background:var(--btn-hover,#eef2ff)}
.ne-mm-item .nm-input{width:100%;font-size:12px;font-weight:600;text-align:center;border:1px solid #2563EB;
  border-radius:5px;padding:2px 3px;background:var(--panel-1,#fff);color:var(--text,#1f2937);outline:none}
.ne-mm-del{position:absolute;top:-7px;right:-7px;width:22px;height:22px;border-radius:50%;border:none;
  background:#ef4444;color:#fff;font-size:14px;line-height:1;cursor:pointer;display:flex;align-items:center;
  justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,.25)}
.ne-mm-del:hover{background:#dc2626}
.ne-mm-item.confirming .th,.ne-mm-item.confirming .nm{opacity:.35}
.ne-mm-confirm{position:absolute;inset:0;display:none;flex-direction:column;align-items:center;justify-content:center;
  gap:6px;background:rgba(239,68,68,.06);border-radius:10px}
.ne-mm-item.confirming .ne-mm-confirm{display:flex}
.ne-mm-confirm .q{font-size:11px;font-weight:700;color:#b91c1c}
.ne-mm-confirm .btns{display:flex;gap:6px}
.ne-mm-confirm button{font-size:11px;padding:3px 9px;border-radius:6px;cursor:pointer;border:1px solid var(--border,#cbd5e1);background:var(--panel-1,#fff);color:var(--text,#1f2937)}
.ne-mm-confirm button.yes{background:#ef4444;border-color:#ef4444;color:#fff}
.ne-mm-empty{padding:26px 10px;text-align:center;color:var(--text-muted,#64748b);font-size:13px}
.ne-mm-foot .add{background:var(--panel-1,#fff);border:1px solid #2563EB;color:#2563EB}
.ne-mm-foot .add:hover{background:#2563EB;color:#fff}
`;

export function createPalette(NE) {
    const ls = {
        get() { try { const v = JSON.parse(localStorage.getItem(LS_KEY) || 'null'); return Array.isArray(v) ? v : null; } catch (e) { return null; } },
        set(arr) { try { localStorage.setItem(LS_KEY, JSON.stringify(arr)); } catch (e) {} },
        getKnown() { try { const v = JSON.parse(localStorage.getItem(LS_KNOWN) || 'null'); return Array.isArray(v) ? v : null; } catch (e) { return null; } },
        setKnown(arr) { try { localStorage.setItem(LS_KNOWN, JSON.stringify(arr)); } catch (e) {} },
    };

    if (!document.getElementById('ne-palette-style')) {
        const st = document.createElement('style'); st.id = 'ne-palette-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    const cats = () => [...document.querySelectorAll('#cats > .cat')];
    const allSlugs = () => cats().map((c) => c.dataset.slug);
    let visible = new Set(ls.get() || DEFAULT_VISIBLE);

    function apply() {
        cats().forEach((c) => c.classList.toggle('ne-cat-hidden', !visible.has(c.dataset.slug)));
    }
    function persist() { ls.set([...visible]); }

    // Categorías "conocidas": permite que las NUEVAS categorías (p. ej. vendors de shapes)
    // aparezcan VISIBLES por defecto, sin re-mostrar las que el usuario ocultó a propósito.
    let known = ls.getKnown();
    if (!known) {
        // Migración: todo lo que ya existe se marca conocido (respeta lo oculto actual).
        known = new Set([...DEFAULT_VISIBLE, ...allSlugs(), ...visible]);
        ls.setKnown([...known]);
    } else {
        known = new Set(known);
    }
    (function autoShowNew() {
        let changed = false;
        allSlugs().forEach((s) => { if (!known.has(s)) { known.add(s); visible.add(s); changed = true; } });
        if (changed) { persist(); ls.setKnown([...known]); }
    })();
    // Registra una categoría nueva (inyectada en caliente) como conocida + visible.
    function registerCategory(slug) {
        if (!slug || known.has(slug)) { if (slug) { visible.add(slug); persist(); apply(); } return; }
        known.add(slug); visible.add(slug); persist(); ls.setKnown([...known]); apply();
    }

    // ── Modal "Categorías" ───────────────────────────────────────────────────────
    let overlay = null;
    function catInfo(catEl) {
        const title = (catEl.querySelector('.cat-title')?.textContent || catEl.dataset.slug || '').trim();
        const count = (catEl.querySelector('.cat-count')?.textContent || '').trim();
        const prev = [...catEl.querySelectorAll('.icon-btn')].slice(0, 5)
            .map((b) => { const g = b.querySelector('img,i'); return g ? g.outerHTML : ''; }).join('');
        return { slug: catEl.dataset.slug, title, count, prev };
    }
    function buildRows() {
        return cats().map((c) => {
            const info = catInfo(c);
            const checked = visible.has(info.slug) ? 'checked' : '';
            return `<label class="ne-cm-row"><input type="checkbox" data-slug="${info.slug}" ${checked}>` +
                `<span class="nm">${info.title}</span><span class="ct">${info.count}</span>` +
                `<span class="ne-cm-prev">${info.prev}</span></label>`;
        }).join('');
    }
    function ensureModal() {
        if (overlay) return overlay;
        overlay = document.createElement('div');
        overlay.className = 'ne-cm-overlay';
        overlay.innerHTML =
            '<div class="ne-cm">' +
                '<div class="ne-cm-head"><i class="ri-apps-2-line"></i> Categorías <span class="sub">elige cuáles mostrar</span><button data-x title="Cerrar">&times;</button></div>' +
                '<div class="ne-cm-body"></div>' +
                '<div class="ne-cm-foot"><button data-all>Todas</button><button data-def>Solo por defecto</button><button class="primary" data-ok>Listo</button></div>' +
            '</div>';
        document.body.appendChild(overlay);
        overlay.addEventListener('click', (e) => { if (e.target === overlay) close(); });
        overlay.querySelector('[data-x]').addEventListener('click', close);
        overlay.querySelector('[data-ok]').addEventListener('click', close);
        overlay.querySelector('[data-all]').addEventListener('click', () => { visible = new Set(allSlugs()); persist(); apply(); refreshChecks(); });
        overlay.querySelector('[data-def]').addEventListener('click', () => { visible = new Set(DEFAULT_VISIBLE); persist(); apply(); refreshChecks(); });
        overlay.querySelector('.ne-cm-body').addEventListener('change', (e) => {
            const cb = e.target; if (!cb || !cb.dataset || !cb.dataset.slug) return;
            if (cb.checked) visible.add(cb.dataset.slug); else visible.delete(cb.dataset.slug);
            persist(); apply();
        });
        return overlay;
    }
    function refreshChecks() {
        if (!overlay) return;
        overlay.querySelectorAll('.ne-cm-body input[data-slug]').forEach((cb) => { cb.checked = visible.has(cb.dataset.slug); });
    }
    function openModal() {
        ensureModal();
        overlay.querySelector('.ne-cm-body').innerHTML = buildRows();
        overlay.style.display = 'flex';
    }
    function close() { if (overlay) overlay.style.display = 'none'; }

    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

    // ── #4/B1a+B1b: imágenes personalizadas (PNG/SVG/JPG) → categoría Personalizados ──
    const csrf = () => (document.querySelector('meta[name=csrf-token]') || {}).content || '';

    // Selector de archivos (subida). Lo usa el gestor y el arranque rápido.
    function pickFiles() {
        const inp = document.createElement('input');
        inp.type = 'file'; inp.accept = '.png,.svg,.jpg,.jpeg,image/png,image/svg+xml,image/jpeg'; inp.multiple = true;
        inp.addEventListener('change', async () => { for (const f of inp.files) { await uploadOne(f); } });
        inp.click();
    }
    async function uploadOne(file) {
        const url = window.CUSTOM_ICON_URL; if (!url) { alert('No configurado el endpoint de subida.'); return; }
        const fd = new FormData(); fd.append('image', file);
        try {
            const r = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }, body: fd });
            const data = await r.json().catch(() => ({}));
            if (!r.ok || !data.ok) {
                const msg = (data && (data.message || (data.errors && Object.values(data.errors)[0]))) || 'No se pudo subir la imagen.';
                alert(Array.isArray(msg) ? msg[0] : msg); return;
            }
            injectIcon(data);
            renderManager(); // refresca el gestor si está abierto
        } catch (e) { console.error('[NE] subir imagen', e); alert('Error de red al subir la imagen.'); }
    }
    function injectIcon(d) {
        const slug = d.cat || 'personalizados';
        if (window.ICONS) window.ICONS[d.key] = d.url;
        if (window.ICON_NAMES) window.ICON_NAMES[d.key] = d.name;
        if (window.ICON_CAT) window.ICON_CAT[d.key] = slug;
        visible.add(slug); persist();
        const cat = document.querySelector('#cats > .cat[data-slug="' + slug + '"]');
        if (cat) {
            const grid = cat.querySelector('.icon-grid');
            const btn = document.createElement('button');
            btn.className = 'icon-btn';
            btn.setAttribute('data-label', (d.name + ' ' + d.key).toLowerCase());
            btn.setAttribute('data-key', d.key);
            btn.setAttribute('draggable', 'true');
            btn.setAttribute('ondragstart', "dragIcon(event, '" + d.key + "')");
            btn.setAttribute('onclick', "addIconToCanvas('" + d.key + "')");
            const img = document.createElement('img'); img.src = d.url; img.alt = d.name; img.loading = 'lazy';
            const sp = document.createElement('span'); sp.textContent = d.name;
            btn.appendChild(img); btn.appendChild(sp);
            if (grid) grid.appendChild(btn);
            const cnt = cat.querySelector('.cat-count'); if (cnt) cnt.textContent = String((parseInt(cnt.textContent, 10) || 0) + 1);
        }
        apply(); // refresca visibilidad (por si estaba oculta)
    }

    // Lista de personalizados desde los mapas del cliente (evita otra llamada).
    function customList() {
        const cat = window.ICON_CAT || {}, names = window.ICON_NAMES || {}, urls = window.ICONS || {};
        return Object.keys(cat)
            .filter((k) => cat[k] === 'personalizados')
            .map((k) => ({ key: k, name: names[k] || k, url: urls[k] || '' }))
            .sort((a, b) => a.name.localeCompare(b.name));
    }
    function paletteBtn(key) {
        // Las claves custom son [A-Za-z0-9_-] (backend), seguras en un selector de atributo.
        return document.querySelector('#cats > .cat[data-slug="personalizados"] .icon-btn[data-key="' + key + '"]');
    }
    function bumpCount(delta) {
        const cnt = document.querySelector('#cats > .cat[data-slug="personalizados"] .cat-count');
        if (cnt) cnt.textContent = String(Math.max(0, (parseInt(cnt.textContent, 10) || 0) + delta));
    }

    async function deleteCustom(key) {
        const url = window.CUSTOM_ICON_DELETE_URL; if (!url) { alert('No configurado el endpoint de borrado.'); return; }
        try {
            const r = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ key }),
            });
            const data = await r.json().catch(() => ({}));
            if (!r.ok || !data.ok) { alert((data && data.message) || 'No se pudo eliminar.'); return; }
            if (window.ICONS) delete window.ICONS[key];
            if (window.ICON_NAMES) delete window.ICON_NAMES[key];
            if (window.ICON_CAT) delete window.ICON_CAT[key];
            const btn = paletteBtn(key); if (btn) btn.remove();
            bumpCount(-1);
            renderManager();
        } catch (e) { console.error('[NE] eliminar imagen', e); alert('Error de red al eliminar.'); }
    }

    async function renameCustom(key, name) {
        const url = window.CUSTOM_ICON_RENAME_URL; if (!url) { alert('No configurado el endpoint de renombrar.'); return null; }
        try {
            const r = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ key, name }),
            });
            const data = await r.json().catch(() => ({}));
            if (!r.ok || !data.ok) {
                const msg = (data && (data.message || (data.errors && Object.values(data.errors)[0]))) || 'No se pudo renombrar.';
                alert(Array.isArray(msg) ? msg[0] : msg); return null;
            }
            if (window.ICON_NAMES) window.ICON_NAMES[key] = data.name;
            const btn = paletteBtn(key);
            if (btn) {
                const sp = btn.querySelector('span'); if (sp) sp.textContent = data.name;
                const im = btn.querySelector('img'); if (im) im.alt = data.name;
                btn.setAttribute('data-label', (data.name + ' ' + key).toLowerCase());
            }
            return data.name;
        } catch (e) { console.error('[NE] renombrar imagen', e); alert('Error de red al renombrar.'); return null; }
    }

    // ── Modal gestor (vista previa + eliminar + renombrar) ────────────────────────
    let mm = null;
    function ensureManager() {
        if (mm) return mm;
        mm = document.createElement('div');
        mm.className = 'ne-cm-overlay';
        mm.innerHTML =
            '<div class="ne-cm" style="width:min(560px,94vw)">' +
                '<div class="ne-cm-head"><i class="ri-image-line"></i> Imágenes personalizadas ' +
                    '<span class="sub">vista previa · clic en el nombre para renombrar</span><button data-x title="Cerrar">&times;</button></div>' +
                '<div class="ne-cm-body"><div class="ne-mm-grid"></div></div>' +
                '<div class="ne-cm-foot"><button class="add" data-add><i class="ri-add-line"></i> Añadir imagen</button>' +
                    '<button class="primary" data-ok>Listo</button></div>' +
            '</div>';
        document.body.appendChild(mm);
        mm.addEventListener('click', (e) => { if (e.target === mm) closeManager(); });
        mm.querySelector('[data-x]').addEventListener('click', closeManager);
        mm.querySelector('[data-ok]').addEventListener('click', closeManager);
        mm.querySelector('[data-add]').addEventListener('click', pickFiles);
        return mm;
    }
    function renderManager() {
        if (!mm || mm.style.display === 'none') return;
        const grid = mm.querySelector('.ne-mm-grid');
        const list = customList();
        if (!list.length) {
            grid.innerHTML = '<div class="ne-mm-empty">Aún no hay imágenes. Usa «Añadir imagen» para subir PNG, SVG o JPG.</div>';
            return;
        }
        grid.innerHTML = list.map((it) => {
            const kb = (window.btoa ? btoa(unescape(encodeURIComponent(it.key))) : it.key);
            return '<div class="ne-mm-item" data-k="' + kb + '">' +
                '<button class="ne-mm-del" title="Eliminar">&times;</button>' +
                '<div class="th"><img src="' + it.url + '" alt=""></div>' +
                '<div class="nm" title="Clic para renombrar"></div>' +
                '<div class="ne-mm-confirm"><span class="q">¿Eliminar?</span>' +
                    '<span class="btns"><button class="yes">Sí</button><button class="no">No</button></span></div>' +
                '</div>';
        }).join('');
        // Rellena nombres como texto (evita inyección) y enlaza eventos.
        list.forEach((it) => {
            const kb = (window.btoa ? btoa(unescape(encodeURIComponent(it.key))) : it.key);
            const item = grid.querySelector('.ne-mm-item[data-k="' + kb + '"]'); if (!item) return;
            item.querySelector('.nm').textContent = it.name;
            item.querySelector('.nm').addEventListener('click', () => startRename(item, it.key));
            item.querySelector('.ne-mm-del').addEventListener('click', () => item.classList.add('confirming'));
            item.querySelector('.ne-mm-confirm .no').addEventListener('click', () => item.classList.remove('confirming'));
            item.querySelector('.ne-mm-confirm .yes').addEventListener('click', () => deleteCustom(it.key));
        });
    }
    function startRename(item, key) {
        const nm = item.querySelector('.nm'); if (!nm || item.querySelector('.nm-input')) return;
        const cur = nm.textContent;
        const inp = document.createElement('input');
        inp.type = 'text'; inp.className = 'nm-input'; inp.value = cur; inp.maxLength = 60;
        nm.replaceWith(inp); inp.focus(); inp.select();
        let done = false;
        const finish = async (save) => {
            if (done) return; done = true;
            const val = inp.value.trim();
            const rebuilt = document.createElement('div'); rebuilt.className = 'nm'; rebuilt.title = 'Clic para renombrar';
            if (save && val && val !== cur) {
                const nn = await renameCustom(key, val);
                rebuilt.textContent = nn || cur;
            } else { rebuilt.textContent = cur; }
            inp.replaceWith(rebuilt);
            rebuilt.addEventListener('click', () => startRename(item, key));
        };
        inp.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); finish(true); }
            else if (e.key === 'Escape') { e.preventDefault(); finish(false); }
        });
        inp.addEventListener('blur', () => finish(true));
    }
    function openManager() { ensureManager(); mm.style.display = 'flex'; renderManager(); }
    function closeManager() { if (mm) mm.style.display = 'none'; }
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeManager(); });

    // ── #6: vista previa al pasar el mouse sobre un elemento de la paleta ──────────
    let prevEl = null;
    function ensurePreview() {
        if (prevEl) return prevEl;
        prevEl = document.createElement('div');
        prevEl.className = 'ne-iprev';
        prevEl.innerHTML = '<div class="thumb"></div><div class="cap"></div>';
        document.body.appendChild(prevEl);
        return prevEl;
    }
    function movePreview(e) {
        if (!prevEl || prevEl.style.display === 'none') return;
        const pad = 14, w = prevEl.offsetWidth || 132, h = prevEl.offsetHeight || 150;
        let x = e.clientX + pad, y = e.clientY + pad;
        if (x + w > window.innerWidth) x = e.clientX - w - pad;
        if (y + h > window.innerHeight) y = e.clientY - h - pad;
        prevEl.style.left = Math.max(4, x) + 'px';
        prevEl.style.top = Math.max(4, y) + 'px';
    }
    // Preferencias de vista (menú Vista): tooltips/preview y tarjeta de búsqueda.
    let previewEnabled = true;
    try { previewEnabled = localStorage.getItem('palette-preview') !== '0'; } catch (e) {}
    function showPreview(btn, e) {
        if (!previewEnabled) return;
        ensurePreview();
        const src = btn.querySelector('img,i');
        const label = (btn.querySelector('span')?.textContent || '').trim();
        // Shapes: regenerar un preview grande y nítido con el motor (la miniatura del botón
        // es un PNG pequeño y al ampliarla se ve borrosa/chica). Los SVG se clonan tal cual.
        const isShape = btn.closest('#cats > .cat[data-slug="shapes"], #cats > .cat[data-shapecat="1"]');
        let html = '';
        if (isShape && window.NE && NE.shapeBuilder && NE.shapeBuilder.thumb) {
            const id = btn.getAttribute('data-key') ||
                (((btn.getAttribute('onclick') || '').match(/addShapeToCanvas\('([^']+)'\)/) || [])[1]);
            const url = id ? NE.shapeBuilder.thumb(id, 260, 168) : null;
            if (url) html = '<img src="' + url + '" alt="">';
        }
        if (!html) { if (!src) return; html = src.cloneNode(true).outerHTML; }
        prevEl.classList.toggle('wide', !!isShape);
        prevEl.querySelector('.thumb').innerHTML = html;
        prevEl.querySelector('.cap').textContent = label;
        prevEl.style.display = 'block';
        movePreview(e);
    }
    function hidePreview() { if (prevEl) prevEl.style.display = 'none'; }
    const catsHost = document.getElementById('cats');
    if (catsHost) {
        catsHost.addEventListener('mouseover', (e) => {
            const btn = e.target.closest && e.target.closest('.icon-btn');
            if (btn && catsHost.contains(btn)) showPreview(btn, e);
        });
        catsHost.addEventListener('mousemove', movePreview);
        catsHost.addEventListener('mouseout', (e) => {
            const btn = e.target.closest && e.target.closest('.icon-btn');
            if (!btn) return;
            const to = e.relatedTarget;
            if (!to || !btn.contains(to)) hidePreview();
        });
        // Al arrastrar o hacer scroll, ocultar el preview.
        catsHost.addEventListener('dragstart', hidePreview, true);
        catsHost.addEventListener('scroll', hidePreview, true);
    }

    apply(); // estado inicial según localStorage / default

    // ── Toggles de Vista: tooltips (preview) y tarjeta "Buscar" ─────────────────
    function setPreviewEnabled(on) { previewEnabled = !!on; try { localStorage.setItem('palette-preview', on ? '1' : '0'); } catch (e) {} if (!on) hidePreview(); }
    function isPreviewEnabled() { return previewEnabled; }

    const searchCard = () => document.getElementById('palette-search-card');
    let searchVisible = true;
    try { searchVisible = localStorage.getItem('palette-search-hidden') !== '1'; } catch (e) {}
    function applySearch() { const c = searchCard(); if (c) c.style.display = searchVisible ? '' : 'none'; }
    function setSearchVisible(on) { searchVisible = !!on; try { localStorage.setItem('palette-search-hidden', on ? '0' : '1'); } catch (e) {} applySearch(); }
    function isSearchVisible() { return searchVisible; }
    applySearch();

    if (NE.commands && NE.commands.register) {
        NE.commands.register('searchShapes', { label: 'Buscar formas', checked: () => isSearchVisible(), run: () => setSearchVisible(!isSearchVisible()) });
        NE.commands.register('tooltips', { label: 'Descripciones emergentes', checked: () => isPreviewEnabled(), run: () => setPreviewEnabled(!isPreviewEnabled()) });
    }

    // `addImages` ahora abre el gestor (modal); `pickFiles` sigue disponible para subir directo.
    NE.palette = { openModal, apply, addImages: openManager, openManager, pickFiles, isVisible: (s) => visible.has(s), hidePreview, setPreviewEnabled, isPreviewEnabled, setSearchVisible, isSearchVisible, registerCategory };
    return NE.palette;
}
