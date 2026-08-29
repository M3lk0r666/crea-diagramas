// Conexiones como LÍNEAS PLANAS (Line2, ancho constante en pantalla, estilo isoflow)
// con PUNTOS DE ANCLAJE repartidos (fan-out) o, si el enlace referencia un puerto,
// ancladas al ARCO frontal de puertos. La animación de flujo (guiones que corren) la
// gestiona flow.js sobre el material de cada línea.
import * as THREE from 'three';
import { LINK_COLORS, PORT_PLATE } from './config.js';
import { makePortLabel } from './labels.js';
import { Line2 } from 'three/addons/lines/Line2.js';
import { LineGeometry } from 'three/addons/lines/LineGeometry.js';
import { LineMaterial } from 'three/addons/lines/LineMaterial.js';

const MIN_GAP = 0.5;         // separación angular mínima entre anclas (rad)
const BASE_Y = 0.16;         // altura de las líneas (pegadas al piso, como los puertos)
const LINE_W = 3;            // grosor en píxeles
const DASH = 0.55, GAP = 0.4; // patrón de guiones para la animación de flujo

/**
 * @param {THREE.Scene} scene
 * @param {{edges:Array}} model
 * @param {Map} nodeMap  id → { pos: THREE.Vector3, node }
 * @param {{w:number,h:number}} size  tamaño del lienzo (para el ancho en píxeles)
 * @returns {THREE.Group}
 */
export function createEdges(scene, model, nodeMap, size) {
    const res = size && size.w ? size : { w: window.innerWidth, h: window.innerHeight };
    const group = new THREE.Group();
    const segments = []; // {a,b,color,edgeIndex,fromId,toId}
    const lines = [];    // { line, material, edgeIndex } (para la animación de flujo)

    const edges = model.edges.filter((e) => nodeMap.has(e.fromId) && nodeMap.has(e.toId));

    // Anclas por nodo (fan-out): ordenar por rumbo y separar las que se encimen
    const anchorAngles = new Map();
    const incidenceFan = new Map();
    edges.forEach((e, idx) => {
        const fp = nodeMap.get(e.fromId).pos, tp = nodeMap.get(e.toId).pos;
        const b = e.bends || [];
        // El rumbo del ancla apunta al quiebre adyacente (si hay), no al otro nodo.
        const fromOther = b.length ? b[0] : tp;
        const toOther = b.length ? b[b.length - 1] : fp;
        pushIncidence(incidenceFan, e.fromId, idx, 'from', fp, fromOther);
        pushIncidence(incidenceFan, e.toId, idx, 'to', tp, toOther);
    });
    incidenceFan.forEach((list, nodeId) => {
        list.sort((a, b) => a.bearing - b.bearing);
        const gap = Math.min(MIN_GAP, (2 * Math.PI) / Math.max(list.length, 1));
        let prev = -Infinity;
        list.forEach((it) => {
            let ang = it.bearing;
            if (ang < prev + gap) ang = prev + gap;
            prev = ang;
            anchorAngles.set(`${nodeId}|${it.idx}|${it.end}`, ang);
        });
    });

    // Incidencia nodo → [edgeIndex] (para resaltar sus conexiones al seleccionar)
    const incidence = new Map();
    const addInc = (id, i) => { if (!incidence.has(id)) incidence.set(id, []); incidence.get(id).push(i); };

    edges.forEach((e, idx) => {
        const from = nodeMap.get(e.fromId), to = nodeMap.get(e.toId);
        // Cada conexión se ancla en el PERÍMETRO del rectángulo base, en la dirección
        // (rumbo) hacia el quiebre adyacente o el otro equipo (separadas si se enciman).
        const aFrom = anchorPos(from.pos, anchorAngles.get(`${e.fromId}|${idx}|from`));
        const aTo = anchorPos(to.pos, anchorAngles.get(`${e.toId}|${idx}|to`));

        // Ruta: honra los quiebres/routing del 2D (proyectados al plano x/z).
        const bendsV = (e.bends || []).map((p) => new THREE.Vector3(p.x, BASE_Y, p.z));
        let pts;
        if (e.routing === 'orthogonal') pts = bendsV.length ? orthogonalize3([aFrom, ...bendsV, aTo]) : autoZ3(aFrom, aTo);
        else pts = [aFrom, ...bendsV, aTo];
        const last = pts.length - 1;

        const color = new THREE.Color(e.color || LINK_COLORS[e.preset] || LINK_COLORS.gray);
        const line = makeConnector(pts, color, res);
        line.userData.edgeIndex = idx;
        line.userData.fromId = e.fromId;
        line.userData.toId = e.toId;
        line.userData.diagLayer = e.layer;
        line.userData.pts = pts;        // polilínea completa (para reubicar al arrastrar aros)
        line.userData.pA = pts[0];      // extremos (compat + ringDrag)
        line.userData.pB = pts[last];
        group.add(line);
        lines.push({ line, material: line.material, edgeIndex: idx });
        segments.push({ a: pts[0].clone(), b: pts[last].clone(), color, edgeIndex: idx, fromId: e.fromId, toId: e.toId });
        addInc(e.fromId, idx); addInc(e.toId, idx);

        // Etiquetas de puerto: junto al segmento inicial/final (hacia el quiebre adyacente)
        let labelFrom = null, labelTo = null;
        if (e.portFrom) { labelFrom = portAt(pts[0], pts[1], e.portFrom); labelFrom.userData.diagLayer = e.layer; group.add(labelFrom); }
        if (e.portTo) { labelTo = portAt(pts[last], pts[last - 1], e.portTo); labelTo.userData.diagLayer = e.layer; group.add(labelTo); }
        // Descriptor de cada ancla (para el arrastre de aros): línea, extremo y etiqueta
        recordAnchor(from, { pos: pts[0].clone(), line, end: 'A', label: labelFrom });
        recordAnchor(to, { pos: pts[last].clone(), line, end: 'B', label: labelTo });
    });

    scene.add(group);
    group.userData.segments = segments;
    group.userData.incidence = incidence;
    group.userData.lines = lines;
    group.userData.edgesData = edges; // array filtrado (índice = edgeIndex) para el hover
    return group;
}

