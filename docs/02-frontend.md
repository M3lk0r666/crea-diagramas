# 02 — Frontend: Vistas y JavaScript del Editor Vectorial

> Módulo autónomo. El editor no carga datos externos de la BD en tiempo de ejecución — solo el `canvas_json` guardado.

---

## 1. Vista: `index.blade.php`

Layout: `x-admin-layout`.  
Muestra grid paginado (24/página) de `DiagramProject` con el cliente asociado.

Cada card:
- Nombre del diagrama (área/sitio) + nombre del cliente
- Fecha de última modificación
- Enlace al editor: `route('admin.assembler.vectorial', $project)`
- Botón eliminar con `confirm()` + form `DELETE`

---

## 2. Vista: `create.blade.php`

Layout: `x-admin-layout`.  
Formulario de creación con dos campos:

```html
<form method="POST" action="{{ route('admin.assembler.store') }}">
  @csrf

  <!-- Selector de cliente (requerido) -->
  <select name="client_id" required>
    <option value="">— Seleccionar cliente —</option>
    @foreach ($clients as $client)
      <option value="{{ $client->id }}">{{ $client->name }}</option>
    @endforeach
  </select>

  <!-- Nombre del área/sitio/edificio -->
  <input type="text" name="name" required maxlength="120"
         placeholder="Ej: Lobby Planta Baja, Sala de Servidores, Campus Norte">

  <button type="submit">Crear y abrir editor</button>
</form>
```

Al enviar → `POST /assembler` → crea el proyecto → redirect al editor.

---

## 3. Vista: `vectorial.blade.php` — Editor Principal

Archivo: `resources/views/admin/assembler/vectorial.blade.php` (~1481 líneas)  
**Standalone HTML** — no extiende `x-admin-layout`. Tiene su propio `<head>` con CDNs.

**Variables Blade:**

| Variable | Uso en JS |
|---|---|
| `$project->id` | `PROJECT_ID` — para las llamadas fetch de guardado |
| `$project->name` | `PROJECT_NAME` — mostrado en toolbar |
| `$project->canvas_json` | `SAVED_JSON` — estado del canvas a restaurar al cargar |

---

### 3.1 Layout del editor

```
┌─────────────────────────────────────────────────────────────────┐
│  TOOLBAR: [nombre área] Seleccionar | Conectar | Texto | Layout │
│                         Eliminar | Exportar ▾ | Guardar [estado]│
├───────────────┬────────────────────────────┬────────────────────┤
│   SIDEBAR     │                            │   PROPIEDADES      │
│               │                            │   (objeto sel.)    │
│  SWITCHES     │                            │                    │
│  ○ Core       │       CANVAS               │   CANVAS           │
│  ○ Backbone   │       Fabric.js 5.3.1      │   Nodos: N         │
│  ○ Dist       │                            │   Conexiones: N    │
│  ○ Access     │   [drag & drop íconos]     │                    │
│  ○ Stack      │   [conexiones colorizadas] │   ATAJOS           │
│               │   [tablas VLAN]            │   Ctrl+S Guardar   │
│  RED Y SEG.   │   [info boxes]             │   V  Selección     │
│  ○ Router     │                            │   C  Conectar      │
│  ○ Firewall   │                            │   Supr Eliminar    │
│  …            │                            │                    │
│               │                            │   LEYENDA          │
│  SERVIDORES   │                            │   ── Intra-área    │
│  ○ Rack       │                            │   ╌╌ Inter-área    │
│  …            │                            │   ╌╌ WAN           │
│               │                            │   ── LAN           │
│  ANOTACIONES  │                            │   ── Trunk         │
│  ⊞ Tabla VLAN │                            │   ── OSPF          │
│  ☐ Info Box   │                            │                    │
└───────────────┴────────────────────────────┴────────────────────┘
```

**No hay panel de "áreas" cargado desde la BD.** El sidebar solo contiene la paleta de íconos estáticos.

---

### 3.2 Constantes JS

#### `LINK_PRESETS` — 7 tipos de conexión

| Clave | Label | Color | Estilo |
|---|---|---|---|
| `intra` | Intra-área | `#3B82F6` azul | sólido 2px |
| `inter` | Inter-área | `#F97316` naranja | dashed [8,4] 2px |
| `wan` | WAN | `#EF4444` rojo | dashed [8,4] 2px |
| `lan` | LAN | `#22C55E` verde | sólido 1.5px |
| `trunk` | Trunk 802.1Q | `#EAB308` dorado | sólido 2.5px |
| `ospf` | OSPF/Routing | `#A855F7` púrpura | dashed [4,3] 1.5px |
| `gray` | Sin clasificar | `#9CA3AF` gris | sólido 1.5px |

