# PLAN — #4 Shapes dinámicos + Elementos/imágenes personalizados

> Mini-plan para (A) hacer las plantillas de **Shapes (devices)** dinámicas en vez de
> hardcodeadas, y (B) permitir **subir imágenes/elementos externos** (PNG/SVG) y usarlos
> en el editor con puntos de conexión — inspirado en el "Scratchpad/Bloc de notas" de
> draw.io. Creado: 2026-08-23.

## Estado actual (de qué partimos)

- **Iconos SVG** (categorías): definidos por `config/icons.php` + archivos en
  `storage/app/public/media/{clave}.svg`; `App\Support\IconCatalog::build()` arma el
  catálogo; el Blade expone `ICONS` (clave→URL, **asume .svg**), `ICON_CAT` (clave→slug)
  e `ICON_NAMES` (clave→nombre). Al insertar, se crean como **nodos** vía
  `createSwitchNode({iconKey})`.
- **Nodos** ya soportan: **puntos de conexión editables** (inline + modal), persistencia
  de **posición y tamaño/escala** (buildSaveJson) y conexiones. → Una imagen subida que
  entre como "icono/nodo" hereda TODO esto gratis.
- **Shapes (devices)**: plantillas **hardcodeadas** en `resources/js/network-editor/shapes.js`
  (`TEMPLATES`), con cuerpo redimensionable, colores y puertos por plantilla.

---

## Parte A — Shapes (devices) dinámicos

Objetivo: crear/editar plantillas de device sin tocar código.

1. **A1 — Externalizar plantillas a datos.** Mover `TEMPLATES` a un origen de datos
   (`config/shapes.php` o tabla `shape_templates`) que el servidor sirva como hoy sirve el
   catálogo de iconos. El Blade lo expone en `NE.boot.shapeTemplates`; `shapes.js` usa esos
   datos y deja los 7 actuales como *seed* por defecto (retrocompatible). Bajo esfuerzo,
   alto valor: agregar/editar plantillas = editar datos.
2. **A2 — Constructor de Shapes (UI).** Modal para definir una plantilla nueva: nombre,
   colores (cuerpo/acento/puerto), tamaño base, nº de puertos y layout (filas / stack).
   Guarda la plantilla (global o por proyecto). Reutiliza el motor `shapes.js` para la
   previsualización.
3. **A3 (opcional) — Import/Export** de plantillas (JSON) para compartirlas entre
   instalaciones.

Decisiones A: ¿plantillas globales o por proyecto/usuario? (recom. global + opción
"solo este proyecto"); ¿dónde se guardan (config vs DB)? (DB si se editan desde la UI).

---

## Parte B — Elementos / imágenes personalizados (tu idea)

Objetivo: subir una imagen (PNG/SVG) que no existe en la librería y usarla en el diagrama,
con puntos de conexión editables. Recomendación: **camino persistente en servidor** como
base, y **Scratchpad** como complemento.

### B1 — "Elementos personalizados" (persistente, recomendado)
- **Subida:** botón "Añadir imágenes" (o "Importar") que sube PNG/SVG al servidor.
  - Guardado en `storage/app/public/media/` con una **categoría propia** (slug
    `personalizados` o `custom`) y clave `personalizados_<nombre>`; o en una tabla
    `custom_assets` (id, nombre, ruta, ext, scope proyecto/global).
  - **Validación:** tipo (png/svg/jpg), tamaño máx. (p. ej. 512 KB), dimensiones máx.;
    sanitizar SVG (evitar scripts).
- **Catálogo con extensión:** hoy `ICONS` asume `.svg`. Ajustar `IconCatalog` para que
  cada entrada lleve su **URL real con su extensión** (no forzar `.svg`), de modo que PNG
  funcione en la paleta y en `createSwitchNode` (que carga la imagen por URL).
- **Uso:** aparece en la categoría "Personalizados" de la paleta; se inserta como **nodo**
  igual que cualquier icono → **puntos de conexión** (Editar puntos) y **tamaño** ya
  funcionan. Sin cambios en el motor de nodos.
- **Alcance:** por proyecto y/o global (con permiso). Recomendado: subir a nivel proyecto
  por defecto, con opción de "hacer global".

### B2 — "Bloc de notas / Scratchpad" (complemento estilo draw.io)
- Panel/sección plegable en la paleta izquierda ("Bloc de notas") con una **mini-librería**
  curada por el usuario: miniaturas de elementos/imágenes para reutilizar rápido.
- **Persistencia:** navegador (localStorage) para lo rápido, con **Importar/Exportar** a
  archivo (JSON) — como en la imagen del usuario (Cancelar/Exportar/Importar/Añadir
  imágenes/Guardar). Opcionalmente sincronizar al servidor (B1) para no perderlo.
- Es "capa de conveniencia": lo verdaderamente reutilizable/compartible conviene que
  termine en B1 (servidor).

