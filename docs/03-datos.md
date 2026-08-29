# 03 — Datos: Esquema de BD, Formato JSON v3.0, Endpoints

> Módulo autónomo. Solo dos tablas: `clients` y `diagram_projects`.

---

## 1. Esquema de Base de Datos

### Tabla: `clients` (preexistente)

| Columna | Tipo | Descripción |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | |
| `name` | VARCHAR | Nombre del cliente (ej: "Hotel Sevilla", "Campus Norte") |
| `description` | VARCHAR NULL | Descripción libre |
| `created_at` / `updated_at` | TIMESTAMP | |

### Tabla: `diagram_projects` (creada por este módulo)

```sql
CREATE TABLE diagram_projects (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    client_id   BIGINT UNSIGNED NOT NULL,
    name        VARCHAR(255) NOT NULL,
    type        ENUM('png','vectorial') NOT NULL DEFAULT 'vectorial',
    canvas_json LONGTEXT NULL,
    created_at  TIMESTAMP NULL DEFAULT NULL,
    updated_at  TIMESTAMP NULL DEFAULT NULL,

    CONSTRAINT fk_diagram_projects_client
        FOREIGN KEY (client_id) REFERENCES clients(id)
        ON DELETE CASCADE
);
```

**Descripción de columnas:**

| Columna | Descripción |
|---|---|
| `client_id` | FK requerida. Al borrar el cliente se borran sus diagramas (`CASCADE`). |
| `name` | **Nombre del área, sitio o edificio** que se está diagramando. Ej: "Lobby Planta Baja", "Sala de Servidores Piso 3", "Edificio Norte — Telecomunicaciones". |
| `type` | Siempre `'vectorial'` en este módulo. El valor `'png'` existe por compatibilidad con otro editor no documentado aquí. |
| `canvas_json` | Estado completo del canvas serializado en formato JSON v3.0. NULL hasta el primer guardado. |

**Relaciones:**
- `Client` → hasMany `DiagramProject`
- `DiagramProject` → belongsTo `Client`

**No existen otras tablas ni FKs en este módulo.**

---

## 2. Formato JSON del Canvas — versión 3.0

Almacenado en `diagram_projects.canvas_json`. El model lo castea a array automáticamente.

### Estructura completa

```json
{
  "version": "3.0",

  "nodes": [
    {
      "id": "node_1720000001",
      "label": "SW-CORE-01",
      "iconKey": "core_switch",
      "left": 350,
      "top": 220
    },
    {
      "id": "node_1720000002",
      "label": "SW-ACCESS-LOBBY",
      "iconKey": "access_switch",
      "left": 620,
      "top": 400
    }
  ],

  "edges": [
    {
      "fromId": "node_1720000001",
      "toId":   "node_1720000002",
      "preset": "trunk",
      "portFrom": "ge.1.1",
      "portTo":   "ge.1.48"
    }
  ],

  "labels": [
    {
      "text": "Zona de recepción",
      "left": 500,
      "top": 120,
      "fontSize": 14,
      "fill": "#374151"
    }
  ],

  "vlanTables": [
    {
      "left": 780,
      "top": 280,
      "data": [
        { "vlan": "10", "name": "Administración", "ip": "10.10.10.1/24" },
        { "vlan": "20", "name": "Huéspedes",      "ip": "10.20.0.1/24"  },
        { "vlan": "99", "name": "Gestión",        "ip": "10.99.0.1/24"  }
      ]
    }
  ],

  "infoBoxes": [
    {
      "left": 580,
      "top": 460,
      "text": "ISP principal: Telmex 200Mbps\nISP respaldo: Totalplay 100Mbps\nSLA: 99.9%"
    }
  ],

  "manualEdges": [
    {
      "x1": 350, "y1": 220,
      "x2": 580, "y2": 460,
      "stroke": "#EF4444",
      "strokeWidth": 2,
      "strokeDashArray": [8, 4]
    }
  ]
}
```

### Descripción de cada colección

| Campo | Descripción |
|---|---|
| `nodes[]` | Nodos de dispositivo. `id` = string generado en frontend (no referencia BD). `iconKey` = clave en `ICONS`. `left/top` = posición en canvas Fabric. |
| `edges[]` | Conexiones entre nodos. `preset` = clave en `LINK_PRESETS`. `portFrom/portTo` opcionales → generan port badges. |
| `labels[]` | Etiquetas de texto libre flotantes (`fabric.IText`). |
| `vlanTables[]` | Tablas de VLAN. `data[]` = filas `{vlan, name, ip}`. |
| `infoBoxes[]` | Cajas de información libre. `text` con `\n` para saltos de línea. |
| `manualEdges[]` | Líneas dibujadas manualmente (no vinculadas a nodos). Guardan coordenadas absolutas. |

**Nota sobre los IDs de nodos:** son strings generados en el frontend (`'node_' + Date.now()`). No hacen referencia a ninguna tabla de la BD. Esto es intencional — el editor es completamente autónomo.

---

## 3. Endpoints

### Cargar el editor

| Método | URL | Respuesta |
|---|---|---|
| GET | `/admin/assembler/{project}/vectorial` | HTML — `vectorial.blade.php` con `$project` |

El proyecto ya contiene `canvas_json` (o null si es nuevo). No se hace ninguna llamada adicional a la BD durante la carga del editor.

### Guardar canvas (autosave y manual)

| Método | URL | Body | Respuesta |
|---|---|---|---|
| PUT | `/admin/assembler/{project}` | `{canvas_json: "...string JSON..."}` | `{ok: true, saved_at: "ISO8601"}` |

El `canvas_json` llega como **string** en el body (no como objeto). El controller hace `json_decode()` antes de guardar.

### Crear nuevo diagrama

| Método | URL | Body (form) | Respuesta |
|---|---|---|---|
| POST | `/admin/assembler` | `client_id`, `name` | Redirect a `/assembler/{id}/vectorial` |

### Eliminar diagrama

| Método | URL | Respuesta |
|---|---|---|
| DELETE | `/admin/assembler/{project}` | Redirect a `/admin/assembler` |

---

## 4. Flujo de persistencia

```
[JS: buildSaveJson()]
    │  Serializa el estado visual de fabric.js a POJO con 6 colecciones
    │  JSON.stringify(result) → string
    ▼
PUT /admin/assembler/{id}
    Content-Type: application/json
    Body: { "canvas_json": "{\"version\":\"3.0\",...}" }
    │
    └─ Controller::update()
            json_decode($request->canvas_json, true)   // string → array PHP
            $project->update(['canvas_json' => $array]) // cast: array → JSON en DB
            return { ok: true, saved_at: now() }

[Siguiente apertura del editor]
GET /admin/assembler/{id}/vectorial
    └─ $project->canvas_json   // cast: JSON en DB → array PHP
       @json($project->canvas_json)  // array PHP → literal JS
       JS: SAVED_JSON = { version:'3.0', ... }
       restoreCanvas(SAVED_JSON)  // recrea todos los objetos en fabric.js
```
