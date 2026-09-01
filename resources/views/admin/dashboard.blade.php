<x-admin-layout title="Dashboard | Editor de Diagramas" :breadcrumbs="[['name' => 'Dashboard']]">
    @php
        $phrases = config('phrases.motivational', []);
        $frase = $phrases ? \Illuminate\Support\Arr::random($phrases) : ['text' => '', 'author' => ''];
    @endphp
    <div class="space-y-6">

        {{-- Hero: saludo + accesos rápidos + animación --}}
        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 rounded-2xl bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-800 text-white p-6 sm:p-8 flex flex-col">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold">Hola, {{ auth()->user()->name }} 👋</h1>
                    <p class="mt-2 text-blue-100 max-w-lg">Diseña y documenta las topologías de red de tus clientes en 2D y visualízalas en 3D.</p>
                </div>

                {{-- Frase motivadora (aleatoria al entrar; rota cada 2 min) --}}
                <figure id="dash-phrase" class="my-8 flex-1 flex flex-col justify-center text-center max-w-2xl mx-auto" style="transition:opacity .4s">
                    <blockquote class="dp-text text-lg sm:text-2xl font-medium leading-relaxed">“{{ $frase['text'] }}”</blockquote>
                    <figcaption class="dp-author mt-3 text-sm text-blue-200">— {{ $frase['author'] }}</figcaption>
                </figure>

                <div class="mt-2 flex flex-wrap gap-3">
                    <a href="{{ route('admin.assembler.index') }}" class="inline-flex items-center gap-2 font-semibold text-blue-900 bg-white hover:bg-blue-50 px-5 py-2.5 rounded-xl shadow">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        Ir a Diagramas
                    </a>
                    <a href="{{ route('admin.clients.index') }}" class="inline-flex items-center gap-2 font-semibold text-white ring-1 ring-white/40 hover:bg-white/10 px-5 py-2.5 rounded-xl">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                        Clientes
                    </a>
                </div>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 p-3 shadow-sm">
                <x-diagram-animation />
            </div>
        </div>

        {{-- Métricas --}}
        <div class="grid sm:grid-cols-2 gap-6">
            <a href="{{ route('admin.clients.index') }}" class="group rounded-2xl bg-white ring-1 ring-slate-200 p-6 shadow-sm hover:ring-indigo-300 transition">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-slate-500">Clientes</div>
                        <div class="mt-1 text-4xl font-bold text-slate-900">{{ $stats['clients'] }}</div>
                    </div>
                    <span class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:scale-105 transition">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                    </span>
                </div>
                <div class="mt-3 text-sm text-indigo-600 font-medium">Ver clientes →</div>
            </a>

            <a href="{{ route('admin.assembler.index') }}" class="group rounded-2xl bg-white ring-1 ring-slate-200 p-6 shadow-sm hover:ring-blue-300 transition">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium text-slate-500">Diagramas</div>
                        <div class="mt-1 text-4xl font-bold text-slate-900">{{ $stats['diagrams'] }}</div>
                    </div>
                    <span class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center group-hover:scale-105 transition">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><path d="M10 6.5h4a3 3 0 0 1 3 3V14"/></svg>
                    </span>
                </div>
                <div class="mt-3 text-sm text-blue-600 font-medium">Ver diagramas →</div>
            </a>
        </div>

        {{-- Diagramas: últimos + compartidos conmigo --}}
        <div class="grid lg:grid-cols-2 gap-6">
            {{-- Izquierda: últimos --}}
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                    <h2 class="font-semibold text-slate-800">Últimos diagramas</h2>
                    <a href="{{ route('admin.assembler.index') }}" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Ver todos</a>
                </div>
                @include('admin.partials.diagram-list', [
                    'items' => $latest,
                    'empty' => 'Aún no hay diagramas.',
                    'cta' => ['url' => route('admin.assembler.index'), 'label' => 'Crear el primero'],
                ])
            </div>

            {{-- Derecha: compartidos conmigo --}}
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <div class="flex items-center gap-2 px-6 py-4 border-b border-slate-100">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
                    <h2 class="font-semibold text-slate-800">Compartidos conmigo</h2>
                </div>
                @include('admin.partials.diagram-list', [
                    'items' => $shared,
                    'empty' => 'No tienes diagramas compartidos por otros usuarios.',
                ])
            </div>
        </div>

    </div>

    <script>
        (function () {
            var phrases = @json($phrases);
            var box = document.getElementById('dash-phrase');
            if (!box || !phrases.length) return;
            var txt = box.querySelector('.dp-text'), aut = box.querySelector('.dp-author');
            function pick() { return phrases[Math.floor(Math.random() * phrases.length)]; }
            setInterval(function () {
                var p = pick();
                box.style.opacity = '0';
                setTimeout(function () {
                    txt.textContent = '“' + p.text + '”';
                    aut.textContent = '— ' + p.author;
                    box.style.opacity = '1';
                }, 400);
            }, 120000); // 2 minutos
        })();
    </script>
</x-admin-layout>
