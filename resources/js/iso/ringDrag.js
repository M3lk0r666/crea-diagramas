// Arrastre de los aros de anclaje en el visor 3D (SOLO en la vista, no se guarda).
// Al arrastrar un aro, se mueve sobre el piso y la línea + su etiqueta lo siguen.
import * as THREE from 'three';

const BASE_Y = 0.16; // altura de las líneas (igual que edges.js)

export function createRingDrag({ renderer, camera, controls, rings }) {
    const ray = new THREE.Raycaster();
    const mouse = new THREE.Vector2();
    const plane = new THREE.Plane();
    const hit = new THREE.Vector3();
    const dom = renderer.domElement;
    let dragging = null;

    function setMouse(e) {
        const r = dom.getBoundingClientRect();
        mouse.x = ((e.clientX - r.left) / r.width) * 2 - 1;
        mouse.y = -((e.clientY - r.top) / r.height) * 2 + 1;
    }

    dom.addEventListener('pointerdown', (e) => {
        setMouse(e); ray.setFromCamera(mouse, camera);
        const vis = rings.filter((r) => r.visible && r.userData.anchor);
        const hits = ray.intersectObjects(vis, false);
        if (hits.length) {
            dragging = hits[0].object;
            controls.enabled = false; // no orbitar/pan mientras se arrastra el aro
            plane.set(new THREE.Vector3(0, 1, 0), -dragging.position.y); // plano horizontal a la altura del aro
        }
    });

    dom.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        setMouse(e); ray.setFromCamera(mouse, camera);
        if (ray.ray.intersectPlane(plane, hit)) {
            dragging.position.set(hit.x, dragging.position.y, hit.z);
            updateAnchor(dragging.userData.anchor, hit.x, hit.z);
        }
    });

    window.addEventListener('pointerup', () => { if (dragging) { dragging = null; controls.enabled = true; } });
}

// Reubica el EXTREMO de la línea (Line2) y su etiqueta al mover el aro, conservando los
// quiebres intermedios (V4.3c): sólo se mueve el primer/último punto de la polilínea.
function updateAnchor(desc, x, z) {
    if (!desc) return;
    const line = desc.line;
    const pts = line.userData.pts || [line.userData.pA, line.userData.pB];
    const endPt = desc.end === 'A' ? pts[0] : pts[pts.length - 1];
    endPt.set(x, BASE_Y, z);

    const arr = [];
    pts.forEach((p) => arr.push(p.x, p.y, p.z));
    line.geometry.setPositions(arr);
    line.computeLineDistances();

    if (desc.label) { // etiqueta separada del aro, hacia el punto ADYACENTE (no el otro extremo)
        const adj = desc.end === 'A' ? pts[1] : pts[pts.length - 2];
        const dx = adj.x - endPt.x, dz = adj.z - endPt.z, len = Math.hypot(dx, dz) || 1;
        desc.label.position.set(endPt.x + dx / len * 0.8, BASE_Y + 0.25, endPt.z + dz / len * 0.8);
    }
}
