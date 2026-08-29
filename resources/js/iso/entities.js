// Dibuja las Entidades como tarjetas (caja redondeada con banda de color) y las agrega
// al mismo mapa de nodos, para que las conexiones que las usan como extremo se rendericen.
import * as THREE from 'three';
import { makeLabel } from './labels.js';
import { buildEntityMesh } from './meshes.js';

export function createEntities(scene, model, map) {
    (model.entities || []).forEach((e) => {
        const mesh = buildEntityMesh(e.headerColor); // Group (base en y=0)
        mesh.position.set(e.x, 0, e.z);
        mesh.userData.nodeId = e.id;
        mesh.userData.diagLayer = e.layer;
        scene.add(mesh);

        const label = makeLabel(e.label, e.ip); // solo nombre + IP; el detalle va en el popover
        label.position.set(0, (mesh.userData.h || 1.0) + 0.45, 0);
        label.userData.diagLayer = e.layer;
        mesh.add(label);

        map.set(e.id, { mesh, label, pos: new THREE.Vector3(e.x, (mesh.userData.h || 1.0) / 2, e.z), node: e });
    });
}
