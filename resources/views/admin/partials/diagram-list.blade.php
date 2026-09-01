{{-- Lista de diagramas reutilizable. Params: $items (Collection), $empty (texto),
     $cta (opcional: ['url'=>, 'label'=>]) para el estado vacío. --}}
@php $cta = $cta ?? null; @endphp

@if ($items->isEmpty())
    <div class="px-6 py-10 text-center">
        <p class="text-slate-500 text-sm">{{ $empty }}</p>
        @if ($cta)
            <a href="{{ $cta['url'] }}" class="mt-3 inline-flex items-center gap-2 font-semibold text-white bg-blue-800 hover:bg-blue-900 px-5 py-2.5 rounded-xl">{{ $cta['label'] }}</a>
        @endif
    </div>
@else
    <ul class="divide-y divide-slate-100">
        @foreach ($items as $d)
            <li class="flex items-center gap-3 px-4 sm:px-6 py-3 hover:bg-slate-50">
                <span class="w-10 h-10 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><path d="M10 6.5h4a3 3 0 0 1 3 3V14"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="font-medium text-slate-800 truncate">{{ $d->name }}</div>
                    <div class="text-xs text-slate-500 truncate">
                        {{ $d->client?->name ?? 'Sin cliente' }} · actualizado {{ $d->updated_at?->diffForHumans() }}
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('admin.assembler.vectorial', $d) }}" class="text-xs font-semibold text-blue-700 hover:text-blue-900 border border-blue-200 rounded-lg px-3 py-1.5">Editar 2D</a>
                    <a href="{{ route('admin.assembler.iso', $d) }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900 border border-teal-200 rounded-lg px-3 py-1.5">Ver 3D</a>
                </div>
            </li>
        @endforeach
    </ul>
@endif
