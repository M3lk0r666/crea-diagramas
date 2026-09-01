<x-admin-layout title="Configuración" :breadcrumbs="[['name' => 'Administración'], ['name' => 'Configuración']]">
    <div x-data="{ tab: '{{ session('tab', 'empresa') }}' }" class="space-y-4">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">Configuración de la plataforma</h1>
            <p class="text-sm text-slate-500">Datos de la empresa y correo.</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-green-50 text-green-700 text-sm px-4 py-3">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg bg-red-50 text-red-700 text-sm px-4 py-3">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 text-red-700 text-sm px-4 py-3">
                <ul class="list-disc ms-4">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="grid md:grid-cols-[220px_1fr] gap-4 items-start">
            {{-- Sub-navegación --}}
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-2">
                <button type="button" @click="tab='empresa'"
                        :class="tab==='empresa' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50'"
                        class="w-full text-left rounded-lg px-3 py-2 text-sm">Empresa</button>
                <button type="button" @click="tab='correo'"
                        :class="tab==='correo' ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50'"
                        class="w-full text-left rounded-lg px-3 py-2 text-sm mt-1">Correo (SMTP)</button>
            </div>

            {{-- Panel derecho --}}
            <div>
                {{-- ── Empresa ── --}}
                <div x-show="tab==='empresa'" class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
                    <h2 class="text-lg font-bold text-slate-900 mb-4">Datos de la empresa</h2>
                    <form method="POST" action="{{ route('admin.settings.company') }}" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="company_name" class="block text-sm font-medium text-slate-700 mb-1">Nombre de la empresa</label>
                            <input id="company_name" name="name" type="text" value="{{ old('name', $company->name) }}" placeholder="NETJER Networks"
                                   class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Logo (aparece en el cajetín y correos)</label>
                            <div class="flex items-center gap-3">
                                @if ($company->logoUrl())
                                    <img src="{{ $company->logoUrl() }}" class="h-12 w-12 object-contain rounded border border-slate-200 bg-white p-1">
                                @endif
                                <input name="logo" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                       class="text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-800 file:px-4 file:py-2 file:text-white file:font-semibold hover:file:bg-blue-900">
                            </div>
                            <p class="mt-1 text-xs text-slate-500">PNG, JPG, WEBP o SVG, máx 2 MB.</p>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-5 py-2.5 text-sm shadow-sm">Guardar</button>
                        </div>
                    </form>
                </div>

                {{-- ── Correo (SMTP) ── --}}
                <div x-show="tab==='correo'" x-cloak class="space-y-4">
                    <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
                        <h2 class="text-lg font-bold text-slate-900 mb-1">Correo (SMTP)</h2>
                        <p class="text-sm text-slate-500 mb-4">Servidor SMTP para bienvenida, restablecer contraseña y avisos al compartir.</p>
                        <form method="POST" action="{{ route('admin.settings.mail.update') }}" class="space-y-5">
                            @csrf
                            @method('PUT')

                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="enabled" value="1" @checked($s->enabled) class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                                <span class="font-semibold text-slate-800">Correo habilitado</span>
                            </label>

                            <div class="grid sm:grid-cols-3 gap-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Servidor</label>
                                    <input name="host" type="text" value="{{ old('host', $s->host) }}" placeholder="smtp.office365.com"
                                           class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Puerto</label>
                                    <input name="port" type="number" value="{{ old('port', $s->port) }}" placeholder="587"
                                           class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Cifrado</label>
                                    <select name="encryption" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                                        <option value="tls" @selected($s->encryption === 'tls')>TLS (STARTTLS)</option>
                                        <option value="ssl" @selected($s->encryption === 'ssl')>SSL</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Usuario (cuenta)</label>
                                    <input name="username" type="text" value="{{ old('username', $s->username) }}" placeholder="usuario@empresa.com"
                                           class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña de aplicación</label>
                                <input name="password" type="password" value="" autocomplete="new-password" placeholder="••••••••••••"
                                       class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <p class="mt-1 text-xs text-slate-500">Déjala vacía para conservar la actual.</p>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Correo remitente</label>
                                    <input name="from_address" type="email" value="{{ old('from_address', $s->from_address) }}" placeholder="no-reply@empresa.com"
                                           class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre remitente</label>
                                    <input name="from_name" type="text" value="{{ old('from_name', $s->from_name) }}" placeholder="Editor de Diagramas"
                                           class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                                </div>
                            </div>

                            <div class="border-t border-slate-100 pt-4 space-y-2">
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="notify_register" value="1" @checked($s->notify_register) class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                                    Enviar correo de <b>bienvenida</b> al registrarse un usuario
                                </label>
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="notify_share" value="1" @checked($s->notify_share) class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                                    Avisar por correo cuando se <b>comparte</b> un diagrama
                                </label>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="inline-flex items-center rounded-lg bg-blue-800 hover:bg-blue-900 text-white font-semibold px-5 py-2.5 text-sm shadow-sm">Guardar</button>
                            </div>
                        </form>
                    </div>

                    <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
                        <h3 class="font-semibold text-slate-800 mb-1">Enviar correo de prueba</h3>
                        <p class="text-sm text-slate-500 mb-4">Guarda primero la configuración; luego envía una prueba.</p>
                        <form method="POST" action="{{ route('admin.settings.mail.test') }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div class="flex-1 min-w-[220px]">
                                <label class="block text-sm font-medium text-slate-700 mb-1">Enviar prueba a</label>
                                <input name="test_email" type="email" required placeholder="tu@correo.com"
                                       class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm">
                            </div>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold px-5 py-2.5 text-sm">
                                <i class="ri-mail-send-line"></i> Probar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
