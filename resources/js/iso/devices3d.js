// Dibuja los Shapes (devices genéricos: switch 24/48) como cajas planas tipo switch
// y los agrega al mismo nodeMap, para que sus conexiones (y el plato + aros de la
// base, vía edges.js/ports3d.js) se rendericen igual que en nodos/entidades. (Fase E)
import * as THREE from 'three';
import { makeLabel } from './labels.js';
import { loadNodeModel } from './models.js';
import { buildDeviceMesh } from './meshes.js';

// Color de acento por plantilla (coincide con el editor 2D)
const ACCENT = {
    'switch-24': 0x14b8a6, 'switch-48': 0x6366f1, 'switch-stack': 0x7c3aed,
    router: 0x22c55e, firewall: 0xef4444, 'patch-panel': 0x94a3b8, 'access-point': 0x06b6d4,
};

export function createDevices3d(scene, model, map) {
    (model.devices || []).forEach((d) => {
        // Malla tipo switch (chasis + tira de puertos + LEDs + franja de acento). V2.
        const mesh = buildDeviceMesh(d.template, d.w, ACCENT[d.template]);
        mesh.position.set(d.x, 0, d.z);
        mesh.userData.nodeId = d.id;
        mesh.userData.diagLayer = d.layer;
        scene.add(mesh);

        const label = makeLabel(d.label, d.ip);
        label.position.set(0, (mesh.userData.h || 1.0) + 0.45, 0);
        label.userData.diagLayer = d.layer;
        mesh.add(label);

        map.set(d.id, { mesh, label, pos: new THREE.Vector3(d.x, (mesh.userData.h || 1.0) / 2, d.z), node: d });
    });
}

/**
 * Reemplaza la caja de cada Shape por su modelo GLB si existe, de forma progresiva
 * (los que no tengan GLB se quedan como caja). Convención de nombre:
 *   public/assets/models3d/shape-{plantilla}.glb
 * (p. ej. shape-router.glb, shape-firewall.glb, shape-switch-stack.glb). El prefijo
 * "shape-" evita chocar con los GLB de los íconos SVG (que usan su iconKey).
 * Sólo requiere recargar la vista 3D al soltar un GLB nuevo (no recompilar).
 */
export async function applyDeviceModels(scene, map) {
    const entries = [...map.values()].filter((e) => e.node && e.node.kind === 'device');
    await Promise.all(entries.map(async (ent) => {
        const target = Math.max(2.2, Math.min(7, (ent.node.w || 300) * 0.014));
        const model = await loadNodeModel('shape-' + ent.node.template, target);
        console.log('[3D] shape', ent.node.template, model ? '→ modelo GLB' : '→ caja (sin GLB)');
        if (!model) return; // sin GLB → se queda la caja

        model.position.set(ent.node.x, 0, ent.node.z);
        model.userData.diagLayer = ent.node.layer;
        model.userData.nodeId = ent.node.id; // seleccionable con el picker
        model.traverse((o) => { if (o.isMesh) o.castShadow = true; });
        scene.add(model);

        if (ent.label) { // reubicar la etiqueta sobre el modelo (según su altura real)
            ent.mesh.remove(ent.label);
            const box = new THREE.Box3().setFromObject(model);
            ent.label.position.set(0, (box.max.y - box.min.y) + 0.35, 0);
            model.add(ent.label);
        }
        scene.remove(ent.mesh);
        ent.mesh = model;
    }));
}
