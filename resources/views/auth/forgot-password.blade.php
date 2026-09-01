<x-auth-split
    heading="Restablecer contraseña"
    sub="Te enviaremos un enlace para elegir una nueva."
    altText="¿Ya la recordaste?"
    altLabel="Volver a iniciar sesión"
    :altHref="route('login')">

    <div class="mb-4 rounded-lg bg-blue-50 text-blue-800 text-sm px-4 py-3">
        Indica tu correo y te enviaremos un enlace para restablecer tu contraseña.
    </div>

    @session('status')
        <div class="mb-4 rounded-lg bg-green-50 text-green-700 text-sm px-4 py-3">{{ $value }}</div>
    @endsession

    <x-validation-errors class="mb-4" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="usuario@empresa.com"
                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        <button type="submit"
                class="w-full inline-flex justify-center items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-4 py-2.5 text-sm shadow-sm transition">
            Enviar enlace de restablecimiento
        </button>
    </form>
</x-auth-split>
