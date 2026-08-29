# 05 — Prompt base para reconstruir el Editor de Diagrama Vectorial

> Prompt autocontenido y autónomo. Cópialo íntegro a un LLM para implementar el módulo desde cero en un proyecto Laravel 12 limpio.

---

## CONTEXTO DEL SISTEMA

Eres un ingeniero senior especializado en Laravel 12, PHP 8.3 y Fabric.js 5. Debes implementar el módulo **"Editor de Diagrama Vectorial de Red"** en un proyecto Laravel 12 existente que ya tiene:

- Autenticación con Laravel Jetstream (middleware `auth` activo en `routes/admin.php`)
- Modelo `Client` (tabla `clients`, campos: `id`, `name`, `description`)
- Layout Blade `x-admin-layout` con sidebar de navegación
- Storage link ejecutado (`php artisan storage:link`)
- 23 SVG de íconos de red en `storage/app/public/media/`:
    - `core_switch.svg`, `backbone_switch.svg`, `dist_switch.svg`, `access_switch.svg`, `stack_switch.svg`, `switch_stack.svg`
    - `router.svg`, `firewall.svg`, `load_balancer.svg`, `vpn_conector.svg`, `internet.svg`, `network_cloud.svg`
    - `ap.svg`, `wireless_controler.svg`, `modem.svg`
    - `server_rack.svg`, `server_torre.svg`, `storage.svg`, `ip_phone.svg`, `pc_desktop.svg`, `laptop.svg`, `printer.svg`, `security_camera.svg`

**El módulo NO depende de ningún otro modelo** (ni Switche, ni UploadBatch, ni SwitcheConnection). Es completamente autónomo.

## STACK TECNOLÓGICO (OBLIGATORIO)

- Backend: PHP 8.2+, Laravel (última versión estable), MySQL 8
- Frontend: Livewire 3, Tailwind CSS, Flowbite, Alpine.js
- Tablas: rappasoft/laravel-livewire-tables v3 (verificar compatibilidad de versión antes de instalar)
- Roles y permisos: spatie/laravel-permission
- Auditoría: spatie/laravel-activitylog
- PDF (cartas responsivas y reportes): barryvdh/laravel-dompdf
- Entorno de desarrollo: XAMPP (Windows). Producción: Ubuntu Server + Apache + MySQL, despliegue con usuario `deploy`
- Idioma de toda la interfaz: español. Código, tablas y variables: inglés

## REGLAS DE TRABAJO (LEER ANTES DE CADA FASE)

1. Trabaja SOLO una fase por vez. Al terminar una fase, entrega un resumen de lo hecho, cómo probarlo, y detente. No avances a la siguiente fase sin mi confirmación.
2. Al finalizar cada fase, actualiza el archivo `ESTADO.md` en la raíz del repo con: fases completadas, decisiones tomadas, estructura actual, pendientes. Este archivo es la memoria del proyecto entre sesiones.
3. Patrón de UI para CRUDs: NO navegar entre vistas para crear/editar. Alta y edición se hacen en un panel lateral deslizante (slide-over) o modal, con Livewire. Al guardar, la tabla se refresca sin recargar la página. Crea UN componente base reutilizable para este patrón y úsalo en todos los módulos.
4. Los catálogos (marcas, tipos, ubicaciones, estados, etc.) deben poder darse de alta "en línea" desde cualquier formulario que los use (botón + junto al select, abre modal), como en GLPI.
5. Toda entidad importante usa SoftDeletes y queda auditada con activitylog (quién, qué, cuándo).
6. Validación siempre en el servidor (Form Requests o reglas Livewire), mensajes en español.
7. Autorización: cada acción protegida por permisos de Spatie; los menús solo muestran lo que el rol permite.
8. Seeders: catálogos base + roles/permisos + usuario admin + datos demo realistas para poder probar cada fase.
9. Migraciones con claves foráneas correctas, índices y comentarios. Nada de columnas sueltas sin relación.
10. Código limpio: componentes Livewire por módulo, servicios para lógica de negocio, sin lógica en las vistas.
11. Si algo del requerimiento es ambiguo, pregunta antes de asumir.
12. Antes de dar una fase por terminada: ejecuta las migraciones y seeders desde cero (migrate:fresh --seed), verifica que no haya errores y lista los comandos/pruebas para que yo valide.

---

## OBJETIVO

Editor visual de diagramas de red en canvas libre con:

- Gestión de diagramas por cliente y área/sitio
- 23 íconos SVG de dispositivos de red arrastrables al canvas
- 7 tipos de conexión colorizados con badges de puertos opcionales
- Tablas VLAN editables y cajas de información libre
- Guardado automático del canvas en BD
- Exportación a PNG (transparente), JPEG (fondo blanco) y SVG

---

### FASE 0 — Fundaciones del proyecto

Ya existe un proyecto base en esta carpeta con Laravel, Tailwind, Livewire y parte de las dependencias instaladas. NO crees un proyecto nuevo. En la Fase 0, primero audita lo existente: versiones de Laravel/Livewire/Tailwind y paquetes instalados (composer.json, package.json), estructura, autenticación y layout actual. Reporta qué sirve, qué falta y qué conviene actualizar antes de continuar, y solo instala lo que falte del stack.

## FASE 1 — MIGRACIÓN Y MODELO

### Migración

```php
Schema::create('diagram_projects', function (Blueprint $table) {
    $table->id();
    $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
    $table->string('name');           // nombre del área / sitio / edificio
    $table->enum('type', ['png', 'vectorial'])->default('vectorial');
    $table->longText('canvas_json')->nullable();
    $table->timestamps();
});
```

