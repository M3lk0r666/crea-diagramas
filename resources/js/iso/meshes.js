// V2 — Mallas genéricas por tipo. Reemplazan los cubos/cajas placeholder por formas
// que "se leen" como el equipo real (switch con tira de puertos+LEDs, router con
// antenas, server torre, access point disco), SIN depender de GLB de Blender (que
// siguen funcionando como override). Todo procedural: base apoyada en y=0.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

// Color base por tipo (materiales PBR coherentes con el pase visual V1).
export const KIND_COLOR = {
    switch: 0x334155, router: 0x0f766e, firewall: 0x991b1b,
    server: 0x475569, ap: 0x155e75, endpoint: 0x64748b, box: 0x3b5bdb,
};

// Puertos por plantilla de Shape (para la tira de puertos del panel superior).
const DEVICE_PORTS = {
    'switch-24': { cols: 12, rows: 2 }, 'switch-48': { cols: 24, rows: 2 },
    'switch-stack': { cols: 12, rows: 3 }, 'patch-panel': { cols: 24, rows: 1 },
    router: { cols: 4, rows: 1 }, firewall: { cols: 6, rows: 1 }, 'access-point': { cols: 2, rows: 1 },
};

/** Clasifica un iconKey del catálogo 2D en un "tipo" de malla. */
export function classifyKind(iconKey) {
    const k = (iconKey || '').toLowerCase();
    if (k.includes('switch') || k.includes('backbone') || k.includes('patch')) return 'switch';
    if (k.includes('router') || k.includes('modem') || k.includes('gateway')) return 'router';
    if (k.includes('firewall') || k.includes('security') || k.includes('balanc') || k.includes('vpn')) return 'firewall';
    if (k === 'ap' || k.includes('wireless') || k.includes('wifi') || k.includes('access_point') || k.includes('access-point') || k.includes('accesspoint')) return 'ap';
    if (k.includes('server') || k.includes('storage') || k.includes('nas') || k.includes('rack') || k.includes('datacenter')) return 'server';
    if (k.includes('pc') || k.includes('desktop') || k.includes('laptop') || k.includes('printer') || k.includes('phone') || k.includes('camera') || k.includes('client') || k.includes('iot')) return 'endpoint';
    return 'box';
}

function pbr(color, opts = {}) {
    return new THREE.MeshStandardMaterial({ color, roughness: opts.rough ?? 0.55, metalness: opts.metal ?? 0.25 });
}

function roundedBox(w, h, d, r, mat) {
    const m = new THREE.Mesh(new RoundedBoxGeometry(w, h, d, 3, r), mat);
    m.castShadow = true;
    return m;
}

// Textura de panel de puertos (rejilla de puertos + fila de LEDs). Un solo draw/plane.
function portPanelTexture(cols, rows) {
    const cell = 18, padTop = 6, ledH = 8;
    const cv = document.createElement('canvas');
    cv.width = Math.max(32, cols * cell);
    cv.height = rows * cell + padTop + ledH;
    const g = cv.getContext('2d');
    g.fillStyle = '#0b0f16'; g.fillRect(0, 0, cv.width, cv.height);          // panel oscuro
    const leds = ['#22c55e', '#22c55e', '#eab308', '#22c55e'];
    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            const x = c * cell + 2, y = padTop + r * cell + 2, s = cell - 4;
            g.fillStyle = '#1f2937'; g.fillRect(x, y, s, s);                  // marco del puerto
            g.fillStyle = '#0f172a'; g.fillRect(x + 2, y + 2, s - 4, s - 4);  // ranura interior
            g.fillStyle = leds[(r * cols + c) % leds.length];                 // mini-LED de estado
            g.fillRect(x + 2, y + s - 3, 3, 2);
        }
    }
    const tex = new THREE.CanvasTexture(cv);
    tex.anisotropy = 4; tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

