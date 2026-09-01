<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editor de Diagramas — NETJER Networks</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none}</style>
</head>

<body class="font-sans text-slate-800 antialiased bg-slate-50">

    {{-- Barra superior --}}
    <header class="absolute inset-x-0 top-0 z-20">
        <nav class="max-w-6xl mx-auto flex items-center justify-between px-6 py-5">
            <div class="flex items-center gap-2 text-white">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-white/15 ring-1 ring-white/25">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><path d="M10 6.5h4a3 3 0 0 1 3 3V14"/></svg>
                </span>
                <div class="leading-tight">
                    <div class="font-bold">Editor de Diagramas</div>
                    <div class="text-[11px] text-white/70">NETJER Networks</div>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('login') }}" class="text-sm font-semibold text-white/90 hover:text-white px-3 py-2">Entrar</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="text-sm font-semibold text-blue-900 bg-white hover:bg-blue-50 px-4 py-2 rounded-lg shadow-sm">Registrarse</a>
                @endif
            </div>
        </nav>
    </header>

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-800">
        <div class="absolute inset-0 opacity-20"
             style="background-image:radial-gradient(circle at 1px 1px, #fff 1px, transparent 0);background-size:28px 28px"></div>
        <div class="relative max-w-6xl mx-auto px-6 pt-32 pb-20 grid lg:grid-cols-2 gap-12 items-center">
            <div class="text-white">
                <span class="inline-block text-xs font-semibold tracking-wide uppercase bg-white/10 ring-1 ring-white/20 rounded-full px-3 py-1 mb-5">Topologías de red en 2D y 3D</span>
                <h1 class="text-4xl sm:text-5xl font-bold leading-tight">Diseña, documenta y presenta tu red</h1>
                <p class="mt-5 text-lg text-blue-100 max-w-xl">Un editor visual para armar diagramas de red con equipos, puertos, capas y conexiones — y verlos en un visor 3D isométrico para presentaciones claras.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 font-semibold text-blue-900 bg-white hover:bg-blue-50 px-6 py-3 rounded-xl shadow-lg shadow-blue-950/30">
                        Entrar al portal
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="inline-flex items-center font-semibold text-white ring-1 ring-white/40 hover:bg-white/10 px-6 py-3 rounded-xl">Crear una cuenta</a>
                    @endif
                </div>
            </div>
            <div class="rounded-2xl bg-white p-3 shadow-2xl shadow-blue-950/40 ring-1 ring-black/5">
                <x-diagram-animation />
            </div>
        </div>
    </section>

    {{-- Qué ofrece --}}
    <section class="max-w-6xl mx-auto px-6 py-16">
        <div class="grid md:grid-cols-3 gap-6">
            <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 border-t-4 border-indigo-500">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-4">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18M3 12h18"/></svg>
                </div>
                <h3 class="font-bold text-lg">El objetivo</h3>
                <p class="mt-2 text-slate-600 text-sm leading-relaxed">Estandarizar cómo documentamos las redes de cada cliente: rápido de armar, fácil de leer y listo para exportar en PDF con el cajetín de la empresa.</p>
            </article>

            <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 border-t-4 border-blue-600">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 20h8M12 18v2"/></svg>
                </div>
                <h3 class="font-bold text-lg">Editor 2D</h3>
                <p class="mt-2 text-slate-600 text-sm leading-relaxed">Arrastra equipos, define puertos por tipo, conecta con snap, organiza por capas, usa switches genéricos redimensionables y exporta a PDF por capas.</p>
            </article>

            <article class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 border-t-4 border-teal-500">
                <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center mb-4">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 3 7v10l9 5 9-5V7z"/><path d="M12 22V12M3 7l9 5 9-5"/></svg>
                </div>
                <h3 class="font-bold text-lg">Visor 3D</h3>
                <p class="mt-2 text-slate-600 text-sm leading-relaxed">El mismo diagrama en una vista isométrica: presets de cámara, enfoque a un equipo, leyenda de enlaces y captura de imagen para tus presentaciones.</p>
            </article>
        </div>
    </section>

    <footer class="border-t border-slate-200">
        <div class="max-w-6xl mx-auto px-6 py-6 text-center text-sm text-slate-500">
            © {{ date('Y') }} NETJER Networks — Editor de Diagramas.
        </div>
    </footer>

</body>
</html>
