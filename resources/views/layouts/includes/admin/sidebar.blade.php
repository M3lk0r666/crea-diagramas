@php
    $u = auth()->user();
    $can = fn ($perm) => $u && $u->can($perm);

    $links = [
        [
            'name' => 'Dashboard',
            'icon' => 'ri-dashboard-line',
            'href' => route('admin.dashboard'),
            'active' => request()->routeIs('admin.dashboard'),
        ],
    ];

    // Gestión → Clientes
    if ($can('clientes.ver')) {
        $links[] = ['header' => 'Gestión'];
        $links[] = [
            'name' => 'Clientes',
            'icon' => 'ri-building-2-line',
            'href' => route('admin.clients.index'),
            'active' => request()->routeIs('admin.clients.*'),
        ];
    }

    // Diagramas de red → Diagramas
    if ($can('diagramas.ver')) {
        $links[] = ['header' => 'Diagramas de red'];
        $links[] = [
            'name' => 'Diagramas',
            'icon' => 'ri-node-tree',
            'href' => route('admin.assembler.index'),
            'active' => request()->routeIs('admin.assembler.*'),
        ];
    }

    // Administración (visible si puede gestionar usuarios o roles).
    if ($can('usuarios.ver') || $can('roles.gestionar')) {
        $links[] = ['header' => 'Administración'];
        if ($can('usuarios.ver')) {
            $links[] = [
                'name' => 'Usuarios',
                'icon' => 'ri-user-line',
                'href' => route('admin.users.index'),
                'active' => request()->routeIs('admin.users.*'),
            ];
        }
        if ($can('roles.gestionar')) {
            $links[] = [
                'name' => 'Roles y permisos',
                'icon' => 'ri-shield-keyhole-line',
                'href' => route('admin.roles.index'),
                'active' => request()->routeIs('admin.roles.*'),
            ];
            $links[] = [
                'name' => 'Configuración',
                'icon' => 'ri-settings-3-line',
                'href' => route('admin.settings.index'),
                'active' => request()->routeIs('admin.settings.*'),
            ];
        }
    }
@endphp

<aside id="top-bar-sidebar"
    class="fixed top-0 left-0 z-40 w-64 h-full transition-transform -translate-x-full sm:translate-x-0"
    aria-label="Sidebar">
    <div class="h-full px-3 pt-20 pb-4 overflow-y-auto bg-neutral-primary-soft border-e border-default">
        <ul class="space-y-2 font-medium">
            @foreach ($links as $link)
                <li>
                    @isset($link['header'])
                        <div class="px-2 py-2 text-xs font-semibold text-gray-500 uppercase">
                            {{ $link['header'] }}
                        </div>
                    @else
                        <a href="{{ $link['href'] }}"
                            class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-fg-brand group {{ $link['active'] ? 'bg-gray-200' : '' }}">
                            <span class="inline-flex justify-center items-center">
                                <i class="{{ $link['icon'] }}"></i>
                            </span>
                            <span class="ms-3">{{ $link['name'] }}</span>
                        </a>
                    @endisset
                </li>
            @endforeach
        </ul>
    </div>
</aside>
