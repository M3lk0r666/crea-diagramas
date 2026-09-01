<x-auth-split
    heading="Verifica tu correo"
    sub="Confirma tu dirección para continuar.">

    <div class="mb-4 rounded-lg bg-blue-50 text-blue-800 text-sm px-4 py-3">
        Te enviamos un enlace de verificación. Si no lo recibiste, con gusto te enviamos otro.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-lg bg-green-50 text-green-700 text-sm px-4 py-3">
            Se envió un nuevo enlace de verificación a tu correo.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit"
                class="w-full inline-flex justify-center items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-4 py-2.5 text-sm shadow-sm transition">
            Reenviar correo de verificación
        </button>
    </form>

    <div class="mt-4 flex items-center justify-between text-sm">
        <a href="{{ route('profile.show') }}" class="text-blue-700 hover:text-blue-900">Editar perfil</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-slate-500 hover:text-slate-800">Cerrar sesión</button>
        </form>
    </div>
</x-auth-split>
