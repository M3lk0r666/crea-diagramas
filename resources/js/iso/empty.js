// V4.2 — Estado vacío: si el diagrama no tiene elementos (o no está en el formato v3.0),
// mostrar un mensaje claro en vez de abrir el visor en blanco.
export function showEmptyState(container, reason) {
    const box = document.createElement('div');
    box.className = 'iso-empty';
    const legacy = reason === 'legacy';
    box.innerHTML = `
        <i class="ri-${legacy ? 'refresh-line' : 'inbox-line'}"></i>
        <h2>${legacy ? 'Diagrama en formato anterior' : 'Diagrama sin elementos'}</h2>
        <p>${legacy
            ? 'No hay datos en el formato actual del visor. Ábrelo en el <b>editor 2D</b> y vuelve a guardarlo (Ctrl+S) para verlo en 3D.'
            : 'Este diagrama todavía no tiene equipos. Agrégalos en el <b>editor 2D</b> y guarda para verlos aquí.'}</p>
        <span class="iso-empty-hint">Usa el botón <b>Editor</b> de la barra superior para volver.</span>
    `;
    container.appendChild(box);
    return box;
}