// Plano con la tira de puertos, tumbado sobre la cara superior del chasis.
function portPanel(w, d, topY, cols, rows) {
    const tex = portPanelTexture(cols, rows);
    const pw = w * 0.9, pd = d * 0.62;
    const plane = new THREE.Mesh(
        new THREE.PlaneGeometry(pw, pd),
        new THREE.MeshStandardMaterial({ map: tex, roughness: 0.8, metalness: 0.1 })
    );
    plane.rotation.x = -Math.PI / 2;
    plane.position.set(0, topY + 0.012, d * 0.12); // ligeramente hacia el frente
    return plane;
}

function accentStripe(w, d, topY, color) {
    const s = new THREE.Mesh(
        new THREE.PlaneGeometry(w * 0.9, d * 0.16),
        new THREE.MeshStandardMaterial({ color, roughness: 0.5, metalness: 0.2, emissive: color, emissiveIntensity: 0.25 })
    );
    s.rotation.x = -Math.PI / 2;
    s.position.set(0, topY + 0.012, -d * 0.32);
    return s;
}

/**
 * Malla de un NODO del catálogo (SVG) según su iconKey.
 * @returns {THREE.Group} base en y=0; `group.userData.h` = altura para colocar la etiqueta.
 */
export function buildNodeMesh(iconKey, opts = {}) {
    const kind = classifyKind(iconKey);
    const g = new THREE.Group();
    let h;

    if (kind === 'switch') {
        const w = 2.8, hh = 0.7, d = 2.4; h = hh;
        const body = roundedBox(w, hh, d, 0.12, pbr(KIND_COLOR.switch)); body.position.y = hh / 2; g.add(body);
        g.add(portPanel(w, d, hh, 12, 1));
        g.add(accentStripe(w, d, hh, opts.accent || 0x14b8a6));
    } else if (kind === 'router') {
        const w = 2.6, hh = 0.9, d = 2.2; h = hh;
        const body = roundedBox(w, hh, d, 0.22, pbr(KIND_COLOR.router)); body.position.y = hh / 2; g.add(body);
        const antGeo = new THREE.CylinderGeometry(0.05, 0.05, 1.1, 10);
        [-0.7, 0.7].forEach((ax) => {
            const a = new THREE.Mesh(antGeo, pbr(0x111827, { rough: 0.4 }));
            a.castShadow = true; a.position.set(ax, hh + 0.55, -d / 2 + 0.15); g.add(a);
        });
        g.add(portPanel(w, d, hh, 6, 1));
    } else if (kind === 'firewall') {
        const w = 2.4, hh = 1.5, d = 2.0; h = hh;
        const body = roundedBox(w, hh, d, 0.14, pbr(KIND_COLOR.firewall, { rough: 0.5 })); body.position.y = hh / 2; g.add(body);
        g.add(accentStripe(w, d, hh, 0xf87171));
    } else if (kind === 'server') {
        const w = 1.8, hh = 2.6, d = 1.9; h = hh;
        const body = roundedBox(w, hh, d, 0.1, pbr(KIND_COLOR.server, { metal: 0.35 })); body.position.y = hh / 2; g.add(body);
        // Ranuras frontales (líneas de rack)
        for (let i = 0; i < 4; i++) {
            const slot = new THREE.Mesh(new THREE.BoxGeometry(w * 0.7, 0.06, 0.04), pbr(0x0f172a));
            slot.position.set(0, 0.5 + i * 0.5, d / 2 + 0.001); g.add(slot);
            const led = new THREE.Mesh(new THREE.CircleGeometry(0.05, 12), new THREE.MeshBasicMaterial({ color: 0x22c55e }));
            led.position.set(w * 0.28, 0.5 + i * 0.5, d / 2 + 0.02); g.add(led);
        }
    } else if (kind === 'ap') {
        const r = 1.35, hh = 0.32; h = hh + 0.25;
        const disc = new THREE.Mesh(new THREE.CylinderGeometry(r, r * 1.04, hh, 36), pbr(KIND_COLOR.ap, { rough: 0.4 }));
        disc.castShadow = true; disc.position.y = hh / 2; g.add(disc);
        const dome = new THREE.Mesh(new THREE.SphereGeometry(r * 0.55, 24, 16), pbr(0xe2e8f0, { rough: 0.3 }));
        dome.scale.y = 0.5; dome.position.y = hh; dome.castShadow = true; g.add(dome);
        const led = new THREE.Mesh(new THREE.CircleGeometry(0.07, 16), new THREE.MeshBasicMaterial({ color: 0x22c55e }));
        led.rotation.x = -Math.PI / 2; led.position.set(0, hh + 0.002, r * 0.6); g.add(led);
    } else if (kind === 'endpoint') {
        const w = 1.8, hh = 1.1, d = 1.6; h = hh;
        const body = roundedBox(w, hh, d, 0.16, pbr(KIND_COLOR.endpoint)); body.position.y = hh / 2; g.add(body);
    } else {
        const w = 2.4, hh = 1.4, d = 2.4; h = hh;
        const body = roundedBox(w, hh, d, 0.14, pbr(opts.color ?? KIND_COLOR.box)); body.position.y = hh / 2; g.add(body);
    }

    g.userData.h = h;
    return g;
}

