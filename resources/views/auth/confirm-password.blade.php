<x-auth-split
    heading="Confirma tu contraseña"
    sub="Zona segura: confirma tu contraseña para continuar.">

    <x-validation-errors class="mb-4" />

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" autofocus
                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        <button type="submit"
                class="w-full inline-flex justify-center items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-4 py-2.5 text-sm shadow-sm transition">
            Confirmar
        </button>
    </form>
</x-auth-split>
