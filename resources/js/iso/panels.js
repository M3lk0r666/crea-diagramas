// Paneles de documentación (VLAN tables e Info boxes) como HTML sobre el mapa.
// Son overlays CSS2D (miran a la cámara) y se pueden contraer/expandir.
import { CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';

const PANEL_Y = 0.6; // altura a la que "flotan" sobre el piso

export function createPanels(scene, model) {
    (model.vlanTables || []).forEach((v) => scene.add(makeVlanPanel(v)));
    (model.infoBoxes || []).forEach((b) => scene.add(makeInfoPanel(b)));
}

function makeVlanPanel(v) {
    const rows = (v.data || []).map((r) =>
        `<tr><td>${esc(r.vlan)}</td><td>${esc(r.name)}</td><td>${esc(r.ip)}</td></tr>`).join('');
    const body = `<table class="iso-vlan"><thead><tr><th>VLAN</th><th>Nombre</th><th>Subred</th></tr></thead><tbody>${rows}</tbody></table>`;
    return wrapPanel(v, 'vlan', v.title || 'VLAN', body);
}

function makeInfoPanel(b) {
    const body = `<pre class="iso-note">${esc(b.text)}</pre>`;
    return wrapPanel(b, 'info', b.title || 'Info Box', body);
}

function wrapPanel(o, kind, title, bodyHtml) {
    const el = document.createElement('div');
    el.className = 'iso-panel ' + kind;
    el.innerHTML =
        `<div class="iso-panel-header"><span class="t">${esc(title)}</span>` +
        `<button class="iso-toggle" title="Contraer/expandir">▾</button></div>` +
        `<div class="iso-panel-body">${bodyHtml}</div>`;

    const toggle = el.querySelector('.iso-toggle');
    toggle.addEventListener('click', (ev) => {
        ev.stopPropagation();
        el.classList.toggle('collapsed');
        toggle.textContent = el.classList.contains('collapsed') ? '▸' : '▾';
    });

    const obj = new CSS2DObject(el);
    obj.position.set(o.x, PANEL_Y, o.z);
    obj.userData.diagLayer = o.layer || 'layer1';
    return obj;
}

function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
}
