// network-editor/exporthtml.js
// ─────────────────────────────────────────────────────────────────────────────
// Exportar el diagrama como HTML autocontenido (estilo "export HTML" de draw.io):
// un SVG vectorial con las imágenes EMBEBIDAS (data URI, funciona offline) dentro
// de una página con visor interactivo — zoom in/out (rueda y botones), pan
// (arrastrar), ajustar, 100%, pantalla completa e imprimir.
//
// Modular: el Blade no cambia; se registra el comando `exportHtml` y se añade al
// submenú Archivo → Exportar (menubar.js). Usa el canvas Fabric de NE.state.
// ─────────────────────────────────────────────────────────────────────────────

export function createExportHtml(NE) {
    const canvasOf = () => NE.state && NE.state.canvas;

    // Límites del CONTENIDO (ignora ayudas de UI) con un margen, para encuadrar.
    function contentBounds(canvas, pad) {
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity, any = false;
        canvas.getObjects().forEach((o) => {
            if (o.isHandle || o.isPortHandle || o.isFrame || o.isAnchorLine || o.isPage || o.elementType === 'badge') return;
            if (o.visible === false) return;
            const r = o.getBoundingRect(true, true);
            minX = Math.min(minX, r.left); minY = Math.min(minY, r.top);
            maxX = Math.max(maxX, r.left + r.width); maxY = Math.max(maxY, r.top + r.height); any = true;
        });
        if (!any) return { x: 0, y: 0, w: canvas.getWidth(), h: canvas.getHeight() };
        pad = pad == null ? 30 : pad;
        return { x: minX - pad, y: minY - pad, w: (maxX - minX) + 2 * pad, h: (maxY - minY) + 2 * pad };
    }

    // Marca/desmarca como excluidos de la exportación los objetos que son sólo UI,
    // para que no salgan en el SVG (tiradores, aros de puerto ocultos, marco, y la
    // superposición de hojas/cajetín isPage — sus datos ya van en el encabezado).
    function toggleUiExcluded(canvas, on) {
        canvas.getObjects().forEach((o) => {
            if (o.isHandle || o.isPortHandle || o.isFrame || o.isAnchorLine || o.isPort || o.isPage) {
                o.excludeFromExport = on;
            }
        });
    }

    // Embebe en el SVG las imágenes referenciadas por URL (mismo origen) como data URI.
    async function inlineImages(svg) {
        const urls = new Set();
        const re = /(?:xlink:href|href)\s*=\s*"([^"]+)"/g;
        let m;
        while ((m = re.exec(svg))) {
            const u = m[1];
            if (u && !u.startsWith('data:') && (/^https?:/i.test(u) || u.charAt(0) === '/')) urls.add(u);
        }
        const map = {};
        await Promise.all([...urls].map(async (u) => {
            try {
                const r = await fetch(u);
                const b = await r.blob();
                map[u] = await new Promise((res) => { const fr = new FileReader(); fr.onload = () => res(fr.result); fr.onerror = () => res(null); fr.readAsDataURL(b); });
            } catch (e) { map[u] = null; }
        }));
        return svg.replace(/((?:xlink:href|href)\s*=\s*")([^"]+)(")/g, (full, a, u, z) => (map[u] ? a + map[u] + z : full));
    }

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c])); }

    // Lee el cajetín/encabezado vigente del Blade (title/subtitle/version/date).
    function getTitleBlock() {
        try {
            const g = NE.state && NE.state.getTitleBlock;
            const tb = typeof g === 'function' ? g() : null;
            if (tb && (tb.title || tb.subtitle || tb.version || tb.date)) return tb;
        } catch (e) { /* sin cajetín */ }
        return null;
    }

    // Banda de presentación (encabezado) para la parte superior del HTML exportado.
    function headerHtml(tb) {
        if (!tb) return '';
        const meta = [];
        if (tb.version) meta.push('<span class="hd-meta"><b>Versión</b> ' + esc(tb.version) + '</span>');
        if (tb.date) meta.push('<span class="hd-meta"><b>Fecha</b> ' + esc(tb.date) + '</span>');
        return '<header class="hd">' +
            '<div class="hd-main">' +
            (tb.title ? '<div class="hd-title">' + esc(tb.title) + '</div>' : '') +
            (tb.subtitle ? '<div class="hd-sub">' + esc(tb.subtitle) + '</div>' : '') +
            '</div>' +
            (meta.length ? '<div class="hd-metas">' + meta.join('') + '</div>' : '') +
            '</header>';
    }

    function buildHtml(svg, name, w, h, tb) {
        const hasHd = !!tb;
        const header = headerHtml(tb);
        const CSS =
            'html,body{margin:0;height:100%;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#eef1f5;color:#1f2937}' +
            'body{display:flex;flex-direction:column}' +
            '.hd{flex-shrink:0;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 20px;' +
            'background:linear-gradient(90deg,#0f172a,#1e293b);color:#f8fafc;border-bottom:3px solid #E4007C}' +
            '.hd-title{font-weight:800;font-size:19px;line-height:1.2;letter-spacing:.2px}' +
            '.hd-sub{font-size:13px;color:#cbd5e1;margin-top:2px}' +
            '.hd-metas{display:flex;gap:18px;flex-shrink:0;text-align:right}' +
            '.hd-meta{font-size:12px;color:#e2e8f0;white-space:nowrap}' +
            '.hd-meta b{display:block;font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8}' +
            '.tb{flex-shrink:0;height:46px;display:flex;align-items:center;gap:6px;padding:0 12px;' +
            'background:#111827;color:#e5e7eb;z-index:10;box-shadow:0 1px 6px rgba(0,0,0,.25)}' +
            '.tb .ttl{font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:40vw}' +
            '.tb .sp{flex:1}' +
            '.tb button{background:#1f2937;color:#e5e7eb;border:1px solid #374151;border-radius:8px;padding:6px 10px;font-size:13px;cursor:pointer}' +
            '.tb button:hover{background:#374151}' +
            '.tb .pct{min-width:52px;text-align:center;font-size:12px;color:#9ca3af}' +
            '.stage{position:relative;flex:1;overflow:hidden;background:#eef1f5;cursor:grab}' +
            '.stage.drag{cursor:grabbing}' +
            '.wrap{position:absolute;top:0;left:0;transform-origin:0 0;will-change:transform}' +
            '.wrap svg{display:block;box-shadow:0 4px 24px rgba(0,0,0,.12);background:#fff}' +
            '@media print{body{display:block}.tb{display:none}.hd{border-bottom:2px solid #E4007C}' +
            '.stage{position:static;overflow:visible;background:#fff}.wrap{position:static;transform:none!important}' +
            '.wrap svg{box-shadow:none;width:100%;height:auto}}';
        const JS =
            '(function(){var W=' + w + ',H=' + h + ';var stage=document.getElementById("stage"),wrap=document.getElementById("wrap"),pct=document.getElementById("pct");' +
            'var s=1,tx=0,ty=0;function cl(v){return Math.max(0.05,Math.min(8,v));}' +
            'function ap(){wrap.style.transform="translate("+tx+"px,"+ty+"px) scale("+s+")";if(pct)pct.textContent=Math.round(s*100)+"%";}' +
            'function fit(){var r=stage.getBoundingClientRect();var z=Math.min(r.width/W,r.height/H)*0.95;z=cl(z);s=z;tx=(r.width-W*z)/2;ty=(r.height-H*z)/2;ap();}' +
            'function zoomAt(mx,my,f){var ns=cl(s*f);tx=mx-(mx-tx)*(ns/s);ty=my-(my-ty)*(ns/s);s=ns;ap();}' +
            'document.querySelector(".tb").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;var a=b.getAttribute("data-a");var r=stage.getBoundingClientRect();' +
            'if(a==="in")zoomAt(r.width/2,r.height/2,1.2);else if(a==="out")zoomAt(r.width/2,r.height/2,1/1.2);else if(a==="fit")fit();' +
            'else if(a==="reset"){s=1;tx=(r.width-W)/2;ty=(r.height-H)/2;ap();}else if(a==="full"){if(document.fullscreenElement)document.exitFullscreen();else document.documentElement.requestFullscreen();}else if(a==="print")window.print();});' +
            'stage.addEventListener("wheel",function(e){e.preventDefault();var r=stage.getBoundingClientRect();zoomAt(e.clientX-r.left,e.clientY-r.top,e.deltaY<0?1.1:1/1.1);},{passive:false});' +
            'var dr=false,px=0,py=0;stage.addEventListener("mousedown",function(e){dr=true;px=e.clientX;py=e.clientY;stage.classList.add("drag");});' +
            'window.addEventListener("mousemove",function(e){if(!dr)return;tx+=e.clientX-px;ty+=e.clientY-py;px=e.clientX;py=e.clientY;ap();});' +
            'window.addEventListener("mouseup",function(){dr=false;stage.classList.remove("drag");});' +
            'window.addEventListener("resize",function(){ap();});fit();})();';
        return '<!doctype html>\n<html lang="es">\n<head>\n<meta charset="utf-8"/>\n' +
            '<meta name="viewport" content="width=device-width, initial-scale=1"/>\n' +
            '<title>' + esc(name) + '</title>\n<style>' + CSS + '</style>\n</head>\n<body>\n' +
            header + '\n' +
            '<div class="tb"><span class="ttl">' + esc(hasHd ? '' : name) + '</span><span class="sp"></span>' +
            '<button data-a="out" title="Alejar">−</button><span class="pct" id="pct">100%</span><button data-a="in" title="Acercar">+</button>' +
            '<button data-a="fit" title="Ajustar a la ventana">Ajustar</button><button data-a="reset" title="Tamaño real">100%</button>' +
            '<button data-a="full" title="Pantalla completa">⛶ Pantalla</button><button data-a="print" title="Imprimir">🖨 Imprimir</button></div>\n' +
            '<div class="stage" id="stage"><div class="wrap" id="wrap">\n' + svg + '\n</div></div>\n' +
            '<script>' + JS + '</script>\n</body>\n</html>';
    }

    function download(html, filename) {
        const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = filename;
        document.body.appendChild(a); a.click();
        setTimeout(() => { URL.revokeObjectURL(url); a.remove(); }, 120);
    }

    async function exportHtml() {
        const canvas = canvasOf(); if (!canvas || !canvas.toSVG) return;
        canvas.discardActiveObject();
        const b = contentBounds(canvas, 30);
        let svg;
        toggleUiExcluded(canvas, true);
        try {
            canvas.requestRenderAll();
            svg = canvas.toSVG({ suppressPreamble: true, viewBox: { x: b.x, y: b.y, width: b.w, height: b.h }, width: b.w, height: b.h });
        } finally {
            toggleUiExcluded(canvas, false);
            canvas.requestRenderAll();
        }
        if (typeof window.flashMsg === 'function') window.flashMsg('Preparando HTML…');
        try { svg = await inlineImages(svg); } catch (e) { /* si falla, se exporta con URLs */ }
        const name = (NE.boot && NE.boot.projectName) || 'diagrama';
        const tb = getTitleBlock();
        download(buildHtml(svg, name, Math.round(b.w), Math.round(b.h), tb), name + '.html');
    }

    NE.exportHtml = exportHtml;
    if (NE.commands && NE.commands.register) {
        NE.commands.register('exportHtml', { label: 'HTML interactivo…', run: exportHtml });
    }
    return NE.exportHtml;
}
