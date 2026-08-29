<div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Usuarios del sistema</h1>
            <p class="text-sm text-gray-500">Cuentas de acceso al portal y sus roles.</p>
        </div>
        <div class="flex items-center gap-2">
            @can('roles.gestionar')
                <a href="{{ route('admin.roles.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 rounded-lg text-sm font-medium transition">
                    <i class="ri-shield-keyhole-line"></i>
                    Roles y permisos
                </a>
            @endcan
            @can('usuarios.crear')
                <button type="button" wire:click="create"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition">
                    <i class="ri-user-add-line"></i>
                    Nuevo usuario
                </button>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3500)" x-transition
            class="mb-4 flex items-center gap-2 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800">
            <i class="ri-checkbox-circle-line"></i> {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition
            class="mb-4 flex items-center gap-2 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800">
            <i class="ri-error-warning-line"></i> {{ session('error') }}
        </div>
    @endif

    {{-- Buscador en vivo --}}
    <div class="mb-4 relative max-w-sm">
        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Buscar por nombre o correo…"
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
                    <th class="text-left font-semibold px-4 py-3">Correo</th>
                    <th class="text-left font-semibold px-4 py-3">Roles</th>
                    <th class="text-left font-semibold px-4 py-3">Cuenta</th>
                    <th class="text-right font-semibold px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}" class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <span class="font-medium text-gray-900">{{ $user->name }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @forelse ($user->roles as $r)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">
                                    {{ ucwords(str_replace('-', ' ', $r->name)) }}
                                </span>
                            @empty
                                <span class="text-gray-400 text-xs">—</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3">
                            @if ($user->is_protected)
                                <span class="inline-flex items-center gap-1 text-xs text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                                    <i class="ri-lock-2-line"></i> Protegida
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                @can('usuarios.editar')
                                    <button type="button" wire:click="edit({{ $user->id }})" title="Editar"
                                        class="h-8 w-8 inline-flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg transition">
                                        <i class="ri-pencil-line"></i>
                                    </button>
                                @endcan
                                @can('usuarios.eliminar')
                                    @if ($user->is_protected || $user->id === auth()->id())
                                        <span title="{{ $user->is_protected ? 'Cuenta protegida (no se puede eliminar)' : 'No puedes eliminar tu propia cuenta' }}"
                                            class="h-8 w-8 inline-flex items-center justify-center bg-gray-50 text-gray-300 rounded-lg cursor-not-allowed">
                                            <i class="ri-lock-line"></i>
                                        </span>
                                    @else
                                        <button type="button" wire:click="confirmDelete({{ $user->id }})" title="Eliminar"
                                            class="h-8 w-8 inline-flex items-center justify-center bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-gray-400">
                            @if ($search)
                                No se encontraron usuarios para «{{ $search }}».
                            @else
                                Aún no hay usuarios.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $users->links() }}
    </div>

    {{-- ── Panel lateral crear / editar ─────────────────────────────────── --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex justify-end">
            <div class="absolute inset-0 bg-gray-900/50" wire:click="$set('showForm', false)"></div>

            <div class="relative bg-white shadow-2xl w-full max-w-md h-full overflow-y-auto">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                    <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900">
                        <span class="h-8 w-8 inline-flex items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <i class="ri-user-{{ $editing ? 'settings' : 'add' }}-line"></i>
                        </span>
                        {{ $editing ? 'Editar usuario' : 'Nuevo usuario' }}
                    </h2>
                    <button type="button" wire:click="$set('showForm', false)" class="text-gray-400 hover:text-gray-600">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <form wire:submit="save" class="px-6 py-5 space-y-5">
                    <div>
                        <label for="u-name" class="block text-sm font-medium text-gray-700 mb-1">Nombre <span class="text-red-500">*</span></label>
                        <input type="text" id="u-name" wire:model="name" maxlength="255"
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="u-email" class="block text-sm font-medium text-gray-700 mb-1">Correo <span class="text-red-500">*</span></label>
                        <input type="email" id="u-email" wire:model="email" maxlength="255"
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="u-password" class="block text-sm font-medium text-gray-700 mb-1">
                            Contraseña @unless($editing)<span class="text-red-500">*</span>@endunless
                        </label>
                        <input type="password" id="u-password" wire:model="password" autocomplete="new-password"
                            class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @if ($editing)
                            <p class="text-[11px] text-gray-400 mt-1">Déjala en blanco para conservar la actual.</p>
                        @endif
                        @error('password') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="u-role" class="block text-sm font-medium text-gray-700 mb-1">Rol <span class="text-red-500">*</span></label>
                        @if ($editing && \App\Models\User::find($userId)?->is_protected)
                            <div class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                <i class="ri-lock-2-line"></i> Cuenta super-admin protegida: su rol no se puede cambiar.
                            </div>
                        @else
                            <select id="u-role" wire:model="role"
                                class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">— Seleccionar rol —</option>
                                @foreach ($roles as $r)
                                    <option value="{{ $r }}">{{ ucwords(str_replace('-', ' ', $r)) }}</option>
                                @endforeach
                            </select>
                            @error('role') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="$set('showForm', false)"
                            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">Cancelar</button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition disabled:opacity-60">
                            {{ $editing ? 'Guardar cambios' : 'Crear usuario' }}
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
                        <h2 class="text-lg font-bold text-gray-900">Eliminar usuario</h2>
                        <p class="text-sm text-gray-600 mt-1">
                            ¿Seguro que deseas eliminar a «<span class="font-semibold">{{ $deleteName }}</span>»?
                            Sus diagramas quedarán sin dueño.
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