### B3 — Puntos de conexión en imágenes
- **Ya resuelto** por el editor de puntos actual: al ser nodos, se les agregan/mueven/
  quitan puntos (inline o modal) y se persisten. No requiere trabajo extra salvo, si se
  desea, **puntos por defecto = []** para que el usuario los defina.

---

## Fases sugeridas (cada una validable)

1. **B1a — Subir imágenes → categoría "Personalizados".** Backend (endpoint de subida +
   validación + guardado) + ajuste de `IconCatalog`/`ICONS` para extensión real + la
   categoría aparece en la paleta. (El uso como nodo y los puntos ya existen.)
2. **B1b — Gestión:** renombrar/eliminar personalizados; alcance proyecto/global.
3. **A1 — Externalizar plantillas de Shapes** a datos (`NE.boot.shapeTemplates`).
4. **A2 — Constructor de Shapes** (UI).
5. **B2 — Scratchpad** (localStorage + import/export) — si sigue haciendo falta.

## Riesgos / consideraciones
- **Seguridad de subida:** validar tipo/tamaño; **sanitizar SVG** (pueden traer scripts);
  nombres de archivo únicos y saneados.
- **Extensión de icono:** el cambio de `.svg` fijo → URL con extensión toca `IconCatalog`
  y el Blade (`ICONS`); revisar el visor 3D (usa iconos por clave).
- **Almacenamiento:** definir cuota; limpieza de personalizados huérfanos.
- **Retrocompatibilidad:** los iconos actuales (23 + convención) siguen igual; lo nuevo
  se suma sin romper.

## Estado
- [x] **B1a** · [x] **B1b** · [x] **A1** · [x] **A2** · [x] **A3-A** · [~] **B2 (hecho, a validar)**

### B2 — Scratchpad / Bloc de notas — hecho, a validar (2026-08-24)
Mini-librería curada por el usuario en la paleta izquierda (estilo draw.io).
- **`scratchpad.js`** (nuevo módulo): sección plegable "Bloc de notas" con rejilla de
  miniaturas. Se añaden ítems **arrastrando** un botón de la paleta (icono/imagen/shape)
  al bloc, o con **＋** que guarda el elemento **seleccionado** en el lienzo. Se usan con
  **clic** (inserta al centro) o **arrastrando** al lienzo (reusa `dropIcon`, mismo formato).
  Modo **Editar** para quitar ítems (X). **Importar/Exportar** a JSON. Persiste en
  `localStorage` (por navegador); colapsado recordado.
- **Blade:** sólo el anclaje `<div id="ne-scratchpad">` (costura mínima).
- Es capa de conveniencia: lo reutilizable/compartible de verdad vive en servidor (B1/A2).
- **Despliegue:** `npm run build`.

### A3 — Shapes con más detalle (dibujo tipo stencil)
> Plan por fases detallado de A3-B/C en **`docs/PLAN-SHAPES-A3.md`**.
Objetivo: que los Shapes se parezcan más a equipos reales (referencia: switches
detallados de draw.io). Tres caminos evaluados con el usuario (2026-08-24):
- **A) Detalle procedural** — enriquecer el motor: puertos con aspecto **RJ45**
  (jaula + boca clara + pestaña) y **miniatura real** del shape en la paleta. Genérico,
  paramétrico, sin subir nada; mejora todos los shapes de golpe. → **ELEGIDO, HECHO (a validar).**
- **B) Stencils SVG** — usar un **SVG/PNG de vendor** como cuerpo del shape + definir sus
  puntos de conexión. Réplica casi exacta de un modelo concreto; reutiliza la subida de
  imágenes (B1). → **complemento futuro** (para cuando se quiera un modelo específico).
- **C) Definición declarativa** (lista de primitivas estilo XML de draw.io + intérprete).
  El más potente y editable como datos, pero el de mayor esfuerzo. → **futuro**.

#### A3-A — hecho, a validar (2026-08-24)
- **`shapes.js`:** nuevo `buildPortGlyph()` dibuja cada puerto como RJ45 (jaula con los
  colores de la plantilla + boca clara + pestaña); cae a rectángulo simple en celdas muy
  pequeñas (muchos puertos) por rendimiento/limpieza. Los puntos de conexión no cambian
  (siguen sobre `portCenters`).
- **`shapebuilder.js`:** `renderShapeThumbnails()` renderiza cada plantilla (built-in y del
  usuario) a un PNG pequeño y lo usa como icono en la paleta (miniatura real). Se ejecuta al
  arrancar y al crear/editar un shape.
- **Icono** del shape de usuario cambiado a uno tipo switch/router (fallback si falla la
  miniatura). **Despliegue:** `npm run build`.

### A1 — hecho (2026-08-24)
Plantillas de Shapes externalizadas a **`config/shapes.php`** (7 plantillas como datos,
bien comentadas). El controlador las pasa al editor; el Blade las expone en
`window.NE.boot.shapeTemplates` (`SHAPE_TEMPLATES`); `shapes.js` mantiene las 7 como
**semilla** y las **hidrata** sobre un registro vivo (`TEMPLATES`), con `normalizeTpl`
para plantillas parciales y `hydrateTemplates()` para rehidratar en caliente. 100%
retrocompatible (si el config falta o llega vacío, usa la semilla).

