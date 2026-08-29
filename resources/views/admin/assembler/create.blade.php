<x-admin-layout title="Nuevo diagrama"
    :breadcrumbs="[['name' => 'Diagramas', 'href' => route('admin.assembler.index')], ['name' => 'Nuevo']]">

    <div class="max-w-lg mx-auto">
        <div class="bg-white rounded-xl border border-gray-200 p-8">
            <h1 class="text-xl font-bold text-gray-900 mb-1">Nuevo diagrama de red</h1>
            <p class="text-sm text-gray-500 mb-6">Selecciona el cliente y nombra el área, sitio o edificio a diagramar.</p>

            @if ($clients->isEmpty())
                <div class="mb-6 p-4 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
                    No hay clientes registrados todavía. Necesitas al menos un cliente para crear un diagrama.
                </div>
            @endif

            <form method="POST" action="{{ route('admin.assembler.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="client_id" class="block text-xs font-semibold text-gray-500 uppercase mb-1">
                        Cliente *
                    </label>
                    <select name="client_id" id="client_id" required
                        class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">— Seleccionar cliente —</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>
                                {{ $client->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-gray-500 uppercase mb-1">
                        Área / Sitio / Edificio *
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="120"
                        placeholder="Ej: Lobby Planta Baja, Sala de Servidores, Edificio Norte"
                        class="w-full border-gray-300 rounded-lg text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <a href="{{ route('admin.assembler.index') }}"
                        class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-lg transition">
                        Cancelar
                    </a>
                    <button type="submit" @disabled($clients->isEmpty())
                        class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium rounded-lg transition">
                        Crear y abrir editor
                    </button>
                </div>
            </form>
        </div>
    </div>

</x-admin-layout>
