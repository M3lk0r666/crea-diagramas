// network-editor/ui.js
// ─────────────────────────────────────────────────────────────────────────────
// UI del editor 2D (modular, como el visor 3D). Aquí vive la LÓGICA nueva del
// "marco" (zoom, pantalla completa, …) para NO saturar el Blade: el Blade sólo
// aporta el markup (botones) que llama a NE.ui.*.
//
// Bloque F-UI1 (ver docs/BACKLOG-EDITOR.md): zoom −/%/+ y pantalla completa.
// Se irá ampliando en los siguientes bloques (menús, command registry, etc.).
// ─────────────────────────────────────────────────────────────────────────────

export function initEditorUI(NE) {
    const canvas = NE && NE.state && NE.state.canvas;
    if (!canvas) return;

    const clamp = (z) => Math.min(Math.max(z, 0.1), 5);

    function updateZoomLabel() {
        const el = document.getElementById('zoom-label');
        if (el) el.textContent = Math.round(canvas.getZoom() * 100) + '%';
    }

    // Zoom centrado en el lienzo (los botones −/+ de la toolbar).
    function zoomBy(factor) {
        const z = clamp(canvas.getZoom() * factor);
        canvas.zoomToPoint({ x: canvas.width / 2, y: canvas.height / 2 }, z);
        updateZoomLabel();
    }

    // Restablece zoom a 100% y el desplazamiento (clic en el % de la toolbar).
    function zoomReset() {
        canvas.setZoom(1);
        const vpt = canvas.viewportTransform;
        vpt[4] = 0; vpt[5] = 0;
        canvas.requestRenderAll();
        updateZoomLabel();
    }

    function toggleFullscreen() {
        const d = document, el = d.documentElement;
        const req = el.requestFullscreen || el.webkitRequestFullscreen;
        const exit = d.exitFullscreen || d.webkitExitFullscreen;
        try {
            if (!d.fullscreenElement && !d.webkitFullscreenElement) { req && req.call(el); }
            else { exit && exit.call(d); }
        } catch (e) { console.warn('[NE] fullscreen no disponible', e); }
    }

    function syncFsIcon() {
        const b = document.getElementById('btn-fullscreen');
        if (!b) return;
        const on = !!(document.fullscreenElement || document.webkitFullscreenElement);
        const i = b.querySelector('i');
        if (i) i.className = on ? 'ri-fullscreen-exit-line' : 'ri-fullscreen-line';
        b.title = on ? 'Salir de pantalla completa' : 'Pantalla completa';
    }

    // El % se mantiene en sync ante CUALQUIER cambio de zoom (rueda, botones,
    // "Ajustar", restaurar…): en after:render sólo se actualiza si cambió (barato).
    let _lastZoom = null;
    canvas.on('after:render', () => {
        const z = canvas.getZoom();
        if (z !== _lastZoom) { _lastZoom = z; updateZoomLabel(); }
    });
    document.addEventListener('fullscreenchange', syncFsIcon);
    document.addEventListener('webkitfullscreenchange', syncFsIcon);

    NE.ui = Object.assign(NE.ui || {}, { zoomBy, zoomReset, updateZoomLabel, toggleFullscreen });
    updateZoomLabel();
}
