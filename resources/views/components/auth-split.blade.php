@props([
    'heading' => 'Iniciar sesión',
    'sub' => '',
    'altText' => '',
    'altLabel' => '',
    'altHref' => '#',
])
@php
    $p = \Illuminate\Support\Arr::random(config('phrases.motivational', [['text' => '', 'author' => '']]));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $heading }} — Editor de Diagramas</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none}</style>
    @livewireStyles
</head>

<body class="font-sans text-slate-800 antialiased">
    <div class="min-h-screen grid lg:grid-cols-2">

        {{-- Panel izquierdo (marca + frase). Oculto en móvil. --}}
        <aside class="hidden lg:flex flex-col justify-between p-10 xl:p-12 text-white relative overflow-hidden
                      bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-800">
            <div class="absolute inset-0 opacity-20"
                 style="background-image:radial-gradient(circle at 1px 1px,#fff 1px,transparent 0);background-size:26px 26px"></div>

            {{-- a) Logo + empresa (luego integrable desde Administración) --}}
            <div class="relative flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white/15 ring-1 ring-white/25">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><path d="M10 6.5h4a3 3 0 0 1 3 3V14"/></svg>
                </span>
                <span class="text-lg font-bold tracking-tight">NETJER Networks</span>
            </div>

            {{-- b) Editor + tagline · c) frase + autor · d) footer --}}
            <div class="relative">
                <h2 class="text-2xl xl:text-3xl font-bold">Editor de Diagramas</h2>
                <p class="mt-2 text-blue-100 max-w-md">Arma tus diagramas de red: equipos, puertos, capas y conexiones — en 2D y en un visor 3D isométrico.</p>

                <figure class="mt-10 max-w-md">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor" class="text-white/30 mb-2"><path d="M7 7h4v6H7a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Zm10 0h-4v6h4a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2Z" transform="scale(1,-1) translate(0,-20)"/></svg>
                    <blockquote class="text-lg xl:text-xl font-medium leading-relaxed">“{{ $p['text'] }}”</blockquote>
                    <figcaption class="mt-3 text-sm text-blue-200">— {{ $p['author'] }}</figcaption>
                </figure>

                <p class="mt-10 text-xs text-blue-200/70">© {{ date('Y') }} NETJER Networks. Todos los derechos reservados.</p>
            </div>
        </aside>

        {{-- Panel derecho (formulario) --}}
        <main class="flex items-center justify-center p-6 sm:p-10 bg-slate-50">
            <div class="w-full max-w-md">
                {{-- Marca compacta (solo móvil, ya que el panel izquierdo se oculta) --}}
                <div class="lg:hidden flex items-center gap-2 mb-8">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-blue-800 text-white">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><path d="M10 6.5h4a3 3 0 0 1 3 3V14"/></svg>
                    </span>
                    <span class="font-bold text-slate-800">NETJER Networks</span>
                </div>

                <h1 class="text-2xl font-bold text-slate-900">{{ $heading }}</h1>
                @if ($sub)
                    <p class="mt-1 text-sm text-slate-500">{{ $sub }}</p>
                @endif

                <div class="mt-6">
                    {{ $slot }}
                </div>

                @if ($altText)
                    <p class="mt-6 text-sm text-slate-500 text-center">
                        {{ $altText }}
                        <a href="{{ $altHref }}" class="font-semibold text-blue-700 hover:text-blue-900">{{ $altLabel }}</a>
                    </p>
                @endif
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