#### `ICONS` — 23 íconos SVG

```javascript
const ICONS = {
    // SWITCHES
    core_switch: '/storage/media/core_switch.svg',
    backbone_switch: '/storage/media/backbone_switch.svg',
    dist_switch: '/storage/media/dist_switch.svg',
    access_switch: '/storage/media/access_switch.svg',
    stack_switch: '/storage/media/stack_switch.svg',
    switch_stack: '/storage/media/switch_stack.svg',
    // RED Y SEGURIDAD
    router: '/storage/media/router.svg',
    firewall: '/storage/media/firewall.svg',
    load_balancer: '/storage/media/load_balancer.svg',
    vpn_conector: '/storage/media/vpn_conector.svg',
    internet: '/storage/media/internet.svg',
    network_cloud: '/storage/media/network_cloud.svg',
    // INALÁMBRICO
    ap: '/storage/media/ap.svg',
    wireless_controler: '/storage/media/wireless_controler.svg',
    modem: '/storage/media/modem.svg',
    // SERVIDORES Y DISPOSITIVOS
    server_rack: '/storage/media/server_rack.svg',
    server_torre: '/storage/media/server_torre.svg',
    storage: '/storage/media/storage.svg',
    ip_phone: '/storage/media/ip_phone.svg',
    pc_desktop: '/storage/media/pc_desktop.svg',
    laptop: '/storage/media/laptop.svg',
    printer: '/storage/media/printer.svg',
    security_camera: '/storage/media/security_camera.svg',
};
```

---

### 3.3 Nodos — `createSwitchNode(nodeData, x, y)`

Cada nodo es un `fabric.Group`:
- `fabric.Image` (SVG 64×64) desde `ICONS[nodeData.iconKey]`
- `fabric.Rect` (fondo de etiqueta, bordes redondeados)
- `fabric.IText` (nombre editable con doble-click)

```javascript
group.nodeData  = { id, label, iconKey };
group.nodeType  = 'switch';
```

**`addIconToCanvas(iconKey)`** — crea un nodo con label "Nuevo elemento" centrado en el viewport actual. Es el punto de entrada desde la paleta de íconos.

---

### 3.4 Conexiones — `drawEdge(fromGroup, toGroup, presetKey, portFrom?, portTo?)`

1. Calcula punto de borde de cada nodo hacia el otro
2. `new fabric.Line([x1,y1,x2,y2])` con propiedades del preset (stroke, strokeDashArray, strokeWidth)
3. `canvas.sendToBack(line)` — la línea queda debajo de los nodos
4. Si hay puertos → `drawEdgeBadges()`
5. `line.isEdge = true; line.edgeMeta = {fromId, toId, preset, portFrom, portTo}`

---

### 3.5 Port Badges — `createPortBadge` / `drawEdgeBadges`

Pequeñas pills (40×18 px, rx:9) con el nombre del puerto (ej: `ge.1.1`).  
Se posicionan a **38 px del centro de cada nodo** en dirección del segmento de conexión.  
`badge.elementType = 'badge'` — los excluye del cálculo de bounds para exportación.

---

### 3.6 Tablas VLAN — `createVlanTable(x, y, data)`

`fabric.Group` con header azul oscuro (`#1E3A5F`) + columnas (VLAN ID / NOMBRE / IP) + filas.  
`group.elementType = 'vlanTable'; group.vlanData = [{vlan, name, ip}, ...]`

**Editar:** doble-click → modal con `<textarea>` CSV → `applyVlanEdit()` destruye y recrea el grupo.

---

### 3.7 Info Boxes — `createInfoBox(x, y, text)`

`fabric.Group` con header púrpura (`#6B21A8`) + `fabric.Textbox` multilinea.  
`group.elementType = 'infoBox'; group.infoText = '...'`

**Editar:** doble-click → modal con `<textarea>` → `applyInfoEdit()` destruye y recrea.

---

### 3.8 Paleta de íconos (sidebar izquierdo)

CSS: `#icon-palette { flex:1; min-height:0; overflow-y:auto }` — altura máxima disponible, scroll interno.

