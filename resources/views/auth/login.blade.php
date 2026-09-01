@php $canRegister = \Illuminate\Support\Facades\Route::has('register'); @endphp
<x-auth-split
    heading="Iniciar sesión"
    sub="Accede al portal del Editor de Diagramas."
    :altText="$canRegister ? '¿No tienes cuenta?' : ''"
    :altLabel="$canRegister ? 'Regístrate' : ''"
    :altHref="$canRegister ? route('register') : '#'">

    <x-validation-errors class="mb-4" />

    @session('status')
        <div class="mb-4 rounded-lg bg-green-50 text-green-700 text-sm px-4 py-3">{{ $value }}</div>
    @endsession

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   placeholder="usuario@empresa.com"
                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   placeholder="••••••••"
                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="flex items-center text-sm text-slate-600">
                <input id="remember_me" name="remember" type="checkbox" class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                <span class="ms-2">Recordarme</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm text-blue-700 hover:text-blue-900">¿Olvidaste tu contraseña?</a>
            @endif
        </div>

        <button type="submit"
                class="w-full inline-flex justify-center items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-4 py-2.5 text-sm shadow-sm transition">
            Ingresar
        </button>
    </form>
</x-auth-split>
