<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DiagramProject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DiagramAssemblerController extends Controller
{
    /**
     * Listado paginado de diagramas con su cliente.
     */
    public function index(Request $request): View
    {
        $clientId = $request->integer('client_id') ?: null;
        $user = $request->user();

        // Fase 2b multiusuario. Alcance del listado:
        //  - Con permiso "ver todos" (admin/super-admin): TODOS los diagramas.
        //  - Resto: los propios (dueño) + los COMPARTIDOS conmigo.
        $seeAll = $user->can('diagramas.ver_todos');
        $sharedIds = $seeAll ? [] : $user->sharedDiagramProjects()->pluck('diagram_projects.id')->all();

        $projects = DiagramProject::with('client', 'user')
            ->leftJoin('clients', 'clients.id', '=', 'diagram_projects.client_id')
            ->when(! $seeAll, function ($q) use ($user, $sharedIds) {
                $q->where(function ($sub) use ($user, $sharedIds) {
                    $sub->where('diagram_projects.user_id', $user->id)
                        ->orWhereIn('diagram_projects.id', $sharedIds);
                });
            })
            ->when($clientId, fn ($q) => $q->where('diagram_projects.client_id', $clientId))
            ->orderBy('clients.name')
            ->orderBy('diagram_projects.name')
            ->select('diagram_projects.*')
            ->paginate(24)
            ->withQueryString();

        $clients = Client::orderBy('name')->get();

        return view('admin.assembler.index', compact('projects', 'clients', 'clientId'));
    }

    /**
     * Formulario de creación (seleccionar cliente + nombre del área).
     */
    public function create(): View
    {
        $clients = Client::orderBy('name')->get();

        return view('admin.assembler.create', compact('clients'));
    }

    /**
     * Crea el diagrama y redirige directamente al editor vectorial.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'name'      => 'required|string|max:120',
        ], [
            'client_id.required' => 'Debes seleccionar un cliente.',
            'client_id.exists'   => 'El cliente seleccionado no es válido.',
            'name.required'      => 'El nombre del área / sitio es obligatorio.',
            'name.max'           => 'El nombre no puede superar los 120 caracteres.',
        ]);

        $project = DiagramProject::create([
            'client_id' => $validated['client_id'],
            'user_id'   => Auth::id(), // Fase 1: el creador queda como dueño.
            'name'      => $validated['name'],
            'type'      => 'vectorial',
        ]);

        return redirect()->route('admin.assembler.vectorial', $project);
    }

    /**
     * Editor vectorial standalone (Fabric.js).
     */
    public function vectorialEditor(DiagramProject $project): View
    {
        $this->authorize('view', $project); // Fase 1: solo el dueño abre el editor.

        $iconCatalog = \App\Support\IconCatalog::build();

        // A1: plantillas base servidas como datos (config/shapes.php). A2: se les
        // suman las creadas por el usuario (constructor de Shapes), guardadas en un
        // almacén JSON; si comparten id, la del usuario tiene prioridad.
        $baseTpls = config('shapes.templates', []);
        // Resuelve las imágenes de plantillas base (render='image') con asset() AQUÍ (hay
        // Request), no en el config (asset() en CLI/artisan lanza excepción). Sólo se
        // convierten rutas relativas; las de usuario ya guardan URL absoluta (/storage/…).
        foreach ($baseTpls as &$bt) {
            if (($bt['render'] ?? '') === 'image' && ! empty($bt['image']['url'])) {
                $u = $bt['image']['url'];
                if (! preg_match('#^(https?:)?/#i', $u)) {
                    $bt['image']['url'] = asset('storage/' . ltrim($u, '/'));
                }
            }
        }
        unset($bt);
        $userTpls = $this->loadShapes();               // [id => tpl]
        $merged = array_merge($baseTpls, $userTpls);
        $shapeTemplates = array_values($merged);       // → NE.boot.shapeTemplates (todas)
        $userShapeTemplates = array_values($userTpls); // sólo las del usuario (editables/borrables)

        // V1: agrupa los shapes del usuario por categoría/vendor (para pintar una categoría
        // de paleta por cada una). Sin categoría → "mis-shapes".
        $shapeCats = [];
        foreach ($userTpls as $t) {
            $slug = $t['categoria'] ?? '';
            $slug = $slug === '' ? 'mis-shapes' : $slug;
            $label = $t['categoriaLabel'] ?? '';
            $label = $label === '' ? ucwords(str_replace('-', ' ', $slug)) : $label;
            if (! isset($shapeCats[$slug])) {
                $shapeCats[$slug] = ['label' => $label, 'items' => []];
            }
            $shapeCats[$slug]['items'][] = $t;
        }
        ksort($shapeCats);

        return view('admin.assembler.vectorial', compact('project', 'iconCatalog', 'shapeTemplates', 'userShapeTemplates', 'shapeCats'));
    }

    /**
     * Visor 3D / isométrico (PoC) — lee el mismo canvas_json del diagrama.
     */
    public function iso3d(DiagramProject $project): View
    {
        $this->authorize('view', $project);

        $project->loadMissing('client');

        return view('admin.assembler.iso', compact('project'));
    }

    /**
     * Guarda el estado del canvas (autosave y guardado manual).
     *
     * canvas_json llega como string JSON en el body HTTP; se hace json_decode
     * porque el cast del modelo espera un array PHP.
     */
    public function update(Request $request, DiagramProject $project): JsonResponse
    {
        $this->authorize('update', $project); // Fase 1: solo el dueño (o compartido-editar) guarda.

        $request->validate([
            'canvas_json' => 'required|string',
        ]);

        // Concurrencia optimista: si el cliente manda la versión que conoce y el
        // servidor ya avanzó (otra persona guardó), avisamos con 409 en vez de
        // sobrescribir. `force=1` (elección explícita del usuario) omite el chequeo.
        $force = $request->boolean('force');
        $baseVersion = $request->has('base_version') ? (int) $request->input('base_version') : null;

        if (! $force && $baseVersion !== null && (int) $project->version !== $baseVersion) {
            return response()->json([
                'ok'       => false,
                'conflict' => true,
                'version'  => (int) $project->version,
                'saved_at' => optional($project->updated_at)->toISOString(),
            ], 409);
        }

        $project->update([
            'canvas_json' => json_decode($request->canvas_json, true),
            'version'     => (int) $project->version + 1,
        ]);

        return response()->json([
            'ok'       => true,
            'version'  => (int) $project->version,
            'saved_at' => now()->toISOString(),
        ]);
    }

    /**
     * Concurrencia — Presencia de edición (heartbeat).
     *
     * El editor llama a este endpoint cada ~15s. Registra/renueva la presencia del
     * usuario en el diagrama y devuelve la lista de OTROS usuarios activos en los
     * últimos 30s, para mostrar el aviso "otra persona está editando".
     */
    public function presence(Request $request, DiagramProject $project): JsonResponse
    {
        $this->authorize('view', $project); // quien puede ver, puede anunciar presencia.

        $userId = Auth::id();
        $now = now();

        // Al cerrar/salir, el cliente manda leave=1 para quitarse de inmediato.
        if ($request->boolean('leave')) {
            DB::table('diagram_project_editors')
                ->where('diagram_project_id', $project->id)
                ->where('user_id', $userId)
                ->delete();

            return response()->json(['ok' => true, 'editors' => []]);
        }

        DB::table('diagram_project_editors')->updateOrInsert(
            ['diagram_project_id' => $project->id, 'user_id' => $userId],
            ['name' => (string) Auth::user()->name, 'last_seen_at' => $now, 'updated_at' => $now, 'created_at' => $now],
        );

        // Poda presencias viejas (>60s) del proyecto.
        DB::table('diagram_project_editors')
            ->where('diagram_project_id', $project->id)
            ->where('last_seen_at', '<', $now->copy()->subSeconds(60))
            ->delete();

        // Otros activos en los últimos 30s.
        $others = DB::table('diagram_project_editors')
            ->where('diagram_project_id', $project->id)
            ->where('user_id', '!=', $userId)
            ->where('last_seen_at', '>=', $now->copy()->subSeconds(30))
            ->orderByDesc('last_seen_at')
            ->get(['user_id', 'name'])
            ->map(fn ($r) => ['id' => (int) $r->user_id, 'name' => (string) $r->name])
            ->all();

        return response()->json(['ok' => true, 'editors' => $others]);
    }

    /**
     * Elimina el diagrama.
     */
    public function destroy(DiagramProject $project): RedirectResponse
    {
        $this->authorize('delete', $project); // Fase 1: solo el dueño elimina.

        $project->delete();

        return redirect()->route('admin.assembler.index');
    }

    /**
     * Sube una imagen personalizada (PNG/SVG/JPG) a media/personalizados para
     * usarla en el editor como un elemento más (categoría "Personalizados").
     * Devuelve la clave/nombre/URL para inyectarla en la paleta sin recargar.
     */
    public function uploadCustomIcon(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|file|mimes:png,svg,jpg,jpeg|max:1024', // 1 MB
        ], [
            'image.required' => 'Selecciona una imagen.',
            'image.mimes'    => 'Formato no permitido (usa PNG, SVG o JPG).',
            'image.max'      => 'La imagen no puede superar 1 MB.',
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());

        // Nombre base saneado a [A-Za-z0-9_-], recortado.
        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9_-]+/', '-', $base ?? '');
        $base = trim($base, '-_');
        $base = $base === '' ? 'img' : substr($base, 0, 40);

        $dir = storage_path('app/public/media/personalizados');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        // Evita colisiones de nombre.
        $name = $base;
        $i = 1;
        while (file_exists($dir . '/' . $name . '.' . $ext)) {
            $name = $base . '-' . (++$i);
        }
        $dest = $dir . '/' . $name . '.' . $ext;

        if ($ext === 'svg') {
            // Sanitiza SVG: elimina <script> y atributos on* para evitar XSS.
            $svg = (string) file_get_contents($file->getRealPath());
            $svg = preg_replace('#<script[\s\S]*?</script>#i', '', $svg);
            $svg = preg_replace('/\son\w+\s*=\s*"[^"]*"/i', '', $svg);
            $svg = preg_replace("/\son\w+\s*=\s*'[^']*'/i", '', $svg);
            file_put_contents($dest, $svg);
        } else {
            $file->move($dir, $name . '.' . $ext);
        }

        return response()->json([
            'ok'   => true,
            'key'  => 'custom__' . $name,
            'name' => self::humanizeStem($name),
            'url'  => asset('storage/media/personalizados/' . $name . '.' . $ext),
            'cat'  => 'personalizados',
        ]);
    }

    /**
     * Sube una imagen para usarla como CUERPO de un Shape (A3-B). Se guarda en una
     * carpeta propia (media/shape-assets), separada de "Personalizados", para que las
     * imágenes de shapes NO aparezcan también como nodos. Devuelve sólo nombre y URL.
     */
    public function uploadShapeImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|file|mimes:png,svg,jpg,jpeg|max:1024',
        ], [
            'image.required' => 'Selecciona una imagen.',
            'image.mimes'    => 'Formato no permitido (usa PNG, SVG o JPG).',
            'image.max'      => 'La imagen no puede superar 1 MB.',
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9_-]+/', '-', $base ?? '');
        $base = trim($base, '-_');
        $base = $base === '' ? 'shape' : substr($base, 0, 40);

        $dir = storage_path('app/public/media/shape-assets');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = $base;
        $i = 1;
        while (file_exists($dir . '/' . $name . '.' . $ext)) {
            $name = $base . '-' . (++$i);
        }
        $dest = $dir . '/' . $name . '.' . $ext;

        if ($ext === 'svg') {
            $svg = (string) file_get_contents($file->getRealPath());
            $svg = preg_replace('#<script[\s\S]*?</script>#i', '', $svg);
            $svg = preg_replace('/\son\w+\s*=\s*"[^"]*"/i', '', $svg);
            $svg = preg_replace("/\son\w+\s*=\s*'[^']*'/i", '', $svg);
            file_put_contents($dest, $svg);
        } else {
            $file->move($dir, $name . '.' . $ext);
        }

        return response()->json([
            'ok'   => true,
            'name' => self::humanizeStem($name),
            'url'  => asset('storage/media/shape-assets/' . $name . '.' . $ext),
        ]);
    }

    /**
     * Elimina una imagen personalizada (por su clave custom__<stem>): borra el/los
     * archivo(s) y su etiqueta del sidecar.
     */
    public function deleteCustomIcon(Request $request): JsonResponse
    {
        $request->validate(['key' => 'required|string']);
        $stem = $this->customStem($request->input('key'));
        if ($stem === null) {
            return response()->json(['ok' => false, 'message' => 'Clave no válida.'], 422);
        }

        // B-3: si un Shape usa esta imagen (p. ej. elegida desde "Personalizados"), no la
        // borres o el shape quedaría sin imagen. Avisa cuál la usa.
        $inUse = $this->shapeUsingImage('media/personalizados/' . $stem . '.');
        if ($inUse !== null) {
            return response()->json(['ok' => false, 'message' => 'No se puede eliminar: la usa el shape "' . $inUse . '". Elimina ese shape primero.'], 409);
        }

        $dir = storage_path('app/public/media/personalizados');
        $removed = 0;
        foreach ((glob($dir . '/' . $stem . '.*') ?: []) as $path) {
            if (is_file($path) && @unlink($path)) {
                $removed++;
            }
        }

        $labels = $this->loadLabels();
        if (array_key_exists($stem, $labels)) {
            unset($labels[$stem]);
            $this->saveLabels($labels);
        }

        return response()->json(['ok' => true, 'key' => 'custom__' . $stem, 'removed' => $removed]);
    }

    /**
     * Renombra SÓLO el nombre visible de una imagen personalizada. La clave y el
     * archivo NO cambian, para no romper diagramas que ya usan ese elemento.
     */
    public function renameCustomIcon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key'  => 'required|string',
            'name' => 'required|string|max:60',
        ], [
            'name.required' => 'El nombre no puede quedar vacío.',
            'name.max'      => 'El nombre no puede superar los 60 caracteres.',
        ]);

        $stem = $this->customStem($data['key']);
        if ($stem === null) {
            return response()->json(['ok' => false, 'message' => 'Clave no válida.'], 422);
        }

        $dir = storage_path('app/public/media/personalizados');
        if (empty(glob($dir . '/' . $stem . '.*') ?: [])) {
            return response()->json(['ok' => false, 'message' => 'La imagen no existe.'], 404);
        }

        $name = trim(preg_replace('/\s+/', ' ', strip_tags($data['name'])) ?? '');
        $name = $name === '' ? self::humanizeStem($stem) : $name;

        $labels = $this->loadLabels();
        $labels[$stem] = $name;
        $this->saveLabels($labels);

        return response()->json(['ok' => true, 'key' => 'custom__' . $stem, 'name' => $name]);
    }

    /** Extrae y sanea el "stem" de una clave custom__<stem>; null si no es válida. */
    private function customStem(?string $key): ?string
    {
        $key = (string) $key;
        if (strpos($key, 'custom__') !== 0) {
            return null;
        }
        $stem = preg_replace('/[^A-Za-z0-9_-]+/', '', substr($key, strlen('custom__')));

        return ($stem === null || $stem === '') ? null : $stem;
    }

    /** Lee el sidecar de nombres visibles. @return array<string,string> */
    private function loadLabels(): array
    {
        $f = storage_path('app/public/media/personalizados/_labels.json');
        if (! is_file($f)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($f), true);

        return is_array($data) ? $data : [];
    }

    /** Guarda el sidecar de nombres visibles. @param array<string,string> $labels */
    private function saveLabels(array $labels): void
    {
        $dir = storage_path('app/public/media/personalizados');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        file_put_contents(
            $dir . '/_labels.json',
            json_encode($labels, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    private static function humanizeStem(string $s): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $s));
    }

    /*
    |--------------------------------------------------------------------------
    | A2 — Constructor de Shapes: guardar / eliminar plantillas del usuario
    |--------------------------------------------------------------------------
    | Las plantillas creadas desde la UI se guardan en un almacén JSON
    | (storage/app/shape-templates.json). Son ADITIVAS a las de config/shapes.php;
    | los ids base (semilla) no se pueden sobreescribir ni borrar desde aquí.
    */

    /** Crea o actualiza una plantilla de Shape del usuario. */
    public function saveShapeTemplate(Request $request): JsonResponse
    {
        // A3-B: los campos procedurales pasan a ser opcionales; según `render` se valida y
        // construye una plantilla PROCEDURAL (cuerpo dibujado) o de IMAGEN (SVG/PNG).
        $data = $request->validate([
            'id'         => 'nullable|string|max:60',        // presente = edición
            'label'      => 'required|string|max:60',
            'shortLabel' => 'nullable|string|max:40',
            'render'     => 'nullable|in:procedural,image',
            'categoria'      => 'nullable|string|max:40', // V1: categoría/vendor (slug)
            'categoriaLabel' => 'nullable|string|max:40',
            'allowFloating' => 'nullable|boolean',
            'body'       => 'nullable|array',
            'body.w'     => 'nullable|numeric|min:24|max:2000',
            'body.h'     => 'nullable|numeric|min:16|max:1200',
            'body.radius' => 'nullable|numeric|min:0|max:40',
            'body.fill'  => 'nullable|string|max:9',
            'body.stroke' => 'nullable|string|max:9',
            'accent'     => 'nullable|string|max:9',
            'port'       => 'nullable|array',
            'port.fill'  => 'nullable|string|max:9',
            'port.stroke' => 'nullable|string|max:9',
            'port.radius' => 'nullable|numeric|min:0|max:8',
            'labelStyle' => 'nullable|array',
            'labelStyle.fill' => 'nullable|string|max:9',
            'layout'     => 'nullable|in:grid,stack',
            'decor'      => 'nullable|array',
            // Imagen (render='image')
            'image'            => 'nullable|array',
            'image.url'        => 'nullable|string|max:2048',
            'image.naturalW'   => 'nullable|numeric',
            'image.naturalH'   => 'nullable|numeric',
            'connectionPoints' => 'nullable|array|max:64',
            'connectionPoints.*.id' => 'nullable|string|max:40',
            'connectionPoints.*.rx' => 'nullable|numeric',
            'connectionPoints.*.ry' => 'nullable|numeric',
        ], [
            'label.required' => 'Ponle un nombre a la plantilla.',
        ]);

        $render = (($data['render'] ?? 'procedural') === 'image') ? 'image' : 'procedural';
        $baseIds = array_keys(config('shapes.templates', []));
        $store = $this->loadShapes();

        // Id: en edición se conserva; al crear se genera un slug único (sin chocar
        // con las plantillas base ni con otras del usuario).
        $incomingId = $this->slugify((string) ($data['id'] ?? ''));
        $isEdit = $incomingId !== '' && isset($store[$incomingId]);
        if ($isEdit) {
            $id = $incomingId; // edición de una del usuario
        } else {
            $id = $this->uniqueShapeId($this->slugify($data['label']) ?: 'shape', $baseIds, $store);
        }

        // No permitir pisar una plantilla base (semilla).
        if (in_array($id, $baseIds, true)) {
            $id = $this->uniqueShapeId($id, $baseIds, $store);
        }

        $hex = fn ($v, $fallback) => $this->sanitizeHex($v, $fallback);
        $body = $data['body'] ?? [];

        // V1: categoría/vendor (slug + etiqueta). Vacío = "mis-shapes" por defecto.
        $catSlug = $this->slugify((string) ($data['categoria'] ?? ''));
        if ($catSlug === '') {
            $catSlug = 'mis-shapes';
        }
        $catLabel = trim(strip_tags((string) ($data['categoriaLabel'] ?? '')));
        if ($catLabel === '') {
            $catLabel = self::humanizeStem($catSlug);
        }

        if ($render === 'image') {
            // Sólo se aceptan imágenes servidas por la propia app (storage/…), no URLs externas.
            $imgUrl = trim((string) ($data['image']['url'] ?? ''));
            if ($imgUrl === '' || strpos($imgUrl, '/storage/') === false) {
                return response()->json(['ok' => false, 'message' => 'Falta una imagen válida (sube o elige una).'], 422);
            }
            $pts = [];
            foreach (($data['connectionPoints'] ?? []) as $i => $p) {
                if (! is_array($p)) {
                    continue;
                }
                $rx = max(-0.5, min(0.5, (float) ($p['rx'] ?? 0)));
                $ry = max(-0.5, min(0.5, (float) ($p['ry'] ?? 0)));
                $pts[] = ['id' => (string) ($p['id'] ?? ('c' . $i)), 'rx' => $rx, 'ry' => $ry];
            }
            $img = ['url' => $imgUrl];
            if (! empty($data['image']['naturalW'])) {
                $img['naturalW'] = (int) round($data['image']['naturalW']);
            }
            if (! empty($data['image']['naturalH'])) {
                $img['naturalH'] = (int) round($data['image']['naturalH']);
            }
            $tpl = [
                'id'         => $id,
                'label'      => trim($data['label']),
                'shortLabel' => trim($data['shortLabel'] ?? '') ?: trim($data['label']),
                'aspect'     => 'variable',
                'render'     => 'image',
                'image'      => $img,
                'body'       => [
                    'w' => (int) max(24, min(2000, (int) round($body['w'] ?? 160))),
                    'h' => (int) max(16, min(1200, (int) round($body['h'] ?? 120))),
                ],
                'labelStyle' => ['fill' => $hex($data['labelStyle']['fill'] ?? '#0f172a', '#0f172a')],
                'connectionPoints' => $pts,
                'categoria' => $catSlug,
                'categoriaLabel' => $catLabel,
                'allowFloating' => (bool) ($data['allowFloating'] ?? true),
            ];
        } else {
            $layout = ($data['layout'] ?? 'grid') === 'stack' ? 'stack' : 'grid';
            $decorIn = $data['decor'] ?? [];
            if ($layout === 'stack') {
                $members = (int) max(2, min(8, (int) ($decorIn['members'] ?? 3)));
                $ppm = (int) max(1, min(48, (int) ($decorIn['portsPerMember'] ?? 12)));
                $rpm = (int) max(1, min(4, (int) ($decorIn['portRowsPerMember'] ?? 1)));
                $decor = [
                    'members' => $members, 'portsPerMember' => $ppm, 'portRowsPerMember' => $rpm,
                    'portRows' => 1, 'portCount' => $members * $ppm,
                ];
            } else {
                $rows = (int) max(1, min(6, (int) ($decorIn['portRows'] ?? 2)));
                $count = (int) max(1, min(96, (int) ($decorIn['portCount'] ?? 24)));
                $decor = ['portRows' => $rows, 'portCount' => $count, 'portsAsDrawing' => true];
            }
            $port = $data['port'] ?? [];
            $tpl = [
                'id'         => $id,
                'label'      => trim($data['label']),
                'shortLabel' => trim($data['shortLabel'] ?? '') ?: trim($data['label']),
                'aspect'     => 'variable',
                'render'     => 'procedural',
                'body'       => [
                    'w'      => (int) max(60, min(1200, (int) round($body['w'] ?? 300))),
                    'h'      => (int) max(24, min(600, (int) round($body['h'] ?? 74))),
                    'fill'   => $hex($body['fill'] ?? '#1f2937', '#1f2937'),
                    'stroke' => $hex($body['stroke'] ?? '#0b1220', '#0b1220'),
                    'radius' => (float) ($body['radius'] ?? 8),
                ],
                'accent'     => $hex($data['accent'] ?? '#14b8a6', '#14b8a6'),
                'decor'      => $decor,
                'port'       => [
                    'fill'   => $hex($port['fill'] ?? '#0b1a2b', '#0b1a2b'),
                    'stroke' => $hex($port['stroke'] ?? '#38bdf8', '#38bdf8'),
                    'radius' => (float) ($port['radius'] ?? 2),
                ],
                'labelStyle' => ['fill' => $hex($data['labelStyle']['fill'] ?? '#0f172a', '#0f172a')],
                'connectionPoints' => [],
                'categoria' => $catSlug,
                'categoriaLabel' => $catLabel,
                'allowFloating' => (bool) ($data['allowFloating'] ?? true),
            ];
        }

        $store[$id] = $tpl;
        $this->saveShapes($store);

        return response()->json(['ok' => true, 'template' => $tpl, 'created' => ! $isEdit]);
    }

    /** Elimina una plantilla de Shape del usuario (las base no se tocan). */
    public function deleteShapeTemplate(Request $request): JsonResponse
    {
        $request->validate(['id' => 'required|string|max:60']);
        $id = $this->slugify($request->input('id'));
        $baseIds = array_keys(config('shapes.templates', []));
        if (in_array($id, $baseIds, true)) {
            return response()->json(['ok' => false, 'message' => 'Las plantillas base no se pueden eliminar.'], 422);
        }
        $store = $this->loadShapes();
        if (! isset($store[$id])) {
            return response()->json(['ok' => false, 'message' => 'La plantilla no existe.'], 404);
        }
        $tpl = $store[$id];
        unset($store[$id]);
        $this->saveShapes($store);

        // B-3: limpia la imagen huérfana en shape-assets si ya no la usa ninguna plantilla.
        if (($tpl['render'] ?? '') === 'image' && ! empty($tpl['image']['url'])) {
            $url = str_replace('\\', '/', $tpl['image']['url']);
            if (strpos($url, 'media/shape-assets/') !== false) {
                $fname = basename((string) (parse_url($url, PHP_URL_PATH) ?: $url));
                if ($fname !== '' && $this->shapeUsingImage('media/shape-assets/' . $fname) === null) {
                    $f = storage_path('app/public/media/shape-assets/' . $fname);
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }
            }
        }

        return response()->json(['ok' => true, 'id' => $id]);
    }

    /**
     * ¿Alguna plantilla (base o de usuario) usa una imagen cuyo URL contiene $needle?
     * Devuelve la etiqueta de la primera que la use, o null. (B-3: evitar huérfanos.)
     */
    private function shapeUsingImage(string $needle): ?string
    {
        $needle = ltrim($needle, '/');
        $all = array_merge(array_values(config('shapes.templates', [])), array_values($this->loadShapes()));
        foreach ($all as $t) {
            if (($t['render'] ?? '') === 'image' && ! empty($t['image']['url'])) {
                if (strpos(str_replace('\\', '/', $t['image']['url']), $needle) !== false) {
                    return $t['label'] ?? ($t['id'] ?? 'shape');
                }
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | V2 — Packs de vendor: exportar / importar una categoría completa
    |--------------------------------------------------------------------------
    | Un "pack" es un JSON con las plantillas de una categoría y sus imágenes
    | embebidas en base64, para compartir librerías entre instalaciones.
    */

    /** Exporta una categoría de shapes del usuario como pack (JSON con imágenes embebidas). */
    public function exportShapeCategory(Request $request): JsonResponse
    {
        $request->validate(['categoria' => 'required|string|max:40']);
        $slug = $this->slugify($request->input('categoria'));
        $slug = $slug === '' ? 'mis-shapes' : $slug;

        $store = $this->loadShapes();
        $label = self::humanizeStem($slug);
        $items = [];
        foreach ($store as $t) {
            $tcat = ($t['categoria'] ?? '') === '' ? 'mis-shapes' : $t['categoria'];
            if ($tcat !== $slug) {
                continue;
            }
            $label = $t['categoriaLabel'] ?? $label;
            $exp = $t;
            unset($exp['id'], $exp['categoria'], $exp['categoriaLabel']); // se re-asignan al importar
            if (($t['render'] ?? '') === 'image' && ! empty($t['image']['url'])) {
                $embed = $this->embedImageFromUrl($t['image']['url']);
                if ($embed === null) {
                    continue; // sin imagen legible → se omite
                }
                $exp['image'] = ['ext' => $embed['ext'], 'data' => $embed['data']];
                if (! empty($t['image']['naturalW'])) {
                    $exp['image']['naturalW'] = (int) $t['image']['naturalW'];
                }
                if (! empty($t['image']['naturalH'])) {
                    $exp['image']['naturalH'] = (int) $t['image']['naturalH'];
                }
            }
            $items[] = $exp;
        }
        if (empty($items)) {
            return response()->json(['ok' => false, 'message' => 'La categoría no tiene shapes para exportar.'], 404);
        }

        return response()->json([
            'ok'   => true,
            'pack' => [
                'kind' => 'ne-shape-pack', 'version' => 1,
                'category' => ['slug' => $slug, 'label' => $label],
                'templates' => $items,
            ],
        ]);
    }

    /** Importa un pack (JSON): crea la categoría, guarda imágenes y registra las plantillas. */
    public function importShapePack(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pack' => 'required|array',
            'pack.templates' => 'required|array|max:300',
            'pack.category' => 'nullable|array',
        ]);
        $pack = $data['pack'];
        $catSlug = $this->slugify((string) ($pack['category']['slug'] ?? ''));
        $catSlug = $catSlug === '' ? 'importados' : $catSlug;
        $catLabel = trim(strip_tags((string) ($pack['category']['label'] ?? ''))) ?: self::humanizeStem($catSlug);

        $baseIds = array_keys(config('shapes.templates', []));
        $store = $this->loadShapes();
        $hex = fn ($v, $fb) => $this->sanitizeHex($v, $fb);
        $created = [];

        foreach ($pack['templates'] as $t) {
            if (! is_array($t)) {
                continue;
            }
            $label = trim((string) ($t['label'] ?? 'Shape')) ?: 'Shape';
            $id = $this->uniqueShapeId($this->slugify($label) ?: 'shape', $baseIds, $store);
            $render = (($t['render'] ?? 'procedural') === 'image') ? 'image' : 'procedural';
            $common = [
                'id' => $id, 'label' => $label,
                'shortLabel' => trim((string) ($t['shortLabel'] ?? '')) ?: $label,
                'aspect' => 'variable', 'render' => $render,
                'categoria' => $catSlug, 'categoriaLabel' => $catLabel,
                'labelStyle' => ['fill' => $hex($t['labelStyle']['fill'] ?? '#0f172a', '#0f172a')],
                'allowFloating' => (bool) ($t['allowFloating'] ?? true),
            ];

            if ($render === 'image') {
                $img = $t['image'] ?? [];
                $ext = strtolower((string) ($img['ext'] ?? 'svg'));
                if (! in_array($ext, ['png', 'svg', 'jpg', 'jpeg'], true)) {
                    continue;
                }
                $raw = base64_decode((string) ($img['data'] ?? ''), true);
                if ($raw === false || strlen($raw) === 0 || strlen($raw) > 1024 * 1024) {
                    continue; // vacío o > 1 MB
                }
                $dir = storage_path('app/public/media/shape-assets');
                if (! is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $name = $id;
                $i = 1;
                while (file_exists($dir . '/' . $name . '.' . $ext)) {
                    $name = $id . '-' . (++$i);
                }
                $dest = $dir . '/' . $name . '.' . $ext;
                if ($ext === 'svg') {
                    $svg = (string) $raw;
                    $svg = preg_replace('#<script[\s\S]*?</script>#i', '', $svg);
                    $svg = preg_replace('/\son\w+\s*=\s*"[^"]*"/i', '', $svg);
                    $svg = preg_replace("/\son\w+\s*=\s*'[^']*'/i", '', $svg);
                    file_put_contents($dest, $svg);
                } else {
                    file_put_contents($dest, $raw);
                }
                $imgOut = ['url' => asset('storage/media/shape-assets/' . $name . '.' . $ext)];
                if (! empty($img['naturalW'])) {
                    $imgOut['naturalW'] = (int) round($img['naturalW']);
                }
                if (! empty($img['naturalH'])) {
                    $imgOut['naturalH'] = (int) round($img['naturalH']);
                }
                $pts = [];
                foreach (($t['connectionPoints'] ?? []) as $j => $p) {
                    if (! is_array($p)) {
                        continue;
                    }
                    $pts[] = ['id' => (string) ($p['id'] ?? ('c' . $j)), 'rx' => max(-0.5, min(0.5, (float) ($p['rx'] ?? 0))), 'ry' => max(-0.5, min(0.5, (float) ($p['ry'] ?? 0)))];
                }
                $tpl = array_merge($common, [
                    'image' => $imgOut,
                    'body' => [
                        'w' => (int) max(24, min(2000, (int) round($t['body']['w'] ?? 160))),
                        'h' => (int) max(16, min(1200, (int) round($t['body']['h'] ?? 120))),
                    ],
                    'connectionPoints' => $pts,
                ]);
            } else {
                $body = $t['body'] ?? [];
                $decorIn = $t['decor'] ?? [];
                if (! empty($decorIn['members']) && (int) $decorIn['members'] > 1) {
                    $members = (int) max(2, min(8, (int) $decorIn['members']));
                    $ppm = (int) max(1, min(48, (int) ($decorIn['portsPerMember'] ?? 12)));
                    $rpm = (int) max(1, min(4, (int) ($decorIn['portRowsPerMember'] ?? 1)));
                    $decor = ['members' => $members, 'portsPerMember' => $ppm, 'portRowsPerMember' => $rpm, 'portRows' => 1, 'portCount' => $members * $ppm];
                } else {
                    $rows = (int) max(1, min(6, (int) ($decorIn['portRows'] ?? 2)));
                    $cnt = (int) max(1, min(96, (int) ($decorIn['portCount'] ?? 24)));
                    $decor = ['portRows' => $rows, 'portCount' => $cnt, 'portsAsDrawing' => true];
                }
                $port = $t['port'] ?? [];
                $tpl = array_merge($common, [
                    'body' => [
                        'w' => (int) max(60, min(1200, (int) round($body['w'] ?? 300))),
                        'h' => (int) max(24, min(600, (int) round($body['h'] ?? 74))),
                        'fill' => $hex($body['fill'] ?? '#1f2937', '#1f2937'),
                        'stroke' => $hex($body['stroke'] ?? '#0b1220', '#0b1220'),
                        'radius' => (float) ($body['radius'] ?? 8),
                    ],
                    'accent' => $hex($t['accent'] ?? '#14b8a6', '#14b8a6'),
                    'decor' => $decor,
                    'port' => ['fill' => $hex($port['fill'] ?? '#0b1a2b', '#0b1a2b'), 'stroke' => $hex($port['stroke'] ?? '#38bdf8', '#38bdf8'), 'radius' => (float) ($port['radius'] ?? 2)],
                    'connectionPoints' => [],
                ]);
            }
            $store[$id] = $tpl;
            $created[] = $tpl;
        }

        if (empty($created)) {
            return response()->json(['ok' => false, 'message' => 'El pack no contiene shapes válidos.'], 422);
        }
        $this->saveShapes($store);

        return response()->json(['ok' => true, 'category' => ['slug' => $catSlug, 'label' => $catLabel], 'templates' => $created, 'count' => count($created)]);
    }

    /** Lee un archivo de imagen (desde su URL de la app) y lo devuelve como base64 + ext. */
    private function embedImageFromUrl(string $url): ?array
    {
        $path = parse_url(str_replace('\\', '/', $url), PHP_URL_PATH) ?: $url;
        $pos = strpos($path, 'media/');
        if ($pos === false) {
            return null;
        }
        $rel = substr($path, $pos); // media/…
        $file = storage_path('app/public/' . $rel);
        if (! is_file($file)) {
            return null;
        }

        return ['ext' => strtolower(pathinfo($file, PATHINFO_EXTENSION)), 'data' => base64_encode((string) file_get_contents($file))];
    }

    /** @return array<string,array<string,mixed>> */
    private function loadShapes(): array
    {
        $f = storage_path('app/shape-templates.json');
        if (! is_file($f)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($f), true);
        if (! is_array($data)) {
            return [];
        }
        // Reindexa por id por si el archivo llegara como lista.
        $out = [];
        foreach ($data as $k => $v) {
            if (is_array($v) && ! empty($v['id'])) {
                $out[$v['id']] = $v;
            } elseif (is_array($v) && is_string($k)) {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    /** @param array<string,array<string,mixed>> $store */
    private function saveShapes(array $store): void
    {
        $f = storage_path('app/shape-templates.json');
        if (! is_dir(dirname($f))) {
            @mkdir(dirname($f), 0775, true);
        }
        file_put_contents($f, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function slugify(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';

        return trim($s, '-');
    }

    /**
     * @param array<int,string> $baseIds
     * @param array<string,mixed> $store
     */
    private function uniqueShapeId(string $base, array $baseIds, array $store): string
    {
        $base = $base === '' ? 'shape' : $base;
        $id = $base;
        $i = 1;
        while (in_array($id, $baseIds, true) || isset($store[$id])) {
            $id = $base . '-' . (++$i);
        }

        return $id;
    }

    private function sanitizeHex(?string $v, string $fallback): string
    {
        $v = trim((string) $v);

        return preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : $fallback;
    }
}
