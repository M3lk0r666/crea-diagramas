# PLAN — Refactor modular (Vite) + Sistema de "Shapes" (switch genérico)

> Documento de **traspaso** para continuar en un chat nuevo sin perder contexto.
> Creado: 2026-08-19. Lee este archivo primero; luego `ESTADO.md`.

## 0. Resumen de una línea

Vamos a (a) empezar a **modularizar** el editor 2D (hoy un Blade con JS inline de ~5–6k líneas) hacia módulos Vite, de forma **incremental y sin romper nada**, y (b) añadir un **sistema de "Shapes"** estilo draw.io: un **switch/equipo genérico** (sin marcas) definido por plantilla, redimensionable y con puertos en posiciones relativas, como **categoría NUEVA**, conservando todos los elementos SVG actuales.

## 1. Decisiones ya tomadas (no volver a discutir)

- **Continuar este proyecto**, no empezar de cero. ~80% del "prompt maestro" (prompt2) ya existe aquí.
- **Shapes = categoría/tipo nuevo.** Se guardan en un **array nuevo `devices`** dentro de `canvas_json`. Los `nodes` (SVG) **no se tocan** → compatibilidad hacia atrás total.
- **Plantillas en JSON, no XML.** (draw.io usa stencil XML; nosotros JSON, más simple y nativo.)
- **Seguir con Fabric.js**, no migrar a canvas SVG nativo.
- **Local/offline**, sin dependencias de nube. Evolución gradual, no reescritura.
- **Genérico**: sin marcas ni modelos (el prompt3 hablaba de HP 2530; lo generalizamos).
- **Módulos del editor 2D se sirven con Vite** (como el visor 3D `resources/js/iso/*`).
  Implicación de flujo: tras cambios en el JS **modular** del 2D habrá que correr `npm run build` + Ctrl+F5 (igual que hoy con el 3D). El JS que siga inline en el Blade se sigue viendo con solo recargar hasta que se migre.

## 2. Diagnóstico verificado del estado actual (para diseñar Shapes)

- Un nodo es `fabric.Group([bg, img(SVG 48px), textos, ...portObjs], {left, top, subTargetCheck:true, hasControls:true, objectCaching:false})`.
- **Serialización de nodo** (`buildSaveJson`): `result.nodes.push({ ...obj.nodeData, left: obj.left, top: obj.top, layer: obj.layer })`.
  → **Solo se guarda left/top; NO size/scale.** Para Shapes redimensionables hay que guardar `w,h` (o `scaleX/scaleY`).
- Puertos actuales: posicionados por **ángulo/offset** alrededor de un centro (`ang` o `ox,oy`), no por % relativo. Para Shapes usaremos **coordenadas relativas 0..1** respecto al cuerpo (como los connection points de draw.io).
- `canvas_json` es una **columna JSON** (`casts => 'array'`) → trivial de extender con `devices`.
- Solo se dibujan los aros de puertos **usados** (`updateUsedPortDots`).

## 2b. Modelo de puertos CORREGIDO (aprendizaje del stencil draw.io) ⚠️ IMPORTANTE

Analizado el stencil real del HP 2530-48G (`docs/ref/hp2530-48g-stencil.drawio.xml`):
- `<shape aspect="variable">`: geometría de proporción fija que **se escala** al redimensionar.
- **`<connections />` está VACÍO**: los 48 "puertos" que se ven son **puro dibujo decorativo**
  (`<foreground>` = rect/path/colores). El lienzo **NO** crea 48 anclas.
- Las conexiones se hacen **bajo demanda**: se arrastra un cable desde el borde del shape a donde
  se quiera (conexión "flotante"), o a puntos fijos `<constraint>` si el stencil los define.

**Corrección al plan:** NO instanciar N puertos como objetos (eso saturaba el SVG — el error que
cometimos). En su lugar, el Shape es:
1. Un **cuerpo VISUAL decorativo** que *parece* un switch de N puertos (generado proceduralmente:
   filas de rectangulitos), pero son solo gráficos, no anclas.
2. **Puntos de conexión bajo demanda:** el usuario hace clic/arrastra sobre el shape para crear un
   ancla SOLO donde la necesita (y desde ahí traza el cable). Opcional: **snap** a una rejilla de
   puntos sugeridos a lo largo de la fila de puertos (equivalente a los `<constraint>` de draw.io).
3. Solo se dibujan las anclas **usadas** (ya lo hacemos hoy con `updateUsedPortDots`). Alineado.

Esto resuelve la saturación: un switch de 48 puertos con 3 cables muestra 3 anclas, no 48.

## 3. Formato de plantilla propuesto (Shape template)

```jsonc
// Plantilla (biblioteca de shapes, genéricas). Separa VISUAL de CONEXIÓN.
{
  "id": "switch-generic",
  "label": "Switch genérico",
  "aspect": "variable",            // se escala manteniendo proporción (como draw.io)
  "body": { "w": 320, "h": 64, "fill": "#1f2937", "stroke": "#111827", "radius": 6 },
  // VISUAL decorativo: "dibuja" el look de N puertos, NO son anclas.
  "decor": { "portRows": 2, "portCount": 48, "portsAsDrawing": true },
  // CONEXIÓN: puntos SUGERIDOS (snap). Vacío = solo flotante (clic donde sea).
  // x,y RELATIVOS 0..1 respecto al cuerpo. Se pueden autogenerar sobre la fila de puertos.
  "connectionPoints": [
    { "id": "c1", "x": 0.10, "y": 0.75 },
    { "id": "c2", "x": 0.14, "y": 0.75 }
    // ... (opcional; o generar en runtime a lo largo de la fila)
  ],
  "allowFloating": true            // permitir anclar en cualquier punto del borde
}
```

