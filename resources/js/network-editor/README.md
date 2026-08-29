# network-editor — módulos del editor 2D (migración incremental)

Carpeta destino de la **modularización del editor 2D** (hoy un monolito con JS
inline en `resources/views/admin/assembler/vectorial.blade.php`, ~5.8k líneas).
Se compila con **Vite** (entrada `main.js`, registrada en `vite.config.js`) igual
que el visor 3D de `resources/js/iso/`.

> Tras tocar cualquier archivo de esta carpeta hay que **`npm run build`** y
> recargar con **Ctrl+F5** (el JS modular se sirve compilado). El JS que sigue
> inline en el Blade se ve con sólo recargar.

## La costura (seam) monolito ↔ módulos

El monolito es un `<script>` **clásico** que corre síncrono al parsear la página.
Los módulos Vite son **diferidos** (`type="module"`) y corren **después**. Por eso
el puente vive inline y temprano en el Blade:

```js
window.NE = {
  bus,    // mini event bus: on(evt, fn) / off(evt, fn) / emit(evt, ...args)
  state,  // el monolito publica aquí en runtime: state.canvas, state.linkPresets…
  boot,   // datos del servidor legibles por los módulos: icons, iconCat, urls…
}
```

- **`NE.boot`** — datos `@json` del controlador (ICONS, ICON_CAT, URLs, SAVED_JSON…).
- **`NE.state`** — handles vivos que el monolito publica (`canvas`, `linkPresets`,
  `textColors`, `ready`).
- **`NE.bus`** — eventos: `canvas:ready`, `editor:ready` (emite el monolito) y
  `module:ready` (emite el módulo).

## Regla de oro de la migración: "sin romper nada"

Como los módulos cargan **después** del monolito, no pueden dar funciones que el
monolito use durante su ejecución síncrona ni durante `init()`. Por eso:

1. Sólo se extraen piezas **puras** (sin Fabric/DOM) y que se invoquen
   **post-carga** (en handlers de usuario).
2. El call site delega en el módulo **con fallback** a la copia inline:
   `(window.NE?.ports?.defaultPortsFor || defaultPortsFor)(key)`. Si el build no
   corrió, el editor sigue funcionando con la copia local.
3. La copia inline se elimina recién cuando el camino modular queda validado.

## Estado actual (Fases 0, A, B, C, C.1, D)

- `main.js` — orquestador; expone `NE.ports` y `NE.shapes`, resuelve `NE.ready`.
- `ports.js` — `defaultPortsFor(iconKey, iconCat)` extraído (pieza pura, Fase 0).
- `shapes.js` — motor de Shapes: plantillas `switch-24`/`switch-48`,
  `createDevice` (Fase A), `resizeDevice` (Fase B, re-layout nítido),
  `updateDevice` (Fase C/C.1, renombrar + tamaños de fuente + cambiar plantilla),
  `buildDevicePortDots` (Fase D, puntos-puerto deterministas ocultos = rejilla de
  snap; se reusa `_portPos`/`_portDots` para conectar como los nodos), `snapPoints`
  y `demo()`. Persistencia en `canvas_json.devices[]`; inserción desde la categoría
  "Shapes" de la paleta (clic/drag), edición por doble clic e inspector; conexión
  bajo demanda con snap al puerto más cercano (sólo se muestran los usados).

**Fase E (hecha):** el visor 3D (`resources/js/iso/*`) lee `devices` — `loader.js`
los parsea y `devices3d.js` los dibuja (caja + franja de acento), agregándolos al
`nodeMap` para que hereden cables + plato + aros. **Roadmap de Shapes (A–E) completo.**

**Deuda de Fase 0 limpia:** se eliminó la copia inline de `defaultPortsFor` del Blade;
`portsForType` usa sólo `NE.ports.defaultPortsFor` (fallback `[]` si el módulo no está).

**Biblioteca de plantillas (7):** `switch-24`, `switch-48`, `router`, `firewall`,
`patch-panel`, `access-point`, `switch-stack` (3 miembros). Las posiciones de puertos
salen de un único helper `portCenters(tpl, w, h)` (dibujo + puntos de conexión), que
soporta `decor.members` (bandas apiladas del stack) además de `portRows × portCount`.
Para agregar una plantilla: añade una entrada a `TEMPLATES` y un botón en la categoría
"Shapes" de la paleta (`vectorial.blade.php`); el inspector y el 3D la toman solos.

Posibles siguientes: aún más plantillas (L3, módem, balanceador…), GLB propios de los
Shapes para el 3D. Ver `docs/PLAN-SHAPES-MODULAR.md`.
