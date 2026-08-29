# PLAN — F-PAGES (multi-página, #2 del backlog)

> Mini-plan para soportar **varias páginas/diagramas dentro de un mismo proyecto**
> (estilo pestañas de draw.io), con barra de estado inferior. Es el punto más grande
> del backlog: cambia el **modelo de datos** y toca guardar/restaurar, historial,
> minimapa, export PDF y el visor 3D. Creado: 2026-08-23.

## Recomendación (opinión)

**Complementario, no imprescindible.** Hoy ya se cubre gran parte de su valor con
**capas** + **vista de hojas** + **varios proyectos**. Multi-página aporta cuando se
necesitan *varios diagramas independientes bajo el mismo proyecto*. Dado su costo y
riesgo (modelo de datos + regresiones en features ya validadas), la sugerencia es
**posponerlo** salvo necesidad concreta. Si se hace, ir por sub-fases con
retrocompatibilidad y manteniendo la regla de modularidad (lógica en módulos).

## Modelo de datos (retrocompatible)

Hoy `canvas_json` es **un** documento v3.0:
`{ version:'3.0', nodes, edges, devices, entities, vlanTables, infoBoxes, legends, labels, manualEdges, layers, activeLayer }`.

Propuesta v4.0 (multi-página):

```
{
  version: '4.0',
  activePage: 'pg1',
  pages: [
    { id:'pg1', name:'Página 1', doc: { ...documento v3.0 completo } },
    { id:'pg2', name:'Piso 1',   doc: { ... } }
  ]
}
```

- **Migración automática:** al cargar, si `version==='3.0'` (o no hay `pages`),
  envolver el documento actual como `pages:[{id:'pg1',name:'Página 1',doc:<v3.0>}]`.
  Así los proyectos existentes abren sin tocar la base de datos.
- **Guardar:** el documento de la página activa se serializa con el `buildSaveJson()`
  actual (que ya produce v3.0) y se guarda dentro de `pages[activa].doc`; las demás
  páginas se guardan tal cual estaban.

## Arquitectura (para no romper lo estable)

- Aislar el ciclo por página en dos funciones que YA existen casi listas:
  `buildSaveJson()` (produce el doc de la página activa) y `restoreCanvas(doc)` (pinta
  un doc). Añadir una capa fina **PageManager** (módulo `pages.js`, `NE.pages`) que:
  - mantiene `pages[]` y `activePage` en memoria;
  - al **cambiar de página**: `pages[activa].doc = buildSaveJson()` → `canvas.clear()`
    → `restoreCanvas(pages[nueva].doc)`;
  - al **guardar** (autosave / botón): arma el v4.0 completo y lo manda a `updateUrl`.
- El Blade sólo aporta el contenedor de la **barra de estado** (markup); la lógica en
  `pages.js` (misma regla que el resto de bloques).

## Sub-fases (cada una validable)

1. **PAGES0 — modelo + migración (interno, sin UI).** Cargar v3.0 como 1 página;
   `buildSaveJson`/`restoreCanvas` operan sobre la página activa; guardar produce v4.0.
   Verifica que todo lo actual siga igual (una sola página).
2. **PAGES1 — barra de estado inferior + pestañas.** Izquierda: pestañas de páginas
   (insertar, y al clic: **duplicar, eliminar, renombrar**), cambiar de página. Reusa
   `renderLayers`-style. (#2)
3. **PAGES2 — stats + export.** Mover **stats** (nodos/conexiones) al centro-derecha de
   la barra de estado (#16). **Export PDF**: elegir *página activa* o *todas las páginas*.
4. **PAGES3 — visor 3D.** Decidir qué página abre el 3D (activa) o selector de página en
   el visor; `iso3dUrl` / loader leen la página elegida.

## Decisiones abiertas (definir antes de PAGES0)

- **Capas: ¿por página o globales?** Recomendado **por página** (cada página con sus
  capas dentro de su `doc`), que es lo natural con el modelo v4.0.
- **Export PDF:** ¿página activa por defecto, con opción "todas"? (Recomendado.)
- **Visor 3D:** ¿siempre la página activa, o permitir elegir? (Recomendado: activa, con
  selector si luego se pide.)
- **Minimapa:** refleja sólo la página activa (sin cambios de fondo).

## Riesgos y mitigación

- **Regresión en guardar/restaurar:** mitigar aislando en `buildSaveJson`/`restoreCanvas`
  (ya probados) y probando primero PAGES0 con una sola página (comportamiento idéntico).
- **Historial (undo/redo):** hoy es por documento. Definir si el historial es por página
  (recomendado, se resetea al cambiar) o global. Empezar por-página (más simple).
- **Autosave:** asegurar que se persiste el doc de la página activa antes de cambiar.
- **Compatibilidad:** nunca reescribir proyectos v3.0 hasta el primer guardado explícito
  en v4.0; la migración es en memoria al cargar.

## Alternativas más baratas (si no se hace multi-página completa)

- **"Duplicar proyecto"** como forma de tener otro diagrama (ya hay varios proyectos).
- **Capas agrupadas por "vista"** (usar el sistema de capas actual para separar tableros).
- **Export por región** (ya existe) para sacar sub-diagramas.

## Estado

- [ ] PAGES0 · [ ] PAGES1 · [ ] PAGES2 · [ ] PAGES3 — **no iniciado** (a decisión del usuario).
