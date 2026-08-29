// network-editor/presence.js
// ─────────────────────────────────────────────────────────────────────────────
// Concurrencia — Presencia de edición ("otra persona está editando").
//
// Cada editor abierto envía un LATIDO (heartbeat) al servidor cada ~15s
// (POST NE.boot.presenceUrl). El servidor devuelve la lista de OTROS usuarios
// activos en el diagrama; si hay alguno, mostramos un aviso llamativo, centrado
// en la barra de estado inferior (#ne-statusbar). Al salir, avisamos con
// sendBeacon(leave=1) para desaparecer de inmediato.
//
// Modular: el Blade sólo aporta la costura (presenceUrl, csrfToken, userName);
// toda la lógica y el estilo viven aquí. No usa websockets (sondeo ligero).
// ─────────────────────────────────────────────────────────────────────────────

const HEARTBEAT_MS = 15000;

const CSS = `
#ne-presence{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);
  display:none;align-items:center;gap:8px;z-index:5;
  padding:4px 14px;border-radius:999px;font-size:12.5px;font-weight:600;line-height:1;
  color:#fff;background:linear-gradient(90deg,#F59E0B,#D97706);
  box-shadow:0 2px 10px rgba(217,119,6,.45);white-space:nowrap;pointer-events:none;
  max-width:60%;overflow:hidden;text-overflow:ellipsis}
#ne-presence i{font-size:15px;line-height:1}
#ne-presence .ne-pres-dot{width:8px;height:8px;border-radius:50%;background:#fff;flex-shrink:0;
  box-shadow:0 0 0 0 rgba(255,255,255,.7);animation:ne-pres-pulse 1.6s infinite}
@keyframes ne-pres-pulse{
  0%{box-shadow:0 0 0 0 rgba(255,255,255,.6)}
  70%{box-shadow:0 0 0 7px rgba(255,255,255,0)}
  100%{box-shadow:0 0 0 0 rgba(255,255,255,0)}}
#ne-conflict{position:fixed;top:14px;left:50%;transform:translateX(-50%);z-index:99999;
  display:flex;align-items:center;gap:12px;max-width:min(94vw,720px);
  padding:12px 16px;border-radius:12px;font-size:13.5px;line-height:1.35;
  color:#fff;background:linear-gradient(90deg,#DC2626,#B91C1C);
  box-shadow:0 10px 30px rgba(185,28,28,.5)}
#ne-conflict .ne-cf-ico{font-size:22px;flex-shrink:0}
#ne-conflict .ne-cf-msg b{font-weight:700}
#ne-conflict .ne-cf-acts{display:flex;gap:8px;flex-shrink:0;margin-left:4px}
#ne-conflict button{border:0;border-radius:8px;padding:7px 12px;font-size:12.5px;font-weight:600;cursor:pointer;white-space:nowrap}
#ne-conflict .ne-cf-reload{background:#fff;color:#B91C1C}
#ne-conflict .ne-cf-reload:hover{background:#fee2e2}
#ne-conflict .ne-cf-force{background:rgba(255,255,255,.18);color:#fff;border:1px solid rgba(255,255,255,.55)}
#ne-conflict .ne-cf-force:hover{background:rgba(255,255,255,.28)}
`;

export function createPresence(NE) {
    const boot = NE.boot || {};
    const url = boot.presenceUrl;
    if (!url) return; // sin costura → no-op (retrocompatible).

    const csrf = boot.csrfToken ||
        (document.querySelector('meta[name=csrf-token]') || {}).content || '';

    if (!document.getElementById('ne-presence-style')) {
        const st = document.createElement('style');
        st.id = 'ne-presence-style';
        st.textContent = CSS;
        document.head.appendChild(st);
    }

    const esc = (s) => String(s == null ? '' : s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));

    let stopped = false;
    let timer = null;

    function badgeEl() {
        const bar = document.getElementById('ne-statusbar');
        if (!bar) return null;
        if (getComputedStyle(bar).position === 'static') bar.style.position = 'relative';
        let el = document.getElementById('ne-presence');
        if (!el) {
            el = document.createElement('div');
            el.id = 'ne-presence';
            bar.appendChild(el);
        }
        return el;
    }

    function render(editors) {
        const el = badgeEl();
        if (!el) return;
        const names = (editors || []).map((e) => e && e.name).filter(Boolean);
        if (!names.length) { el.style.display = 'none'; el.innerHTML = ''; return; }
        const text = names.length === 1
            ? esc(names[0]) + ' está editando este diagrama'
            : names.length + ' personas están editando este diagrama';
        el.innerHTML = '<span class="ne-pres-dot"></span><i class="ri-user-shared-line"></i><span>' + text + '</span>';
        el.title = 'Editando ahora: ' + names.join(', ');
        el.style.display = 'inline-flex';
    }

    async function beat() {
        if (stopped) return;
        try {
            const r = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (r.ok) {
                const d = await r.json();
                render(d && d.editors);
            }
        } catch (e) { /* silencioso: si falla la red, no molestamos */ }
    }

    function leave() {
        stopped = true;
        if (timer) { clearInterval(timer); timer = null; }
        try {
            if (navigator.sendBeacon) {
                const fd = new FormData();
                fd.append('_token', csrf);       // CSRF por campo (sendBeacon no pone headers)
                fd.append('leave', '1');
                navigator.sendBeacon(url, fd);
            }
        } catch (e) { /* no-op */ }
    }

    // ── Aviso de conflicto al guardar (concurrencia optimista) ───────────────
    // Lo invoca el autosave del Blade cuando el servidor responde 409 (otra
    // persona guardó). Ofrece Recargar (traer lo último) o Guardar de todos
    // modos (sobrescribir con lo mío). Sin "cerrar": obliga a decidir para no
    // dejar el editor guardando en silencio sobre datos ajenos.
    function clearConflict() {
        const e = document.getElementById('ne-conflict');
        if (e) e.remove();
    }

    function conflict(info, handlers) {
        handlers = handlers || {};
        clearConflict();
        const el = document.createElement('div');
        el.id = 'ne-conflict';
        el.innerHTML =
            '<i class="ri-error-warning-line ne-cf-ico"></i>' +
            '<div class="ne-cf-msg"><b>Otra persona guardó cambios</b> en este diagrama. ' +
            'Si guardas ahora, sobrescribirás lo suyo.</div>' +
            '<div class="ne-cf-acts">' +
                '<button class="ne-cf-reload">Recargar</button>' +
                '<button class="ne-cf-force">Guardar de todos modos</button>' +
            '</div>';
        el.querySelector('.ne-cf-reload').addEventListener('click', () => {
            if (handlers.onReload) handlers.onReload(); else location.reload();
        });
        el.querySelector('.ne-cf-force').addEventListener('click', () => {
            if (handlers.onForce) handlers.onForce();
        });
        document.body.appendChild(el);
    }

    // Arranque: primer latido inmediato + intervalo.
    beat();
    timer = setInterval(beat, HEARTBEAT_MS);

    // Al cerrar/navegar, quitarse de la lista de inmediato.
    window.addEventListener('pagehide', leave);
    window.addEventListener('beforeunload', leave);

    NE.presence = { beat, leave, render, conflict, clearConflict };
    return NE.presence;
}
