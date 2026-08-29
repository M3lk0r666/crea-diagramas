// Lee el canvas_json (formato v3.0 del editor 2D) y produce un modelo lógico
// para el mundo 3D: mapea left/top → x/z centrado en el origen.
import { SCALE } from './config.js';

/**
 * @param {object|null} raw  El objeto canvas_json (window.DIAGRAM).
 * @returns {{ nodes: Array, edges: Array }}
 */
export function loadModel(raw) {
    const data = raw && raw.version === '3.0' ? raw : { nodes: [], edges: [] };

    const nodes = (data.nodes || []).map((n) => ({
        id: n.id,
        label: n.label || 'Equipo',
        iconKey: n.iconKey,
        ip: n.ip || '',
        left: n.left ?? 0,
        top: n.top ?? 0,
        ports: n.ports || [],
        layer: n.layer || 'layer1',
        kind: 'device',
    }));

    const entities = (data.entities || []).map((e) => {
        const d = e.data || {};
        return {
            id: d.id,
            label: d.name || 'Entidad',
            ip: d.ip || '',
            model: d.model || '',
            port: d.port || '',
            headerColor: d.headerColor || '#7C2D2D',
            anchorId: d.anchorId || '',
            ports: d.ports || [],
            layer: e.layer || 'layer1',
            left: e.left ?? 0,
            top: e.top ?? 0,
            kind: 'entity',
        };
    }).filter((e) => e.id);

    // Shapes (devices genéricos: switch 24/48) — Fase E
    const devices = (data.devices || []).map((d) => ({
        id: d.id,
        label: d.label || 'Switch',
        ip: d.ip || '',
        template: d.template || 'switch-24',
        w: d.w ?? 0,
        h: d.h ?? 0,
        left: d.left ?? 0,
        top: d.top ?? 0,
        layer: d.layer || 'layer1',
        kind: 'device',
    })).filter((d) => d.id);

    // Centrar el diagrama en el origen (bounding box de nodos + entidades + devices)
    const all = [...nodes, ...entities, ...devices];
    let minX = Infinity, minZ = Infinity, maxX = -Infinity, maxZ = -Infinity;
    all.forEach((n) => {
        minX = Math.min(minX, n.left); maxX = Math.max(maxX, n.left);
        minZ = Math.min(minZ, n.top); maxZ = Math.max(maxZ, n.top);
    });
    const cx = isFinite(minX) ? (minX + maxX) / 2 : 0;
    const cz = isFinite(minZ) ? (minZ + maxZ) / 2 : 0;

    all.forEach((n) => {
        n.x = (n.left - cx) * SCALE;
        n.z = (n.top - cz) * SCALE;
    });

    // Anotaciones (documentación): tablas VLAN e info boxes → paneles en el mapa
    const vlanTables = (data.vlanTables || []).map((v) => ({
        left: v.left ?? 0, top: v.top ?? 0, title: v.title || 'VLAN', data: v.data || [], anchorId: v.anchorId || '', layer: v.layer || 'layer1',
    }));
    const infoBoxes = (data.infoBoxes || []).map((b) => ({
        left: b.left ?? 0, top: b.top ?? 0, title: b.title || 'Info Box', text: b.text || '', anchorId: b.anchorId || '', layer: b.layer || 'layer1',
    }));
    [...vlanTables, ...infoBoxes].forEach((o) => {
        o.x = (o.left - cx) * SCALE;
        o.z = (o.top - cz) * SCALE;
    });

    const edges = (data.edges || []).map((e) => ({
        fromId: e.fromId,
        toId: e.toId,
        preset: e.preset || 'gray',
        color: e.color || '',
        portFrom: e.portFrom || '',
        portTo: e.portTo || '',
        fromPort: e.fromPort || '',
        toPort: e.toPort || '',
        speed: e.speed || '',
        media: e.media || '',
        routing: e.routing || 'straight',
        // Quiebres del 2D → coords 3D (mismo centrado que los nodos). Se ignoran los
        // puntos inválidos. Sólo x/z (la altura la fija edges.js con BASE_Y).
        bends: (e.bends || [])
            .filter((b) => b && isFinite(b.x) && isFinite(b.y))
            .map((b) => ({ x: (b.x - cx) * SCALE, z: (b.y - cz) * SCALE })),
        layer: e.layer || 'layer1',
    }));

    const layers = (data.layers && data.layers.length) ? data.layers.map((l) => ({ id: l.id, name: l.name })) : [{ id: 'layer1', name: 'Capa 1' }];

    return { nodes, entities, devices, vlanTables, infoBoxes, edges, layers };
}
