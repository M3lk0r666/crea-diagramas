<div>
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-gray-900/50" wire:click="close"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
                <div class="flex items-start justify-between mb-1">
                    <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900">
                        <span class="h-8 w-8 inline-flex items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <i class="ri-share-line"></i>
                        </span>
                        Compartir diagrama
                    </h2>
                    <button type="button" wire:click="close" class="text-gray-400 hover:text-gray-600">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <p class="text-sm text-gray-500 mb-4">«{{ $projectName }}» — elige con quién y con qué permiso.</p>

                @if (session('share-status'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2500)" x-transition
                        class="mb-3 flex items-center gap-2 p-2.5 rounded-lg bg-green-50 border border-green-200 text-xs text-green-800">
                        <i class="ri-checkbox-circle-line"></i> {{ session('share-status') }}
                    </div>
                @endif

                {{-- Agregar acceso --}}
                <div class="flex flex-wrap items-end gap-2 p-3 rounded-xl border border-gray-200 bg-gray-50 mb-4">
                    <div class="flex-1 min-w-[160px]">
                        <label class="block text-[11px] font-semibold text-gray-500 uppercase mb-1">Usuario</label>
                        <select wire:model="newUserId"
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">— Seleccionar usuario —</option>
                            @foreach ($candidates as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} · {{ $u->email }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-500 uppercase mb-1">Permiso</label>
                        <select wire:model="newPermission"
                            class="border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="view">Ver</option>
                            <option value="edit">Editar</option>
                        </select>
                    </div>
                    <button type="button" wire:click="add"
                        class="h-[38px] px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition">
                        Agregar
                    </button>
                </div>
                @error('newUserId') <p class="text-red-500 text-xs -mt-2 mb-3">{{ $message }}</p> @enderror

                {{-- Accesos actuales --}}
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    @forelse ($shares as $s)
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg border border-gray-100">
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-gray-800 truncate">{{ $s->name }}</div>
                                <div class="text-xs text-gray-400 truncate">{{ $s->email }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <select x-on:change="$wire.setPermission({{ $s->id }}, $event.target.value)"
                                    class="border-gray-300 rounded-lg text-xs py-1 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="view" @selected($s->pivot->permission === 'view')>Ver</option>
                                    <option value="edit" @selected($s->pivot->permission === 'edit')>Editar</option>
                                </select>
                                <button type="button" wire:click="remove({{ $s->id }})" title="Quitar acceso"
                                    class="h-8 w-8 inline-flex items-center justify-center bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition">
                                    <i class="ri-close-line"></i>
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400 text-center py-4">Aún no lo has compartido con nadie.</p>
                    @endforelse
                </div>

                <div class="flex justify-end mt-5">
                    <button type="button" wire:click="close"
                        class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Cerrar</button>
                </div>
            </div>
        </div>
    @endif
</div>
