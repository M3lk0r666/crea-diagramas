// V3 — Leyenda en pantalla: chips de color por preset de enlace presente en el diagrama.
// Overlay HTML (abajo-izquierda), plegable al hacer clic en el título.
import { LINK_COLORS } from './config.js';

const LABELS = {
    intra: 'Intra-área', inter: 'Inter-área', wan: 'WAN', lan: 'LAN',
    trunk: 'Trunk', ospf: 'OSPF', stack: 'Stack', enlace: 'Enlace', gray: 'General',
};

export function createLegend(container, model) {
    const edges = model.edges || [];
    const presets = [...new Set(edges.filter((e) => !e.color).map((e) => e.preset || 'gray'))];
    const hasCustom = edges.some((e) => !!e.color);
    if (!presets.length && !hasCustom) return null; // sin enlaces → sin leyenda

    const box = document.createElement('div');
    box.className = 'iso-legend';
    const rows = presets.map((p) =>
        `<div class="lg-row"><span class="lg-chip" style="background:${LINK_COLORS[p] || LINK_COLORS.gray}"></span>${LABELS[p] || p}</div>`
    ).join('') + (hasCustom
        ? '<div class="lg-row"><span class="lg-chip" style="background:linear-gradient(90deg,#f472b6,#38bdf8)"></span>Personalizado</div>'
        : '');
    box.innerHTML = `<div class="lg-title">Enlaces <i class="ri-arrow-down-s-line"></i></div><div class="lg-body">${rows}</div>`;

    const title = box.querySelector('.lg-title');
    title.addEventListener('click', () => box.classList.toggle('collapsed'));
    container.appendChild(box);
    return box;
}