### A2 — hecho, a validar (2026-08-24)
Constructor de Shapes (UI) — crear/editar/eliminar plantillas **sin tocar código**.
- **`shapebuilder.js`** (nuevo módulo): modal con nombre, tamaño, colores (cuerpo/borde/
  acento/puerto/borde-puerto/etiqueta) y disposición de puertos (**rejilla** filas×nº, o
  **stack** miembros×puertos), con **vista previa en vivo** reusando el motor (`createDevice`
  sobre un canvas Fabric aparte). Selector "Editar" para cargar una del usuario; botón
  Eliminar en ese caso. Al guardar, inyecta la plantilla en caliente (registro + botón en
  la categoría **Shapes**) sin recargar.
- **Backend:** `saveShapeTemplate` / `deleteShapeTemplate`; almacén JSON
  `storage/app/shape-templates.json` (global). Validación + saneo (hex, rangos, slug de id
  único). Las **plantillas base (config) no se pueden pisar ni borrar**. `vectorialEditor`
  fusiona base + usuario. Rutas `admin.assembler.shape.save` / `.delete`.
- **Blade:** botón **"Nuevo Shape"** en la paleta; las plantillas del usuario se renderizan
  como botones en la categoría Shapes (con `data-key`); expone `SHAPE_SAVE_URL`/`SHAPE_DELETE_URL`.
- **Despliegue:** `npm run build` (JS nuevo); `php artisan config:clear` si hay caché.
  Alcance actual = global; "por proyecto" queda como mejora futura (necesitaría columna/DB).

### B1b — hecho (2026-08-24)
Gestor de imágenes personalizadas (estilo "Bloc de notas" de draw.io) + tamaño en canvas.
- **Blade `vectorial.blade.php`:** el botón **"Añadir imagen"** abre ahora un **modal gestor**
  (vía `NE.palette.addImages()` → `openManager`); imágenes personalizadas se muestran algo
  más grandes en el canvas (caja 100×92 respetando aspecto); botones de la paleta llevan
  `data-key`; se exponen `window.CUSTOM_ICON_DELETE_URL` y `CUSTOM_ICON_RENAME_URL`.
- **`palette.js`:** modal con rejilla de miniaturas; **eliminar** con confirmación inline
  (X en la esquina superior derecha → "¿Eliminar? Sí/No"); **renombrar** con clic sobre el
  nombre (input inline, Enter/blur guarda, Esc cancela). Subir desde el propio modal.
- **Backend:** `deleteCustomIcon` (borra archivo(s) y su etiqueta) y `renameCustomIcon`
  (renombra SÓLO el nombre visible; la clave/archivo no cambian, para no romper diagramas
  existentes). Rutas `admin.assembler.customIcon.delete` / `.rename`. Los nombres visibles se
  guardan en un **sidecar** `media/personalizados/_labels.json`; `IconCatalog` lo respeta.
- **Despliegue:** el cambio de `palette.js` requiere `npm run build`; el resto (Blade/PHP)
  aplica al recargar. Si hay caché de rutas, `php artisan route:clear`.

### B1a — hecho (2026-08-24)
Subir imágenes personalizadas (PNG/SVG/JPG) → categoría **"Personalizados"**, usables como
nodos (puntos de conexión y tamaño ya funcionan). Cambios:
- **Backend:** `IconCatalog::build()` añade `url` real por ícono y una categoría
  `personalizados` (escanea `storage/app/public/media/personalizados/`, siempre presente).
  Nuevo `DiagramAssemblerController@uploadCustomIcon` (valida mimes png/svg/jpg, máx 1MB,
  sanitiza nombre y SVG, evita colisiones, guarda en la subcarpeta). Ruta
  `POST admin/assembler/custom-icon` (`admin.assembler.customIcon`).
- **Blade:** `ICONS` ahora se arma desde `url` (soporta PNG, no solo `.svg`); expone
  `window.ICONS/ICON_NAMES/ICON_CAT` y `window.CUSTOM_ICON_URL`; `<img>` de la paleta usa
  `$ic['url']`; botón **"Añadir imagen"** junto a "+ Categorías".
- **Módulo `palette.js`:** `addImages()` (input file → sube vía fetch con CSRF del meta) e
  **inyecta** el ícono en la categoría Personalizados sin recargar (actualiza los mapas y el
  DOM). `personalizados` añadido a las categorías visibles por defecto.
- **Nota de despliegue:** las PNG van a `media/personalizados/`; requiere el symlink
  `public/storage` (ya existe). Si hay caché de rutas/config, correr `php artisan
  route:clear` y `config:clear`. Recompilar JS con `npm run build`.