/**
 * Malla de un SHAPE (device genérico) según su plantilla: chasis plano tipo switch
 * con tira de puertos+LEDs y franja de acento. `w2d` = ancho guardado en 2D.
 * @returns {THREE.Group} base en y=0; `group.userData.h`.
 */
export function buildDeviceMesh(template, w2d, accent) {
    const g = new THREE.Group();
    const w = Math.max(2.2, Math.min(7, (w2d || 300) * 0.014));
    const d = 1.7;
    const isStack = template === 'switch-stack';
    const ports = DEVICE_PORTS[template] || { cols: Math.round(w * 2), rows: 1 };

    if (isStack) {
        // Tres miembros apilados (bandas), cada uno con su fila de puertos.
        const bandH = 0.62, gap = 0.08; let y = 0;
        for (let i = 0; i < ports.rows; i++) {
            const body = roundedBox(w, bandH, d, 0.08, pbr(KIND_COLOR.switch)); body.position.y = y + bandH / 2; g.add(body);
            g.add(portPanel(w, d, y + bandH, ports.cols, 1));
            y += bandH + gap;
        }
        g.add(accentStripe(w, d, y - gap, accent || 0x7c3aed));
        g.userData.h = y - gap;
    } else {
        const hh = 1.0;
        const body = roundedBox(w, hh, d, 0.1, pbr(0x1f2937)); body.position.y = hh / 2; g.add(body);
        if (ports.cols > 0 && (template.startsWith('switch') || template === 'patch-panel' || template === 'router' || template === 'firewall'))
            g.add(portPanel(w, d, hh, ports.cols, ports.rows));
        g.add(accentStripe(w, d, hh, accent || 0x14b8a6));
        g.userData.h = hh;
    }
    return g;
}

/**
 * Malla de una ENTIDAD (tarjeta abstracta): caja redondeada con banda de color de cabecera.
 */
export function buildEntityMesh(headerColor) {
    const w = 3.8, hh = 1.0, d = 2.0;
    const g = new THREE.Group();
    const body = roundedBox(w, hh, d, 0.12, pbr(0xf1f5f9, { rough: 0.7, metal: 0.05 })); body.position.y = hh / 2; g.add(body);
    const col = new THREE.Color(headerColor || '#7C2D2D');
    const band = new THREE.Mesh(new THREE.BoxGeometry(w, hh * 0.34, d * 1.001), pbr(col, { rough: 0.5 }));
    band.position.y = hh - hh * 0.17; band.castShadow = true; g.add(band);
    g.userData.h = hh;
    return g;
}
