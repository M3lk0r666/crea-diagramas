// Líneas punteadas de "anclaje": conectan una anotación (VLAN/Info) o una entidad
// con el equipo al que fue anclada en el editor 2D (campo anchorId).
import * as THREE from 'three';

const PANEL_Y = 0.6; // misma altura que los paneles (panels.js)

export function createAnchors(scene, model, nodeMap) {
    const group = new THREE.Group();

    // Paneles VLAN / Info anclados
    [...(model.vlanTables || []), ...(model.infoBoxes || [])].forEach((o) => {
        if (!o.anchorId) return;
        const target = nodeMap.get(o.anchorId);
        if (!target) return;
        const ln = dashedLine(new THREE.Vector3(o.x, PANEL_Y, o.z), target.pos);
        ln.userData.diagLayer = o.layer || 'layer1';
        group.add(ln);
    });

    // Entidades ancladas (su posición está en nodeMap por su id)
    (model.entities || []).forEach((e) => {
        if (!e.anchorId) return;
        const src = nodeMap.get(e.id);
        const target = nodeMap.get(e.anchorId);
        if (!src || !target) return;
        const ln = dashedLine(src.pos, target.pos);
        ln.userData.diagLayer = e.layer || 'layer1';
        group.add(ln);
    });

    scene.add(group);
    return group;
}

function dashedLine(a, b) {
    const geo = new THREE.BufferGeometry().setFromPoints([a.clone(), b.clone()]);
    const mat = new THREE.LineDashedMaterial({ color: 0xf97316, dashSize: 0.35, gapSize: 0.22 });
    const line = new THREE.Line(geo, mat);
    line.computeLineDistances();
    return line;
}
