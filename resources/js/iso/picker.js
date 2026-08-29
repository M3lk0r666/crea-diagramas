// Selección por clic (raycasting). Selecciona equipos/entidades (con plataforma de
// resaltado bajo el nodo) y también conexiones (resalta AMBOS extremos). Delega los
// efectos (popover, animación de flujo) en los callbacks del orquestador.
import * as THREE from 'three';
import { PLATE_DEFAULT } from './ports3d.js';

export function createPicker({ renderer, camera, scene, nodeMap, edgeGroup, onSelectNode, onSelectEdge, onClear }) {
    const ray = new THREE.Raycaster();
    ray.params.Line = { threshold: 0.3 };
    const mouse = new THREE.Vector2();
    let indicators = [];
    let downX = 0, downY = 0;

    // Distinguir clic de arrastre (para no seleccionar al orbitar)
    renderer.domElement.addEventListener('pointerdown', (e) => { downX = e.clientX; downY = e.clientY; });
    renderer.domElement.addEventListener('pointerup', (e) => {
        if (Math.hypot(e.clientX - downX, e.clientY - downY) > 5) return; // fue arrastre
        onClick(e);
    });

    function onClick(ev) {
        const rect = renderer.domElement.getBoundingClientRect();
        mouse.x = ((ev.clientX - rect.left) / rect.width) * 2 - 1;
        mouse.y = -((ev.clientY - rect.top) / rect.height) * 2 + 1;
        ray.setFromCamera(mouse, camera);

        // Prioridad: primero equipos/entidades; si no, conexiones (tubos).
        const meshes = [...nodeMap.values()].map((e) => e.mesh).filter((m) => m.visible);
        const nodeHits = ray.intersectObjects(meshes, true);
        if (nodeHits.length) { selectNode(findEntry(nodeHits[0].object)); return; }

        const edgeMeshes = edgeGroup ? edgeGroup.children.filter((o) => o.userData && o.userData.isEdge && o.visible) : [];
        const edgeHits = ray.intersectObjects(edgeMeshes, false);
        if (edgeHits.length) { selectEdge(edgeHits[0].object); return; }

        clear();
    }

    function findEntry(obj) {
        for (const ent of nodeMap.values()) {
            let o = obj;
            while (o) { if (o === ent.mesh) return ent; o = o.parent; }
        }
        return null;
    }

    // Elementos resaltados: si el equipo ya tiene su plataforma base, se ILUMINA esa
    // (sin dibujar otra); si no tiene (equipos sin conexiones), se dibuja un indicador.
    let highlighted = []; // { plate } | { indicator }

    function restoreHighlights() {
        highlighted.forEach((h) => {
            if (h.plate) {
                h.plate.fill.material.color.setHex(PLATE_DEFAULT.fill); h.plate.fill.material.opacity = PLATE_DEFAULT.fillOpacity;
                h.plate.edge.material.color.setHex(PLATE_DEFAULT.edge); h.plate.edge.material.opacity = PLATE_DEFAULT.edgeOpacity;
            } else if (h.indicator) { scene.remove(h.indicator); disposeGroup(h.indicator); }
        });
        highlighted = [];
    }

    function highlight(ent, fillHex, edgeHex) {
        if (ent.plate) {
            const p = ent.plate;
            p.fill.material.color.setHex(fillHex); p.fill.material.opacity = 0.5;
            p.edge.material.color.setHex(edgeHex); p.edge.material.opacity = 1;
            highlighted.push({ plate: p });
        } else {
            const g = makeIndicator(ent, fillHex, edgeHex); scene.add(g);
            highlighted.push({ indicator: g });
        }
    }

    function selectNode(ent) {
        restoreHighlights();
        if (!ent) { if (onClear) onClear(); return; }
        highlight(ent, 0x86efac, 0x22c55e); // verde claro
        if (onSelectNode) onSelectNode(ent);
    }

    function selectEdge(mesh) {
        restoreHighlights();
        const ud = mesh.userData || {};
        const fromEnt = nodeMap.get(ud.fromId), toEnt = nodeMap.get(ud.toId);
        // Iluminar la plataforma de los dos elementos que une la conexión
        [fromEnt, toEnt].forEach((ent) => { if (ent) highlight(ent, 0xf59e0b, 0xf97316); });
        if (onSelectEdge) onSelectEdge({ edgeIndex: ud.edgeIndex, fromId: ud.fromId, toId: ud.toId });
    }

    function clear() { restoreHighlights(); if (onClear) onClear(); }

    return { clear };
}

function makeIndicator(ent, fillColor, edgeColor) {
    const box = new THREE.Box3().setFromObject(ent.mesh);
    const size = new THREE.Vector3(); box.getSize(size);
    const w = Math.max(0.6, size.x) * 1.4, d = Math.max(0.6, size.z) * 1.4;
    const r = Math.min(w, d) * 0.18;

    const g = new THREE.Group();
    const shape = roundedRect(w, d, r);

    const fill = new THREE.Mesh(
        new THREE.ShapeGeometry(shape),
        new THREE.MeshBasicMaterial({ color: fillColor, transparent: true, opacity: 0.28, side: THREE.DoubleSide })
    );
    fill.rotation.x = -Math.PI / 2;
    g.add(fill);

    const edge = new THREE.LineSegments(
        new THREE.EdgesGeometry(new THREE.ShapeGeometry(shape)),
        new THREE.LineBasicMaterial({ color: edgeColor })
    );
    edge.rotation.x = -Math.PI / 2;
    g.add(edge);

    g.position.set(ent.pos.x, 0.03, ent.pos.z);
    return g;
}

function roundedRect(w, h, r) {
    const s = new THREE.Shape();
    const x = -w / 2, y = -h / 2;
    s.moveTo(x + r, y);
    s.lineTo(x + w - r, y); s.quadraticCurveTo(x + w, y, x + w, y + r);
    s.lineTo(x + w, y + h - r); s.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    s.lineTo(x + r, y + h); s.quadraticCurveTo(x, y + h, x, y + h - r);
    s.lineTo(x, y + r); s.quadraticCurveTo(x, y, x + r, y);
    return s;
}

function disposeGroup(g) {
    g.traverse((o) => { o.geometry?.dispose?.(); o.material?.dispose?.(); });
}
