# BACKLOG — Editor 2D estilo draw.io

> Lista priorizada de mejoras del editor vectorial, inspiradas en draw.io (menús,
> paneles, barra de estado, estilos, funciones). Se trabaja **por bloques pequeños**:
> propongo → validas → siguiente (mismo ritmo que el roadmap de Shapes).
> Creado: 2026-08-22. Se actualiza al cerrar cada bloque. Ver también `ESTADO.md`.

## Lectura rápida / hallazgos de arquitectura

En conjunto, los 23 puntos son **reconstruir el "marco" (shell) del editor** al estilo
draw.io + varias funciones. Tres cimientos que conviene construir UNA vez y reutilizar:

- **Command registry** (registro de comandos): cada acción (borrar, copiar, duplicar,
  orden, agrupar, zoom, pantalla completa…) = una función con id. La **barra de menús**,
  la **toolbar**, el **menú contextual** y los **atajos** invocan el MISMO comando y
  comparten su estado "habilitado/deshabilitado". Evita duplicar lógica (puntos 1, 4, 5,
  7, 10, 20). **Se hace primero.**
- **Sistema de pestañas del panel derecho** (Diagrama / Estilo / Texto / Organizar):
  base de los puntos 9, 12, 15, 16, 23.
- **Barra de estado inferior**: base de los puntos 2 (páginas) y 16 (stats).

**Aviso importante — punto 2 (multi-página):** hoy `canvas_json` guarda **un** diagrama.
Multi-página cambia el **modelo de datos** (p. ej. `canvas_json = { pages: [ {name, ...doc v3.0} ] }`)
y afecta guardar/restaurar, el visor 3D y el export PDF. Es el punto más grande; merece
su propio mini-plan y una decisión previa (ver "Decisiones abiertas").

Leyenda esfuerzo: **S** = chico · **M** = medio · **L** = grande.

---

## Bloque A — Shell / marco (cimientos visuales, alto valor)

| # | Punto | Cat. | Estado actual | Esf. | Depende de |
|---|---|---|---|---|---|
| 21 | Barra de **título** arriba (nombre del diagrama + volver a Assembler + **Ver en 3D** a la derecha). Mover el título para ganar espacio. | Apariencia | Volver existe; falta barra dedicada y botón 3D (la ruta iso ya existe) | S–M | — |
| 22 | Toolbar **responsive**: sólo iconos + **tooltip** al pasar el mouse (hoy se corta). | Apariencia | Toolbar con texto, no adaptable | M | — |
| 1 | **Barra de menús** [Archivo, Editar, Vista, Organizar, Ayuda] sobre la toolbar, con las opciones útiles de draw.io. | Función/Apariencia | No existe | L | command registry |
| 11 | Toolbar: **zoom in / out** + **ajuste por %** del área. | Función | Rueda hace zoom; "Ajustar" = zoom a contenido; faltan botones/% | S | — |
| 10 | Toolbar: iconos de **línea, conexión, puntos de referencia**. | Función | Conectar/Cable existen; faltan como iconos claros | S | — |
| 4 | Toolbar: **orden** (adelante/atrás/traer frente/enviar atrás), se **habilita** al seleccionar. | Función | Funciones existen (`bringActiveFront`…); falta UI + habilitar por selección | S | command registry |
| 5 | Botón **pantalla completa**. | Función | No existe | S | — |
| 2 | **Barra de estado** inferior: izquierda **páginas** (insertar, y al clic: duplicar, eliminar, renombrar). | Función | No existe · **multi-página = cambio de modelo** | L | decisión multi-página |
| 16 | Mover **stats del canvas** (nodos/conexiones) del panel derecho a la barra de estado (centro-derecha). | Apariencia | Stats existen en panel derecho | S | barra de estado |

## Bloque B — Panel izquierdo (paleta)

| # | Punto | Cat. | Estado actual | Esf. | Depende de |
|---|---|---|---|---|---|
| 17 | Botones **expandir / colapsar todo** arriba (junto a categorías) con texto. | Apariencia | Existen abajo del buscador, sin texto | S | — |
| 3 | **5 categorías por defecto** [elementos, shapes, switching, routing, seguridad] + botón **+Categorías** → modal (checkbox por categoría + **preview de iconos**) para elegir cuáles mostrar. | Función/Apariencia | Paleta = acordeón con todas + favoritas; falta el modal selector y el set por defecto | M | — |

