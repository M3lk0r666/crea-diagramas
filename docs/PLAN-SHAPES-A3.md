# PLAN — A3: Shapes con más detalle (stencils SVG de vendor + definición declarativa)

> Continuación de `docs/PLAN-SHAPES-DINAMICOS.md` (A3). La **Opción A** (detalle
> procedural: puertos RJ45 + miniaturas) ya está hecha. Este documento detalla las
> fases de **A3-B** (usar una imagen SVG/PNG de un fabricante como cuerpo del shape) y
> **A3-C** (definición declarativa estilo "stencil/XML" de draw.io). Objetivo: poder
> **replicar casi exacto un equipo de un vendor concreto** o darle mucho más diseño.
> Creado: 2026-08-24. Se desarrolla **por fases validables**, como el resto del proyecto.

## De qué partimos (contexto)

- Un **Shape/device** hoy = **datos** (`config/shapes.php` + almacén de usuario
  `storage/app/shape-templates.json`) + **motor procedural** (`resources/js/network-editor/
  shapes.js` → `buildDeviceChildren` dibuja cuerpo + acento + puertos RJ45 + etiqueta;
  `portCenters` calcula posiciones; `buildDevicePortDots` soporta **puntos personalizados**
  `{id, rx, ry}` relativos que **escalan** con el tamaño).
- Los **nodos de imagen** (B1: PNG/SVG subidos) YA funcionan como imagen + **puntos de
  conexión editables** + tamaño persistente. Es la base para A3-B.
- `createDevice(canvas, inst)` es **síncrono**. El punto clave de A3-B es que una imagen
  se carga **asíncrona** (`fabric.Image.fromURL`), así que habrá que introducir carga +
  **caché** de imágenes en el pipeline de devices (crear y restaurar).

---

## A3-B — Stencils por IMAGEN (SVG/PNG de vendor)  ·  esfuerzo: MEDIO

Idea: una plantilla puede tener como cuerpo una **imagen** (el panel frontal real del
equipo) en vez del dibujo procedural, y encima se le definen los **puntos de conexión**.
Escala manteniendo proporción y se usa como cualquier device (conexiones, capas, etc.).

### Modelo de datos (extensión retrocompatible)
Se añade a la plantilla un modo de render (por defecto `procedural` → nada cambia):
```
render: 'procedural' | 'image'            // nuevo; ausente = 'procedural'
image:  { url, naturalW, naturalH }       // sólo si render='image'
connectionPoints: [{ id, rx, ry }]        // relativos 0..1 (ya soportados por el motor)
keepAspect: true                          // los de imagen se escalan proporcional
```

### Fases
- **B-1 · Motor de shapes por imagen.**
  - `shapes.js`: si `tpl.render==='image'`, el cuerpo es una `fabric.Image` escalada a w×h
    (con `keepAspect`) en vez de cuerpo+puertos procedurales; los puertos = los
    `connectionPoints` de la plantilla (ya soportado por `buildDevicePortDots`).
  - Volver **asíncrona** la creación del device sólo cuando haga falta (imagen): `createDevice`
    devuelve/gestiona una promesa o usa una **caché de imágenes** precargadas para no parpadear;
    ajustar **restauración** desde JSON (esperar imágenes, como hoy se espera `NE.ready`).
  - Miniatura de paleta: que use la imagen real (el `shapeThumb` actual ya renderiza el device).
  - *Validar:* una plantilla `render:'image'` (sembrada a mano) se inserta, **redimensiona**
    manteniendo proporción y **conecta** por sus puntos; recarga OK.
- **B-2 · Constructor por imagen (UI).**
  - En el modal "Nuevo Shape", selector **Tipo: Procedural | Imagen**.
  - Modo Imagen: **subir/elegir** SVG o PNG (reusa la subida de B1, con saneo de SVG) →
    **vista previa** → **definir puntos de conexión** sobre la imagen (reusa el editor de
    puntos existente: inline + modal `portmodal.js`).
  - Guardar como plantilla de usuario (almacén JSON) con `render:'image'` + `image` + puntos.
  - *Validar:* crear un shape "de vendor" desde una imagen, con sus puntos, y usarlo/reusarlo.