// Guarda el descriptor de anclaje en el nodo (para que ports3d dibuje su anillo ahí
// y ringDrag pueda moverlo): { pos, line, end, label }.
function recordAnchor(entry, desc) {
    if (!entry.connAnchors) entry.connAnchors = [];
    entry.connAnchors.push(desc);
}

function pushIncidence(map, nodeId, idx, end, selfPos, otherPos) {
    if (!map.has(nodeId)) map.set(nodeId, []);
    const bearing = Math.atan2(otherPos.z - selfPos.z, otherPos.x - selfPos.x);
    map.get(nodeId).push({ idx, end, bearing });
}

// Punto sobre el PERÍMETRO del rectángulo base en la dirección 'angle' (x/z).
function anchorPos(center, angle) {
    if (angle == null) return new THREE.Vector3(center.x, BASE_Y, center.z);
    const cx = Math.cos(angle), sz = Math.sin(angle);
    const s = 1 / Math.max(Math.abs(cx) / PORT_PLATE.hw, Math.abs(sz) / PORT_PLATE.hd);
    return new THREE.Vector3(center.x + cx * s, BASE_Y, center.z + sz * s);
}

function portAt(a, b, text) {
    const u = new THREE.Vector3().subVectors(b, a).normalize();
    const p = a.clone().add(u.multiplyScalar(0.8)); // separada del anillo para no encimarse
    const l = makePortLabel(text);
    l.position.set(p.x, p.y + 0.25, p.z);
    return l;
}

function makeConnector(pts, color, res) {
    const geo = new LineGeometry();
    const arr = [];
    pts.forEach((p) => arr.push(p.x, p.y, p.z));
    geo.setPositions(arr);
    const mat = new LineMaterial({
        color: color.getHex(), linewidth: LINE_W, worldUnits: false,
        dashed: false, dashSize: DASH, gapSize: GAP, transparent: true,
    });
    mat.resolution.set(res.w, res.h);
    const line = new Line2(geo, mat);
    line.computeLineDistances();
    line.userData.isEdge = true;
    return line;
}

// Ruta ortogonal automática (codo en L/Z) entre a y b en el plano x/z. Port del 2D.
const _v = (x, z) => new THREE.Vector3(x, BASE_Y, z);
function autoZ3(a, b) {
    const dx = Math.abs(b.x - a.x), dz = Math.abs(b.z - a.z);
    if (dx >= dz) { const mx = (a.x + b.x) / 2; return [a, _v(mx, a.z), _v(mx, b.z), b]; }
    const mz = (a.z + b.z) / 2; return [a, _v(a.x, mz), _v(b.x, mz), b];
}
// Inserta codos para que todos los tramos sean horizontales/verticales. Port del 2D.
function orthogonalize3(pts) {
    const out = [pts[0]];
    for (let i = 1; i < pts.length; i++) {
        const p = out[out.length - 1], q = pts[i];
        if (p.x !== q.x && p.z !== q.z) out.push(_v(q.x, p.z));
        out.push(q);
    }
    return out;
}
