<x-auth-split
    heading="Nueva contraseña"
    sub="Elige una contraseña nueva para tu cuenta."
    altText="¿Cambiaste de idea?"
    altLabel="Volver a iniciar sesión"
    :altHref="route('login')">

    <x-validation-errors class="mb-4" />

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Nueva contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirmar contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        <button type="submit"
                class="w-full inline-flex justify-center items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-4 py-2.5 text-sm shadow-sm transition">
            Guardar contraseña
        </button>
    </form>
</x-auth-split>