### Modelo `DiagramProject`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagramProject extends Model
{
    protected $fillable = ['client_id', 'name', 'type', 'canvas_json'];
    protected $casts    = ['canvas_json' => 'array'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
```

---

## FASE 2 — RUTAS

```php
// routes/admin.php — dentro del grupo con middleware 'auth'
use App\Http\Controllers\Admin\DiagramAssemblerController;

Route::get('/assembler',                     [DiagramAssemblerController::class, 'index'])          ->name('assembler.index');
Route::get('/assembler/create',              [DiagramAssemblerController::class, 'create'])         ->name('assembler.create');
Route::post('/assembler',                    [DiagramAssemblerController::class, 'store'])          ->name('assembler.store');
Route::get('/assembler/{project}/vectorial', [DiagramAssemblerController::class, 'vectorialEditor'])->name('assembler.vectorial');
Route::put('/assembler/{project}',           [DiagramAssemblerController::class, 'update'])         ->name('assembler.update');
Route::delete('/assembler/{project}',        [DiagramAssemblerController::class, 'destroy'])        ->name('assembler.destroy');
```

---

## FASE 3 — CONTROLADOR

```php
<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DiagramProject;
use Illuminate\Http\Request;

class DiagramAssemblerController extends Controller
{
    public function index()
    {
        $projects = DiagramProject::with('client')->latest()->paginate(24);
        return view('admin.assembler.index', compact('projects'));
    }

    public function create()
    {
        $clients = Client::orderBy('name')->get();
        return view('admin.assembler.create', compact('clients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:clients,id',
            'name'      => 'required|string|max:120',
        ]);

        $project = DiagramProject::create([
            'client_id' => $request->client_id,
            'name'      => $request->name,
            'type'      => 'vectorial',
        ]);

        return redirect()->route('admin.assembler.vectorial', $project);
    }

    public function vectorialEditor(DiagramProject $project)
    {
        return view('admin.assembler.vectorial', compact('project'));
    }

    public function update(Request $request, DiagramProject $project)
    {
        $request->validate(['canvas_json' => 'required|string']);

        // canvas_json llega como string JSON desde el body HTTP.
        // json_decode es necesario porque el cast del model espera array PHP.
        $project->update([
            'canvas_json' => json_decode($request->canvas_json, true),
        ]);

        return response()->json(['ok' => true, 'saved_at' => now()->toISOString()]);
    }

    public function destroy(DiagramProject $project)
    {
        $project->delete();
        return redirect()->route('admin.assembler.index');
    }
}
```

---

## FASE 4 — VISTAS

### `resources/views/admin/assembler/index.blade.php`

```blade
<x-admin-layout title="Diagramas Vectoriales">
    <div class="p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-xl font-bold">Diagramas de red</h1>
            <a href="{{ route('admin.assembler.create') }}"
               class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">
                + Nuevo diagrama
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach ($projects as $project)
            <div class="bg-white rounded-xl border p-4 flex flex-col gap-2">
                <div class="font-semibold text-gray-900">{{ $project->name }}</div>
                <div class="text-xs text-gray-500">{{ $project->client->name ?? '—' }}</div>
                <div class="text-xs text-gray-400">{{ $project->updated_at->diffForHumans() }}</div>
                <div class="flex gap-2 mt-2">
                    <a href="{{ route('admin.assembler.vectorial', $project) }}"
                       class="flex-1 text-center px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg">
                        Abrir editor
                    </a>
                    <form method="POST" action="{{ route('admin.assembler.destroy', $project) }}"
                          onsubmit="return confirm('¿Eliminar este diagrama?')">
                        @csrf @method('DELETE')
                        <button class="px-3 py-1.5 bg-red-100 text-red-600 text-xs rounded-lg">
                            Eliminar
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $projects->links() }}</div>
    </div>