```jsonc
// Instancia en canvas_json.devices (los nodes NO cambian).
// OJO: NO se guardan N puertos; solo las anclas realmente usadas por cables.
{
  "id": "dev-123",
  "template": "switch-generic",
  "left": 400, "top": 220,
  "w": 320, "h": 64,             // ← redimensionable; se guarda el tamaño
  "label": "SW-Acceso-1",
  "ip": "10.0.0.2",
  "anchors": [                    // SOLO las conexiones creadas bajo demanda
    { "id": "a1", "x": 0.10, "y": 0.75, "label": "1" }
  ],
  "layer": "layer-1"
}
```

- El look de N puertos es **decorativo** (helper procedural dibuja filas de rectangulitos). No genera anclas.
- Las **anclas** se crean **bajo demanda** al conectar (clic/arrastre sobre el shape), con **snap** opcional a `connectionPoints`. Solo se guardan/renderizan las usadas.
- Los edges ya son objetos independientes con `fromId/toId/fromPort/toPort` → apuntan al `dev-id` + `anchor-id`, reusando la lógica de puertos usados por id.
- Decisión fina abierta (resolver al iniciar Fase A): ¿los `connectionPoints` se predefinen en la plantilla, se autogeneran sobre la fila, o es 100% flotante con snap a rejilla?

## 4. Fases (probar y validar cada una)

- **Fase 0 — Andamiaje modular (bajo riesgo, no cambia comportamiento).**
  1. Añadir entrada Vite `resources/js/network-editor/main.js` en `vite.config.js`.
  2. Cargarla en el Blade con `@vite([...])` **junto** al script inline actual.
  3. Crear contexto compartido `window.NE = { canvas, state, bus }` + mini **event bus** (`on/emit`).
  4. Pasar datos del servidor (`@json` de ICONS, ICON_CAT, URLs) a un objeto *boot* que lean los módulos.
  5. Extraer 2–3 piezas fáciles auto-contenidas (constantes/colores, helpers de geometría, `defaultPortsFor`/`ICON_CAT`) y validar que todo sigue igual.

- **Fase A — Motor de Shapes (módulo nuevo).** `resources/js/network-editor/shapes.js`:
  crear/renderizar un device desde plantilla (cuerpo Fabric + **look decorativo** de N puertos, sin anclas), añadirlo al canvas, y **serializar/deserializar** en `canvas_json.devices`. Extender `buildSaveJson` y el `restore` para leer `devices` (guardando `w,h` y `anchors` usadas).
- **Fase B — Redimensionado (aspect variable).** Al escalar el device, el dibujo y las anclas (por x,y relativo 0..1) se reubican pegadas al borde. Persistir `w,h`.
- **Fase C — Biblioteca/paleta de Shapes.** Nueva categoría en la paleta ("Shapes"/"Genéricos") con la(s) plantilla(s); insertar por clic/drag. Conservar categorías SVG existentes.
- **Fase D — Conexión bajo demanda.** Crear ancla al conectar (clic/arrastre sobre el shape) con **snap** opcional a `connectionPoints`; solo se guardan/renderizan las usadas. Reusar popover/tooltips/aros-usados ya hechos para nodes. **Este es el corazón del enfoque draw.io** (no saturar con N puertos).
- **Fase E — 3D.** Que el visor 3D lea `devices` (plato + aros) como ya hace con nodes/entities.

- **Extracción oportunista ("boy scout"):** cada vez que toquemos una zona del monolito, extraer a módulo lo cohesivo (puertos, routing/conexiones, export PDF, minimapa, serialización).

## 5. Backlog paralelo (características de editor)

"Menús, acciones, funciones" tipo draw.io por recopilar y priorizar (aparte de Shapes). Pendiente de listar.

## 6. Flujo de trabajo y validación

- El sandbox no tiene PHP/Vite-Windows: **el usuario corre** `npm run build` y recarga con **Ctrl+F5**.
- Validación de JS: extraer el `<script>` mayor y `node --check` (para el Blade inline); los módulos se validan con `node --check` directo.
- Actualizar `ESTADO.md` al cerrar cada fase.

## 7. Archivos clave

- `resources/views/admin/assembler/vectorial.blade.php` — editor 2D (JS inline; origen de la migración).
- `resources/js/iso/*` — visor 3D **ya modular** (patrón a imitar: `main.js` orquesta, módulos por responsabilidad).
- `vite.config.js` — entradas Vite (añadir `resources/js/network-editor/main.js`).
- `app/Http/Controllers/Admin/DiagramAssemblerController.php` — `update` hace `json_decode($request->canvas_json, true)`.
- `app/Models/DiagramProject.php` — `casts => ['canvas_json' => 'array']`.
- `config/icons.php` + `app/Support/IconCatalog.php` — catálogo de íconos por categoría.

## 8. Cómo continuar en el chat nuevo

Mensaje sugerido para abrir el chat nuevo:
> "Retomamos el editor de diagramas. Lee `docs/PLAN-SHAPES-MODULAR.md` y `ESTADO.md`. Empecemos por la **Fase 0** (andamiaje modular Vite). Antes de la Fase A confirma conmigo el formato de puertos (auto-grid vs manual)."