Cada botón: `<img src="/storage/media/X.svg">` + etiqueta de texto.  
Click → `addIconToCanvas(key)` (nodos) o `createVlanTable()` / `createInfoBox()` (anotaciones).

**No hay llamadas fetch al backend desde el sidebar.** Todo es estático.

---

### 3.9 Persistencia — `buildSaveJson()` / `restoreCanvas(json)`

**`buildSaveJson()`** — itera `canvas.getObjects()` y clasifica por tipo:

```javascript
function buildSaveJson() {
    const result = { version:'3.0', nodes:[], edges:[], labels:[], vlanTables:[], infoBoxes:[], manualEdges:[] };
    canvas.getObjects().forEach(obj => {
        if (obj.nodeType === 'switch')
            result.nodes.push({ ...obj.nodeData, left:obj.left, top:obj.top });
        else if (obj.isEdge)
            result.edges.push(obj.edgeMeta);
        else if (obj.elementType === 'vlanTable')
            result.vlanTables.push({ left:obj.left, top:obj.top, data:obj.vlanData });
        else if (obj.elementType === 'infoBox')
            result.infoBoxes.push({ left:obj.left, top:obj.top, text:obj.infoText });
        else if (obj.type === 'i-text' && obj.isFreeLabel)
            result.labels.push({ text:obj.text, left:obj.left, top:obj.top, fontSize:obj.fontSize, fill:obj.fill });
        else if (obj.isManualEdge)
            result.manualEdges.push({ x1:obj.x1, y1:obj.y1, x2:obj.x2, y2:obj.y2, stroke:obj.stroke, strokeWidth:obj.strokeWidth, strokeDashArray:obj.strokeDashArray });
    });
    return result;
}
```

**`restoreCanvas(json)`** — async, recrea todos los objetos del JSON v3.0:
1. `nodes[]` → `createSwitchNode()` con posición guardada
2. `edges[]` → `drawEdge()` referenciando nodos ya recreados (Map por id)
3. `labels[]` → `fabric.IText` libres
4. `vlanTables[]` → `createVlanTable()`
5. `infoBoxes[]` → `createInfoBox()`
6. `manualEdges[]` → `fabric.Line` con propiedades guardadas

**Autosave:** `setInterval(save, 30000)` — cada 30 segundos vía `PUT /assembler/{project}`.

---

### 3.10 Exportación

**`getContentBoundsViewport(pad=40)`** — calcula el bounding box de todos los objetos del canvas excluyendo badges y frames. Retorna `{left, top, width, height}` para recortar la exportación al contenido real.

**PNG (transparente):**
```javascript
canvas.discardActiveObject(); // obligatorio — sin esto los handles aparecen en la imagen
const b = getContentBoundsViewport(40);
canvas.toDataURL({ format:'png', multiplier:2, ...b });
```

**JPEG (fondo blanco):**
```javascript
canvas.discardActiveObject();
const b = getContentBoundsViewport(40);
// PNG → canvas offscreen con fondo blanco → toDataURL('image/jpeg', 0.92)
```

**SVG:**
```javascript
canvas.discardActiveObject();
canvas.toSVG(); // viewBox completo
```

**Exportar región (Frame mode):**
- `startFrameMode()` → usuario dibuja rectángulo con el mouse
- `exportFrame(fmt)` → exporta con los bounds exactos del rectángulo
- `cancelFrame()` → cancela, restaura modo normal

**Toggle de paneles:** botón en toolbar oculta sidebar y panel derecho (clase `hidden-panel`: width:0, opacity:0) para exportaciones más limpias.

---

### 3.11 Init al cargar la página

```javascript
const PROJECT_ID  = {{ $project->id }};
const PROJECT_NAME = @json($project->name);
const SAVED_JSON  = @json($project->canvas_json);  // null o {version:'3.0',...}

const canvas = new fabric.Canvas('c', {
    width:  window.innerWidth  - 360,
    height: window.innerHeight - 56,
});

// Si hay canvas guardado, restaurarlo
if (SAVED_JSON?.version === '3.0') {
    restoreCanvas(SAVED_JSON);
}

// Autosave cada 30 segundos
setInterval(save, 30000);
```

**Sin llamadas fetch al backend durante el init** (no hay `/graph`, no hay carga de datos externos). El editor arranca con el canvas guardado o vacío.