## Bloque C — Panel derecho (inspector estructurado)

| # | Punto | Cat. | Estado actual | Esf. | Depende de |
|---|---|---|---|---|---|
| 15 | Inspector por **pestañas** (Estilo / Texto / **Organizar**) + Tamaño / Posición / Rotación / Voltear, según el tipo de elemento. | Estilos/Función | Inspector plano por tipo (nodo/entidad/device/enlace) | M–L | tabs |
| 23 | Propiedades del **canvas** (sin selección): cuadrícula (mostrar/tamaño/color), vista de página, opciones (flechas/puntos/guías), **tamaño de papel + orientación**. | Estilos | Skin + grid toggle + pages toggle; falta el panel "Diagrama" completo | M | tabs |
| 9 | **Editar el Shape** desde propiedades: **colores** (cuerpo/acento/puerto), tamaños, etc. | Estilos | Inspector de device: nombre/IP/tamaños fuente/plantilla (Fase C.1); faltan colores | M | inspector device |
| 12 | Propiedades de **línea**: color, **afilado/curvo/redondeado**, **grosor**, etc. | Estilos | Inspector de enlace: color/preset/recto-ortogonal/velocidad/medio; faltan curvo/redondeado + grosor | M | inspector edge |

## Bloque D — Interacción con el lienzo (UX)

| # | Punto | Cat. | Estado actual | Esf. | Depende de |
|---|---|---|---|---|---|
| 18 | **Arreglar la selección** (a veces hay que clicar varias veces para seleccionar). | Bug/UX | A investigar (`perPixelTargetFind`/`targetFindTolerance`/hit de grupos) | M | — |
| 14 | **Guías de alineación** (snap) al mover: líneas H/V respecto a otros elementos. | UX | No existe (hay grid, no guías inteligentes) | M–L | — |
| 13 | **Pan con clic derecho** (mover el lienzo, como Espacio+clic hoy). | UX | Pan con Espacio+arrastre; clic derecho abre menú | M | reconciliar con ctx-menu |

## Bloque E — Funciones (menús contextuales, capas, puertos)

| # | Punto | Cat. | Estado actual | Esf. | Depende de |
|---|---|---|---|---|---|
| 7 | **Menú contextual** del elemento: borrar \| cortar/copiar/duplicar \| bloquear/desbloquear (alterna texto) \| orden \| **editar puntos de conexión**. | Función | Ctx-menu existe (Mover puntos/Duplicar/orden/Eliminar); falta cortar/copiar/bloquear/editar-puntos | M | command registry, copiar/pegar |
| 20 | **Agrupar / desagrupar** (selección múltiple) por clic derecho y en menú **Organizar**. | Función | Selección múltiple sí; agrupar/desagrupar real (fabric group) no | M | command registry |
| 6 | **Capas** desde menú **Vista → Capas** como **ventana flotante** (ocultar, agregar, seleccionar todo, mover elementos a capa, duplicar, renombrar, eliminar). | Función | Todo eso existe en el panel derecho; falta la ventana flotante desde el menú | M | barra de menús |
| 8 | **Editar puntos de conexión** por elemento (devices **y** SVG): agregar/mover donde se quiera, guardar, usarlos en conexiones; guía = una **X**. | Función | Devices tienen puntos-puerto (Fase D); SVG tienen puertos (P1–P4); falta el **diálogo** estilo draw.io para editarlos con X | L | inspector, serialización |

---

## Orden propuesto (fases pequeñas, cada una validable)

1. **F-UI1 — Shell rápido, alto impacto:** 21 (título+3D arriba) · 5 (pantalla completa)
   · 11 (zoom/%) · 22 (toolbar sólo-iconos+tooltip). *Reorganiza el marco y gana espacio;
   bajo riesgo.*
2. **F-UI2 — Command registry + menús:** 1 (barra de menús) construyendo el registro de
   comandos · 4 (orden en toolbar, habilitar por selección) · 10 (iconos línea/conexión).
