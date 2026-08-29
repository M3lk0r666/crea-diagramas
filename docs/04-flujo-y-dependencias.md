# 04 — Flujo completo de usuario y dependencias

> Módulo autónomo. Sin dependencias de switches, batches ni archivos externos.

---

## 1. Flujo completo del usuario

### Paso 1 — Registrar un cliente

El cliente se crea desde el módulo de gestión de clientes (fuera de este módulo).  
Resultado: un registro en la tabla `clients` con `name` y `description`.

### Paso 2 — Crear un diagrama

```
GET /admin/assembler
    └─ Index: listado de diagramas existentes
            ↓ "Nuevo diagrama"
        GET /admin/assembler/create
            └─ Formulario:
               ├─ Cliente:      [Hotel Sevilla ▾]          (required, select)
               └─ Área / Sitio: "Lobby Planta Baja"        (required, text)
                    ↓ submit
                POST /admin/assembler
                    └─ Crea DiagramProject(client_id, name, type='vectorial')
                       redirect → GET /admin/assembler/{id}/vectorial
```

### Paso 3 — Trabajar en el editor

```
GET /admin/assembler/{id}/vectorial
    └─ Carga vectorial.blade.php
            │
            ├─ SAVED_JSON = @json($project->canvas_json)
            │   ├─ Si null (diagrama nuevo) → canvas vacío
            │   └─ Si {version:'3.0',...} → restoreCanvas(SAVED_JSON)
            │         recrea nodos, edges, tablas VLAN, info boxes, labels
            │
            └─ Usuario trabaja:
                │
                ├─ AGREGAR ELEMENTOS:
                │   ├─ Click ícono en paleta → addIconToCanvas(key)
                │   │       Crea fabric.Group (SVG + Rect + IText editable)
                │   │       Label inicial: "Nuevo elemento"
                │   │       Doble-click en label → editar nombre inline
                │   ├─ Click "Tabla VLAN" → createVlanTable(x, y, defaultData)
                │   └─ Click "Info Box" → createInfoBox(x, y, '')
                │
                ├─ CONECTAR ELEMENTOS:
                │   ├─ Herramienta C (Conectar) → click nodo A → click nodo B
                │   ├─ Seleccionar preset de conexión (7 opciones)
                │   │       Intra-área / Inter-área / WAN / LAN / Trunk / OSPF / Sin clasificar
                │   ├─ Ingresar puertos opcionales (portFrom / portTo)
                │   └─ drawEdge() → fabric.Line + port badges posicionados a 38px de cada nodo
                │
                ├─ EDITAR ELEMENTOS:
                │   ├─ Doble-click nodo → editar nombre (fabric.IText inline)
                │   ├─ Doble-click tabla VLAN → modal CSV → applyVlanEdit()
                │   ├─ Doble-click info box → modal textarea → applyInfoEdit()
                │   ├─ Drag → mover cualquier elemento
                │   └─ Supr → eliminar selección
                │
                ├─ ORGANIZAR:
                │   ├─ Zoom: rueda del mouse
                │   ├─ Pan: espacio + drag
                │   ├─ Selección múltiple: drag sobre área vacía
                │   └─ Botón "Layout" → autolayout automático de nodos (client-side)
                │
                ├─ GUARDAR:
                │   ├─ Ctrl+S o botón "Guardar" → save()
                │   ├─ Autosave: setInterval(save, 30000) → cada 30s
                │   └─ PUT /admin/assembler/{id} → {ok:true, saved_at:...}
                │
                └─ EXPORTAR:
                    ├─ PNG  → recortado al contenido (fondo transparente)
                    ├─ JPEG → recortado al contenido (fondo blanco)
                    ├─ SVG  → canvas completo como SVG
                    └─ Región → usuario define área con rectángulo → exporta esa región
```

### Paso 4 — Reabrir un diagrama existente

```
GET /admin/assembler
    └─ Card del diagrama → click → GET /admin/assembler/{id}/vectorial
            └─ restoreCanvas(SAVED_JSON) recrea el canvas tal como se dejó
```

### Paso 5 — Eliminar un diagrama

