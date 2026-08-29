// network-editor/main.js
// ─────────────────────────────────────────────────────────────────────────────
// Punto de entrada Vite del editor 2D modular (Fase 0 — andamiaje).
//
// Contexto: el editor 2D (resources/views/admin/assembler/vectorial.blade.php)
// sigue siendo un monolito <script> CLÁSICO que corre de forma síncrona al
// parsear la página. Este archivo es un módulo ES cargado con @vite, por lo que
// es DIFERIDO: se ejecuta DESPUÉS del monolito. Por eso la costura (event bus +
// window.NE + boot) se crea inline y temprano en el Blade, y aquí sólo la
// consumimos y le colgamos capacidades.
//
// Patrón espejo del visor 3D (resources/js/iso/main.js): un main.js orquesta;
// las piezas cohesivas viven en módulos por responsabilidad. En fases siguientes
// iremos moviendo más lógica del monolito a esta carpeta.
// ─────────────────────────────────────────────────────────────────────────────
import { defaultPortsFor } from './ports.js';
import { TEMPLATES, getTemplate, createDevice, resizeDevice, updateDevice, snapPoints, demo, demoImage, effectiveColors, hydrateTemplates, preloadShapeImage, preloadAllShapeImages } from './shapes.js';
import { initEditorUI } from './ui.js';
import { createCommands } from './commands.js';
import { createClipboard } from './clipboard.js';
import { createMenuBar } from './menubar.js';
import { initCanvasNav } from './canvasnav.js';
import { createContextMenu } from './contextmenu.js';
import { createGuides } from './guides.js';
import { createGroups } from './groups.js';
import { createRightPanel } from './rightpanel.js';
import { createEdges } from './edges.js';
import { createPalette } from './palette.js';
import { createLayersWindow } from './layerswin.js';
import { createPortModal } from './portmodal.js';
import { createHoverPorts } from './hoverports.js';
import { createStatusBar } from './statusbar.js';
import { createShapeBuilder } from './shapebuilder.js';
import { createScratchpad } from './scratchpad.js';
import { createExportHtml } from './exporthtml.js';
import { createPresence } from './presence.js';

const NE = (window.NE = window.NE || { bus: null, state: {}, boot: {} });

// ── Motor de Shapes (Fase A/B/C) ─────────────────────────────────────────────
// createDevice (restaurar/insertar), resizeDevice (Fase B), updateDevice (renombrar, Fase C).
NE.shapes = { TEMPLATES, getTemplate, createDevice, resizeDevice, updateDevice, snapPoints, demo, demoImage, effectiveColors, hydrateTemplates, preloadShapeImage, preloadAllShapeImages };

// ── Capacidad extraída: puertos por defecto por tipo de equipo ───────────────
// El monolito delega en NE.ports.defaultPortsFor cuando este módulo está cargado
// (con fallback a su copia inline si el build aún no corrió). Aquí inyectamos el
// mapa iconCat que viene del servidor, para que el call site sólo pase la clave.
NE.ports = {
    defaultPortsFor: (iconKey) => defaultPortsFor(iconKey, (NE.boot && NE.boot.iconCat) || {}),
};

// ── Arranque del módulo ──────────────────────────────────────────────────────
function boot() {
    console.info('[NE] módulo network-editor cargado — canvas:', !!(NE.state && NE.state.canvas),
        '· shapes:', Object.keys(NE.shapes.TEMPLATES).join(', '));
    initEditorUI(NE); // F-UI1: zoom / pantalla completa (lógica modular, no en el Blade)
    createCommands(NE); // F-UI2: command registry (NE.commands)
    createExportHtml(NE); // Export HTML interactivo (registra cmd 'exportHtml')
    createClipboard(NE); // F-CTX: copiar/cortar/pegar (registra comandos)
    createGuides(NE);   // F-CANVAS #14: guías de alineación + snap (antes de grupos)
    createGroups(NE);   // F-CTX #20: agrupar/desagrupar (grupo suave por groupId)
    createLayersWindow(NE); // F-PORTS #6: capas como ventana flotante (registra cmd 'layers')
    createPortModal(NE);    // F-PORTS2c #8: editor de puntos en ventana modal (cmd 'portsModal')
    createHoverPorts(NE);   // F-PORTS2d #8: X tenues al pasar el mouse + cursor "conectar"
    createStatusBar(NE);    // #16: barra de estado inferior (stats, zoom, cursor, capa, pista)
    createMenuBar(NE);  // F-UI2: barra de menús (usa NE.commands)
    initCanvasNav(NE);  // F-SEL: fallback de selección + pan con clic derecho
    createContextMenu(NE); // F-CTX: menú contextual (usa NE.commands + NE.pickAt)
    createEdges(NE);      // F-DER4: propiedades de línea (grosor + esquina) — antes de restaurar
    createRightPanel(NE); // F-DER: panel derecho ampliado (geometría del elemento)
    createPalette(NE);    // F-IZQ: categorías por defecto + modal "Categorías"
    createShapeBuilder(NE); // A2: constructor de Shapes (NE.shapeBuilder.open)
    createScratchpad(NE);   // B2: Bloc de notas / Scratchpad (NE.scratchpad)
    createPresence(NE);     // Concurrencia: aviso "otra persona está editando" (heartbeat)
    // Desbloquea a init() del monolito (que espera NE.ready antes de restaurar los
    // devices, ya que createDevice vive en este módulo diferido).
    if (typeof NE._resolveReady === 'function') NE._resolveReady(NE);
    NE.bus && NE.bus.emit('module:ready', NE);
}

// El monolito emite 'canvas:ready' al crear el Fabric canvas; como el módulo es
// diferido, lo normal es que el canvas ya exista. Cubrimos ambos órdenes.
if (NE.state && NE.state.canvas) {
    boot();
} else if (NE.bus) {
    NE.bus.on('canvas:ready', boot);
} else {
    // Sin costura (Blade viejo): arranca de todos modos, sin romper.
    boot();
}