- **B-3 · Afinado y gestión.**
  - Tamaño base a partir de las dimensiones naturales de la imagen; bloqueo de proporción.
  - Integrar con el gestor (renombrar/eliminar) y con el Bloc de notas (B2).
  - Limpieza de imágenes huérfanas; alcance (proyecto/global) como opción futura.
  - *Validar:* flujo completo crear → usar → renombrar → eliminar.

### Riesgos / consideraciones (B)
- **Asincronía** en crear/restaurar devices (caché de imágenes; evitar parpadeo y condiciones
  de carrera con el historial/autosave).
- **Serialización:** la plantilla guarda `url` + puntos; los diagramas sólo referencian el
  `templateId` (ya es así) → no rompe diagramas existentes.
- **Seguridad:** saneo de SVG (ya implementado en la subida). Tamaño/dimensiones máximas.
- **Retrocompat:** `render` ausente = procedural; los 7 base y los de usuario siguen igual.

---

## A3-C — Stencils DECLARATIVOS (primitivas estilo XML de draw.io)  ·  esfuerzo: ALTO

Idea: la plantilla lleva una lista de **primitivas** (rect/línea/elipse/path/texto) en
coordenadas **relativas** (0..1 del cuerpo) y un **intérprete** las dibuja escalando con
w×h. Es el análogo real del stencil/XML de draw.io: todo el diseño vive como **datos**,
editable y escalable, sin depender de una imagen externa.

### Modelo de datos
```
render: 'parts'
parts: [
  { type:'rect',    x,y,w,h, rx?, fill?, stroke?, strokeW? },   // coords 0..1
  { type:'ellipse', cx,cy, rx,ry, fill?, stroke? },
  { type:'line',    x1,y1, x2,y2, stroke?, strokeW? },
  { type:'path',    d:'...(0..1)...', fill?, stroke? },
  { type:'text',    x,y, text, size?, fill?, align? },
  ...
]
connectionPoints: [{ id, rx, ry }]
```

### Fases
- **C-1 · Intérprete de `parts` en el motor.**
  - `shapes.js`: si `tpl.render==='parts'`, mapear cada primitiva a un objeto Fabric,
    **escalando** x/y/w/h por w×h; reusar los colores de la plantilla como paleta por defecto.
  - Cargar por datos: **Importar JSON** de un stencil / definir en `config/shapes.php`.
  - *Validar:* 1–2 stencils escritos a mano se ven y escalan bien; conexiones por puntos OK.
- **C-2 · Editor visual de partes (mini-vector).**
  - En el constructor: lienzo de edición para **agregar / mover / redimensionar / estilar**
    primitivas y **colocar puntos**; guardar como plantilla `render:'parts'`.
  - *Validar:* diseñar un stencil desde cero en la UI y reutilizarlo.
- **C-3 (opcional) · Import/Export e interoperabilidad.**
  - Import/Export de stencils propios (JSON) para compartir entre instalaciones.
  - *Spike de investigación:* importar un subconjunto de **shapes de draw.io** (mxGraph
    stencil XML) → convertir a nuestro formato `parts`. Alcance a evaluar aparte.

### Riesgos / consideraciones (C)
- El **intérprete** es sencillo; el **editor visual** (C-2) es el grueso del esfuerzo.
- Definir bien el sistema de coordenadas relativas y el escalado (que no deforme texto/trazos).
- Compatibilidad de `path` (subconjunto de comandos SVG) si se permite pegar paths.

---

## Recomendación de secuencia

1. **A3-B primero** (B-1 → B-2 → B-3): da la capacidad de "réplica de vendor" con **menos
   esfuerzo**, reutilizando la subida de imágenes (B1) y el editor de puntos ya existentes.
   Con B-1 + B-2 ya se puede subir el PNG/SVG de un switch real y agregarle los anclajes.
2. **A3-C después** (C-1 → C-2 → C-3), si tras B se quiere **diseñar** stencils detallados
   dentro de la app sin depender de imágenes externas.

## Principio de modularidad (se mantiene)
Toda la lógica nueva va en módulos (`shapes.js`, `shapebuilder.js`, y de hacer falta un
`shapestencil.js`); el Blade sólo aporta costura mínima (botones/anclajes). Backend: extender
el almacén/endpoints de plantillas (A2) para `render`/`image`/`parts`, con validación y saneo.

## Estado
- [x] A3-A (procedural: RJ45 + miniaturas) — hecho
- [x] **A3-B COMPLETO**: [x] B-1 · [x] B-2 · [x] B-3
- [ ] A3-C: [ ] C-1 · [ ] C-2 · [ ] C-3 (opcional) — **PENDIENTE (más adelante)**

