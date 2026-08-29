// Dibuja los nodos como MALLAS GENÉRICAS por tipo (V2) y, cuando hay GLB, los reemplaza.
import * as THREE from 'three';
import { makeLabel } from './labels.js';
import { loadNodeModel } from './models.js';
import { buildNodeMesh } from './meshes.js';

const MODEL_TARGET = 3.9; // ancho objetivo para los modelos GLB

/**
 * Crea una malla por tipo + etiqueta por cada nodo del modelo.
 * @returns {Map<string,object>} id → { mesh, label, pos, node }
 */
export function createNodes(scene, model) {
    const map = new Map();

    model.nodes.forEach((n) => {
        const mesh = buildNodeMesh(n.iconKey); // Group (base en y=0), castShadow interno
        mesh.position.set(n.x, 0, n.z);
        mesh.userData.nodeId = n.id;
        mesh.userData.diagLayer = n.layer;
        scene.add(mesh);

        const label = makeLabel(n.label, n.ip);
        label.position.set(0, (mesh.userData.h || 1.4) + 0.45, 0);
        label.userData.diagLayer = n.layer;
        mesh.add(label);

        map.set(n.id, { mesh, label, pos: new THREE.Vector3(n.x, (mesh.userData.h || 1.4) / 2, n.z), node: n });
    });

    return map;
}

/**
 * Intenta cargar el GLB de cada nodo y, si existe, reemplaza el cubo por el modelo
 * (conservando la etiqueta y la posición). Los que no tengan GLB se quedan como cubo.
 */
export async function applyModels(scene, map) {
    const entries = [...map.values()];
    await Promise.all(entries.map(async (ent) => {
        const model = await loadNodeModel(ent.node.iconKey, MODEL_TARGET);
        console.log('[3D]', ent.node.iconKey, model ? '→ modelo GLB' : '→ cubo (sin GLB)');
        if (!model) return; // sin GLB → se queda el cubo

        model.position.set(ent.node.x, 0, ent.node.z); // base al piso
        model.userData.diagLayer = ent.node.layer;
        model.traverse((o) => { if (o.isMesh) o.castShadow = true; });
        scene.add(model);

        // Mover la etiqueta encima del modelo (según su altura real)
        if (ent.label) {
            ent.mesh.remove(ent.label);
            const box = new THREE.Box3().setFromObject(model);
            const h = box.max.y - box.min.y;
            ent.label.position.set(0, h + 0.35, 0);
            model.add(ent.label);
        }

        scene.remove(ent.mesh);
        ent.mesh.material?.dispose?.(); // la geometría del cubo es compartida: no se libera
        ent.mesh = model;
    }));
}
