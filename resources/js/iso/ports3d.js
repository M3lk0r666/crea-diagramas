// Puertos en la BASE de cada elemento (estilo isoflow): un rectángulo claro sobre la
// base y, en su perímetro, ANILLOS PLANOS donde se conecta cada línea. Las posiciones
// las calcula edges.js (entry.connAnchors), repartidas por rumbo, así no se cruzan.
import * as THREE from "three";
import { PORT_PLATE } from "./config.js";

const RING_IN = 0.05,
    RING_OUT = 0.17;

export function createPorts3d(scene, nodeMap) {
    const group = new THREE.Group();
    const ringGeo = new THREE.RingGeometry(RING_IN, RING_OUT, 28);
    const ringMat = new THREE.MeshBasicMaterial({
        color: 0x2563eb,
        side: THREE.DoubleSide,
    });
    const rings = []; // aros arrastrables (para ringDrag)

    for (const ent of nodeMap.values()) {
        const anchors = ent.connAnchors || [];
        if (!anchors.length) continue; // solo elementos con conexiones

        const lyr = ent.node && ent.node.layer;
        const plate = makePlate(ent.pos);
        plate.group.userData.diagLayer = lyr;
        group.add(plate.group);
        ent.plate = plate; // referencia para resaltar al seleccionar (picker)

        anchors.forEach((a) => {
            const pos = a.pos || a; // descriptor { pos, line, end, label } o Vector3
            const ring = new THREE.Mesh(ringGeo, ringMat);
            ring.rotation.x = -Math.PI / 2; // plano, sobre el piso
            ring.position.set(pos.x, 0.06, pos.z);
            ring.userData.diagLayer = lyr;
            ring.userData.anchor = a.pos ? a : null; // descriptor para arrastrar
            group.add(ring);
            rings.push(ring);
        });
    }

    scene.add(group);
    return rings;
}

// Colores por defecto de la plataforma (el picker los altera al seleccionar)
export const PLATE_DEFAULT = {
    fill: 0xffffff,
    fillOpacity: 0.32,
    edge: 0x94a3b8,
    edgeOpacity: 0.7,
};

// Rectángulo claro (redondeado) sobre la base del elemento.
// Devuelve { group, fill, edge } para poder resaltarlo al seleccionar.
function makePlate(pos) {
    const shape = roundedRect(
        PORT_PLATE.hw * 2,
        PORT_PLATE.hd * 2,
        PORT_PLATE.r,
    );
    const g = new THREE.Group();
    const fill = new THREE.Mesh(
        new THREE.ShapeGeometry(shape),
        new THREE.MeshBasicMaterial({
            color: PLATE_DEFAULT.fill,
            transparent: true,
            opacity: PLATE_DEFAULT.fillOpacity,
            side: THREE.DoubleSide,
        }),
    );
    fill.rotation.x = -Math.PI / 2;
    const edge = new THREE.LineSegments(
        new THREE.EdgesGeometry(new THREE.ShapeGeometry(shape)),
        new THREE.LineBasicMaterial({
            color: PLATE_DEFAULT.edge,
            transparent: true,
            opacity: PLATE_DEFAULT.edgeOpacity,
        }),
    );
    edge.rotation.x = -Math.PI / 2;
    g.add(fill);
    g.add(edge);
    g.position.set(pos.x, 0.02, pos.z);
    return { group: g, fill, edge };
}

function roundedRect(w, h, r) {
    const s = new THREE.Shape();
    const x = -w / 2,
        y = -h / 2;
    s.moveTo(x + r, y);
    s.lineTo(x + w - r, y);
    s.quadraticCurveTo(x + w, y, x + w, y + r);
    s.lineTo(x + w, y + h - r);
    s.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    s.lineTo(x + r, y + h);
    s.quadraticCurveTo(x, y + h, x, y + h - r);
    s.lineTo(x, y + r);
    s.quadraticCurveTo(x, y, x + r, y);
    return s;
}
