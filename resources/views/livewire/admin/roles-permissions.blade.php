<div>

    <div class="mb-6">
        <h1 class="text-xl font-bold text-gray-900">Roles y permisos</h1>
        <p class="text-sm text-gray-500">Define qué puede ver y hacer cada rol en cada módulo.</p>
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

    {{-- Selector de rol --}}
    <div class="flex flex-wrap items-end justify-between gap-4 mb-4">
        <div class="w-full max-w-xs">
            <label for="role-sel" class="block text-xs font-semibold text-gray-500 uppercase mb-1">Rol</label>
            <select id="role-sel" wire:model.live="roleName"
                class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach ($roles as $r)
                    <option value="{{ $r }}">{{ ucwords(str_replace('-', ' ', $r)) }}</option>
                @endforeach
            </select>
        </div>
        @unless ($super)
            <button type="button" wire:click="save" wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition disabled:opacity-60">
                <i class="ri-save-3-line"></i> Guardar permisos
            </button>
        @endunless
    </div>

    @if ($super)
        <div class="mb-4 flex items-start gap-2 p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
            <i class="ri-shield-star-line mt-0.5"></i>
            <span>El rol <strong>Super Admin</strong> tiene acceso total al sistema por diseño, sin importar esta matriz. Los cambios aquí no lo limitan.</span>
        </div>
    @endif

    {{-- Matriz de permisos por módulo --}}
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden mb-6">
        <div class="px-4 py-3 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-700">Permisos por módulo</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="text-left font-semibold px-4 py-3">Módulo</th>
                        @foreach ($actionDefs as $aKey => $aLabel)
                            <th class="text-center font-semibold px-4 py-3">{{ mb_strtoupper($aLabel) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($moduleDefs as $mKey => $mLabel)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $mLabel }}</td>
                            @foreach ($actionDefs as $aKey => $aLabel)
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox"
                                        wire:model="grid.{{ $mKey }}.{{ $aKey }}"
                                        @disabled($super)
                                        class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 {{ $super ? 'opacity-60 cursor-not-allowed' : '' }}">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Permisos especiales --}}
    @if (count($specialDefs))
        <div class="bg-white border border-gray-200 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-gray-700 mb-4">Permisos especiales</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($specialDefs as $key => $label)
                    <label class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-gray-200 bg-indigo-50/40 cursor-pointer hover:bg-indigo-50">
                        <input type="checkbox" wire:model="special.{{ $loop->index }}" @disabled($super)
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 {{ $super ? 'opacity-60 cursor-not-allowed' : '' }}">
                        <span class="text-sm text-gray-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

</div>
