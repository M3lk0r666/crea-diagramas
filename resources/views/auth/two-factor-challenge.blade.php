<x-auth-split
    heading="Verificación en dos pasos"
    sub="Confirma el acceso a tu cuenta.">

    <div x-data="{ recovery: false }">
        <p class="mb-4 text-sm text-slate-600" x-show="! recovery">
            Ingresa el código de tu aplicación de autenticación.
        </p>
        <p class="mb-4 text-sm text-slate-600" x-cloak x-show="recovery">
            Ingresa uno de tus códigos de recuperación de emergencia.
        </p>

        <x-validation-errors class="mb-4" />

        <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-4">
            @csrf

            <div x-show="! recovery">
                <label for="code" class="block text-sm font-medium text-slate-700 mb-1">Código</label>
                <input id="code" name="code" type="text" inputmode="numeric" autofocus x-ref="code" autocomplete="one-time-code"
                       class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
            </div>

            <div x-cloak x-show="recovery">
                <label for="recovery_code" class="block text-sm font-medium text-slate-700 mb-1">Código de recuperación</label>
                <input id="recovery_code" name="recovery_code" type="text" x-ref="recovery_code" autocomplete="one-time-code"
                       class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
            </div>

            <div class="flex items-center justify-between">
                <button type="button" class="text-sm text-blue-700 hover:text-blue-900"
                        x-show="! recovery"
                        x-on:click="recovery = true; $nextTick(() => { $refs.recovery_code.focus() })">
                    Usar un código de recuperación
                </button>
                <button type="button" class="text-sm text-blue-700 hover:text-blue-900"
                        x-cloak x-show="recovery"
                        x-on:click="recovery = false; $nextTick(() => { $refs.code.focus() })">
                    Usar un código de autenticación
                </button>

                <button type="submit"
                        class="inline-flex justify-center items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-5 py-2.5 text-sm shadow-sm transition">
                    Ingresar
                </button>
            </div>
        </form>
    </div>
</x-auth-split>
