// network-editor/shapebuilder.js
// ─────────────────────────────────────────────────────────────────────────────
// A2 — Constructor de Shapes (docs/PLAN-SHAPES-DINAMICOS.md). Modal para definir
// una plantilla de "Shape" (equipo genérico) sin tocar código: nombre, tamaño,
// colores, y layout de puertos (rejilla o stack). Vista previa en vivo reusando
// el MOTOR de shapes.js (createDevice sobre un canvas Fabric aparte).
//
// Persistencia: POST a /assembler/shape-template (almacén JSON en el servidor);
// A1 ya hidrata NE.shapes.TEMPLATES desde los datos del servidor. Al guardar,
// inyectamos la plantilla en caliente (TEMPLATES + botón en la paleta) sin recargar.
// Las plantillas base (config/shapes.php) NO se pueden editar/eliminar desde aquí.
// ─────────────────────────────────────────────────────────────────────────────

const CSS = `
.ne-sb-overlay{position:fixed;inset:0;z-index:10001;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center}
.ne-sb{width:min(920px,96vw);max-height:88vh;display:flex;flex-direction:column;background:var(--panel-1,#fff);color:var(--text,#1f2937);
  border:1px solid var(--border,#cbd5e1);border-radius:12px;box-shadow:0 20px 50px rgba(0,0,0,.3);overflow:hidden}
.ne-sb-head{display:flex;align-items:center;gap:8px;padding:12px 16px;border-bottom:1px solid var(--border,#e5e7eb);font-weight:700}
.ne-sb-head .sub{font-weight:400;font-size:12px;color:var(--text-muted,#64748b)}
.ne-sb-head button{margin-left:auto;border:none;background:none;font-size:20px;line-height:1;cursor:pointer;color:var(--text-muted,#64748b)}
.ne-sb-body{display:flex;gap:14px;overflow:auto;padding:14px 16px}
.ne-sb-form{flex:1 1 55%;min-width:280px;display:flex;flex-direction:column;gap:10px}
.ne-sb-side{flex:1 1 45%;min-width:230px;display:flex;flex-direction:column;gap:8px}
.ne-sb-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.ne-sb-row>label{font-size:12px;font-weight:600;min-width:88px}
.ne-sb-fld{display:flex;flex-direction:column;gap:3px}
.ne-sb-fld>span{font-size:11px;color:var(--text-muted,#64748b);font-weight:600}
.ne-sb input[type=text],.ne-sb input[type=number],.ne-sb select{
  font-size:13px;padding:6px 8px;border:1px solid var(--border,#cbd5e1);border-radius:8px;
  background:var(--panel-1,#fff);color:var(--text,#1f2937);outline:none;width:100%}
.ne-sb input[type=number]{width:76px}
.ne-sb input[type=color]{width:38px;height:30px;padding:0;border:1px solid var(--border,#cbd5e1);border-radius:6px;background:none;cursor:pointer}
.ne-sb-sec{font-size:11px;text-transform:uppercase;letter-spacing:.04em;font-weight:700;color:var(--text-muted,#64748b);margin-top:4px}
.ne-sb-colors{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.ne-sb-color{display:flex;align-items:center;gap:6px;font-size:12px}
.ne-sb-prev-wrap{border:1px solid var(--border,#e5e7eb);border-radius:10px;background:var(--panel-2,#f8fafc);
  display:flex;align-items:center;justify-content:center;overflow:hidden;min-height:220px}
.ne-sb-hint{font-size:11px;color:var(--text-muted,#64748b);line-height:1.35}
.ne-sb-foot{display:flex;gap:8px;padding:12px 16px;border-top:1px solid var(--border,#e5e7eb);align-items:center}
.ne-sb-foot .del{border:1px solid #ef4444;background:var(--panel-1,#fff);color:#ef4444;border-radius:8px;padding:6px 12px;font-size:13px;cursor:pointer}
.ne-sb-foot .del:hover{background:#ef4444;color:#fff}
.ne-sb-foot .spacer{margin-left:auto}
.ne-sb-foot button.ghost{padding:6px 12px;font-size:13px;border:1px solid var(--border,#cbd5e1);border-radius:8px;background:var(--panel-1,#fff);color:var(--text,#1f2937);cursor:pointer}
.ne-sb-foot button.ghost:hover{background:var(--btn-hover,#eef2ff)}
.ne-sb-foot .primary{background:#2563EB;border:1px solid #2563EB;color:#fff;border-radius:8px;padding:6px 14px;font-size:13px;cursor:pointer}
.ne-sb-foot .primary:disabled{opacity:.5;cursor:not-allowed}
/* A3-B: editor de imagen + puntos */
.ne-sb-imgwrap{display:flex;flex-direction:column;gap:8px}
.ne-sb-imgbox{position:relative;display:inline-block;align-self:center;max-width:100%;line-height:0;
  border:1px solid var(--border,#cbd5e1);border-radius:8px;background:var(--panel-1,#fff);cursor:crosshair;overflow:visible}
.ne-sb-imgbox img{display:block;max-width:100%;max-height:220px;user-select:none;-webkit-user-drag:none;border-radius:8px}
.ne-sb-imgph{padding:34px 18px;text-align:center;font-size:12px;color:var(--text-muted,#94a3b8);cursor:default;line-height:1.4}
.ne-sb-pt{position:absolute;width:14px;height:14px;margin:-7px 0 0 -7px;border-radius:50%;box-sizing:border-box;
  background:rgba(22,163,74,.28);border:2px solid #16A34A;cursor:move}
.ne-sb-pt .x{position:absolute;top:-8px;right:-8px;width:14px;height:14px;border-radius:50%;background:#ef4444;color:#fff;
  font-size:10px;line-height:13px;text-align:center;display:none;cursor:pointer}
.ne-sb-pt:hover .x{display:block}
.ne-sb-imgtools{display:flex;gap:6px;flex-wrap:wrap;justify-content:center}
.ne-sb-imgtools button{font-size:12px;padding:4px 10px;border:1px solid var(--border,#cbd5e1);border-radius:7px;
  background:var(--panel-1,#fff);color:var(--text,#1f2937);cursor:pointer}
.ne-sb-imgtools button:hover{background:var(--btn-hover,#eef2ff)}
`;

