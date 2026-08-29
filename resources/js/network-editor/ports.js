// network-editor/ports.js
// ─────────────────────────────────────────────────────────────────────────────
// Pieza PURA extraída del monolito en la Fase 0 (andamiaje modular).
// `defaultPortsFor` decide los puertos por defecto de un equipo según su tipo
// (clave de ícono o categoría). No depende de Fabric ni del DOM: recibe el mapa
// `iconCat` (clave→categoría) como argumento, por lo que es trivial de testear.
//
// La lógica es idéntica a la versión inline del Blade (vectorial.blade.php).
// Mientras dure la Fase 0 el monolito conserva su copia como *fallback* y
// delega en esta cuando el módulo está cargado (ver main.js + call sites).
// ─────────────────────────────────────────────────────────────────────────────

/**
 * @param {string} iconKey  clave del ícono del equipo (p. ej. "switching_2530").
 * @param {Object<string,string>} iconCat  mapa clave→categoría (window.NE.boot.iconCat).
 * @returns {Array<{id:string,label:string}>} puertos por defecto (puede ser []).
 */
export function defaultPortsFor(iconKey, iconCat) {
    const key = String(iconKey || '');
    const cat = (iconCat || {})[key] || '';
    const uid = (i) => 'port_' + Date.now() + '_' + i + '_' + Math.random().toString(36).slice(2, 5);
    const named = (labels) => labels.map((l, i) => ({ id: uid(i), label: l }));
    const seq = (n, pre) => named(Array.from({ length: n }, (_, i) => (pre || 'port') + (i + 1)));

    // Por clave específica primero
    if (/pc_desktop|laptop/.test(key)) return named(['eth0', 'wifi0']);
    if (/printer/.test(key)) return named(['eth0']);
    if (/^router$/.test(key)) return named(['Gi0/0', 'Gi0/1', 'Gi0/2', 'Gi0/3']);
    if (/firewall/.test(key)) return named(['wan0', 'lan0', 'lan1', 'dmz0']);
    if (/^ap$|wireless/.test(key)) return named(['eth0', 'wlan0']);
    if (/ip_phone/.test(key)) return named(['sw0', 'pc0']);
    if (/internet|network_cloud/.test(key)) return named(['wan0']);
    if (/server|storage/.test(key)) return named(['eth0', 'eth1']);
    if (/camera/.test(key)) return named(['eth0']);

    // Por categoría
    switch (cat) {
        case 'switching': return seq(6, 'port'); // por defecto 6; el usuario agrega/quita en "Editar puntos"
        case 'routing': return named(['Gi0/0', 'Gi0/1', 'Gi0/2', 'Gi0/3']);
        case 'seguridad': case 'vpn': return named(['wan0', 'lan0', 'lan1', 'dmz0']);
        case 'wireless': return named(['eth0', 'wlan0']);
        case 'servidores': case 'storage': case 'virtualizacion': case 'datafabric': return named(['eth0', 'eth1']);
        case 'clients': return named(['eth0', 'wifi0']);
        case 'telefonia': return named(['sw0', 'pc0']);
        case 'internet': return named(['wan0']);
        case 'videovigilancia': return named(['eth0']);
        default: return []; // sin puertos: el usuario los define
    }
}
