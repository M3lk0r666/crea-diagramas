// V3 — Hover sobre los cables: al pasar el mouse por una conexión, se engrosa y aparece
// un tooltip con los extremos y la velocidad/medio del enlace. Raycasting acotado a rAF.
import * as THREE from 'three';

const esc = (s) => String(s == null ? '' : s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));

export function createEdgeHover({ renderer, camera, edgeGroup, edges, nodeNames, container }) {
    if (!edgeGroup) return;
    const ray = new THREE.Raycaster();
    ray.params.Line = { threshold: 0.5 };
    const mouse = new THREE.Vector2();
    const dom = renderer.domElement;

    const tip = document.createElement('div');
    tip.className = 'iso-edge-tip';
    tip.style.display = 'none';
    container.appendChild(tip);

    let hovered = null, lastE = null, pending = false;

    function restore() {
        if (hovered) { hovered.material.linewidth = hovered.userData._lw ?? 3; hovered = null; }
    }

    function move(e) {
        const rect = dom.getBoundingClientRect();
        mouse.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        mouse.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        ray.setFromCamera(mouse, camera);
        const lines = edgeGroup.children.filter((o) => o.userData && o.userData.isEdge && o.visible);
        const hits = ray.intersectObjects(lines, false);
        if (!hits.length) { restore(); tip.style.display = 'none'; return; }

        const line = hits[0].object;
        if (hovered !== line) {
            restore();
            hovered = line;
            line.userData._lw = line.material.linewidth;
            line.material.linewidth = (line.userData._lw ?? 3) + 2.5; // engrosar al pasar
        }
        const ed = edges[line.userData.edgeIndex] || {};
        const a = nodeNames.get(ed.fromId) || ed.fromId || '?';
        const b = nodeNames.get(ed.toId) || ed.toId || '?';
        const bits = [ed.speed, ed.media].filter(Boolean).join(' · ');
        tip.innerHTML = `<b>${esc(a)} &harr; ${esc(b)}</b>` + (bits ? `<span>${esc(bits)}</span>` : '');
        tip.style.display = 'block';
        tip.style.left = (e.clientX + 14) + 'px';
        tip.style.top = (e.clientY + 14) + 'px';
    }

    dom.addEventListener('pointermove', (e) => {
        lastE = e;
        if (pending) return;
        pending = true;
        requestAnimationFrame(() => { pending = false; if (lastE) move(lastE); });
    });
    dom.addEventListener('pointerleave', () => { restore(); tip.style.display = 'none'; });
}
