<div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Clientes</h1>
            <p class="text-sm text-gray-500">Gestiona los clientes a los que pertenecen los diagramas.</p>
        </div>
        @can('clientes.crear')
            <button type="button" wire:click="create"
                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition">
                <i class="ri-add-line"></i>
                Nuevo cliente
            </button>
        @endcan
    </div>

    @if (session('status'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3500)" x-transition
            class="mb-4 flex items-center gap-2 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800">
            <i class="ri-checkbox-circle-line"></i> {{ session('status') }}
        </div>
    @endif

    {{-- Buscador en vivo --}}
    <div class="mb-4 relative max-w-sm">
        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Buscar por nombre o descripción…"
            class="w-full pl-9 pr-3 py-2 border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
        <div wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">
            <i class="ri-loader-4-line animate-spin"></i>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="text-left font-semibold px-4 py-3">Nombre</th>
                    <th class="text-left font-semibold px-4 py-3">Descripción</th>
                    <th class="text-center font-semibold px-4 py-3">Diagramas</th>
                    <th class="text-left font-semibold px-4 py-3">Actualizado</th>
                    <th class="text-right font-semibold px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($clients as $client)
                    <tr wire:key="client-{{ $client->id }}" class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                @if ($client->logo_path)
                                    <img src="{{ asset('storage/' . $client->logo_path) }}" class="h-7 w-7 object-contain rounded bg-white border border-gray-100">
                                @endif
                                <span class="font-medium text-gray-900">{{ $client->name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $client->description ?: '—' }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center justify-center min-w-[28px] px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600 text-xs">
                                {{ $client->diagram_projects_count }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-400 text-xs">{{ $client->updated_at?->diffForHumans() }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @can('clientes.editar')
                                    <button type="button" wire:click="edit({{ $client->id }})" title="Editar"
                                        class="h-8 w-8 inline-flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg transition">
                                        <i class="ri-pencil-line"></i>
                                    </button>
                                @endcan
                                @can('clientes.eliminar')
                                    <button type="button" wire:click="confirmDelete({{ $client->id }})" title="Eliminar"
                                        class="h-8 w-8 inline-flex items-center justify-center bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                @endcan
                                @cannot('clientes.editar')
                                    @cannot('clientes.eliminar')
                                        <span class="text-gray-300 text-xs">—</span>
                                    @endcannot
                                @endcannot
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-gray-400">
                            @if ($search)
                                No se encontraron clientes para «{{ $search }}».
                            @else
                                Aún no hay clientes. Crea el primero con «Nuevo cliente».
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $clients->links() }}
    </div>

    {{-- ── Modal crear / editar ─────────────────────────────────────────── --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-gray-900/50" wire:click="$set('showForm', false)"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
                <div class="flex items-start justify-between mb-5">
                    <h2 class="text-lg font-bold text-gray-900">{{ $editing ? 'Editar cliente' : 'Nuevo cliente' }}</h2>
                    <button type="button" wire:click="$set('showForm', false)" class="text-gray-400 hover:text-gray-600">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <form wire:submit="save" class="space-y-5">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nombre *</label>
                        <input type="text" id="name" wire:model="name" maxlength="120"
                            placeholder="Ej: Hotel Sevilla, Campus Norte"
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Descripción</label>
                        <textarea id="description" wire:model="description" maxlength="255" rows="3" placeholder="Opcional"
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                        @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Datos para el cajetín (encabezado al exportar el diagrama) --}}
                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-xs font-semibold text-gray-400 uppercase mb-3">Datos para el cajetín (al exportar)</p>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label for="contact" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Contacto</label>
                                <input type="text" id="contact" wire:model="contact" maxlength="120" placeholder="Nombre del contacto"
                                    class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('contact') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="phone" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Teléfono</label>
                                <input type="text" id="phone" wire:model="phone" maxlength="60" placeholder="Ej: 55 1234 5678"
                                    class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="email" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Correo</label>
                                <input type="email" id="email" wire:model="email" maxlength="120" placeholder="contacto@cliente.com"
                                    class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="address" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Dirección</label>
                                <input type="text" id="address" wire:model="address" maxlength="255" placeholder="Ubicación / dirección"
                                    class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Logo del cliente</label>
                        <div class="flex items-center gap-3">
                            @if ($logo)
                                <img src="{{ $logo->temporaryUrl() }}" class="h-12 w-12 object-contain rounded border border-gray-200 bg-white">
                            @elseif ($logoPath && !$removeLogo)
                                <img src="{{ asset('storage/' . $logoPath) }}" class="h-12 w-12 object-contain rounded border border-gray-200 bg-white">
                            @else
                                <div class="h-12 w-12 rounded border border-dashed border-gray-300 flex items-center justify-center text-gray-300"><i class="ri-image-line text-xl"></i></div>
                            @endif
                            <div class="flex-1">
                                <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                                    class="block w-full text-sm text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                <div wire:loading wire:target="logo" class="text-xs text-gray-400 mt-1"><i class="ri-loader-4-line animate-spin"></i> Subiendo…</div>
                                @if ($logo || ($logoPath && !$removeLogo))
                                    <button type="button" wire:click="removeLogo" class="text-xs text-red-600 hover:underline mt-1">Quitar logo</button>
                                @endif
                                @error('logo') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">PNG, JPG o WEBP · máx 2 MB. Se usará en el cajetín de los diagramas.</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-1">
                        <button type="button" wire:click="$set('showForm', false)"
                            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition disabled:opacity-60">
                            {{ $editing ? 'Guardar cambios' : 'Crear cliente' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ── Modal confirmar borrado ──────────────────────────────────────── --}}
    @if ($confirmingDelete)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-gray-900/50" wire:click="$set('confirmingDelete', false)"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
                <div class="flex items-start gap-3">
                    <div class="shrink-0 h-10 w-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                        <i class="ri-error-warning-line text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Eliminar cliente</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            ¿Seguro que deseas eliminar «<span class="font-semibold">{{ $deleteName }}</span>»?
                            @if ($deleteCount > 0)
                                <span class="block mt-1 text-red-600">Se eliminarán también sus {{ $deleteCount }} diagrama(s).</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" wire:click="$set('confirmingDelete', false)"
                        class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Cancelar</button>
                    <button type="button" wire:click="delete" wire:loading.attr="disabled"
                        class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition disabled:opacity-60">
                        Sí, eliminar
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