3. **F-SEL — Usabilidad:** 18 (arreglar selección, molestia diaria) · 13 (pan con clic
   derecho). *Se puede adelantar si te urge.*
4. **F-CTX — Funciones sobre elementos:** 7 (menú contextual completo + copiar/pegar) ·
   20 (agrupar/desagrupar, también en Organizar).
5. **F-DER — Panel derecho por pestañas:** 15 (tabs Estilo/Texto/Organizar) · 23
   (propiedades del canvas) · 9 (colores del Shape) · 12 (propiedades de línea) · 16
   (stats a la barra de estado).
6. **F-IZQ — Paleta:** 17 (expandir/colapsar arriba con texto) · 3 (categorías por
   defecto + modal +Categorías con preview).
7. **F-CANVAS — Precisión:** 14 (guías de alineación/snap).
8. **F-PORTS — Puntos de conexión:** 8 (diálogo de editar puntos con X, devices y SVG) ·
   6 (capas como ventana flotante desde Vista).
9. **F-PAGES — Multi-página (grande, aparte):** 2 (barra de estado con páginas +
   modelo de datos multi-página) — con su propio mini-plan.

> El orden prioriza: (a) cimientos reutilizables primero (registry, tabs, barra de
> estado), (b) quick wins de marco, (c) la molestia de selección temprano, (d) dejar lo
> más grande (multi-página) al final o como pista paralela.

## Decisiones (2026-08-22)