export function createShapeBuilder(NE) {
    if (!document.getElementById('ne-sb-style')) {
        const st = document.createElement('style'); st.id = 'ne-sb-style'; st.textContent = CSS;
        document.head.appendChild(st);
    }

    const ns = () => (window.NE && window.NE.shapes) || null;
    const csrf = () => (document.querySelector('meta[name=csrf-token]') || {}).content || '';
    const PREVIEW_ID = '__shape_preview__';

    // Hover universal para botones de los modales: un velo gris translúcido (box-shadow
    // interior) que se ve tanto en tema claro como oscuro, sin depender de colores fijos
    // (evita el "todo blanco" al pasar el mouse). Delegado → cubre botones dinámicos.
    function wireBtnHover(root) {
        if (!root) return;
        const HL = 'inset 0 0 0 200px rgba(128,128,128,0.18)';
        root.addEventListener('mouseover', (e) => {
            const b = e.target.closest('button'); if (!b || !root.contains(b)) return;
            if (b.dataset._hb === undefined) b.dataset._hb = b.style.boxShadow || '';
            b.style.boxShadow = HL;
        });
        root.addEventListener('mouseout', (e) => {
            const b = e.target.closest('button'); if (!b) return;
            if (b.dataset._hb !== undefined) { b.style.boxShadow = b.dataset._hb; delete b.dataset._hb; }
        });
    }

    // Diálogo de confirmación propio (en vez del confirm() nativo del navegador), con el
    // estilo de los modales y sensible al tema. Devuelve una Promesa<boolean>.
    function confirmDialog(message, opts) {
        opts = opts || {};
        return new Promise((resolve) => {
            const bd = varColor('--border', '#cbd5e1'), bg = varColor('--panel-1', '#fff'), tx = varColor('--text', '#1f2937'), mut = varColor('--text-muted', '#64748b');
            const accent = opts.danger ? '#ef4444' : '#2563EB';
            const ov = document.createElement('div');
            ov.style.cssText = 'position:fixed;inset:0;z-index:100002;display:flex;align-items:center;justify-content:center;background:rgba(15,23,42,.5)';
            ov.innerHTML =
                '<div style="width:min(420px,92vw);background:' + bg + ';color:' + tx + ';border:1px solid ' + bd + ';border-radius:12px;box-shadow:0 20px 50px rgba(0,0,0,.35);overflow:hidden">' +
                    '<div style="padding:16px 18px 4px;font-weight:700;font-size:15px">' + escapeHtml(opts.title || 'Confirmar') + '</div>' +
                    '<div style="padding:2px 18px 16px;font-size:13px;color:' + mut + ';line-height:1.45">' + escapeHtml(message) + '</div>' +
                    '<div style="display:flex;gap:8px;justify-content:flex-end;padding:12px 16px;border-top:1px solid ' + bd + '">' +
                        (opts.alert ? '' : '<button data-cancel style="padding:6px 14px;font-size:13px;border:1px solid ' + bd + ';border-radius:8px;background:' + bg + ';color:' + tx + ';cursor:pointer">' + escapeHtml(opts.cancelText || 'Cancelar') + '</button>') +
                        '<button data-ok style="padding:6px 14px;font-size:13px;border:1px solid ' + accent + ';border-radius:8px;background:' + accent + ';color:#fff;cursor:pointer">' + escapeHtml(opts.okText || 'Aceptar') + '</button>' +
                    '</div>' +
                '</div>';
            document.body.appendChild(ov);
            wireBtnHover(ov);
            const done = (v) => { ov.remove(); document.removeEventListener('keydown', onKey, true); resolve(v); };
            const onKey = (e) => { if (e.key === 'Escape') { e.stopPropagation(); done(false); } else if (e.key === 'Enter') { e.stopPropagation(); done(true); } };
            ov.addEventListener('click', (e) => { if (e.target === ov) done(false); });
            const cx = ov.querySelector('[data-cancel]'); if (cx) cx.addEventListener('click', () => done(false));
            ov.querySelector('[data-ok]').addEventListener('click', () => done(true));
            document.addEventListener('keydown', onKey, true);
            setTimeout(() => { const b = ov.querySelector('[data-ok]'); if (b) b.focus(); }, 20);
        });
    }
    // Aviso (un solo botón) con el mismo estilo temático, en vez del notify() del navegador.
    function notify(message, opts) { return confirmDialog(message, Object.assign({ title: 'Aviso', alert: true }, opts || {})); }

    let overlay = null, prev = null, editingId = '';
    // A3-B: estado del modo Imagen. imgPoints en convención 0..1 (se convierte a centrada
    // −0.5..+0.5 al guardar, que es lo que espera el motor/editor de puntos).
    let renderMode = 'procedural', imgUrl = '', imgNatW = 0, imgNatH = 0, imgPoints = [], _ptDrag = false;
    const $ = (sel) => overlay.querySelector(sel);

    function buildDom() {
        overlay = document.createElement('div');
        overlay.className = 'ne-sb-overlay';
        // Estilos CRÍTICOS en línea (no dependen del stylesheet inyectado): garantizan
        // que el modal sea un overlay FIJO centrado y NUNCA colapse el layout de la página.
        overlay.style.cssText = 'position:fixed;inset:0;z-index:100000;display:none;' +
            'align-items:center;justify-content:center;background:rgba(15,23,42,.45)';
        overlay.innerHTML =
            '<div class="ne-sb">' +
              '<div class="ne-sb-head"><i class="ri-shape-line"></i> <span data-title>Nuevo Shape</span> ' +
                '<span class="sub">plantilla de equipo genérico</span><button data-x title="Cerrar">&times;</button></div>' +
              '<div class="ne-sb-body">' +
                '<div class="ne-sb-form">' +
                  '<div class="ne-sb-row"><label>Editar</label><select data-edit-sel><option value="">— Nueva plantilla —</option></select></div>' +
                  '<div class="ne-sb-row"><label>Nombre</label><input type="text" data-f="label" maxlength="60" placeholder="p. ej. Switch PoE 8"></div>' +
                  '<div class="ne-sb-row"><label>Nombre corto</label><input type="text" data-f="shortLabel" maxlength="40" placeholder="opcional (etiqueta al insertar)"></div>' +
                  '<div class="ne-sb-row"><label>Tipo</label><select data-f="render">' +
                    '<option value="procedural">Procedural (dibujado)</option>' +
                    '<option value="image">Imagen (SVG/PNG de vendor)</option></select></div>' +
                  '<div class="ne-sb-row"><label>Categoría</label>' +
                    '<input type="text" data-f="categoria" list="ne-sb-cats" maxlength="40" placeholder="p. ej. Extreme, Aruba (opcional)">' +
                    '<datalist id="ne-sb-cats"></datalist></div>' +
                  '<div class="ne-sb-sec">Cuerpo</div>' +
                  '<div class="ne-sb-row">' +
                    '<div class="ne-sb-fld"><span>Ancho</span><input type="number" data-f="w" min="60" max="1200" value="300"></div>' +
                    '<div class="ne-sb-fld"><span>Alto</span><input type="number" data-f="h" min="24" max="600" value="74"></div>' +
                    '<div class="ne-sb-fld"><span>Radio</span><input type="number" data-f="radius" min="0" max="40" value="8"></div>' +
                  '</div>' +
                  '<div class="ne-sb-row" data-image-fields style="display:none"><label>Imagen</label>' +
                    '<button type="button" class="ghost" data-img-upload><i class="ri-upload-2-line"></i> Subir SVG/PNG</button>' +
                    '<select data-img-pick><option value="">— Elegir de Personalizados —</option></select></div>' +
                  '<div data-proc-fields>' +
                  '<div class="ne-sb-sec">Colores</div>' +
                  '<div class="ne-sb-colors">' +
                    '<label class="ne-sb-color"><input type="color" data-f="bodyFill" value="#1f2937"> Cuerpo</label>' +
                    '<label class="ne-sb-color"><input type="color" data-f="bodyStroke" value="#0b1220"> Borde</label>' +
                    '<label class="ne-sb-color"><input type="color" data-f="accent" value="#14b8a6"> Acento</label>' +
                    '<label class="ne-sb-color"><input type="color" data-f="portFill" value="#0b1a2b"> Puerto</label>' +
                    '<label class="ne-sb-color"><input type="color" data-f="portStroke" value="#38bdf8"> B. puerto</label>' +
                    '<label class="ne-sb-color"><input type="color" data-f="labelFill" value="#0f172a"> Etiqueta</label>' +
                  '</div>' +
                  '<div class="ne-sb-sec">Puertos (decorativos)</div>' +
                  '<div class="ne-sb-row"><label>Disposición</label>' +
                    '<select data-f="layout"><option value="grid">Rejilla</option><option value="stack">Stack (apilado)</option></select></div>' +
                  '<div class="ne-sb-row" data-grid-fields>' +
                    '<div class="ne-sb-fld"><span>Filas</span><input type="number" data-f="portRows" min="1" max="6" value="2"></div>' +
                    '<div class="ne-sb-fld"><span>Nº puertos</span><input type="number" data-f="portCount" min="1" max="96" value="24"></div>' +
                  '</div>' +
                  '<div class="ne-sb-row" data-stack-fields style="display:none">' +
                    '<div class="ne-sb-fld"><span>Miembros</span><input type="number" data-f="members" min="2" max="8" value="3"></div>' +
                    '<div class="ne-sb-fld"><span>Puertos/miembro</span><input type="number" data-f="portsPerMember" min="1" max="48" value="12"></div>' +
                    '<div class="ne-sb-fld"><span>Filas/miembro</span><input type="number" data-f="portRowsPerMember" min="1" max="4" value="1"></div>' +
                  '</div>' +
                  '</div>' + // fin data-proc-fields
                  '<div class="ne-sb-row"><label><input type="checkbox" data-f="allowFloating" checked> Permitir conexiones flotantes</label></div>' +
                '</div>' +
                '<div class="ne-sb-side">' +
                  '<div class="ne-sb-sec">Vista previa</div>' +
                  '<div class="ne-sb-prev-wrap" data-prev-wrap><canvas data-prev width="320" height="240"></canvas></div>' +
                  '<div class="ne-sb-imgwrap" data-imgedit style="display:none">' +
                    '<div class="ne-sb-imgbox" data-imgbox><div class="ne-sb-imgph" data-imgph>Sube o elige una imagen para empezar.</div></div>' +
                    '<div class="ne-sb-imgtools">' +
                      '<button type="button" data-pts-sides><i class="ri-focus-3-line"></i> 4 lados</button>' +
                      '<button type="button" data-pts-clear><i class="ri-eraser-line"></i> Limpiar puntos</button>' +
                    '</div>' +
                  '</div>' +
                  '<div class="ne-sb-hint" data-hint-proc>Los puertos son un “look” decorativo (no anclas). El tamaño es un punto de partida: el Shape se puede redimensionar en el lienzo.</div>' +
                  '<div class="ne-sb-hint" data-hint-image style="display:none">Clic en la imagen para <b>añadir</b> un punto de conexión; arrástralo para moverlo; pasa el mouse y usa la <b>×</b> para quitarlo. Los puntos se guardan en la plantilla.</div>' +
                '</div>' +
              '</div>' +
              '<div class="ne-sb-foot">' +
                '<button class="del" data-del style="display:none"><i class="ri-delete-bin-line"></i> Eliminar</button>' +
                '<span class="spacer"></span>' +
                '<button class="ghost" data-cancel>Cancelar</button>' +
                '<button class="primary" data-save>Guardar</button>' +
              '</div>' +
            '</div>';
        document.body.appendChild(overlay);
        hardenStyles();
        wireBtnHover(overlay);

        overlay.addEventListener('click', (e) => { if (e.target === overlay) closeB(); });
        $('[data-x]').addEventListener('click', closeB);
        $('[data-cancel]').addEventListener('click', closeB);
        $('[data-save]').addEventListener('click', save);
        $('[data-del]').addEventListener('click', del);
        $('[data-f="layout"]').addEventListener('change', onLayoutChange);
        $('[data-f="render"]').addEventListener('change', onRenderChange);
        $('[data-img-upload]').addEventListener('click', pickImageFile);
        $('[data-img-pick]').addEventListener('change', (e) => { if (e.target.value) setImage(e.target.value); });
        $('[data-imgbox]').addEventListener('click', onImgboxClick);
        $('[data-imgbox]').addEventListener('mousedown', onPtMouseDown);
        $('[data-pts-sides]').addEventListener('click', () => {
            imgPoints = [{ id: 'l', rx: 0, ry: 0.5 }, { id: 'r', rx: 1, ry: 0.5 }, { id: 't', rx: 0.5, ry: 0 }, { id: 'b', rx: 0.5, ry: 1 }];
            renderImgPoints();
        });
        $('[data-pts-clear]').addEventListener('click', () => { imgPoints = []; renderImgPoints(); });
        $('[data-edit-sel]').addEventListener('change', (e) => {
            const id = e.target.value;
            if (id) loadInto(id); else resetForm();
        });
        overlay.querySelectorAll('[data-f]').forEach((el) => {
            el.addEventListener('input', renderPreview);
            el.addEventListener('change', renderPreview);
        });
        return overlay;
    }

    // Aplica estilos en LÍNEA a la estructura del modal para que se vea y se contenga
    // bien aunque el stylesheet inyectado no llegue a aplicarse (robustez total).
    function hardenStyles() {
        const set = (sel, css) => overlay.querySelectorAll(sel).forEach((el) => { el.style.cssText += ';' + css; });
        const cssVar = (name, fb) => { const v = getComputedStyle(document.body).getPropertyValue(name).trim(); return v || fb; };
        const panelBg = cssVar('--panel-1', '#ffffff');
        const panel2 = cssVar('--panel-2', '#f8fafc');
        const text = cssVar('--text', '#1f2937');
        const border = cssVar('--border', '#cbd5e1');
        set('.ne-sb', 'width:min(920px,96vw);max-height:88vh;display:flex;flex-direction:column;' +
            'background:' + panelBg + ';color:' + text + ';border:1px solid ' + border + ';border-radius:12px;' +
            'box-shadow:0 20px 50px rgba(0,0,0,.3);overflow:hidden');
        set('.ne-sb-head', 'display:flex;align-items:center;gap:8px;padding:12px 16px;font-weight:700;border-bottom:1px solid ' + border);
        set('.ne-sb-head button[data-x]', 'margin-left:auto;border:none;background:none;font-size:20px;line-height:1;cursor:pointer;color:' + text);
        set('.ne-sb-body', 'display:flex;gap:14px;overflow:auto;padding:14px 16px;flex:1 1 auto');
        set('.ne-sb-form', 'flex:1 1 55%;min-width:260px;display:flex;flex-direction:column;gap:10px');
        set('.ne-sb-side', 'flex:1 1 42%;min-width:220px;display:flex;flex-direction:column;gap:8px');
        set('.ne-sb-row', 'display:flex;gap:8px;align-items:center;flex-wrap:wrap');
        set('.ne-sb-row>label', 'font-size:12px;font-weight:600;min-width:96px');
        set('.ne-sb-fld', 'display:flex;flex-direction:column;gap:3px');
        set('.ne-sb-fld>span', 'font-size:11px;font-weight:600;opacity:.7');
        set('.ne-sb-sec', 'font-size:11px;text-transform:uppercase;letter-spacing:.04em;font-weight:700;opacity:.65;margin-top:4px');
        set('.ne-sb-colors', 'display:grid;grid-template-columns:repeat(3,1fr);gap:8px');
        set('.ne-sb-color', 'display:flex;align-items:center;gap:6px;font-size:12px');
        set('.ne-sb input[type=text]', 'font-size:13px;padding:6px 8px;border:1px solid ' + border + ';border-radius:8px;background:' + panelBg + ';color:' + text + ';outline:none;flex:1 1 auto;min-width:120px');
        set('.ne-sb input[type=number]', 'font-size:13px;padding:6px 8px;border:1px solid ' + border + ';border-radius:8px;background:' + panelBg + ';color:' + text + ';outline:none;width:82px');
        set('.ne-sb select', 'font-size:13px;padding:6px 8px;border:1px solid ' + border + ';border-radius:8px;background:' + panelBg + ';color:' + text + ';outline:none;min-width:150px');
        set('.ne-sb input[type=color]', 'width:38px;height:30px;padding:0;border:1px solid ' + border + ';border-radius:6px;background:none;cursor:pointer');
        set('.ne-sb-prev-wrap', 'border:1px solid ' + border + ';border-radius:10px;background:' + panel2 + ';display:flex;align-items:center;justify-content:center;overflow:hidden;min-height:220px');
        set('.ne-sb-hint', 'font-size:11px;opacity:.7;line-height:1.35');
        set('.ne-sb-foot', 'display:flex;gap:8px;padding:12px 16px;align-items:center;border-top:1px solid ' + border);
        set('.ne-sb-foot .spacer', 'margin-left:auto');
        set('.ne-sb-foot .del', 'border:1px solid #ef4444;background:' + panelBg + ';color:#ef4444;border-radius:8px;padding:6px 12px;font-size:13px;cursor:pointer');
        set('.ne-sb-foot .ghost', 'padding:6px 12px;font-size:13px;border:1px solid ' + border + ';border-radius:8px;background:' + panelBg + ';color:' + text + ';cursor:pointer');
        set('.ne-sb-foot .primary', 'background:#2563EB;border:1px solid #2563EB;color:#fff;border-radius:8px;padding:6px 14px;font-size:13px;cursor:pointer');
        // A3-B: botones/select del modo imagen (en el cuerpo, no en el pie → hay que estilarlos aparte).
        set('.ne-sb .ghost', 'padding:6px 10px;font-size:13px;border:1px solid ' + border + ';border-radius:8px;background:' + panelBg + ';color:' + text + ';cursor:pointer');
        set('.ne-sb-imgtools button', 'font-size:12px;padding:5px 10px;border:1px solid ' + border + ';border-radius:7px;background:' + panelBg + ';color:' + text + ';cursor:pointer');
        set('.ne-sb-imgwrap', 'display:flex;flex-direction:column;gap:8px');
        set('.ne-sb-imgtools', 'display:flex;gap:6px;flex-wrap:wrap;justify-content:center');
    }
    const varColor = (n, fb) => (getComputedStyle(document.body).getPropertyValue(n).trim() || fb);

    function onLayoutChange() {
        const layout = $('[data-f="layout"]').value;
        $('[data-grid-fields]').style.display = layout === 'stack' ? 'none' : '';
        $('[data-stack-fields]').style.display = layout === 'stack' ? '' : 'none';
        renderPreview();
    }

    // ── A3-B: modo Imagen ──────────────────────────────────────────────────────
    function onRenderChange() {
        renderMode = $('[data-f="render"]').value === 'image' ? 'image' : 'procedural';
        const img = renderMode === 'image';
        const show = (sel, on) => { const e = $(sel); if (e) e.style.display = on ? '' : 'none'; };
        show('[data-proc-fields]', !img);
        show('[data-image-fields]', img);
        show('[data-prev-wrap]', !img);
        show('[data-imgedit]', img);
        show('[data-hint-proc]', !img);
        show('[data-hint-image]', img);
        if (img) { populatePick(); refreshImageEditor(); } else { renderPreview(); }
    }
    function populatePick() {
        const sel = $('[data-img-pick]'); if (!sel) return;
        const cat = window.ICON_CAT || {}, names = window.ICON_NAMES || {}, icons = window.ICONS || {};
        const opts = Object.keys(cat).filter((k) => cat[k] === 'personalizados' && icons[k])
            .map((k) => '<option value="' + icons[k] + '">' + escapeHtml(names[k] || k) + '</option>').join('');
        sel.innerHTML = '<option value="">— Elegir de Personalizados —</option>' + opts;
    }
    function pickImageFile() {
        // Sube a la carpeta propia de shapes (no a Personalizados) para no duplicar como nodo.
        const up = window.SHAPE_IMAGE_UPLOAD_URL || window.CUSTOM_ICON_URL;
        if (!up) { notify('Endpoint de subida no configurado.'); return; }
        const inp = document.createElement('input');
        inp.type = 'file'; inp.accept = '.png,.svg,.jpg,.jpeg,image/png,image/svg+xml,image/jpeg';
        inp.addEventListener('change', async () => {
            const f = inp.files && inp.files[0]; if (!f) return;
            const fd = new FormData(); fd.append('image', f);
            try {
                const r = await fetch(up, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }, body: fd });
                const data = await r.json().catch(() => ({}));
                if (!r.ok || !data.ok || !data.url) { notify((data && data.message) || 'No se pudo subir la imagen.'); return; }
                populatePick();
                setImage(data.url);
            } catch (e) { console.error('[NE] subir imagen shape', e); notify('Error de red al subir.'); }
        });
        inp.click();
    }
    function setImage(url) {
        imgUrl = url;
        const im = new Image();
        im.onload = () => {
            imgNatW = im.naturalWidth || 0; imgNatH = im.naturalHeight || 0;
            if (imgNatW && imgNatH) { // tamaño base con el aspecto real de la imagen
                const bw = Math.min(220, imgNatW);
                set('w', Math.round(bw)); set('h', Math.max(16, Math.round(bw * imgNatH / imgNatW)));
            }
            refreshImageEditor();
        };
        im.onerror = () => refreshImageEditor();
        im.src = url;
        refreshImageEditor();
    }
    function refreshImageEditor() {
        const box = $('[data-imgbox]'); if (!box) return;
        const bd = varColor('--border', '#cbd5e1'), bg = varColor('--panel-1', '#fff');
        // Estilos base en LÍNEA (robustez ante el stylesheet inyectado).
        box.style.cssText = 'position:relative;display:block;margin:0 auto;border:1px solid ' + bd +
            ';border-radius:8px;background:' + bg + ';overflow:visible;line-height:0;cursor:crosshair';
        if (!imgUrl) {
            box.style.cursor = 'default';
            box.innerHTML = '<div style="padding:34px 18px;text-align:center;font-size:12px;opacity:.6;line-height:1.4">Sube o elige una imagen para empezar.</div>';
            return;
        }
        box.innerHTML = '<img data-imgel alt="" style="display:block">';
        const el = box.querySelector('[data-imgel]');
        const applySize = () => {
            const natW = el.naturalWidth || imgNatW || 300, natH = el.naturalHeight || imgNatH || 200;
            // La caja se ajusta EXACTAMENTE a la imagen mostrada (sin desbordar el panel),
            // así el mapeo clic→punto es directo (la caja == la imagen).
            const avail = Math.max(160, ((($('[data-imgedit]') || {}).clientWidth) || 320) - 4);
            let dw = Math.min(avail, natW), dh = dw * natH / natW;
            const maxH = 300; if (dh > maxH) { dh = maxH; dw = dh * natW / natH; }
            el.style.width = Math.round(dw) + 'px'; el.style.height = Math.round(dh) + 'px'; el.style.maxWidth = '100%';
            box.style.width = Math.round(dw) + 'px';
            renderImgPoints();
        };
        if (el.complete && el.naturalWidth) applySize(); else el.onload = applySize;
        el.src = imgUrl;
    }
    function renderImgPoints() {
        const box = $('[data-imgbox]'); if (!box || !imgUrl) return;
        box.querySelectorAll('.ne-sb-pt').forEach((d) => d.remove());
        imgPoints.forEach((p, i) => {
            const dot = document.createElement('div');
            dot.className = 'ne-sb-pt'; dot.setAttribute('data-i', i);
            dot.style.cssText = 'position:absolute;width:14px;height:14px;margin:-7px 0 0 -7px;border-radius:50%;' +
                'box-sizing:border-box;background:rgba(22,163,74,.30);border:2px solid #16A34A;cursor:move;z-index:2;' +
                'left:' + (p.rx * 100) + '%;top:' + (p.ry * 100) + '%';
            const x = document.createElement('div');
            x.className = 'x'; x.setAttribute('data-del-pt', i); x.innerHTML = '&times;';
            x.style.cssText = 'position:absolute;top:-9px;right:-9px;width:15px;height:15px;border-radius:50%;' +
                'background:#ef4444;color:#fff;font-size:11px;line-height:14px;text-align:center;cursor:pointer';
            dot.appendChild(x);
            box.appendChild(dot);
        });
    }
    function onImgboxClick(e) {
        if (!imgUrl || _ptDrag) return;
        if (e.target.closest('.ne-sb-pt')) return; // clic sobre un punto → no añadir
        const box = $('[data-imgbox]'); const r = box.getBoundingClientRect();
        if (!r.width || !r.height) return;
        const rx = Math.max(0, Math.min(1, (e.clientX - r.left) / r.width));
        const ry = Math.max(0, Math.min(1, (e.clientY - r.top) / r.height));
        imgPoints.push({ id: 'c' + Date.now() + imgPoints.length, rx, ry });
        renderImgPoints();
    }
    function onPtMouseDown(e) {
        const del = e.target.closest('[data-del-pt]');
        if (del) { e.preventDefault(); e.stopPropagation(); imgPoints.splice(parseInt(del.getAttribute('data-del-pt'), 10), 1); renderImgPoints(); return; }
        const dot = e.target.closest('.ne-sb-pt'); if (!dot) return;
        e.preventDefault(); e.stopPropagation();
        const i = parseInt(dot.getAttribute('data-i'), 10);
        const box = $('[data-imgbox]');
        const move = (ev) => {
            _ptDrag = true;
            const r = box.getBoundingClientRect(); if (!r.width) return;
            const rx = Math.max(0, Math.min(1, (ev.clientX - r.left) / r.width));
            const ry = Math.max(0, Math.min(1, (ev.clientY - r.top) / r.height));
            if (imgPoints[i]) { imgPoints[i].rx = rx; imgPoints[i].ry = ry; dot.style.left = (rx * 100) + '%'; dot.style.top = (ry * 100) + '%'; }
        };
        const up = () => { document.removeEventListener('mousemove', move); document.removeEventListener('mouseup', up); setTimeout(() => { _ptDrag = false; }, 0); };
        document.addEventListener('mousemove', move);
        document.addEventListener('mouseup', up);
    }

    // Lee el formulario → objeto plantilla (misma forma que shapes.js / servidor).
    function collect() {
        const num = (sel, d) => { const v = parseFloat($('[data-f="' + sel + '"]').value); return isNaN(v) ? d : v; };
        const val = (sel) => $('[data-f="' + sel + '"]').value;
        const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));

        // A3-B: plantilla por imagen (cuerpo = SVG/PNG; puntos definidos sobre la imagen).
        if (renderMode === 'image') {
            const lbl = (val('label') || '').trim();
            const image = { url: imgUrl };
            if (imgNatW) image.naturalW = imgNatW;
            if (imgNatH) image.naturalH = imgNatH;
            return {
                id: editingId || '', label: lbl || 'Shape',
                shortLabel: (val('shortLabel') || '').trim() || lbl || 'Shape',
                aspect: 'variable', render: 'image', image,
                body: { w: clamp(Math.round(num('w', 160)), 24, 2000), h: clamp(Math.round(num('h', 120)), 16, 1200) },
                labelStyle: { fill: val('labelFill') },
                // 0..1 (interno) → centrada (−0.5..+0.5), que es lo que usa el motor.
                connectionPoints: imgPoints.map((p, i) => ({ id: p.id || ('c' + i), rx: p.rx - 0.5, ry: p.ry - 0.5 })),
                allowFloating: $('[data-f="allowFloating"]').checked,
            };
        }

        const layout = val('layout');
        let decor;
        if (layout === 'stack') {
            const members = clamp(Math.round(num('members', 3)), 2, 8);
            const ppm = clamp(Math.round(num('portsPerMember', 12)), 1, 48);
            const rpm = clamp(Math.round(num('portRowsPerMember', 1)), 1, 4);
            decor = { members, portsPerMember: ppm, portRowsPerMember: rpm, portRows: 1, portCount: members * ppm };
        } else {
            decor = {
                portRows: clamp(Math.round(num('portRows', 2)), 1, 6),
                portCount: clamp(Math.round(num('portCount', 24)), 1, 96),
                portsAsDrawing: true,
            };
        }
        const label = (val('label') || '').trim();
        return {
            id: editingId || '',
            label: label || 'Shape',
            shortLabel: (val('shortLabel') || '').trim() || label || 'Shape',
            aspect: 'variable',
            body: {
                w: clamp(Math.round(num('w', 300)), 60, 1200),
                h: clamp(Math.round(num('h', 74)), 24, 600),
                fill: val('bodyFill'), stroke: val('bodyStroke'),
                radius: clamp(num('radius', 8), 0, 40),
            },
            accent: val('accent'),
            decor,
            port: { fill: val('portFill'), stroke: val('portStroke'), radius: 2 },
            labelStyle: { fill: val('labelFill') },
            connectionPoints: [],
            allowFloating: $('[data-f="allowFloating"]').checked,
        };
    }

    function ensurePreviewCanvas() {
        if (prev) return prev;
        const fabric = window.fabric; if (!fabric) return null;
        prev = new fabric.StaticCanvas($('[data-prev]'), { backgroundColor: 'transparent', renderOnAddRemove: false });
        return prev;
    }

    function renderPreview() {
        if (renderMode === 'image') return; // el editor de imagen se gestiona aparte
        const s = ns(); const pc = ensurePreviewCanvas();
        if (!s || !pc || !window.fabric) return;
        const t = collect();
        s.TEMPLATES[PREVIEW_ID] = t; // registrado sólo para previsualizar
        pc.clear();
        let g = null;
        try { g = s.createDevice(pc, { id: '__prev__', template: PREVIEW_ID, left: 0, top: 0, label: t.shortLabel }); } catch (e) { g = null; }
        if (g) {
            const PW = pc.getWidth(), PH = pc.getHeight();
            const gw = g.getScaledWidth() + 28, gh = g.getScaledHeight() + 40;
            const z = Math.min(PW / gw, PH / gh, 1.3);
            pc.setZoom(z > 0 ? z : 1);
            g.setPositionByOrigin(new window.fabric.Point(PW / (2 * (z || 1)), PH / (2 * (z || 1))), 'center', 'center');
            g.setCoords();
        }
        pc.requestRenderAll();
    }

    // ── Estado del formulario ─────────────────────────────────────────────────
    function set(sel, v) { const el = $('[data-f="' + sel + '"]'); if (el) el.value = v; }
    function resetForm() {
        editingId = '';
        $('[data-title]').textContent = 'Nuevo Shape';
        $('[data-del]').style.display = 'none';
        $('[data-edit-sel]').value = '';
        set('label', ''); set('shortLabel', '');
        set('w', 300); set('h', 74); set('radius', 8);
        set('bodyFill', '#1f2937'); set('bodyStroke', '#0b1220'); set('accent', '#14b8a6');
        set('portFill', '#0b1a2b'); set('portStroke', '#38bdf8'); set('labelFill', '#0f172a');
        set('layout', 'grid'); set('portRows', 2); set('portCount', 24);
        set('members', 3); set('portsPerMember', 12); set('portRowsPerMember', 1);
        $('[data-f="allowFloating"]').checked = true;
        set('categoria', '');
        // A3-B: modo por defecto = procedural.
        set('render', 'procedural'); renderMode = 'procedural';
        imgUrl = ''; imgNatW = 0; imgNatH = 0; imgPoints = [];
        onLayoutChange();
        onRenderChange();
    }
    function loadInto(id) {
        const t = (window.USER_SHAPE_TEMPLATES || []).find((x) => x && x.id === id)
            || (ns() && ns().TEMPLATES[id]);
        if (!t) { resetForm(); return; }
        editingId = id;
        $('[data-title]').textContent = 'Editar Shape';
        $('[data-del]').style.display = '';
        $('[data-edit-sel]').value = id;
        set('label', t.label || ''); set('shortLabel', t.shortLabel || '');
        set('w', (t.body && t.body.w) || 300); set('h', (t.body && t.body.h) || 74);
        set('radius', (t.body && t.body.radius) != null ? t.body.radius : 8);
        set('bodyFill', (t.body && t.body.fill) || '#1f2937');
        set('bodyStroke', (t.body && t.body.stroke) || '#0b1220');
        set('accent', t.accent || '#14b8a6');
        set('portFill', (t.port && t.port.fill) || '#0b1a2b');
        set('portStroke', (t.port && t.port.stroke) || '#38bdf8');
        set('labelFill', (t.labelStyle && t.labelStyle.fill) || '#0f172a');
        set('categoria', t.categoriaLabel || '');
        // A3-B: estado del modo Imagen.
        if (t.render === 'image') {
            set('render', 'image'); renderMode = 'image';
            imgUrl = (t.image && t.image.url) || '';
            imgNatW = (t.image && t.image.naturalW) || 0;
            imgNatH = (t.image && t.image.naturalH) || 0;
            imgPoints = (t.connectionPoints || []).map((p, i) => ({ id: p.id || ('c' + i), rx: (p.rx || 0) + 0.5, ry: (p.ry || 0) + 0.5 }));
        } else {
            set('render', 'procedural'); renderMode = 'procedural';
            imgUrl = ''; imgNatW = 0; imgNatH = 0; imgPoints = [];
        }
        const d = t.decor || {};
        if (d.members && d.members > 1) {
            set('layout', 'stack');
            set('members', d.members); set('portsPerMember', d.portsPerMember || 12);
            set('portRowsPerMember', d.portRowsPerMember || 1);
        } else {
            set('layout', 'grid');
            set('portRows', d.portRows || 2); set('portCount', d.portCount || 24);
        }
        $('[data-f="allowFloating"]').checked = t.allowFloating !== false;
        onLayoutChange();
        onRenderChange();
    }
    function refreshEditSelect() {
        if (!overlay) return; // el constructor puede no estar creado (solo se abrió el gestor)
        const sel = $('[data-edit-sel]'); if (!sel) return;
        const cur = sel.value;
        const list = window.USER_SHAPE_TEMPLATES || [];
        sel.innerHTML = '<option value="">— Nueva plantilla —</option>' +
            list.map((t) => '<option value="' + t.id + '">' + escapeHtml(t.label || t.id) + '</option>').join('');
        sel.value = cur;
    }
    function escapeHtml(s) { const d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; }

    // ── Guardar / eliminar (servidor) ─────────────────────────────────────────
    async function save() {
        const t = collect();
        if (!t.label || t.label === 'Shape') {
            const el = $('[data-f="label"]'); if (el) { el.focus(); }
            notify('Ponle un nombre a la plantilla.'); return;
        }
        if (renderMode === 'image' && !imgUrl) { notify('Sube o elige una imagen para el shape.'); return; }
        const url = window.SHAPE_SAVE_URL; if (!url) { notify('Endpoint no configurado.'); return; }
        const catLabel = ($('[data-f="categoria"]').value || '').trim();
        const payload = {
            id: editingId || '', render: renderMode,
            label: t.label, shortLabel: t.shortLabel,
            body: t.body, labelStyle: t.labelStyle, allowFloating: t.allowFloating,
            categoria: catLabel, categoriaLabel: catLabel, // el backend saca el slug
        };
        if (renderMode === 'image') {
            payload.image = t.image; payload.connectionPoints = t.connectionPoints;
        } else {
            payload.accent = t.accent; payload.port = t.port;
            payload.layout = $('[data-f="layout"]').value; payload.decor = t.decor;
        }
        const btn = $('[data-save]'); btn.disabled = true;
        try {
            const r = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await r.json().catch(() => ({}));
            if (!r.ok || !data.ok) {
                const msg = (data && (data.message || (data.errors && Object.values(data.errors)[0]))) || 'No se pudo guardar.';
                notify(Array.isArray(msg) ? msg[0] : msg); return;
            }
            applyTemplate(data.template);
            closeB();
        } catch (e) { console.error('[NE] guardar shape', e); notify('Error de red al guardar.'); }
        finally { btn.disabled = false; }
    }

    async function doDelete(id) {
        const url = window.SHAPE_DELETE_URL; if (!url || !id) { return false; }
        try {
            const r = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ id }),
            });
            const data = await r.json().catch(() => ({}));
            if (!r.ok || !data.ok) { notify((data && data.message) || 'No se pudo eliminar.'); return false; }
            removeTemplate(id);
            return true;
        } catch (e) { console.error('[NE] eliminar shape', e); notify('Error de red al eliminar.'); return false; }
    }
    async function del() {
        if (!editingId) { closeB(); return; }
        const yes = await confirmDialog('¿Eliminar esta plantilla? Los diagramas que ya la usan podrían no dibujarla.',
            { title: 'Eliminar shape', okText: 'Eliminar', danger: true });
        if (!yes) return;
        if (await doDelete(editingId)) closeB();
    }

    // ── Gestor visual de shapes (vista previa + eliminar; las base no se borran) ──
    let mgr = null;
    function buildManagerDom() {
        const bd = varColor('--border', '#cbd5e1'), bg = varColor('--panel-1', '#fff'), tx = varColor('--text', '#1f2937'), mut = varColor('--text-muted', '#64748b');
        mgr = document.createElement('div');
        mgr.style.cssText = 'position:fixed;inset:0;z-index:100001;display:none;align-items:center;justify-content:center;background:rgba(15,23,42,.45)';
        mgr.innerHTML =
            '<div style="width:min(760px,95vw);max-height:86vh;display:flex;flex-direction:column;background:' + bg + ';color:' + tx + ';border:1px solid ' + bd + ';border-radius:12px;box-shadow:0 20px 50px rgba(0,0,0,.3);overflow:hidden">' +
              '<div style="display:flex;align-items:center;gap:8px;padding:12px 16px;font-weight:700;border-bottom:1px solid ' + bd + '"><i class="ri-shape-line"></i> Shapes <span style="font-weight:400;font-size:12px;color:' + mut + '">gestiona tus plantillas</span><button data-x style="margin-left:auto;border:none;background:none;font-size:20px;line-height:1;cursor:pointer;color:' + tx + '">&times;</button></div>' +
              '<div data-grid style="overflow:auto;padding:14px 16px;display:block"></div>' +
              '<div style="display:flex;gap:8px;padding:12px 16px;border-top:1px solid ' + bd + '"><button data-new style="border:1px solid #2563EB;color:#2563EB;background:' + bg + ';border-radius:8px;padding:6px 12px;font-size:13px;cursor:pointer"><i class="ri-add-line"></i> Nuevo Shape</button><button data-import style="border:1px solid ' + bd + ';color:' + tx + ';background:' + bg + ';border-radius:8px;padding:6px 12px;font-size:13px;cursor:pointer"><i class="ri-upload-2-line"></i> Importar pack</button><span style="margin-left:auto"></span><button data-ok style="background:#2563EB;border:1px solid #2563EB;color:#fff;border-radius:8px;padding:6px 14px;font-size:13px;cursor:pointer">Listo</button></div>' +
            '</div>';
        document.body.appendChild(mgr);
        mgr.addEventListener('click', (e) => { if (e.target === mgr) closeManager(); });
        mgr.querySelector('[data-x]').addEventListener('click', closeManager);
        mgr.querySelector('[data-ok]').addEventListener('click', closeManager);
        mgr.querySelector('[data-new]').addEventListener('click', () => { closeManager(); openB(); });
        mgr.querySelector('[data-import]').addEventListener('click', importPack);
        mgr.querySelector('[data-grid]').addEventListener('click', onManagerGridClick);
        wireBtnHover(mgr);
        return mgr;
    }
    function renderManagerGrid() {
        const s = ns(); if (!s || !mgr) return;
        const grid = mgr.querySelector('[data-grid]');
        const bd = varColor('--border', '#e5e7eb'), bg2 = varColor('--panel-2', '#f8fafc'), mut = varColor('--text-muted', '#64748b');
        const userIds = new Set((window.USER_SHAPE_TEMPLATES || []).map((t) => t.id));
        const all = Object.values(s.TEMPLATES || {}).filter((t) => t && t.id && t.id.indexOf('__') !== 0);
        const base = all.filter((t) => !userIds.has(t.id));
        const groups = {}; // slug → { label, items }
        all.filter((t) => userIds.has(t.id)).forEach((t) => {
            const slug = t.categoria || 'mis-shapes';
            const lbl = t.categoriaLabel || 'Mis shapes';
            if (!groups[slug]) groups[slug] = { label: lbl, items: [] };
            groups[slug].items.push(t);
        });
        const card = (t, isUser) => {
            const url = shapeThumb(t.id);
            const thumb = url ? '<img src="' + url + '" style="max-width:100%;max-height:52px;object-fit:contain">' : '<i class="ri-router-line" style="font-size:28px;color:#334155"></i>';
            const corner = isUser
                ? '<button data-del="' + t.id + '" title="Eliminar" style="position:absolute;top:-7px;right:-7px;width:22px;height:22px;border-radius:50%;border:none;background:#ef4444;color:#fff;font-size:14px;line-height:1;cursor:pointer">&times;</button>'
                : '<span title="Plantilla base (no se elimina)" style="position:absolute;top:5px;right:7px;font-size:12px;color:' + mut + '"><i class="ri-lock-line"></i></span>';
            return '<div data-edit="' + t.id + '" title="Editar" style="position:relative;border:1px solid ' + bd + ';border-radius:10px;padding:8px 6px 6px;background:' + bg2 + ';display:flex;flex-direction:column;align-items:center;gap:6px;cursor:pointer">' +
                corner + '<div style="height:54px;display:flex;align-items:center;justify-content:center">' + thumb + '</div>' +
                '<div style="font-size:12px;font-weight:600;text-align:center;line-height:1.2;word-break:break-word">' + escapeHtml(t.shortLabel || t.label || t.id) + '</div>' +
            '</div>';
        };
        const section = (title, list, isUser, slug) => {
            if (!list.length) return '';
            const exp = (isUser && slug)
                ? '<button data-export-cat="' + slug + '" title="Exportar esta categoría como pack" style="margin-left:auto;font-size:11px;padding:2px 8px;border:1px solid ' + bd + ';border-radius:6px;background:' + bg2 + ';color:' + mut + ';cursor:pointer"><i class="ri-download-2-line"></i> Exportar</button>'
                : '';
            return '<div style="display:flex;align-items:center;gap:6px;margin:10px 2px 4px"><span style="font-size:11px;text-transform:uppercase;letter-spacing:.04em;font-weight:700;color:' + mut + '">' + escapeHtml(title) + '</span>' + exp + '</div>' +
                '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;margin-bottom:6px">' + list.map((t) => card(t, isUser)).join('') + '</div>';
        };
        let html = section('Base (no se eliminan)', base, false, '');
        Object.keys(groups).sort().forEach((slug) => { html += section(groups[slug].label, groups[slug].items, true, slug); });
        grid.innerHTML = html;
    }
    function onManagerGridClick(e) {
        const del = e.target.closest('[data-del]');
        if (del) {
            e.stopPropagation();
            const id = del.getAttribute('data-del');
            confirmDialog('¿Eliminar esta plantilla? Los diagramas que ya la usan podrían no dibujarla.',
                { title: 'Eliminar shape', okText: 'Eliminar', danger: true })
                .then((yes) => { if (yes) doDelete(id).then((ok) => { if (ok) renderManagerGrid(); }); });
            return;
        }
        const exp = e.target.closest('[data-export-cat]');
        if (exp) { e.stopPropagation(); exportCategory(exp.getAttribute('data-export-cat')); return; }
        const card = e.target.closest('[data-edit]');
        if (card) { const id = card.getAttribute('data-edit'); closeManager(); openB(id); }
    }

    // ── V2: exportar / importar packs de vendor ────────────────────────────────
    function downloadJson(obj, filename) {
        const blob = new Blob([JSON.stringify(obj, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = filename;
        document.body.appendChild(a); a.click();
        setTimeout(() => { URL.revokeObjectURL(url); a.remove(); }, 100);
    }
    async function exportCategory(slug) {
        const url = window.SHAPE_EXPORT_URL; if (!url || !slug) return;
        try {
            const r = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ categoria: slug }) });
            const data = await r.json().catch(() => ({}));
            if (!r.ok || !data.ok || !data.pack) { notify((data && data.message) || 'No se pudo exportar.'); return; }
            downloadJson(data.pack, 'shapes-' + slug + '.json');
        } catch (e) { console.error('[NE] exportar pack', e); notify('Error de red al exportar.'); }
    }
    function importPack() {
        const url = window.SHAPE_IMPORT_URL; if (!url) { notify('Endpoint de importación no configurado.'); return; }
        const inp = document.createElement('input');
        inp.type = 'file'; inp.accept = '.json,application/json';
        inp.addEventListener('change', () => {
            const f = inp.files && inp.files[0]; if (!f) return;
            const rd = new FileReader();
            rd.onload = async () => {
                let pack = null;
                try { pack = JSON.parse(String(rd.result || 'null')); } catch (e) { notify('Archivo no válido.'); return; }
                if (!pack || !Array.isArray(pack.templates)) { notify('El archivo no es un pack de shapes válido.'); return; }
                try {
                    const r = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ pack }) });
                    const data = await r.json().catch(() => ({}));
                    if (!r.ok || !data.ok) { notify((data && data.message) || 'No se pudo importar.'); return; }
                    (data.templates || []).forEach((t) => applyTemplate(t));
                    renderManagerGrid();
                    notify('Importados ' + (data.count || (data.templates || []).length) + ' shape(s) en "' + ((data.category && data.category.label) || 'la categoría') + '".');
                } catch (e) { console.error('[NE] importar pack', e); notify('Error de red al importar.'); }
            };
            rd.readAsText(f);
        });
        inp.click();
    }
    function openManagerB() {
        // Reconstruye para tomar los colores del tema activo (los estilos son en línea).
        if (mgr) { mgr.remove(); mgr = null; }
        buildManagerDom();
        renderManagerGrid();
        mgr.style.display = 'flex';
    }
    function closeManager() { if (mgr) mgr.style.display = 'none'; }

    // Inyecta/actualiza la plantilla en caliente: registro + array del cliente + botón.
    function applyTemplate(tpl) {
        if (!tpl || !tpl.id) return;
        const s = ns(); if (s) s.TEMPLATES[tpl.id] = tpl;
        const arr = window.USER_SHAPE_TEMPLATES = window.USER_SHAPE_TEMPLATES || [];
        const i = arr.findIndex((x) => x && x.id === tpl.id);
        if (i >= 0) arr[i] = tpl; else arr.push(tpl);
        upsertPaletteBtn(tpl);
        refreshEditSelect();
        // A3-B: precarga la imagen y refresca la miniatura real cuando esté lista.
        if (tpl.render === 'image' && tpl.image && tpl.image.url && s && s.preloadShapeImage) {
            s.preloadShapeImage(tpl.image.url).then(() => {
                const b = paletteBtn(tpl.id); if (!b) return;
                const u = shapeThumb(tpl.id); if (u) applyThumb(b, u);
            });
        }
    }
    function removeTemplate(id) {
        const s = ns(); if (s && s.TEMPLATES) delete s.TEMPLATES[id];
        const arr = window.USER_SHAPE_TEMPLATES || [];
        const i = arr.findIndex((x) => x && x.id === id);
        if (i >= 0) arr.splice(i, 1);
        const btn = paletteBtn(id);
        if (btn) { const cat = btn.closest('.cat'); btn.remove(); adjustCatCount(cat, -1); cleanupEmptyShapeCat(cat); }
        refreshEditSelect();
    }
    // Búsqueda GLOBAL del botón por id (base o cualquier categoría de vendor).
    function paletteBtn(id) {
        return document.querySelector('#cats .icon-btn[data-key="' + id + '"]');
    }
    function adjustCatCount(catEl, delta) {
        const c = catEl && catEl.querySelector('.cat-count');
        if (c) c.textContent = String(Math.max(0, (parseInt(c.textContent, 10) || 0) + delta));
    }
    function shapeCatEl(catSlug) { return document.querySelector('#cats > .cat[data-slug="' + catSlug + '"]'); }
    function humanize(slug) { return String(slug || '').replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()); }
    // Crea (en caliente) la categoría de vendor en la paleta y la registra como visible.
    function createShapeCategory(catSlug, label) {
        const host = document.getElementById('cats'); if (!host) return null;
        const div = document.createElement('div');
        div.className = 'cat'; div.setAttribute('data-slug', catSlug); div.setAttribute('data-shapecat', '1'); div.setAttribute('data-fav', '0');
        div.innerHTML =
            '<div class="cat-header" onclick="toggleCat(this)">' +
                '<span class="cat-star" style="visibility:hidden"><i class="ri-star-line"></i></span>' +
                '<span class="cat-title" style="color:#0EA5E9"><i class="ri-shape-line"></i> ' + escapeHtml(label) + '</span>' +
                '<span class="cat-count">0</span><i class="cat-chevron ri-arrow-down-s-line"></i>' +
            '</div><div class="icon-grid cat-body" data-grid></div>';
        const base = host.querySelector(':scope > .cat[data-slug="shapes"]');
        if (base && base.nextSibling) host.insertBefore(div, base.nextSibling); else host.appendChild(div);
        if (window.NE && NE.palette && NE.palette.registerCategory) NE.palette.registerCategory(catSlug);
        return div;
    }
    function cleanupEmptyShapeCat(catEl) {
        if (!catEl || catEl.getAttribute('data-shapecat') !== '1') return;
        if (catEl.querySelectorAll('.icon-btn').length === 0) catEl.remove();
    }
    function upsertPaletteBtn(tpl) {
        const slug = tpl.categoria || 'mis-shapes';
        const catSlug = 'shape-' + slug;
        let catEl = shapeCatEl(catSlug);
        if (!catEl) catEl = createShapeCategory(catSlug, tpl.categoriaLabel || humanize(slug));
        if (!catEl) return;
        const grid = catEl.querySelector('.icon-grid'); if (!grid) return;
        let btn = paletteBtn(tpl.id);
        let created = !btn;
        if (btn && btn.closest('.cat') !== catEl) { // cambió de categoría → mover
            const oldCat = btn.closest('.cat'); btn.remove(); adjustCatCount(oldCat, -1); cleanupEmptyShapeCat(oldCat);
            btn = null; created = true;
        }
        if (!btn) {
            btn = document.createElement('button');
            btn.className = 'icon-btn';
            btn.setAttribute('data-user-shape', '1');
            btn.setAttribute('data-key', tpl.id);
            btn.setAttribute('data-cat', slug);
            btn.setAttribute('draggable', 'true');
            btn.setAttribute('ondragstart', "dragShape(event,'" + tpl.id + "')");
            btn.setAttribute('onclick', "addShapeToCanvas('" + tpl.id + "')");
            btn.innerHTML = '<i class="ri-router-line"></i><span></span>';
            grid.appendChild(btn);
            adjustCatCount(catEl, 1);
        }
        btn.setAttribute('data-label', ((tpl.label || '') + ' ' + tpl.id + ' ' + (tpl.categoriaLabel || '')).toLowerCase());
        const ic = btn.querySelector('i'); if (ic) ic.style.color = tpl.accent || '#0EA5E9';
        const sp = btn.querySelector('span'); if (sp) sp.textContent = tpl.shortLabel || tpl.label || tpl.id;
        const url = shapeThumb(tpl.id); if (url) applyThumb(btn, url); // miniatura real
    }
    // Rellena el datalist de categorías con las existentes (para sugerir al escribir).
    function populateCatDatalist() {
        const dl = $('[id="ne-sb-cats"]') || document.getElementById('ne-sb-cats'); if (!dl) return;
        const labels = new Set();
        const cats = window.SHAPE_CATS || {};
        Object.keys(cats).forEach((k) => { if (cats[k] && k !== 'mis-shapes') labels.add(cats[k]); });
        (window.USER_SHAPE_TEMPLATES || []).forEach((t) => { if (t && t.categoriaLabel && t.categoria !== 'mis-shapes') labels.add(t.categoriaLabel); });
        dl.innerHTML = [...labels].sort().map((l) => '<option value="' + escapeHtml(l) + '"></option>').join('');
    }

    // ── Miniaturas reales en la paleta (complemento) ──────────────────────────
    // Renderiza la plantilla a un canvas pequeño y usa el PNG como icono del botón,
    // así la paleta muestra el shape de verdad en vez de un icono genérico.
    function shapeThumb(id, W0, H0) {
        const s = ns(); if (!s || !window.fabric) return null;
        const tpl = s.getTemplate(id); if (!tpl) return null;
        const W = W0 || 72, H = H0 || 40;
        let c = null, url = null;
        try {
            c = new window.fabric.StaticCanvas(document.createElement('canvas'),
                { width: W, height: H, backgroundColor: 'transparent', renderOnAddRemove: false });
            s.TEMPLATES['__thumb__'] = tpl;
            const g = s.createDevice(c, { id: '__t__', template: '__thumb__', left: 0, top: 0, label: ' ' });
            delete s.TEMPLATES['__thumb__'];
            if (!g) return null;
            // Encuadra sólo el cuerpo+puertos (ignora el hueco de la etiqueta vacía).
            const gw = g.getScaledWidth() + 6, gh = (g.deviceH || g.getScaledHeight()) + 6;
            const z = Math.min(W / gw, H / gh); const zz = z > 0 ? z : 1;
            c.setZoom(zz);
            g.setPositionByOrigin(new window.fabric.Point(W / (2 * zz), H / (2 * zz)), 'center', 'center');
            g.setCoords();
            c.renderAll();
            url = c.toDataURL({ format: 'png', multiplier: 2 });
        } catch (e) { url = null; }
        finally { if (c && c.dispose) { try { c.dispose(); } catch (e) {} } }
        return url;
    }
    function applyThumb(btn, url) {
        if (!btn || !url) return;
        let img = btn.querySelector('img');
        if (!img) {
            img = document.createElement('img');
            const ic = btn.querySelector('i');
            if (ic) ic.replaceWith(img); else btn.insertBefore(img, btn.firstChild);
        }
        img.src = url; img.alt = '';
        img.style.width = '46px'; img.style.height = '26px'; img.style.objectFit = 'contain';
    }
    function shapeButtons() {
        return document.querySelectorAll('#cats > .cat[data-slug="shapes"] .icon-btn, #cats > .cat[data-shapecat="1"] .icon-btn');
    }
    function btnShapeId(b) {
        return b.getAttribute('data-key') ||
            (((b.getAttribute('onclick') || '').match(/addShapeToCanvas\('([^']+)'\)/) || [])[1]) || '';
    }
    function renderShapeThumbnails() {
        shapeButtons().forEach((b) => { const id = btnShapeId(b); if (!id) return; const u = shapeThumb(id); if (u) applyThumb(b, u); });
    }

    // ── Abrir / cerrar ────────────────────────────────────────────────────────
    function openB(id) {
        if (!overlay) buildDom();
        hardenStyles(); // re-aplica colores del tema activo (azul/blanco/negro) al abrir
        populateCatDatalist();
        refreshEditSelect();
        if (id) loadInto(id); else resetForm();
        overlay.style.display = 'flex';
        // El canvas de preview (o el editor de imagen) necesita estar visible para medir.
        requestAnimationFrame(() => {
            if (renderMode === 'image') { refreshImageEditor(); }
            else { ensurePreviewCanvas(); renderPreview(); }
        });
    }
    function closeB() {
        if (overlay) overlay.style.display = 'none';
        // Limpia la plantilla temporal de preview del registro compartido.
        const s = ns(); if (s && s.TEMPLATES && s.TEMPLATES[PREVIEW_ID]) delete s.TEMPLATES[PREVIEW_ID];
    }
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && overlay && overlay.style.display === 'flex') closeB(); });

    NE.shapeBuilder = { open: () => openB(), openEdit: (id) => openB(id), close: closeB, manage: openManagerB, renderThumbnails: renderShapeThumbnails, thumb: shapeThumb };

    // Miniaturas reales de los shapes en la paleta (built-in + usuario), al arrancar.
    // Se re-renderiza cuando terminan de precargarse las imágenes (shapes render:'image').
    const startThumbs = () => {
        try { renderShapeThumbnails(); } catch (e) { console.warn('[NE] thumbs', e); }
        const s = ns();
        if (s && s.preloadAllShapeImages) { s.preloadAllShapeImages().then(() => { try { renderShapeThumbnails(); } catch (e) {} }); }
    };
    if (window.requestAnimationFrame) requestAnimationFrame(() => setTimeout(startThumbs, 0)); else setTimeout(startThumbs, 60);

    return NE.shapeBuilder;
}
