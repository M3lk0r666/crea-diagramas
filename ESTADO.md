# ESTADO — Editor de Diagrama Vectorial de Red

> Memoria del proyecto entre sesiones. Se actualiza al cerrar cada fase.
> Última actualización: 2026-08-21 — **Refactor modular (Vite) + Shapes COMPLETO — Fases 0, A, B, C, C.1, D y E + deuda de Fase 0 limpia + 7 plantillas (switch 24/48, router, firewall, patch panel, AP, stack ×3).** Fase 0: andamiaje `resources/js/network-editor/` + costura `window.NE`. Fase A: motor de Shapes (`shapes.js`, plantillas `switch-24`/`switch-48`) + persistencia en `canvas_json.devices[]` (validada). Fase B: redimensionado nítido (`resizeDevice`; proporción / Shift o lados = libre) (validada). Fase C: **paleta de Shapes** (categoría "Shapes", insertar por clic/drag) + renombrar por doble clic; **C.1**: inspector de device en Propiedades. Fase D: **conexión bajo demanda** a Shapes (puntos-puerto deterministas ocultos + snap; sólo se muestran los usados). Fase E: **Shapes en el visor 3D** (`loader` + `devices3d.js`; caja + plato + aros + cables). Modelo de anclas: **autogeneradas + snap**. **Roadmap de Shapes COMPLETO (A–E).** Siguiente posible: más plantillas / GLB de switches / **Fase 7** (despliegue). Ver secciones "Refactor modular (Vite) — Fase 0/A/B/C" y **`docs/PLAN-SHAPES-MODULAR.md`**.
>
> **Aprendizaje clave (stencil draw.io HP 2530, `docs/ref/hp2530-48g-stencil.drawio.xml`):** en draw.io el `<connections/>` va VACÍO y los "48 puertos" son solo DIBUJO; las conexiones se crean **bajo demanda** (flotantes / snap a puntos), no como N anclas. Corrección al plan: el Shape = cuerpo VISUAL decorativo de N puertos + anclas **solo donde se conecta** (evita saturar el SVG). Detalle en PLAN sección 2b.

## Validar CRUD de Clientes (en el navegador)

- Sidebar → **Clientes** (`/admin/clients`): tabla con los 4 clientes demo y su nº de diagramas.
- **Nuevo cliente** → modal → crear (nombre único; prueba duplicado para ver el error que reabre el modal).
- **Editar** (lápiz) → modal precargado → guardar.
- **Eliminar** (papelera) → confirm que avisa si arrastra diagramas (cascada) → borra.
- **Buscar** por nombre/descripción.

---

## Contexto y decisiones

- El prompt maestro (`docs/05-prompt-base.md`) y los análisis `docs/00`–`04` provienen de **otro proyecto** donde el módulo ya existía. Aquí se construye **desde cero**.
- Decisiones acordadas con el usuario (2026-08-02):
  1. **Clientes:** se construye un **CRUD completo de Clientes** (no solo el modelo mínimo). La tabla `clients` no existía en este proyecto.
  2. **Layout:** se creará un **`x-admin-layout` propio con sidebar** de navegación (no reusar el de Jetstream).
  3. **Reglas descartadas:** se **ignoran SoftDeletes y auditoría (activitylog)** — eran reglas copiadas del proyecto origen. No se instala `spatie/laravel-activitylog`.

---

## Stack detectado (auditoría Fase 0)

| Componente | Estado | Nota |
|---|---|---|
| Laravel Framework | ✓ `^12.0` | composer.json |
| PHP | ✓ `^8.2` | |
| Livewire | ✓ `^3.6.4` | |
| Jetstream + Sanctum | ✓ `^5.5` / `^4.0` | auth activa |
| rappasoft/laravel-livewire-tables | ✓ `^3.7` | para tablas |
| spatie/laravel-permission | ✓ `^8.3` | instalado, migración de permisos presente |
| WireUI | ✓ `^2.6` | componentes UI (extra, no estaba en el prompt) |
| Flowbite | ✓ `^4.0.2` | |
| Tailwind | ⚠️ | ver "Pendientes" |
| 23 íconos SVG | ✓ | `storage/app/public/media/` (los 23) |
| `routes/admin.php` | ✓ | cableado en `bootstrap/app.php` con prefijo `admin`, name `admin.`, middleware `web`+`auth` |

---

## Prerrequisitos que el prompt asumía y NO existían

- ❌ Modelo `Client` y tabla `clients` → se crearán (CRUD completo) en Fase 1.
- ❌ Componente `x-admin-layout` con sidebar → se creará. Solo existe `resources/views/layouts/admin.blade.php` casi vacío.
- ❌ Modelo `DiagramProject`, controlador, vistas, migración → se crearán en Fases 1–5.
- ⚠️ `php artisan storage:link` → el symlink `public/storage` existe pero apunta a vacío en este entorno; el usuario debe rehacerlo en XAMPP.
- ➖ `spatie/laravel-activitylog` → descartado por decisión del usuario.
- ➖ `barryvdh/laravel-dompdf` → no está en el objetivo ni en las Fases 1–7; se pospone (solo se instalaría si se piden reportes PDF).

---

## Cambios aplicados en Fase 0

- `package.json`: eliminadas dependencias basura instaladas por error (`and`, `build`, `npm`, `run`). Se conserva `flowbite`.
- Creado este `ESTADO.md`.

---

## Pendientes / riesgos a revisar

- **Tailwind v3 vs v4:** ✅ `npm run build` **compila sin problema** (validado por el usuario 2026-08-02). No se toca. Nota: `package.json` aún lista `@tailwindcss/vite@^4.0.0` sin uso en `vite.config.js` y `app.css` mezcla directivas v4 (`@plugin`, `@source`) sobre pipeline v3; funciona, pero queda como deuda técnica menor a revisar si en el futuro aparecen fallos de estilos.
- El entorno de trabajo (sandbox Linux) **no tiene `php` ni `composer`** y no alcanza la BD local de XAMPP (`127.0.0.1`). Las migraciones/seeders los ejecuta el usuario en su terminal XAMPP.

---

## Comandos para validar Fase 0 (ejecutar en XAMPP)

```bash
# 1. Rehacer el storage link (los SVG deben quedar accesibles en /storage/media/*.svg)
php artisan storage:link

# 2. Verificar el build de assets (detecta el problema Tailwind v3/v4 si existe)
npm install
npm run build

# 3. Confirmar rutas actuales
php artisan route:list
```

---

## Fase 1 — archivos creados

- `database/migrations/2026_08_02_000001_create_clients_table.php` — tabla `clients` (name 120, description nullable, índice en name).
- `database/migrations/2026_08_02_000002_create_diagram_projects_table.php` — tabla `diagram_projects` (FK `client_id` cascadeOnDelete, name, enum type, longText canvas_json, índice compuesto).
- `app/Models/Client.php` — fillable `name`/`description`, relación `hasMany(DiagramProject)`.
- `app/Models/DiagramProject.php` — fillable + cast `canvas_json => array`, relación `belongsTo(Client)`.
- `database/factories/ClientFactory.php`.
- `database/seeders/ClientSeeder.php` — 4 clientes demo con áreas/diagramas de ejemplo (canvas vacío). Registrado en `DatabaseSeeder`.

## Validar Fase 1 (ejecutar en XAMPP)

```bash
php artisan migrate:fresh --seed
php artisan tinker --execute="echo App\Models\Client::count().' clientes, '.App\Models\DiagramProject::count().' diagramas';"
```
Esperado: tablas `clients` y `diagram_projects` creadas; 4 clientes y 9 diagramas demo.

> ⚠️ `migrate:fresh` **borra toda la BD**. Si ya hay datos que quieras conservar, usa solo `php artisan migrate` (las nuevas migraciones se aplican encima) y `php artisan db:seed --class=ClientSeeder`.

## Fase 2 — rutas creadas

En `routes/admin.php` (grupo con prefijo `admin` + name `admin.`, middleware `web`+`auth`), 6 rutas → `DiagramAssemblerController`:

| Método | URI | Name final |
|---|---|---|
| GET | `/admin/assembler` | `admin.assembler.index` |
| GET | `/admin/assembler/create` | `admin.assembler.create` |
| POST | `/admin/assembler` | `admin.assembler.store` |
| GET | `/admin/assembler/{project}/vectorial` | `admin.assembler.vectorial` |
| PUT | `/admin/assembler/{project}` | `admin.assembler.update` |
| DELETE | `/admin/assembler/{project}` | `admin.assembler.destroy` |

> ⚠️ **`php artisan route:list` fallará hasta la Fase 3**, porque las rutas referencian `DiagramAssemblerController`, que aún no existe. Es esperado. Se valida junto con la Fase 3.

## Fase 3 — controlador creado

- `app/Http/Controllers/Admin/DiagramAssemblerController.php` — métodos `index`, `create`, `store` (mensajes de validación en español), `vectorialEditor`, `update` (con `json_decode` del `canvas_json`), `destroy`. Solo depende de `Client` y `DiagramProject`. Clase base `App\Http\Controllers\Controller` confirmada existente.

> Las **vistas aún no existen** (Fase 4): `admin.assembler.index`, `admin.assembler.create`, `admin.assembler.vectorial`. Navegar a las rutas dará "View not found" hasta la Fase 4; `route:list` sí funciona ya.

## Validar Fases 2 + 3 (ejecutar en XAMPP)

```bash
php artisan route:list | Select-String assembler   # PowerShell (o: php artisan route:list --name=assembler)
```
Esperado: 6 rutas `admin.assembler.*` listadas sin errores.

## Fase 4 — layout y vistas

- El `x-admin-layout` **ya existía** (componente `App\View\Components\AdminLayout` → `layouts/admin.blade.php`) con sidebar, navbar y breadcrumbs (Flowbite + WireUI + Remix Icon). No se recreó.
- `resources/views/layouts/includes/admin/sidebar.blade.php` — reemplacé los enlaces placeholder por **Dashboard** + sección "Diagramas de red" con enlace a **Diagramas** (`admin.assembler.index`, activo en `admin.assembler.*`). El enlace **Clientes** queda pendiente para la sub-fase de su CRUD.
- `resources/views/admin/assembler/index.blade.php` — grid de cards paginado, estado vacío, botón nuevo, eliminar con confirm.
- `resources/views/admin/assembler/create.blade.php` — form cliente + nombre, con errores en español y aviso si no hay clientes.

> ⚠️ **Crear un diagrama redirige al editor vectorial**, cuya vista (`admin.assembler.vectorial`) se crea en la **Fase 5**. Hasta entonces, `index` y `create` se ven bien, pero al guardar el form (o "Abrir editor") dará "View not found". Validable completo tras Fase 5.

## Validar Fase 4 (en el navegador, con XAMPP y sesión iniciada)

- `/admin/assembler` → listado con los diagramas demo del seeder.
- `/admin/assembler/create` → formulario; el select muestra los 4 clientes demo.
- Sidebar: enlace "Diagramas" activo y navegable.

## Pendiente acordado: CRUD de Clientes

Sub-fase siguiente (fuera del prompt original, acordada con el usuario): CRUD completo de clientes (tabla con rappasoft/livewire-tables + alta/edición en slide-over WireUI), rutas, y enlace "Clientes" en el sidebar.

## Fase 5 — editor vectorial (recursos LOCALES, sin internet)

- **Fabric.js 5.3.0** vendorizado en `public/assets/fabric/fabric.min.js` (313 KB). Se sirve con `<script src="{{ asset('assets/fabric/fabric.min.js') }}">`. Nota: en npm no existe 5.3.1 (esa era de cdnjs); 5.3.0 es API-compatible. **No se agregó a `package.json`** a propósito, para evitar que `npm install` intente compilar el módulo nativo `canvas`; el archivo es autocontenido en `public/`.
- **Remix Icon**: se usa el local ya existente `public/assets/remix-icon/remixicon.css` (no CDN).
- **Tailwind CDN eliminado**: el editor usa estilos inline + un `<style>` propio (`.tool-btn`, `.icon-btn`, `.palette-group`, `.panel-section-title`, `.hidden-panel`). Sin dependencia de `cdn.tailwindcss.com`.
- `resources/views/admin/assembler/vectorial.blade.php` — editor standalone completo: paleta con los **23 íconos** agrupados por categoría, canvas Fabric (zoom rueda, pan con Espacio), herramienta Conectar con **selector de los 7 presets**, tablas VLAN y info boxes con edición por doble-clic, texto libre, persistencia v3.0 (autosave 30 s + Ctrl+S), exportación PNG/JPEG/SVG y modo Región.
- Mejoras sobre el prompt: se implementó `addFreeText()` (faltaba), se reescribió el **modo Región** (el original tenía el manejo de eventos roto), export con viewport neutralizado para recortes correctos, panel de Propiedades con info de selección, resize del canvas y selector de preset de conexión.

## Validar Fase 5 (navegador, con XAMPP y sesión iniciada)

Requisito: `php artisan storage:link` (para que `/storage/media/*.svg` sirva los íconos).

1. `/admin/assembler/create` → crear diagrama → redirige al editor.
2. Click en un ícono de la paleta → aparece un nodo centrado.
3. Botón **Conectar** (o tecla C) → click nodo A → click nodo B → línea del preset elegido.
4. Doble-clic en la etiqueta de un nodo → editar nombre inline.
5. **Tabla VLAN** / **Info Box** → doble-clic → modal → editar.
6. **Ctrl+S** → "Guardado ✓"; recargar la página → el diagrama se restaura idéntico.
7. **PNG/JPEG/SVG/Región** → descargan la imagen recortada al contenido.

## Fase 5.1 — mejoras UX (según editor de referencia)

Cambios en `resources/views/admin/assembler/vectorial.blade.php`:

1. **Paleta en 3 columnas** por categoría (`.icon-grid` grid 3 cols) + **buscador** que filtra íconos por nombre/clave (`filterIcons`). Sidebar ampliado a 190px.
2. **Skins / temas** (blanco, azul —default—, negro) vía variables CSS en `body[data-skin]`. Selector en la toolbar; la preferencia se guarda en `localStorage` ('editor-skin'); al cambiar, el fondo del canvas Fabric se actualiza desde `--canvas-bg`.
3. **Modal de conexión**: al conectar nodo A→B se abre `#connect-modal` con **puerto origen**, **puerto destino** y **selector de color** (7 presets como swatches). "Aceptar" crea el enlace con puertos (badges tipo `eth-01`); "Omitir" lo crea con el color pero sin puertos.
4. **Modal de nodo** (nombre + IP): doble-clic en un elemento abre `#node-modal`; al aceptar se recrea el nodo mostrando el nombre y, si se indicó, la **IP** en azul bajo la etiqueta. El campo `ip` se guarda en `nodeData` y persiste en el JSON v3.0.

Los modales se muestran siempre en claro (como el editor de referencia), independientes del skin. Escape cierra modales/cancela región.

> Formato v3.0: `nodes[]` ahora puede incluir `ip`. Retrocompatible (nodos sin `ip` siguen funcionando).

## Fase 5.2 — paridad con el editor de referencia

1. **Enlaces siguen al nodo**: `object:moving` recalcula líneas y badges conectados (helper `absCenter` maneja nodos dentro de una selección múltiple; `updateEdgesForNode` / `refreshAllEdges`). Al eliminar un nodo se borran sus enlaces y badges (`removeObjectDeep`).
2. **Editor VLAN enriquecido**: modal con **Título de la tabla** + filas dinámicas (VLAN ID / Nombre / Subred) con botón "Agregar fila" y borrar fila (×). La tabla en canvas ahora tiene título propio y encabezado "SUBRED".
3. **Editor Info Box enriquecido**: modal con **Título** + **Contenido (texto libre)**. La caja en canvas muestra el título en su cabecera púrpura.
4. **Toolbar tipo referencia**: Seleccionar / Conectar / Texto · Layout (auto-orden en grilla) · Ajustar (zoom a contenido) · Deshacer/Rehacer (historial con Ctrl+Z/Ctrl+Y) · Eliminar (rojo) · selector de preset · tema · toggles de panel izq/der · **Exportar** (menú: PNG/JPEG/SVG/Región) · Guardar. Botones estilo ghost que respetan el skin.
5. **Drag & drop**: los íconos de la paleta se arrastran al canvas; al soltar se crea el nodo en esa posición y se abre el modal **nombre + IP**. El click simple sigue creando el nodo centrado.

> Formato v3.0 ampliado (retrocompatible): `vlanTables[]` incluye `title`; `infoBoxes[]` incluye `title`; `nodes[]` incluye `ip`.

## Fase 5.3 — trazo ortogonal + capas

1. **Trazo ortogonal**: los enlaces ahora son `fabric.Polyline` (antes `fabric.Line`). Cada enlace tiene `routing: 'straight' | 'orthogonal'`. La geometría se actualiza en vivo con `setPolyPoints` (usa `_setPositionDimensions`, confirmado en el build de Fabric). Formas de elegirlo: selector "Trazo" en la toolbar (por defecto para nuevas conexiones), opción en el modal de conexión, y **doble-clic sobre un enlace** para alternar recto/ortogonal. `perPixelTargetFind` + `targetFindTolerance=8` para poder seleccionar la línea.
2. **Capas**: modelo `layers[] = [{id,name,visible}]` + `activeLayerId`. Cada objeto lleva `obj.layer`. Panel "Capas" en el lado derecho: mostrar/ocultar (ojo), hacer activa (clic en nombre), renombrar, eliminar (reasigna objetos a otra capa), "Nueva capa" y "Mover selección aquí". `applyLayerVisibility` respeta la visibilidad; export y "Ajustar" ignoran objetos ocultos.

