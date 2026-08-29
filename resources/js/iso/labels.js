// Etiquetas de texto nítidas (HTML) sobre los objetos 3D, con CSS2DRenderer.
import { CSS2DRenderer, CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';

/** Crea el renderer de etiquetas y lo superpone sobre el canvas WebGL. */
export function createLabelRenderer(container) {
    const r = new CSS2DRenderer();
    r.setSize(container.clientWidth, container.clientHeight);
    r.domElement.style.position = 'absolute';
    r.domElement.style.top = '0';
    r.domElement.style.left = '0';
    r.domElement.style.pointerEvents = 'none';
    container.appendChild(r.domElement);
    return r;
}

/** Etiqueta con nombre (y opcional IP). Devuelve un CSS2DObject para agregar a una malla. */
export function makeLabel(name, sub) {
    const div = document.createElement('div');
    div.className = 'iso-label';
    div.innerHTML = `<div class="l-name">${esc(name)}</div>` + (sub ? `<div class="l-sub">${esc(sub)}</div>` : '');
    return new CSS2DObject(div);
}

/** Etiqueta pequeña de puerto (para los cables). */
export function makePortLabel(text) {
    const div = document.createElement('div');
    div.className = 'iso-port';
    div.textContent = text;
    return new CSS2DObject(div);
}

function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
}
