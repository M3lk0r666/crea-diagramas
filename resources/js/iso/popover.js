// Tarjeta de información (popover) al seleccionar un equipo o entidad.
// Muestra badge de tipo, nombre, IP, modelo/puerto (entidades) y conexiones,
// con "Ver más/menos". Se ancla sobre el elemento (CSS2D) y sigue a la cámara.
import * as THREE from 'three';
import { CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';
import { LINK_COLORS } from './config.js';

export function createPopover(model, opts = {}) {
    const onClose = opts.onClose || (() => {});
    const idName = new Map();
    [...(model.nodes || []), ...(model.entities || []), ...(model.devices || [])].forEach((n) => idName.set(n.id, n.label));

    const div = document.createElement('div');
    div.className = 'iso-popover';
    const obj = new CSS2DObject(div);
    let current = null, expanded = false;

    function connectionsFor(id) {
        return (model.edges || []).filter((e) => e.fromId === id || e.toId === id).map((e) => {
            const mine = e.fromId === id;
            return {
                other: idName.get(mine ? e.toId : e.fromId) || '—',
                myPort: mine ? e.portFrom : e.portTo,
                otherPort: mine ? e.portTo : e.portFrom,
                preset: e.preset, speed: e.speed, media: e.media,
            };
        });
    }

    function render() {
        if (!current) return;
        const n = current.node;
        const isEntity = n.kind === 'entity';
        const badge = isEntity ? 'ENTIDAD' : (n.kind === 'device' ? (n.template === 'switch-48' ? 'SWITCH 48' : 'SWITCH 24') : badgeFor(n.iconKey));
        const conns = connectionsFor(n.id);

        let html = `<div class="pop-head"><span class="pop-badge">${esc(badge)}</span>` +
            `<span class="pop-name">${esc(n.label)}</span>` +
            `<button class="pop-close" title="Cerrar">×</button></div><div class="pop-body">`;
        if (n.ip) html += `<div class="pop-row"><b>IP:</b> ${esc(n.ip)}</div>`;
        if (isEntity && n.model) html += `<div class="pop-row"><b>Modelo:</b> ${esc(n.model)}</div>`;
        if (isEntity && n.port) html += `<div class="pop-row"><b>Puerto:</b> ${esc(n.port)}</div>`;
        html += `<div class="pop-row"><b>Conexiones:</b> ${conns.length}</div>`;
        if (expanded) {
            html += `<div class="pop-conns">` + (conns.length ? conns.map((c) => {
                const ports = (c.myPort || c.otherPort) ? ` (${esc(c.myPort || '—')} ↔ ${esc(c.otherPort || '—')})` : '';
                const extra = [c.speed, c.media].filter(Boolean).join(' · ');
                const color = LINK_COLORS[c.preset] || '#94a3b8';
                return `<div class="pop-conn"><span class="pop-dot" style="background:${color}"></span>${esc(c.other)}${ports}${extra ? ' — ' + esc(extra) : ''}</div>`;
            }).join('') : '<div class="pop-conn muted">Sin conexiones</div>') + `</div>`;
        }
        html += `</div><button class="pop-toggle">${expanded ? '▲ Ver menos' : '▼ Ver más'}</button>`;
        div.innerHTML = html;
        div.querySelector('.pop-close').onclick = () => onClose();
        div.querySelector('.pop-toggle').onclick = () => { expanded = !expanded; render(); };
    }

    function show(ent) {
        if (!ent) { hide(); return; }
        current = ent; expanded = false; render();
        if (obj.parent) obj.parent.remove(obj);
        const box = new THREE.Box3().setFromObject(ent.mesh);
        const h = box.max.y - box.min.y;
        obj.position.set(0, h + 0.7, 0);
        ent.mesh.add(obj);
    }
    function hide() { if (obj.parent) obj.parent.remove(obj); current = null; }

    return { show, hide };
}

function badgeFor(key) {
    if (!key) return 'EQUIPO';
    const k = String(key);
    if (k.endsWith('_switch')) return k.replace('_switch', '').toUpperCase();
    const map = {
        router: 'ROUTER', firewall: 'FIREWALL', ap: 'AP', server_rack: 'SERVER', server_torre: 'SERVER',
        pc_desktop: 'PC', laptop: 'LAPTOP', printer: 'IMPRESORA', ip_phone: 'IP PHONE', internet: 'INTERNET',
        network_cloud: 'NUBE', modem: 'MODEM', storage: 'STORAGE', load_balancer: 'LB', vpn_conector: 'VPN',
        wireless_controler: 'WLC', switch_stack: 'STACK', security_camera: 'CÁMARA',
    };
    return map[k] || k.replace(/_/g, ' ').toUpperCase();
}

function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
}
