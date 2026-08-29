<x-admin-layout title="Diagramas de red" :breadcrumbs="[['name' => 'Diagramas']]">

    <div x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }" @keydown.escape.window="open = false">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Diagramas de red</h1>
                <p class="text-sm text-gray-500">Editor visual de diagramas de red por cliente y área.</p>
            </div>
            @can('diagramas.crear')
                <button type="button" @click="open = true"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition">
                    <i class="ri-add-line"></i>
                    Nuevo diagrama
                </button>
            @endcan
        </div>

        @if ($clients->isNotEmpty())
            <form method="GET" action="{{ route('admin.assembler.index') }}" class="mb-5 flex items-center gap-2">
                <label for="client_filter" class="text-xs font-semibold text-gray-500 uppercase">Filtrar por cliente</label>
                <select name="client_id" id="client_filter" onchange="this.form.submit()"
                    class="border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todos los clientes</option>
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}" @selected($clientId == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @if ($clientId)
                    <a href="{{ route('admin.assembler.index') }}" class="text-xs text-gray-500 hover:text-gray-700">Quitar filtro</a>
                @endif
            </form>
        @endif

        @if ($projects->isEmpty())
            <div class="bg-white border border-dashed border-gray-300 rounded-xl p-12 text-center">
                <i class="ri-node-tree text-4xl text-gray-300"></i>
                <p class="mt-3 text-sm text-gray-500">
                    {{ $clientId ? 'Este cliente aún no tiene diagramas.' : 'Aún no hay diagramas. Crea el primero para empezar.' }}
                </p>
                @can('diagramas.crear')
                    <button type="button" @click="open = true"
                        class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition">
                        <i class="ri-add-line"></i>
                        Nuevo diagrama
                    </button>
                @endcan
            </div>
        @else
            @php $grouped = $projects->getCollection()->groupBy(fn ($p) => $p->client->name ?? '—'); @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach ($grouped as $clientName => $items)
                    <div class="col-span-full flex items-center gap-2 mt-4 first:mt-0 pb-1 border-b border-gray-200">
                        <i class="ri-building-2-line text-gray-400"></i>
                        <h2 class="font-semibold text-gray-700">{{ $clientName }}</h2>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">{{ count($items) }}</span>
                    </div>

                    @foreach ($items as $project)
                        <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col hover:shadow-md transition">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold text-gray-900 leading-tight">{{ $project->name }}</div>
                                <span class="shrink-0 text-[10px] uppercase tracking-wide px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600">
                                    {{ $project->type }}
                                </span>
                            </div>
                            <div class="mt-1 text-xs text-gray-400">
                                Actualizado {{ $project->updated_at?->diffForHumans() }}
                            </div>

                            @if ($project->user_id !== auth()->id())
                                @php $mine = $project->sharePermissionFor(auth()->user()); @endphp
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">
                                        <i class="ri-user-line"></i> {{ $project->user->name ?? 'Sin dueño' }}
                                    </span>
                                    @if ($mine === 'edit')
                                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">Compartido · editar</span>
                                    @elseif ($mine === 'view')
                                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-sky-50 text-sky-700">Compartido · ver</span>
                                    @endif
                                </div>
                            @endif

                            <div class="flex gap-2 mt-4">
                                <a href="{{ route('admin.assembler.vectorial', $project) }}"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 h-9 px-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg transition">
                                    <i class="ri-pencil-ruler-2-line"></i>
                                    Abrir editor
                                </a>
                                <a href="{{ route('admin.assembler.iso', $project) }}" target="_blank"
                                    class="h-9 w-9 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg transition"
                                    title="Ver en 3D (isométrico)">
                                    <i class="ri-box-3-line"></i>
                                </a>
                                @can('share', $project)
                                    <button type="button"
                                        onclick="Livewire.dispatch('diagram-share:open', { projectId: {{ $project->id }} })"
                                        class="h-9 w-9 inline-flex items-center justify-center bg-indigo-50 hover:bg-indigo-100 text-indigo-600 rounded-lg transition"
                                        title="Compartir">
                                        <i class="ri-share-line"></i>
                                    </button>
                                @endcan
                                @can('delete', $project)
                                    <form method="POST" action="{{ route('admin.assembler.destroy', $project) }}"
                                        onsubmit="return confirm('¿Eliminar el diagrama «{{ $project->name }}»? Esta acción no se puede deshacer.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="h-9 w-9 inline-flex items-center justify-center bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition"
                                            title="Eliminar">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>

            <div class="mt-6">
                {{ $projects->links() }}
            </div>
        @endif

        {{-- ── Modal: Nuevo diagrama ────────────────────────────────────── --}}
        <div x-show="open" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none">
            <div class="absolute inset-0 bg-gray-900/50" @click="open = false"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                @click.stop>
                <div class="flex items-start justify-between mb-1">
                    <h2 class="text-lg font-bold text-gray-900">Nuevo diagrama de red</h2>
                    <button type="button" @click="open = false" class="text-gray-400 hover:text-gray-600">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <p class="text-sm text-gray-500 mb-5">Selecciona el cliente y nombra el área, sitio o edificio a diagramar.</p>

                @if ($clients->isEmpty())
                    <div class="mb-5 p-4 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
                        No hay clientes registrados todavía. Necesitas al menos un cliente para crear un diagrama.
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.assembler.store') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="client_id" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Cliente *</label>
                        <select name="client_id" id="client_id" required
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">— Seleccionar cliente —</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected((old('client_id') ?? $clientId) == $client->id)>{{ $client->name }}</option>
                            @endforeach
                        </select>
                        @error('client_id')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="name" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Área / Sitio / Edificio *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="120"
                            placeholder="Ej: Lobby Planta Baja, Sala de Servidores, Edificio Norte"
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-3 pt-1">
                        <button type="button" @click="open = false"
                            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Cancelar</button>
                        <button type="submit" @disabled($clients->isEmpty())
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium rounded-lg transition">
                            Crear y abrir editor
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Modal: Compartir diagrama (Livewire, Fase 2b) ────────────── --}}
        <livewire:admin.diagram-share />

    </div>

</x-admin-layout>