> Formato v3.0 ampliado (retrocompatible): raíz incluye `layers` y `activeLayer`; cada elemento incluye `layer`; los enlaces incluyen `routing`. Diagramas viejos cargan con una capa por defecto y trazo recto.

## Fase 5.4 — anclas al borde + vértices arrastrables

1. **Anclas al borde**: los enlaces ya no salen del centro del ícono sino del **borde** del equipo, calculando la intersección (`nodeBox` + `borderPoint`). Los badges de puerto se posicionan pegados al borde, como en el diagrama de referencia.
2. **Vértices arrastrables**: cada enlace guarda `bends[]` (quiebres del usuario, en coords de escena, dentro de `edgeMeta`). Al **seleccionar un enlace** aparecen handles: círculos **azules** (vértices existentes, arrastrables; doble-clic para eliminarlos) y círculos **blancos “+”** en el medio de cada segmento (clic para insertar un vértice ahí). La ruta se recalcula respetando el trazo recto u ortogonal (`edgeRoute` = anclas + quiebres, ortogonalizados si aplica). Todo persiste y entra en el historial (undo/redo).

Detalles: los enlaces quedan `lockMovementX/Y` (no se arrastran como objeto; se editan por sus vértices). Los handles no se guardan, no cuentan en estadísticas ni salen en las exportaciones. Sintaxis JS validada con `node --check`.

**Ajuste UX (mismo día):** el handle "+" se veía como un anillo azul indistinguible sobre el tema blanco. Ahora es un **botón azul con "+" blanco** bien visible en cualquier tema, y los vértices son puntos azules con borde blanco. El **doble-clic sobre la línea agrega un punto** en ese lugar (antes alternaba el trazo, lo que confundía); el cambio recto/ortogonal se movió a un **botón en el panel de Propiedades** cuando hay un enlace seleccionado. El panel muestra una ayuda de uso.

> Formato v3.0: los enlaces ahora pueden incluir `bends[]`. Retrocompatible (enlaces sin bends usan ruteo automático).

## Fase 5.5 — grid conmutable

Checkbox **"Grid"** en la toolbar que muestra/oculta una cuadrícula (24px) en el lienzo. Se implementó como fondo del contenedor `.cwrap` (clase `.grid-on`, color por tema en `--grid-color`), no como objetos: por eso **no interfiere con la selección ni aparece en las exportaciones**. Preferencia persistida en `localStorage` ('editor-grid').

Cambio relacionado: el fondo del canvas de Fabric ahora es **transparente**; el color del lienzo lo aporta `.cwrap` vía CSS (`--canvas-bg`). Efecto secundario positivo: el **PNG exportado ahora sí es transparente** (como indica su etiqueta); JPEG sigue con fondo blanco.

## Fase 5.6 — ventana de ayuda / atajos

El bloque de "Atajos" del sidebar (letra chica, poco legible, con un atajo desactualizado) se reemplazó por una **ventana de ayuda** dedicada: teclas estilo `kbd`, agrupada en Navegación / Elementos / Conexiones / Herramientas y archivo. Se abre con el **botón "?"** en la toolbar, el botón **"Atajos y cómo moverte"** del sidebar, o la tecla **`?` / F1**; cierra con Escape. Se muestra **una vez** en la primera visita (`localStorage: editor-help-seen`). De paso se corrigió el texto obsoleto (doble-clic en la línea ahora agrega un punto; recto/ortogonal se cambia en Propiedades).

## Ajustes de pulido (post-Fase 6)

- **Sidebar/branding**: se quitó el logo duplicado de Flowbite (que se encimaba con la barra) y los logos externos vía internet; la barra superior muestra **"Ensamblador de Diagramas"**. Sidebar reordenado: Clientes, luego Diagramas.
- **Editor — Texto libre**: al seleccionar un texto, el panel Propiedades muestra una paleta para cambiar su **color** (`TEXT_COLORS`, `setLabelColor`).
- **Editor — Capas**: renombrar usa ahora un **modal propio** (`#layer-modal`, `applyLayerRename`) en vez del `prompt()` del navegador.
- **Editor — Selectores de la toolbar**: `.tool-select option { color:#111827; background:#fff }` para que las opciones del desplegable (tema, preset, trazo) sean legibles en los temas azul/negro.

## Ajustes editor (bloque avanzado, tipo Visio)

1. **Exportar Región mejorado**: al entrar en modo Región aparece un banner "Arrastra para enmarcar… · Esc Cancelar"; al soltar el recuadro ya no exporta solo, sino que muestra un menú **PNG / JPEG / Cancelar** para elegir formato de esa región (`_frameBounds`, `exportRegion(fmt)`).
2. **Preset "Stack"**: nuevo tipo de conexión (barra gruesa morada `#7C3AED`, width 9) con etiqueta **"stack"** al centro del enlace (`createMidLabel`, `edgeMidPoint`); aparece automático en el selector, swatches y leyenda del panel.
3. **Velocidad/medio + Leyenda**:
   - El modal de conexión permite elegir **Velocidad** (100 Mb…100 Gb) y **Medio** (Cobre/Fibra); se guardan en `edgeMeta.speed/media` y se ven en Propiedades. Retrocompatible.
   - Nuevo elemento **Leyenda** (paleta → Anotaciones): tarjeta editable con filas **color + texto** (modal con selector de color por fila). Al ser objeto del canvas, **sale en las exportaciones**.
4. **Elemento Entidad**: tarjeta con encabezado de color (nombre) + cuerpo con **modelo, IP y puerto**, editable por modal (incluye color de encabezado). Doble-clic para editar.

Persistencia v3.0 ampliada (retrocompatible): raíz añade `entities[]` y `legends[]`; los enlaces añaden `speed`/`media`. Sintaxis JS validada con `node --check`.

**Entidades conectables (mismo bloque):** las Entidades ahora pueden ser extremo de una conexión igual que los equipos. Se introdujo un identificador unificado `connId` (en switches = `nodeData.id`; en entidades = `entityData.id`) y `findNodeById`/`drawEdge`/mover/eliminar operan sobre `connId` + helper `isConnectable`. Al **conectar desde una Entidad**, el modal **oculta el "Puerto origen"** (ya está en la tarjeta) y solo pide el **puerto destino**. Al editar una entidad se conserva su `id` para no romper los enlaces.

## Sistema de HOJAS (para redes grandes, estilo Visio) — decisiones

- Tamaño de hoja: **Carta horizontal** (constantes `PAGE_W=1100`, `PAGE_H=850`, ~11×8.5" a 100 u/pulg).
- Encabezado/cajetín: **solo texto por ahora** (logo se agrega después).
- Orden de implementación: **A) overlay de hojas → B) export PDF por hojas → C) cajetín**.

### Sub-paso A — Overlay de hojas (implementado)
Checkbox **"Hojas"** en la toolbar (junto a Grid). Dibuja los límites de página (rect punteado indigo + etiqueta "Hoja N") como objetos `isPage` al fondo, que **crecen automáticamente** según el bounding box del contenido (`pageGridDims` → cols×rows). No cuentan en estadísticas, no se guardan, se **ocultan durante la exportación** (`withResetViewport`), se ignoran en capas y en el cálculo de bounds, y se reconstruyen tras restaurar. Reconstrucción con debounce en cambios (`schedulePageRebuild`, guard `_pageLock`). Preferencia en `localStorage: editor-pages`. Sintaxis JS validada.

### Sub-paso B — Export PDF por hojas (implementado)
**jsPDF 2.5.2** vendorizado en `public/assets/jspdf/jspdf.umd.min.js` (local, sin internet), cargado en la vista. Nueva opción **"PDF por hojas…"** en el menú Exportar → `exportPdfPages()`: recorre la cuadrícula `pageGridDims()` (misma que el overlay), captura cada celda `PAGE_W×PAGE_H` con `toDataURL`, la compone sobre blanco (JPEG) y arma un **PDF Carta horizontal**, una hoja por página, ajustada con margen y con pie **"Cliente — Proyecto"** + **"Hoja n de N"**. Oculta hojas/handles y neutraliza el viewport durante la captura. Sintaxis JS validada.