### PENDIENTE — próximo paso sugerido (anotado 2026-08-26)
A3-C queda **en espera para desarrollarse más adelante** (decisión del usuario). Al retomar,
empezar por **C-1 (intérprete de `parts` en `shapes.js`)**: es lo de **menor esfuerzo y mayor
impacto**, porque habilita cargar stencils declarativos por **JSON** (o sembrados en
`config/shapes.php`) y usarlos como cualquier device, **sin construir todavía** el editor
visual (C-2, que es el grueso del trabajo). Secuencia al retomar: C-1 → validar con 1–2
stencils escritos a mano → decidir si vale la pena C-2. Nada de A3-C está iniciado aún.

### B-3 — hecho, a validar (2026-08-24)
Afinado y gestión de shapes por imagen:
- **Proporción bloqueada** al redimensionar (solo esquinas; no se deforma) y **tamaño base**
  tomado del aspecto real de la imagen.
- **Biblioteca separada**: las imágenes de shapes van a `media/shape-assets` (no a
  `personalizados`), así los shapes solo aparecen en la categoría Shapes.
- **Gestor visual de shapes** (botón "Shapes"): cuadrícula con vista previa, crear/editar/
  eliminar; las **plantillas base no se pueden borrar** (candado). Confirmación con diálogo
  propio (temático), no el `confirm()` del navegador. Modales sensibles al tema.
- **Limpieza de huérfanos**: al eliminar un shape por imagen se borra su archivo en
  `shape-assets` si no lo usa otra plantilla; y al intentar borrar una imagen de
  "Personalizados" que un shape usa, se **avisa y se bloquea** (indica qué shape la usa).
- **Alcance por proyecto/global**: sigue global; queda como mejora futura (necesitaría DB).

### B-2 — hecho, a validar (2026-08-24)
Constructor por imagen en el modal "Nuevo Shape":
- Selector **Tipo: Procedural | Imagen**. En modo Imagen se ocultan colores/puertos y
  aparece: **Subir SVG/PNG** (reusa el endpoint de subida, guarda en `media/personalizados`)
  o **Elegir de Personalizados**; y un **editor de puntos** sobre la imagen (clic para añadir,
  arrastrar para mover, **×** para quitar; atajos "4 lados" / "Limpiar"). El tamaño base se
  toma del aspecto real de la imagen.
- Guarda como plantilla de usuario con `render:'image'`, `image.url`, tamaño y
  `connectionPoints` (convención centrada). Aparece en la categoría **Shapes** con su
  miniatura real; editable/eliminable desde el mismo modal. Persiste → al recargar se
  reconstruye (a diferencia del `demoImage` temporal de B-1).
- **Backend:** `saveShapeTemplate` ahora ramifica por `render`; valida imagen (sólo URLs de
  `/storage/…`) y puntos; los campos procedurales pasan a opcionales.
- **Despliegue:** `npm run build`.

### B-1 — hecho, a validar (2026-08-24)
Motor de shapes con cuerpo de **imagen** (`render:'image'`) en `shapes.js`:
- `buildImageChildren` dibuja una `fabric.Image` escalada a w×h; los puntos de conexión
  son los `connectionPoints` relativos de la plantilla (ya soportados). Etiqueta/IP igual
  que el procedural.
- **Caché de imágenes** (`_imgCache`) + `preloadShapeImage` / `preloadAllShapeImages`
  (precarga al arrancar) para que la inserción sea síncrona. Si al crear un device la imagen
  no está lista, se dibuja un **placeholder** y `createDevice` lo **reemplaza** al cargar
  (con `__neDeviceRebuild` para no ensuciar el historial).
- Restauración desde JSON: funciona porque el device referencia el `templateId` y la
  plantilla (con `image.url`) vive en el almacén; el placeholder se rellena al cargar.
- Expuesto en `NE.shapes`: `preloadShapeImage`, `preloadAllShapeImages`, `demoImage`.
- **Cómo validar (consola):** `NE.shapes.demoImage()` inserta un device con cuerpo de imagen
  (usa un ícono del catálogo) y 4 puntos de conexión; probar **redimensionar** y **conectar**.
  (El shape de demo es temporal, no se persiste; los reales llegan en B-2.)
- **Despliegue:** `npm run build`.