1. **Multi-página (#2): AL FINAL, proyecto aparte.** Se pospone; el editor sigue de una
   sola página hasta entonces. (Modelo a definir en su momento: `canvas_json.pages[]`.)
2. **Panel derecho (#15): MANTENER Y AMPLIAR** el panel actual (sin reestructurar a
   pestañas); solo se le agregan secciones nuevas por tipo de elemento.
3. **Empezamos por F-UI1** (marco / quick wins).

### Abiertas (se resuelven al llegar al bloque)
- **Clic derecho (#13 vs #7): RESUELTO** — clic-derecho **sin arrastrar** = menú;
  **arrastrando** = pan (implementado en F-SEL, `canvasnav.js`).
- **Alcance del menú (#1): RESUELTO** — sólo opciones **aplicables** hoy; las de
  bloques futuros (cortar/copiar/pegar, agrupar, capas flotante) se agregan al hacerlas.

## Estado

- [x] **F-UI1** (validado) · [x] **F-UI2** (validado) · [x] **F-SEL** (validado) ·
  [x] **F-CTX** (validado, incl. reescritura de grupos) · [x] **F-DER** (DER1–DER4
  validados; DER2b papel/orientación + #16 stats DIFERIDOS) · [x] **F-IZQ** (validado) ·
  [x] **F-CANVAS** (validado) · [~] **F-PORTS** (PORTS1/#6, PORTS2a/2b/2c validados;
  **PORTS2d a validar**) · [ ] **F-PAGES** (multi-página) — **POSPUESTO por decisión del
  usuario (2026-08-23)**; plan escrito en `docs/PLAN-PAGES.md`. Se retoma si surge la
  necesidad de varios diagramas por proyecto.

> **Cierre del backlog (2026-08-23):** todos los bloques implementados y validados salvo
> F-PAGES (pospuesto). **F-DER2b** (papel + orientación) sigue ligado a F-PAGES.

### Ajustes adicionales (post-cierre, 2026-08-23)
- **#16 — Barra de estado inferior (hecho, a validar).** Módulo nuevo `statusbar.js`
  (`NE.statusbar`); Blade aporta `<div id="ne-statusbar">` y reserva `STATUSBAR_H=26` en
  el alto del canvas. Muestra: izquierda = pista contextual / info de la selección
  (nombre+tipo, "clic derecho para más opciones"; nº en multi-selección; atajos si no hay
  selección); derecha = coords del cursor · Nodos · Shapes · Conexiones · Capa activa ·
  Zoom% (clic = 100%). La barra queda lista para alojar las pestañas de páginas (F-PAGES).
- **Puertos switching por defecto:** 6 (antes 24) en `ports.js`.
- **Nombre por defecto = nombre del catálogo** al insertar un ícono SVG (mapa `ICON_NAMES`).
- **Botón "Aplicar cambios"** en inspectores de nodo/entidad/device (`applyNodeAll`/
  `applyEntityAll`/`applyDeviceInspector`); se quitó el `onchange` por-campo.
- **Persistencia de tamaño del nodo SVG:** `buildSaveJson`/restore guardan y reaplican
  `scaleX/scaleY/angle/flipX/flipY` del nodo.
- **Pendiente / próximo:** #4 shapes dinámicos/personalizados (externalizar plantillas de
  `shapes.js` a datos → constructor de shapes). Tiene su propio mini-plan a redactar.

### F-PORTS — puntos de conexión + capas flotantes (en sub-bloques, 2026-08-23)
- **F-PORTS1 (#6, hecho, a validar):** **Capas como ventana flotante** desde Vista →
  Capas. Módulo nuevo `layerswin.js` (`NE.layersWindow`): ventana flotante y arrastrable
  que **reutiliza** las funciones globales del monolito (addLayer, toggleLayerVisible,
  setActiveLayer, duplicateLayer, renameLayer, deleteLayer, assignSelectionToActiveLayer)
  y el estado `window.layers`/`activeLayerId`. Se **envuelve** `window.renderLayers` para
  que el panel derecho y la ventana queden sincronizados. Comando `layers` (menú Vista,
  con ✓ cuando está abierta). Sin cambios en el Blade; sólo `menubar.js` suma el item.
- **F-PORTS2 (#8): editor de puntos de conexión** (en 2 sub-bloques; decisión del usuario).
  Marcador elegido: **X estilo draw.io** (verde #16A34A).
  - **F-PORTS2a (hecho, a validar) — nodos SVG y entidades.** Extiende el subsistema de
    puertos del Blade (vive en `let` privados, no modularizable sin refactor grande):
    · `showPortHandles` ahora dibuja una **X** (Path) con aro transparente de agarre en vez
      del círculo morado numerado. · **Agregar punto:** doble clic sobre el elemento en modo
      edición → `addConnPointAt` (convierte el puntero a local, guarda `ox/oy` libres) →
      recrea y reingresa a edición. · **Quitar punto:** doble clic sobre una X →
      `removeConnPoint`. · Mover (arrastrar la X) y persistir ya existían (`ox/oy` en
      `ports`). · `recreateAndEdit` recrea vía createSwitchNode/createEntity y reingresa al
      modo. · Comando `movePorts` renombrado "Editar puntos"; hint actualizado. Las
      conexiones enganchan a los puntos vía `hitPort`/`_portPos` (sin cambios).
  - **F-PORTS2b (hecho, a validar) — devices (Shapes).** `shapes.js`: `buildDevicePortDots`
    admite puntos personalizados `deviceData.connectionPoints=[{id,rx,ry}]` (relativos →
    escalan con el tamaño); si están vacíos usa los p0..pN de plantilla. `createDevice`
    los pasa y los persiste (spread en buildSaveJson, restaurado). Blade: `handlePortDrag`
    ahora es device-aware (sin `_portCenter`); `ensureDeviceCustom` "materializa" los
    puntos actuales a connectionPoints al primer edit (conservando ids p0..pN → no rompe
    conexiones); `addConnPointAt`/`removeConnPoint` con rama device → `rebuildDeviceAndEdit`
    (usa `updateDevice` con guard `__neDeviceRebuild`); `togglePortEdit` admite device;
    ctx-menu y comando `movePorts` habilitados para device. Salir del modo: Esc / clic
    fuera / repetir "Editar puntos" (los devices no tienen el botón del panel de puertos).
  - **F-PORTS2c (hecho, a validar) — editor en VENTANA MODAL** estilo draw.io. Módulo
    nuevo `portmodal.js` (`NE.portModal`, comando `portsModal` → menú contextual "Editor de
    puntos…"). Un canvas Fabric de previsualización muestra un **clon** del elemento con las
    X arrastrables; los puntos se manejan en coords locales y se mapean con la matriz del
    clon (uniforme para nodo/entidad/device). Herramientas: zoom −/+, ajustar, cuadrícula,
    eliminar, y **Añadir** N por lado (Izq/Der/Arriba/Abajo/Centro). Doble clic = añadir/
    quitar; arrastrar = mover. Aplicar → device: `deviceData.connectionPoints` + updateDevice;
    nodo/entidad: `recreateWithPorts`. Restablecer/Cancelar. Coexiste con el editor inline
    ("Editar puntos"). **Mejoras (validadas):** canvas se crea perezoso con el modal visible
    (setDimensions+calcOffset) para que dibuje y mapee el mouse; **multi-selección** por
    recuadro para borrar varias X (Supr / papelera); **campos de posición X/Y** del punto
    seleccionado en **pt y %** (editables); **leyenda** ✕ punto / ⬤ azul = punto con
    conexión (los puntos usados por una línea se marcan con aro azul, vía `usedPortIds`).
  - **F-PORTS2d (hecho, a validar) — afordancia al pasar el mouse** estilo draw.io. Módulo
    nuevo `hoverports.js` (`NE.hoverPorts`). En `mouse:move` sobre un elemento conectable
    (nodo/entidad/device) dibuja sus puntos como **X verdes tenues** en `canvas.contextTop`
    (before:render limpia, after:render pinta, con viewportTransform → correcto en zoom/pan);
    resalta la X más cercana y pone el **cursor "conectar" (círculo verde)** dentro del
    umbral (12px). Sin objetos ni persistencia; no interfiere con guardar. Mismo patrón que
    guides.js (hover al pasar el mouse vs guides al arrastrar → sin conflicto). Se ignora
    mientras se arrastra/panea (botón presionado).

### F-CANVAS — guías de alineación + snap (#14, 2026-08-23)
Módulo nuevo `guides.js` (`NE.guides`). Al mover un objeto, engancha (snap) sus bordes/
centro con los de OTROS objetos dentro de un umbral (6px de pantalla) y dibuja líneas
guía H/V rosas. Se dibuja en `canvas.contextTop` (before:render limpia, after:render
pinta, mouse:up borra) → las guías NO son objetos: no entran a guardar/seleccionar/
exportar ni disparan historial. Cálculo en coords de escena (`getBoundingRect` absoluto),
dibujo aplicando el `viewportTransform` → correcto con zoom/paneo. Se registra ANTES de
`groups.js` para que el snap se aplique antes del "mover-en-conjunto" (los hermanos siguen
el delta ya enganchado). Toggle **"Guías de alineación (snap)"** en el panel del canvas
(sin selección), persistido en `localStorage` (`editor-guides`). Enlaces siguen al snap
(`updateEdgesForNode`).

### F-IZQ — paleta izquierda (2026-08-23)
Módulo nuevo `palette.js` (`NE.palette`); el Blade sólo suma botones (markup) a
`.palette-tools`, sin lógica nueva.
- **#17** Expandir/Colapsar **con texto** (siguen llamando a `expandAllCats()` del
  monolito).
- **#3** **Categorías por defecto** + modal **"Categorías"**. Set visible por defecto:
  `['anotaciones','shapes','switching','routing','seguridad']` (slugs reales de
  `config/icons.php`). El botón "Categorías" abre un modal con **checkbox + preview de
  iconos** por categoría; togglear muestra/oculta y **persiste** en `localStorage`
  (`palette-cats-visible`). Botones "Todas" / "Solo por defecto" / "Listo". La visibilidad
  se aplica con la clase `.ne-cat-hidden { display:none !important }` para que NO la pise
  `filterIcons` del monolito (que resetea el `display` inline al buscar).
- **Nota:** es una capa aparte del sistema de ★ favoritas (que sólo REORDENA). Limitación
  menor: una categoría oculta no aparece en los resultados de búsqueda hasta reactivarla.

### F-DER — panel derecho ampliado (en sub-bloques, 2026-08-23)
Decisión #2 vigente: NO se pasa a pestañas; se MANTIENE el inspector del Blade y se le
AÑADEN secciones desde módulos. Todo el JS nuevo vive en `rightpanel.js`; el Blade sólo
aporta el contenedor `<div id="ne-geom">` (markup, sin lógica).

- **F-DER1 (hecho, a validar):** módulo `rightpanel.js` → `NE.rightpanel`. Sección de
  **Geometría** del elemento seleccionado en `#ne-geom` (independiente de las pestañas
  Propiedades/Stats): **Tamaño** An×Al, **Posición** X/Y, **Rotación** °, **Voltear** H/V.
  Tipo-consciente: devices → `NE.shapes.resizeDevice`; el resto por escala. Los enlaces
  (isEdge) y la multi-selección no muestran geometría. Refresca valores en vivo al
  mover/escalar/rotar (`object:moving/scaling/rotating`) y reconstruye al `object:modified`.
  Cada cambio recalcula enlaces (`updateEdgesForNode`) y hace `pushHistory`.
- **F-DER2 (hecho, a validar):** #23 propiedades del **canvas** sin selección, en el mismo
  `#ne-geom` (sólo `rightpanel.js`, sin tocar Blade). **Cuadrícula**: mostrar (→
  `window.toggleGrid`), **tamaño** (px, override de `background-size` del `#canvas-wrap`) y
  **color** (swatches + color nativo, override de `--grid-color`); tamaño/color se
  persisten en `localStorage` y se reaplican al cargar (`applyGridPrefs`). **Vista de
  página**: mostrar hojas (→ `window.togglePages`). Papel/orientación → **F-DER2b**.
- **F-DER2b (pendiente):** **tamaño de papel + orientación**. `PAGE_W/PAGE_H` son `const`
  usados por el overlay de hojas Y el export PDF; hacerlos configurables va con el modelo
  de página (multi-página #2), no como parches sueltos al Blade. Se hace junto a #2.
- **F-DER3 (hecho, a validar):** #9 **colores del Shape**. `shapes.js`: `applyColors(tpl,
  colors)` devuelve una COPIA de la plantilla con colores sustituidos (no muta la
  plantilla compartida); `effectiveColors(tplId, colors)` da los colores actuales para el
  panel. `createDevice` aplica overrides a cuerpo+puertos; `resizeDevice`/`updateDevice`
  los arrastran; `deviceData.colors` **persiste** (spread en `buildSaveJson`, restaurado
  en `createDevice`). Panel (`rightpanel.js`): sección "Colores del Shape" con selectores
  Cuerpo/Acento/Puerto + "Restablecer colores"; cada cambio recrea el device vía
  `updateDevice({colors})`, reselecciona el grupo nuevo y refresca enlaces/puertos
  (`__neDeviceRebuild`, `refreshAllEdges`, `updateUsedPortDots`) → un `pushHistory` por
  cambio. Expuesto en `NE.shapes.effectiveColors`.
- **F-DER4 (hecho, a validar):** #12 propiedades de **línea**. Módulo nuevo `edges.js`
  (`NE.edges`): `shapePoints(line, pts)` transforma los puntos **mostrados** (redondeado =
  fileteo de esquinas con bézier; curvo = spline Catmull-Rom) SIN tocar la ruta lógica
  (anclas/bends) → tiradores, bends y etiquetas siguen sobre la recta; sólo cambia el
  dibujo. `setWidth`/`setCurve` guardan `edgeMeta.width`/`edgeMeta.curve` (persisten con el
  spread de edgeMeta). Panel (`rightpanel.js`): sección "Línea" en `#ne-geom` cuando se
  selecciona un enlace → **grosor** (px) + **estilo de esquina** (Recto/Redondeado/Curvo).
  Blade (3 edits mínimos): `applyEdgeStyle` respeta `edgeMeta.width`; `updateEdgeGeom`
  delega el dibujo en `NE.edges.shapePoints`; restore relee `e.width`/`e.curve`. El color,
  el tipo (preset) y recto/ortogonal siguen en el inspector del Blade.
- **#16 (diferido):** mover stats a barra de estado — depende de que exista la barra de
  estado (bloque de multi-página, al final).

### F-CTX — parte 1 hecha (2026-08-22)
Módulos: `commands.js` (ampliado), `clipboard.js` (nuevo), `contextmenu.js` (nuevo).
- **Menú contextual** modular sobre el command registry, para **todos** los tipos y
  selección múltiple; el menú viejo del monolito queda neutralizado con un guard
  (`if (NE.ctxReady) return;`). Items: Cortar/Copiar/Duplicar/Pegar · Bloquear/
  Desbloquear (label dinámico) · Traer al frente/Hacia adelante/Hacia atrás/Enviar al
  fondo · Mover puntos (nodos/entidades) · Eliminar. Encuentra el elemento con
  `NE.pickAt` (hit-test de F-SEL) si Fabric falla.
- **Copiar/Cortar/Pegar** (`clipboard.js`): comandos + atajos **Ctrl+C/X/V** (ignora
  edición de texto). Pega con `cloneObjects` (desplazamiento creciente; recrea también
  las conexiones entre los copiados). Cortar = copiar + borrar.
- **Orden fino** (Hacia adelante/atrás) y **Bloquear/Desbloquear** en `commands.js`.
  El bloqueo es **de sesión** (no se persiste al guardar todavía — pendiente).
- Menús: Editar añade Cortar/Copiar/Pegar; Organizar añade Hacia adelante/atrás +
  Bloquear.

### F-CTX — #20 Agrupar/Desagrupar hecho (grupo "suave", decisión del usuario)
Módulo `groups.js`. Se asigna un `groupId` compartido guardado dentro del data del
elemento (`nodeData`/`entityData`/`deviceData`) → **persiste solo** con la serialización
actual (spread), sin tocar el Blade. Al seleccionar un miembro, la selección se **expande
a todo el grupo** (`selection:created/updated`) → se mueven/borran juntos. Comandos
`group`/`ungroup` (Ctrl+G / Ctrl+Shift+G) en menú Organizar y contextual. `shapes.js`
conserva `groupId` en crear/resize/update del device.
- **Limitación:** para **anotaciones/texto** (VLAN/Info/Leyenda/Texto), que no tienen
  data-object, el grupo es **sólo de sesión** (no persiste). Los edges no se agrupan.

### F-SEL — hecho (2026-08-22) · módulo `canvasnav.js`
- **#18** Fallback de selección: en `mouse:up`, si fue **clic** (sin arrastre) en modo
  selección y Fabric no seleccionó nada, hit-test topmost con bounding-rect fresco y
  selecciona. No pelea con el rubber-band (actúa al soltar).
- **#13** **Pan con clic derecho** arrastrando; si sólo clic (sin mover), pasa el menú
  contextual. Suprime el menú tras un pan vía listener `contextmenu` en `document`
  captura (corre antes que el del monolito). Sin cambios en el Blade.
- **Decisión #13 resuelta:** clic derecho sin arrastrar = menú; con arrastre = pan.

### F-UI2 — hecho (2026-08-22)
- **Command registry** modular `commands.js` (`NE.commands`): cada acción = comando con
  id, etiqueta, atajo, `enabled()`/`checked()`. Envuelve funciones globales del monolito
  y `NE.ui`. `register()` para añadir comandos en bloques futuros (cortar/copiar/agrupar…).
- **Barra de menús** `menubar.js` (Archivo/Editar/Vista/Organizar/Ayuda) construida por JS
  en `#menubar` (Blade sólo el contenedor); submenú Exportar; items deshabilitados en gris
  y toggles con ✓ (Cuadrícula/Hojas). **Alcance decidido: sólo opciones aplicables hoy**
  (las de bloques futuros se agregan al implementarlas).
- Blade: `#menubar` + `indexUrl`/`iso3dUrl` en `NE.boot`. Sin lógica inline nueva.

### F-UI1 — hecho (2026-08-22)
- **21** barra de título `#topbar` (volver + nombre + **Ver en 3D** en pestaña nueva).
- **22** toolbar **sólo iconos + tooltip** (`title`), `overflow-x:auto` (no se corta).
- **11** zoom **−/%/+** (clic en % = 100%). Lógica en `NE.ui` (módulo `ui.js`).
- **5** **pantalla completa** (`NE.ui.toggleFullscreen`, el icono alterna).
- **Modular:** toda la lógica nueva vive en `resources/js/network-editor/ui.js`
  (`initEditorUI`), llamada desde `main.js`; el Blade sólo aporta markup que invoca
  `NE.ui.*` (sin JS inline nuevo). Regla para los próximos bloques: **lógica en módulos**.
