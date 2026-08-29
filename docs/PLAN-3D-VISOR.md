# PLAN — Visor 3D: de PoC a producto

> Roadmap para elevar el visor 3D (`resources/js/iso/*`, three.js + Vite, solo lectura).
> Decisión de alcance: **el 3D se mantiene como VISOR (solo lectura)**, no editor.
> Se trabaja por partes, validando cada una (`npm run build` + abrir "Ver en 3D").

## Estado del visor (base sana)

Lee el mismo `canvas_json` (v3.0) y pinta con cámara ortográfica (look iso). Ya tiene:
nodos (cubo→GLB), entidades, Shapes/devices (caja→GLB), cables `Line2` con fan-out de
anclas, plato+aros de puerto en la base, animación de flujo, filtro por capa, picker +
popover, captura (html2canvas), arrastre de aros (solo vista), cargador GLB con
normalización. Arquitectura modular limpia (imitable).

## V1 — Pase de calidad visual ✅ (implementado)

Máximo impacto/esfuerzo, sin tocar la lógica. Ver detalle en `ESTADO.md`.
- Tone mapping ACES + sRGB; environment map (RoomEnvironment + PMREM) para PBR.
- Sombras de contacto (PCFSoft) + luz direccional con sombra + hemisférica + ambiente bajo.
- Piso sólido que recibe sombra + rejilla al 35%.
- `castShadow` en cubos/cajas/entidades y GLB.

## V2 — Mallas genéricas por tipo ✅ (implementado)

`meshes.js`: builders procedurales por tipo (switch con tira de puertos+LEDs, router con
antenas, firewall bloque, server torre con ranuras, AP disco+domo, endpoint, box) +
`classifyKind(iconKey)`; Shapes con `buildDeviceMesh` (stack en 3 bandas); entidades con
banda de color. `RoundedBoxGeometry` + materiales PBR. GLB siguen como override. Detalle
en `ESTADO.md`.

## V3 — UX de cámara + leyenda/hover ✅ (implementado)

`viewtools.js` (presets iso/top/frente + `fit` + `focusOn`, transición suave), doble clic
para enfocar, `legend.js` (chips por preset presente, plegable) y `edgeHover.js` (engrosar +
tooltip con extremos y velocidad/medio). Botones Top/Frente/Ajustar en la barra. Detalle en
`ESTADO.md`.

## V4 — Legibilidad y robustez (pulido)

- **V4.1 — Declutter de etiquetas** ✅ (`declutter.js`, umbrales relativos al zoom, toggle).
- **V4.2 — Estado vacío** ✅ (`empty.js`, mensaje claro + controles deshabilitados).
- **V4.3 — Honrar ruteo/quiebres del 2D en los cables** ✅ (a: loader, b: edges, c: ringDrag).

## V4.3 — Plan (honrar quiebres/routing del 2D en 3D)

Hoy el 3D dibuja cada cable **recto** entre anclas. Objetivo: que un enlace con quiebres o
en modo ortogonal se vea en 3D con la **misma forma** que en 2D (proyectada al plano x/z).

Datos confirmados del 2D: `edgeMeta.bends` = puntos `{x,y}` en **coords de lienzo** (mismo
espacio que los nodos); `edgeMeta.routing` = `'straight' | 'orthogonal'`. La ruta 2D es:
straight → `[a, ...bends, b]`; orthogonal → `orthogonalize([a,...bends,b])` si hay bends, si
no `autoZ(a,b)` (codo en L/Z). `autoZ`/`orthogonalize` son geometría simple, portables a x/z.

Sub-fases (validando cada una):
- **V4.3a — Datos (`loader.js`):** parsear `e.bends` → 3D `{x:(bx-cx)*SCALE, z:(by-cz)*SCALE}`
  (mismo `cx,cz` que nodos) y conservar `e.routing`. (Hoy el loader no lee bends.)
- **V4.3b — Trazado (`edges.js`):**
  - Anclas: el rumbo de cada extremo apunta al **quiebre adyacente** (primer bend para
    `from`, último para `to`) en vez de al otro nodo; se mantiene el fan-out.
  - Construir la polilínea: straight+bends → `[aFrom,...bends,aTo]`; orthogonal+bends →
    `orthogonalize(...)`; orthogonal sin bends → `autoZ(aFrom,aTo)`; straight sin bends → recto.
  - `makeConnector` acepta **array de puntos** (Line2 admite polilíneas); `computeLineDistances`
    para que el flujo (guiones) siga corriendo. Etiquetas de puerto respecto al segmento inicial/final.
- **V4.3c — Interacción (`ringDrag.js`):** al arrastrar un aro, mover solo el **extremo** de la
  polilínea sin aplanar los quiebres (guardar `line.userData.pts` y reconstruir `setPositions`).
- **V4.3d — Validación:** diagrama con enlaces rectos, con quiebres manuales y ortogonales
  debe verse en 3D con la misma forma. `node --check` + prueba visual.

Riesgo: bajo-medio (`edges.js` es central). Es puramente estético; no cambia datos ni el 2D.

## Notas

- El 3D depende de `npm run build` para cambios de código; soltar un GLB no requiere build.
- Sincronía de color 2D↔3D ya existe (`LINK_COLORS` = presets del editor).
- Extras del backlog original ya contemplados aquí: hover en cables (V3), leyenda (V3),
  zonas/áreas de color (evaluar en V3 solo si aporta).