```
Index → botón Eliminar → confirm() del browser
    └─ DELETE /admin/assembler/{id} → $project->delete() → redirect index
```

---

## 2. Diagrama de relaciones de datos

```
clients
  └── diagram_projects (client_id FK, CASCADE)
          └── canvas_json (JSON v3.0 — estado completo del canvas)
                  ├── nodes[]       → íconos SVG colocados en canvas
                  ├── edges[]       → conexiones entre nodos
                  ├── labels[]      → texto libre flotante
                  ├── vlanTables[]  → tablas de VLAN editables
                  ├── infoBoxes[]   → cajas de información libre
                  └── manualEdges[] → líneas sin nodos asociados
```

**No existen otras tablas.** Todo el estado del diagrama vive en `canvas_json`.

---

## 3. Dependencias

### 3.1 Backend (PHP / Laravel)

| Paquete | Versión | Uso |
|---|---|---|
| `laravel/framework` | ^12.0 | Routing, Eloquent, Blade |
| `php` | ^8.2 | Runtime |

**Modelos usados:** solo `Client` y `DiagramProject`. Sin dependencias de otros módulos.

### 3.2 Frontend (CDN — cargados por `vectorial.blade.php`)

| Librería | Versión | Uso |
|---|---|---|
| **Fabric.js** | **5.3.1** | Motor de canvas: nodos, líneas, grupos, exportación PNG/JPEG/SVG |
| Tailwind CSS | CDN | Estilos de toolbar y paneles |
| Remix Icon | CDN | Iconografía de botones de la UI |

**No se usa jsPDF, Python ni ningún script externo.** La exportación es 100% client-side.

### 3.3 Assets estáticos

- 23 SVG en `storage/app/public/media/` → URL `/storage/media/*.svg`
- Requiere: `php artisan storage:link` (una sola vez por entorno)

### 3.4 Lo que NO se necesita

| Elemento | Motivo |
|---|---|
| `Switche` / `switches` | Datos de switches procesados de archivos .txt — otro módulo |
| `SwitcheConnection` / `switche_connections` | Conexiones entre switches de red — otro módulo |
| `UploadBatch` / `upload_batches` | Lotes de archivos procesados — otro módulo |
| Ruta `/graph` | Cargaba switches de BD en el sidebar — ya no existe |
| Python / Pillow | Solo lo usaba el editor PNG — no aplica aquí |
| jsPDF | Solo lo usaba el editor PNG — no aplica aquí |

---

## 4. Arquitectura de datos en el browser

```
vectorial.blade.php
    │
    ├─ SAVED_JSON (@json — datos de DB)
    │       └─ restoreCanvas() → recrea fabric objects
    │
    ├─ ICONS (constante JS — 23 URLs estáticas)
    │       └─ fabric.Image.fromURL() → carga SVG en canvas
    │
    ├─ LINK_PRESETS (constante JS — 7 estilos)
    │       └─ drawEdge() → fabric.Line con color/dash
    │
    └─ canvas (fabric.Canvas instance)
            ├─ objects[] → nodos, edges, tablas, info boxes, labels
            ├─ buildSaveJson() → serializa a v3.0
            └─ PUT /assembler/{id} → guarda en DB
```

---

## 5. Restricciones de diseño

1. **Editor standalone HTML**: no usa Vite ni el layout global (`x-admin-layout`). Permite control total del viewport y de los paneles para exportación limpia.

2. **Formato propio (no Fabric JSON nativo)**: `buildSaveJson()` serializa solo los datos lógicos necesarios para restaurar el canvas. `canvas.toJSON()` nativo no se usa porque incluye estado redundante de Fabric que dificultaría la portabilidad.

3. **IDs de nodos generados en frontend**: no referencian ninguna tabla de BD. Son strings `'node_' + Date.now()`. El editor es completamente autónomo — funciona sin conexión después de la carga inicial.

4. **`canvas.discardActiveObject()` antes de exportar**: obligatorio. Sin esta llamada, los handles de selección de Fabric.js aparecen en la imagen exportada.

5. **Autosave silencioso**: si la sesión de Laravel expira (419 CSRF), el autosave falla y muestra un toast de error en la toolbar, pero no interrumpe el trabajo del usuario.