</x-admin-layout>
```

### `resources/views/admin/assembler/create.blade.php`

```blade
<x-admin-layout title="Nuevo diagrama">
    <div class="max-w-lg mx-auto py-10 px-4">
        <div class="bg-white rounded-xl border p-8">
            <h1 class="text-xl font-bold mb-6">Nuevo diagrama de red</h1>

            <form method="POST" action="{{ route('admin.assembler.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">
                        Cliente *
                    </label>
                    <select name="client_id" required
                            class="w-full border-gray-300 rounded-lg text-sm">
                        <option value="">— Seleccionar cliente —</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}"
                                {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                {{ $client->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">
                        Área / Sitio / Edificio *
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="120"
                           placeholder="Ej: Lobby Planta Baja, Sala de Servidores, Edificio Norte"
                           class="w-full border-gray-300 rounded-lg text-sm">
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <a href="{{ route('admin.assembler.index') }}"
                       class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">
                        Cancelar
                    </a>
                    <button type="submit"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">
                        Crear y abrir editor
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
```

---

## FASE 5 — EDITOR VECTORIAL (`vectorial.blade.php`)

**Standalone HTML — no extiende x-admin-layout.**

### 5.1 Head

```html
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <title>{{ $project->name }} | Editor Vectorial</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link
            href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css"
            rel="stylesheet"
        />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
        <style>
            * {
                box-sizing: border-box;
            }
            body {
                margin: 0;
                overflow: hidden;
            }
            .hidden-panel {
                width: 0 !important;
                opacity: 0 !important;
                overflow: hidden !important;
                padding: 0 !important;
                transition:
                    width 0.2s,
                    opacity 0.2s;
            }
        </style>
    </head>
</html>
```

### 5.2 Variables Blade → JS

```html
<script>
    const PROJECT_ID   = {{ $project->id }};
    const PROJECT_NAME = @json($project->name);
    const SAVED_JSON   = @json($project->canvas_json);  // null o {version:'3.0',...}
    const CSRF_TOKEN   = document.querySelector('meta[name=csrf-token]').content;
</script>
```

### 5.3 Constantes JS

```javascript
const LINK_PRESETS = {
    intra: { label: "Intra-área", stroke: "#3B82F6", dash: null, width: 2 },
    inter: { label: "Inter-área", stroke: "#F97316", dash: [8, 4], width: 2 },
    wan: { label: "WAN", stroke: "#EF4444", dash: [8, 4], width: 2 },
    lan: { label: "LAN", stroke: "#22C55E", dash: null, width: 1.5 },
    trunk: { label: "Trunk 802.1Q", stroke: "#EAB308", dash: null, width: 2.5 },
    ospf: {
        label: "OSPF/Routing",
        stroke: "#A855F7",
        dash: [4, 3],
        width: 1.5,
    },
    gray: {
        label: "Sin clasificar",
        stroke: "#9CA3AF",
        dash: null,
        width: 1.5,
    },
};

const ICONS = {
    core_switch: "/storage/media/core_switch.svg",
    backbone_switch: "/storage/media/backbone_switch.svg",
    dist_switch: "/storage/media/dist_switch.svg",
    access_switch: "/storage/media/access_switch.svg",
    stack_switch: "/storage/media/stack_switch.svg",
    switch_stack: "/storage/media/switch_stack.svg",
    router: "/storage/media/router.svg",
    firewall: "/storage/media/firewall.svg",
    load_balancer: "/storage/media/load_balancer.svg",
    vpn_conector: "/storage/media/vpn_conector.svg",
    internet: "/storage/media/internet.svg",
    network_cloud: "/storage/media/network_cloud.svg",
    ap: "/storage/media/ap.svg",
    wireless_controler: "/storage/media/wireless_controler.svg",
    modem: "/storage/media/modem.svg",
    server_rack: "/storage/media/server_rack.svg",
    server_torre: "/storage/media/server_torre.svg",
    storage: "/storage/media/storage.svg",
    ip_phone: "/storage/media/ip_phone.svg",
    pc_desktop: "/storage/media/pc_desktop.svg",
    laptop: "/storage/media/laptop.svg",
    printer: "/storage/media/printer.svg",
    security_camera: "/storage/media/security_camera.svg",
};
```

### 5.4 HTML del editor

```html
<body
    style="display:flex;flex-direction:column;height:100vh;overflow:hidden;background:#0F172A"
>
    <!-- Toolbar -->
    <div
        id="toolbar"
        style="height:56px;display:flex;align-items:center;gap:8px;padding:0 12px;
     background:#1E293B;border-bottom:1px solid #334155;flex-shrink:0"
    >
        <span
            style="color:#E2E8F0;font-weight:600;font-size:14px;margin-right:8px"
        >
            {{ $project->client->name ?? '' }} — {{ $project->name }}
        </span>
        <button onclick="setTool('select')" id="btn-select" class="tool-btn">
            Seleccionar
        </button>
        <button onclick="setTool('connect')" id="btn-connect" class="tool-btn">
            Conectar
        </button>
        <button onclick="addFreeText()" class="tool-btn">Texto</button>
        <div style="flex:1"></div>
        <button onclick="togglePanels()" class="tool-btn">Paneles</button>
        <button onclick="exportPng()" class="tool-btn">PNG</button>
        <button onclick="exportJpeg()" class="tool-btn">JPEG</button>
        <button onclick="exportSvg()" class="tool-btn">SVG</button>
        <button onclick="startFrameMode()" class="tool-btn">Región</button>
        <button
            onclick="save()"
            class="tool-btn"
            style="background:#4F46E5;color:#fff"
        >
            Guardar
        </button>
        <span
            id="save-status"
            style="color:#94A3B8;font-size:11px;margin-left:4px"
        ></span>
    </div>

    <!-- Cuerpo -->
    <div style="display:flex;flex:1;min-height:0">
        <!-- Sidebar: paleta de íconos -->
        <div
            id="sidebar"
            style="width:160px;background:#0F172A;border-right:1px solid #1E293B;
         overflow-y:auto;flex-shrink:0"
        >
            <div
                id="icon-palette"
                style="flex:1;min-height:0;overflow-y:auto;padding:8px"
            >
                <!-- SWITCHES -->
                <div
                    style="font-size:9px;color:#64748B;padding:4px 0 2px;text-transform:uppercase"
                >
                    Switches
                </div>
                <!-- Un botón por ícono: -->
                <!-- <button onclick="addIconToCanvas('core_switch')" class="icon-btn">
                   <img src="/storage/media/core_switch.svg" style="width:32px;height:32px">
                   <span>Core</span>
                 </button> -->
                <!-- Repetir para los 23 íconos, agrupados en categorías -->

                <!-- ANOTACIONES -->
                <div
                    style="font-size:9px;color:#64748B;padding:8px 0 2px;text-transform:uppercase"
                >
                    Anotaciones
                </div>
                <button
                    onclick="createVlanTable(200, 200, [{vlan:'10',name:'VLAN',ip:'0.0.0.0/24'}])"
                    class="icon-btn"
                >
                    <i
                        class="ri-table-2"
                        style="font-size:24px;color:#3B82F6"
                    ></i>
                    <span>Tabla VLAN</span>
                </button>
                <button
                    onclick="createInfoBox(220, 220, 'Información')"
                    class="icon-btn"
                >
                    <i
                        class="ri-information-line"
                        style="font-size:24px;color:#A855F7"
                    ></i>
                    <span>Info Box</span>
                </button>
            </div>
        </div>

        <!-- Canvas -->
        <div
            id="canvas-wrap"
            style="flex:1;overflow:hidden;position:relative;background:#F8FAFC"
        >
            <canvas id="c"></canvas>
        </div>

        <!-- Panel derecho -->
        <div
            id="props-panel"
            style="width:200px;background:#0F172A;border-left:1px solid #1E293B;
         color:#E2E8F0;overflow-y:auto;padding:12px;flex-shrink:0"
        >
            <div class="panel-section-title">Propiedades</div>
            <div id="props-body" style="font-size:11px;color:#94A3B8">
                Selecciona un objeto para ver sus propiedades.
            </div>

            <div class="panel-section-title" style="margin-top:16px">
                Canvas
            </div>
            <div style="font-size:11px">
                Nodos: <span id="stat-nodes">0</span><br />
                Conexiones: <span id="stat-edges">0</span>
            </div>

            <div class="panel-section-title" style="margin-top:16px">
                Atajos
            </div>
            <div style="font-size:10px;line-height:1.8;color:#94A3B8">
                Ctrl+S — Guardar<br />
                Ctrl+Z — Deshacer<br />
                Supr — Eliminar<br />
                Rueda — Zoom<br />
                Espacio+Drag — Pan<br />
                V — Selección<br />
                C — Conectar<br />
                Doble clic — Editar
            </div>

            <div class="panel-section-title" style="margin-top:16px">
                Leyenda
            </div>
            <div id="legend" style="font-size:10px"></div>
        </div>
    </div>

    <!-- Modal VLAN -->
    <div
        id="vlan-modal"
        style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;
     display:flex;align-items:center;justify-content:center"
    >
        <div
            style="background:#fff;border-radius:12px;padding:24px;width:440px;max-width:90vw"
        >
            <h3 style="margin:0 0 8px;font-size:15px">Editar tabla VLAN</h3>
            <p style="font-size:11px;color:#64748B;margin:0 0 8px">
                Formato CSV: id,nombre,ip — una fila por línea
            </p>
            <textarea
                id="vlan-csv"
                style="width:100%;height:150px;font-family:monospace;font-size:12px;
                  border:1px solid #D1D5DB;border-radius:6px;padding:8px"
            ></textarea>
            <div
                style="display:flex;gap:8px;justify-content:flex-end;margin-top:12px"
            >
                <button
                    onclick="document.getElementById('vlan-modal').style.display='none'"
                    style="padding:6px 16px;border:1px solid #D1D5DB;border-radius:6px;font-size:13px"
                >
                    Cancelar
                </button>
                <button
                    onclick="applyVlanEdit()"
                    style="padding:6px 16px;background:#4F46E5;color:#fff;border-radius:6px;font-size:13px"
                >
                    Aplicar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Info Box -->
    <div
        id="info-modal"
        style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;
     display:flex;align-items:center;justify-content:center"
    >
        <div
            style="background:#fff;border-radius:12px;padding:24px;width:440px;max-width:90vw"
        >
            <h3 style="margin:0 0 12px;font-size:15px">Editar info box</h3>
            <textarea
                id="info-text"
                style="width:100%;height:120px;font-family:monospace;font-size:13px;
                  border:1px solid #D1D5DB;border-radius:6px;padding:8px"
            ></textarea>
            <div
                style="display:flex;gap:8px;justify-content:flex-end;margin-top:12px"
            >
                <button
                    onclick="document.getElementById('info-modal').style.display='none'"
                    style="padding:6px 16px;border:1px solid #D1D5DB;border-radius:6px;font-size:13px"
                >
                    Cancelar
                </button>
                <button
                    onclick="applyInfoEdit()"
                    style="padding:6px 16px;background:#6B21A8;color:#fff;border-radius:6px;font-size:13px"
                >
                    Aplicar
                </button>
            </div>
        </div>
    </div>
</body>
```

### 5.5 JavaScript completo requerido

```javascript
// ── Canvas init ──────────────────────────────────────────────────────────────
const canvas = new fabric.Canvas("c", {
    width: window.innerWidth - 360, // 160px sidebar + 200px props
    height: window.innerHeight - 56, // 56px toolbar
    selection: true,
    backgroundColor: "#F8FAFC",
});

// Zoom con rueda del mouse
canvas.on("mouse:wheel", function (opt) {
    const delta = opt.e.deltaY;
    let zoom = canvas.getZoom();
    zoom *= 0.999 ** delta;
    zoom = Math.min(Math.max(zoom, 0.1), 5);
    canvas.zoomToPoint({ x: opt.e.offsetX, y: opt.e.offsetY }, zoom);
    opt.e.preventDefault();
    opt.e.stopPropagation();
});

// Pan con Espacio + Drag
let isPanning = false;
document.addEventListener("keydown", (e) => {
    if (e.code === "Space") isPanning = true;
});
document.addEventListener("keyup", (e) => {
    if (e.code === "Space") isPanning = false;
});
canvas.on("mouse:down", (opt) => {
    if (isPanning) {
        canvas.isDragging = true;
        canvas.lastPosX = opt.e.clientX;
        canvas.lastPosY = opt.e.clientY;
    }
});
canvas.on("mouse:move", (opt) => {
    if (canvas.isDragging) {
        const vpt = canvas.viewportTransform;
        vpt[4] += opt.e.clientX - canvas.lastPosX;
        vpt[5] += opt.e.clientY - canvas.lastPosY;
        canvas.requestRenderAll();
        canvas.lastPosX = opt.e.clientX;
        canvas.lastPosY = opt.e.clientY;
    }
});
canvas.on("mouse:up", () => {
    canvas.isDragging = false;
});

// ── Nodos ────────────────────────────────────────────────────────────────────
async function createSwitchNode(nodeData, x, y) {
    return new Promise((resolve) => {
        fabric.Image.fromURL(
            ICONS[nodeData.iconKey] || ICONS.access_switch,
            (img) => {
                img.scaleToWidth(48);
                img.scaleToHeight(48);

                const label = new fabric.IText(
                    nodeData.label || "Nuevo elemento",
                    {
                        fontSize: 11,
                        fill: "#1E293B",
                        textAlign: "center",
                        originX: "center",
                        left: 0,
                        top: 30,
                        editable: true,
                    },
                );

                const bg = new fabric.Rect({
                    width: Math.max(80, label.width + 16),
                    height: 20,
                    rx: 4,
                    ry: 4,
                    fill: "#F1F5F9",
                    stroke: "#CBD5E1",
                    strokeWidth: 1,
                    originX: "center",
                    left: 0,
                    top: 26,
                });

                img.set({ originX: "center", left: 0, top: -24 });

                const group = new fabric.Group([bg, img, label], {
                    left: x,
                    top: y,
                    subTargetCheck: true,
                    hasControls: true,
                });

                group.nodeData = {
                    ...nodeData,
                    id: nodeData.id || "node_" + Date.now(),
                };
                group.nodeType = "switch";

                canvas.add(group);
                canvas.setActiveObject(group);
                canvas.renderAll();
                resolve(group);
            },
            { crossOrigin: "anonymous" },
        );
    });
}

function addIconToCanvas(iconKey) {
    const vpt = canvas.viewportTransform;
    const centerX = (canvas.width / 2 - vpt[4]) / vpt[0];
    const centerY = (canvas.height / 2 - vpt[5]) / vpt[3];
    createSwitchNode(
        { id: "node_" + Date.now(), label: "Nuevo elemento", iconKey },
        centerX,
        centerY,
    );
}

// ── Herramienta de conexión ──────────────────────────────────────────────────
let currentTool = "select";
let connectFrom = null;
let activePreset = "intra";

function setTool(tool) {
    currentTool = tool;
    canvas.selection = tool === "select";
    canvas.defaultCursor = tool === "connect" ? "crosshair" : "default";
    document.getElementById("btn-select").style.background =
        tool === "select" ? "#4F46E5" : "";
    document.getElementById("btn-connect").style.background =
        tool === "connect" ? "#4F46E5" : "";
    if (tool === "select") connectFrom = null;
}

canvas.on("mouse:down", (opt) => {
    if (
        currentTool !== "connect" ||
        !opt.target ||
        opt.target.nodeType !== "switch"
    )
        return;
    if (!connectFrom) {
        connectFrom = opt.target;
        connectFrom.set({ opacity: 0.7 });
        canvas.renderAll();
    } else if (opt.target !== connectFrom) {
        drawEdge(connectFrom, opt.target, activePreset, "", "");
        connectFrom.set({ opacity: 1 });
        connectFrom = null;
        canvas.renderAll();
    }
});

// ── Conexiones ───────────────────────────────────────────────────────────────
const edgeMap = new Map(); // key: `${fromId}_${toId}_${preset}`
const badgeObjects = [];

function getNodeCenter(group) {
    const center = group.getCenterPoint();
    return { x: center.x, y: center.y };
}

function drawEdge(fromGroup, toGroup, presetKey, portFrom, portTo) {
    const preset = LINK_PRESETS[presetKey] || LINK_PRESETS.intra;
    const a = getNodeCenter(fromGroup);
    const b = getNodeCenter(toGroup);

    const line = new fabric.Line([a.x, a.y, b.x, b.y], {
        stroke: preset.stroke,
        strokeWidth: preset.width,
        strokeDashArray: preset.dash,
        selectable: true,
        hasControls: false,
        hasBorders: false,
        evented: true,
    });

    line.isEdge = true;
    line.edgeMeta = {
        fromId: fromGroup.nodeData.id,
        toId: toGroup.nodeData.id,
        preset: presetKey,
        portFrom: portFrom || "",
        portTo: portTo || "",
    };

    canvas.add(line);
    canvas.sendToBack(line);

    if (portFrom || portTo)
        drawEdgeBadges(line, fromGroup, toGroup, portFrom, portTo);

    updateStats();
}

function createPortBadge(text, x, y) {
    const rect = new fabric.Rect({
        width: 40,
        height: 18,
        rx: 9,
        fill: "rgba(255,255,255,.9)",
        stroke: "#CBD5E1",
        strokeWidth: 1,
    });
    const lbl = new fabric.Text(text, {
        fontSize: 9,
        fill: "#1E293B",
        originX: "center",
        originY: "center",
        left: 20,
        top: 9,
    });
    const g = new fabric.Group([rect, lbl], {
        left: x - 20,
        top: y - 9,
        selectable: false,
        evented: false,
    });
    g.elementType = "badge";
    return g;
}

function drawEdgeBadges(line, fromGroup, toGroup, portFrom, portTo) {
    const a = getNodeCenter(fromGroup);
    const b = getNodeCenter(toGroup);
    const dx = b.x - a.x,
        dy = b.y - a.y;
    const len = Math.hypot(dx, dy) || 1;
    const ux = dx / len,
        uy = dy / len;
    const D = 38;

    if (portFrom) {
        const badge = createPortBadge(portFrom, a.x + ux * D, a.y + uy * D);
        canvas.add(badge);
        badgeObjects.push(badge);
    }
    if (portTo) {
        const badge = createPortBadge(portTo, b.x - ux * D, b.y - uy * D);
        canvas.add(badge);
        badgeObjects.push(badge);
    }
}

// ── Tablas VLAN ──────────────────────────────────────────────────────────────
let _editingVlan = null;

function createVlanTable(x, y, data) {
    const ROW_H = 20,
        COL_W = [60, 100, 120],
        TOTAL_W = COL_W.reduce((a, b) => a + b, 0);
    const headerH = 24,
        subH = 20;
    const totalH = headerH + subH + data.length * ROW_H;

    const objs = [];

    // Background
    objs.push(
        new fabric.Rect({
            width: TOTAL_W,
            height: totalH,
            fill: "#fff",
            stroke: "#D1D5DB",
            strokeWidth: 1,
        }),
    );
    // Header
    objs.push(
        new fabric.Rect({ width: TOTAL_W, height: headerH, fill: "#1E3A5F" }),
    );
    objs.push(
        new fabric.IText("VLAN", {
            left: TOTAL_W / 2,
            top: headerH / 2,
            originX: "center",
            originY: "center",
            fontSize: 12,
            fill: "#fff",
            fontWeight: "bold",
        }),
    );
    // Sub-header
    let cx = 0;
    ["VLAN ID", "NOMBRE", "IP / GATEWAY"].forEach((col, i) => {
        objs.push(
            new fabric.Rect({
                left: cx,
                top: headerH,
                width: COL_W[i],
                height: subH,
                fill: "#E2E8F0",
                stroke: "#CBD5E1",
                strokeWidth: 0.5,
            }),
        );
        objs.push(
            new fabric.Text(col, {
                left: cx + COL_W[i] / 2,
                top: headerH + subH / 2,
                originX: "center",
                originY: "center",
                fontSize: 9,
                fill: "#374151",
                fontWeight: "bold",
            }),
        );
        cx += COL_W[i];
    });
    // Rows
    data.forEach((row, ri) => {
        const rowY = headerH + subH + ri * ROW_H;
        cx = 0;
        [row.vlan, row.name, row.ip].forEach((cell, ci) => {
            objs.push(
                new fabric.Rect({
                    left: cx,
                    top: rowY,
                    width: COL_W[ci],
                    height: ROW_H,
                    fill: ri % 2 === 0 ? "#fff" : "#F8FAFC",
                    stroke: "#E5E7EB",
                    strokeWidth: 0.5,
                }),
            );
            objs.push(
                new fabric.Text(String(cell || ""), {
                    left: cx + 4,
                    top: rowY + ROW_H / 2,
                    originY: "center",
                    fontSize: 9,
                    fill: "#374151",
                }),
            );
            cx += COL_W[ci];
        });
    });

    const group = new fabric.Group(objs, { left: x, top: y });
    group.elementType = "vlanTable";
    group.vlanData = data;
    canvas.add(group);
    canvas.renderAll();
    return group;
}

function openVlanEditor(group) {
    _editingVlan = group;
    document.getElementById("vlan-csv").value = group.vlanData
        .map((r) => `${r.vlan},${r.name},${r.ip}`)
        .join("\n");
    document.getElementById("vlan-modal").style.display = "flex";
}

function applyVlanEdit() {
    if (!_editingVlan) return;
    const data = document
        .getElementById("vlan-csv")
        .value.trim()
        .split("\n")
        .map((line) => {
            const [vlan = "", name = "", ip = ""] = line.split(",");
            return { vlan: vlan.trim(), name: name.trim(), ip: ip.trim() };
        })
        .filter((r) => r.vlan);
    const { left, top } = _editingVlan;
    canvas.remove(_editingVlan);
    createVlanTable(left, top, data);
    document.getElementById("vlan-modal").style.display = "none";
    _editingVlan = null;
}

// ── Info Boxes ───────────────────────────────────────────────────────────────
let _editingInfo = null;

function createInfoBox(x, y, text) {
    const W = 200;
    const header = new fabric.Rect({ width: W, height: 24, fill: "#6B21A8" });
    const title = new fabric.IText("INFO", {
        left: W / 2,
        top: 12,
        originX: "center",
        originY: "center",
        fontSize: 11,
        fill: "#fff",
        fontWeight: "bold",
    });
    const body = new fabric.Textbox(text, {
        left: 4,
        top: 28,
        width: W - 8,
        fontSize: 11,
        fill: "#1E293B",
        splitByGrapheme: false,
    });

    const group = new fabric.Group([header, title, body], { left: x, top: y });
    group.elementType = "infoBox";
    group.infoText = text;
    canvas.add(group);
    canvas.renderAll();
    return group;
}

function openInfoEditor(group) {
    _editingInfo = group;
    document.getElementById("info-text").value = group.infoText;
    document.getElementById("info-modal").style.display = "flex";
}

function applyInfoEdit() {
    if (!_editingInfo) return;
    const text = document.getElementById("info-text").value;
    const { left, top } = _editingInfo;
    canvas.remove(_editingInfo);
    createInfoBox(left, top, text);
    document.getElementById("info-modal").style.display = "none";
    _editingInfo = null;
}

// ── Persistencia ─────────────────────────────────────────────────────────────
function buildSaveJson() {
    const result = {
        version: "3.0",
        nodes: [],
        edges: [],
        labels: [],
        vlanTables: [],
        infoBoxes: [],
        manualEdges: [],
    };
    canvas.getObjects().forEach((obj) => {
        if (obj.nodeType === "switch")
            result.nodes.push({
                ...obj.nodeData,
                left: obj.left,
                top: obj.top,
            });
        else if (obj.isEdge) result.edges.push(obj.edgeMeta);
        else if (obj.elementType === "vlanTable")
            result.vlanTables.push({
                left: obj.left,
                top: obj.top,
                data: obj.vlanData,
            });
        else if (obj.elementType === "infoBox")
            result.infoBoxes.push({
                left: obj.left,
                top: obj.top,
                text: obj.infoText,
            });
        else if (obj.isFreeLabel)
            result.labels.push({
                text: obj.text,
                left: obj.left,
                top: obj.top,
                fontSize: obj.fontSize,
                fill: obj.fill,
            });
        else if (obj.isManualEdge)
            result.manualEdges.push({
                x1: obj.x1,
                y1: obj.y1,
                x2: obj.x2,
                y2: obj.y2,
                stroke: obj.stroke,
                strokeWidth: obj.strokeWidth,
                strokeDashArray: obj.strokeDashArray,
            });
    });
    return result;
}

async function restoreCanvas(json) {
    if (!json || json.version !== "3.0") return;
    canvas.clear();
    const nodeMap = new Map();

    for (const n of json.nodes || []) {
        const g = await createSwitchNode(n, n.left, n.top);
        nodeMap.set(n.id, g);
    }
    for (const e of json.edges || []) {
        const from = nodeMap.get(e.fromId),
            to = nodeMap.get(e.toId);
        if (from && to) drawEdge(from, to, e.preset, e.portFrom, e.portTo);
    }
    for (const l of json.labels || []) {
        const t = new fabric.IText(l.text, {
            left: l.left,
            top: l.top,
            fontSize: l.fontSize,
            fill: l.fill,
        });
        t.isFreeLabel = true;
        canvas.add(t);
    }
    for (const v of json.vlanTables || [])
        createVlanTable(v.left, v.top, v.data);
    for (const b of json.infoBoxes || []) createInfoBox(b.left, b.top, b.text);
    for (const m of json.manualEdges || []) {
        const line = new fabric.Line([m.x1, m.y1, m.x2, m.y2], {
            stroke: m.stroke,
            strokeWidth: m.strokeWidth,
            strokeDashArray: m.strokeDashArray,
        });
        line.isManualEdge = true;
        canvas.add(line);
        canvas.sendToBack(line);
    }
    canvas.renderAll();
}

async function save() {
    document.getElementById("save-status").textContent = "Guardando…";
    try {
        const r = await fetch(`/admin/assembler/${PROJECT_ID}`, {
            method: "PUT",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": CSRF_TOKEN,
            },
            body: JSON.stringify({
                canvas_json: JSON.stringify(buildSaveJson()),
            }),
        });
        const d = await r.json();
        document.getElementById("save-status").textContent = d.ok
            ? "Guardado ✓"
            : "Error";
    } catch {
        document.getElementById("save-status").textContent = "Error de red";
    }
}

// ── Exportación ───────────────────────────────────────────────────────────────
function getContentBoundsViewport(pad = 40) {
    let minX = Infinity,
        minY = Infinity,
        maxX = -Infinity,
        maxY = -Infinity;
    canvas.getObjects().forEach((obj) => {
        if (obj.elementType === "badge" || obj.isFrame) return;
        const r = obj.getBoundingRect(true, true);
        minX = Math.min(minX, r.left);
        minY = Math.min(minY, r.top);
        maxX = Math.max(maxX, r.left + r.width);
        maxY = Math.max(maxY, r.top + r.height);
    });
    if (!isFinite(minX))
        return { left: 0, top: 0, width: canvas.width, height: canvas.height };
    return {
        left: minX - pad,
        top: minY - pad,
        width: maxX - minX + pad * 2,
        height: maxY - minY + pad * 2,
    };
}

function downloadUrl(url, name) {
    const a = document.createElement("a");
    a.href = url;
    a.download = name;
    a.click();
}

function exportPng() {
    canvas.discardActiveObject();
    canvas.renderAll(); // ← OBLIGATORIO
    const b = getContentBoundsViewport(40);
    downloadUrl(
        canvas.toDataURL({
            format: "png",
            multiplier: 2,
            left: b.left,
            top: b.top,
            width: b.width,
            height: b.height,
        }),
        PROJECT_NAME + ".png",
    );
}

function exportJpeg() {
    canvas.discardActiveObject();
    canvas.renderAll();
    const b = getContentBoundsViewport(40);
    const pngUrl = canvas.toDataURL({
        format: "png",
        multiplier: 2,
        left: b.left,
        top: b.top,
        width: b.width,
        height: b.height,
    });
    const img = new Image();
    img.onload = () => {
        const oc = document.createElement("canvas");
        oc.width = img.width;
        oc.height = img.height;
        const ctx = oc.getContext("2d");
        ctx.fillStyle = "#fff";
        ctx.fillRect(0, 0, oc.width, oc.height);
        ctx.drawImage(img, 0, 0);
        downloadUrl(oc.toDataURL("image/jpeg", 0.92), PROJECT_NAME + ".jpg");
    };
    img.src = pngUrl;
}

function exportSvg() {
    canvas.discardActiveObject();
    canvas.renderAll();
    downloadUrl(
        "data:image/svg+xml;charset=utf-8," +
            encodeURIComponent(canvas.toSVG()),
        PROJECT_NAME + ".svg",
    );
}

// Frame mode
let _frameRect = null,
    _frameActive = false;
function startFrameMode() {
    _frameActive = true;
    canvas.selection = false;
    canvas.defaultCursor = "crosshair";
    let startX, startY;
    const md = (opt) => {
        if (!_frameActive) return;
        const p = canvas.getPointer(opt.e);
        startX = p.x;
        startY = p.y;
        _frameRect = new fabric.Rect({
            left: startX,
            top: startY,
            width: 0,
            height: 0,
            stroke: "#6366F1",
            strokeDashArray: [6, 3],
            fill: "transparent",
            selectable: false,
        });
        _frameRect.isFrame = true;
        canvas.add(_frameRect);
    };
    const mm = (opt) => {
        if (!_frameRect) return;
        const p = canvas.getPointer(opt.e);
        _frameRect.set({
            width: Math.abs(p.x - startX),
            height: Math.abs(p.y - startY),
            left: Math.min(p.x, startX),
            top: Math.min(p.y, startY),
        });
        canvas.renderAll();
    };
    const mu = () => {
        if (_frameRect) {
            const b = {
                left: _frameRect.left,
                top: _frameRect.top,
                width: _frameRect.width,
                height: _frameRect.height,
            };
            canvas.discardActiveObject();
            const url = canvas.toDataURL({
                format: "png",
                multiplier: 2,
                ...b,
            });
            downloadUrl(url, PROJECT_NAME + "-region.png");
            cancelFrame();
        }
    };
    canvas.once("mouse:down", md);
    canvas.once("mouse:move", mm);
    canvas.once("mouse:up", mu);
    canvas.on("mouse:move", mm);
}
function cancelFrame() {
    if (_frameRect) {
        canvas.remove(_frameRect);
        _frameRect = null;
    }
    _frameActive = false;
    canvas.selection = true;
    canvas.defaultCursor = "default";
}

// Alternar paneles
let _panelsHidden = false;
function togglePanels() {
    _panelsHidden = !_panelsHidden;
    ["sidebar", "props-panel"].forEach((id) =>
        document
            .getElementById(id)
            .classList.toggle("hidden-panel", _panelsHidden),
    );
}

// ── Eventos de canvas ────────────────────────────────────────────────────────
canvas.on("mouse:dblclick", (e) => {
    if (!e.target) return;
    if (e.target.elementType === "vlanTable") openVlanEditor(e.target);
    else if (e.target.elementType === "infoBox") openInfoEditor(e.target);
});

canvas.on("object:added", updateStats);
canvas.on("object:removed", updateStats);

function updateStats() {
    const objs = canvas.getObjects();
    document.getElementById("stat-nodes").textContent = objs.filter(
        (o) => o.nodeType === "switch",
    ).length;
    document.getElementById("stat-edges").textContent = objs.filter(
        (o) => o.isEdge,
    ).length;
}

// ── Atajos de teclado ────────────────────────────────────────────────────────
document.addEventListener("keydown", (e) => {
    if (e.ctrlKey && e.key === "s") {
        e.preventDefault();
        save();
    }
    if (e.ctrlKey && e.key === "z") canvas.undo?.();
    if (
        (e.key === "Delete" || e.key === "Backspace") &&
        !e.target.matches("input,textarea")
    ) {
        const sel = canvas.getActiveObjects();
        sel.forEach((o) => canvas.remove(o));
        canvas.discardActiveObject();
        canvas.renderAll();
    }
    if (!e.ctrlKey && e.key === "v") setTool("select");
    if (!e.ctrlKey && e.key === "c") setTool("connect");
});

// ── Leyenda de conexiones ────────────────────────────────────────────────────
document.getElementById("legend").innerHTML = Object.entries(LINK_PRESETS)
    .map(
        ([k, p]) =>
            `<div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">
        <span style="display:inline-block;width:24px;height:2px;background:${p.stroke};
              border-top:${p.dash ? "1px dashed " + p.stroke : "none"}"></span>
        <span style="font-size:10px;color:#CBD5E1">${p.label}</span>
    </div>`,
    )
    .join("");

// ── Init ─────────────────────────────────────────────────────────────────────
if (SAVED_JSON?.version === "3.0") {
    restoreCanvas(SAVED_JSON);
}

setInterval(save, 30000); // autosave cada 30 segundos
```

---

## FASE 6 — VERIFICACIÓN

1. `php artisan migrate` → tabla `diagram_projects` creada sin errores
2. `php artisan route:list | grep assembler` → 6 rutas listadas
3. Crear diagrama: seleccionar cliente + nombre "Lobby" → redirect al editor
4. Editor carga con canvas vacío (nuevo) o restaurado (existente)
5. Click ícono en paleta → nodo aparece en canvas centrado en viewport
6. Herramienta C → click nodo A → click nodo B → línea con preset `intra` (azul)
7. Doble-click en etiqueta de nodo → editar nombre inline
8. Botón "Tabla VLAN" → tabla aparece en canvas; doble-click → modal CSV → editar → tabla actualizada
9. Ctrl+S → respuesta `{ok:true}` en consola y "Guardado ✓" en toolbar
10. Recargar página → `restoreCanvas` recrea todos los elementos exactamente
11. PNG → imagen recortada al contenido, sin espacio en blanco, sin handles de selección
12. JPEG → ídem con fondo blanco
13. Región → rectángulo se dibuja con el mouse, exporta solo esa área

---

### FASE 7 — Despliegue a producción

Documento `docs/DESPLIEGUE.md` con requisitos del servidor (Ubuntu, Apache, PHP y extensiones, MySQL, Composer, Node). Script `deploy.sh` idempotente para el usuario `deploy`: clonar/actualizar, composer install --no-dev, npm build, migraciones, storage:link, permisos de carpetas, cachés (config/route/view), reinicio de servicios. VirtualHost de Apache con HTTPS. Estrategia de respaldo de BD y storage (cron). Checklist de puesta en marcha y rollback.
Criterio: instalación reproducible en servidor limpio siguiendo solo el documento.

## 6. INICIO

Confirma que entendiste el proyecto, resume el plan en tus palabras, hazme las preguntas que tengas y comienza con la FASE 0.

## NOTAS CRÍTICAS

- **`canvas.discardActiveObject()` antes de exportar** — sin esto los handles de selección de Fabric.js aparecen en la imagen.
- **`json_decode()` en `update()`** — el campo llega como string HTTP aunque el cast del model sea `'array'`.
- **IDs de nodos son strings frontend** — no referencian ninguna tabla de la BD.
- **No hay endpoint `/graph`** — el editor no carga datos externos al init. Todo viene del `canvas_json` guardado o empieza vacío.
- **`#icon-palette` con `flex:1; min-height:0`** — evita que el panel tenga altura máxima arbitraria; el scroll es interno.
