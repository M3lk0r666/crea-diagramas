# PLAN — Shapes por categoría / vendor (Extreme, Aruba, Palo Alto, …)

> Idea: permitir agrupar los Shapes del usuario en **categorías propias por fabricante**
> (o por función), de modo que la categoría base **"Shapes"** conserve solo las 7 plantillas
> base y los stencils que subas queden organizados en sus propias categorías (p. ej.
> "Extreme", "Aruba", "Palo Alto"). Objetivo: **no saturar** la categoría Shapes y armar
> bibliotecas reutilizables por vendor. Creado: 2026-08-24. Continúa `docs/PLAN-SHAPES-A3.md`.

## Contexto (de qué partimos)
- Un Shape es una **plantilla como dato** (`config/shapes.php` base + almacén de usuario
  `storage/app/shape-templates.json`), con `id`, `label`, `render` ('procedural' | 'image'),
  `image`, `connectionPoints`, etc.
- Hoy **todas** las plantillas caen en una única categoría "Shapes" (en el Blade: contenedor
  `data-slug="shapes"`, con las 7 base hardcodeadas + las de usuario en un `@foreach`).
- La paleta ya tiene un sistema de **categorías** con mostrar/ocultar (palette.js, por slug),
  favoritas y búsqueda. Insertar / miniaturas / editar / eliminar / huérfanos van **por id**,
  así que **no** hay que tocar el motor (`shapes.js`) para esto.

## Idea clave
Agregar una **dimensión de categoría** a la plantilla:
```
categoria: 'extreme'      // slug saneado [a-z0-9-]; vacío = "mis-shapes" (por defecto)
categoriaLabel: 'Extreme' // etiqueta visible (opcional; si no, se humaniza el slug)
```
Con eso, la paleta pinta la categoría base "Shapes" (solo las 7) + **una categoría por
cada `categoria` distinta** de las plantillas del usuario.

---

## Fase V1 — Categorías por vendor (el grueso del valor)

1. **Modelo/almacén.** Añadir `categoria` (+ `categoriaLabel`) a las plantillas del usuario.
   `saveShapeTemplate` valida/sanea el slug (como el id) y lo persiste. Retrocompatible: las
   plantillas existentes sin `categoria` se tratan como **"mis-shapes"** (categoría por
   defecto), para no mezclarlas con las base.
2. **Constructor (shapebuilder).** Nuevo campo **"Categoría / Vendor"**: input de texto con
   un `datalist` de las categorías ya existentes (sugerencias: Extreme, Aruba, Palo Alto…).
   Se guarda en la plantilla.
3. **Render de la paleta.**
   - El Blade rinde la categoría base **"Shapes"** con solo las 7 base, y luego un
     **loop por categorías de usuario** (una `.cat` por vendor, con `data-slug="shape-<slug>"`).
   - **Inyección en caliente** (como Personalizados): al crear/editar un shape con una
     categoría nueva, `shapebuilder` crea el contenedor de esa categoría en el DOM y coloca
     el botón, sin recargar; si la categoría queda vacía tras eliminar, se oculta/quita.
   - El controlador pasa las plantillas del usuario **agrupadas por categoría** a la vista.
4. **Gestor de shapes ("Shapes").** Agrupar la cuadrícula por categoría (encabezados por
   vendor); permite crear/editar/eliminar igual que ahora. Al crear, elegir la categoría.
5. **Integración existente.** Mostrar/ocultar y favoritas por slug ya funcionan para las
   categorías nuevas; la búsqueda también (usa `data-label`).

Decisiones V1: categoría **genérica** (sirve para vendor o para función), no solo "vendor";
slug saneado; categoría por defecto **"Mis shapes"**; creación de categorías **en caliente**.

### Riesgos / consideraciones (V1)
- **Saneo del slug** de categoría (evitar choques con slugs de iconos existentes; prefijar
  con `shape-` para aislar el espacio de nombres).
- **Migración**: plantillas de usuario actuales → categoría "mis-shapes" automáticamente.
- **Orden** de categorías en la paleta (base primero; luego vendors alfabético o por uso).
- **Vacías**: ocultar categorías de vendor sin plantillas.

---

## Fase V2 (opcional) — Packs de vendor (compartir librerías)
- **Exportar** una categoría completa a un archivo (JSON con las plantillas + las imágenes
  embebidas en base64, o un .zip) para compartir entre instalaciones.
- **Importar** un pack: crea la categoría, guarda las imágenes en `media/shape-assets` y
  registra las plantillas. Validación/saneo de SVG como en las subidas.
- Enlaza con la idea de import/export de A3-C (stencils declarativos): un mismo formato de
  "pack" podría cubrir ambos.

### Riesgos (V2)
- Tamaño de los packs (imágenes embebidas); límites y validación.
- Colisiones de id/categoría al importar (renombrar/mergear).
- Seguridad: sanear SVG de packs importados.

---

## Recomendación
Hacer **V1** cuando se decida implementar (bajo‑medio esfuerzo, alto valor organizativo);
dejar **V2** para cuando haya necesidad real de compartir librerías entre equipos/instalaciones.
Nada de esto toca el motor de dibujo ni rompe diagramas existentes (todo va por `id`).

## Estado
- [x] **V1 — categorías por vendor** (hecho): modelo · constructor · render paleta · gestor
- [~] **V2 — packs export/import (hecho, a validar)**

### V2 — hecho, a validar (2026-08-24)
Exportar/importar una **categoría completa** como "pack" (JSON con imágenes embebidas).
- **Backend:** `exportShapeCategory` arma un pack `{kind,version,category,templates[]}` con las
  imágenes en **base64** (leídas de disco). `importShapePack` crea la categoría, decodifica y
  guarda las imágenes en `media/shape-assets` (saneo SVG, máx 1 MB c/u, máx 300 plantillas),
  asigna ids únicos y registra las plantillas. Rutas `admin.assembler.shape.export/import`.
- **Frontend (gestor):** botón **"Exportar"** por categoría de usuario (descarga
  `shapes-<slug>.json`) y **"Importar pack"** en el pie (sube el JSON → inyecta en caliente).
- Enlaza con A3-C: el mismo formato de pack podría cubrir stencils declarativos a futuro.
- **Despliegue:** `npm run build` (+ `route:clear` si hay caché de rutas).

### V1 — hecho, a validar (2026-08-24)
- **Backend:** `saveShapeTemplate` acepta/sanea `categoria` (slug) + `categoriaLabel`; sin
  categoría → `mis-shapes`. `vectorialEditor` agrupa los shapes del usuario por categoría y
  pasa `$shapeCats` a la vista; expone `window.SHAPE_CATS` (slug→etiqueta).
- **Blade:** la categoría base **"Shapes"** queda solo con las **7 base**; se renderiza una
  categoría `shape-<slug>` por cada vendor con los shapes del usuario.
- **palette.js:** categorías **"conocidas"** para que las NUEVAS (vendors) salgan visibles
  por defecto sin re-mostrar las que el usuario ocultó; `registerCategory()` para inyección
  en caliente. Migración segura de usuarios existentes.
- **shapebuilder.js:** campo **"Categoría"** (con `datalist` de las existentes); al guardar,
  el botón se coloca en la categoría correcta (creándola en caliente si es nueva) y se
  **mueve** si cambia de categoría; al eliminar, si la categoría queda vacía se quita. El
  **gestor** agrupa por categoría (Base + una sección por vendor).
- **Despliegue:** `npm run build`.
