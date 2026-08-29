# 01 — Backend: Rutas, Controlador, Modelo, Migración

> Módulo autónomo. Solo depende de `clients` y `diagram_projects`.

---

## 1. Rutas (`routes/admin.php`)

Todas bajo middleware `auth`. Prefijo `/admin` implícito del grupo.

```php
use App\Http\Controllers\Admin\DiagramAssemblerController;

Route::get('/assembler',                     [DiagramAssemblerController::class, 'index'])          ->name('assembler.index');
Route::get('/assembler/create',              [DiagramAssemblerController::class, 'create'])         ->name('assembler.create');
Route::post('/assembler',                    [DiagramAssemblerController::class, 'store'])          ->name('assembler.store');
Route::get('/assembler/{project}/vectorial', [DiagramAssemblerController::class, 'vectorialEditor'])->name('assembler.vectorial');
Route::put('/assembler/{project}',           [DiagramAssemblerController::class, 'update'])         ->name('assembler.update');
Route::delete('/assembler/{project}',        [DiagramAssemblerController::class, 'destroy'])        ->name('assembler.destroy');
```

**Total: 6 rutas.** El parámetro `{project}` usa route model binding sobre `DiagramProject`.

---

## 2. Controlador: `DiagramAssemblerController`

Archivo: `app/Http/Controllers/Admin/DiagramAssemblerController.php`  
Dependencias: solo `Client` y `DiagramProject`.

### 2.1 `index()`
```
GET /admin/assembler
```
- `DiagramProject::with('client')->latest()->paginate(24)`
- Vista: `admin.assembler.index`
- Variables: `$projects`

### 2.2 `create()`
```
GET /admin/assembler/create
```
- Vista: `admin.assembler.create`
- Variables: `$clients = Client::orderBy('name')->get()`

### 2.3 `store(Request $request)`
```
POST /admin/assembler
```
- Validación:
  - `name` → required, string, max:120 *(nombre del área/sitio/edificio)*
  - `client_id` → required, exists:clients,id
- Crea `DiagramProject` con `type = 'vectorial'` fijo
- Redirect → `assembler.vectorial` (abre el editor recién creado)

### 2.4 `vectorialEditor(DiagramProject $project)`
```
GET /admin/assembler/{project}/vectorial
```
- Vista: `admin.assembler.vectorial`
- Variables: `$project` (con `client_id`, `name`, `canvas_json`)

### 2.5 `update(Request $request, DiagramProject $project)`
```
PUT /admin/assembler/{project}
```
- Validación: `canvas_json` → required, string
- El campo llega como **string JSON** desde el body HTTP → se hace `json_decode()` antes de guardar
- Respuesta: `{'ok': true, 'saved_at': 'ISO8601'}`
- Usado por el autosave (cada 30s) y por el guardado manual (Ctrl+S)

### 2.6 `destroy(DiagramProject $project)`
```
DELETE /admin/assembler/{project}
```
- `$project->delete()` → redirect `assembler.index`

---

## 3. Modelo: `DiagramProject`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagramProject extends Model
{
    protected $fillable = ['client_id', 'name', 'type', 'canvas_json'];

    protected $casts = ['canvas_json' => 'array'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
```

**Campos:**

| Campo | Tipo | Descripción |
|---|---|---|
| `client_id` | FK requerida | Cliente propietario del diagrama |
| `name` | string(120) | Nombre del área, sitio o edificio (ej: "Lobby Planta Baja", "Campus Norte") |
| `type` | enum | Siempre `'vectorial'` en este módulo |
| `canvas_json` | longText (cast array) | Estado completo del canvas en formato JSON v3.0 |

---

## 4. Modelo relacionado: `Client`

```php
// Solo campos relevantes para el módulo
protected $fillable = ['name', 'description'];

// El módulo no agrega relaciones al modelo Client
// DiagramProject::with('client') resuelve la relación desde el lado del proyecto
```

---

## 5. Migración

```php
Schema::create('diagram_projects', function (Blueprint $table) {
    $table->id();
    $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
    $table->string('name');                              // área / sitio / edificio
    $table->enum('type', ['png','vectorial'])->default('vectorial');
    $table->longText('canvas_json')->nullable();
    $table->timestamps();
});
```

**Nota sobre `cascadeOnDelete`:** si se elimina un cliente, se eliminan también todos sus diagramas. Esta es la política correcta para un módulo autónomo sin dependencias externas.

---

## 6. Notas de implementación

- **No se importan** `Switche`, `SwitcheConnection`, `UploadBatch` ni ningún otro modelo. El controlador solo usa `Client` y `DiagramProject`.
- **No existe** endpoint `/graph` ni `/library` ni `/autolayout`. El editor vectorial es completamente client-side; no necesita datos dinámicos de la BD más allá del `canvas_json` guardado.
- El campo `name` del diagrama **no es el nombre del proyecto en general** — es el nombre del área específica que se está diagramando (ej: "Piso 3 Torre A", "Sala de Servidores").