### Sub-paso C — Cajetín / encabezado (implementado)
Botón **"Cajetín"** en la toolbar → modal con **título, subtítulo, versión, fecha** y checkbox "incluir también en imágenes". Se guarda en el diagrama (`titleBlock` en el JSON v3.0; por defecto título=cliente/proyecto, subtítulo=proyecto, fecha=hoy). En el **PDF por hojas** se dibuja un cajetín en cada página (`drawTitleBlockPdf`): izquierda título+subtítulo, derecha tabla VERSIÓN/FECHA/**HOJA n de N**. En **PNG/JPEG** se añade una banda de cajetín al pie solo si el usuario marca la opción (`composeExportImage` + `drawTitleBlockCanvas`); PNG sin cajetín sigue transparente. Sintaxis JS validada.

Sistema de HOJAS **completo (A+B+C)**.

### Logo del cliente en el cajetín (implementado)
- **BD**: migración `2026_08_03_000001_add_logo_to_clients_table` añade `logo_path` (nullable) a `clients`. Modelo `Client`: `logo_path` en fillable + método `logoUrl()`.
- **Clientes (Livewire)**: `ClientsManager` usa `WithFileUploads`; sube/previsualiza/quita logo (png/jpg/webp ≤2 MB), lo guarda en `storage/app/public/clients`, borra el archivo al eliminar el cliente o al reemplazarlo. La tabla muestra miniatura.
- **Editor**: `LOGO_URL` (de `project->client->logo_path`) se precarga (`LOGO_IMG`/`LOGO_DATA`) y se dibuja en la **celda izquierda del cajetín** (PDF con `doc.addImage`, imagen con `drawImage`), corriendo el título/subtítulo a la derecha.

> **Requiere** `php artisan migrate` (agrega la columna) y `php artisan storage:link` (para servir los logos). Sube logos raster (SVG no soportado para no romper el export a canvas).

### Cajetín — rediseño estilo Visio + vista previa (implementado)
`drawTitleBlockCanvas` y `drawTitleBlockPdf` rediseñados para parecerse al cajetín de referencia: **logo** en celda izquierda cuadrada, **título grande centrado** arriba, **subtítulo** en banda sombreada (`#EEF2F7`) con texto azul (`#1E3A8A`) centrado abajo, y tabla derecha **HOJA / VERSIÓN / FECHA**. tbH del PDF subido a 62pt. **Vista previa en el lienzo** (`buildCajetinPreview`): cuando "Hojas" está activo y hay datos de cajetín, se renderiza el cajetín (misma función de dibujo → fidelidad con el export) como imagen `isPage` encima de la Hoja 1, con leyenda; no se exporta, no cuenta, se ignora en bounds/fit/capas. Se reconstruye al cambiar el cajetín o al abrir. Sintaxis JS validada.

**Ajuste (mismo día):** el cajetín se movió a la **parte superior** de la hoja (PDF: `y=margin`, imagen debajo; imagen PNG/JPEG: banda arriba y contenido debajo) y se corrigió el **borde recortado** del cajetín en imagen (rect con inset de `lineWidth/2`).

## Vista 3D / isométrica (PoC, módulo aparte) — decisiones y avance

- Enfoque: **vista aparte de solo lectura** que lee el mismo `canvas_json`; NO toca el editor 2D. Motor **three.js** (cámara ortográfica = look isométrico). **Modular** (varios archivos ES), compilado por **Vite** (local/offline). Íconos: cubos placeholder ahora → **GLB de Blender** después (map por `iconKey`).
- Sub-fases: **3D-1** escena+cámara → 3D-2 nodos → 3D-3 conexiones → 3D-4 modelos GLB → 3D-5 extras.

### 3D-1 — Escena base (implementado)
- `package.json`: dep **three ^0.169**. `vite.config.js`: input añadido `resources/js/iso/main.js`.
- Módulos en `resources/js/iso/`: `config.js` (colores/escala/presets), `scene.js` (escena+luces+piso), `camera.js` (OrthographicCamera iso + OrbitControls + resize), `main.js` (orquesta; expone `window.__iso`).
- Ruta `admin.assembler.iso` (`/assembler/{project}/iso`) + `DiagramAssemblerController@iso3d`. Vista `admin/assembler/iso.blade.php` (standalone, `@vite`, pasa `window.DIAGRAM`=canvas_json). Botón **"Ver en 3D"** en las tarjetas del listado.
- **Requiere** `npm install` (baja three) y `npm run build`. Sintaxis de módulos validada con `node --check`.

### 3D-2 — Nodos + etiquetas (implementado)
Nuevos módulos: `loader.js` (canvas_json v3.0 → modelo; mapea `left→x`, `top→z` centrado en el origen con `SCALE`), `nodes.js` (un **cubo placeholder** por nodo, apoyado en el piso, devuelve mapa `id→{mesh,pos}` para las conexiones), `labels.js` (**CSS2DRenderer** + etiqueta HTML con nombre e IP). `main.js` carga el modelo, dibuja nodos, monta el label renderer y **encuadra la cámara** al contenido (`fitCamera`). Estilos `.iso-label` en la vista. Cubos serán reemplazados por GLB en 3D-4. `node --check` OK.

### 3D-3 — Conexiones (implementado)
Módulo `edges.js`: dibuja cada conexión como un **tubo (cilindro)** entre los centros de los nodos, orientado por cuaternión, **coloreado según el preset** (`LINK_COLORS`). Los extremos que no son nodos (p. ej. entidades) se omiten por ahora. `main.js` lo integra (`edgeGroup`). `node --check` OK.

### 3D-4 — Cargador de modelos GLB (implementado)
Módulo `models.js`: `GLTFLoader` carga `/assets/models3d/{iconKey}.glb` con **caché** por clave y **normalización** (escala al ancho objetivo + base apoyada en y=0 + centrado); si no existe/falla devuelve null. `nodes.js` ahora expone `applyModels()` que, de forma progresiva, **reemplaza el cubo por el modelo GLB** (conserva etiqueta reposicionada según la altura real del modelo y su posición); los `iconKey` sin GLB se quedan como cubo. `main.js` llama `applyModels` tras crear nodos/edges. Carpeta `public/assets/models3d/` creada con `README.txt` (convención de nombres y tips de export desde Blender).

> El usuario está modelando los GLB en Blender. En cuanto deje archivos en `public/assets/models3d/` (nombrados por `iconKey`), aparecen solos al abrir la Vista 3D (recompilar no hace falta para los modelos; sí para cambios de código JS).

### 3D-5 — Entidades, puertos y captura (implementado)
- `loader.js` ahora también parsea **`entities[]`** (id=`data.id`, nombre/modelo/ip/puerto) y centra la escena con nodos+entidades.
- Nuevo `entities.js`: dibuja cada **entidad como tarjeta (caja)** con su color de encabezado y etiqueta (nombre + modelo·ip·puerto), y la agrega al mismo `nodeMap` → así las **conexiones a entidades sí se dibujan**.
- `edges.js`: **etiquetas de puerto** (CSS2D `makePortLabel`) cerca de cada extremo del cable.
- Captura: `WebGLRenderer` con `preserveDrawingBuffer`, botón **"Imagen"** en la barra → descarga PNG del 3D. **Actualizado:** ahora usa **html2canvas** (dep `^1.4.1`, módulo `capture.js`) para capturar el contenedor `#viewer` completo (WebGL **+ las etiquetas/paneles HTML**: nombres, puertos, VLAN, info). Con fallback a la captura WebGL sola si html2canvas fallara. La línea de anclaje en 3D es **naranja** (`#F97316`).
- **Fix captura paneles:** los paneles VLAN/Info salían como rectángulos blancos vacíos en la imagen → era el `overflow:hidden` de `.iso-panel` (html2canvas recorta el contenido). Se quitó y se redondearon esquinas con `border-radius` en header y body. Solo requiere **recargar** la vista (CSS inline en la blade).
- `main.js` integra entidades + captura; `fitCamera` considera nodos y entidades.

### 3D-6 — Anclas de conexión (fan-out) + selección (implementado)
- `edges.js` reescrito: las conexiones ya no salen del centro; cada nodo reparte sus cables en **anclas alrededor de su borde** (radio `ANCHOR_R`, ordenadas por rumbo y separadas por un ángulo mínimo `MIN_GAP`), evitando que se encimen cuando hay muchas. Puertos posicionados sobre sus anclas.
- Nuevo `picker.js`: **selección por clic** (raycasting, distingue clic de arrastre) que muestra una **plataforma redondeada de resaltado** bajo el elemento (relleno indigo translúcido + borde), estilo isoflow. Funciona con cubo o GLB (recalcula el footprint).

### 3D-7a — Paneles VLAN/Info en el mapa (implementado)
Enfoque acordado para elementos informativos: **entidades/equipos** → objeto 3D + nombre + (popover al clic, pendiente 3D-7b); **VLAN tables e Info boxes** → **paneles HTML legibles sobre el mapa** (no cubos). `loader.js` parsea `vlanTables`/`infoBoxes` (mapeados con el mismo centro). Nuevo `panels.js`: cada uno se dibuja como panel **CSS2D** en su posición (tabla VLAN real / nota), con **contraer/expandir** (`pointer-events:auto` solo en el panel para que el toggle sea clickeable sin bloquear el orbit). Estilos `.iso-panel` en la vista.

**Cámara iso bloqueada (implementado):** por defecto **sin rotación libre** (isoflow-style): arrastrar = desplazar, rueda = zoom (`screenSpacePanning`, `setRotate(controls,false)`, mouseButtons LEFT=PAN). Botón **"Girar"** en la barra alterna la rotación en 3 ejes cuando se quiera inspeccionar. "Vista iso" ahora recentra.

### 3D-7b — Popover al clic (implementado)
Nuevo `popover.js`: al seleccionar un equipo/entidad, tarjeta CSS2D anclada sobre el elemento con **badge de tipo** (derivado de `iconKey`), **nombre, IP**, y en entidades **modelo/puerto**, más el **conteo de conexiones** y, al pulsar **"Ver más"**, la **lista de conexiones** (otro extremo, puertos, color del preset, velocidad·medio). Botón cerrar. `picker.js` acepta `onSelect` y expone `clear()` (el cierre del popover deselecciona). `loader.js` añade `speed`/`media` a los edges. La etiqueta de la **entidad** se redujo a **nombre + IP** (el detalle va al popover). Estilos `.iso-popover` en la vista. Módulos validados con `node --check`.

### Ajuste de tamaños (con GLB reales)
Los GLB (dispositivos planos) se veían chicos frente a los cubos y las líneas gruesas en proporción. Ajustado: cubo `NODE_W/H/D = 2.0/1.0/2.0`, **`MODEL_TARGET = 2.4`** (normalización de GLB), entidad `2.6×0.7×1.4`, tubo `RADIUS = 0.055`, `ANCHOR_R = 1.25` (anclas fuera del modelo). Son constantes fáciles de recalibrar en `nodes.js`/`edges.js`/`entities.js`. **Subidas de nuevo:** cubo `2.6/1.3/2.6`, `MODEL_TARGET=3.4`, entidad `3.4×0.9×1.8`, tubo `0.05`, `ANCHOR_R=1.7`. Añadido **diagnóstico**: `console.log('[3D] iconKey → modelo/cubo')` por nodo, `console.warn` si un GLB no carga, y **guard** que descarta modelos con bounding box degenerado (usa cubo). **Otra pasada:** cámara con encuadre inicial más cercano (`fitCamera`: `72/(ext*1.15)`), y tamaños un poco mayores (cubo `2.8/1.4/2.8`, `MODEL_TARGET=3.9`, entidad `3.8×1.0×2.0`, `ANCHOR_R=1.9`).

> Nota clave GLB: el visor **normaliza** cada modelo a `MODEL_TARGET` por su ancho → agrandar el objeto en Blender NO cambia el tamaño mostrado; el tamaño se controla desde three.js. En Blender solo importan las **proporciones** (que no sea muy plano).

**Visor 3D (PoC) muy completo.** Pendiente real: los **GLB** de Blender. Extras posibles: zonas/áreas de color, hover en cables, leyenda en pantalla.

### Anclaje de anotaciones (2D + 3D) — implementado
Resuelve "¿de quién es esta tabla/info?". En el **editor 2D**, los modales de **VLAN, Info y Entidad** tienen un selector **"Anclar a un equipo (opcional)"** (lista de nodos/entidades por `connId`); se guarda `anchorId` (en VLAN/Info como prop del grupo; en Entidad dentro de `entityData`). Se dibuja una **línea punteada gris** de la anotación al equipo (`makeAnchorLine`/`refreshAnchorLines`), que **sigue a ambos al moverlos** (`updateAnchorLines` en `object:moving`); no cuenta, no se guarda como objeto, no rompe historial (tag `isAnchorLine`). Persistencia: `anchorId` en `vlanTables[]`/`infoBoxes[]` y en `entities[].data`. En el **visor 3D**, nuevo `anchors.js` dibuja la misma **línea punteada 3D** (`LineDashedMaterial`) de la anotación/entidad a su equipo (`loader.js` ya expone `anchorId`). Sintaxis 2D y módulos 3D validados.

**Visor 3D (PoC) hasta 3D-7a.** Pendiente real: los **GLB** de Blender.

## Catálogo de íconos (data-driven) — implementado

- **Renombrado** de los 175 SVG en `media`: todo a **minúsculas** (arreglaba camelCase `dataFabric_`/`eleLogicos_`/`infraFisica_` y `QoS`) y `clients-smartphone/tablet` → `clients_smartphone/tablet` (separador `_`). Importante para producción (Ubuntu es case-sensitive).
- **`config/icons.php`**: etiquetas + orden de categorías (por slug), **overrides** para los 23 originales (que no siguen la convención) mapeándolos a las categorías nuevas, y **favoritas** por defecto (5: switching, routing, seguridad, wireless, servidores).
- **`app/Support/IconCatalog.php`**: escanea `storage/app/public/media/*.svg`, deriva categoría del **prefijo antes del primer `_`** y nombre humanizado del resto; aplica overrides; ordena. Expone `build()` (estructura rica: slug/label/favorite/icons) y `grouped()` (compat `['Etiqueta'=>['clave'=>'Nombre']]`).
- `DiagramAssemblerController@vectorialEditor` pasa `$iconGroups = IconCatalog::grouped()`; se **quitó el arreglo inline** del blade. **Agregar ícono = soltar el SVG** `categoria_nombre.svg` (aparece solo).
- Convención: `categoria_nombre.svg`, minúsculas, un solo `_` como separador de categoría, `-` para nombres compuestos; el GLB debe llamarse igual que la clave.

> Solo requiere **recargar** el editor (Blade server-side). Si tuviera config cacheada: `php artisan config:clear`.

### Paleta con acordeón + favoritas (implementado)
El controlador pasa `IconCatalog::build()` (`$iconCatalog`: slug/label/favorite/icons). La paleta ahora es un **acordeón** por categoría: cada una se pliega/despliega (`toggleCat`), con **estrella** para favorita (`toggleFav`) — las favoritas se **anclan arriba** (`reorderCats`, "Anotaciones" siempre fija primero con `data-pinned`) y su estado (**favoritas** + **abiertas/cerradas**) se **recuerda en `localStorage`** (`palette-fav`, `palette-open`). Botones **expandir/colapsar todo** y **buscador global** (al escribir expande y filtra en todas las categorías; al limpiar restaura el estado). Favoritas por defecto de `config/icons.php` (5). CSS `.cat/.cat-header/.cat-star/…`. `node --check` OK. Solo recargar el editor.

## Idea "puertos/anclajes" (estilo SimuCirWeb) — plan y avance

Objetivo: puertos fijos por elemento como puntos de conexión. Acordado con el usuario: inspector en el panel **derecho** (Propiedades); **se mantienen** los modales de doble-clic; puertos **auto-posicionados**; solo los necesarios (no 48). Sub-fases: **P1 inspector editable → P2 puertos (modelo+gestor+puntos) → P3 conectar por puerto → P4 3D**.

### P1 — Inspector editable (implementado)
La sección **Propiedades** ahora es un **inspector editable** al seleccionar: equipos → **Nombre / IP**; entidades → **Nombre / Modelo / IP / Puerto**, en vivo (aplica al `change`/Enter recreando el elemento en su lugar, conservando id/capa/anclaje y refrescando enlaces/anclas). El **doble-clic → modal** se mantiene. CSS `.insp/.insp-lbl/.insp-inp`. `node --check` OK. Solo recargar el editor.

### P2 — Puertos: modelo + gestor + puntos (implementado)
`nodeData.ports` / `entityData.ports` = `[{id,label}]` (persisten con el elemento). Helper `buildPortDots` reparte **puntos** (circulitos) auto-posicionados en el borde (nodos alrededor del ícono; entidades alrededor de la tarjeta) y guarda `group._portPos = [{id,label,lx,ly}]` (local, transitorio) para P3. El **inspector** incluye un **gestor de puertos**: lista con etiqueta editable + quitar (×) + "Agregar puerto" (`portsInspectorHtml`, `applyPortsInspector`, `addPortInspector`, `removePortInspector`, `recreateWithPorts`). Retrocompatible (sin puertos = como antes). CSS `.port-row/.port-inp/.port-del`. `node --check` OK.

### P3 — Conectar por puerto (implementado)
Al conectar con la herramienta, el `mouse:down` detecta el **punto de puerto** más cercano (`hitPort`, radio ≤12px) y arma un `pick = {group, portId, portLabel}`. El modal de conexión precarga las etiquetas de puerto origen/destino. `drawEdge(..., fromPort, toPort)` guarda `edgeMeta.fromPort/toPort` (id del punto). `edgeAnchors` usa `portWorldPos(group, portId)` (transforma la posición local del punto por `calcTransformMatrix`) para **anclar el cable al punto exacto** del puerto, con *fallback* a `borderPoint` si no hay puerto. Persistencia automática vía `...obj.edgeMeta` en el serializador; restauración pasa `e.fromPort, e.toPort`. Retrocompatible (enlaces sin puerto = borde como antes). `node --check` OK. Solo recargar el editor.

### P4 — Puertos en el visor 3D (implementado)
El `loader` ahora pasa `ports` de nodos y entidades y los IDs `fromPort/toPort` de cada enlace al modelo 3D. En `edges.js`, `portAngle(node, portId)` calcula un **ángulo estable** para cada puerto (repartidos uniformemente alrededor del nodo, empezando al frente −90°, en el orden definido en el elemento). Si un enlace referencia un puerto, el tubo se **ancla a esa posición fija** en lugar del fan-out por rumbo; si no, sigue el fan-out anterior. Las etiquetas de puerto siguen viniendo de `portFrom/portTo` (P3 las precarga). Retrocompatible. `node --check` OK (compilación Vite la hace el usuario: `npm run build`).

### Extra — Modo "Cable 90°" en el editor 2D (implementado)
Nueva herramienta de la barra (`btn-cable`, `setTool('cable')`). Flujo: **clic 1** sobre un equipo/entidad (o su punto de puerto) inicia el trazo; cada **clic en el lienzo** agrega un quiebre **forzado a 90°** (`snapOrtho`: alinea el punto en horizontal o vertical respecto del anterior); **clic en el equipo destino** abre el modal de conexión con esos quiebres y ruta **ortogonal** ya seleccionada. Vista previa en vivo (`_cablePreview`, polilínea azul punteada que sigue el mouse con el último tramo en 90°). `Esc`/cambiar de herramienta cancela (`cancelCable`). Reutiliza `drawEdge(..., bends, ...)` — los quiebres persisten como `edgeMeta.bends` y son editables/arrastrables como cualquier enlace. Retrocompatible. `node --check` OK.

### Extra — Animación de flujo en 3D (implementado)
Nuevo módulo `resources/js/iso/flow.js` (`createFlow`). `createEdges` ahora expone `edgeGroup.userData.segments` (`{a,b,color}` por conexión). El flujo genera **partículas** (esferas emisivas del color del enlace) repartidas por cada tubo que viajan de **origen → destino** en bucle, a **velocidad constante en el mundo** (avance ∝ 1/longitud). Se enciende/apaga con el botón **"Flujo"** (`btn-flow`, apagado por defecto). El loop de `main.js` usa **delta-time** acotado (`flow.update(dt)`). `node --check` OK (Vite lo compila el usuario: `npm run build`).

### Extra — Puertos en la base 3D + selección animada (implementado)
Inspirado en isoflow (imagen de referencia del usuario). Tres mejoras:
1. **Puntos de puerto en la base (3D):** nuevo `resources/js/iso/ports3d.js` (`createPorts3d`). Cada elemento con `ports` muestra esferas blancas sobre una plataforma sutil, repartidas al **mismo ángulo estable** (`PORT_R=1.9` = `ANCHOR_R`) que usan las conexiones, así el cable "sale" del punto. (En 2D los puntos ya se muestran desde P2.)
2. **Seleccionar equipo → animar sus conexiones:** `edges.js` expone `edgeGroup.userData.incidence` (nodeId → [edgeIndex]). `flow.js` ahora tiene `setHighlight(Set)` además del global (`setEnabled`): al seleccionar un equipo se animan **solo sus enlaces** aunque el botón "Flujo" esté apagado.
3. **Seleccionar conexión → animarla e iluminar sus extremos:** `picker.js` reescrito — hace raycast también sobre los tubos (`userData.isEdge/edgeIndex/fromId/toId`), y al elegir uno **ilumina ambos elementos** (plataformas naranjas) y anima ese enlace (`flow.setHighlight([idx])`). `main.js` cablea `onSelectNode/onSelectEdge/onClear`. `node --check` OK (Vite: `npm run build`).

### Ajustes estilo isoflow (implementado)
Tres refinamientos pedidos sobre la referencia de isoflow:
1. **Puertos 3D en arco frontal:** `config.js` define `PORT_R=1.7` + `portArcAngle(i,n)` (arco centrado en +x+z, la cara que mira a la cámara, span ~162°). `ports3d.js` y el anclaje de puerto de `edges.js` usan **el mismo ángulo**, así los puntos quedan agrupados al frente y el cable "sale" de cada punto (antes era un círculo completo que se veía igual que las anclas).
2. **Líneas planas + flujo con guiones:** `edges.js` reescrito — las conexiones ya no son tubos (`CylinderGeometry`) sino **líneas planas** `Line2`/`LineMaterial` (ancho constante en píxeles, `worldUnits:false`, `BASE_Y=0.16` pegadas al piso). `flow.js` reescrito: la animación ya no son esferas sino **guiones que corren** (`material.dashed` + `dashOffset` animado). El botón "Flujo" (global) y el resaltado por selección encienden los guiones del subconjunto correspondiente. `main.js` pasa el tamaño del lienzo a `createEdges` y actualiza `material.resolution` en cada `resize` (necesario para el grosor en píxeles). Requiere addons `three/addons/lines/{Line2,LineGeometry,LineMaterial}.js` (ya presentes).
3. **Lado de puertos en 2D:** `buildPortDots(...,side)` agrupa los puntos en un lado (`top`/`right`/`bottom`/`left`) en vez de rodear el ícono; **por defecto `top`** para no encimarse con la leyenda (nombre/IP va debajo). El inspector tiene un selector **Arriba/Der./Abajo/Izq.** (`setPortSide`) que recrea el elemento conservando `_portPos` (compatible con conectar-por-puerto). `portSide` se guarda en `nodeData/entityData` (persiste solo, ya que la serialización hace `...nodeData` / `data: entityData`). `node --check` OK en 2D y 3D (Vite lo compila el usuario: `npm run build`).

### 2D — Puntos de puerto arrastrables (implementado)
Al seleccionar un equipo/entidad, cada puerto muestra un **handle morado** que se puede **arrastrar alrededor** del elemento (queda fijo sobre el anillo) para separar los puntos y evitar que se encimen las etiquetas. La posición se guarda como **ángulo por puerto** (`p.ang`) en `nodeData/entityData.ports`, así persiste y respeta el orden. `buildPortDots` usa `p.ang` si existe (si no, la distribución automática por lado). Piezas: `group._portCenter={cx,cy,R}`, `showPortHandles/positionPortHandles/handlePortDrag/rebuildElement`, `object:moving` (rama `isPortHandle`) + `mouse:up` (commit → recrea y fija). Durante el arrastre los enlaces siguen en vivo (vía `_portPos`); al soltar se recrea el elemento. Cambiar de **lado** (Arriba/Der/Abajo/Izq) borra los ángulos manuales para re-distribuir. Compatible con conectar-por-puerto (todo lee `_portPos`). `node --check` OK.

### 2D — Modo "Mover puntos" (implementado)
Solución al problema de que los handles de puerto quedaban dentro del rectángulo de selección (los controles de escala/rotación interceptaban el clic). Ahora hay un **modo edición**: botón **"Mover puntos"** en el inspector (solo si el elemento tiene puertos). Al activarlo (`enterPortEdit`), el elemento **oculta su rectángulo** y se **bloquea** (`applyEditLock`: `hasControls/hasBorders=false`, `lockMovement/Scaling/Rotation=true`) y aparecen los handles morados que se **arrastran libremente** (posición guardada como offset `ox/oy` por puerto, no solo sobre el anillo). Botón **"Terminar de mover"** o `Escape` sale (`exitPortEdit`) y restaura el rectángulo. Cambiar de selección/borrar también sale. `buildPortDots` usa `ox/oy` si existen (si no, ángulo por lado). Persistente (en `ports[]`), compatible con conectar-por-puerto (`_portPos`). `node --check` OK.

### 2D — Fix arrastre de puertos + menú contextual (implementado)
**Bug corregido:** el modo "Mover puntos" recreaba el elemento en cada soltar, lo que disparaba una tormenta de eventos de selección que apagaba el modo tras el primer punto. Ahora el arrastre es **totalmente en vivo**: `handlePortDrag` mueve el handle **y el punto azul** (child `group._portDots[idx]`) a la vez, actualiza `_portPos` + enlaces y guarda `ox/oy`, **sin recrear** (ni al arrastrar ni al salir). Se aprovecha que `child.left/top == lx/ly` (coords que usa `portWorldPos`). Los handles se traen al frente (`bringToFront`). `exitPortEdit` ya solo desbloquea; `setPortSide` recrea (distribuye) y re-entra a edición si estaba activo. `mouse:up` solo hace `pushHistory`.

**Menú contextual (nuevo):** clic derecho sobre un equipo/entidad abre `#ctx-menu` con **Mover puntos** (si tiene puertos), **Duplicar**, **Traer al frente**, **Enviar al fondo** y **Eliminar**. `duplicateActive/bringActiveFront/sendActiveBack` operan sobre el objeto activo; el menú se cierra al hacer clic fuera o al hacer scroll. `node --check` OK.

### Fix — Ruido en consola de Fabric (implementado)
Fabric 5.3.0 vendorizado (`public/assets/fabric/fabric.min.js`) tenía el bug conocido `t.textBaseline="alphabetical"` (valor inválido para `CanvasTextBaseline`), que ensuciaba la consola en **cada render de texto** (contador creciente al mover el mouse). Parcheado a `"alphabetic"` directamente en el archivo (offline). Nota: si algún día se re-vendoriza Fabric, reaplicar el cambio. El aviso `willReadFrequently ... getImageData` es un *hint* de rendimiento inofensivo por el hit-testing per-pixel de las líneas; el error `asynchronous response ... channel closed` proviene de una **extensión del navegador**, no del proyecto. Tras el cambio conviene recargar con **Ctrl+F5** (el .js estático se cachea).

### 2D — Fix definitivo del arrastre de puertos (implementado)
Causa raíz de "no deja mover los puntos de otro elemento": con `preserveObjectStacking=false` (default de Fabric), la detección de clic **prioriza el objeto activo**, así que al estar el elemento seleccionado, el clic caía en él (bloqueado) en vez del handle morado que quedaba encima. Se activó `canvas.preserveObjectStacking = true` → la detección respeta el orden Z y los handles (con `bringToFront`) sí se agarran. Además, en modo edición ahora se **ocultan los puntos azules** (`setDotsVisible`), dejando el morado como único marcador; al salir se muestran en su nueva posición. `node --check` OK. Recargar con Ctrl+F5.

### 3D — Puertos en línea frontal (estilo isoflow) (implementado)
Se cambió la colocación de puertos de **arco** a **línea recta** a lo largo del borde frontal del equipo (como en la referencia isoflow: en la vista iso, una línea en +x se proyecta como una diagonal descendente). `config.js`: `PORT_LAYOUT={spread,front,y}` + `portOffset(i,n)` → `{dx,dz}` (dx reparte a lo ancho, dz empuja al frente). `ports3d.js` (puntos) y `edges.js` (`portAnchor`, anclaje de conexiones con puerto) usan el **mismo offset**, así el cable sale del punto y las etiquetas quedan junto a él. Parámetros ajustables en `PORT_LAYOUT` si el modelo GLB tiene otra orientación. `node --check` OK (Vite: `npm run build`).

### 3D — Puertos: rectángulo base + anillos planos (implementado)
Rediseño pedido: en vez de esferas, cada elemento con puertos muestra un **rectángulo claro redondeado** sobre su base (`PORT_PLATE={hw,hd,r}`, plataforma con relleno translúcido + borde gris) y, en su **borde frontal**, **anillos planos** (`RingGeometry` acostada) de donde salen las líneas. `PORT_LAYOUT.front = PORT_PLATE.hd` para que los puntos caigan justo en el borde. `ports3d.js` dibuja plataforma + anillos; `edges.js` ancla las conexiones al mismo `portOffset`. Las **etiquetas de puerto** se separaron del punto (0.3→0.8 a lo largo, +0.25 en altura) para no encimarse con el anillo. `node --check` OK. **Rebuild + Ctrl+F5** para verlo (los cambios en `resources/js/iso/*` requieren `npm run build`).

### 3D — Anclajes en el perímetro por rumbo (implementado)
Dos ajustes: (1) los anillos ya no salen todos del borde frontal (se cruzaban): ahora **cada conexión** se ancla en el **perímetro del rectángulo base en la dirección hacia el otro equipo** (`anchorPos` proyecta el ángulo separado por `MIN_GAP` sobre el rectángulo `PORT_PLATE`), así no se cruzan. (2) el rectángulo + anillos ahora aparecen para **cualquier elemento con conexiones** (no solo los que tienen `ports[]`): `edges.js` guarda `entry.connAnchors` (posición real de cada anclaje) y `ports3d.js` dibuja la plataforma + un anillo por anclaje. Se eliminó el layout en línea (`portOffset/PORT_LAYOUT`). Esto arregla que Stack-Core y otros creados antes no mostraran nada. `node --check` OK. **Rebuild + Ctrl+F5.**

### 3D — Selección ilumina la plataforma base (implementado)
Antes al seleccionar se dibujaba un segundo rectángulo (indicador del picker) encima de la plataforma base → dos rectángulos. Ahora el picker **reutiliza la plataforma existente**: `ports3d.js` expone `PLATE_DEFAULT` y guarda `ent.plate = { group, fill, edge }`; `picker.js` al seleccionar **cambia el color/opacidad** de esa plataforma (indigo para equipo, naranja para los extremos de una conexión) y lo restaura al deseleccionar. Si el elemento no tiene plataforma (sin conexiones), cae al indicador dibujado como antes. `node --check` OK. **Rebuild + Ctrl+F5.**

### 2D — Mejoras de conexiones (pruebas reales) (implementado)
Cuatro ajustes pedidos al probar con un diagrama real:
1. **Badges de puerto más chicos** (`createPortBadge`: alto 14, fuente 8, ancho ajustado) para que no se encimen cuando varias conexiones llegan al mismo equipo.
2. **Badges arrastrables a lo largo de su línea:** los badges origen/destino ahora son seleccionables y se **deslizan sobre el tramo de su extremo** (`handleBadgeDrag` proyecta al eje y guarda `edgeMeta.badgeFromT/badgeToT`; `edgeBadgePoints` los usa). Persisten.
3. **Editar la conexión desde Propiedades:** nuevo `inspectorEdgeHtml` — inputs de **puerto origen/destino, velocidad, medio**, botones de **tipo de línea** y toggle recto/ortogonal. `applyEdgeInspector` actualiza `edgeMeta` y rehace badges (`refreshEdgeBadges`). Ya no hay que borrar y rehacer.
4. **Preset "Enlace" + color personalizado por conexión:** nuevo preset `enlace`; en el inspector un `<input type=color>` fija `edgeMeta.color` (con "Quitar color"). `applyEdgeStyle` pinta con el color custom o el del preset. Persistente (restore aplica `color/badgeFromT/badgeToT`). En 3D: `LINK_COLORS.enlace` + `loader` pasa `color` + `edges.js` usa `e.color` si existe. `node --check` OK. Rebuild para el 3D; el 2D solo recargar.

### 2D — Conectar por puerto sin estorbo del rectángulo (implementado)
Al agregar puertos y querer conectarlos, el **rectángulo de selección + controles** del elemento interceptaba el clic sobre el punto. La conexión por puerto en realidad usa `_portPos` (coordenadas), no el objeto-punto, así que el punto no necesita estar "fuera" del recuadro. Solución: al entrar en modo **Conectar/Cable**, `setTool` ahora **descarta la selección** (`discardActiveObject`) y limpia handles, quitando el rectángulo para que los puntos queden libres. `node --check` OK (solo recargar el 2D).

### 2D — Elegir puerto en el modal de conexión (implementado)
El ancla al puerto solo se tomaba del **clic exacto** sobre el punto (±12px); si el clic no caía justo, el enlace iba al borde y escribir el puerto en la ventana solo ponía la etiqueta, no el ancla. Ahora el modal de conexión arma **desplegables** con los puertos del elemento (`buildPortControl`): al elegir uno, `readPortControl` devuelve su `portId` (para el ancla) y su etiqueta (para el badge). `finishConnect` ancla al puerto elegido (o al clicado como respaldo). Si el elemento no tiene puertos, queda el campo de texto libre. Se quitó la lógica `hideFrom`. Así ya no depende de atinarle al punto. `node --check` OK (solo recargar el 2D).

### 2D — Puertos como aros clicables (implementado)
Los puntos de puerto pasan de puntito (r=3.5) a **aro** (círculo r=8, centro claro + borde de color) — más visible y fácil de clicar. La tolerancia de `hitPort` subió a 15px (~radio del aro) para que al pulsar dentro/centro del aro se tome ese puerto en modo Conectar. Junto con el desplegable del modal, conectar por puerto ya es directo. `node --check` OK (solo recargar 2D).

### 2D — Fix ancla del puerto = posición real del aro (implementado)
La línea no coincidía con el aro porque `portWorldPos`/`hitPort` calculaban la posición con coordenadas **pre-grupo** (`_portPos.lx/ly`), que no coinciden con la posición real del hijo dentro del grupo (fabric recentra los hijos; con aros grandes el desfase se notaba). Ahora `dotWorldPos(group, idx)` lee la **matriz real del aro** (`dot.calcTransformMatrix()`, que ya incluye el transform del grupo → absoluto). `portWorldPos`, `hitPort`, `showPortHandles` y `positionPortHandles` usan esa posición → la conexión sale exactamente del centro del aro. Aro reducido (r=6). `node --check` OK (solo recargar 2D).

### 2D — Fix Cable 90° tras el ancla real del aro (implementado)
El modo Cable salía diagonal porque el inicio del trazo era el aro del puerto pero `cableLastPoint` usaba el centro del equipo como referencia del ángulo 90° (antes coincidían por el bug de coordenadas). Ahora `cableLastPoint` devuelve la posición real del puerto (`portWorldPos`) cuando se inició en un puerto, igual que la vista previa → los tramos vuelven a ser ortogonales. `node --check` OK.

### 2D — Cable 90° más limpio + "Simplificar trazo" (implementado)
El Cable generaba vueltas extra porque combinaba los quiebres manuales con el **ortogonalizado automático** (que añade esquinas no editables). Ahora el Cable finaliza con ruta **recta** (`routing:'straight'`): los quiebres del usuario ya son de 90°, así que el trazo es exactamente el dibujado y todas las esquinas son **vértices editables** (arrastrar / doble clic para quitar). Además, botón **"Simplificar trazo"** en el inspector de la conexión (`simplifyEdge`): elimina vértices **colineales** (mismo x o y con sus vecinos) y casi duplicados, dejando la polilínea mínima. `node --check` OK (solo recargar 2D).

### 2D — Fix aro recortado al moverlo fuera del elemento (implementado)
Al mover un aro de puerto fuera del área original del elemento (p. ej. debajo de la etiqueta), se veía **recortado** porque el grupo usaba `objectCaching` con los límites del bounding box original. Se puso `objectCaching: false` en los grupos de nodo y entidad → los aros se dibujan completos en cualquier posición. `node --check` OK (solo recargar 2D).

### 2D — Duplicar selección + Ctrl+A + fix deshacer/rehacer (implementado)
**Duplicar:** `duplicateActive` ahora duplica **toda la selección** (uno o varios): equipos, entidades, textos, tablas VLAN/Info, leyendas y las **conexiones cuyos dos extremos también se duplicaron** (remapea `fromId/toId` a nuevos IDs, copia preset/color/puertos/bends+offset). Descarta la selección primero para leer coords absolutas; al final selecciona lo nuevo. Botón **"Duplicar"** en la barra + **Ctrl+D**. Nuevo **Ctrl+A** = seleccionar todo (`selectAllObjects`, excluye handles/badges/páginas/anclas).
**Deshacer/Rehacer:** se blindó — `undo/redo` cancelan el `setTimeout` pendiente de `pushHistory` (evita que un snapshot tardío corrompa la pila), usan una bandera `_restoring` contra reentradas (Ctrl+Z rápido) y salen del modo "mover puntos" antes de restaurar; el callback diferido también verifica `_histLock/_restoring`. `node --check` OK (solo recargar 2D).

### 2D — Fix mover multi-selección: traslado rígido de enlaces (implementado)
Al mover un grupo las líneas se disparaban. Causas: (1) los enlaces estaban dentro de la `activeSelection` → doble desplazamiento; (2) recalcular el enlace desde la posición del nodo dentro de la selección no es fiable durante el arrastre. Solución en dos partes:
- Los **enlaces NO se incluyen en la selección** (`selectAllObjects` y selección post-duplicado filtran `isEdge`). `duplicateActive` duplica los enlaces recorriendo `allEdges` por endpoints en el `idMap`.
- **Enfoque final (el correcto):** NUNCA recalcular los enlaces mientras están dentro de la selección (recalcular pone puntos absolutos y Fabric le suma su transform encima = doble; se veía al soltar). Ahora: los enlaces y **etiquetas (`elementType==='badge'`)** van dentro de la selección → Fabric traslada todo rígido (visual correcto durante el arrastre) y **hornea** las posiciones al deseleccionar. En `object:moving` solo se **desplazan los quiebres** (`shiftSelectionBends`, dato). En `object:modified` NO se recalcula (solo se reinicia `_lastLeft`). Los puntos de la polilínea quedan viejos pero `left/top` horneado los deja visualmente bien; cualquier recálculo futuro (mover un nodo, guardar/recargar) usa `edgeMeta`+bends ya correctos. `node --check` OK (recargar con Ctrl+F5).

### 2D — Etiquetas de puerto en la selección al duplicar (implementado)
Al duplicar, las etiquetas (`_badgeFrom/_badgeTo/_midBadge`) de los enlaces nuevos se creaban pero no entraban en la `ActiveSelection` resultante, así que al mover la copia se quedaban. Ahora `duplicateActive` las agrega a `created` tras `refreshEdgeBadges`. (Ctrl+A ya las incluía vía `elementType==='badge'`.) `node --check` OK (solo recargar 2D).

### 2D — Duplicar capa (implementado)
Se refactorizó la clonación en `cloneObjects(sel, OFF, targetLayer, selectAfter)` (reutilizada por `duplicateActive`). Nuevo botón **duplicar** (ícono copiar) en cada fila de la lista de capas → `duplicateLayer(id)`: crea una capa **"(copia)"** justo después, la hace activa, y clona **los mismos elementos** de la capa origen (equipos, entidades, anotaciones + las conexiones entre ellos, con IDs remapeados) en esa capa nueva **sin desplazar** (OFF=0). Se puede ocultar la capa original para editar la copia. `node --check` OK (solo recargar 2D).

### 2D — Exportar PDF por capas (implementado)
`exportPdfPages` ahora recorre las **capas** con contenido y visibles (en su orden): por cada capa muestra solo sus elementos (`setExportLayerVisible`), calcula su propia grilla de hojas (`pageGridDims` con el resto oculto) y **omite hojas en blanco** de esa capa (`layerHasContentInPage`). El PDF queda: capa1 (sus hojas) + capa2 (sus hojas)… con numeración global `n de total`. El cajetín (`drawTitleBlockPdf`) muestra **"Capa: <nombre>"** en el subtítulo cuando hay más de una capa. Al terminar restaura la visibilidad con `applyLayerVisibility`. Si solo hay una capa, se comporta como antes (sin etiqueta de capa). `node --check` OK (solo recargar 2D).

### 3D — Selector de capas (implementado)
El visor 3D ahora puede mostrar **una capa a la vez** o todas. `loader` pasa `layer` en nodos/entidades/enlaces/vlan/info y la lista `layers`. Cada objeto 3D se etiqueta con `userData.diagLayer` (nodos+etiqueta, GLB en `applyModels`, entidades, líneas+etiquetas de puerto, plataforma+anillos de `ports3d`, paneles VLAN/Info, líneas de anclaje). `main.js`: `showLayer(id)` recorre la escena y togglea `visible` por capa; un `<select id="iso-layer">` (en `iso.blade.php`) se puebla con las capas usadas (oculto si hay ≤1) y al cambiar filtra; se re-aplica tras cargar los GLB. El `picker` ignora objetos ocultos. La captura de imagen respeta el filtro (exporta la capa visible). `node --check` OK (`npm run build`).

### 3D — Arrastrar aros (solo en la vista) (implementado)
Se pueden **arrastrar los aros de anclaje** en el visor 3D para acomodar la vista (no se guarda; al recargar vuelve al reparto automático). `edges.js` guarda por conexión `line.userData.pA/pB` y registra un **descriptor** de ancla `{pos,line,end,label}` por extremo (en `entry.connAnchors`). `ports3d.js` crea un aro por descriptor (`ring.userData.anchor=desc`) y **devuelve la lista de aros**. Nuevo módulo `ringDrag.js`: en `pointerdown` sobre un aro visible desactiva `controls` y arrastra sobre un plano horizontal; actualiza la geometría de la `Line2` (extremo A/B) y reubica la etiqueta; `pointerup` reactiva `controls`. `main.js` cablea `createRingDrag`. `node --check` OK (`npm run build`).

### 2D — Ordenar Topología (layout en árbol) (implementado)
Inspirado en network-emulator.io. Botón **"Ordenar"** en la barra → modal `topo-modal` con **Vertical / Horizontal**. `applyTreeLayout(dir)`: arma adyacencia desde los enlaces, elige **raíz** por prioridad de tipo (`pickTreeRoot`: internet/isp/wan/firewall/router/core… con desempate por grado), hace **BFS** para el árbol de expansión (con raíces extra para desconectados), y coloca con el método hojas-en-carriles + padres centrados (profundidad = capa, cruz = carril). Vertical baja por capas, Horizontal avanza a la derecha. Limpia los quiebres para líneas limpias y hace `fitToContent`. El botón viejo de rejilla ahora es **"Cuadrícula"** (`autoLayout`, también acomoda entidades y limpia quiebres). `node --check` OK (solo recargar 2D).

## Ideas de network-emulator.io (evaluación + implementación por puntos)
Plan acordado (orden): 2) nº de puertos generados · puertos por tipo de dispositivo · 4) tooltips equipo/enlace · 3) popover de puertos al conectar · 1) panel con pestañas + usados/libres · 5) minimapa. Se omite lo de simulador (ARP/MAC, latencia, VLAN inheritance, estados).

### Punto 2 — Número de puertos generados (implementado)
En el inspector de Puertos, campo **"Número de puertos"** + botón **Generar** (`setPortCount`): crea `port1…portN` conservando los puertos existentes (id/label/posición) para no romper enlaces; si N < actual, recorta los últimos. Línea **"X usados · Y libres"** (`usedPortIds` cuenta los puertos referenciados por enlaces). `portsInspectorHtml` ahora recibe `o`. `node --check` OK (solo recargar 2D).

### Punto 2b — Solo aros usados + panel más ancho (implementado)
(1) Panel derecho de Propiedades ensanchado 210→**260px** (`PROPS_W` y el `style`). (2) En el lienzo ahora **solo se dibujan los aros de los puertos USADOS** (conectados): `updateUsedPortDots(o)` pone `visible` a cada dot según `usedPortIds`; `refreshUsedPorts()` recorre todos. Se llama en `drawEdge` (extremos), `removeEdge`, fin de `restoreCanvas`, `recreateWithPorts` (al generar puertos) y al salir de "mover puntos". Los puertos siguen en el dato (para el desplegable/futuro popover) aunque su aro no se muestre; en modo "mover puntos" se muestran todos. `node --check` OK (solo recargar 2D).

### Punto "puertos por tipo de dispositivo" (implementado)
Al agregar un equipo desde la paleta (clic o drag&drop), se le asignan **puertos por defecto según su tipo**. El blade expone `ICON_CAT` (clave de ícono → categoría, desde `$iconCatalog`). `defaultPortsFor(iconKey)` decide por clave específica y luego por categoría: switch→24 (`port1…24`), router→Gi0/0-3, firewall/vpn→wan0/lan0/lan1/dmz0, PC/laptop/clients→eth0+wifi0, AP/wireless→eth0+wlan0, servidor/storage→eth0/eth1, teléfono→sw0/pc0, internet/nube→wan0, cámara/impresora→eth0; otros → sin puertos. Se aplica en `addIconToCanvas` y `dropIcon`. Con "solo aros usados", los puertos existen en el dato (contador/desplegable) pero no llenan el lienzo hasta conectarse. Retrocompatible (solo afecta equipos nuevos). Además se quitaron de la barra los selectores de tipo de conexión y trazo (redundantes); nuevas conexiones default Intra-área + Recto. `node --check` OK (recargar 2D).

### Punto 4 — Tooltips al pasar el mouse (implementado)
`#hover-tip` (div flotante oscuro). En `mouse:over` sobre equipo/entidad muestra **nombre, tipo (de `ICON_CAT`+`CAT_LABEL`), IP, modelo (entidad) y puertos usados/libres**; sobre un enlace muestra **A ↔ B, puerto/puerto, tipo·velocidad·medio**. Sigue el cursor (`mouse:move`), se oculta en `mouse:out` y `mouse:down`. Helpers: `nodeName`, `typeLabel`, `buildHoverHtml`. `node --check` OK (solo recargar 2D).

### Punto 3 — Popover de puertos al conectar (implementado)
El modo **Conectar** ya no usa el modal: al clicar un equipo abre `#port-popover` (oscuro, grilla de botones de puerto). Flujo: 1er equipo → elegir puerto origen; **mismo equipo → toast "Loopback no permitido"** (`flashMsg` + `#mini-toast`); 2º equipo → puerto destino → `finishConnectQuick` crea la conexión (tipo/trazo por defecto; editable en Propiedades). Los **puertos usados salen deshabilitados** (`usedPortIds`); si el elemento no tiene puertos, botón "Sin puerto". El popover se cierra al elegir, clic en vacío, cambiar de herramienta, Escape o clic fuera. El modal viejo (`openConnectModal`/desplegables) se conserva para el modo **Cable 90°**. `node --check` OK (solo recargar 2D).

### 2D — Puertos distribuidos alrededor con muchos puertos (implementado)
Con muchos puertos (p. ej. 24) se amontonaban en el semicírculo de un lado. Ahora `buildPortDots`: el abanico crece con la cantidad (`span = min(2π·(n-1)/n, (n-1)·0.55)`) → pocos puertos = arco a un lado; muchos = casi círculo completo repartidos alrededor. Además radio efectivo `Reff` que crece con n (hasta 78) para que no se encimen. Respeta `ang`/`ox/oy` manuales. `node --check` OK (solo recargar 2D).

### 2D — Etiqueta de puerto en modo "Mover puntos" (implementado)
Al entrar a **Mover puntos**, cada handle morado muestra ahora un **pill con el nombre del puerto** (`makePortHandleLabel`) 15px arriba del punto, para identificarlo al reacomodar. Sigue al handle al arrastrar (`placeHandleLabel` en `handlePortDrag`) y al mover el elemento (`positionPortHandles`); se limpia con los handles. `node --check` OK (solo recargar 2D).

### Punto 1 — Inspector con pestañas Propiedades / Stats (implementado)
El inspector de equipo/entidad ahora tiene **pestañas**: **Propiedades** (Nombre, **Tipo** derivado de `typeLabel`, IP, gestor de puertos) y **Stats** (`inspStatsHtml`: Tipo, IP, nº Puertos, Usados, Libres, Conexiones + lista de **Interfaces** — cada puerto → equipo/puerto conectado o "libre", con punto verde si está en uso). `inspTabsWrap` envuelve; `_inspTab` recuerda la pestaña; durante "Mover puntos" se fuerza Propiedades para no perder el botón de salir. Helpers `portLabelById`. CSS `.insp-tabbar/.insp-tab/.stat-row/.iface`. `node --check` OK (solo recargar 2D).

### 2D — Fix aros visibles al editar/recrear (implementado)
Al editar nombre/IP (u otras acciones que recrean el elemento) aparecían TODOS los aros porque `buildPortDots` los crea visibles y no se re-aplicaba "solo usados". Ahora `updateUsedPortDots(group)` se llama al final de `createSwitchNode` y `createEntity` (cubre agregar/soltar/recrear/duplicar/restaurar) + en `applyNodeInspector`/`applyEntityInspector`. `node --check` OK (solo recargar 2D).

### Punto 5 — Minimapa (implementado)
`#minimap-box` (abajo-derecha del lienzo, dentro de `#canvas-wrap`) con `<canvas id="minimap" 200x150>` y toggle mostrar/ocultar (`toggleMinimap`). `drawMinimap` dibuja un esquema: enlaces (líneas grises), equipos (azul) / entidades (rojo) como rectángulos escalados al bounding box del contenido, y el **rectángulo de la vista actual** (indigo) según el viewport. Se refresca en `after:render` con throttle de `requestAnimationFrame` (`scheduleMinimap`). **Clic/arrastre** sobre el minimapa desplaza el lienzo para centrar ahí (`minimapPanTo`). Con esto se completan los puntos tomados de network-emulator.io (2, tipo de dispositivo, 4, 3, 1, 5). `node --check` OK (solo recargar 2D).

**Pendiente:** **Fase 7** (despliegue: `docs/DESPLIEGUE.md` + `deploy.sh`).

## Refactor modular (Vite) — Fase 0: andamiaje (implementado)

> Corresponde a la **Fase 0** de `docs/PLAN-SHAPES-MODULAR.md` (no confundir con la
> Fase 0 de Laravel de más abajo). Objetivo: montar la tubería modular Vite del
> editor 2D **sin cambiar el comportamiento**, y dejar la costura para migrar el
> monolito por partes en fases siguientes.

**Diagnóstico de orden (clave):** el editor 2D (`vectorial.blade.php`) es un
`<script>` **clásico** que corre síncrono al parsear (incluye su `init()`). Un
módulo Vite (`@vite`) es `type="module"` → **diferido** → corre **después** del
monolito. Implicación: los módulos **no** pueden proveer funciones que el monolito
use durante su ejecución síncrona / `init()`. Por eso la costura se crea **inline y
temprano**, y sólo se extraen piezas **puras** invocadas **post-carga**.

Cambios:
- `vite.config.js`: nueva entrada `resources/js/network-editor/main.js` (junto a
  `iso/main.js`).
- `resources/js/network-editor/` (nueva carpeta):
  - `main.js` — orquestador. Consume `window.NE`, expone `NE.ports.defaultPortsFor`
    (inyecta `iconCat` del boot), hace **auto-verificación de paridad** en consola
    contra la copia inline, y emite `module:ready`.
  - `ports.js` — `defaultPortsFor(iconKey, iconCat)` **extraído** (pieza pura, sin
    Fabric/DOM). Lógica idéntica a la inline.
  - `README.md` — documenta la costura y la regla "sin romper nada".
- `vectorial.blade.php` (6 ediciones aditivas, todas comentadas `Fase 0`):
  1. `@vite(['resources/js/network-editor/main.js'])` en el `<head>`.
  2. **Costura inline temprana** (`<script>` clásico tras los datos del servidor):
     crea `window.NE = { bus, state, boot }`. `bus` = mini event bus
     (`on/off/emit`); `boot` = datos `@json` (icons, iconCat, urls, savedJson);
     `state` = handles vivos que publica el monolito.
  3. Publica `NE.state.linkPresets` / `NE.state.textColors` (constantes compartidas,
     no se quitan del monolito).
  4. Tras crear el Fabric canvas: `NE.state.canvas = canvas` + emite `canvas:ready`.
  5. `defaultPortsFor`: se expone la copia inline (`window.__defaultPortsForInline`,
     para el chequeo de paridad) y se introduce `portsForType(key)` que **delega en
     el módulo con fallback** a la copia inline; los 2 call sites (`addIconToCanvas`,
     `dropIcon`) usan `portsForType`. Si el build no corrió, el editor sigue igual.
  6. Fin de `init()`: `NE.state.ready = true` + emite `editor:ready`.

**Validación:** `node --check` OK en `ports.js`, `main.js`, `vite.config.js`, el
seam y el **monolito completo** (extraído). Prueba funcional del módulo: puertos por
tipo correctos (switching→24, router→Gi0/0..3, etc.).

**Para verlo (el usuario, en XAMPP):**
```bash
npm run build      # compila la nueva entrada network-editor/main.js
# luego Ctrl+F5 en el editor
```
En consola debe aparecer `[NE] módulo network-editor cargado — canvas: true` y
`[NE] paridad defaultPortsFor: OK ✓`. El editor debe funcionar **idéntico**
(agregar equipos por clic y por drag&drop sigue asignando los puertos por tipo).

**Deuda de la fase (a limpiar en Fase A):** la copia inline de `defaultPortsFor`
sigue en el Blade como fallback; se elimina cuando el camino modular quede probado
en runtime. El bus vive inline (no en un módulo) a propósito: es la capa de interop
que debe existir antes que ambos mundos.

**Decisión tomada (2026-08-21) para la Fase A** — modelo de puntos de conexión:
**Autogenerados + snap.** El cuerpo del Shape dibuja N puertos DECORATIVOS; al
conectar se crea el ancla **bajo demanda** con **snap** a una rejilla de puntos
**autogenerada sobre la fila de puertos**; sólo se guardan/renderizan las anclas
**usadas** (coherente con `updateUsedPortDots` y con el stencil draw.io, PLAN §2b).
`allowFloating` queda como respaldo activable (clic libre en el borde). Descartados:
*predefinidos por plantilla* (rígido) y *flotante puro* (sin alineación).

## Refactor modular (Vite) — Fase A: motor de Shapes (implementado)

> Corresponde a la **Fase A** de `docs/PLAN-SHAPES-MODULAR.md`. Motor + persistencia
> de "devices" genéricos. Redimensionado = Fase B; paleta = Fase C; anclas de
> conexión bajo demanda = Fase D.

**`resources/js/network-editor/shapes.js` (módulo nuevo):**
- Biblioteca `TEMPLATES` con **`switch-24`** (cuerpo 300×74, acento teal `#14b8a6`,
  puertos azul `#38bdf8`) y **`switch-48`** (460×74, acento indigo `#6366f1`,
  puertos `#818cf8`). Ambos `aspect:'variable'`, `decor.portRows=2`, `allowFloating`.
- `createDevice(canvas, inst)` → `fabric.Group`: cuerpo redondeado + franja de
  acento + **look decorativo** de N puertos (rectangulitos en 2 filas, `evented:false`,
  no son anclas) + etiqueta (nombre/IP). Estampa `elementType='device'`, `connId`,
  `deviceW/H`, `deviceAnchors`, `layer`, `deviceData` (id/template/label/ip/
  connectionPoints/allowFloating). **Bloqueado el escalado** (`lockScalingX/Y`) hasta
  la Fase B (que re-implementa el resize con re-layout). Convención de grupo idéntica
  a `createSwitchNode` (hijos centrados en 0,0, grupo posicionado por `left/top`).
- `snapPoints(template)` — puntos sugeridos 0..1 sobre el centro de cada puerto
  (pieza pura, lista para el snap de la Fase D).
- `demo(templateId='switch-24')` — comando de consola temporal que inserta un device
  al centro y emite `device:added`.

**`main.js` / seam:** `main.js` importa shapes y expone `NE.shapes`
(`TEMPLATES/createDevice/snapPoints/demo`); al cargar resuelve **`NE.ready`**. El
seam del Blade crea `NE.ready` (promise) + `NE._resolveReady`.

**`vectorial.blade.php` (monolito):**
- `buildSaveJson`: nuevo array `devices: []` + rama `elementType==='device'` que
  serializa **inline** (`{...deviceData, left, top, w, h, anchors, layer}`) — sin
  llamar al módulo, así guardar nunca se rompe.
- `restoreCanvas`: bucle `devices` **antes** de los edges (registra en `nodeMap` para
  que una conexión pueda apuntar a un device); guardado si el módulo no cargó.
- `init()`: **espera `NE.ready`** (con `Promise.race` + timeout 1500 ms) antes de
  restaurar, porque `createDevice` vive en el módulo diferido. Si el build no corrió,
  el editor abre igual (sin devices). Publica `NE.state.activeLayerId`.
- Listener `device:added` → `pushHistory()` + `updateStats()`.

**Persistencia:** `canvas_json.devices[]` (nuevo). Diagramas sin `devices` cargan
idénticos. Sigue en v3.0 (ampliación aditiva).

**Validación estática:** `node --check` OK en `shapes.js`, `main.js`, `ports.js`,
seam y **monolito completo**. Prueba runtime (stub Fabric): 24/48 puertos dibujados,
metadatos correctos, capa desde `NE.state`, `snapPoints` con 48 puntos.

**Para validar (usuario, en XAMPP):**
```bash
npm run build   # compila la nueva entrada; luego Ctrl+F5 en el editor
```
En consola: `[NE] módulo network-editor cargado — canvas: true · shapes: switch-24, switch-48`.
Prueba: `NE.shapes.demo()` (24 puertos) o `NE.shapes.demo('switch-48')` → aparece el
switch genérico; muévelo, **Ctrl+S**, recarga → **persiste**. Un diagrama existente
(sin devices) debe abrir igual que antes.

**Deuda pendiente:** eliminar la copia inline de `defaultPortsFor` (fallback de
Fase 0) una vez validado el camino modular; la paleta para insertar devices sin
consola llega en la **Fase C**.

## Refactor modular (Vite) — Fase B: redimensionado (implementado)

> **Fase B** de `docs/PLAN-SHAPES-MODULAR.md`. Al escalar un device, cuerpo y
> puertos se **recomponen nítidos** al nuevo tamaño y se persiste `w,h`.

- **`shapes.js`:** extraído `buildDeviceChildren(tpl, w, h, inst)` (reusado por
  create y resize). `createDevice` ahora **habilita el escalado** (quitados
  `lockScalingX/Y`; `lockRotation:true` y se oculta el tirador `mtr`). Nuevo
  `resizeDevice(canvas, group, w, h)`: recrea el device al nuevo tamaño (puertos
  nítidos, escala 1) conservando `id/connId/deviceData/anclas/capa` y el **centro**
  en pantalla (`setPositionByOrigin`). Expuesto en `NE.shapes`.
- **`vectorial.blade.php`:** `canvas.uniformScaling = true` explícito → **esquinas
  mantienen proporción** (Shift = libre) y **los lados estiran un eje** (estirado
  libre). En `object:modified`, rama nueva para `elementType==='device'` con escala
  ≠ 1 → `resizeDeviceFromScale()` calcula `w=deviceW*scaleX`, `h=deviceH*scaleY`
  (mínimos 140×48), llama a `resizeDevice`, refresca enlaces/props y hace **un solo
  `pushHistory`**. El swap interno (remove+add) se silencia con
  `window.__neDeviceRebuild` (guard en `object:added/removed`). Respaldo sin módulo:
  hornea la escala a 1.
- **Persistencia:** `w,h` ya viajaban (Fase A); al recargar, `createDevice` dibuja al
  tamaño guardado. Round-trip validado.

**Validación estática:** `node --check` OK (módulos + monolito). Runtime (stub):
resize 300×74 → 450×111 mantiene 24 puertos nítidos, metadatos, capa y centro; queda
1 solo objeto en el lienzo.

**Para validar (usuario):** `npm run build` + Ctrl+F5 → inserta un switch
(`NE.shapes.demo()`), arrastra una **esquina** (mantiene proporción; con **Shift**
libre) o un **tirador lateral** (estira un eje) → los puertos se ven nítidos al nuevo
tamaño; **Ctrl+S** + recargar → conserva el tamaño. Deshacer/rehacer (Ctrl+Z/Y) debe
revertir el redimensionado en un paso.

## Refactor modular (Vite) — Fase C: paleta/biblioteca de Shapes (implementado)

> **Fase C** de `docs/PLAN-SHAPES-MODULAR.md`. Insertar Shapes desde la paleta (clic
> o arrastrar), como los íconos SVG, conservando todas las categorías existentes.

- **Paleta (`vectorial.blade.php`):** nueva categoría **fija** `data-slug="shapes"`
  (`data-pinned="1"`, se ancla arriba como "Anotaciones") con dos botones:
  **Switch 24** (teal) y **Switch 48** (indigo). Cada botón inserta por **clic**
  (`addShapeToCanvas`) y por **arrastre** (`dragShape` → `dropIcon`). El buscador y
  el acordeón funcionan solos (usa `data-label` y `.cat`). `initPalette` abre
  `shapes` por defecto.
- **Inserción:** `insertShape(templateId, x, y, byTopLeft)` llama a
  `NE.shapes.createDevice` (clic = centrado; drop = en la posición del cursor),
  pasando la **capa activa** para que el snapshot de historial sea correcto. Si el
  módulo no cargó, avisa con `flashMsg` y no rompe. `dropIcon` distingue el payload
  `shape:<id>` del de los íconos SVG.
- **Editar (nombre/IP):** **doble clic** en un device abre el mismo `#node-modal`
  (`openDeviceEditor`); "Aceptar" (`applyNodeEdit`, rama device) usa el nuevo
  **`NE.shapes.updateDevice`**, que recrea el device al **mismo tamaño y posición**
  con el nuevo nombre/IP. Drop desde la paleta también abre el editor (como los nodos).
- **`shapes.js`:** plantillas con `shortLabel` (nombre corto al insertar) +
  `updateDevice(canvas, group, patch)`. Expuesto en `NE.shapes`.

**Validación estática:** `node --check` OK (módulos + monolito). Runtime (stub):
`updateDevice` conserva tamaño (520×90), centro y plantilla, aplica nombre/IP; 1 solo
objeto en el lienzo.

**Para validar (usuario):** `npm run build` + Ctrl+F5 → en la paleta, categoría
**Shapes**: clic en "Switch 24"/"Switch 48" lo inserta al centro; **arrástralo** al
lienzo para soltarlo donde quieras (abre el modal nombre/IP). **Doble clic** en un
switch → renombrar/IP. Redimensiónalo (Fase B), muévelo, **Ctrl+S**, recarga →
persiste todo. El buscador de la paleta debe encontrar "switch". Ya **no hace falta la
consola**.

**Deuda pendiente:** eliminar la copia inline de `defaultPortsFor` (fallback Fase 0);
`NE.shapes.demo()` queda como utilidad de consola pero ya no es necesaria.

## Refactor modular (Vite) — Fase C.1: inspector de device (implementado)

> Añadido a raíz de la validación de Fase C: al seleccionar un Shape, el panel de
> **Propiedades** no mostraba nada editable (solo nodos/entidades lo tenían).

- **`updateProps`** ahora tiene rama `elementType==='device'` → `inspectorDeviceHtml(o)`:
  **Nombre**, **IP**, **Plantilla** (selector 24↔48), **Tamaño del nombre (px)** y
  **Tamaño de la IP (px)**. Cada campo aplica en `onchange` con `applyDeviceInspector()`
  (usa `NE.shapes.updateDevice`, guard `__neDeviceRebuild`, un solo `pushHistory`).
- **`shapes.js`:** `deviceData` guarda `labelSize` (def. 12) e `ipSize` (def. 9);
  `buildDeviceChildren` los usa (la IP se reubica según el tamaño del nombre).
  `updateDevice` extendido: `patch = { label, ip, labelSize, ipSize, template }`.
  Cambiar de plantilla reajusta el tamaño al de la nueva (cambia el nº de puertos);
  `resizeDevice`/`updateDevice` preservan los tamaños de fuente. Persisten en
  `canvas_json.devices[]` (spread de `deviceData`).

**Validación estática:** `node --check` OK. Runtime: cambiar tamaños (12/9→18/13) se
aplica y persiste; la IP queda debajo del nombre; cambiar 24→48 reconstruye con 48
puertos conservando los tamaños; 1 solo objeto en el lienzo.

**Para validar (usuario):** `npm run build` + Ctrl+F5 → selecciona un Shape → en
**Propiedades** edita Nombre/IP, sube el **tamaño del nombre y de la IP**, y prueba
cambiar la **plantilla** 24↔48. **Ctrl+S** + recargar → persiste. El doble clic
(nombre/IP) sigue funcionando.

## Refactor modular (Vite) — Fase D: conexión bajo demanda a Shapes (implementado)

> **Fase D** de `docs/PLAN-SHAPES-MODULAR.md` §2b — el corazón del enfoque draw.io.
> Conectar a un Shape crea el ancla **bajo demanda** con **snap**; sólo se muestran
> los aros de los puertos **usados**.

**Enfoque (reuso máximo):** el device recibe **puntos-puerto deterministas** = los
centros de sus puertos decorativos (rejilla de snap), como aros **ocultos**. Al ser
`_portPos`/`_portDots` idénticos a los de los nodos, **toda** la maquinaria de
conexión se reusa sin cambios: `portWorldPos`, `hitPort`, `usedPortIds`,
`updateUsedPortDots`, `drawEdge`, `edgeAnchors`, rutas, badges, mover, restore. Los
ids `p0..pN` son **estables** entre recreados (resize/plantilla/restore) → las
conexiones no se rompen. No hace falta persistir anclas aparte: los puertos usados se
derivan de los edges (como en los nodos).

- **`shapes.js`:** `buildDevicePortDots(tpl, w, h)` genera los aros ocultos alineados
  con los puertos; `createDevice` setea `group._portPos`/`_portDots`. `resizeDevice`/
  `updateDevice` los regeneran deterministas.
- **`vectorial.blade.php`:** `isConnectable` y `elementPorts` incluyen `device`
  (`elementPorts` → `_portPos`, así el modal del Cable también funciona). En la
  herramienta **Conectar**, clicar un Shape hace **snap al puerto más cercano**
  (`nearestDevicePort`, sin popover) → mismo flujo origen/destino que nodos.
  `refreshUsedPorts` y el tooltip (`mouse:over`, `buildHoverHtml`, `nodeName`)
  incluyen device. Tras recrear un device (resize/inspector/doble-clic) se llama
  `updateUsedPortDots(ng)` para re-mostrar los aros usados. Mover un device ya arrastra
  sus enlaces (`object:moving` usa `connId`).

**Persistencia:** los edges guardan `fromPort/toPort` (ids `p*`); al restaurar, el
device se crea antes que los edges (Fase A) y `drawEdge` resuelve por `portWorldPos`;
`refreshUsedPorts` al final muestra los aros usados. Sin cambios de formato.

**Validación estática:** `node --check` OK (módulos + monolito). Runtime: 24 aros
ocultos `p0..p23` (labels 1..24), estables tras resize, 48 tras cambiar plantilla; 1
objeto en el lienzo.

**Para validar (usuario):** `npm run build` + Ctrl+F5 →
1. Inserta 2 Shapes (o un Shape y un equipo SVG). Herramienta **Conectar** → clic en
   el Shape cerca de un puerto (hace **snap** al más cercano y aparece su aro) → clic
   en el 2º elemento → se crea el enlace. Sólo aparece el aro del puerto usado.
2. **Mueve/redimensiona** el Shape → el cable lo sigue y el aro se mantiene en su puerto.
3. **Ctrl+S** + recargar → la conexión persiste. El tooltip del Shape muestra
   nombre/tipo/IP/puertos usados·libres.

**Nota:** el modo **Cable 90°** también funciona con Shapes (vía `elementPorts`), pero
como los aros están ocultos el snap fino es más cómodo con la herramienta **Conectar**.

## Refactor modular (Vite) — Fase E: Shapes en el visor 3D (implementado)

> **Fase E** de `docs/PLAN-SHAPES-MODULAR.md` — el visor 3D (`resources/js/iso/*`)
> ahora lee `canvas_json.devices` (plato + aros) como ya hacía con nodes/entities.
> **Con esto el roadmap de Shapes (A–E) queda completo.**

- **`loader.js`:** parsea `data.devices[]` → `model.devices` (id, label, ip, template,
  left/top, layer, `kind:'device'`) y los incluye en el centrado (bbox) junto a
  nodos/entidades.
- **`devices3d.js` (nuevo):** dibuja cada Shape como **caja plana tipo switch**
  (ancho 4.2 el de 24 / 5.4 el de 48) con **franja de acento** en la cara superior
  (teal/indigo, como en 2D) + etiqueta (nombre/IP), y lo agrega al **`nodeMap`**. Al
  entrar al `nodeMap`, `edges.js` conecta sus cables y `ports3d.js` le dibuja el
  **plato + aros** en la base automáticamente (todo es genérico por id).
- **`main.js` (iso):** llama `createDevices3d` **antes** de `createEdges` (para que
  los cables a devices se dibujen) y suma devices a `fitCamera`. El filtro por capa y
  el picker ya funcionan (los meshes/labels llevan `diagLayer` y `nodeId`).
- **`popover.js`:** incluye devices en el mapa de nombres y muestra badge
  `SWITCH 24/48` al seleccionarlos.

**Validación estática:** `node --check` OK en `loader/main/popover/devices3d`. Runtime
del loader: `devices` parseados y centrados (nodo en x=-4, device en x=+4), edges a
device conservan `toPort`.

**Para validar (usuario):** `npm run build` (compila `iso/*`) + abrir un diagrama con
Shapes conectados → botón **"Ver en 3D"**. Deben verse los switches como cajas con su
franja de color, sus **cables** hacia los otros equipos, el **plato + aros** en la
base, y al **seleccionarlos** el popover con nombre/IP/conexiones. El **filtro de
capas** y la **captura de imagen** deben incluirlos.

## Limpieza de deuda de Fase 0 (hecha)

Eliminada la **copia inline de `defaultPortsFor`** del Blade (era el fallback puesto
en la Fase 0 mientras se validaba el camino modular). Ahora `portsForType(iconKey)`
usa **sólo** `NE.ports.defaultPortsFor` y devuelve `[]` si el módulo no cargó (nunca
rompe la creación del nodo). Retirado también `window.__defaultPortsForInline` y el
`selfCheck`/chequeo de paridad de `main.js`. `node --check` OK (monolito + módulos).
**Validar (usuario):** `npm run build` + Ctrl+F5 → agregar un switch/servidor/etc. por
clic o drag debe seguir asignando sus puertos por tipo igual que antes.

## Plantillas de Shapes ampliadas (implementado)

Se añadieron **5 plantillas** nuevas a `shapes.js` (además de `switch-24`/`switch-48`):
`router` (4 puertos, verde), `firewall` (6 puertos, rojo), `patch-panel` (24, neutro),
`access-point` (2, cian) y **`switch-stack`** (3 miembros × 12 = 36 puertos, morado).

- **Layout de miembros (stack):** se refactorizó el cálculo de posiciones a un único
  helper `portCenters(tpl, w, h)` (fuente de verdad para el dibujo **y** los puntos de
  conexión → siempre alineados). Soporta `decor.members` (bandas apiladas, cada una
  con su fila de puertos) además del layout normal `portRows × portCount`.
- **Paleta:** la categoría "Shapes" ahora tiene 7 botones (con íconos/colores por tipo);
  todos se insertan por clic/drag. El inspector "Plantilla" lista las 7 (permite
  convertir un device de una a otra; al cambiar se reajusta el tamaño).
- **3D:** `loader.js` pasa `w,h`; `devices3d.js` dimensiona la caja proporcional al
  ancho 2D, da altura extra al stack y colorea la franja de acento por plantilla.

**Validación estática:** `node --check` OK (módulos + monolito + iso). Runtime: las 7
plantillas generan el nº de puertos correcto y los aros coinciden con los puertos
(stack = 36 = 3×12).

**Para validar (usuario):** `npm run build` + Ctrl+F5 → paleta **Shapes**: inserta
Router, Firewall, Patch 24, AP y **Stack (3)**; conéctalos (snap), redimensiónalos,
edítalos en Propiedades (incl. cambiar plantilla) y míralos en **3D**. **Ctrl+S** +
recargar → persisten.

## GLB para Shapes en el visor 3D (implementado)

Los Shapes ya pueden mostrar **modelos GLB** (antes solo los nodos SVG). Convención de
nombre (con prefijo `shape-` para no chocar con los GLB de los íconos SVG):
`public/assets/models3d/shape-{plantilla}.glb` →
`shape-switch-24.glb`, `shape-switch-48.glb`, `shape-router.glb`, `shape-firewall.glb`,
`shape-patch-panel.glb`, `shape-access-point.glb`, `shape-switch-stack.glb`.

- **`devices3d.js`:** nuevo `applyDeviceModels(scene, map)` — por cada Shape intenta
  `loadNodeModel('shape-'+plantilla, target)` (reusa el cargador de `models.js` con
  caché/normalización); si existe, **reemplaza la caja** por el GLB (reubica la
  etiqueta, mantiene `nodeId` para el picker y el plato/aros); si no, se queda la caja.
  `target` proporcional al ancho del Shape.
- **`main.js` (iso):** ejecuta `applyModels` (nodos) y `applyDeviceModels` (Shapes) en
  paralelo y luego re-aplica el filtro de capa.
- **`public/assets/models3d/README.txt`:** documentada la convención `shape-*.glb`.

Soltar un `shape-*.glb` sólo requiere **recargar** la Vista 3D (no recompilar). Para el
código de esta mejora sí hace falta `npm run build` una vez. `node --check` OK.

## Mejoras estilo draw.io — backlog + F-UI1 (implementado)

Se recopiló un backlog de 23 mejoras inspiradas en draw.io (menús, paneles, barra de
estado, estilos, funciones) en **`docs/BACKLOG-EDITOR.md`** (agrupado, priorizado, con
estado/esfuerzo/dependencias y orden por bloques). **Regla acordada: la lógica nueva va
en módulos** `resources/js/network-editor/*`, no inline en el Blade (como el 3D).
Decisiones: multi-página se pospone (proyecto aparte); el panel derecho se **mantiene y
amplía** (sin pestañas).

**F-UI1 (marco) implementado:**
- **`resources/js/network-editor/ui.js` (nuevo):** `initEditorUI(NE)` — zoom (`zoomBy`,
  `zoomReset`, `updateZoomLabel` vía `after:render`) y `toggleFullscreen`; expone `NE.ui`.
  Llamado desde `main.js` en `boot()`.
- **`vectorial.blade.php`:** barra de título `#topbar` (volver + nombre + **Ver en 3D**
  en pestaña, ruta `admin.assembler.iso`); toolbar **sólo iconos + tooltip** con
  `overflow-x:auto` (responsive, ya no se corta); grupo de **zoom** −/%/+ y botón de
  **pantalla completa**. Todo el markup nuevo llama a `NE.ui.*` (sin lógica inline).

`node --check` OK (módulos + monolito). **Validado por el usuario** (incl. iconos de
toolbar más grandes, 18px).

**F-UI2 (barra de menús + command registry) implementado:**
- **`commands.js` (nuevo):** `createCommands(NE)` → `NE.commands` (registry): cada acción
  = comando con id/etiqueta/atajo/`enabled()`/`checked()`, envolviendo funciones globales
  del monolito y `NE.ui`. `NE.commands.register()` para bloques futuros.
- **`menubar.js` (nuevo):** `createMenuBar(NE)` construye la barra Archivo/Editar/Vista/
  Organizar/Ayuda en `#menubar` (submenú Exportar; items deshabilitados en gris; toggles
  con ✓). Estilos self-contained.
- **`main.js`:** llama `createCommands`+`createMenuBar` en `boot()`.
- **`vectorial.blade.php`:** contenedor `#menubar` (entre título y toolbar) + `indexUrl`/
  `iso3dUrl` en `NE.boot`. Sin lógica inline.
- Alcance del menú: **sólo opciones aplicables hoy** (decidido).

**Fix (validación F-UI2):** `selectAllObjects` (Ctrl+A / Editar→Seleccionar todo) y
`cloneObjects` (Duplicar / Duplicar capa) **no incluían los devices** → agregada la rama
`elementType==='device'` en ambos (los Shapes ya se seleccionan y se duplican, remapeando
sus conexiones).

`node --check` OK + prueba runtime del registry. **Validar (usuario):** `npm run build` +
Ctrl+F5 → barra de menús funcional (Guardar, Exportar▸, Deshacer/Rehacer, Duplicar/
Eliminar sólo con selección, zoom/grid/paneles/pantalla completa, orden, Ordenar/
Cuadrícula, Ayuda). Siguiente: **F-SEL** (arreglar selección + pan con clic derecho).

## Mejoras draw.io — F-SEL (implementado)

Módulo nuevo **`resources/js/network-editor/canvasnav.js`** (`initCanvasNav`, llamado en
`main.js`):
- **#18 Fallback de selección:** en `mouse:up`, si fue un **clic** (sin arrastre) en modo
  selección y Fabric no seleccionó nada pero el puntero cae dentro del área de un
  elemento, lo selecciona (hit-test topmost con `getBoundingRect` fresco + `setCoords`).
  Elimina el "hay que clicar varias veces"; no interfiere con el rubber-band.
- **#13 Pan con clic derecho:** arrastrar con el botón derecho desplaza el lienzo; si sólo
  se hace clic derecho (sin mover) se muestra el menú contextual normal. La supresión del
  menú tras un pan va en un listener `contextmenu` en `document` (captura), que corre
  antes que el handler del monolito. **Sin cambios en el Blade** (todo modular).

`node --check` OK. **Validar (usuario):** `npm run build` + Ctrl+F5 → clicar elementos
selecciona a la primera (incl. Shapes); arrastrar con clic derecho mueve el lienzo; clic
derecho sin mover abre el menú (en switch/entidad). Siguiente: **F-CTX** (menú contextual
completo + copiar/pegar + agrupar/desagrupar).

## Mejoras draw.io — F-CTX parte 1 (implementado)

Menú contextual completo + copiar/pegar + orden + bloqueo. Todo modular:
- **`clipboard.js` (nuevo):** copiar/cortar/pegar (`NE.commands` + atajos Ctrl+C/X/V,
  ignora edición de texto); pega vía `cloneObjects` con desplazamiento creciente.
- **`contextmenu.js` (nuevo):** menú contextual sobre el command registry, para todos
  los tipos y selección múltiple; usa `NE.pickAt` (hit-test de F-SEL) si Fabric falla.
  Items: Cortar/Copiar/Duplicar/Pegar · Bloquear/Desbloquear (label dinámico) · orden
  (frente/adelante/atrás/fondo) · Mover puntos (nodos/entidades) · Eliminar.
- **`commands.js`:** + `forward`/`backward` (orden fino), `lock` (bloqueo **de sesión**,
  no persiste aún), `movePorts`; expone `isLocked`. Menús Editar/Organizar ampliados.
- **`vectorial.blade.php`:** guard `if (window.NE && window.NE.ctxReady) return;` al
  inicio del handler `contextmenu` viejo → lo maneja el módulo. Sin más lógica inline.

`node --check` OK + prueba runtime (lock toggle, orden, copy→paste vía cloneObjects, cut).
**Validar (usuario):** `npm run build` + Ctrl+F5 → clic derecho en cualquier elemento
(incl. Shapes) muestra el menú; Copiar/Pegar (y Ctrl+C/V), Cortar, Duplicar, Bloquear
(controles desaparecen; el label pasa a Desbloquear), orden, y Eliminar. En Editar/
Organizar del menú superior aparecen las mismas acciones.

**F-CTX #20 Agrupar/Desagrupar (grupo "suave") — implementado:** módulo `groups.js`.
`groupId` compartido guardado en el data de cada elemento (nodeData/entityData/
deviceData) → persiste solo (spread), sin tocar el Blade. Seleccionar un miembro expande
la selección a todo el grupo (se mueven/borran juntos). Comandos `group`/`ungroup`
(Ctrl+G / Ctrl+Shift+G) en menú Organizar y contextual; `shapes.js` conserva `groupId`.
Limitación: anotaciones/texto agrupan sólo en sesión (sin data-object); edges no se
agrupan. `node --check` OK + prueba runtime (asigna/limpia groupId compartido).
**Con esto F-CTX queda completo.** Siguiente: **F-DER** (panel derecho ampliado).

### F-CTX #20 — fixes de grupo (2026-08-22)
Reportes al validar → corregidos:
- **Coords al guardar (crítico):** `buildSaveJson` leía coords RELATIVAS si había una
  selección múltiple activa → al recargar los agrupados saltaban a arriba-izquierda.
  Fix: des-selecciona (hornea absolutas) + restaura la selección; guard `__neNoExpand`.
- **Enlaces siguen al grupo (#1/#2):** `groups.js refreshGroupEdges` recalcula en vivo
  (`object:moving`/`modified`) los enlaces que tocan a los miembros (los de dentro los
  mueve Fabric; sólo se recalculan los de fuera → sin doble transform).
- **Reselección del grupo (#3):** la expansión se difiere un tick (setTimeout 0) para
  que Fabric no la deshaga dentro del evento `selection:created`.
- **Contorno de grupo (#4):** la selección de grupo se estiliza con borde punteado azul;
  mover/escalar/girar reruta los enlaces al soltar. (Escalar/rotar transforma los
  miembros como Fabric; puede distorsionar devices — mejora fina pendiente si se pide.)
`node --check` OK (monolito + groups.js).

## Próximo paso al retomar

**Roadmap de Shapes COMPLETO + deuda de Fase 0 limpia + biblioteca de plantillas
ampliada (7) + GLB para Shapes.** Opciones para continuar: **más plantillas** aún (L3 switch, módem,
balanceador, servidor rack…), **GLB propios** para los Shapes en 3D, o retomar el
roadmap general — **Fase 7** (despliegue: `docs/DESPLIEGUE.md` + `deploy.sh`).

Contexto previo (proyecto base): Fase 5 completa (5 + 5.1 … 5.6), Fase 6 (verificación)
y CRUD de Clientes hechos; pendiente **Fase 7** (despliegue).

## Plan por fases

- [x] **Fase 0** — Fundaciones y auditoría. *(cerrada y validada — build OK)*
- [x] **Fase 1** — Migraciones `clients` + `diagram_projects`, modelos, factory y seeder demo. *(validada)*
- [x] **Fase 2** — 6 rutas del assembler en `routes/admin.php`. *(validada)*
- [x] **Fase 3** — `DiagramAssemblerController`. *(validada)*
- [x] **Fase 4** — Vistas `index`/`create` + enlaces del sidebar (layout ya existía). *(validada)*
- [x] **Fase 4.1** — Cards del listado con botones uniformes (misma altura) + **crear diagrama desde un modal** (Alpine) en el propio index, sin ir a la vista `create`. La validación fallida reabre el modal con errores. *(validada)*
- [x] **Fase 4.2** — Listado de diagramas **filtrado y agrupado por cliente**: selector "Filtrar por cliente" (query `client_id`), orden por cliente y nombre (join a `clients`), tarjetas bajo un encabezado por cliente con conteo. El modal preselecciona el cliente filtrado. *(implementada)*
- [x] **Fase 5** — Editor vectorial `vectorial.blade.php` con Fabric.js **local**. *(validada)*
- [x] **Fase 5.1** — Paleta 3 columnas + buscador, skins (blanco/azul/negro), modal de conexión (puertos+color), modal de nodo (nombre+IP). *(validada)*
- [x] **Fase 5.2** — Enlaces siguen al nodo, editores VLAN/Info enriquecidos, toolbar tipo referencia (Layout/Ajustar/undo/redo/Eliminar/Exportar), drag & drop con modal. *(validada)*
- [x] **Fase 5.3** — Trazo ortogonal conmutable + sistema de capas (visibilidad, activa, mover selección). *(validada)*
- [x] **Fase 5.4** — Anclas al borde del equipo + vértices arrastrables (añadir/mover/quitar quiebres). *(validada)*
- [x] **Fase 5.5** — Grid conmutable (checkbox), fondo del canvas transparente, PNG realmente transparente. *(validada)*
- [x] **Fase 5.6** — Ventana de ayuda/atajos (botón ?, tecla ?, auto-primera-vez) y corrección del atajo obsoleto. *(implementada)*
- [x] **Fase 6** — Verificación: estática OK + **corrida manual del usuario sin errores** (consola/Laravel). Guía en `docs/06-verificacion.md`. Quedan ajustes menores de diseño/lógica por pulir antes de Fase 7. *(validada)*
- [x] **CRUD de Clientes** — migrado a **componente Livewire** `App\Livewire\Admin\ClientsManager` (vista `resources/views/livewire/admin/clients-manager.blade.php`): **búsqueda en vivo** (`wire:model.live.debounce`, `#[Url]` q=), paginación, crear/editar en modal Livewire, y **borrado con modal de confirmación propio** (ya no usa `confirm()` del navegador). La ruta `clients.index` solo renderiza `admin/clients/index.blade.php`, que embebe el componente; se eliminaron las rutas `clients.store/update/destroy` y el `ClientController` quedó solo con `index()`. Sidebar reordenado: **Clientes arriba, Diagramas abajo**. *(implementada; validar Livewire en runtime)*
- [x] **Fase 7** — Despliegue: adaptado del proyecto hermano (inventario-it) al servidor común. `deploy.sh` (raíz, idempotente, espejo del remoto) + carpeta `deploy/` (`apache-crea-diagramas.conf` + `-ssl.conf`, `make-selfsigned-cert.sh`, `backup.sh`, `crontab.example`, `env.production.example`) + `docs/DESPLIEGUE.md` y `docs/FLUJO-TRABAJO.md`. Destino `/var/www/html/crea-diagramas`, dominio `editor-diagramas.netjernetworks.net`, HTTPS autofirmado, usuario `deploy`, BD `crea_diagramas`/`crea_user`, seed = `RoleSeeder` + `app:create-super-admin` (ClientSeeder opcional). Pendiente del usuario: marcar el bit +x en git (`git add` + `git update-index --chmod=+x deploy.sh deploy/*.sh`) y decidir si cierra el registro público. *(scripts validados con `bash -n`)*

## Visor 3D — de PoC a "real": V1 pase de calidad visual (implementado)

> Retomado el visor 3D para elevarlo de PoC. Roadmap completo en `docs/PLAN-3D-VISOR.md`.
> **Decisión:** el 3D **sigue siendo solo lectura** (visor, no editor). Se abordan por
> partes: **V1 calidad visual** (hecho) → V2 mallas genéricas por tipo → V3 UX de cámara
> + leyenda/hover. Los GLB de Blender siguen como override opcional.

**V1 — calidad visual (`scene.js` + cuerpos):**
- `scene.js`: **tone mapping ACES** (`toneMappingExposure 1.05`) + `outputColorSpace` sRGB;
  **environment map** vía `RoomEnvironment` + `PMREMGenerator` (`scene.environment`,
  `environmentIntensity 0.35`) → el PBR gana reflejos sutiles sin HDRI externo; **sombras**
  `PCFSoftShadowMap`; luz **direccional que proyecta sombra** (frustum ±160, mapSize 2048,
  radius 6, bias −0.0005) + `HemisphereLight` de rebote + ambiente bajo; **piso sólido**
  (`COLORS.ground` #e2e8f0, `receiveShadow`) con la **rejilla** encima al 35% de opacidad.
- `castShadow=true` en cubos de nodo (`nodes.js`), cajas de entidad (`entities.js`), cajas
  de device/Shape (`devices3d.js`) y en los **GLB** (traverse en `applyModels`/`applyDeviceModels`).
- `config.js`: nuevo `COLORS.ground`.

**Validación estática:** `node --check` OK en los 5 módulos. three **0.169.0** confirma
`RoomEnvironment()` (sin args) y `scene.environmentIntensity`.

**Para validar (usuario):** `npm run build` + abrir **Ver en 3D**. Debe verse: sombras de
contacto bajo cada equipo, piso sólido con rejilla tenue, y un acabado menos "plano"
(reflejo sutil en los materiales). Nada de la lógica (picker, capas, captura, flujo) cambia.

**Siguiente:** V2 — mallas genéricas por tipo (switch con tira de puertos+LEDs, router,
server, AP) para que se vea "real" sin depender de GLB. Ver `docs/PLAN-3D-VISOR.md`.

## Visor 3D — V2: mallas genéricas por tipo (implementado)

> El visor deja de mostrar cubos/cajas: cada equipo se dibuja con una **malla
> procedural que se "lee"** como su tipo, SIN depender de GLB (que siguen como override).

- **`meshes.js` (nuevo):** builders procedurales (base en y=0, `castShadow` interno):
  - `classifyKind(iconKey)` → switch/router/firewall/server/ap/endpoint/box (heurística por
    substring; `access_switch` cae en switch, no en ap).
  - `buildNodeMesh(iconKey)`: **switch** = chasis plano + **tira de puertos** (CanvasTexture
    con rejilla + mini-LEDs) + franja de acento; **router** = caja + 2 antenas + panel;
    **firewall** = bloque rojo; **server** = torre con ranuras de rack + LEDs; **ap** = disco
    + domo + LED; **endpoint** = caja chica; **box** = caja redondeada (fallback).
  - `buildDeviceMesh(template,w2d,accent)`: chasis tipo switch con la tira de puertos según
    la plantilla (`DEVICE_PORTS`: 24/48/stack 3×12/patch/router/firewall/AP); el **stack**
    se dibuja como 3 bandas apiladas.
  - `buildEntityMesh(headerColor)`: tarjeta redondeada clara con **banda de color** de cabecera.
  - `RoundedBoxGeometry` (addons) para cantos suaves; materiales PBR (coherentes con V1).
- **Conexión:** `nodes.js`, `devices3d.js` y `entities.js` ahora piden la malla a `meshes.js`
  (el objeto en el `nodeMap` es un **Group**; la etiqueta se coloca según `group.userData.h`).
- **Compatibilidad:** el **picker** sube por `parent` hasta el Group (sigue seleccionando);
  el **plato + aros** (`ports3d`) y los **cables** (`edges`) usan x/z del nodo → sin cambios.
  Los **GLB** (`applyModels`/`applyDeviceModels`) siguen reemplazando el Group si existen.

**Validación estática:** `node --check` OK en `meshes/nodes/devices3d/entities/scene`.
`RoundedBoxGeometry`, `CanvasTexture` y el alias `three/addons/*` disponibles (three 0.169).

**Para validar (usuario):** `npm run build` + abrir **Ver en 3D**. Los switches/Shapes deben
verse como chasis con **tira de puertos y LEDs**; routers con antenas; servidores como
torre; APs como disco con domo; y las entidades como tarjeta con banda de color. El
picker/popover, capas, captura y flujo deben seguir igual. **Siguiente:** V3 (UX de cámara
+ leyenda/hover). Ver `docs/PLAN-3D-VISOR.md`.

## Visor 3D — V3: UX de cámara + leyenda + hover en cables (implementado)

- **`viewtools.js` (nuevo):** `createViewTools({camera,controls,sceneBox})` con transición
  suave (easeInOut) interpolando posición/target/zoom en el loop (`update(dt)`):
  - **Presets** `setView('iso'|'top'|'front')` (dirección fija el ángulo, zoom el tamaño;
    ortográfica). **`fit()`** encuadra todo el diagrama. **`focusOn(pos)`** acerca a un equipo.
- **`main.js`:** `getSceneBox()` (bbox de `nodeMap` en x/z); crea `viewTools`; **doble clic**
  sobre un equipo → `focusOn` (raycast + subir por `parent`); llama `viewTools.update(dt)` en
  `animate`; botones **Iso/Top/Frente/Ajustar**. (El viejo `btn-iso` de recentrar ahora usa presets.)
- **`legend.js` (nuevo):** `createLegend(container,model)` — overlay abajo-izq con chips de
  color por preset de enlace **presente** en el diagrama (+ "Personalizado" si hay color
  custom); plegable al clic en el título. Usa `LINK_COLORS`.
- **`edgeHover.js` (nuevo):** `createEdgeHover(...)` — al pasar el mouse por un cable lo
  **engrosa** y muestra tooltip con **extremos** (nombres) + **velocidad/medio**; raycast
  acotado a `requestAnimationFrame`. `edges.js` ahora expone `group.userData.edgesData`
  (array filtrado, índice = `edgeIndex`) para resolver el enlace bajo el cursor.
- **`iso.blade.php`:** botones Top/Frente/Ajustar en la barra; estilos `.iso-legend` y
  `.iso-edge-tip`; el badge ahora dice "Doble clic: enfocar · hover: cable".

**Validación estática:** `node --check` OK en `viewtools/legend/edgeHover/edges/main`.

**Para validar (usuario):** `npm run build` + abrir **Ver en 3D**. Probar: botones
**Iso/Top/Frente/Ajustar** (transición suave), **doble clic** en un equipo para enfocarlo,
**leyenda** de colores abajo-izq (plegable), y **hover** sobre un cable (se engrosa + tooltip
con extremos y velocidad/medio). Picker/popover, capas, captura y flujo siguen igual.
**Siguiente:** V4 — legibilidad de etiquetas (declutter) + estado vacío + (opcional) honrar
quiebres del 2D. Ver `docs/PLAN-3D-VISOR.md`.

## Visor 3D — V4: pulido (por fases). V4.1 declutter de etiquetas (implementado)

> V4 en fases: **V4.1 declutter** (hecho) → V4.2 estado vacío → V4.3 (opcional) honrar
> quiebres del 2D en los cables. Ver `docs/PLAN-3D-VISOR.md`.

**V4.1 — declutter de etiquetas (`declutter.js` nuevo):**
- `createDeclutter({camera,container})`: umbrales **relativos al zoom inicial** (`base` =
  zoom de encuadre): puertos (`.iso-port`) aparecen al acercar ~1.7×; nombres (`.iso-label`)
  se atenúan (0.4) bajo `base*0.8` y se ocultan bajo `base*0.55`. Así en la vista general se
  ven los nombres pero NO los eth/xx (lo que más saturaba), y al acercarte aparecen.
- `apply()` corre en el loop **sólo cuando cambia el zoom** (epsilon 0.02); `apply(true)`
  inicial. Toggle **Etiquetas** (`btn-labels`) fuerza mostrar todo (`setEnabled(false)`).
- `main.js`: crea el declutter tras `fitCamera` (para capturar el `base`), lo llama en
  `animate` y cablea el botón. `iso.blade.php`: botón **Etiquetas** en la barra.

**Validación estática:** `node --check` OK (`declutter/main`). **Para validar (usuario):**
`npm run build` + **Ver en 3D**: en la vista general no deben verse los labels de puerto
(sí los nombres); al hacer zoom-in aparecen; el botón **Etiquetas** las fuerza todas.
Siguiente: **V4.2** estado vacío.

## Visor 3D — V4.2: estado vacío (implementado)

- **`empty.js` (nuevo):** `showEmptyState(container, reason)` — overlay centrado con ícono +
  mensaje. Dos motivos: `'legacy'` (canvas_json sin `version:'3.0'` → "ábrelo y re-guárdalo")
  y `'empty'` (v3.0 pero sin nodos/entidades/devices → "agrega equipos"). `pointer-events:none`
  para no bloquear el lienzo.
- **`main.js`:** tras `loadModel`, si `nodes+entities+devices === 0` muestra el overlay con el
  motivo según `window.DIAGRAM.version`.
- **`iso.blade.php`:** estilos `.iso-empty`.

**Validación estática:** `node --check` OK (`empty/main`). **Para validar (usuario):** abrir
en 3D un diagrama vacío (o recién creado sin guardar) debe mostrar el mensaje en vez de una
pantalla en blanco; un diagrama con elementos se ve normal. Siguiente: **V4.3 (opcional)**
honrar quiebres del 2D en los cables.

**V4.2 (ajuste):** en estado vacío se **deshabilitan los controles** (`controls.enabled=false`)
para no poder arrastrar/zoom el lienzo vacío. (Requiere `npm run build`.)

## Visor 3D — V4.3 (honrar quiebres/routing del 2D): V4.3a + V4.3b (implementado)

- **V4.3a — datos (`loader.js`):** cada `edge` ahora lleva `routing` y `bends` transformados a
  coords 3D `{x:(bx-cx)*SCALE, z:(by-cz)*SCALE}` (mismo centrado que los nodos; puntos inválidos filtrados).
- **V4.3b — trazado (`edges.js`):**
  - El rumbo de cada ancla apunta al **quiebre adyacente** (1er bend para `from`, último para `to`).
  - Ruta como polilínea: `straight` → `[aFrom,...bends,aTo]`; `orthogonal` con bends →
    `orthogonalize3(...)`; `orthogonal` sin bends → `autoZ3(aFrom,aTo)` (codo L/Z). Helpers
    `autoZ3`/`orthogonalize3` portados del 2D (plano x/z, y=BASE_Y).
  - `makeConnector(pts,color,res)` acepta **array de puntos** (Line2 admite polilíneas);
    `computeLineDistances` → el flujo (guiones) sigue. Etiquetas de puerto junto al segmento
    inicial/final. Se guarda `line.userData.pts` (para V4.3c).

**Validación estática:** `node --check` OK (`loader/edges`).

**Para validar (usuario):** `npm run build` + **Ver en 3D** un diagrama con enlaces **rectos,
con quiebres manuales y ortogonales** → deben verse con la misma forma que en 2D.
⚠️ **Nota:** arrastrar un aro de una línea CON quiebres aún la **aplana** (se corrige en
**V4.3c**, ringDrag). El resto del arrastre funciona igual.

## Visor 3D — V4.3c + V4.3d: arrastre respeta quiebres + validación (implementado)

- **V4.3c (`ringDrag.js`):** `updateAnchor` reconstruye la línea desde `line.userData.pts`
  moviendo sólo el **primer/último** punto (los quiebres intermedios se conservan; ya no se
  aplana). La etiqueta del extremo se orienta hacia el punto **adyacente** de la polilínea.
- **V4.3d:** validación estática `node --check` OK en `loader/edges/ringDrag`.

**Con esto V4.3 (honrar quiebres/routing del 2D en los cables) queda COMPLETO** — y con ello
el roadmap del visor 3D **V1→V4**. **Para validar (usuario):** `npm run build` + **Ver en 3D**:
los cables con quiebres/ortogonales se ven como en 2D, y al **arrastrar un aro** de una línea
con quiebres ahora se mueve sólo el extremo (mantiene la forma). Ver `docs/PLAN-3D-VISOR.md`.

## Onboarding/UI post-piloto — decisiones + W1 Welcome (implementado)

> Tras el despliegue, bloque visual pedido por el usuario. Decisiones: **registro abierto**,
> **correo (SMTP + bienvenida/reset/compartir) DESPUÉS** (otro bloque), **animación inline
> SVG/CSS**, **estilo profesional NETJER** + idea: login/register con vista dividida y **frase
> motivadora rotativa** (≈20, una por visita) en el panel izquierdo. Fases: W1 Welcome →
> W2 Login/Register → W3 Dashboard. (Pendientes de otro bloque: W4 correo, W5 campos de
> cliente para el cajetín.)

**W1 — Welcome pública (implementado):**
- `routes/web.php`: `/` → `view('welcome')` para invitados; autenticados → `/admin` (antes
  redirigía directo). Named route `welcome`.
- `resources/views/welcome.blade.php`: landing profesional (gradiente azul/indigo NETJER),
  barra con Entrar/Registrarse, hero con CTA + animación, y 3 cards (Objetivo / Editor 2D /
  Visor 3D) con acentos indigo/azul/teal. Botón Registrarse condicionado a `Route::has('register')`.
- `resources/views/components/diagram-animation.blade.php` (nuevo, reutilizable): animación
  inline SVG+CSS: nodos aparecen (pop), cables se dibujan y luego fluyen guiones; respeta
  `prefers-reduced-motion`. Se reutilizará en el Dashboard (W3).

**Requiere `npm run build`** (clases Tailwind nuevas) + recargar. La animación funciona sin build.
**Para validar (usuario):** abrir `/` sin sesión → Welcome; con sesión → va a `/admin`.
Siguiente: **W2** (login/register).

## W2 — Rediseño Login + Register (split + frases rotativas) (implementado)

- **`config/phrases.php` (nuevo):** 20 frases motivadoras (10 filósofos clásicos + 10
  redes/trabajo/equipo) con autor. Se elige **una al azar por visita** con `Arr::random`.
- **`resources/views/components/auth-split.blade.php` (nuevo):** layout de acceso en vista
  dividida. Panel izquierdo (oculto en móvil, gradiente NETJER): (a) logo + "NETJER Networks"
  arriba; (b) "Editor de Diagramas" + tagline; (c) frase + autor; (d) © año NETJER. Panel
  derecho: heading/sub + `{{ $slot }}` (form) + enlace alterno. Marca compacta en móvil.
  Props: heading, sub, altText, altLabel, altHref.
- **`auth/login.blade.php` y `auth/register.blade.php`:** reescritos con `<x-auth-split>` e
  inputs Tailwind (correo, contraseña, recordarme, ¿olvidaste?; registro: nombre/correo/
  contraseña/confirmar/terms). Textos en español, botón azul NETJER. Registro **abierto**.

Nota: `forgot-password`/`reset-password`/etc. siguen con el estilo Jetstream anterior (no
funcionales sin correo, que es W4). **Requiere `npm run build`** + recargar.
**Para validar:** abrir `/login` y `/register` → vista dividida, frase distinta al recargar.
Siguiente: **W3** (dashboard con datos + animación).

## W2 (extensión) — resto de vistas de acceso al nuevo diseño (implementado)

Adaptadas a `<x-auth-split>` (mismo split + frase): `forgot-password`, `reset-password`,
`confirm-password`, `verify-email`, `two-factor-challenge`. Todas en español, inputs y botón
azul NETJER. `auth-split` ahora incluye `[x-cloak]{display:none}` (lo usa el 2FA con Alpine).
Ya no queda ninguna pantalla de acceso con el estilo Jetstream anterior. `npm run build` + recargar.

## Animación 2D→3D (faux-3D) en el componente reutilizable (implementado)

`resources/views/components/diagram-animation.blade.php` ahora tiene 2 fases: (1) construye
el diagrama 2D (pop de nodos + trazo de cables + flujo); (2) cross-fade (~5s) a una
representación **isométrica faux-3D** (cajas con top/derecha/izquierda sombreadas sobre un
piso-diamante + enlaces con flujo) que queda **flotando**. Todo SVG+CSS (offline, sin WebGL);
`prefers-reduced-motion` → muestra la iso estática. Se reusa en Welcome (W1) y Dashboard (W3).
Es inline (no Tailwind) → se ve con solo recargar.

## Animación: badges de fase + bucle (implementado)

`diagram-animation.blade.php`: badges "Editor 2D" / "Vista 3D" que cambian con la fase; el
ciclo **se reinicia en bucle** (~11s) vía script que quita/pone la clase `.da-run` (que
gatea todas las animaciones; presente por defecto para funcionar sin JS en la 1ª pasada).
Respeta `prefers-reduced-motion` (iso estática, sin bucle). Inline → sin build.

## W3 — Dashboard con datos (implementado)

- **`routes/admin.php`:** la ruta `admin.dashboard` ahora pasa datos: `$stats` (Client::count,
  DiagramProject::count) y `$latest` (6 últimos diagramas con `client`).
- **`resources/views/admin/dashboard.blade.php`:** reemplazado el placeholder por: hero
  (saludo + accesos rápidos "Ir a Diagramas" / "Clientes") con la **animación** al lado;
  tarjetas de métrica (Clientes / Diagramas, enlazadas); y lista de **últimos diagramas**
  (cliente + "actualizado hace…" + botones **Editar 2D** / **Ver 3D**), con estado vacío.
- Rutas usadas: `admin.assembler.index`, `admin.clients.index`, `admin.assembler.vectorial`,
  `admin.assembler.iso`.

**Con esto el bloque visual (W1–W3) queda completo.** Pendientes de otro bloque: **W4**
(Administración → correo SMTP + bienvenida/reset/compartir) y **W5** (campos de cliente para
el cajetín). **Requiere `npm run build`** (clases Tailwind) + recargar.

## W3 (ajuste) — frase motivadora en el hero del dashboard (implementado)

`admin/dashboard.blade.php`: la card de saludo muestra al centro una frase de
`config/phrases.motivational` (aleatoria al entrar) y **rota cada 2 min** (script con fade).
Reusa el mismo catálogo que login/register. Requiere `npm run build`.

## W4.1 — Configuración de correo (SMTP) + prueba + reset funcional (implementado)

- **Migración `mail_settings`** (fila única): enabled, host, port, encryption, username,
  password (text, cifrada), from_address, from_name, notify_register, notify_share.
- **`app/Models/MailSetting.php`:** casts (password `encrypted`, booleans, port int); `current()`
  (firstOrCreate).
- **`app/Support/MailConfig.php`:** `apply()` inyecta en runtime `config(['mail...'])` desde BD
  si `enabled`; try/catch + `Schema::hasTable` para no romper antes de migrar. Llamado en
  **`AppServiceProvider::boot()`**.
- **`Admin\MailSettingController`** (edit/update/test) + rutas `admin.settings.mail.*`
  (middleware `can:roles.gestionar`; super-admin pasa por Gate::before). `update` conserva la
  contraseña si el campo va vacío; `test` envía `Mail::raw`.
- **Vista `admin/settings/mail.blade.php`:** form estilo referencia (servidor/puerto/cifrado/
  usuario/contraseña de app/remitente + toggles bienvenida y compartir) + "Enviar prueba".
- **Sidebar:** enlace "Configuración de correo" bajo Administración (si `roles.gestionar`).
- **Reset de contraseña:** ya funciona en cuanto se guarde el SMTP (Fortify usa el mailer que
  `MailConfig::apply()` deja configurado). La pantalla de olvido/restablecer ya es del nuevo diseño (W2).

**Para validar (usuario):** `php artisan migrate` + `npm run build` → Administración →
**Configuración de correo**: llena SMTP (Office 365: smtp.office365.com:587 TLS, cuenta +
contraseña de aplicación), **Guardar**, **Probar**. Luego prueba "¿Olvidaste tu contraseña?".
Siguiente: **W4.2** (bienvenida) y **W4.3** (aviso al compartir).

## W4.2 + W4.3 + correos ejecutivos (implementado)

- **Plantilla ejecutiva** `resources/views/components/mail-shell.blade.php`: HTML con estilos
  inline (compatible con clientes de correo), encabezado con marca (azul #1e3a8a "Editor de
  Diagramas · NETJER Networks"), cuerpo, **botón CTA** azul + liga en texto, y pie con año y
  "mensaje automático". Props: heading, url, urlLabel, preheader.
- **Mailables** (`app/Mail/`): `WelcomeMail` (name, loginUrl), `DiagramSharedMail` (sharedBy,
  diagramName, permission, openUrl), `ResetPasswordMail` (url). Vistas en `resources/views/emails/`
  (welcome, diagram-shared, reset-password) — explican de qué trata, el motivo y la liga.
- **`app/Support/Notifier.php`:** `welcome($user)` y `diagramShared($project,$userId,$permission)`;
  respetan `enabled` + `notify_register`/`notify_share`; todo en try/catch (un fallo de correo
  NO rompe registro ni compartir).
- **Enganches:** `AppServiceProvider::boot` escucha `Registered` → `Notifier::welcome` (W4.2);
  `Livewire/Admin/DiagramShare::add()` → `Notifier::diagramShared` tras compartir (W4.3);
  `User::sendPasswordResetNotification` ahora usa `ResetPasswordMail` (reset ejecutivo).

**Con esto W4 (correo) queda completo.** Sin migraciones nuevas ni build (correos = HTML inline).
En el servidor basta el `./deploy.sh` (pull + caches). **Para validar (usuario):** registrar un
usuario nuevo (llega bienvenida), compartir un diagrama (llega aviso), y "¿olvidaste tu
contraseña?" (llega el correo ejecutivo). Los toggles de Administración → Correo controlan
bienvenida/compartir. Pendiente opcional: **W5** (campos de cliente para el cajetín).

## W5 — Datos del cliente para el cajetín (implementado)

- **W5.1 — campos:** migración `add_cajetin_fields_to_clients` (contact, phone, email, address)
  + `Client::$fillable` + `ClientsManager` (props/rules/messages/edit/save/reset) + inputs en
  `clients-manager.blade.php` (sección "Datos para el cajetín (al exportar)": Contacto,
  Teléfono, Correo, Dirección; correo validado).
- **W5.2 — uso en el cajetín:** `vectorial.blade.php` expone `CLIENT_CONTACT/PHONE/EMAIL/ADDRESS`
  y arma `CLIENT_LINE` (los que existan, separados por " · "). Los dibujos del cajetín
  (`drawTitleBlockCanvas` para imagen y `drawTitleBlockPdf` para PDF) usan `CLIENT_LINE` como
  **contenido de la banda de subtítulo cuando el usuario no puso subtítulo propio**
  (prioridad: subtítulo manual → CLIENT_LINE → nombre del cliente). Sin cambiar la geometría
  del cajetín (bajo riesgo). `node --check` OK del JS del editor.

**Requiere `php artisan migrate` + `npm run build`.** **Para validar:** en Clientes edita/crea
un cliente y llena Contacto/Teléfono/Correo/Dirección; abre un diagrama de ese cliente, deja el
subtítulo del cajetín vacío y exporta (imagen/PDF): debe verse la línea con los datos del cliente.
Nota: la ubicación es la banda de subtítulo (elección segura); si prefieres una celda dedicada
o filas extra en la tabla del cajetín, se puede ajustar. Con esto W1–W5 del bloque post-piloto
quedan completos.

## Ajustes UI post-piloto (implementado)

1. **Configuración con pestañas (Empresa + Correo).** El sidebar ahora tiene **Administración
   → Configuración** (antes "Configuración de correo"). Nueva página `admin.settings.index`
   (`SettingsController`) con sub-navegación **Empresa** (nombre + logo → tabla `company_settings`
   + `CompanySetting`) y **Correo (SMTP)** (reusa el form de correo). Rutas: `settings.index`,
   `settings.company` (PUT), + `settings.mail.update/test` existentes; se quitó `settings.mail.edit`.
   (Alpine para las pestañas; `x-cloak` ya está en app.css.)
2. **Barra superior transparente/encimada:** `navigation.blade.php` pasa de `bg-neutral-primary-soft`
   (token que quedaba transparente) a **`bg-white border-slate-200 shadow-sm`**; ya no se transparenta
   sobre el sidebar. También el título dice **"Editor de Diagramas"** (antes "Ensamblador de Diagramas").
3. **Sidebar reorganizado:** **Gestión → Clientes** y **Diagramas de red → Diagramas** (antes ambos
   bajo "Diagramas de red").

**Requiere `php artisan migrate`** (company_settings + los campos de cliente de W5) **+ `npm run build`**.
Nota: el nombre/logo de empresa se guardan; aún no se inyectan en cajetín/correos (queda como
mejora futura si se desea).
