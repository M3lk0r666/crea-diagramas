// V4.1 — Declutter de etiquetas: según el ZOOM (cámara ortográfica: mayor zoom = más
// cerca), las etiquetas de PUERTO (eth/xx, las que más saturan) sólo se muestran al
// acercarse, y los NOMBRES se atenúan al alejar mucho. Un toggle global fuerza mostrar todo.
export function createDeclutter({ camera, container }) {
    // Umbrales RELATIVOS al zoom inicial (vista general), para que sea consistente sea
    // cual sea el tamaño del diagrama. base = zoom de encuadre en el arranque.
    const base = camera.zoom || 1;
    const PORT_MIN = base * 1.7;    // los puertos aparecen al acercar ~1.7x
    const NAME_HIDE = base * 0.55;  // por debajo, los nombres se ocultan
    const NAME_FADE = base * 0.8;   // entre HIDE y FADE, media opacidad

    let enabled = true;     // declutter activo
    let lastZoom = -1;

    function apply(force) {
        const z = camera.zoom;
        if (!force && Math.abs(z - lastZoom) < 0.02) return; // sólo al cambiar el zoom
        lastZoom = z;

        const ports = container.querySelectorAll('.iso-port');
        const portOp = !enabled ? '1' : (z >= PORT_MIN ? '1' : '0');
        ports.forEach((el) => { el.style.opacity = portOp; });

        const names = container.querySelectorAll('.iso-label');
        const nameOp = !enabled ? '1' : (z >= NAME_FADE ? '1' : z >= NAME_HIDE ? '0.4' : '0');
        names.forEach((el) => { el.style.opacity = nameOp; });
    }

    return {
        apply,
        setEnabled(v) { enabled = v; apply(true); },
        isEnabled() { return enabled; },
    };
}
