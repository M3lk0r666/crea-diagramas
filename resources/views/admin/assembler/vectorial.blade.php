{{-- $iconGroups llega del controlador (App\Support\IconCatalog::grouped()),
     construido escaneando storage/app/public/media según config/icons.php. --}}
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ $project->name }} | Editor Vectorial</title>

    {{-- Recursos 100% locales — el editor funciona sin conexión a internet --}}
    <link href="{{ asset('assets/remix-icon/remixicon.css') }}" rel="stylesheet" />
    <script src="{{ asset('assets/fabric/fabric.min.js') }}"></script>
    <script src="{{ asset('assets/jspdf/jspdf.umd.min.js') }}"></script>

    {{-- Editor 2D modular (Fase 0): módulo Vite DIFERIDO. Corre después del
         monolito inline; se comunica vía window.NE (bus/state/boot). Tras cambios
         en resources/js/network-editor/* hay que `npm run build` + Ctrl+F5. --}}
    @vite(['resources/js/network-editor/main.js'])

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            overflow: hidden;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }

        body[data-skin="blue"] {
            --panel-1: #0F172A;
            --panel-2: #1E293B;
            --border: #1E293B;
            --border-2: #334155;
            --text: #E2E8F0;
            --text-muted: #94A3B8;
            --group-label: #64748B;
            --btn-hover: #334155;
            --btn-text: #E2E8F0;
            --tile-bg: #1E293B;
            --tile-border: #334155;
            --tile-text: #CBD5E1;
            --input-bg: #1E293B;
            --input-border: #334155;
            --canvas-bg: #F8FAFC;
            --grid-color: rgba(100, 116, 139, .20);
        }

        body[data-skin="white"] {
            --panel-1: #FFFFFF;
            --panel-2: #FFFFFF;
            --border: #E2E8F0;
            --border-2: #E5E7EB;
            --text: #1E293B;
            --text-muted: #64748B;
            --group-label: #94A3B8;
            --btn-hover: #F1F5F9;
            --btn-text: #334155;
            --tile-bg: #FFFFFF;
            --tile-border: #E2E8F0;
            --tile-text: #334155;
            --input-bg: #FFFFFF;
            --input-border: #CBD5E1;
            --canvas-bg: #FFFFFF;
            --grid-color: rgba(148, 163, 184, .30);
        }

        body[data-skin="black"] {
            --panel-1: #000000;
            --panel-2: #0B0B0B;
            --border: #1F1F1F;
            --border-2: #333333;
            --text: #EDEDED;
            --text-muted: #9CA3AF;
            --group-label: #6B7280;
            --btn-hover: #1F1F1F;
            --btn-text: #EDEDED;
            --tile-bg: #141414;
            --tile-border: #2A2A2A;
            --tile-text: #D4D4D4;
            --input-bg: #141414;
            --input-border: #2A2A2A;
            --canvas-bg: #0F1115;
            --grid-color: rgba(148, 163, 184, .16);
        }

        .tb {
            background: var(--panel-2);
            border-bottom: 1px solid var(--border-2);
        }

        .side {
            background: var(--panel-1);
            border-right: 1px solid var(--border);
        }

        .props {
            background: var(--panel-1);
            border-left: 1px solid var(--border);
            color: var(--text);
        }

        .cwrap {
            background-color: var(--canvas-bg);
        }

        .cwrap.grid-on {
            background-image:
                linear-gradient(var(--grid-color) 1px, transparent 1px),
                linear-gradient(90deg, var(--grid-color) 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .title-txt {
            color: var(--text);
        }

        .tool-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 10px;
            font-size: 13px;
            line-height: 1;
            color: var(--btn-text);
            background: transparent;
            border: 1px solid transparent;
            border-radius: 7px;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
        }

        .tool-btn:hover {
            background: var(--btn-hover);
        }

        .tool-btn.active {
            background: #2563EB;
            color: #fff;
        }

        .tool-btn.danger {
            color: #EF4444;
        }

        .tool-btn:disabled {
            opacity: .4;
            cursor: default;
        }

        .tool-btn:disabled:hover {
            background: transparent;
        }

        .tool-sep {
            width: 1px;
            height: 26px;
            background: var(--border-2);
            margin: 0 3px;
        }

        .tool-select {
            padding: 7px 8px;
            font-size: 12px;
            color: var(--btn-text);
            background: transparent;
            border: 1px solid var(--border-2);
            border-radius: 7px;
            cursor: pointer;
        }

        .tool-select option {
            color: #111827;
            background: #ffffff;
        }

        .menu {
            position: absolute;
            right: 0;
            top: 112%;
            z-index: 200;
            min-width: 150px;
            background: var(--panel-2);
            border: 1px solid var(--border-2);
            border-radius: 8px;
            padding: 4px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, .25);
        }

        .menu-item {
            display: block;
            width: 100%;
            text-align: left;
            padding: 8px 10px;
            font-size: 13px;
            color: var(--text);
            background: transparent;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .menu-item:hover {
            background: var(--btn-hover);
        }

        .palette-search {
            width: 100%;
            margin-bottom: 8px;
            padding: 6px 8px;
            font-size: 12px;
            color: var(--text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 6px;
        }

        .palette-group {
            font-size: 9px;
            color: var(--group-label);
            padding: 10px 0 4px;
            text-transform: uppercase;
            letter-spacing: .05em;
            font-weight: 700;
        }

        .palette-tools {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-bottom: 6px;
        }

        .palette-tools button {
            padding: 3px 6px;
            font-size: 12px;
            color: var(--btn-text);
            background: transparent;
            border: 1px solid var(--border-2);
            border-radius: 6px;
            cursor: pointer;
        }

        .palette-tools button:hover {
            background: var(--btn-hover);
        }

        .palette-hint {
            font-size: 11px;
            color: var(--text-muted);
        }

        .palette-hint i,
        .palette-hint .star {
            color: #EAB308;
        }

        /* Expandir / Colapsar (outline azul, hover relleno) */
        .palette-expcol {
            display: flex;
            gap: 6px;
            margin: 8px 2px 4px;
        }

        .palette-expcol button {
            flex: 1;
            padding: 7px 6px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .02em;
            color: #2563EB;
            background: transparent;
            border: 1.5px solid #2563EB;
            border-radius: 8px;
            cursor: pointer;
            transition: background .12s, color .12s;
        }

        .palette-expcol button:hover {
            background: #2563EB;
            color: #fff;
        }

        /* Botón "+ Categorías" al final de la lista (outline azul, hover relleno) */
        .palette-catbtn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin: 12px auto 6px;
            padding: 7px 16px;
            font-size: 12px;
            font-weight: 600;
            color: #2563EB;
            background: transparent;
            border: 1.5px solid #2563EB;
            border-radius: 8px;
            cursor: pointer;
            transition: background .12s, color .12s;
        }

        .palette-catbtn:hover {
            background: #2563EB;
            color: #fff;
        }

        /* Acordeón de categorías */
        .cat {
            margin-bottom: 4px;
        }

        .cat-header {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 4px;
            border-radius: 6px;
            cursor: pointer;
            user-select: none;
        }

        .cat-header:hover {
            background: var(--btn-hover);
        }

        .cat-star {
            background: none;
            border: none;
            padding: 0;
            color: #9CA3AF;
            cursor: pointer;
            font-size: 14px;
            line-height: 1;
            display: inline-flex;
        }

        .cat-star.on,
        .cat-star:hover {
            color: #EAB308;
        }

        .cat-title {
            flex: 1;
            font-size: 11px;
            font-weight: 700;
            color: var(--text);
            text-transform: uppercase;
            letter-spacing: .03em;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .cat-count {
            font-size: 9px;
            color: var(--group-label);
            background: var(--tile-bg);
            border: 1px solid var(--tile-border);
            border-radius: 8px;
            padding: 0 5px;
        }

        .cat-chevron {
            color: var(--group-label);
            transition: transform .15s;
        }

        .cat.collapsed .cat-chevron {
            transform: rotate(-90deg);
        }

        .cat.collapsed .cat-body {
            display: none;
        }

        .icon-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 5px;
        }

        .icon-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            padding: 6px 2px;
            background: var(--tile-bg);
            border: 1px solid var(--tile-border);
            border-radius: 8px;
            color: var(--tile-text);
            font-size: 9px;
            cursor: grab;
            text-align: center;
        }

        .icon-btn:hover {
            border-color: #4F46E5;
        }

        .icon-btn img {
            width: 30px;
            height: 30px;
            object-fit: contain;
            pointer-events: none;
        }

        .icon-btn i {
            font-size: 26px;
        }

        .panel-section-title {
            font-size: 10px;
            color: var(--group-label);
            text-transform: uppercase;
            letter-spacing: .05em;
            font-weight: 700;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .panel-card {
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
            background: var(--panel-2, rgba(148, 163, 184, .06));
        }

        .panel-card:last-child {
            margin-bottom: 0;
        }

        /* Pestañas del inspector (Propiedades / Stats) */
        .insp-tabbar { display: flex; gap: 4px; margin-bottom: 8px; }
        .insp-tab { flex: 1; padding: 5px 4px; font-size: 11px; border: 1px solid var(--border); background: transparent; color: var(--text-muted); border-radius: 6px; cursor: pointer; }
        .insp-tab.on { background: #2563EB; color: #fff; border-color: #2563EB; }
        .stat-row { display: flex; justify-content: space-between; font-size: 11px; padding: 3px 0; border-bottom: 1px dashed var(--border); color: var(--text-muted); }
        .stat-row b { color: var(--text); }
        .insp-ifaces { max-height: 190px; overflow-y: auto; margin-top: 2px; }
        .iface { display: flex; align-items: center; gap: 6px; font-size: 10px; padding: 3px 0; }
        .ifdot { width: 7px; height: 7px; border-radius: 50%; background: #cbd5e1; flex-shrink: 0; }
        .ifdot.on { background: #16A34A; }
        .ifname { font-family: monospace; color: var(--text); min-width: 42px; }
        .ifpeer { color: var(--text-muted); }

        /* Color por grupo en la barra superior (solo los íconos) */
        .tool-btn i { font-size: 18px; } /* F-UI1: iconos de la toolbar más grandes */
        .tg-tools .tool-btn i { color: #2563EB; }
        .tg-layout .tool-btn i { color: #16A34A; }
        .tg-hist .tool-btn i { color: #D97706; }
        .tg-view .tool-btn i { color: #0D9488; }
        .tool-btn.danger i { color: #DC2626; }
        .tool-btn.active i { color: inherit; }

        .hidden-panel {
            width: 0 !important;
            opacity: 0 !important;
            overflow: hidden !important;
            padding: 0 !important;
            transition: width .2s, opacity .2s;
        }

        /* Capas */
        .layer-row {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 5px 6px;
            border-radius: 6px;
            font-size: 11px;
            color: var(--text);
            margin-bottom: 2px;
        }

        .layer-row.active {
            background: var(--btn-hover);
        }

        .layer-row .lname {
            flex: 1;
            cursor: pointer;
        }

        .layer-row button {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 15px;
            line-height: 1;
            padding: 0;
        }

        .layer-row button:hover {
            color: var(--text);
        }

        /* Botones del panel: OUTLINE de color (Flowbite/WireUI). Contorno azul, texto
           azul, fondo transparente; al hover se rellena con el color del borde. */
        .mini-btn,
        .prop-btn {
            margin-top: 6px;
            width: 100%;
            padding: 7px 10px;
            font-size: 12px;
            font-weight: 600;
            border: 1.5px solid #2563EB;
            background: transparent;
            color: #2563EB;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background .12s, border-color .12s, color .12s;
        }

        .mini-btn:hover,
        .prop-btn:hover {
            background: #2563EB;
            color: #fff;
        }

        /* Variante primaria (relleno sólido) para la acción principal (Aplicar). */
        .mini-btn.primary {
            background: #2563EB;
            border-color: #2563EB;
            color: #fff;
        }

        .mini-btn.primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #fff;
        }

        /* Inspector del elemento seleccionado */
        .insp {
            display: flex;
            flex-direction: column;
        }

        .insp-lbl {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--group-label);
            margin: 6px 0 2px;
        }

        .insp-inp {
            width: 100%;
            padding: 5px 7px;
            font-size: 12px;
            color: var(--text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 6px;
        }

        .insp-inp:focus {
            border-color: #4F46E5;
            outline: none;
        }

        .port-row {
            display: flex;
            gap: 4px;
            margin-bottom: 4px;
            align-items: center;
        }

        .port-inp {
            flex: 1;
            padding: 4px 6px;
            font-size: 11px;
            color: var(--text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: 5px;
        }

        .port-del {
            background: none;
            border: none;
            color: #EF4444;
            font-size: 16px;
            cursor: pointer;
            line-height: 1;
            padding: 0 2px;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--border-2);
            border-radius: 4px;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .55);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal-card {
            background: #fff;
            border-radius: 16px;
            padding: 24px;
            width: 460px;
            max-width: 94vw;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .3);
        }

        .modal-card h3 {
            margin: 0 0 16px;
            font-size: 16px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #111827;
        }

        .modal-card label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .04em;
            color: #6B7280;
            text-transform: uppercase;
            margin: 0 0 5px;
        }

        .modal-card input,
        .modal-card textarea,
        .modal-card select {
            width: 100%;
            padding: 9px 11px;
            font-size: 13px;
            color: #111827;
            background: #F9FAFB;
            border: 1px solid #D1D5DB;
            border-radius: 9px;
            margin-bottom: 14px;
            outline: none;
        }

        .modal-card input:focus,
        .modal-card textarea:focus,
        .modal-card select:focus {
            border-color: #3B82F6;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, .15);
        }

        .modal-row {
            display: flex;
            gap: 12px;
        }

        .modal-row>div {
            flex: 1;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 6px;
        }

        .btn-ghost {
            padding: 9px 18px;
            border: 1px solid #D1D5DB;
            background: #fff;
            border-radius: 9px;
            font-size: 13px;
            cursor: pointer;
            color: #374151;
        }

        .btn-primary {
            padding: 9px 20px;
            border: none;
            background: #2563EB;
            color: #fff;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-purple {
            padding: 9px 20px;
            border: none;
            background: #6B21A8;
            color: #fff;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .swatch-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 16px;
        }

        .swatch {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 2px;
        }

        .swatch .dot {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            border: 3px solid transparent;
            box-shadow: 0 0 0 1px #E5E7EB;
        }

        .swatch.sel .dot {
            border-color: #111827;
        }

        .swatch .swatch-lbl {
            font-size: 9px;
            color: #6B7280;
        }

        .seg-row {
            display: flex;
            gap: 8px;
            margin-bottom: 14px;
        }

        .seg {
            flex: 1;
            padding: 9px;
            border: 1px solid #D1D5DB;
            background: #fff;
            border-radius: 9px;
            cursor: pointer;
            font-size: 13px;
            color: #374151;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .seg.sel {
            background: #2563EB;
            color: #fff;
            border-color: #2563EB;
        }

        .vlan-head,
        .vlan-row {
            display: grid;
            grid-template-columns: 100px 1fr 1fr 28px;
            gap: 10px;
            align-items: center;
        }

        .vlan-head {
            margin-bottom: 6px;
        }

        .vlan-head span {
            font-size: 10px;
            font-weight: 700;
            color: #6B7280;
            text-transform: uppercase;
        }

        .vlan-row {
            margin-bottom: 8px;
        }

        .vlan-row input {
            margin: 0;
        }

        .row-del {
            background: none;
            border: none;
            color: #EF4444;
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
        }

        .add-row {
            width: 100%;
            padding: 9px;
            border: 1px dashed #93C5FD;
            background: #EFF6FF;
            color: #2563EB;
            border-radius: 9px;
            cursor: pointer;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .rows-scroll {
            max-height: 260px;
            overflow-y: auto;
        }

        .legend-row {
            display: grid;
            grid-template-columns: 48px 1fr 28px;
            gap: 10px;
            align-items: center;
            margin-bottom: 8px;
        }

        .legend-row input[type=color] {
            padding: 0;
            height: 32px;
            width: 100%;
            margin: 0;
            border-radius: 8px;
            cursor: pointer;
        }

        .legend-row input[type=text] {
            margin: 0;
        }

        /* Barra flotante del modo Región */
        .frame-bar {
            position: fixed;
            top: 70px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9998;
            display: flex;
            align-items: center;
            gap: 10px;
            background: #1E293B;
            color: #E2E8F0;
            padding: 8px 14px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .35);
            font-size: 13px;
        }

        .frame-bar button {
            padding: 5px 12px;
            font-size: 12px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Ventana de ayuda / atajos */
        .kbd {
            display: inline-block;
            min-width: 20px;
            padding: 2px 7px;
            font-size: 12px;
            color: #111827;
            background: #F3F4F6;
            border: 1px solid #D1D5DB;
            border-bottom-width: 2px;
            border-radius: 6px;
            text-align: center;
        }

        .help-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 28px;
        }

        .help-col h4 {
            margin: 14px 0 4px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #2563EB;
        }

        .help-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 6px 0;
            font-size: 13px;
            color: #374151;
            border-bottom: 1px solid #F3F4F6;
        }

        .help-row .k {
            display: flex;
            align-items: center;
            gap: 3px;
            flex-shrink: 0;
            color: #6B7280;
            font-size: 11px;
        }
    </style>
</head>

<body data-skin="blue" style="display:flex;flex-direction:column;height:100vh;overflow:hidden">

    <script>
        const PROJECT_ID = {{ $project->id }};
        const PROJECT_VERSION = {{ (int) ($project->version ?? 0) }}; // concurrencia optimista
        const PROJECT_NAME = @json($project->name);
        const CLIENT_NAME = @json($project->client->name ?? '');
        // Datos del cliente para el cajetín (W5). Línea compacta con lo que exista.
        const CLIENT_CONTACT = @json(optional($project->client)->contact ?? '');
        const CLIENT_PHONE = @json(optional($project->client)->phone ?? '');
        const CLIENT_EMAIL = @json(optional($project->client)->email ?? '');
        const CLIENT_ADDRESS = @json(optional($project->client)->address ?? '');
        const CLIENT_LINE = [CLIENT_CONTACT, CLIENT_PHONE, CLIENT_EMAIL, CLIENT_ADDRESS].filter(Boolean).join('  ·  ');
        const SAVED_JSON = @json($project->canvas_json);
        const CSRF_TOKEN = document.querySelector('meta[name=csrf-token]').content;
        const UPDATE_URL = @json(route('admin.assembler.update', $project));
        const INDEX_URL = @json(route('admin.assembler.index'));
        const ISO3D_URL = @json(route('admin.assembler.iso', $project));
        // Concurrencia: presencia de edición (heartbeat) + usuario actual.
        const PRESENCE_URL = @json(route('admin.assembler.presence', $project));
        const CURRENT_USER_ID = {{ (int) auth()->id() }};
        const CURRENT_USER_NAME = @json(auth()->user()->name ?? '');
        const LOGO_URL = @json(optional($project->client)->logo_path ? asset('storage/' . $project->client->logo_path) : null);
        // URL real por ícono (con su extensión): así los SVG del catálogo y las imágenes
        // personalizadas (PNG/JPG) en media/personalizados funcionan igual.
        const ICONS = @json(collect($iconCatalog)->flatMap(fn($c) => $c['icons'])->mapWithKeys(fn($i) => [$i['key'] => $i['url']]));
        @php $iconCat = []; foreach ($iconCatalog as $c) { foreach ($c['icons'] as $i) { $iconCat[$i['key']] = $c['slug']; } } @endphp
        const ICON_CAT = @json($iconCat); // clave de ícono → categoría (para puertos por tipo)
        @php $iconNames = []; foreach ($iconCatalog as $c) { foreach ($c['icons'] as $i) { $iconNames[$i['key']] = $i['name']; } } @endphp
        const ICON_NAMES = @json($iconNames); // clave de ícono → nombre visible (nombre por defecto al insertar)
        // A1: plantillas de Shapes servidas como datos (config/shapes.php). shapes.js las
        // hidrata sobre su semilla; si viene vacío usa las 7 por defecto (retrocompatible).
        const SHAPE_TEMPLATES = @json($shapeTemplates ?? []);
        const USER_SHAPE_TEMPLATES = @json($userShapeTemplates ?? []); // A2: sólo las del usuario
        // Exponer mapas y URL de subida para el módulo de paleta (inyectar sin recargar).
        window.ICONS = ICONS; window.ICON_NAMES = ICON_NAMES; window.ICON_CAT = ICON_CAT;
        window.SHAPE_TEMPLATES = SHAPE_TEMPLATES;
        window.USER_SHAPE_TEMPLATES = USER_SHAPE_TEMPLATES;
        // V1: categorías de shapes existentes (slug → etiqueta) para sugerencias e inyección.
        window.SHAPE_CATS = @json(collect($shapeCats ?? [])->mapWithKeys(fn ($c, $slug) => [$slug => $c['label']]));
        window.SHAPE_SAVE_URL = @json(route('admin.assembler.shape.save'));
        window.SHAPE_DELETE_URL = @json(route('admin.assembler.shape.delete'));
        window.SHAPE_IMAGE_UPLOAD_URL = @json(route('admin.assembler.shapeImage'));
        window.SHAPE_EXPORT_URL = @json(route('admin.assembler.shape.export'));
        window.SHAPE_IMPORT_URL = @json(route('admin.assembler.shape.import'));
        window.CUSTOM_ICON_URL = @json(route('admin.assembler.customIcon'));
        window.CUSTOM_ICON_DELETE_URL = @json(route('admin.assembler.customIcon.delete'));
        window.CUSTOM_ICON_RENAME_URL = @json(route('admin.assembler.customIcon.rename'));
    </script>

    {{-- ── Costura modular (Fase 0) ──────────────────────────────────────────
         Puente entre el monolito clásico (este Blade) y los módulos Vite, que son
         DIFERIDOS y corren después. Este <script> es CLÁSICO y temprano a
         propósito: window.NE debe existir antes de que arranque el monolito.
         No cambia el comportamiento del editor; sólo expone un bus + datos. --}}
    <script>
        (function () {
            const listeners = {};
            const bus = {
                on(evt, fn) { (listeners[evt] || (listeners[evt] = [])).push(fn); return () => bus.off(evt, fn); },
                off(evt, fn) { const a = listeners[evt]; if (a) { const i = a.indexOf(fn); if (i >= 0) a.splice(i, 1); } },
                emit(evt) {
                    const args = Array.prototype.slice.call(arguments, 1);
                    (listeners[evt] || []).forEach((fn) => { try { fn.apply(null, args); } catch (e) { console.error('[NE bus] ' + evt, e); } });
                },
            };
            window.NE = {
                bus,
                // Fase A: promesa que resuelve el módulo al cargar. init() la espera
                // (con timeout) antes de restaurar los devices, ya que el módulo es
                // diferido y createDevice vive ahí.
                ready: null,
                _resolveReady: null,
                state: {},           // el monolito publica handles vivos aquí (canvas, presets…)
                boot: {              // datos del servidor, legibles por los módulos
                    projectId: PROJECT_ID,
                    projectName: PROJECT_NAME,
                    clientName: CLIENT_NAME,
                    updateUrl: UPDATE_URL,
                    presenceUrl: PRESENCE_URL,
                    csrfToken: CSRF_TOKEN,
                    userId: CURRENT_USER_ID,
                    userName: CURRENT_USER_NAME,
                    indexUrl: INDEX_URL,
                    iso3dUrl: ISO3D_URL,
                    logoUrl: LOGO_URL,
                    savedJson: SAVED_JSON,
                    icons: ICONS,
                    iconCat: ICON_CAT,
                    shapeTemplates: SHAPE_TEMPLATES, // A1: plantillas de Shapes (datos)
                },
            };
            window.NE.ready = new Promise((resolve) => { window.NE._resolveReady = resolve; });
        })();
    </script>

    {{-- ── Barra de título (F-UI1 #21): nombre + volver + Ver en 3D ────────── --}}
    <div id="topbar"
        style="height:40px;display:flex;align-items:center;gap:10px;padding:0 12px;flex-shrink:0;border-bottom:1px solid var(--border-2);background:var(--panel-2);color:var(--text)">
        <a href="{{ route('admin.assembler.index') }}" title="Volver al listado"
            style="display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border:1px solid var(--border-2);border-radius:8px;background:var(--panel-1);color:var(--text);font-size:13px;font-weight:600;text-decoration:none"><i
                class="ri-arrow-left-line"></i> Volver</a>
        <span style="font-weight:600;font-size:14px">{{ $project->client->name ?? '' }} — {{ $project->name }}</span>
        <div style="flex:1"></div>
        <a href="{{ route('admin.assembler.iso', $project) }}" target="_blank" rel="noopener" class="tool-btn"
            title="Abrir el visor 3D en una pestaña nueva" style="background:#0EA5E9;color:#fff"><i
                class="ri-box-3-line"></i> Ver en 3D</a>
    </div>

    {{-- ── Barra de menús (F-UI2) — la construye el módulo menubar.js ──────── --}}
    <div id="menubar"></div>

    {{-- ── Toolbar (F-UI1 #22: sólo iconos + tooltip; responsive) ──────────── --}}
    <div id="toolbar" class="tb"
        style="height:48px;display:flex;align-items:center;gap:2px;padding:0 8px;flex-shrink:0;overflow-x:auto;flex-wrap:nowrap">
        <span class="tg-tools" style="display:contents">
        <button onclick="setTool('select')" id="btn-select" class="tool-btn" title="Seleccionar"><i class="ri-cursor-line"></i></button>
        <button onclick="setTool('connect')" id="btn-connect" class="tool-btn" title="Conectar"><i class="ri-share-line"></i></button>
        <button onclick="setTool('cable')" id="btn-cable" class="tool-btn"
            title="Cable 90° — trazo en ángulos rectos (clic por quiebre, Esc cancela)"><i class="ri-route-line"></i></button>
        <button onclick="addFreeText()" class="tool-btn" title="Texto"><i class="ri-text"></i></button>
        <button onclick="duplicateActive()" class="tool-btn" title="Duplicar (Ctrl+D)"><i class="ri-file-copy-line"></i></button>
        </span>

        <div class="tool-sep"></div>
        <span class="tg-layout" style="display:contents">
        <button onclick="showModal('topo-modal')" class="tool-btn" title="Ordenar en árbol jerárquico"><i class="ri-node-tree"></i></button>
        <button onclick="autoLayout()" class="tool-btn" title="Acomodo en cuadrícula"><i class="ri-layout-grid-line"></i></button>
        <button onclick="fitToContent()" class="tool-btn" title="Ajustar a contenido"><i class="ri-focus-3-line"></i></button>
        </span>

        <div class="tool-sep"></div>
        <span class="tg-hist" style="display:contents">
        <button onclick="undo()" id="btn-undo" class="tool-btn" title="Deshacer (Ctrl+Z)"><i class="ri-arrow-go-back-line"></i></button>
        <button onclick="redo()" id="btn-redo" class="tool-btn" title="Rehacer (Ctrl+Y)"><i class="ri-arrow-go-forward-line"></i></button>
        </span>

        <div class="tool-sep"></div>
        <button onclick="deleteSelected()" class="tool-btn danger" title="Eliminar (Supr)"><i class="ri-delete-bin-line"></i></button>

        {{-- Zoom (F-UI1 #11) — lógica en NE.ui (módulo ui.js) --}}
        <div class="tool-sep"></div>
        <span class="tg-zoom" style="display:contents">
        <button onclick="NE.ui.zoomBy(1/1.2)" class="tool-btn" title="Alejar"><i class="ri-zoom-out-line"></i></button>
        <button onclick="NE.ui.zoomReset()" id="zoom-label" class="tool-btn" title="Restablecer zoom (100%)"
            style="min-width:46px;justify-content:center;font-size:12px">100%</button>
        <button onclick="NE.ui.zoomBy(1.2)" class="tool-btn" title="Acercar"><i class="ri-zoom-in-line"></i></button>
        </span>

        {{-- Pantalla completa (F-UI1 #5) --}}
        <div class="tool-sep"></div>
        <button onclick="NE.ui.toggleFullscreen()" id="btn-fullscreen" class="tool-btn" title="Pantalla completa"><i class="ri-fullscreen-line"></i></button>
        <button onclick="showModal('help-modal')" class="tool-btn" title="Atajos y ayuda (?)"><i class="ri-question-line" style="color:#D97706"></i></button>

        <div style="flex:1"></div>

        <span class="tg-view" style="display:contents">
        <label class="tool-btn" style="gap:4px" title="Mostrar/ocultar cuadrícula"><input type="checkbox"
                id="grid-check" onchange="toggleGrid(this.checked)" style="margin:0;cursor:pointer"><i class="ri-grid-line"></i></label>
        <label class="tool-btn" style="gap:4px" title="Mostrar/ocultar límites de hoja (Carta)"><input type="checkbox"
                id="pages-check" onchange="togglePages(this.checked)" style="margin:0;cursor:pointer"><i class="ri-pages-line"></i></label>
        <select id="skin-select" class="tool-select" onchange="setSkin(this.value)" title="Tema del editor">
            <option value="blue">Tema: Azul</option>
            <option value="white">Tema: Blanco</option>
            <option value="black">Tema: Negro</option>
        </select>
        <button onclick="toggleSidebar()" class="tool-btn" title="Panel izquierdo"><i class="ri-layout-left-line"></i></button>
        <button onclick="toggleProps()" class="tool-btn" title="Panel derecho"><i class="ri-layout-right-line"></i></button>
        <button onclick="openTitleBlock()" class="tool-btn" title="Encabezado del PDF"><i class="ri-layout-top-line"></i></button>
        </span>

        {{-- Exportar se hace desde el menú Archivo → Exportar (el botón de barra se
             quitó porque su submenú se recortaba dentro de la barra de herramientas). --}}
        <button onclick="save()" class="tool-btn" style="background:#4F46E5;color:#fff" title="Guardar (Ctrl+S)"><i class="ri-save-line"></i></button>
        <span id="save-status" style="color:var(--text-muted);font-size:11px;margin-left:4px"></span>
    </div>

    {{-- Barra flotante del modo Región --}}
    <div id="frame-banner" class="frame-bar" style="display:none">
        <i class="ri-crop-line" style="color:#A855F7"></i>
        <span>Arrastra para enmarcar la región a exportar</span>
        <span style="color:#64748B">·</span>
        <button onclick="cancelFrame()" style="background:#334155;color:#E2E8F0"><span class="kbd">Esc</span>
            Cancelar</button>
    </div>
    <div id="frame-export-menu" class="frame-bar" style="display:none">
        <i class="ri-crop-line" style="color:#A855F7"></i>
        <span>Exportar región como:</span>
        <button onclick="exportRegion('png')" style="background:#2563EB;color:#fff">PNG</button>
        <button onclick="exportRegion('jpeg')" style="background:#16A34A;color:#fff">JPEG</button>
        <button onclick="cancelFrame()" style="background:#334155;color:#E2E8F0">Cancelar</button>
    </div>

    {{-- ── Cuerpo ───────────────────────────────────────────────────────── --}}
    <div style="display:flex;flex:1;min-height:0">

        <div id="sidebar" class="side" style="width:262px;display:flex;flex-direction:column;flex-shrink:0">
            <div id="icon-palette" style="flex:1;min-height:0;overflow-y:auto;padding:8px">
                <div id="palette-search-card" class="panel-card" style="border-left:3px solid #2563EB;margin-bottom:8px">
                    <div class="panel-section-title" style="color:#2563EB"><i class="ri-search-line"></i> Buscar</div>
                    <input id="palette-search" class="palette-search" type="text" placeholder="Buscar elemento…"
                        oninput="filterIcons(this.value)">
                </div>
                {{-- #17: expandir/colapsar horizontales, solo texto, fuera del buscador --}}
                <div class="palette-expcol">
                    <button onclick="expandAllCats(true)" title="Expandir todo">Expandir</button>
                    <button onclick="expandAllCats(false)" title="Colapsar todo">Colapsar</button>
                </div>
                <div class="palette-hint" style="margin:0 2px 8px"><span class="star">★</span> favoritas arriba</div>
                {{-- B2: Bloc de notas / Scratchpad (lo rellena scratchpad.js; costura mínima) --}}
                <div id="ne-scratchpad"></div>
                <div class="panel-section-title" style="color:#16A34A;margin:2px 2px 8px"><i class="ri-apps-2-line"></i>
                    Elementos</div>
                <div id="cats">
                    <div class="cat" data-slug="anotaciones" data-pinned="1">
                        <div class="cat-header" onclick="toggleCat(this)">
                            <span class="cat-star" style="visibility:hidden"><i class="ri-star-line"></i></span>
                            <span class="cat-title" style="color:#DB2777"><i class="ri-sticky-note-line"></i> Anotaciones</span>
                            <span class="cat-count">4</span>
                            <i class="cat-chevron ri-arrow-down-s-line"></i>
                        </div>
                        <div class="icon-grid cat-body" data-grid>
                            <button class="icon-btn" data-label="tabla vlan"
                                onclick="createVlanTable(240,180,[{vlan:'10',name:'VLAN',ip:'0.0.0.0/24'}],'VLAN')">
                                <i class="ri-table-2" style="color:#3B82F6"></i><span>Tabla VLAN</span>
                            </button>
                            <button class="icon-btn" data-label="info box"
                                onclick="createInfoBox(260,220,'','Info Box')">
                                <i class="ri-information-line" style="color:#A855F7"></i><span>Info Box</span>
                            </button>
                            <button class="icon-btn" data-label="entidad entity switch"
                                onclick="createEntity(280,180,{name:'Equipo',model:'',ip:'',port:''})">
                                <i class="ri-computer-line" style="color:#B91C1C"></i><span>Entidad</span>
                            </button>
                            <button class="icon-btn" data-label="leyenda legend"
                                onclick="createLegend(300,240,'Leyenda',[{color:'#F97316',label:'10 Gb'},{color:'#38BDF8',label:'1 Gb'}])">
                                <i class="ri-list-check-2" style="color:#EAB308"></i><span>Leyenda</span>
                            </button>
                        </div>
                    </div>

                    {{-- Shapes: equipos genéricos por plantilla (Fase C). Insertar por
                         clic o arrastrando, como los íconos SVG. --}}
                    <div class="cat" data-slug="shapes" data-pinned="1">
                        <div class="cat-header" onclick="toggleCat(this)">
                            <span class="cat-star" style="visibility:hidden"><i class="ri-star-line"></i></span>
                            <span class="cat-title" style="color:#0EA5E9"><i class="ri-router-line"></i> Shapes</span>
                            <span class="cat-count">7</span>
                            <i class="cat-chevron ri-arrow-down-s-line"></i>
                        </div>
                        <div class="icon-grid cat-body" data-grid>
                            <button class="icon-btn" data-label="switch 24 puertos shape generico"
                                draggable="true" ondragstart="dragShape(event,'switch-24')"
                                onclick="addShapeToCanvas('switch-24')">
                                <i class="ri-router-line" style="color:#14b8a6"></i><span>Switch 24</span>
                            </button>
                            <button class="icon-btn" data-label="switch 48 puertos shape generico"
                                draggable="true" ondragstart="dragShape(event,'switch-48')"
                                onclick="addShapeToCanvas('switch-48')">
                                <i class="ri-router-line" style="color:#6366f1"></i><span>Switch 48</span>
                            </button>
                            <button class="icon-btn" data-label="switch stack apilado 3 equipos shape generico"
                                draggable="true" ondragstart="dragShape(event,'switch-stack')"
                                onclick="addShapeToCanvas('switch-stack')">
                                <i class="ri-stack-line" style="color:#7c3aed"></i><span>Stack (3)</span>
                            </button>
                            <button class="icon-btn" data-label="router enrutador shape generico"
                                draggable="true" ondragstart="dragShape(event,'router')"
                                onclick="addShapeToCanvas('router')">
                                <i class="ri-router-fill" style="color:#22c55e"></i><span>Router</span>
                            </button>
                            <button class="icon-btn" data-label="firewall cortafuegos seguridad shape generico"
                                draggable="true" ondragstart="dragShape(event,'firewall')"
                                onclick="addShapeToCanvas('firewall')">
                                <i class="ri-shield-flash-line" style="color:#ef4444"></i><span>Firewall</span>
                            </button>
                            <button class="icon-btn" data-label="patch panel panel de parcheo shape generico"
                                draggable="true" ondragstart="dragShape(event,'patch-panel')"
                                onclick="addShapeToCanvas('patch-panel')">
                                <i class="ri-layout-grid-line" style="color:#94a3b8"></i><span>Patch 24</span>
                            </button>
                            <button class="icon-btn" data-label="access point ap wireless punto de acceso shape generico"
                                draggable="true" ondragstart="dragShape(event,'access-point')"
                                onclick="addShapeToCanvas('access-point')">
                                <i class="ri-wifi-line" style="color:#06b6d4"></i><span>AP</span>
                            </button>
                        </div>
                    </div>

                    {{-- V1: categorías de Shapes por vendor/categoría (creadas por el usuario). --}}
                    @foreach ($shapeCats ?? [] as $slug => $scat)
                        <div class="cat" data-slug="shape-{{ $slug }}" data-shapecat="1" data-fav="0">
                            <div class="cat-header" onclick="toggleCat(this)">
                                <span class="cat-star" style="visibility:hidden"><i class="ri-star-line"></i></span>
                                <span class="cat-title" style="color:#0EA5E9"><i class="ri-shape-line"></i> {{ $scat['label'] }}</span>
                                <span class="cat-count">{{ count($scat['items']) }}</span>
                                <i class="cat-chevron ri-arrow-down-s-line"></i>
                            </div>
                            <div class="icon-grid cat-body" data-grid>
                                @foreach ($scat['items'] as $us)
                                    <button class="icon-btn" data-user-shape="1" data-key="{{ $us['id'] }}" data-cat="{{ $slug }}"
                                        data-label="{{ strtolower($us['label'] . ' ' . $us['id'] . ' ' . $scat['label']) }}"
                                        draggable="true" ondragstart="dragShape(event,'{{ $us['id'] }}')"
                                        onclick="addShapeToCanvas('{{ $us['id'] }}')">
                                        <i class="ri-router-line" style="color:{{ $us['accent'] ?? '#0EA5E9' }}"></i><span>{{ $us['shortLabel'] ?? $us['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @foreach ($iconCatalog as $cat)
                        <div class="cat" data-slug="{{ $cat['slug'] }}"
                            data-fav="{{ $cat['favorite'] ? '1' : '0' }}">
                            <div class="cat-header" onclick="toggleCat(this)">
                                <button class="cat-star"
                                    onclick="event.stopPropagation(); toggleFav('{{ $cat['slug'] }}')"
                                    title="Marcar favorita"><i class="ri-star-line"></i></button>
                                <span class="cat-title">{{ $cat['label'] }}</span>
                                <span class="cat-count">{{ count($cat['icons']) }}</span>
                                <i class="cat-chevron ri-arrow-down-s-line"></i>
                            </div>
                            <div class="icon-grid cat-body" data-grid>
                                @foreach ($cat['icons'] as $ic)
                                    <button class="icon-btn"
                                        data-label="{{ strtolower($ic['name'] . ' ' . $ic['key']) }}"
                                        data-key="{{ $ic['key'] }}"
                                        draggable="true" ondragstart="dragIcon(event, '{{ $ic['key'] }}')"
                                        onclick="addIconToCanvas('{{ $ic['key'] }}')">
                                        <img src="{{ $ic['url'] ?? asset('storage/media/' . $ic['key'] . '.svg') }}"
                                            alt="{{ $ic['name'] }}" loading="lazy">
                                        <span>{{ $ic['name'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                {{-- #3: elegir categorías visibles + #4 subir imagen personalizada (palette.js) --}}
                <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
                    <button class="palette-catbtn" onclick="if(window.NE&&NE.palette)NE.palette.openModal()"
                        title="Elegir categorías"><i class="ri-add-line"></i> Categorías</button>
                    <button class="palette-catbtn" onclick="if(window.NE&&NE.palette)NE.palette.addImages()"
                        title="Gestionar imágenes personalizadas (subir, renombrar, eliminar)"><i class="ri-image-add-line"></i> Añadir imagen</button>
                    <button class="palette-catbtn" onclick="if(window.NE&&NE.shapeBuilder)NE.shapeBuilder.manage()"
                        title="Ver, crear, editar y eliminar Shapes"><i class="ri-shape-line"></i> Shapes</button>
                </div>
            </div>
        </div>

        <div id="canvas-wrap" class="cwrap" style="flex:1;overflow:hidden;position:relative"
            ondragover="event.preventDefault()" ondrop="dropIcon(event)">
            <canvas id="c"></canvas>
            {{-- Minimapa (vista general + navegación) --}}
            <div id="minimap-box"
                style="position:absolute;bottom:12px;right:12px;z-index:50;background:rgba(255,255,255,.94);border:2px solid #6366F1;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,.18);overflow:hidden">
                <div
                    style="display:flex;align-items:center;justify-content:space-between;padding:3px 8px;font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#fff;background:#6366F1">
                    <span><i class="ri-map-2-line"></i> Mapa</span>
                    <button onclick="toggleMinimap()" id="mm-toggle" title="Mostrar/ocultar"
                        style="border:none;background:none;cursor:pointer;color:#fff;font-size:13px;line-height:1;padding:0"><i
                            class="ri-subtract-line"></i></button>
                </div>
                <canvas id="minimap" width="200" height="150"
                    style="display:block;cursor:pointer;background:#f8fafc"></canvas>
            </div>
        </div>

        <div id="props-panel" class="props" style="width:260px;overflow-y:auto;padding:12px;flex-shrink:0">
            <div class="panel-card" style="border-left:3px solid #6366F1">
                <div class="panel-section-title" style="color:#6366F1"><i class="ri-stack-line"></i> Capas</div>
                <div id="layers-list"></div>
                <button class="mini-btn" onclick="addLayer()"><i class="ri-add-line"></i> Nueva capa</button>
                <button class="mini-btn" onclick="assignSelectionToActiveLayer()"><i class="ri-folder-transfer-line"></i>
                    Mover selección aquí</button>
            </div>

            <div class="panel-card" style="border-left:3px solid #2563EB">
                <div class="panel-section-title" style="color:#2563EB"><i class="ri-settings-3-line"></i> Propiedades</div>
                <div id="props-body" style="font-size:11px;color:var(--text-muted)">Selecciona un objeto para ver sus
                    propiedades.</div>
                {{-- F-DER: sección de geometría (Tamaño/Posición/Rotación/Voltear); la llena el módulo rightpanel.js --}}
                <div id="ne-geom"></div>
            </div>

            {{-- Tarjeta "Canvas" (nodos/conexiones) movida a la barra de estado inferior. --}}

            {{-- Leyenda oculta por ahora (se conserva el código y el #legend se sigue poblando) --}}
            <div class="panel-card" style="border-left:3px solid #7C3AED;display:none">
                <div class="panel-section-title" style="color:#7C3AED"><i class="ri-git-commit-line"></i> Leyenda</div>
                <div id="legend" style="font-size:10px"></div>
            </div>
        </div>
    </div>

    {{-- ── Barra de estado inferior (F-DER #16 + statusbar.js) ─────────────── --}}
    <div id="ne-statusbar"></div>

    {{-- ── Modal conexión ───────────────────────────────────────────────── --}}
    <div id="connect-modal" class="modal-overlay">
        <div class="modal-card">
            <h3><i class="ri-git-merge-line" style="color:#2563EB"></i> Puertos de conexión</h3>
            <div class="modal-row">
                <div id="conn-from-wrap"><label>Puerto origen</label><input id="conn-from" type="text"
                        placeholder="ej. Gi0/1"></div>
                <div id="conn-to-wrap"><label>Puerto destino</label><input id="conn-to" type="text"
                        placeholder="ej. Gi0/2"></div>
            </div>
            <label>Color del enlace</label>
            <div id="conn-colors" class="swatch-row"></div>
            <label>Trazo</label>
            <div class="seg-row">
                <button type="button" id="seg-straight" class="seg" onclick="selectRouting('straight')"><i
                        class="ri-subtract-line"></i> Recto</button>
                <button type="button" id="seg-ortho" class="seg" onclick="selectRouting('orthogonal')"><i
                        class="ri-corner-down-right-line"></i> Ortogonal</button>
            </div>
            <div class="modal-row">
                <div>
                    <label>Velocidad</label>
                    <select id="conn-speed">
                        <option value="">—</option>
                        <option value="100 Mb">100 Mb</option>
                        <option value="1 Gb">1 Gb</option>
                        <option value="10 Gb">10 Gb</option>
                        <option value="25 Gb">25 Gb</option>
                        <option value="40 Gb">40 Gb</option>
                        <option value="100 Gb">100 Gb</option>
                    </select>
                </div>
                <div>
                    <label>Medio</label>
                    <select id="conn-media">
                        <option value="">—</option>
                        <option value="Cobre">Cobre</option>
                        <option value="Fibra">Fibra</option>
                    </select>
                </div>
            </div>
            <div class="modal-actions">
                <button class="btn-ghost" onclick="skipConnect()">Omitir</button>
                <button class="btn-primary" onclick="applyConnect()">Aceptar</button>
            </div>
        </div>
    </div>

    {{-- ── Modal nodo ───────────────────────────────────────────────────── --}}
    <div id="node-modal" class="modal-overlay">
        <div class="modal-card" style="width:380px">
            <label>Nombre del elemento</label>
            <input id="node-name" type="text" placeholder="Nombre del elemento">
            <label>Dirección IP</label>
            <input id="node-ip" type="text" placeholder="Ej. 192.168.1.1">
            <div class="modal-actions">
                <button class="btn-ghost" onclick="closeNodeModal()">Cancelar</button>
                <button class="btn-primary" onclick="applyNodeEdit()">Aceptar</button>
            </div>
        </div>
    </div>

    {{-- ── Modal VLAN ───────────────────────────────────────────────────── --}}
    <div id="vlan-modal" class="modal-overlay">
        <div class="modal-card" style="width:640px">
            <h3><i class="ri-table-2" style="color:#2563EB"></i> Editor de Tabla VLAN</h3>
            <label>Título de la tabla</label>
            <input id="vlan-title" type="text" placeholder="Ej. VLANs Piso 3">
            <div class="vlan-head"><span>VLAN ID</span><span>Nombre</span><span>Subred</span><span></span></div>
            <div id="vlan-rows" class="rows-scroll"></div>
            <button class="add-row" onclick="vlanAddRow()">+ Agregar fila</button>
            <label style="margin-top:12px">Anclar a un equipo (opcional)</label>
            <select id="vlan-anchor"></select>
            <hr style="border:none;border-top:1px solid #E5E7EB;margin:12px 0">
            <div class="modal-actions">
                <button class="btn-ghost" onclick="hideModal('vlan-modal')">Cancelar</button>
                <button class="btn-primary" onclick="applyVlanEdit()">Guardar tabla</button>
            </div>
        </div>
    </div>

    {{-- ── Modal Info Box ───────────────────────────────────────────────── --}}
    <div id="info-modal" class="modal-overlay">
        <div class="modal-card">
            <h3><i class="ri-information-line" style="color:#6B21A8"></i> Editor de Info Box</h3>
            <label>Título</label>
            <input id="info-title" type="text" placeholder="Info Box">
            <label>Contenido (texto libre)</label>
            <textarea id="info-text" style="height:130px;font-family:monospace;font-size:13px"></textarea>
            <label>Anclar a un equipo (opcional)</label>
            <select id="info-anchor"></select>
            <div class="modal-actions">
                <button class="btn-ghost" onclick="hideModal('info-modal')">Cancelar</button>
                <button class="btn-purple" onclick="applyInfoEdit()">Guardar</button>
            </div>
        </div>
    </div>

    {{-- ── Modal Cajetín / encabezado ───────────────────────────────────── --}}
    <div id="titleblock-modal" class="modal-overlay">
        <div class="modal-card" style="width:460px">
            <h3><i class="ri-layout-top-line" style="color:#2563EB"></i> Encabezado</h3>
            <p style="font-size:11px;color:#64748B;margin:0 0 12px">Aparece en cada hoja del PDF (y opcionalmente en
                las imágenes).</p>
            <label>Título</label>
            <input id="tb-title" type="text" placeholder="Ej: Universidad / Empresa">
            <label>Subtítulo</label>
            <input id="tb-subtitle" type="text" placeholder="Ej: Diagrama lógico — Edificio G">
            <div class="modal-row">
                <div><label>Versión</label><input id="tb-version" type="text" placeholder="1.0"></div>
                <div><label>Fecha</label><input id="tb-date" type="text" placeholder="Marzo 2025"></div>
            </div>
            <label
                style="display:flex;align-items:center;gap:8px;text-transform:none;font-weight:400;color:#374151;font-size:13px">
                <input type="checkbox" id="tb-onimg" style="width:auto;margin:0"> Incluir el encabezado también en
                las imágenes PNG/JPEG
            </label>
            <div class="modal-actions">
                <button class="btn-ghost" onclick="hideModal('titleblock-modal')">Cancelar</button>
                <button class="btn-primary" onclick="applyTitleBlock()">Guardar</button>
            </div>
        </div>
    </div>

    {{-- ── Modal Entidad ────────────────────────────────────────────────── --}}
    <div id="entity-modal" class="modal-overlay">
        <div class="modal-card" style="width:420px">
            <h3><i class="ri-computer-line" style="color:#B91C1C"></i> Editar entidad</h3>
            <label>Nombre</label>
            <input id="entity-name" type="text" placeholder="Ej: UACM-DPB">
            <div class="modal-row">
                <div><label>Modelo</label><input id="entity-model" type="text" placeholder="Ej: 5420F-48p"></div>
                <div><label>IP</label><input id="entity-ip" type="text" placeholder="Ej: 172.16.1.8"></div>
            </div>
            <div class="modal-row">
                <div><label>Puerto de enlace</label><input id="entity-port" type="text"
                        placeholder="Ej: Ethernet 1/50"></div>
                <div><label>Color de encabezado</label><input id="entity-color" type="color" value="#7C2D2D"
                        style="height:40px"></div>
            </div>
            <label>Anclar a un equipo (opcional)</label>
            <select id="entity-anchor"></select>
            <div class="modal-actions">
                <button class="btn-ghost" onclick="hideModal('entity-modal')">Cancelar</button>
                <button class="btn-primary" onclick="applyEntityEdit()">Guardar</button>
            </div>
        </div>
    </div>

    {{-- ── Modal Leyenda ────────────────────────────────────────────────── --}}
    <div id="legend-modal" class="modal-overlay">
        <div class="modal-card" style="width:480px">
            <h3><i class="ri-list-check-2" style="color:#EAB308"></i> Editor de Leyenda</h3>
            <label>Título</label>
            <input id="legend-title" type="text" placeholder="Leyenda">
            <div id="legend-rows" class="rows-scroll"></div>
            <button class="add-row" onclick="legendAddRow()">+ Agregar fila</button>
            <hr style="border:none;border-top:1px solid #E5E7EB;margin:12px 0">
            <div class="modal-actions">
                <button class="btn-ghost" onclick="hideModal('legend-modal')">Cancelar</button>
                <button class="btn-primary" onclick="applyLegendEdit()">Guardar</button>
            </div>
        </div>
    </div>

    {{-- ── Modal renombrar capa ─────────────────────────────────────────── --}}
    <div id="layer-modal" class="modal-overlay">
        <div class="modal-card" style="width:380px">
            <label>Nombre de la capa</label>
            <input id="layer-name" type="text" placeholder="Ej: Sitio principal"
                onkeydown="if(event.key==='Enter'){event.preventDefault();applyLayerRename();}">
            <div class="modal-actions">
                <button class="btn-ghost" onclick="hideModal('layer-modal')">Cancelar</button>
                <button class="btn-primary" onclick="applyLayerRename()">Guardar</button>
            </div>
        </div>
    </div>

    {{-- ── Modal Ordenar Topología (layout en árbol) ────────────────────── --}}
    <div id="topo-modal" class="modal-overlay">
        <div class="modal-card" style="width:420px">
            <h3><i class="ri-node-tree" style="color:#16A34A"></i> Ordenar Topología</h3>
            <p style="color:var(--text-muted);font-size:12px;margin:2px 0 12px">Elige la dirección del árbol:</p>
            <div style="display:flex;gap:12px">
                <button class="topo-opt" onclick="applyTreeLayout('V')"><i class="ri-git-commit-line" style="font-size:22px"></i><span>&#8595; Vertical</span></button>
                <button class="topo-opt" onclick="applyTreeLayout('H')"><i class="ri-git-branch-line" style="font-size:22px"></i><span>&#8594; Horizontal</span></button>
            </div>
            <div class="modal-actions" style="margin-top:12px">
                <button class="btn-ghost" style="width:100%" onclick="hideModal('topo-modal')">Cancelar</button>
            </div>
        </div>
    </div>
    <style>
        .topo-opt { flex:1;display:flex;flex-direction:column;align-items:center;gap:8px;padding:16px 10px;border:1px solid var(--border,#cbd5e1);border-radius:10px;background:#f8fafc;cursor:pointer;color:#334155;font-size:13px }
        .topo-opt:hover { background:#eef2ff;border-color:#6366f1 }
    </style>

    {{-- ── Modal Ayuda / atajos ─────────────────────────────────────────── --}}
    <div id="help-modal" class="modal-overlay">
        <div class="modal-card" style="width:660px">
            <h3><i class="ri-keyboard-line" style="color:#2563EB"></i> Cómo moverte y trabajar en el lienzo</h3>
            <div class="help-grid">
                <div class="help-col">
                    <h4>Navegación</h4>
                    <div class="help-row"><span>Acercar / alejar (zoom)</span><span class="k"><span
                                class="kbd">Rueda</span></span></div>
                    <div class="help-row"><span>Mover el lienzo (pan)</span><span class="k"><span
                                class="kbd">Espacio</span>+<span class="kbd">Arrastrar</span></span></div>
                    <div class="help-row"><span>Ajustar todo a la vista</span><span class="k">botón
                            <b>Ajustar</b></span></div>
                    <div class="help-row"><span>Ordenar nodos en grilla</span><span class="k">botón
                            <b>Layout</b></span></div>
                </div>
                <div class="help-col">
                    <h4>Elementos</h4>
                    <div class="help-row"><span>Agregar equipo</span><span class="k">clic o arrastra de la
                            paleta</span></div>
                    <div class="help-row"><span>Editar nombre e IP</span><span class="k"><span
                                class="kbd">Doble&nbsp;clic</span></span></div>
                    <div class="help-row"><span>Mover</span><span class="k"><span
                                class="kbd">Arrastrar</span></span></div>
                    <div class="help-row"><span>Eliminar selección</span><span class="k"><span
                                class="kbd">Supr</span></span></div>
                </div>
                <div class="help-col">
                    <h4>Conexiones</h4>
                    <div class="help-row"><span>Crear</span><span class="k"><span class="kbd">C</span> · clic
                            origen y destino</span></div>
                    <div class="help-row"><span>Agregar punto (vértice)</span><span class="k"><span
                                class="kbd">Doble&nbsp;clic</span> en la línea</span></div>
                    <div class="help-row"><span>Mover un punto</span><span class="k">arrastra el punto
                            azul</span></div>
                    <div class="help-row"><span>Quitar un punto</span><span class="k"><span
                                class="kbd">Doble&nbsp;clic</span> en el punto</span></div>
                    <div class="help-row"><span>Recto / Ortogonal</span><span class="k">panel Propiedades</span>
                    </div>
                </div>
                <div class="help-col">
                    <h4>Herramientas y archivo</h4>
                    <div class="help-row"><span>Herramienta seleccionar</span><span class="k"><span
                                class="kbd">V</span></span></div>
                    <div class="help-row"><span>Herramienta conectar</span><span class="k"><span
                                class="kbd">C</span></span></div>
                    <div class="help-row"><span>Guardar</span><span class="k"><span
                                class="kbd">Ctrl</span>+<span class="kbd">S</span></span></div>
                    <div class="help-row"><span>Deshacer / Rehacer</span><span class="k"><span
                                class="kbd">Ctrl</span>+<span class="kbd">Z</span> / <span
                                class="kbd">Ctrl</span>+<span class="kbd">Y</span></span></div>
                    <div class="help-row"><span>Exportar</span><span class="k">menú <b>Exportar</b></span></div>
                </div>
            </div>
            <p style="font-size:11px;color:#9CA3AF;margin:14px 0 0">El diagrama se autoguarda cada 30 segundos. Abre
                esta ayuda cuando quieras con la tecla <span class="kbd">?</span>.</p>
            <div class="modal-actions">
                <button class="btn-primary" onclick="hideModal('help-modal')">Entendido</button>
            </div>
        </div>
    </div>

    {{-- Menú contextual (clic derecho sobre un elemento) --}}
    <div id="ctx-menu"
        style="display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #cbd5e1;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.15);padding:4px;min-width:180px;font-size:13px">
    </div>
    {{-- Tooltip al pasar el mouse por un equipo/enlace --}}
    <div id="hover-tip"
        style="display:none;position:fixed;z-index:10000;pointer-events:none;background:#1e293b;color:#f1f5f9;border:1px solid #0f172a;border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,.3);padding:8px 10px;font-size:12px;max-width:240px;line-height:1.5">
    </div>
    {{-- Popover para elegir puerto al conectar --}}
    <div id="port-popover" style="display:none"></div>
    <style>
        #port-popover {
            position: fixed; z-index: 10001; background: #0f172a; color: #e2e8f0;
            border: 1px solid #1e293b; border-radius: 12px; box-shadow: 0 12px 30px rgba(0,0,0,.4);
            padding: 12px; max-width: 340px; font-family: monospace;
        }
        #port-popover .pp-title { font-size: 12px; font-weight: 700; color: #38bdf8; margin-bottom: 10px; letter-spacing: .03em; }
        #port-popover .pp-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
        #port-popover .pp-port {
            background: #0b1220; border: 1px solid #1d4ed8; color: #93c5fd; border-radius: 8px;
            padding: 6px 8px; font-size: 11px; cursor: pointer; font-family: monospace; white-space: nowrap;
        }
        #port-popover .pp-port:hover { background: #1d4ed8; color: #fff; }
        #port-popover .pp-port.used { border-color: #334155; color: #475569; cursor: not-allowed; opacity: .55; }
        #mini-toast {
            display: none; position: fixed; left: 50%; bottom: 60px; transform: translateX(-50%);
            z-index: 10002; background: #b91c1c; color: #fff; padding: 8px 16px; border-radius: 8px;
            font-size: 13px; box-shadow: 0 6px 20px rgba(0,0,0,.3);
        }
    </style>
    <style>
        #ctx-menu .ctx-item {
            padding: 7px 10px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            gap: 8px;
            align-items: center;
            color: #334155
        }

        #ctx-menu .ctx-item:hover {
            background: #eef2ff;
            color: #1e293b
        }

        #ctx-menu .ctx-sep {
            height: 1px;
            background: #e2e8f0;
            margin: 4px 6px
        }

        #ctx-menu .ctx-item.danger:hover {
            background: #fee2e2;
            color: #b91c1c
        }
    </style>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <script>
        const LINK_PRESETS = {
            intra: {
                label: 'Intra-área',
                stroke: '#3B82F6',
                dash: null,
                width: 2
            },
            inter: {
                label: 'Inter-área',
                stroke: '#F97316',
                dash: [8, 4],
                width: 2
            },
            wan: {
                label: 'WAN',
                stroke: '#EF4444',
                dash: [8, 4],
                width: 2
            },
            lan: {
                label: 'LAN',
                stroke: '#22C55E',
                dash: null,
                width: 1.5
            },
            trunk: {
                label: 'Trunk 802.1Q',
                stroke: '#EAB308',
                dash: null,
                width: 2.5
            },
            ospf: {
                label: 'OSPF/Routing',
                stroke: '#A855F7',
                dash: [4, 3],
                width: 1.5
            },
            stack: {
                label: 'Stack',
                stroke: '#7C3AED',
                dash: null,
                width: 9
            },
            enlace: {
                label: 'Enlace',
                stroke: '#0EA5E9',
                dash: null,
                width: 2
            },
            gray: {
                label: 'Neutro',
                stroke: '#9CA3AF',
                dash: null,
                width: 1.5
            },
        };
        const TEXT_COLORS = ['#111827', '#6B7280', '#2563EB', '#EF4444', '#16A34A', '#F97316', '#7C3AED', '#FFFFFF'];
        // Fase 0: comparte constantes con los módulos (sólo lectura; no se quitan de aquí).
        if (window.NE) { window.NE.state.linkPresets = LINK_PRESETS; window.NE.state.textColors = TEXT_COLORS; }
        // Cajetín / encabezado (persistido en el diagrama)
        let titleBlock = {
            title: '',
            subtitle: '',
            version: '1.0',
            date: '',
            includeInImages: false
        };
        // Costura para módulos (p.ej. exporthtml.js): getter con closure sobre el
        // binding `titleBlock`, así refleja el valor vigente aunque se reasigne.
        if (window.NE) window.NE.state.getTitleBlock = () => titleBlock;
        let LOGO_IMG = null,
            LOGO_DATA = null; // logo del cliente para el cajetín

        // ── Capas ─────────────────────────────────────────────────────────────
        let layers = [{
            id: 'layer1',
            name: 'Capa 1',
            visible: true
        }];
        let activeLayerId = 'layer1';

        function layerVisible(id) {
            const l = layers.find((x) => x.id === id);
            return l ? l.visible : true;
        }

        function renderLayers() {
            document.getElementById('layers-list').innerHTML = layers.map((l) =>
                `<div class="layer-row ${l.id === activeLayerId ? 'active' : ''}">
                <button onclick="toggleLayerVisible('${l.id}')" title="Mostrar/ocultar"><i class="${l.visible ? 'ri-eye-line' : 'ri-eye-off-line'}"></i></button>
                <span class="lname" onclick="setActiveLayer('${l.id}')" title="Hacer activa">${l.name}</span>
                <button onclick="duplicateLayer('${l.id}')" title="Duplicar capa (mismos elementos en una capa nueva)"><i class="ri-file-copy-line"></i></button>
                <button onclick="renameLayer('${l.id}')" title="Renombrar"><i class="ri-edit-line"></i></button>
                ${layers.length > 1 ? `<button onclick="deleteLayer('${l.id}')" title="Eliminar capa"><i class="ri-close-line"></i></button>` : ''}
            </div>`).join('');
        }

        function applyLayerVisibility() {
            canvas.getObjects().forEach((o) => {
                if (o.isPage) return; // los límites de hoja no dependen de capas
                const vis = layerVisible(o.layer || 'layer1');
                o.visible = vis;
                if (o.elementType !== 'badge') {
                    o.selectable = vis;
                    o.evented = vis;
                }
            });
            const act = canvas.getActiveObject();
            if (act && !act.visible) canvas.discardActiveObject();
            canvas.requestRenderAll();
        }

        function toggleLayerVisible(id) {
            const l = layers.find((x) => x.id === id);
            if (!l) return;
            l.visible = !l.visible;
            applyLayerVisibility();
            renderLayers();
        }

        function setActiveLayer(id) {
            activeLayerId = id;
            renderLayers();
        }

        function addLayer() {
            const id = 'layer_' + Date.now();
            layers.push({
                id,
                name: 'Capa ' + (layers.length + 1),
                visible: true
            });
            activeLayerId = id;
            renderLayers();
            pushHistory();
        }
        let _renamingLayer = null;

        function renameLayer(id) {
            const l = layers.find((x) => x.id === id);
            if (!l) return;
            _renamingLayer = id;
            document.getElementById('layer-name').value = l.name;
            showModal('layer-modal');
            setTimeout(() => {
                const n = document.getElementById('layer-name');
                n.focus();
                n.select();
            }, 30);
        }

        function applyLayerRename() {
            if (!_renamingLayer) return;
            const l = layers.find((x) => x.id === _renamingLayer);
            const v = document.getElementById('layer-name').value.trim();
            if (l && v) {
                l.name = v;
                renderLayers();
                pushHistory();
            }
            hideModal('layer-modal');
            _renamingLayer = null;
        }

        function deleteLayer(id) {
            if (layers.length <= 1) return;
            const fallback = layers.find((x) => x.id !== id).id;
            canvas.getObjects().forEach((o) => {
                if ((o.layer || 'layer1') === id) o.layer = fallback;
            });
            layers = layers.filter((x) => x.id !== id);
            if (activeLayerId === id) activeLayerId = fallback;
            applyLayerVisibility();
            renderLayers();
            pushHistory();
        }

        function assignSelectionToActiveLayer() {
            const objs = canvas.getActiveObjects();
            if (!objs.length) return;
            objs.forEach((o) => {
                o.layer = activeLayerId;
                if (o.isEdge) {
                    if (o._badgeFrom) o._badgeFrom.layer = activeLayerId;
                    if (o._badgeTo) o._badgeTo.layer = activeLayerId;
                }
            });
            applyLayerVisibility();
            pushHistory();
        }

        // ── Temas ───────────────────────────────────────────────────────────────
        function setSkin(s) {
            document.body.setAttribute('data-skin', s);
            try {
                localStorage.setItem('editor-skin', s);
            } catch (e) {}
            const sel = document.getElementById('skin-select');
            if (sel) sel.value = s;
            // El color del lienzo lo aporta el contenedor (.cwrap) vía CSS; el canvas de Fabric queda transparente.
            canvas.renderAll();
        }

        // ── Canvas init ───────────────────────────────────────────────────────
        const SIDEBAR_W = 190,
            PROPS_W = 260,
            TOOLBAR_H = 56,
            STATUSBAR_H = 34; // barra de estado inferior (statusbar.js)
        const canvas = new fabric.Canvas('c', {
            width: window.innerWidth - SIDEBAR_W - PROPS_W,
            height: window.innerHeight - TOOLBAR_H - STATUSBAR_H,
            selection: true,
            backgroundColor: 'transparent'
        });
        canvas.targetFindTolerance = 8;
        // Respeta el orden Z en la detección de clic: así los handles (traídos al frente)
        // se pueden agarrar aunque queden encima del elemento activo.
        canvas.preserveObjectStacking = true;
        // Fase B: escalado uniforme por defecto (esquinas mantienen proporción; Shift
        // libera; los tiradores de los lados estiran un solo eje). Es el default de
        // Fabric; se deja explícito por claridad.
        canvas.uniformScaling = true;

        // Fase 0: publica el canvas para los módulos y avisa que ya está listo.
        if (window.NE) { window.NE.state.canvas = canvas; window.NE.bus.emit('canvas:ready', canvas); }

        function resizeCanvas() {
            const l = document.getElementById('sidebar').classList.contains('hidden-panel') ? 0 : SIDEBAR_W;
            const r = document.getElementById('props-panel').classList.contains('hidden-panel') ? 0 : PROPS_W;
            canvas.setWidth(window.innerWidth - l - r);
            canvas.setHeight(window.innerHeight - TOOLBAR_H - STATUSBAR_H);
            canvas.renderAll();
        }
        window.addEventListener('resize', resizeCanvas);

        canvas.on('mouse:wheel', function(opt) {
            const delta = opt.e.deltaY;
            let zoom = canvas.getZoom();
            zoom *= 0.999 ** delta;
            zoom = Math.min(Math.max(zoom, 0.1), 5);
            canvas.zoomToPoint({
                x: opt.e.offsetX,
                y: opt.e.offsetY
            }, zoom);
            opt.e.preventDefault();
            opt.e.stopPropagation();
        });

        let isPanning = false;
        document.addEventListener('keydown', (e) => {
            if (e.code === 'Space' && !isEditingText()) isPanning = true;
        });
        document.addEventListener('keyup', (e) => {
            if (e.code === 'Space') isPanning = false;
        });
        canvas.on('mouse:down', (opt) => {
            if (isPanning) {
                canvas.isDragging = true;
                canvas.selection = false;
                canvas.lastPosX = opt.e.clientX;
                canvas.lastPosY = opt.e.clientY;
            }
        });
        canvas.on('mouse:move', (opt) => {
            if (canvas.isDragging) {
                const vpt = canvas.viewportTransform;
                vpt[4] += opt.e.clientX - canvas.lastPosX;
                vpt[5] += opt.e.clientY - canvas.lastPosY;
                canvas.requestRenderAll();
                canvas.lastPosX = opt.e.clientX;
                canvas.lastPosY = opt.e.clientY;
            }
        });
        canvas.on('mouse:up', () => {
            canvas.isDragging = false;
            if (currentTool === 'select') canvas.selection = true;
            if (_draggedHandleEdge) {
                showEdgeHandles(_draggedHandleEdge);
                pushHistory();
                _draggedHandleEdge = null;
            } else if (_handleEdge) showEdgeHandles(_handleEdge); // re-encaja handles si se movió un nodo
        });

        // ── Geometría ───────────────────────────────────────────────────────────
        function absCenter(obj) {
            if (obj.group) return fabric.util.transformPoint(obj.getCenterPoint(), obj.group.calcTransformMatrix());
            return obj.getCenterPoint();
        }
        // Elementos que pueden ser extremo de una conexión: equipos (switch) y entidades
        function isConnectable(o) {
            return !!(o && (o.nodeType === 'switch' || o.elementType === 'entity' || o.elementType === 'device'));
        }

        function findNodeById(id) {
            return canvas.getObjects().find((o) => o.connId === id);
        }

        // ── Anclas de anotaciones (VLAN / Info / Entidad → equipo) ───────────────
        function connectableOptionsHtml(selected) {
            const items = canvas.getObjects().filter((o) => o.connId).map((o) => ({
                id: o.connId,
                name: (o.nodeData && o.nodeData.label) || (o.entityData && o.entityData.name) || 'Elemento'
            }));
            return '<option value="">— Sin anclar —</option>' + items.map((it) =>
                `<option value="${it.id}" ${it.id === selected ? 'selected' : ''}>${anchEsc(it.name)}</option>`).join(
                '');
        }

        function anchEsc(s) {
            return String(s == null ? '' : s).replace(/[&<>"]/g, (c) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;'
            } [c]));
        }

        function makeAnchorLine(srcObj, targetNode) {
            const a = absCenter(srcObj),
                b = absCenter(targetNode);
            const line = new fabric.Line([a.x, a.y, b.x, b.y], {
                stroke: '#94A3B8',
                strokeWidth: 1.5,
                strokeDashArray: [6, 4],
                selectable: false,
                evented: false,
                hasControls: false,
                hasBorders: false
            });
            line.isAnchorLine = true;
            line._src = srcObj;
            line._targetId = targetNode.connId;
            return line;
        }

        function refreshAnchorLines() {
            canvas.getObjects().filter((o) => o.isAnchorLine).forEach((o) => canvas.remove(o));
            canvas.getObjects().forEach((o) => {
                if (o.anchorId) {
                    const t = findNodeById(o.anchorId);
                    if (t) {
                        const l = makeAnchorLine(o, t);
                        canvas.add(l);
                        canvas.sendToBack(l);
                    }
                }
            });
            canvas.requestRenderAll();
        }

        function updateAnchorLines() {
            canvas.getObjects().forEach((line) => {
                if (!line.isAnchorLine) return;
                const t = findNodeById(line._targetId);
                if (!line._src || !t) return;
                const a = absCenter(line._src),
                    b = absCenter(t);
                line.set({
                    x1: a.x,
                    y1: a.y,
                    x2: b.x,
                    y2: b.y
                });
                line.setCoords();
            });
        }

        // ── Puertos: puntos de anclaje repartidos alrededor del elemento ─────────
        // Los puertos se agrupan en un lado (arriba por defecto) para no encimarse con la
        // leyenda (nombre/IP va debajo). side ∈ {top,right,bottom,left}.
        function portSideCenter(side) {
            return ({
                top: -Math.PI / 2,
                right: 0,
                bottom: Math.PI / 2,
                left: Math.PI
            })[side] ?? -Math.PI / 2;
        }

        function buildPortDots(ports, cx, cy, R, color, side) {
            const portObjs = [],
                portPos = [];
            const n = ports.length;
            const center = portSideCenter(side || 'top');
            // El abanico crece con la cantidad: pocos puertos = arco a un lado; muchos =
            // casi un círculo completo, repartidos alrededor del elemento.
            const span = Math.min(2 * Math.PI * (n - 1) / (n || 1), Math.max(0.6, (n - 1) * 0.55));
            // Radio efectivo: si hay muchos, se agranda para que no se amontonen.
            const need = (n > 1 && span > 0) ? 13 * (n - 1) / span : 0;
            const Reff = Math.max(R, Math.min(78, need));
            ports.forEach((p, i) => {
                let lx, ly;
                if (typeof p.ox === 'number' && typeof p.oy ===
                    'number') { // posición libre (arrastre en modo edición)
                    lx = cx + p.ox;
                    ly = cy + p.oy;
                } else { // distribución alrededor del elemento (con ángulo manual opcional)
                    const t = n > 1 ? (i / (n - 1) - 0.5) : 0;
                    const ang = (typeof p.ang === 'number') ? p.ang : (center + t * span);
                    lx = cx + Reff * Math.cos(ang);
                    ly = cy + Reff * Math.sin(ang);
                }
                // Aro (círculo con centro claro): visible y fácil de clicar en el centro
                const dot = new fabric.Circle({
                    radius: 2,
                    left: lx,
                    top: ly,
                    originX: 'center',
                    originY: 'center',
                    fill: 'rgba(255,255,255,.9)',
                    stroke: color,
                    strokeWidth: 2.5,
                    selectable: false,
                    evented: false
                });
                dot.isPort = true;
                portObjs.push(dot);
                portPos.push({
                    id: p.id,
                    label: p.label,
                    lx,
                    ly
                });
            });
            return {
                portObjs,
                portPos
            };
        }

        // ── Nodos ─────────────────────────────────────────────────────────────
        async function createSwitchNode(nodeData, x, y) {
            return new Promise((resolve) => {
                fabric.Image.fromURL(ICONS[nodeData.iconKey] || ICONS.access_switch, (img) => {
                    // Imágenes personalizadas: se ajustan a una caja mayor respetando el
                    // aspecto (para PNG anchos/altos) y se centran; los SVG del catálogo
                    // mantienen su tamaño de siempre.
                    const isCustom = String(nodeData.iconKey || '').indexOf('custom__') === 0;
                    if (isCustom) {
                        const s = Math.min(100 / (img.width || 100), 92 / (img.height || 92));
                        img.scale(s);
                        img.set({ originX: 'center', originY: 'center', left: 0, top: 0 });
                    } else {
                        img.scaleToWidth(48);
                        img.set({ originX: 'center', originY: 'top', left: 0, top: -24 });
                    }
                    // El nombre va JUSTO debajo de la imagen (sin hueco): para custom se
                    // calcula por el alto real; para SVG se conserva el 24 de siempre.
                    const nameTop = isCustom ? (img.getScaledHeight() / 2 + 6) : 24;
                    const bgTop = nameTop - 3;
                    const ipTop = nameTop + 14;
                    const hasIp = !!(nodeData.ip && String(nodeData.ip).trim());
                    const name = new fabric.IText(nodeData.label || 'Nuevo elemento', {
                        fontSize: 11,
                        fontWeight: '600',
                        fill: '#1E293B',
                        textAlign: 'center',
                        originX: 'center',
                        left: 0,
                        top: nameTop,
                        editable: false
                    });
                    const parts = [name];
                    let ipText = null;
                    if (hasIp) {
                        ipText = new fabric.Text(String(nodeData.ip), {
                            fontSize: 9,
                            fill: '#2563EB',
                            textAlign: 'center',
                            originX: 'center',
                            left: 0,
                            top: ipTop
                        });
                        parts.push(ipText);
                    }
                    const maxW = Math.max(80, name.width + 16, ipText ? ipText.width + 16 : 0);
                    const bg = new fabric.Rect({
                        width: maxW,
                        height: hasIp ? 34 : 20,
                        rx: 4,
                        ry: 4,
                        fill: '#F1F5F9',
                        stroke: '#CBD5E1',
                        strokeWidth: 1,
                        originX: 'center',
                        left: 0,
                        top: bgTop
                    });
                    const {
                        portObjs,
                        portPos
                    } = buildPortDots(nodeData.ports || [], 0, -8, 34, '#2563EB', nodeData.portSide ||
                        'top');
                    const group = new fabric.Group([bg, img, ...parts, ...portObjs], {
                        left: x,
                        top: y,
                        subTargetCheck: true,
                        hasControls: true,
                        objectCaching: false
                    });
                    group.nodeData = {
                        ...nodeData,
                        id: nodeData.id || 'node_' + Date.now()
                    };
                    group.nodeType = 'switch';
                    group.connId = group.nodeData.id;
                    group.layer = nodeData.layer || activeLayerId;
                    group._portPos = portPos;
                    group._portDots = portObjs;
                    group._portCenter = {
                        cx: 0,
                        cy: -8,
                        R: 34
                    };
                    canvas.add(group);
                    canvas.setActiveObject(group);
                    updateUsedPortDots(group); // en el lienzo solo se ven los aros de puertos usados
                    canvas.renderAll();
                    resolve(group);
                }, {
                    crossOrigin: 'anonymous'
                });
            });
        }

        // Puertos por defecto según el TIPO de equipo. La lógica vive en el módulo
        // network-editor/ports.js (NE.ports.defaultPortsFor). Si el build no corrió,
        // devuelve [] (sin puertos por defecto) — nunca rompe la creación del nodo.
        function portsForType(iconKey) {
            return (window.NE && window.NE.ports && window.NE.ports.defaultPortsFor)
                ? window.NE.ports.defaultPortsFor(iconKey)
                : [];
        }
        function addIconToCanvas(iconKey) {
            const vpt = canvas.viewportTransform;
            const cx = (canvas.width / 2 - vpt[4]) / vpt[0],
                cy = (canvas.height / 2 - vpt[5]) / vpt[3];
            createSwitchNode({
                id: 'node_' + Date.now(),
                label: (typeof ICON_NAMES !== 'undefined' && ICON_NAMES[iconKey]) || 'Nuevo elemento',
                iconKey,
                ports: portsForType(iconKey)
            }, cx, cy);
        }

        function dragIcon(e, key) {
            e.dataTransfer.setData('text/plain', key);
            e.dataTransfer.effectAllowed = 'copy';
        }
        async function dropIcon(e) {
            e.preventDefault();
            const key = e.dataTransfer.getData('text/plain');
            const rect = canvas.upperCanvasEl.getBoundingClientRect();
            const vpt = canvas.viewportTransform;
            const sx = (e.clientX - rect.left - vpt[4]) / vpt[0],
                sy = (e.clientY - rect.top - vpt[5]) / vpt[3];
            // Fase C: soltar un Shape desde la paleta → insertar device en esa posición.
            if (key && key.indexOf('shape:') === 0) {
                const g = insertShape(key.slice(6), sx, sy, true);
                if (g) openDeviceEditor(g);
                return;
            }
            if (!key || !ICONS[key]) return;
            const g = await createSwitchNode({
                id: 'node_' + Date.now(),
                label: (typeof ICON_NAMES !== 'undefined' && ICON_NAMES[key]) || 'Nuevo elemento',
                iconKey: key,
                ports: portsForType(key)
            }, sx, sy);
            openNodeEditor(g);
        }

        // ── Shapes (equipos genéricos por plantilla, Fase C) ─────────────────────
        function dragShape(e, templateId) {
            e.dataTransfer.setData('text/plain', 'shape:' + templateId);
            e.dataTransfer.effectAllowed = 'copy';
        }
        // Inserta un device de la plantilla. byTopLeft: si true, (x,y) es la esquina
        // (drop); si false, se centra el cuerpo en (x,y) (clic).
        function insertShape(templateId, x, y, byTopLeft) {
            if (!(window.NE && window.NE.shapes && window.NE.shapes.createDevice)) {
                flashMsg && flashMsg('Módulo de Shapes no cargado (corre npm run build)');
                return null;
            }
            const tpl = window.NE.shapes.getTemplate(templateId);
            const w = tpl.body.w,
                h = tpl.body.h;
            const left = byTopLeft ? x : x - w / 2;
            const top = byTopLeft ? y : y - h / 2;
            const g = window.NE.shapes.createDevice(canvas, {
                id: 'dev_' + Date.now(),
                template: tpl.id,
                left,
                top,
                label: tpl.shortLabel || tpl.label,
                layer: activeLayerId, // capa activa actual (para el snapshot de historial)
            });
            if (g) {
                canvas.setActiveObject(g);
                canvas.requestRenderAll();
            }
            return g; // object:added ya dispara pushHistory/updateStats
        }
        function addShapeToCanvas(templateId) {
            const vpt = canvas.viewportTransform;
            const cx = (canvas.width / 2 - vpt[4]) / vpt[0],
                cy = (canvas.height / 2 - vpt[5]) / vpt[3];
            insertShape(templateId, cx, cy, false);
        }

        // ── Modal nodo ──────────────────────────────────────────────────────────
        let _editingNode = null;
        let _editingDevice = null; // Fase C: device en edición (reusa el mismo modal)

        function openNodeEditor(group) {
            _editingNode = group;
            document.getElementById('node-name').value = group.nodeData.label || '';
            document.getElementById('node-ip').value = group.nodeData.ip || '';
            showModal('node-modal');
            setTimeout(() => {
                const n = document.getElementById('node-name');
                n.focus();
                n.select();
            }, 30);
        }

        // Fase C: renombrar un Shape (nombre/IP) con el mismo modal de nodo.
        function openDeviceEditor(group) {
            _editingDevice = group;
            const dd = group.deviceData || {};
            document.getElementById('node-name').value = dd.label || '';
            document.getElementById('node-ip').value = dd.ip || '';
            showModal('node-modal');
            setTimeout(() => {
                const n = document.getElementById('node-name');
                n.focus();
                n.select();
            }, 30);
        }

        function closeNodeModal() {
            hideModal('node-modal');
            _editingNode = null;
            _editingDevice = null;
        }
        async function applyNodeEdit() {
            if (_editingDevice) { // rama Shape (Fase C)
                const g = _editingDevice;
                _editingDevice = null;
                hideModal('node-modal');
                const name = document.getElementById('node-name').value.trim() || 'Switch';
                const ip = document.getElementById('node-ip').value.trim();
                if (window.NE && window.NE.shapes && window.NE.shapes.updateDevice) {
                    window.__neDeviceRebuild = true;
                    const ng = window.NE.shapes.updateDevice(canvas, g, { label: name, ip });
                    window.__neDeviceRebuild = false;
                    if (ng) {
                        canvas.setActiveObject(ng);
                        if (typeof refreshAllEdges === 'function') refreshAllEdges();
                        updateUsedPortDots(ng); // re-mostrar aros de puertos usados tras recrear
                    }
                    canvas.requestRenderAll();
                    updateStats();
                    pushHistory();
                }
                return;
            }
            if (!_editingNode) return;
            const name = document.getElementById('node-name').value.trim() || 'Nuevo elemento';
            const ip = document.getElementById('node-ip').value.trim();
            const nd = {
                ...(_editingNode.nodeData),
                label: name,
                ip,
                layer: _editingNode.layer
            };
            const left = _editingNode.left,
                top = _editingNode.top;
            canvas.remove(_editingNode);
            hideModal('node-modal');
            _editingNode = null;
            await createSwitchNode(nd, left, top);
            refreshAllEdges();
        }

        function addFreeText() {
            const vpt = canvas.viewportTransform;
            const cx = (canvas.width / 2 - vpt[4]) / vpt[0],
                cy = (canvas.height / 2 - vpt[5]) / vpt[3];
            const t = new fabric.IText('Texto', {
                left: cx,
                top: cy,
                fontSize: 14,
                fill: '#374151'
            });
            t.isFreeLabel = true;
            t.layer = activeLayerId;
            canvas.add(t);
            canvas.setActiveObject(t);
            t.enterEditing();
            t.selectAll();
            canvas.renderAll();
        }

        function setLabelColor(color) {
            const o = canvas.getActiveObject();
            if (o && o.isFreeLabel) {
                o.set('fill', color);
                canvas.requestRenderAll();
                updateProps({
                    selected: [o]
                });
                pushHistory();
            }
        }

        // ── Conexión ────────────────────────────────────────────────────────────
        let currentTool = 'select',
            connectFrom = null,
            activePreset = 'intra',
            defaultRouting = 'straight';

        function setTool(tool) {
            currentTool = tool;
            canvas.selection = tool === 'select';
            canvas.defaultCursor = (tool === 'connect' || tool === 'cable') ? 'crosshair' : 'default';
            document.getElementById('btn-select').classList.toggle('active', tool === 'select');
            document.getElementById('btn-connect').classList.toggle('active', tool === 'connect');
            document.getElementById('btn-cable').classList.toggle('active', tool === 'cable');
            if (tool !== 'connect' && connectFrom) {
                connectFrom.group.set({
                    opacity: 1
                });
                connectFrom = null;
                canvas.renderAll();
            }
            if (tool !== 'cable') cancelCable();
            if (typeof hidePortPopover === 'function') hidePortPopover();
            // En modo Conectar/Cable se quita la selección (y su rectángulo/controles) para
            // que los puntos de puerto queden libres para hacer clic sin que estorben.
            if (tool === 'connect' || tool === 'cable') {
                if (_portEditMode) exitPortEdit(false);
                canvas.discardActiveObject();
                clearEdgeHandles();
                clearPortHandles();
                document.getElementById('props-body').innerHTML = 'Selecciona un objeto para ver sus propiedades.';
                canvas.requestRenderAll();
            }
        }
        // Posición mundial REAL del aro (usa la matriz del objeto dentro del grupo, que
        // ya incluye el recentrado del grupo → coincide exactamente con lo que se dibuja).
        function dotWorldPos(group, idx) {
            const dot = (group._portDots || [])[idx];
            if (!dot) return null;
            const m = dot.calcTransformMatrix(); // incluye el transform del grupo → absoluto
            return {
                x: m[4],
                y: m[5]
            };
        }

        function portWorldPos(group, portId) {
            if (!portId || !group._portPos) return null;
            const idx = group._portPos.findIndex((pp) => pp.id === portId);
            if (idx < 0) return null;
            return dotWorldPos(group, idx);
        }

        function hitPort(group, pointer) {
            if (!group._portDots || !group._portDots.length) return null;
            let best = null,
                bd = Infinity;
            group._portDots.forEach((dot, idx) => {
                const w = dotWorldPos(group, idx);
                if (!w) return;
                const d = Math.hypot(w.x - pointer.x, w.y - pointer.y);
                if (d < bd) {
                    bd = d;
                    best = group._portPos[idx];
                }
            });
            return (best && bd <= 6) ? best : null; // ~ radio del aro, para clic en el centro
        }
        // Fase D: puerto (punto de conexión) del Shape MÁS CERCANO al clic = snap.
        // Sin límite de distancia: el usuario ya hizo clic sobre el Shape.
        function nearestDevicePort(group, pointer) {
            const pos = group._portPos || [];
            let best = null, bd = Infinity;
            for (let i = 0; i < pos.length; i++) {
                const w = dotWorldPos(group, i);
                if (!w) continue;
                const d = Math.hypot(w.x - pointer.x, w.y - pointer.y);
                if (d < bd) { bd = d; best = pos[i]; }
            }
            return best; // {id,label,lx,ly}
        }
        // Modo Conectar: al clicar un equipo se abre un POPOVER para elegir el puerto.
        // 1er equipo → puerto origen; mismo equipo → aviso de loopback; 2º equipo →
        // puerto destino y se crea la conexión. Los puertos usados salen deshabilitados.
        canvas.on('mouse:down', (opt) => {
            if (currentTool !== 'connect') return;
            const t = opt.target && isConnectable(opt.target) ? opt.target : null;
            if (!t) { // clic en vacío → cancelar selección de origen
                if (connectFrom) { connectFrom.group.set({ opacity: 1 }); connectFrom = null; canvas.renderAll(); }
                hidePortPopover();
                return;
            }
            if (connectFrom && t === connectFrom.group) { flashMsg('Loopback no permitido'); return; }
            // Fase D: en un Shape no se usa el popover; el ancla hace SNAP al punto de
            // conexión (puerto) más cercano al clic. Sólo se muestran los usados.
            if (t.elementType === 'device') {
                const pk = nearestDevicePort(t, canvas.getPointer(opt.e));
                if (!pk) return;
                const pick = { group: t, portId: pk.id, portLabel: pk.label };
                if (!connectFrom) { connectFrom = pick; t.set({ opacity: 0.7 }); canvas.renderAll(); }
                else { finishConnectQuick(connectFrom, pick); }
                return;
            }
            openPortPopover(t, opt.e, (portId, portLabel) => {
                const pick = { group: t, portId, portLabel };
                if (!connectFrom) { connectFrom = pick; t.set({ opacity: 0.7 }); canvas.renderAll(); }
                else { finishConnectQuick(connectFrom, pick); }
            });
        });
        function finishConnectQuick(from, to) {
            drawEdge(from.group, to.group, activePreset, from.portLabel || '', to.portLabel || '', defaultRouting, null, null, '', '', from.portId, to.portId);
            if (connectFrom) connectFrom.group.set({ opacity: 1 });
            connectFrom = null; canvas.renderAll(); pushHistory();
        }
        // ── Popover de puertos (modo Conectar) ───────────────────────────────────
        const _portPop = document.getElementById('port-popover');
        function hidePortPopover() { if (_portPop) _portPop.style.display = 'none'; }
        function openPortPopover(group, e, onPick) {
            const data = group.nodeType === 'switch' ? group.nodeData : group.entityData;
            const ports = data.ports || [], used = usedPortIds(group);
            const name = data.label || data.name || 'Equipo';
            let html = `<div class="pp-title"><i class="ri-plug-line"></i> ${inspAttr(name)} — elige puerto</div><div class="pp-grid">`;
            if (!ports.length) {
                html += `<button class="pp-port" data-id="" data-label="">Sin puerto</button>`;
            } else {
                ports.forEach((p) => {
                    const u = used.has(p.id);
                    html += `<button class="pp-port ${u ? 'used' : ''}" ${u ? 'disabled' : ''} data-id="${inspAttr(p.id)}" data-label="${inspAttr(p.label)}">${inspAttr(p.label)}</button>`;
                });
            }
            html += '</div>';
            _portPop.innerHTML = html;
            _portPop.style.display = 'block';
            const mw = _portPop.offsetWidth, mh = _portPop.offsetHeight;
            _portPop.style.left = Math.min((e ? e.clientX : 200) + 12, window.innerWidth - mw - 8) + 'px';
            _portPop.style.top = Math.min((e ? e.clientY : 200) + 12, window.innerHeight - mh - 8) + 'px';
            _portPop.querySelectorAll('.pp-port:not(.used)').forEach((btn) => {
                btn.onclick = () => { hidePortPopover(); onPick(btn.dataset.id || null, btn.dataset.label || ''); };
            });
        }
        // Aviso breve (toast) p. ej. loopback
        let _toastTimer = null;
        function flashMsg(msg) {
            let el = document.getElementById('mini-toast');
            if (!el) { el = document.createElement('div'); el.id = 'mini-toast'; document.body.appendChild(el); }
            el.textContent = msg; el.style.display = 'block';
            clearTimeout(_toastTimer); _toastTimer = setTimeout(() => { el.style.display = 'none'; }, 1600);
        }
        // Cerrar el popover si se hace clic fuera de él y del lienzo (barra, paneles…)
        document.addEventListener('mousedown', (e) => {
            if (_portPop.style.display === 'none') return;
            if (_portPop.contains(e.target) || e.target === canvas.upperCanvasEl) return;
            hidePortPopover();
        });

        // ── Modo "Cable 90°": el usuario traza la ruta con quiebres ortogonales ────
        // Clic 1 en un equipo (o su puerto) → inicia; clics en el lienzo → quiebres;
        // clic en el equipo destino → abre el modal con esos quiebres y ruta ortogonal.
        let cableFrom = null,
            cableBends = [],
            _cablePreview = null;

        function snapOrtho(from, to) {
            // Devuelve 'to' alineado en 90° respecto de 'from' (horizontal o vertical).
            return Math.abs(to.x - from.x) >= Math.abs(to.y - from.y) ? {
                x: to.x,
                y: from.y
            } : {
                x: from.x,
                y: to.y
            };
        }

        function cableLastPoint() {
            if (cableBends.length) return cableBends[cableBends.length - 1];
            // Mismo inicio que la vista previa: el puerto si se clicó uno, si no el centro
            if (cableFrom.portId) {
                const w = portWorldPos(cableFrom.group, cableFrom.portId);
                if (w) return w;
            }
            const b = nodeBox(cableFrom.group);
            return {
                x: b.cx,
                y: b.cy
            };
        }

        function updateCablePreview(mouse) {
            if (!cableFrom) return;
            const b = nodeBox(cableFrom.group);
            const start = cableFrom.portId ? portWorldPos(cableFrom.group, cableFrom.portId) : {
                x: b.cx,
                y: b.cy
            };
            const pts = [start, ...cableBends];
            if (mouse) pts.push(snapOrtho(cableLastPoint(), mouse));
            if (!_cablePreview) {
                _cablePreview = new fabric.Polyline(pts, {
                    stroke: '#2563EB',
                    strokeWidth: 2,
                    strokeDashArray: [6, 4],
                    fill: '',
                    selectable: false,
                    evented: false,
                    objectCaching: false,
                    strokeLineJoin: 'round',
                    strokeLineCap: 'round'
                });
                canvas.add(_cablePreview);
            } else {
                setPolyPoints(_cablePreview, pts);
            }
            canvas.requestRenderAll();
        }

        function cancelCable() {
            if (_cablePreview) {
                canvas.remove(_cablePreview);
                _cablePreview = null;
            }
            if (cableFrom) {
                cableFrom.group.set({
                    opacity: 1
                });
            }
            cableFrom = null;
            cableBends = [];
            canvas.requestRenderAll();
        }
        canvas.on('mouse:down', (opt) => {
            if (currentTool !== 'cable') return;
            const pointer = canvas.getPointer(opt.e);
            const tgt = opt.target && isConnectable(opt.target) ? opt.target : null;
            if (!cableFrom) {
                if (!tgt) return; // debe iniciar sobre un equipo/entidad
                const hit = hitPort(tgt, pointer);
                cableFrom = {
                    group: tgt,
                    portId: hit ? hit.id : null,
                    portLabel: hit ? hit.label : ''
                };
                cableBends = [];
                tgt.set({
                    opacity: 0.7
                });
                updateCablePreview(pointer);
                return;
            }
            if (tgt && tgt !== cableFrom.group) { // destino → finalizar
                const hit = hitPort(tgt, pointer);
                const to = {
                    group: tgt,
                    portId: hit ? hit.id : null,
                    portLabel: hit ? hit.label : ''
                };
                const bends = cableBends.slice();
                openConnectModal(cableFrom, to, {
                    bends,
                    routing: 'straight'
                }); // recto: los quiebres ya son de 90°, sin esquinas extra
                if (_cablePreview) {
                    canvas.remove(_cablePreview);
                    _cablePreview = null;
                }
                cableBends = [];
                return;
            }
            // clic en el lienzo → agregar quiebre ortogonal
            cableBends.push(snapOrtho(cableLastPoint(), pointer));
            updateCablePreview(pointer);
        });
        canvas.on('mouse:move', (opt) => {
            if (currentTool === 'cable' && cableFrom) updateCablePreview(canvas.getPointer(opt.e));
        });

        let _pendingFrom = null,
            _pendingTo = null,
            _connPreset = 'intra',
            _connRouting = 'straight',
            _pendingBends = null;

        function openConnectModal(from, to, opts) {
            _pendingFrom = from;
            _pendingTo = to;
            _connPreset = activePreset;
            _connRouting = (opts && opts.routing) ? opts.routing : defaultRouting;
            _pendingBends = (opts && opts.bends && opts.bends.length) ? opts.bends : null;
            // Si el elemento tiene puertos → desplegable para elegirlo; si no → texto libre.
            buildPortControl('conn-from-wrap', 'conn-from', 'Puerto origen', from);
            buildPortControl('conn-to-wrap', 'conn-to', 'Puerto destino', to);
            document.getElementById('conn-speed').value = '';
            document.getElementById('conn-media').value = '';
            renderConnColors();
            renderRoutingSeg();
            showModal('connect-modal');
            setTimeout(() => document.getElementById('conn-from')?.focus(), 30);
        }

        function elementPorts(group) {
            if (!group) return [];
            if (group.nodeType === 'switch') return group.nodeData.ports || [];
            if (group.elementType === 'entity') return group.entityData.ports || [];
            if (group.elementType === 'device') return group._portPos || []; // Fase D: puntos de conexión
            return [];
        }

        function buildPortControl(wrapId, ctrlId, label, pick) {
            const wrap = document.getElementById(wrapId);
            if (!wrap) return;
            const ports = elementPorts(pick.group);
            if (ports.length) {
                const opts = '<option value="">— sin puerto —</option>' + ports.map((p) =>
                    `<option value="${inspAttr(p.id)}" ${pick.portId === p.id ? 'selected' : ''}>${inspAttr(p.label || p.id)}</option>`
                ).join('');
                wrap.innerHTML = `<label>${label}</label><select id="${ctrlId}">${opts}</select>`;
            } else {
                wrap.innerHTML =
                    `<label>${label}</label><input id="${ctrlId}" type="text" placeholder="ej. Gi0/1" value="${inspAttr(pick.portLabel || '')}">`;
            }
        }
        // Devuelve { portId, label } del control (select = puerto elegido; input = texto libre)
        function readPortControl(ctrlId, pick) {
            const el = document.getElementById(ctrlId);
            if (!el) return {
                portId: pick.portId || null,
                label: pick.portLabel || ''
            };
            if (el.tagName === 'SELECT') {
                const portId = el.value || null;
                const label = portId ? (el.options[el.selectedIndex].textContent || '') : '';
                return {
                    portId,
                    label
                };
            }
            return {
                portId: null,
                label: (el.value || '').trim()
            };
        }

        function renderConnColors() {
            document.getElementById('conn-colors').innerHTML = Object.entries(LINK_PRESETS).map(([k, p]) =>
                `<button type="button" class="swatch ${k === _connPreset ? 'sel' : ''}" onclick="selectConnPreset('${k}')" title="${p.label}"><span class="dot" style="background:${p.stroke}"></span><span class="swatch-lbl">${p.label}</span></button>`
            ).join('');
        }

        function renderRoutingSeg() {
            document.getElementById('seg-straight').classList.toggle('sel', _connRouting === 'straight');
            document.getElementById('seg-ortho').classList.toggle('sel', _connRouting === 'orthogonal');
        }

        function selectConnPreset(k) {
            _connPreset = k;
            renderConnColors();
        }

        function selectRouting(r) {
            _connRouting = r;
            renderRoutingSeg();
        }

        function finishConnect(withPorts) {
            if (_pendingFrom && _pendingTo) {
                const f = readPortControl('conn-from', _pendingFrom);
                const t = readPortControl('conn-to', _pendingTo);
                const pf = withPorts ? f.label : '';
                const pt = withPorts ? t.label : '';
                // El ancla usa el puerto elegido en el desplegable o, si no, el que se clicó
                const fPort = f.portId || _pendingFrom.portId || null;
                const tPort = t.portId || _pendingTo.portId || null;
                const speed = document.getElementById('conn-speed').value;
                const media = document.getElementById('conn-media').value;
                drawEdge(_pendingFrom.group, _pendingTo.group, _connPreset, pf, pt, _connRouting, null, _pendingBends,
                    speed, media, fPort, tPort);
            }
            if (connectFrom) connectFrom.group.set({
                opacity: 1
            });
            if (_pendingFrom && _pendingFrom.group) _pendingFrom.group.set({
                opacity: 1
            });
            connectFrom = null;
            _pendingFrom = null;
            _pendingTo = null;
            _pendingBends = null;
            cableFrom = null;
            hideModal('connect-modal');
            canvas.renderAll();
        }

        function applyConnect() {
            finishConnect(true);
        }

        function skipConnect() {
            finishConnect(false);
        }

        // ── Enlaces (polilínea; recto u ortogonal) ───────────────────────────────
        // Caja del nodo (coords de escena) y punto de anclaje sobre su borde
        function nodeBox(node) {
            const r = node.getBoundingRect(true, true);
            return {
                cx: r.left + r.width / 2,
                cy: r.top + r.height / 2,
                w: r.width,
                h: r.height
            };
        }

        function borderPoint(box, tx, ty) {
            const dx = tx - box.cx,
                dy = ty - box.cy;
            if (!dx && !dy) return {
                x: box.cx,
                y: box.cy
            };
            const hw = box.w / 2,
                hh = box.h / 2;
            const s = 1 / Math.max(Math.abs(dx) / hw, Math.abs(dy) / hh);
            return {
                x: box.cx + dx * s,
                y: box.cy + dy * s
            };
        }

        function edgeAnchors(edge, from, to) {
            const bf = nodeBox(from),
                bt = nodeBox(to),
                mids = edge.edgeMeta.bends || [];
            const tA = mids.length ? mids[0] : {
                x: bt.cx,
                y: bt.cy
            };
            const tB = mids.length ? mids[mids.length - 1] : {
                x: bf.cx,
                y: bf.cy
            };
            const pa = portWorldPos(from, edge.edgeMeta.fromPort);
            const pb = portWorldPos(to, edge.edgeMeta.toPort);
            return {
                a: pa || borderPoint(bf, tA.x, tA.y),
                b: pb || borderPoint(bt, tB.x, tB.y)
            };
        }

        function autoZ(a, b) {
            const dx = Math.abs(b.x - a.x),
                dy = Math.abs(b.y - a.y);
            if (dx >= dy) {
                const mx = (a.x + b.x) / 2;
                return [a, {
                    x: mx,
                    y: a.y
                }, {
                    x: mx,
                    y: b.y
                }, b];
            }
            const my = (a.y + b.y) / 2;
            return [a, {
                x: a.x,
                y: my
            }, {
                x: b.x,
                y: my
            }, b];
        }

        function orthogonalize(pts) {
            const out = [pts[0]];
            for (let i = 1; i < pts.length; i++) {
                const p = out[out.length - 1],
                    q = pts[i];
                if (p.x !== q.x && p.y !== q.y) out.push({
                    x: q.x,
                    y: p.y
                });
                out.push(q);
            }
            return out;
        }
        // Ruta completa del enlace (anclas al borde + quiebres del usuario)
        function edgeRoute(edge) {
            const from = findNodeById(edge.edgeMeta.fromId),
                to = findNodeById(edge.edgeMeta.toId);
            if (!from || !to) return null;
            const {
                a,
                b
            } = edgeAnchors(edge, from, to), mids = edge.edgeMeta.bends || [];
            if (edge.edgeMeta.routing === 'orthogonal') {
                return mids.length ? orthogonalize([a, ...mids, b]) : autoZ(a, b);
            }
            return [a, ...mids, b];
        }

        function ptAlong(p0, p1, D) {
            const dx = p1.x - p0.x,
                dy = p1.y - p0.y,
                len = Math.hypot(dx, dy) || 1;
            return {
                x: p0.x + dx / len * D,
                y: p0.y + dy / len * D
            };
        }

        function setPolyPoints(poly, pts) {
            poly.points = pts;
            poly._setPositionDimensions({});
            poly.dirty = true;
            poly.setCoords();
        }

        // Aplica el estilo (color/grosor/guion) según el preset o el color personalizado del enlace
        function applyEdgeStyle(line) {
            const p = LINK_PRESETS[line.edgeMeta.preset] || LINK_PRESETS.intra;
            line.set({
                stroke: line.edgeMeta.color || p.stroke,
                strokeWidth: line.edgeMeta.width || p.width, // F-DER4: grosor por enlace (override)
                strokeDashArray: p.dash
            });
            canvas.requestRenderAll();
        }

        function drawEdge(fromGroup, toGroup, presetKey, portFrom, portTo, routing, layer, bends, speed, media, fromPort,
            toPort) {
            const preset = LINK_PRESETS[presetKey] || LINK_PRESETS.intra;
            const line = new fabric.Polyline([{
                x: 0,
                y: 0
            }, {
                x: 0,
                y: 0
            }], {
                stroke: preset.stroke,
                strokeWidth: preset.width,
                strokeDashArray: preset.dash,
                fill: '',
                hasControls: false,
                hasBorders: false,
                objectCaching: false,
                perPixelTargetFind: true,
                lockMovementX: true,
                lockMovementY: true,
                strokeLineJoin: 'round',
                strokeLineCap: 'round',
            });
            line.isEdge = true;
            line.edgeMeta = {
                fromId: fromGroup.connId,
                toId: toGroup.connId,
                preset: presetKey,
                portFrom: portFrom || '',
                portTo: portTo || '',
                routing: routing || 'straight',
                bends: bends || [],
                speed: speed || '',
                media: media || '',
                fromPort: fromPort || '',
                toPort: toPort || ''
            };
            line.layer = layer || activeLayerId;
            canvas.add(line);
            canvas.bringToFront(line); // por defecto la conexión va EN FRENTE (clic derecho → enviar al fondo)
            updateEdgeGeom(line);
            createEdgeBadges(line);
            updateStats();
            updateUsedPortDots(fromGroup); updateUsedPortDots(toGroup); // mostrar aros de los puertos ahora usados
            return line;
        }

        function createPortBadge(text, x, y) {
            const w = Math.max(24, text.length * 5.4 + 9),
                h = 14;
            const rect = new fabric.Rect({
                width: w,
                height: h,
                rx: 7,
                fill: 'rgba(255,255,255,.94)',
                stroke: '#CBD5E1',
                strokeWidth: 1
            });
            const lbl = new fabric.Text(text, {
                fontSize: 8,
                fontFamily: 'monospace',
                fill: '#1E293B',
                originX: 'center',
                originY: 'center',
                left: w / 2,
                top: h / 2
            });
            const g = new fabric.Group([rect, lbl], {
                left: x - w / 2,
                top: y - h / 2,
                hasControls: false,
                hasBorders: false,
                hoverCursor: 'move'
            });
            g.elementType = 'badge';
            g.bw = w;
            g.bh = h;
            return g;
        }

        function edgeBadgePoints(line) {
            const rp = edgeRoute(line);
            if (!rp || rp.length < 2) return null;
            const dF = line.edgeMeta.badgeFromT || 20,
                dT = line.edgeMeta.badgeToT || 20;
            return {
                pF: ptAlong(rp[0], rp[1], dF),
                pT: ptAlong(rp[rp.length - 1], rp[rp.length - 2], dT)
            };
        }

        function edgeMidPoint(line) {
            const rp = edgeRoute(line);
            if (!rp || !rp.length) return null;
            const a = rp[0],
                b = rp[rp.length - 1];
            return {
                x: (a.x + b.x) / 2,
                y: (a.y + b.y) / 2
            };
        }

        function createMidLabel(text, x, y, color) {
            const w = Math.max(38, text.length * 7 + 16);
            const rect = new fabric.Rect({
                width: w,
                height: 20,
                rx: 5,
                fill: color || '#7C3AED'
            });
            const lbl = new fabric.Text(text, {
                fontSize: 10,
                fontWeight: 'bold',
                fill: '#fff',
                originX: 'center',
                originY: 'center',
                left: w / 2,
                top: 10
            });
            const g = new fabric.Group([rect, lbl], {
                left: x - w / 2,
                top: y - 10,
                selectable: false,
                evented: false
            });
            g.elementType = 'badge';
            g.bw = w;
            return g;
        }

        function createEdgeBadges(line) {
            const pos = edgeBadgePoints(line);
            if (!pos) return;
            if (line.edgeMeta.portFrom) {
                line._badgeFrom = createPortBadge(line.edgeMeta.portFrom, pos.pF.x, pos.pF.y);
                line._badgeFrom.layer = line.layer;
                line._badgeFrom.isPortBadge = true;
                line._badgeFrom.edgeRef = line;
                line._badgeFrom.badgeEnd = 'from';
                canvas.add(line._badgeFrom);
            }
            if (line.edgeMeta.portTo) {
                line._badgeTo = createPortBadge(line.edgeMeta.portTo, pos.pT.x, pos.pT.y);
                line._badgeTo.layer = line.layer;
                line._badgeTo.isPortBadge = true;
                line._badgeTo.edgeRef = line;
                line._badgeTo.badgeEnd = 'to';
                canvas.add(line._badgeTo);
            }
            if (line.edgeMeta.preset === 'stack') {
                const m = edgeMidPoint(line);
                if (m) {
                    line._midBadge = createMidLabel('stack', m.x, m.y);
                    line._midBadge.layer = line.layer;
                    canvas.add(line._midBadge);
                }
            }
        }
        // Rehace los badges de un enlace (tras cambiar puerto origen/destino)
        function refreshEdgeBadges(line) {
            [line._badgeFrom, line._badgeTo, line._midBadge].forEach((b) => {
                if (b) canvas.remove(b);
            });
            line._badgeFrom = line._badgeTo = line._midBadge = null;
            createEdgeBadges(line);
        }

        function moveBadge(badge, pt) {
            badge.set({
                left: pt.x - (badge.bw || badge.width) / 2,
                top: pt.y - (badge.bh || 9)
            });
            badge.setCoords();
        }
        // Arrastre del badge de puerto: se desliza a lo largo del tramo de su extremo
        function handleBadgeDrag(badge) {
            const line = badge.edgeRef;
            if (!line) return;
            const rp = edgeRoute(line);
            if (!rp || rp.length < 2) return;
            const a = badge.badgeEnd === 'from' ? rp[0] : rp[rp.length - 1];
            const b = badge.badgeEnd === 'from' ? rp[1] : rp[rp.length - 2];
            const cx = badge.left + (badge.bw || badge.width) / 2,
                cy = badge.top + (badge.bh || 7);
            const dx = b.x - a.x,
                dy = b.y - a.y,
                len = Math.hypot(dx, dy) || 1;
            let t = ((cx - a.x) * dx + (cy - a.y) * dy) / len;
            t = Math.max(6, Math.min(len - 4, t)); // dentro del tramo
            if (badge.badgeEnd === 'from') line.edgeMeta.badgeFromT = t;
            else line.edgeMeta.badgeToT = t;
            moveBadge(badge, {
                x: a.x + dx / len * t,
                y: a.y + dy / len * t
            });
        }

        function updateEdgeGeom(line) {
            const rp = edgeRoute(line);
            if (!rp) return;
            // F-DER4: el módulo transforma los puntos MOSTRADOS (redondeado/curvo) sin
            // tocar la ruta lógica (anclas/bends). Recto = tal cual.
            const dp = (window.NE && NE.edges && NE.edges.shapePoints) ? NE.edges.shapePoints(line, rp) : rp;
            setPolyPoints(line, dp);
            const pos = edgeBadgePoints(line);
            if (pos && line._badgeFrom) moveBadge(line._badgeFrom, pos.pF);
            if (pos && line._badgeTo) moveBadge(line._badgeTo, pos.pT);
            if (line._midBadge) {
                const m = edgeMidPoint(line);
                if (m) moveBadge(line._midBadge, m);
            }
        }

        // ── Vértices arrastrables (handles de una conexión) ──────────────────────
        let _handleEdge = null,
            _draggedHandleEdge = null;

        function clearEdgeHandles() {
            canvas.getObjects().filter((o) => o.isHandle).forEach((o) => canvas.remove(o));
            _handleEdge = null;
        }

        function makeHandle(x, y, type, idx, edge) {
            let h;
            if (type === 'add') {
                // Botón "+" bien visible en cualquier tema (círculo azul + signo blanco)
                const circle = new fabric.Circle({
                    radius: 8,
                    fill: '#2563EB',
                    stroke: '#fff',
                    strokeWidth: 2,
                    originX: 'center',
                    originY: 'center'
                });
                const plus = new fabric.Text('+', {
                    fontSize: 15,
                    fontWeight: 'bold',
                    fill: '#fff',
                    originX: 'center',
                    originY: 'center',
                    left: 0,
                    top: -1
                });
                h = new fabric.Group([circle, plus], {
                    left: x,
                    top: y,
                    originX: 'center',
                    originY: 'center',
                    hasControls: false,
                    hasBorders: false,
                    lockMovementX: true,
                    lockMovementY: true,
                    hoverCursor: 'copy'
                });
            } else {
                // Vértice arrastrable (punto sólido con borde blanco)
                h = new fabric.Circle({
                    left: x,
                    top: y,
                    radius: 6,
                    originX: 'center',
                    originY: 'center',
                    fill: '#2563EB',
                    stroke: '#fff',
                    strokeWidth: 2,
                    hasControls: false,
                    hasBorders: false,
                    hoverCursor: 'move'
                });
            }
            h.isHandle = true;
            h.handleType = type;
            h.handleIdx = idx;
            h.edge = edge;
            return h;
        }

        function showEdgeHandles(edge) {
            clearEdgeHandles();
            _handleEdge = edge;
            const from = findNodeById(edge.edgeMeta.fromId),
                to = findNodeById(edge.edgeMeta.toId);
            if (!from || !to) return;
            const {
                a,
                b
            } = edgeAnchors(edge, from, to), mids = edge.edgeMeta.bends || [], base = [a, ...mids, b];
            mids.forEach((m, i) => canvas.add(makeHandle(m.x, m.y, 'vertex', i, edge)));
            for (let i = 0; i < base.length - 1; i++) canvas.add(makeHandle((base[i].x + base[i + 1].x) / 2, (base[i].y +
                base[i + 1].y) / 2, 'add', i, edge));
            canvas.requestRenderAll();
        }

        // ── Modo "Editar puertos" ────────────────────────────────────────────────
        // Se activa desde el inspector: oculta el rectángulo de mover/escalar/rotar del
        // elemento y muestra un handle por puerto que se arrastra LIBREMENTE. La posición
        // se guarda como offset (ox,oy) en cada puerto. Al terminar, vuelve el rectángulo.
        let _portHandles = [],
            _draggedPortHandle = null;
        let _portEditMode = false,
            _portEditTarget = null;

        function clearPortHandles() {
            _portHandles.forEach((h) => canvas.remove(h));
            _portHandles = [];
        }

        function showPortHandles(o) {
            clearPortHandles();
            if (!o || !o._portPos || !o._portPos.length) return;
            o._portPos.forEach((p, idx) => {
                const w = dotWorldPos(o, idx) || fabric.util.transformPoint({
                    x: p.lx,
                    y: p.ly
                }, o.calcTransformMatrix());
                // F-PORTS2 (#8): marcador en forma de X (estilo draw.io) como guía del
                // punto de conexión. Un aro transparente da un área de agarre cómoda.
                const s = 7;
                const hit = new fabric.Circle({ radius: 11, originX: 'center', originY: 'center', left: 0, top: 0, fill: 'rgba(22,163,74,0.001)' });
                const xm = new fabric.Path(`M ${-s} ${-s} L ${s} ${s} M ${-s} ${s} L ${s} ${-s}`, { stroke: '#16A34A', strokeWidth: 2.5, strokeLineCap: 'round', fill: '', originX: 'center', originY: 'center', left: 0, top: 0 });
                const h = new fabric.Group([hit, xm], { left: w.x, top: w.y, originX: 'center', originY: 'center', hasControls: false, hasBorders: false, hoverCursor: 'move' });
                h.isPortHandle = true;
                h.portIdx = idx;
                h.portTarget = o;
                _portHandles.push(h);
                canvas.add(h);
                canvas.bringToFront(h);
            });
            canvas.requestRenderAll();
        }

        function positionPortHandles(o) {
            if (_portEditTarget !== o) return;
            _portHandles.forEach((h) => {
                const w = dotWorldPos(o, h.portIdx);
                if (!w) return;
                h.set({
                    left: w.x,
                    top: w.y
                });
                h.setCoords();
            });
        }
        // Arrastre EN VIVO: mueve el handle Y el punto azul del puerto (misma posición), sin
        // recrear el elemento. La posición se guarda como offset (ox,oy) para persistir.
        // F-PORTS2b: asegura que un device tenga sus puntos "materializados" en
        // deviceData.connectionPoints (relativos {id,rx,ry}), en el mismo orden que
        // _portPos, para poder mover/quitar puntos y persistirlos.
        // Offset del CUERPO dentro del grupo (fabric recoloca los hijos respecto al centro
        // del grupo; la etiqueta lo desplaza). rx,ry se guardan relativos al cuerpo para
        // que coincidan al recrear el device (el motor los reconstruye respecto al cuerpo).
        function deviceBodyOffset(o) {
            const b = (o && (o._bodyRef || (o._objects && o._objects[0]))) || null;
            return { bx: b ? (b.left || 0) : 0, by: b ? (b.top || 0) : 0 };
        }
        function ensureDeviceCustom(o) {
            if (!o || o.elementType !== 'device' || !o.deviceData) return;
            const cp = o.deviceData.connectionPoints;
            if (!Array.isArray(cp) || !cp.length || typeof (cp[0] || {}).rx !== 'number') {
                const { bx, by } = deviceBodyOffset(o);
                o.deviceData.connectionPoints = (o._portPos || []).map((p, i) => {
                    const dot = (o._portDots || [])[i];
                    const lx = dot ? dot.left : p.lx, ly = dot ? dot.top : p.ly;
                    return { id: p.id, rx: (lx - bx) / (o.deviceW || 1), ry: (ly - by) / (o.deviceH || 1) };
                });
            }
        }

        function handlePortDrag(h) {
            const o = h.portTarget;
            if (!o) return;
            const inv = fabric.util.invertTransform(o.calcTransformMatrix());
            const local = fabric.util.transformPoint({
                x: h.left,
                y: h.top
            }, inv);
            const lx = local.x,
                ly = local.y; // colocación libre
            if (o._portPos[h.portIdx]) {
                o._portPos[h.portIdx].lx = lx;
                o._portPos[h.portIdx].ly = ly;
            }
            const dot = (o._portDots || [])[h.portIdx];
            if (dot) {
                dot.set({
                    left: lx,
                    top: ly
                });
                dot.setCoords();
                o.dirty = true;
            } // el punto azul sigue al handle
            if (o.elementType === 'device') {
                ensureDeviceCustom(o);
                const cp = o.deviceData.connectionPoints[h.portIdx];
                const { bx, by } = deviceBodyOffset(o);
                if (cp) { cp.rx = (lx - bx) / (o.deviceW || 1); cp.ry = (ly - by) / (o.deviceH || 1); }
            } else if (o._portCenter) {
                const c = o._portCenter;
                const arr = (o.nodeType === 'switch' ? o.nodeData : o.entityData).ports;
                if (arr && arr[h.portIdx]) {
                    arr[h.portIdx].ox = lx - c.cx;
                    arr[h.portIdx].oy = ly - c.cy;
                    delete arr[h.portIdx].ang;
                }
            }
            updateEdgesForNode(o);
            updateAnchorLines();
            canvas.requestRenderAll();
            _draggedPortHandle = o;
        }

        function applyEditLock(o, on) {
            o.hasControls = !on;
            o.hasBorders = !on;
            o.lockMovementX = on;
            o.lockMovementY = on;
            o.lockScalingX = on;
            o.lockScalingY = on;
            o.lockRotation = on;
        }

        function setDotsVisible(o, vis) {
            (o._portDots || []).forEach((d) => d.set('visible', vis));
            o.dirty = true;
        }

        function enterPortEdit(o) {
            if (!o || _portEditMode) return;
            _portEditMode = true;
            _portEditTarget = o;
            applyEditLock(o, true);
            setDotsVisible(o, false); // ocultar puntos azules: el morado es el marcador
            canvas.setActiveObject(o);
            showPortHandles(o);
            updateProps();
            canvas.requestRenderAll();
        }

        function exitPortEdit(reselect = true) {
            const o = _portEditTarget;
            _portEditMode = false;
            _portEditTarget = null;
            clearPortHandles();
            if (o) {
                applyEditLock(o, false);
                setDotsVisible(o, true);
                updateUsedPortDots(o); // al salir, volver a mostrar solo los aros usados
                if (reselect) {
                    canvas.setActiveObject(o);
                    updateProps();
                }
            }
            canvas.requestRenderAll();
        }

        function togglePortEdit() {
            // F-PORTS2b: además de nodos/entidades, admite devices (Shapes).
            const a = canvas.getActiveObject();
            const cand = (a && (a.nodeType === 'switch' || a.elementType === 'entity' || a.elementType === 'device')) ? a : null;
            const o = _portEditTarget || cand;
            if (!o) return;
            (_portEditMode && _portEditTarget === o) ? exitPortEdit(): enterPortEdit(o);
        }
        // F-PORTS2b: recrea un device desde su deviceData (incl. connectionPoints ya
        // mutados) y reingresa al modo edición sobre el nuevo grupo.
        function rebuildDeviceAndEdit(o) {
            _portEditMode = false;
            _portEditTarget = null;
            clearPortHandles();
            applyEditLock(o, false);
            window.__neDeviceRebuild = true;
            const ng = (window.NE && window.NE.shapes && window.NE.shapes.updateDevice)
                ? window.NE.shapes.updateDevice(canvas, o, {}) : null;
            window.__neDeviceRebuild = false;
            if (ng) {
                refreshAllEdges();
                refreshAnchorLines();
                canvas.setActiveObject(ng);
                enterPortEdit(ng);
                pushHistory();
            }
        }

        // F-PORTS2 (#8): agregar / quitar puntos de conexión (nodos SVG y entidades).
        // Recrea el elemento con la nueva lista de puertos y vuelve a entrar en modo
        // edición sobre el nuevo grupo (los puntos con ox/oy se colocan libres).
        // Conserva tamaño/rotación/volteo del grupo al recrearlo (nodos SVG/imágenes).
        function grabXform(o) {
            return o ? { scaleX: o.scaleX || 1, scaleY: o.scaleY || 1, angle: o.angle || 0, flipX: !!o.flipX, flipY: !!o.flipY } : null;
        }
        function applyXform(g, t) {
            if (g && t) { g.set(t); g.setCoords(); }
        }

        function recreateAndEdit(o, ports) {
            if (!o) return;
            const xf = grabXform(o);
            _portEditMode = false;
            _portEditTarget = null;
            clearPortHandles();
            applyEditLock(o, false);
            const reenter = (g) => {
                applyXform(g, xf); // preserva el tamaño al editar puntos
                refreshAllEdges();
                refreshAnchorLines();
                canvas.setActiveObject(g);
                enterPortEdit(g);
                pushHistory();
            };
            if (o.nodeType === 'switch') {
                const nd = { ...o.nodeData, ports };
                const { left, top } = o;
                canvas.remove(o);
                createSwitchNode(nd, left, top).then(reenter);
            } else {
                const data = { ...o.entityData, ports };
                const { left, top, layer } = o;
                canvas.remove(o);
                reenter(createEntity(left, top, data, layer));
            }
        }

        function addConnPointAt(o, ptr) {
            if (!o || !ptr) return;
            const inv = fabric.util.invertTransform(o.calcTransformMatrix());
            const local = fabric.util.transformPoint({ x: ptr.x, y: ptr.y }, inv);
            if (o.elementType === 'device') { // F-PORTS2b
                ensureDeviceCustom(o);
                const { bx, by } = deviceBodyOffset(o);
                o.deviceData.connectionPoints.push({ id: 'c' + Date.now(), rx: (local.x - bx) / (o.deviceW || 1), ry: (local.y - by) / (o.deviceH || 1) });
                rebuildDeviceAndEdit(o);
                return;
            }
            const c = o._portCenter || { cx: 0, cy: 0 };
            const ports = [...inspPortsData(o), { id: 'port_' + Date.now(), label: '', ox: local.x - c.cx, oy: local.y - c.cy }];
            recreateAndEdit(o, ports);
        }

        function removeConnPoint(o, idx) {
            if (!o) return;
            if (o.elementType === 'device') { // F-PORTS2b
                ensureDeviceCustom(o);
                const cp = o.deviceData.connectionPoints;
                if (idx < 0 || idx >= cp.length) return;
                cp.splice(idx, 1);
                rebuildDeviceAndEdit(o);
                return;
            }
            const ports = inspPortsData(o).slice();
            if (idx < 0 || idx >= ports.length) return;
            ports.splice(idx, 1);
            recreateAndEdit(o, ports);
        }
        // Recrea el elemento desde su dato actual (usado al cambiar el lado de puertos).
        function recreateElement(o, cb) {
            if (o.nodeType === 'switch') {
                const nd = {
                    ...o.nodeData
                };
                const {
                    left,
                    top
                } = o;
                canvas.remove(o);
                createSwitchNode(nd, left, top).then((g) => {
                    refreshAllEdges();
                    refreshAnchorLines();
                    cb && cb(g);
                });
            } else {
                const data = {
                    ...o.entityData
                };
                const {
                    left,
                    top,
                    layer
                } = o;
                canvas.remove(o);
                const g = createEntity(left, top, data, layer);
                refreshAllEdges();
                refreshAnchorLines();
                cb && cb(g);
            }
        }

        function insertBend(edge, segIdx, pt) {
            edge.edgeMeta.bends = edge.edgeMeta.bends || [];
            edge.edgeMeta.bends.splice(segIdx, 0, {
                x: pt.x,
                y: pt.y
            });
            updateEdgeGeom(edge);
            canvas.setActiveObject(edge);
            showEdgeHandles(edge);
            pushHistory();
        }

        function removeBend(edge, idx) {
            if (!edge.edgeMeta.bends) return;
            edge.edgeMeta.bends.splice(idx, 1);
            updateEdgeGeom(edge);
            showEdgeHandles(edge);
            pushHistory();
        }

        function distToSeg(p, a, b) {
            const dx = b.x - a.x,
                dy = b.y - a.y,
                l2 = dx * dx + dy * dy;
            let t = l2 ? ((p.x - a.x) * dx + (p.y - a.y) * dy) / l2 : 0;
            t = Math.max(0, Math.min(1, t));
            const cx = a.x + t * dx,
                cy = a.y + t * dy;
            return Math.hypot(p.x - cx, p.y - cy);
        }

        function insertBendAtPointer(edge, p) {
            const from = findNodeById(edge.edgeMeta.fromId),
                to = findNodeById(edge.edgeMeta.toId);
            if (!from || !to) return;
            const {
                a,
                b
            } = edgeAnchors(edge, from, to), base = [a, ...(edge.edgeMeta.bends || []), b];
            let best = 0,
                bd = Infinity;
            for (let i = 0; i < base.length - 1; i++) {
                const d = distToSeg(p, base[i], base[i + 1]);
                if (d < bd) {
                    bd = d;
                    best = i;
                }
            }
            insertBend(edge, best, p);
        }

        function updateEdgesForNode(node) {
            const id = node.connId;
            if (!id) return;
            canvas.getObjects().forEach((o) => {
                if (o.isEdge && (o.edgeMeta.fromId === id || o.edgeMeta.toId === id)) updateEdgeGeom(o);
            });
        }

        function refreshAllEdges() {
            canvas.getObjects().forEach((o) => {
                if (o.isEdge) updateEdgeGeom(o);
            });
            canvas.requestRenderAll();
        }

        // En el lienzo solo se muestran los aros de los puertos USADOS (conectados).
        // Los demás existen en el dato (para el desplegable/popover) pero no se dibujan.
        function updateUsedPortDots(o) {
            if (!o || !o._portDots || !o._portPos) return;
            if (_portEditMode && _portEditTarget === o) return; // en modo edición se muestran todos
            const used = usedPortIds(o);
            o._portDots.forEach((dot, i) => { const p = o._portPos[i]; if (dot && p) dot.set('visible', used.has(p.id)); });
            o.dirty = true;
        }
        function refreshUsedPorts() {
            canvas.getObjects().forEach((o) => { if (o.nodeType === 'switch' || o.elementType === 'entity' || o.elementType === 'device') updateUsedPortDots(o); });
            canvas.requestRenderAll();
        }

        function toggleEdgeRouting(line) {
            line.edgeMeta.routing = line.edgeMeta.routing === 'orthogonal' ? 'straight' : 'orthogonal';
            updateEdgeGeom(line);
            if (_handleEdge === line) showEdgeHandles(line);
            canvas.requestRenderAll();
            pushHistory();
        }

        function toggleActiveEdgeRouting() {
            const o = canvas.getActiveObject();
            if (o && o.isEdge) {
                toggleEdgeRouting(o);
                updateProps({
                    selected: [o]
                });
            }
        }

        canvas.on('object:moving', (e) => {
            const t = e.target;
            if (!t) return;
            if (t.isPortBadge) {
                handleBadgeDrag(t);
                return;
            }
            if (t.isPortHandle) {
                handlePortDrag(t);
                return;
            }
            if (t.isHandle && t.handleType === 'vertex') {
                t.edge.edgeMeta.bends[t.handleIdx] = {
                    x: t.left,
                    y: t.top
                };
                updateEdgeGeom(t.edge);
                _draggedHandleEdge = t.edge;
                return;
            }
            if (t.connId) {
                updateEdgesForNode(t);
                positionPortHandles(t);
            } else if (t.type === 'activeSelection') shiftSelectionBends(
                t); // NO recalcular: Fabric ya traslada los enlaces de la selección
            else refreshAllEdges();
            updateAnchorLines();
        });
        // Al mover una multi-selección con enlaces DENTRO, Fabric los traslada solo (visual).
        // Aquí solo desplazamos los QUIEBRES (dato absoluto) de los enlaces internos por el
        // mismo delta, para que al soltar y recalcular la geometría coincida.
        function shiftSelectionBends(sel) {
            if (sel._lastLeft === undefined) {
                sel._lastLeft = sel.left;
                sel._lastTop = sel.top;
                return;
            }
            const dx = sel.left - sel._lastLeft,
                dy = sel.top - sel._lastTop;
            sel._lastLeft = sel.left;
            sel._lastTop = sel.top;
            if (!dx && !dy) return;
            const ids = new Set(sel.getObjects().filter((o) => o.connId).map((o) => o.connId));
            sel.getObjects().forEach((o) => {
                if (o.isEdge && o.edgeMeta.bends && o.edgeMeta.bends.length && ids.has(o.edgeMeta.fromId) && ids
                    .has(o.edgeMeta.toId)) {
                    o.edgeMeta.bends = o.edgeMeta.bends.map((b) => ({
                        x: b.x + dx,
                        y: b.y + dy
                    }));
                }
            });
        }
        // Al soltar un puerto arrastrado, solo registrar en el historial (se hornea al salir del modo)
        canvas.on('mouse:up', () => {
            if (_draggedPortHandle) {
                _draggedPortHandle = null;
                pushHistory();
            }
        });
        // Insertar un quiebre al hacer clic en un handle "+"
        canvas.on('mouse:down', (opt) => {
            const t = opt.target;
            if (t && t.isHandle && t.handleType === 'add') insertBend(t.edge, t.handleIdx, {
                x: t.left,
                y: t.top
            });
        });

        // ── Eliminar ──────────────────────────────────────────────────────────
        function removeEdge(line) {
            if (line._badgeFrom) canvas.remove(line._badgeFrom);
            if (line._badgeTo) canvas.remove(line._badgeTo);
            if (line._midBadge) canvas.remove(line._midBadge);
            const fromN = findNodeById(line.edgeMeta.fromId), toN = findNodeById(line.edgeMeta.toId);
            canvas.remove(line);
            if (fromN) updateUsedPortDots(fromN); // ocultar el aro si el puerto ya no se usa
            if (toN) updateUsedPortDots(toN);
        }

        function removeObjectDeep(o) {
            if (o.connId) {
                const id = o.connId;
                canvas.getObjects().filter((e) => e.isEdge && (e.edgeMeta.fromId === id || e.edgeMeta.toId === id)).forEach(
                    (e) => removeEdge(e));
                canvas.remove(o);
                return;
            }
            if (o.isEdge) {
                removeEdge(o);
                return;
            }
            canvas.remove(o);
        }

        function deleteSelected() {
            if (_portEditMode) exitPortEdit(false);
            const objs = canvas.getActiveObjects();
            canvas.discardActiveObject();
            objs.forEach((o) => removeObjectDeep(o));
            refreshAnchorLines();
            canvas.requestRenderAll();
        }

        // ── Acciones sobre el elemento activo (usadas por el menú contextual) ─────
        function newId(pre) {
            return pre + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6);
        }
        // Clona un conjunto de objetos: equipos, entidades, anotaciones y las conexiones
        // cuyos DOS extremos están en el conjunto (remapeando IDs). OFF = desplazamiento;
        // targetLayer = capa destino (o null para conservar la de cada objeto);
        // selectAfter = deja seleccionada la copia.
        function cloneObjects(sel, OFF, targetLayer, selectAfter) {
            if (!sel.length) return Promise.resolve([]);
            const allEdges = canvas.getObjects().filter((o) => o.isEdge);
            const idMap = new Map(),
                created = [],
                nodeProm = [];
            const lyr = (o) => targetLayer || o.layer;
            sel.forEach((o) => {
                if (o.nodeType === 'switch') {
                    const id = newId('node');
                    idMap.set(o.connId, id);
                    nodeProm.push(createSwitchNode({
                        ...o.nodeData,
                        id,
                        layer: lyr(o)
                    }, o.left + OFF, o.top + OFF).then((g) => created.push(g)));
                } else if (o.elementType === 'entity') {
                    const id = newId('ent');
                    idMap.set(o.connId, id);
                    const g = createEntity(o.left + OFF, o.top + OFF, {
                        ...o.entityData,
                        id,
                        anchorId: ''
                    }, lyr(o));
                    if (g) created.push(g);
                } else if (o.isFreeLabel) {
                    const t = new fabric.IText(o.text, {
                        left: o.left + OFF,
                        top: o.top + OFF,
                        fontSize: o.fontSize,
                        fill: o.fill
                    });
                    t.isFreeLabel = true;
                    t.layer = lyr(o);
                    canvas.add(t);
                    created.push(t);
                } else if (o.elementType === 'vlanTable') {
                    const g = createVlanTable(o.left + OFF, o.top + OFF, o.vlanData, o.vlanTitle, lyr(o), '');
                    if (g) created.push(g);
                } else if (o.elementType === 'infoBox') {
                    const g = createInfoBox(o.left + OFF, o.top + OFF, o.infoText, o.infoTitle, lyr(o), '');
                    if (g) created.push(g);
                } else if (o.elementType === 'legend') {
                    const g = createLegend(o.left + OFF, o.top + OFF, o.legendTitle, o.legendRows, lyr(o));
                    if (g) created.push(g);
                } else if (o.elementType === 'device') { // Shapes (Fase A+): duplicar vía el módulo
                    if (window.NE && window.NE.shapes && window.NE.shapes.createDevice) {
                        const id = newId('dev');
                        idMap.set(o.connId, id); // remapea conexiones a la copia
                        const g = window.NE.shapes.createDevice(canvas, {
                            ...(o.deviceData || {}),
                            id,
                            left: o.left + OFF,
                            top: o.top + OFF,
                            w: o.deviceW,
                            h: o.deviceH,
                            anchors: o.deviceAnchors,
                            layer: lyr(o)
                        });
                        if (g) created.push(g);
                    }
                }
            });
            return Promise.all(nodeProm).then(() => {
                allEdges.forEach((o) => {
                    const m = o.edgeMeta;
                    if (!idMap.has(m.fromId) || !idMap.has(m.toId))
                        return; // solo si ambos extremos se clonaron
                    const from = findNodeById(idMap.get(m.fromId)),
                        to = findNodeById(idMap.get(m.toId));
                    if (!from || !to) return;
                    const bends = (m.bends || []).map((b) => ({
                        x: b.x + OFF,
                        y: b.y + OFF
                    }));
                    const ln = drawEdge(from, to, m.preset, m.portFrom, m.portTo, m.routing, targetLayer ||
                        o.layer, bends, m.speed, m.media, m.fromPort, m.toPort);
                    if (ln) {
                        if (m.color) ln.edgeMeta.color = m.color;
                        if (m.badgeFromT != null) ln.edgeMeta.badgeFromT = m.badgeFromT;
                        if (m.badgeToT != null) ln.edgeMeta.badgeToT = m.badgeToT;
                        applyEdgeStyle(ln);
                        refreshEdgeBadges(ln);
                        updateEdgeGeom(ln);
                        created.push(ln);
                        [ln._badgeFrom, ln._badgeTo, ln._midBadge].forEach((bd) => {
                            if (bd) created.push(bd);
                        });
                    }
                });
                if (selectAfter && created.length) {
                    const asel = new fabric.ActiveSelection(created, {
                        canvas
                    });
                    canvas.setActiveObject(asel);
                }
                refreshAnchorLines();
                applyLayerVisibility();
                canvas.requestRenderAll();
                pushHistory();
                return created;
            });
        }
        // Duplica lo seleccionado (uno o varios) con un pequeño desplazamiento.
        function duplicateActive() {
            const sel = canvas.getActiveObjects();
            if (!sel.length) return;
            canvas.discardActiveObject();
            cloneObjects(sel, 40, null, true);
        }
        // Duplica una capa completa (mismos elementos) en una capa nueva, sin desplazar.
        function duplicateLayer(id) {
            const src = layers.find((l) => l.id === id);
            if (!src) return;
            const nid = 'layer_' + Date.now();
            const idx = layers.findIndex((l) => l.id === id);
            layers.splice(idx + 1, 0, {
                id: nid,
                name: src.name + ' (copia)',
                visible: true
            });
            activeLayerId = nid;
            renderLayers();
            const objs = canvas.getObjects().filter((o) => (o.layer || 'layer1') === id &&
                (o.nodeType === 'switch' || o.elementType === 'entity' || o.elementType === 'device' || o.isFreeLabel || o.elementType ===
                    'vlanTable' || o.elementType === 'infoBox' || o.elementType === 'legend'));
            canvas.discardActiveObject();
            cloneObjects(objs, 0, nid, false);
        }
        // Selecciona todos los elementos del diagrama (excluye handles/badges/páginas/anclas)
        function selectAllObjects() {
            setTool('select');
            const objs = canvas.getObjects().filter((o) => o.nodeType === 'switch' || o.elementType === 'entity' || o
                .elementType === 'device' || o
                .isEdge || o.isFreeLabel || o.elementType === 'vlanTable' || o.elementType === 'infoBox' || o
                .elementType === 'legend' || o.elementType === 'badge' || o.isManualEdge);
            if (!objs.length) return;
            canvas.discardActiveObject();
            const sel = new fabric.ActiveSelection(objs, {
                canvas
            });
            canvas.setActiveObject(sel);
            canvas.requestRenderAll();
        }

        function bringActiveFront() {
            const o = canvas.getActiveObject();
            if (o) {
                canvas.bringToFront(o);
                canvas.requestRenderAll();
                pushHistory();
            }
        }

        function sendActiveBack() {
            const o = canvas.getActiveObject();
            if (o) {
                canvas.sendToBack(o);
                canvas.getObjects().filter((e) => e.isEdge).forEach((e) => canvas.sendToBack(e));
                canvas.requestRenderAll();
                pushHistory();
            }
        }

        // ── Menú contextual (clic derecho sobre un equipo/entidad) ───────────────
        const _ctxMenu = document.getElementById('ctx-menu');

        function hideCtxMenu() {
            if (_ctxMenu) _ctxMenu.style.display = 'none';
        }

        function ctxItem(icon, label, fn, extra) {
            return `<div class="ctx-item ${extra || ''}" onclick="${fn};hideCtxMenu()"><i class="${icon}"></i> ${label}</div>`;
        }
        canvas.upperCanvasEl.addEventListener('contextmenu', (ev) => {
            if (window.NE && window.NE.ctxReady) return; // F-CTX: lo maneja el módulo contextmenu.js
            const target = canvas.findTarget(ev);
            if (!target || !(target.nodeType === 'switch' || target.elementType === 'entity')) {
                hideCtxMenu();
                return;
            }
            ev.preventDefault();
            canvas.setActiveObject(target);
            onSelect({
                selected: [target]
            });
            const hasPorts = ((target.nodeType === 'switch' ? target.nodeData : target.entityData).ports || [])
                .length > 0;
            let html = '';
            if (hasPorts) html += ctxItem('ri-drag-move-2-line', 'Mover puntos', 'togglePortEdit()');
            html += ctxItem('ri-file-copy-line', 'Duplicar', 'duplicateActive()');
            html += ctxItem('ri-bring-to-front', 'Traer al frente', 'bringActiveFront()');
            html += ctxItem('ri-send-to-back', 'Enviar al fondo', 'sendActiveBack()');
            html += '<div class="ctx-sep"></div>';
            html += ctxItem('ri-delete-bin-line', 'Eliminar', 'deleteSelected()', 'danger');
            _ctxMenu.innerHTML = html;
            _ctxMenu.style.display = 'block';
            const mw = _ctxMenu.offsetWidth,
                mh = _ctxMenu.offsetHeight;
            _ctxMenu.style.left = Math.min(ev.clientX, window.innerWidth - mw - 8) + 'px';
            _ctxMenu.style.top = Math.min(ev.clientY, window.innerHeight - mh - 8) + 'px';
        });
        document.addEventListener('mousedown', (e) => {
            if (_ctxMenu && !_ctxMenu.contains(e.target)) hideCtxMenu();
        });
        window.addEventListener('scroll', hideCtxMenu, true);

        // ── Tooltip al pasar el mouse (equipo / enlace) ──────────────────────────
        const CAT_LABEL = {
            switching: 'Switch', routing: 'Router', seguridad: 'Seguridad', wireless: 'Inalámbrico',
            servidores: 'Servidor', storage: 'Almacenamiento', virtualizacion: 'Virtualización', datafabric: 'Data Fabric',
            conectividad: 'Conectividad', internet: 'Internet/WAN', servicios: 'Servicio', telefonia: 'Telefonía',
            videovigilancia: 'Cámara', clients: 'Cliente', iots: 'IoT', energia: 'Energía', infrafisica: 'Infra física',
            elelogicos: 'Lógico', monitoreo: 'Monitoreo', vpn: 'VPN'
        };
        const _hoverTip = document.getElementById('hover-tip');
        function tipEsc(s) { return String(s == null ? '' : s).replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c])); }
        function nodeName(id) { const n = findNodeById(id); if (!n) return '—'; if (n.nodeType === 'switch') return n.nodeData.label || 'Equipo'; if (n.elementType === 'device') return (n.deviceData && n.deviceData.label) || 'Switch'; return (n.entityData && n.entityData.name) || 'Entidad'; }
        function typeLabel(o) {
            if (o.elementType === 'entity') return 'Entidad';
            const cat = ICON_CAT[(o.nodeData && o.nodeData.iconKey) || ''] || '';
            return CAT_LABEL[cat] || 'Equipo';
        }
        function buildHoverHtml(o) {
            if (o.nodeType === 'switch' || o.elementType === 'entity') {
                const d = o.nodeType === 'switch' ? o.nodeData : o.entityData;
                const total = (d.ports || []).length, used = usedPortIds(o).size;
                let h = `<div style="font-weight:700;color:#93c5fd">${tipEsc(d.label || d.name || 'Equipo')}</div>`;
                h += `<div style="color:#cbd5e1">Tipo: ${tipEsc(typeLabel(o))}</div>`;
                if (d.ip) h += `<div>IP: ${tipEsc(d.ip)}</div>`;
                if (o.elementType === 'entity' && d.model) h += `<div>Modelo: ${tipEsc(d.model)}</div>`;
                if (total) h += `<div>Puertos: ${used} usados · ${Math.max(0, total - used)} libres (${total})</div>`;
                return h;
            }
            if (o.elementType === 'device') { // Fase D
                const d = o.deviceData || {};
                const total = (o._portPos || []).length, used = usedPortIds(o).size;
                const tpl = (window.NE && window.NE.shapes) ? window.NE.shapes.getTemplate(d.template) : null;
                let h = `<div style="font-weight:700;color:#93c5fd">${tipEsc(d.label || 'Switch')}</div>`;
                h += `<div style="color:#cbd5e1">Tipo: ${tipEsc(tpl ? tpl.label : 'Shape')}</div>`;
                if (d.ip) h += `<div>IP: ${tipEsc(d.ip)}</div>`;
                if (total) h += `<div>Puertos: ${used} usados · ${Math.max(0, total - used)} libres (${total})</div>`;
                return h;
            }
            if (o.isEdge) {
                const m = o.edgeMeta;
                let h = `<div style="font-weight:700;color:#93c5fd">${tipEsc(nodeName(m.fromId))} ↔ ${tipEsc(nodeName(m.toId))}</div>`;
                if (m.portFrom || m.portTo) h += `<div style="color:#cbd5e1">${tipEsc(m.portFrom || '—')} / ${tipEsc(m.portTo || '—')}</div>`;
                const extra = [LINK_PRESETS[m.preset] && LINK_PRESETS[m.preset].label, m.speed, m.media].filter(Boolean).join(' · ');
                if (extra) h += `<div>${tipEsc(extra)}</div>`;
                return h;
            }
            return '';
        }
        function showHoverTip(o, e) {
            const html = buildHoverHtml(o); if (!html) { hideHoverTip(); return; }
            _hoverTip.innerHTML = html; _hoverTip.style.display = 'block'; moveHoverTip(e);
        }
        function moveHoverTip(e) {
            if (_hoverTip.style.display === 'none' || !e) return;
            const pad = 14, w = _hoverTip.offsetWidth, hgt = _hoverTip.offsetHeight;
            _hoverTip.style.left = Math.min(e.clientX + pad, window.innerWidth - w - 8) + 'px';
            _hoverTip.style.top = Math.min(e.clientY + pad, window.innerHeight - hgt - 8) + 'px';
        }
        function hideHoverTip() { _hoverTip.style.display = 'none'; }
        canvas.on('mouse:over', (opt) => {
            const t = opt.target;
            if (t && (t.nodeType === 'switch' || t.elementType === 'entity' || t.elementType === 'device' || t.isEdge)) showHoverTip(t, opt.e);
        });
        canvas.on('mouse:out', () => hideHoverTip());
        canvas.on('mouse:move', (opt) => { if (_hoverTip.style.display !== 'none') moveHoverTip(opt.e); });
        canvas.on('mouse:down', () => hideHoverTip()); // no dejar el tooltip pegado al interactuar

        // ── VLAN ────────────────────────────────────────────────────────────────
        let _editingVlan = null;

        function createVlanTable(x, y, data, title, layer, anchorId) {
            title = title || 'VLAN';
            const ROW_H = 20,
                COL_W = [60, 100, 120],
                TOTAL_W = COL_W.reduce((a, b) => a + b, 0),
                headerH = 24,
                subH = 20,
                totalH = headerH + subH + data.length * ROW_H;
            const objs = [];
            objs.push(new fabric.Rect({
                width: TOTAL_W,
                height: totalH,
                fill: '#fff',
                stroke: '#D1D5DB',
                strokeWidth: 1
            }));
            objs.push(new fabric.Rect({
                width: TOTAL_W,
                height: headerH,
                fill: '#1E3A5F'
            }));
            objs.push(new fabric.Text(title, {
                left: TOTAL_W / 2,
                top: headerH / 2,
                originX: 'center',
                originY: 'center',
                fontSize: 12,
                fill: '#fff',
                fontWeight: 'bold'
            }));
            let cx = 0;
            ['VLAN ID', 'NOMBRE', 'SUBRED'].forEach((col, i) => {
                objs.push(new fabric.Rect({
                    left: cx,
                    top: headerH,
                    width: COL_W[i],
                    height: subH,
                    fill: '#E2E8F0',
                    stroke: '#CBD5E1',
                    strokeWidth: 0.5
                }));
                objs.push(new fabric.Text(col, {
                    left: cx + COL_W[i] / 2,
                    top: headerH + subH / 2,
                    originX: 'center',
                    originY: 'center',
                    fontSize: 9,
                    fill: '#374151',
                    fontWeight: 'bold'
                }));
                cx += COL_W[i];
            });
            data.forEach((row, ri) => {
                const rowY = headerH + subH + ri * ROW_H;
                cx = 0;
                [row.vlan, row.name, row.ip].forEach((cell, ci) => {
                    objs.push(new fabric.Rect({
                        left: cx,
                        top: rowY,
                        width: COL_W[ci],
                        height: ROW_H,
                        fill: ri % 2 === 0 ? '#fff' : '#F8FAFC',
                        stroke: '#E5E7EB',
                        strokeWidth: 0.5
                    }));
                    objs.push(new fabric.Text(String(cell || ''), {
                        left: cx + 4,
                        top: rowY + ROW_H / 2,
                        originY: 'center',
                        fontSize: 9,
                        fill: '#374151'
                    }));
                    cx += COL_W[ci];
                });
            });
            const group = new fabric.Group(objs, {
                left: x,
                top: y
            });
            group.elementType = 'vlanTable';
            group.vlanData = data;
            group.vlanTitle = title;
            group.layer = layer || activeLayerId;
            group.anchorId = anchorId || '';
            canvas.add(group);
            canvas.renderAll();
            return group;
        }

        function openVlanEditor(group) {
            _editingVlan = group;
            document.getElementById('vlan-title').value = group.vlanTitle || 'VLAN';
            document.getElementById('vlan-anchor').innerHTML = connectableOptionsHtml(group.anchorId || '');
            const cont = document.getElementById('vlan-rows');
            cont.innerHTML = '';
            (group.vlanData && group.vlanData.length ? group.vlanData : [{
                vlan: '',
                name: '',
                ip: ''
            }]).forEach(vlanAppendRow);
            showModal('vlan-modal');
        }

        function vlanAppendRow(r) {
            r = r || {
                vlan: '',
                name: '',
                ip: ''
            };
            const cont = document.getElementById('vlan-rows');
            const div = document.createElement('div');
            div.className = 'vlan-row';
            const i1 = document.createElement('input');
            i1.className = 'v-id';
            i1.value = r.vlan || '';
            i1.placeholder = '10';
            const i2 = document.createElement('input');
            i2.className = 'v-name';
            i2.value = r.name || '';
            i2.placeholder = 'Nombre';
            const i3 = document.createElement('input');
            i3.className = 'v-ip';
            i3.value = r.ip || '';
            i3.placeholder = '10.0.0.0/24';
            const del = document.createElement('button');
            del.className = 'row-del';
            del.innerHTML = '&times;';
            del.title = 'Eliminar fila';
            del.onclick = () => div.remove();
            div.append(i1, i2, i3, del);
            cont.appendChild(div);
        }

        function vlanAddRow() {
            vlanAppendRow();
        }

        function applyVlanEdit() {
            if (!_editingVlan) return;
            const title = document.getElementById('vlan-title').value.trim() || 'VLAN';
            const data = [...document.querySelectorAll('#vlan-rows .vlan-row')].map((row) => ({
                vlan: row.querySelector('.v-id').value.trim(),
                name: row.querySelector('.v-name').value.trim(),
                ip: row.querySelector('.v-ip').value.trim()
            })).filter((r) => r.vlan || r.name || r.ip);
            const anchorId = document.getElementById('vlan-anchor').value;
            const {
                left,
                top,
                layer
            } = _editingVlan;
            canvas.remove(_editingVlan);
            createVlanTable(left, top, data.length ? data : [{
                vlan: '10',
                name: 'VLAN',
                ip: '0.0.0.0/24'
            }], title, layer, anchorId);
            hideModal('vlan-modal');
            _editingVlan = null;
            refreshAnchorLines();
        }

        // ── Info Box ──────────────────────────────────────────────────────────
        let _editingInfo = null;

        function createInfoBox(x, y, text, title, layer, anchorId) {
            title = title || 'Info Box';
            const W = 210;
            const body = new fabric.Textbox(text || '', {
                left: 6,
                top: 32,
                width: W - 12,
                fontSize: 11,
                fill: '#1E293B',
                splitByGrapheme: false
            });
            const bg = new fabric.Rect({
                width: W,
                height: Math.max(60, body.height + 40),
                fill: '#FAF5FF',
                stroke: '#E9D5FF',
                strokeWidth: 1
            });
            const header = new fabric.Rect({
                width: W,
                height: 26,
                fill: '#6B21A8'
            });
            const titleTxt = new fabric.Text(title, {
                left: W / 2,
                top: 13,
                originX: 'center',
                originY: 'center',
                fontSize: 11,
                fill: '#fff',
                fontWeight: 'bold'
            });
            const group = new fabric.Group([bg, header, titleTxt, body], {
                left: x,
                top: y
            });
            group.elementType = 'infoBox';
            group.infoText = text || '';
            group.infoTitle = title;
            group.layer = layer || activeLayerId;
            group.anchorId = anchorId || '';
            canvas.add(group);
            canvas.renderAll();
            return group;
        }

        function openInfoEditor(group) {
            _editingInfo = group;
            document.getElementById('info-title').value = group.infoTitle || 'Info Box';
            document.getElementById('info-text').value = group.infoText || '';
            document.getElementById('info-anchor').innerHTML = connectableOptionsHtml(group.anchorId || '');
            showModal('info-modal');
        }

        function applyInfoEdit() {
            if (!_editingInfo) return;
            const title = document.getElementById('info-title').value.trim() || 'Info Box';
            const text = document.getElementById('info-text').value;
            const anchorId = document.getElementById('info-anchor').value;
            const {
                left,
                top,
                layer
            } = _editingInfo;
            canvas.remove(_editingInfo);
            createInfoBox(left, top, text, title, layer, anchorId);
            hideModal('info-modal');
            _editingInfo = null;
            refreshAnchorLines();
        }

        // ── Entidad (tarjeta nombre + modelo + IP + puerto) ──────────────────────
        let _editingEntity = null;

        function createEntity(x, y, data, layer) {
            data = Object.assign({
                name: 'Equipo',
                model: '',
                ip: '',
                port: '',
                headerColor: '#7C2D2D'
            }, data || {});
            if (!data.id) data.id = 'ent_' + Date.now() + Math.random().toString(36).slice(2, 6);
            const W = 220,
                headerH = 30;
            const lines = [data.model, data.ip, data.port].filter(Boolean);
            const body = new fabric.Textbox(lines.length ? lines.join('\n') : '—', {
                left: 10,
                top: headerH + 8,
                width: W - 20,
                fontSize: 13,
                fill: '#111827',
                textAlign: 'center',
                splitByGrapheme: false
            });
            const totalH = headerH + 16 + body.height;
            const bg = new fabric.Rect({
                width: W,
                height: totalH,
                fill: '#fff',
                stroke: '#334155',
                strokeWidth: 1
            });
            const header = new fabric.Rect({
                width: W,
                height: headerH,
                fill: data.headerColor
            });
            const name = new fabric.Text(data.name || 'Equipo', {
                left: W / 2,
                top: headerH / 2,
                originX: 'center',
                originY: 'center',
                fontSize: 14,
                fontWeight: 'bold',
                fill: '#fff'
            });
            const portR = Math.max(W, totalH) / 2 + 8;
            const {
                portObjs,
                portPos
            } = buildPortDots(data.ports || [], W / 2, totalH / 2, portR, '#7C2D2D', data.portSide || 'top');
            const group = new fabric.Group([bg, header, name, body, ...portObjs], {
                left: x,
                top: y,
                objectCaching: false
            });
            group.elementType = 'entity';
            group.entityData = data;
            group.connId = data.id;
            group.layer = layer || activeLayerId;
            group.anchorId = data.anchorId || '';
            group._portPos = portPos;
            group._portDots = portObjs;
            group._portCenter = {
                cx: W / 2,
                cy: totalH / 2,
                R: portR
            };
            canvas.add(group);
            updateUsedPortDots(group); // en el lienzo solo se ven los aros de puertos usados
            canvas.renderAll();
            return group;
        }

        function openEntityEditor(group) {
            _editingEntity = group;
            const d = group.entityData || {};
            document.getElementById('entity-name').value = d.name || '';
            document.getElementById('entity-model').value = d.model || '';
            document.getElementById('entity-ip').value = d.ip || '';
            document.getElementById('entity-port').value = d.port || '';
            document.getElementById('entity-color').value = d.headerColor || '#7C2D2D';
            document.getElementById('entity-anchor').innerHTML = connectableOptionsHtml(d.anchorId || '');
            showModal('entity-modal');
        }

        function applyEntityEdit() {
            if (!_editingEntity) return;
            const data = {
                id: (_editingEntity.entityData || {}).id, // conservar id para no romper las conexiones
                name: document.getElementById('entity-name').value.trim() || 'Equipo',
                model: document.getElementById('entity-model').value.trim(),
                ip: document.getElementById('entity-ip').value.trim(),
                port: document.getElementById('entity-port').value.trim(),
                headerColor: document.getElementById('entity-color').value || '#7C2D2D',
                anchorId: document.getElementById('entity-anchor').value,
            };
            const {
                left,
                top,
                layer
            } = _editingEntity;
            canvas.remove(_editingEntity);
            createEntity(left, top, data, layer);
            refreshAllEdges();
            refreshAnchorLines();
            hideModal('entity-modal');
            _editingEntity = null;
        }

        // ── Leyenda (color + texto, sale en la exportación) ──────────────────────
        let _editingLegend = null;

        function createLegend(x, y, title, rows, layer) {
            title = title || 'Leyenda';
            rows = rows || [];
            const W = 190,
                headerH = 26,
                ROW_H = 22,
                totalH = headerH + rows.length * ROW_H + 8;
            const objs = [];
            objs.push(new fabric.Rect({
                width: W,
                height: totalH,
                fill: '#fff',
                stroke: '#334155',
                strokeWidth: 1
            }));
            objs.push(new fabric.Rect({
                width: W,
                height: headerH,
                fill: '#1E293B'
            }));
            objs.push(new fabric.Text(title, {
                left: W / 2,
                top: headerH / 2,
                originX: 'center',
                originY: 'center',
                fontSize: 12,
                fontWeight: 'bold',
                fill: '#fff'
            }));
            rows.forEach((r, i) => {
                const ry = headerH + 8 + i * ROW_H;
                objs.push(new fabric.Rect({
                    left: 12,
                    top: ry,
                    width: 18,
                    height: 14,
                    fill: r.color || '#999999',
                    stroke: '#334155',
                    strokeWidth: 0.5
                }));
                objs.push(new fabric.Text(r.label || '', {
                    left: 40,
                    top: ry + 7,
                    originY: 'center',
                    fontSize: 12,
                    fill: '#111827'
                }));
            });
            const group = new fabric.Group(objs, {
                left: x,
                top: y
            });
            group.elementType = 'legend';
            group.legendTitle = title;
            group.legendRows = rows;
            group.layer = layer || activeLayerId;
            canvas.add(group);
            canvas.renderAll();
            return group;
        }

        function openLegendEditor(group) {
            _editingLegend = group;
            document.getElementById('legend-title').value = group.legendTitle || 'Leyenda';
            const cont = document.getElementById('legend-rows');
            cont.innerHTML = '';
            (group.legendRows && group.legendRows.length ? group.legendRows : [{
                color: '#F97316',
                label: ''
            }]).forEach(legendAppendRow);
            showModal('legend-modal');
        }

        function legendAppendRow(r) {
            r = r || {
                color: '#F97316',
                label: ''
            };
            const cont = document.getElementById('legend-rows');
            const div = document.createElement('div');
            div.className = 'legend-row';
            const c = document.createElement('input');
            c.type = 'color';
            c.className = 'l-color';
            c.value = r.color || '#F97316';
            const t = document.createElement('input');
            t.type = 'text';
            t.className = 'l-label';
            t.value = r.label || '';
            t.placeholder = 'Descripción (ej: 10 Gb)';
            const del = document.createElement('button');
            del.className = 'row-del';
            del.innerHTML = '&times;';
            del.title = 'Eliminar fila';
            del.onclick = () => div.remove();
            div.append(c, t, del);
            cont.appendChild(div);
        }

        function legendAddRow() {
            legendAppendRow();
        }

        function applyLegendEdit() {
            if (!_editingLegend) return;
            const title = document.getElementById('legend-title').value.trim() || 'Leyenda';
            const rows = [...document.querySelectorAll('#legend-rows .legend-row')].map((row) => ({
                color: row.querySelector('.l-color').value,
                label: row.querySelector('.l-label').value.trim()
            })).filter((r) => r.label);
            const {
                left,
                top,
                layer
            } = _editingLegend;
            canvas.remove(_editingLegend);
            createLegend(left, top, title, rows.length ? rows : [{
                color: '#F97316',
                label: '10 Gb'
            }], layer);
            hideModal('legend-modal');
            _editingLegend = null;
        }

        // ── Persistencia ────────────────────────────────────────────────────────
        function buildSaveJson() {
            // Fix (F-CTX): si hay una selección MÚLTIPLE activa, las coords de sus
            // miembros están en modo RELATIVO a la selección. Se des-selecciona para
            // hornear coords ABSOLUTAS antes de serializar, y se restaura al final
            // (evita que al guardar/recargar los agrupados salten a arriba-izquierda).
            const _act = canvas.getActiveObject();
            const _selObjs = (_act && _act.type === 'activeSelection') ? _act.getObjects().slice() : null;
            if (_selObjs) { window.__neNoExpand = true; canvas.discardActiveObject(); }
            const result = {
                version: '3.0',
                layers,
                activeLayer: activeLayerId,
                titleBlock,
                nodes: [],
                edges: [],
                labels: [],
                vlanTables: [],
                infoBoxes: [],
                entities: [],
                legends: [],
                manualEdges: [],
                devices: [] // Fase A: Shapes genéricos (switch 24/48). Los nodes SVG no cambian.
            };
            canvas.getObjects().forEach((obj) => {
                if (obj.elementType === 'device') result.devices.push({
                    ...obj.deviceData,
                    left: obj.left,
                    top: obj.top,
                    w: obj.deviceW,
                    h: obj.deviceH,
                    anchors: obj.deviceAnchors || [], // sólo las anclas usadas (Fase D)
                    layer: obj.layer
                });
                else if (obj.nodeType === 'switch') result.nodes.push({
                    ...obj.nodeData,
                    left: obj.left,
                    top: obj.top,
                    scaleX: obj.scaleX || 1, // persiste el tamaño (escala) del nodo SVG
                    scaleY: obj.scaleY || 1,
                    angle: obj.angle || 0,
                    flipX: !!obj.flipX,
                    flipY: !!obj.flipY,
                    layer: obj.layer
                });
                else if (obj.isEdge) result.edges.push({
                    ...obj.edgeMeta,
                    layer: obj.layer
                });
                else if (obj.elementType === 'vlanTable') result.vlanTables.push({
                    left: obj.left,
                    top: obj.top,
                    title: obj.vlanTitle,
                    data: obj.vlanData,
                    layer: obj.layer,
                    anchorId: obj.anchorId || ''
                });
                else if (obj.elementType === 'infoBox') result.infoBoxes.push({
                    left: obj.left,
                    top: obj.top,
                    title: obj.infoTitle,
                    text: obj.infoText,
                    layer: obj.layer,
                    anchorId: obj.anchorId || ''
                });
                else if (obj.elementType === 'entity') result.entities.push({
                    left: obj.left,
                    top: obj.top,
                    data: obj.entityData,
                    layer: obj.layer
                });
                else if (obj.elementType === 'legend') result.legends.push({
                    left: obj.left,
                    top: obj.top,
                    title: obj.legendTitle,
                    rows: obj.legendRows,
                    layer: obj.layer
                });
                else if (obj.isFreeLabel) result.labels.push({
                    text: obj.text,
                    left: obj.left,
                    top: obj.top,
                    fontSize: obj.fontSize,
                    fill: obj.fill,
                    layer: obj.layer
                });
                else if (obj.isManualEdge) result.manualEdges.push({
                    x1: obj.x1,
                    y1: obj.y1,
                    x2: obj.x2,
                    y2: obj.y2,
                    stroke: obj.stroke,
                    strokeWidth: obj.strokeWidth,
                    strokeDashArray: obj.strokeDashArray,
                    layer: obj.layer
                });
            });
            // Restaura la selección múltiple que se había des-seleccionado arriba.
            if (_selObjs && _selObjs.length) {
                const s = new fabric.ActiveSelection(_selObjs, { canvas });
                canvas.setActiveObject(s);
                window.__neNoExpand = false;
                canvas.requestRenderAll();
            }
            return result;
        }
        async function restoreCanvas(json) {
            if (!json || json.version !== '3.0') return;
            _histLock = true;
            canvas.clear();
            canvas.backgroundColor = 'transparent';
            layers = (json.layers && json.layers.length) ? json.layers.map((l) => ({
                ...l
            })) : [{
                id: 'layer1',
                name: 'Capa 1',
                visible: true
            }];
            activeLayerId = json.activeLayer && layers.find((l) => l.id === json.activeLayer) ? json.activeLayer :
                layers[0].id;
            if (json.titleBlock) titleBlock = Object.assign({
                title: '',
                subtitle: '',
                version: '1.0',
                date: '',
                includeInImages: false
            }, json.titleBlock);
            const nodeMap = new Map();
            for (const n of json.nodes || []) {
                const g = await createSwitchNode(n, n.left, n.top);
                // Restaura tamaño (escala), rotación y volteo del nodo SVG.
                if (g) {
                    g.set({
                        scaleX: n.scaleX || 1, scaleY: n.scaleY || 1,
                        angle: n.angle || 0, flipX: !!n.flipX, flipY: !!n.flipY,
                    });
                    g.setCoords();
                }
                nodeMap.set(n.id, g);
            }
            // Fase A: devices (Shapes). Va ANTES de los edges para que una conexión
            // pueda apuntar a un device por su id. Guardado: si el módulo no cargó,
            // se omite sin romper la restauración del resto.
            for (const d of json.devices || []) {
                const g = window.NE && window.NE.shapes && window.NE.shapes.createDevice
                    ? window.NE.shapes.createDevice(canvas, d) : null;
                if (g) nodeMap.set(d.id, g);
            }
            for (const e of json.edges || []) {
                const from = nodeMap.get(e.fromId),
                    to = nodeMap.get(e.toId);
                if (!from || !to) continue;
                const ln = drawEdge(from, to, e.preset, e.portFrom, e.portTo, e.routing, e.layer, e.bends, e.speed, e
                    .media, e.fromPort, e.toPort);
                if (ln) {
                    if (e.color) ln.edgeMeta.color = e.color;
                    if (e.width) ln.edgeMeta.width = e.width;   // F-DER4: grosor por enlace
                    if (e.curve) ln.edgeMeta.curve = e.curve;   // F-DER4: esquina (redondeado/curvo)
                    if (e.badgeFromT != null) ln.edgeMeta.badgeFromT = e.badgeFromT;
                    if (e.badgeToT != null) ln.edgeMeta.badgeToT = e.badgeToT;
                    applyEdgeStyle(ln);
                    refreshEdgeBadges(ln);
                    updateEdgeGeom(ln);
                }
            }
            for (const l of json.labels || []) {
                const t = new fabric.IText(l.text, {
                    left: l.left,
                    top: l.top,
                    fontSize: l.fontSize,
                    fill: l.fill
                });
                t.isFreeLabel = true;
                t.layer = l.layer || 'layer1';
                canvas.add(t);
            }
            for (const v of json.vlanTables || []) createVlanTable(v.left, v.top, v.data, v.title, v.layer, v.anchorId);
            for (const b of json.infoBoxes || []) createInfoBox(b.left, b.top, b.text, b.title, b.layer, b.anchorId);
            for (const en of json.entities || []) createEntity(en.left, en.top, en.data, en.layer);
            for (const lg of json.legends || []) createLegend(lg.left, lg.top, lg.title, lg.rows, lg.layer);
            for (const m of json.manualEdges || []) {
                const line = new fabric.Line([m.x1, m.y1, m.x2, m.y2], {
                    stroke: m.stroke,
                    strokeWidth: m.strokeWidth,
                    strokeDashArray: m.strokeDashArray
                });
                line.isManualEdge = true;
                line.layer = m.layer || 'layer1';
                canvas.add(line);
                canvas.sendToBack(line);
            }
            canvas.discardActiveObject();
            applyLayerVisibility();
            renderLayers();
            canvas.renderAll();
            updateStats();
            _pageObjs = [];
            if (_pagesOn) rebuildPageOverlay();
            refreshAnchorLines();
            refreshUsedPorts(); // mostrar solo los aros de puertos usados
            _histLock = false;
        }
        // Concurrencia optimista: versión que este editor conoce del servidor.
        let currentVersion = PROJECT_VERSION;
        let _saveConflict = false; // mientras haya conflicto sin resolver, se pausa el autosave.

        async function save(force = false) {
            // Si hay un conflicto pendiente, el autosave/guardado normal se pausa;
            // solo un guardado forzado (elección del usuario) sigue adelante.
            if (_saveConflict && !force) return;
            const status = document.getElementById('save-status');
            status.textContent = 'Guardando…';
            try {
                const r = await fetch(UPDATE_URL, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        canvas_json: JSON.stringify(buildSaveJson()),
                        base_version: currentVersion,
                        force: force ? 1 : 0
                    })
                });
                if (r.status === 419) {
                    status.textContent = 'Sesión expirada';
                    return;
                }
                if (r.status === 409) {
                    // Otra persona guardó desde que abrimos: no sobrescribimos en silencio.
                    const c = await r.json().catch(() => ({}));
                    if (typeof c.version === 'number') currentVersion = c.version;
                    _saveConflict = true;
                    status.textContent = 'Conflicto: otra persona guardó';
                    if (window.NE && NE.presence && NE.presence.conflict) {
                        NE.presence.conflict(c, {
                            onReload: () => location.reload(),
                            onForce: () => { _saveConflict = false; if (NE.presence.clearConflict) NE.presence.clearConflict(); save(true); }
                        });
                    }
                    return;
                }
                const d = await r.json();
                if (d && typeof d.version === 'number') currentVersion = d.version;
                if (_saveConflict) { _saveConflict = false; if (window.NE && NE.presence && NE.presence.clearConflict) NE.presence.clearConflict(); }
                status.textContent = d.ok ? 'Guardado ✓ ' + new Date().toLocaleTimeString() : 'Error';
            } catch {
                status.textContent = 'Error de red';
            }
        }

        // ── Historial ─────────────────────────────────────────────────────────
        let _history = [],
            _histIndex = -1,
            _histLock = false,
            _histTimer = null;

        function pushHistory() {
            if (_histLock) return;
            clearTimeout(_histTimer);
            _histTimer = setTimeout(() => {
                if (_histLock || _restoring) return; // no capturar a mitad de un deshacer/rehacer
                const snap = JSON.stringify(buildSaveJson());
                if (_history[_histIndex] === snap) return;
                _history = _history.slice(0, _histIndex + 1);
                _history.push(snap);
                _histIndex = _history.length - 1;
                updateHistoryButtons();
            }, 250);
        }
        let _restoring = false;
        async function undo() {
            if (_restoring || _histIndex <= 0) return;
            _restoring = true;
            clearTimeout(_histTimer); // cancela cualquier snapshot pendiente
            if (_portEditMode) exitPortEdit(false);
            _histIndex--;
            await restoreCanvas(JSON.parse(_history[_histIndex]));
            updateHistoryButtons();
            _restoring = false;
        }
        async function redo() {
            if (_restoring || _histIndex >= _history.length - 1) return;
            _restoring = true;
            clearTimeout(_histTimer);
            if (_portEditMode) exitPortEdit(false);
            _histIndex++;
            await restoreCanvas(JSON.parse(_history[_histIndex]));
            updateHistoryButtons();
            _restoring = false;
        }

        function updateHistoryButtons() {
            document.getElementById('btn-undo').disabled = _histIndex <= 0;
            document.getElementById('btn-redo').disabled = _histIndex >= _history.length - 1;
        }

        // ── Exportación ─────────────────────────────────────────────────────────
        function getContentBoundsViewport(pad = 40) {
            let minX = Infinity,
                minY = Infinity,
                maxX = -Infinity,
                maxY = -Infinity;
            canvas.getObjects().forEach((obj) => {
                if (obj.elementType === 'badge' || obj.isFrame || obj.isHandle || obj.isPage || obj.visible ===
                    false) return;
                const r = obj.getBoundingRect(true, true);
                minX = Math.min(minX, r.left);
                minY = Math.min(minY, r.top);
                maxX = Math.max(maxX, r.left + r.width);
                maxY = Math.max(maxY, r.top + r.height);
            });
            if (!isFinite(minX)) return {
                left: 0,
                top: 0,
                width: canvas.width,
                height: canvas.height
            };
            return {
                left: minX - pad,
                top: minY - pad,
                width: maxX - minX + pad * 2,
                height: maxY - minY + pad * 2
            };
        }

        function downloadUrl(url, name) {
            const a = document.createElement('a');
            a.href = url;
            a.download = name;
            a.click();
        }

        function withResetViewport(fn) {
            const vpt = canvas.viewportTransform.slice();
            canvas.discardActiveObject();
            clearEdgeHandles();
            const pv = _pageObjs.map((o) => o.visible);
            _pageObjs.forEach((o) => {
                o.visible = false;
            }); // los límites de hoja no salen en el export
            canvas.setViewportTransform([1, 0, 0, 1, 0, 0]);
            canvas.renderAll();
            try {
                fn();
            } finally {
                _pageObjs.forEach((o, i) => {
                    o.visible = pv[i];
                });
                canvas.setViewportTransform(vpt);
                canvas.renderAll();
            }
        }

        function exportPng() {
            let url;
            withResetViewport(() => {
                const b = getContentBoundsViewport(40);
                url = canvas.toDataURL({
                    format: 'png',
                    multiplier: 2,
                    ...b
                });
            });
            composeExportImage(url, 'png', PROJECT_NAME + '.png');
        }

        function exportJpeg() {
            let url;
            withResetViewport(() => {
                const b = getContentBoundsViewport(40);
                url = canvas.toDataURL({
                    format: 'png',
                    multiplier: 2,
                    ...b
                });
            });
            composeExportImage(url, 'jpeg', PROJECT_NAME + '.jpg');
        }

        function exportSvg() {
            canvas.discardActiveObject();
            canvas.renderAll();
            downloadUrl('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(canvas.toSVG()), PROJECT_NAME + '.svg');
        }

        // ── Cajetín ──────────────────────────────────────────────────────────────
        function openTitleBlock() {
            document.getElementById('tb-title').value = titleBlock.title || '';
            document.getElementById('tb-subtitle').value = titleBlock.subtitle || '';
            document.getElementById('tb-version').value = titleBlock.version || '';
            document.getElementById('tb-date').value = titleBlock.date || '';
            document.getElementById('tb-onimg').checked = !!titleBlock.includeInImages;
            showModal('titleblock-modal');
        }

        function applyTitleBlock() {
            titleBlock = {
                title: document.getElementById('tb-title').value.trim(),
                subtitle: document.getElementById('tb-subtitle').value.trim(),
                version: document.getElementById('tb-version').value.trim(),
                date: document.getElementById('tb-date').value.trim(),
                includeInImages: document.getElementById('tb-onimg').checked,
            };
            hideModal('titleblock-modal');
            pushHistory();
            if (_pagesOn) rebuildPageOverlay(); // refrescar la vista previa
        }
        // Dibujo del cajetín sobre un contexto 2D (para imágenes)
        function drawTitleBlockCanvas(ctx, x, y, w, h, hojaText) {
            ctx.save();
            const lw = Math.max(1, h * 0.02);
            ctx.strokeStyle = '#333333';
            ctx.lineWidth = lw;
            ctx.strokeRect(x + lw / 2, y + lw / 2, w - lw, h - lw);
            const logoW = LOGO_IMG ? h : 0; // celda de logo cuadrada
            const rightW = Math.min(w * 0.24, h * 4.4); // tabla derecha
            const cx0 = x + logoW,
                cx1 = x + w - rightW; // celda central (título/subtítulo)
            // Logo
            if (LOGO_IMG) {
                const pad = h * 0.10,
                    availW = logoW - 2 * pad,
                    availH = h - 2 * pad;
                const rr = Math.min(availW / LOGO_IMG.width, availH / LOGO_IMG.height);
                const dw = LOGO_IMG.width * rr,
                    dh = LOGO_IMG.height * rr;
                ctx.drawImage(LOGO_IMG, x + (logoW - dw) / 2, y + (h - dh) / 2, dw, dh);
                ctx.beginPath();
                ctx.moveTo(x + logoW, y);
                ctx.lineTo(x + logoW, y + h);
                ctx.stroke();
            }
            // Centro: título (arriba) + banda de subtítulo (abajo)
            const titleH = h * 0.58,
                subY = y + titleH,
                subH = h - titleH;
            ctx.fillStyle = '#EEF2F7';
            ctx.fillRect(cx0, subY, cx1 - cx0, subH);
            ctx.beginPath();
            ctx.moveTo(cx0, subY);
            ctx.lineTo(cx1, subY);
            ctx.stroke();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#111827';
            ctx.font = 'bold ' + Math.round(titleH * 0.5) + 'px system-ui';
            ctx.fillText(titleBlock.title || '', (cx0 + cx1) / 2, y + titleH / 2, cx1 - cx0 - h * 0.2);
            ctx.fillStyle = '#1E3A8A';
            ctx.font = 'bold ' + Math.round(subH * 0.44) + 'px system-ui';
            ctx.fillText(titleBlock.subtitle || CLIENT_LINE || '', (cx0 + cx1) / 2, subY + subH / 2, cx1 - cx0 - h * 0.2);
            // Tabla derecha: HOJA / VERSIÓN / FECHA
            ctx.beginPath();
            ctx.moveTo(cx1, y);
            ctx.lineTo(cx1, y + h);
            ctx.stroke();
            const rows = [
                ['HOJA', hojaText || ''],
                ['VERSIÓN', titleBlock.version || ''],
                ['FECHA', titleBlock.date || '']
            ];
            const rowH = h / 3,
                labelW = rightW * 0.42;
            ctx.textAlign = 'left';
            rows.forEach((rw, i) => {
                const ry = y + i * rowH;
                if (i > 0) {
                    ctx.beginPath();
                    ctx.moveTo(cx1, ry);
                    ctx.lineTo(x + w, ry);
                    ctx.stroke();
                }
                ctx.beginPath();
                ctx.moveTo(cx1 + labelW, ry);
                ctx.lineTo(cx1 + labelW, ry + rowH);
                ctx.stroke();
                ctx.fillStyle = '#374151';
                ctx.font = 'bold ' + Math.round(h * 0.13) + 'px system-ui';
                ctx.fillText(rw[0], cx1 + h * 0.08, ry + rowH / 2, labelW - h * 0.12);
                ctx.fillStyle = '#111827';
                ctx.font = Math.round(h * 0.13) + 'px system-ui';
                ctx.fillText(String(rw[1]), cx1 + labelW + h * 0.08, ry + rowH / 2, rightW - labelW - h * 0.16);
            });
            ctx.restore();
        }

        function hasTitleBlock() {
            return !!(titleBlock.title || titleBlock.subtitle || titleBlock.version || titleBlock.date);
        }
        async function composeExportImage(dataURL, format, name) {
            if (!dataURL) return;
            const withTB = titleBlock.includeInImages && hasTitleBlock();
            const img = await _loadImg(dataURL);
            const bandH = withTB ? Math.round(img.width * 0.055) : 0;
            const oc = document.createElement('canvas');
            oc.width = img.width;
            oc.height = img.height + bandH;
            const ctx = oc.getContext('2d');
            if (format === 'jpeg' || withTB) {
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, oc.width, oc.height);
            }
            ctx.drawImage(img, 0, bandH); // imagen debajo de la banda superior
            if (withTB) drawTitleBlockCanvas(ctx, 0, 0, oc.width, bandH, '1 de 1'); // cajetín arriba
            downloadUrl(oc.toDataURL(format === 'jpeg' ? 'image/jpeg' : 'image/png', 0.92), name);
        }
        // Dibujo del cajetín en el PDF (por hoja)
        function drawTitleBlockPdf(doc, W, H, margin, tbH, pageNo, total, layerLabel) {
            const x = margin,
                y = margin,
                w = W - 2 * margin,
                h = tbH; // cajetín en la parte superior
            doc.setDrawColor(60);
            doc.setLineWidth(0.8);
            doc.rect(x, y, w, h);
            const logoW = LOGO_DATA ? h : 0;
            const rightW = 150,
                cx0 = x + logoW,
                cx1 = x + w - rightW;
            // Logo
            if (LOGO_DATA) {
                try {
                    const pad = 5,
                        props = doc.getImageProperties(LOGO_DATA);
                    const availW = logoW - 2 * pad,
                        availH = h - 2 * pad;
                    const rr = Math.min(availW / props.width, availH / props.height);
                    const dw = props.width * rr,
                        dh = props.height * rr;
                    doc.addImage(LOGO_DATA, 'PNG', x + (logoW - dw) / 2, y + (h - dh) / 2, dw, dh);
                    doc.line(x + logoW, y, x + logoW, y + h);
                } catch (e) {}
            }
            // Centro: título + banda de subtítulo
            const titleH = h * 0.58,
                subY = y + titleH,
                subH = h - titleH;
            doc.setFillColor(238, 242, 247);
            doc.rect(cx0, subY, cx1 - cx0, subH, 'F');
            doc.setDrawColor(60);
            doc.line(cx0, subY, cx1, subY);
            doc.setTextColor(20);
            doc.setFont(undefined, 'bold');
            doc.setFontSize(14);
            doc.text(titleBlock.title || PROJECT_NAME, (cx0 + cx1) / 2, y + titleH / 2 + 4, {
                align: 'center',
                maxWidth: cx1 - cx0 - 10
            });
            doc.setTextColor(30, 58, 138);
            doc.setFont(undefined, 'bold');
            doc.setFontSize(9);
            const subParts = [titleBlock.subtitle || CLIENT_LINE || (CLIENT_NAME || ''), layerLabel ? ('Capa: ' + layerLabel) : ''].filter(
                Boolean);
            doc.text(subParts.join('   ·   '), (cx0 + cx1) / 2, subY + subH / 2 + 3, {
                align: 'center',
                maxWidth: cx1 - cx0 - 10
            });
            // Tabla derecha: HOJA / VERSIÓN / FECHA
            doc.setDrawColor(60);
            doc.line(cx1, y, cx1, y + h);
            const rows = [
                ['HOJA', pageNo + ' de ' + total],
                ['VERSIÓN', titleBlock.version || ''],
                ['FECHA', titleBlock.date || '']
            ];
            const rowH = h / 3,
                labelW = 58;
            doc.setFontSize(8);
            rows.forEach((rw, i) => {
                const ry = y + i * rowH;
                if (i > 0) doc.line(cx1, ry, x + w, ry);
                doc.line(cx1 + labelW, ry, cx1 + labelW, ry + rowH);
                doc.setFont(undefined, 'bold');
                doc.setTextColor(70);
                doc.text(rw[0], cx1 + 5, ry + rowH / 2 + 3);
                doc.setFont(undefined, 'normal');
                doc.setTextColor(20);
                doc.text(String(rw[1]), cx1 + labelW + 5, ry + rowH / 2 + 3);
            });
        }

        // ── Exportar PDF multipágina (una hoja Carta por página) ─────────────────
        function _loadImg(src) {
            return new Promise((res, rej) => {
                const i = new Image();
                i.onload = () => res(i);
                i.onerror = rej;
                i.src = src;
            });
        }
        // Objeto que "cuenta" como contenido para las hojas
        function isContentObj(o) {
            return !o.isPage && !o.isHandle && !o.isPortHandle && !o.isFrame;
        }

        function layerHasContent(id) {
            return canvas.getObjects().some((o) => isContentObj(o) && (o.layer || 'layer1') === id);
        }
        // Muestra solo la capa 'id' (o todas las visibles si id === null) para la captura
        function setExportLayerVisible(id) {
            canvas.getObjects().forEach((o) => {
                if (o.isPage || o.isFrame) return;
                o.visible = id === null ? layerVisible(o.layer || 'layer1') : ((o.layer || 'layer1') === id);
            });
        }
        // ¿La capa 'id' tiene algún elemento dentro de los límites de esta hoja?
        function layerHasContentInPage(id, b) {
            return canvas.getObjects().some((o) => {
                if (o.isPage || o.isHandle || o.isPortHandle || o.isFrame || o.elementType === 'badge')
                    return false;
                if ((o.layer || 'layer1') !== id) return false;
                const r = o.getBoundingRect(true, true);
                return r.left < b.left + b.width && r.left + r.width > b.left && r.top < b.top + b.height && r.top +
                    r.height > b.top;
            });
        }
        async function exportPdfPages() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert('No se pudo cargar jsPDF.');
                return;
            }
            const {
                jsPDF
            } = window.jspdf;
            const status = document.getElementById('save-status');
            status.textContent = 'Generando PDF…';

            const doc = new jsPDF({
                orientation: 'landscape',
                unit: 'pt',
                format: 'letter'
            });
            const W = doc.internal.pageSize.getWidth(),
                H = doc.internal.pageSize.getHeight();
            const margin = 20,
                tbH = 62,
                ar = PAGE_W / PAGE_H;

            // Capas a exportar: con contenido y visibles (en su orden). Si ninguna visible con
            // contenido, se usan todas con contenido. Si no hay capas, se exporta "todo".
            let expLayers = layers.filter((L) => L.visible && layerHasContent(L.id));
            if (!expLayers.length) expLayers = layers.filter((L) => layerHasContent(L.id));
            const multi = expLayers.length > 1;
            if (!expLayers.length) expLayers = [{
                id: null,
                name: ''
            }];

            // Preparar captura: sin selección/handles, hojas ocultas, viewport neutro
            const vpt = canvas.viewportTransform.slice();
            canvas.discardActiveObject();
            clearEdgeHandles();
            clearPortHandles();
            const pv = _pageObjs.map((o) => o.visible);
            _pageObjs.forEach((o) => {
                o.visible = false;
            });
            canvas.setViewportTransform([1, 0, 0, 1, 0, 0]);

            // Armar la lista de hojas (capa + límites), saltando hojas en blanco por capa
            const jobs = [];
            for (const L of expLayers) {
                setExportLayerVisible(L.id);
                const {
                    cols,
                    rows
                } = pageGridDims();
                for (let r = 0; r < rows; r++)
                    for (let c = 0; c < cols; c++) {
                        const bounds = {
                            left: c * PAGE_W,
                            top: r * PAGE_H,
                            width: PAGE_W,
                            height: PAGE_H
                        };
                        if (L.id && !layerHasContentInPage(L.id, bounds)) continue; // hoja vacía de esta capa
                        jobs.push({
                            layer: L,
                            bounds
                        });
                    }
            }
            const total = jobs.length || 1;

            try {
                let n = 1,
                    prev = '__';
                for (const job of jobs) {
                    if (job.layer.id !== prev) {
                        setExportLayerVisible(job.layer.id);
                        prev = job.layer.id;
                        canvas.renderAll();
                    }
                    const png = canvas.toDataURL({
                        format: 'png',
                        multiplier: 2,
                        ...job.bounds
                    });
                    const img = await _loadImg(png);
                    const oc = document.createElement('canvas');
                    oc.width = img.width;
                    oc.height = img.height;
                    const ctx = oc.getContext('2d');
                    ctx.fillStyle = '#fff';
                    ctx.fillRect(0, 0, oc.width, oc.height);
                    ctx.drawImage(img, 0, 0);
                    const jpg = oc.toDataURL('image/jpeg', 0.92);

                    if (n > 1) doc.addPage();
                    const availW = W - 2 * margin,
                        availH = H - 2 * margin - tbH - 8;
                    let iw = availW,
                        ih = iw / ar;
                    if (ih > availH) {
                        ih = availH;
                        iw = ih * ar;
                    }
                    const ix = (W - iw) / 2,
                        iy = margin + tbH + 8;
                    doc.addImage(jpg, 'JPEG', ix, iy, iw, ih);
                    doc.setDrawColor(200);
                    doc.setLineWidth(0.5);
                    doc.rect(ix, iy, iw, ih);
                    drawTitleBlockPdf(doc, W, H, margin, tbH, n, total, multi ? job.layer.name : '');
                    n++;
                }
                doc.save(PROJECT_NAME + '.pdf');
                status.textContent = 'PDF generado ✓';
            } catch (e) {
                status.textContent = 'Error al generar PDF';
            } finally {
                _pageObjs.forEach((o, i) => {
                    o.visible = pv[i];
                });
                applyLayerVisibility(); // restaura visibilidad según capas
                canvas.setViewportTransform(vpt);
                canvas.renderAll();
            }
        }

        // ── Región ────────────────────────────────────────────────────────────
        let _frameRect = null,
            _frameActive = false,
            _frameStart = null,
            _frameBounds = null;

        function startFrameMode() {
            if (_frameActive) return;
            _frameActive = true;
            canvas.selection = false;
            canvas.defaultCursor = 'crosshair';
            document.getElementById('frame-banner').style.display = 'flex';
            document.getElementById('frame-export-menu').style.display = 'none';
            canvas.on('mouse:down', _frameDown);
            canvas.on('mouse:move', _frameMove);
            canvas.on('mouse:up', _frameUp);
        }

        function _frameDown(opt) {
            const p = canvas.getPointer(opt.e);
            _frameStart = {
                x: p.x,
                y: p.y
            };
            _frameRect = new fabric.Rect({
                left: p.x,
                top: p.y,
                width: 0,
                height: 0,
                stroke: '#6366F1',
                strokeDashArray: [6, 3],
                fill: 'rgba(99,102,241,.08)',
                selectable: false,
                evented: false
            });
            _frameRect.isFrame = true;
            canvas.add(_frameRect);
        }

        function _frameMove(opt) {
            if (!_frameRect || !_frameStart) return;
            const p = canvas.getPointer(opt.e);
            _frameRect.set({
                width: Math.abs(p.x - _frameStart.x),
                height: Math.abs(p.y - _frameStart.y),
                left: Math.min(p.x, _frameStart.x),
                top: Math.min(p.y, _frameStart.y)
            });
            canvas.renderAll();
        }

        function _frameUp() {
            if (_frameRect && _frameRect.width > 4 && _frameRect.height > 4) {
                _frameBounds = {
                    left: _frameRect.left,
                    top: _frameRect.top,
                    width: _frameRect.width,
                    height: _frameRect.height
                };
                canvas.off('mouse:down', _frameDown);
                canvas.off('mouse:move', _frameMove);
                canvas.off('mouse:up', _frameUp);
                document.getElementById('frame-banner').style.display = 'none';
                document.getElementById('frame-export-menu').style.display = 'flex'; // ahora elige formato
            } else {
                cancelFrame();
            }
        }

        function exportRegion(fmt) {
            if (!_frameBounds) {
                cancelFrame();
                return;
            }
            const b = _frameBounds;
            if (_frameRect) {
                canvas.remove(_frameRect);
                _frameRect = null;
            }
            if (fmt === 'jpeg') {
                withResetViewport(() => {
                    const pngUrl = canvas.toDataURL({
                        format: 'png',
                        multiplier: 2,
                        ...b
                    });
                    const img = new Image();
                    img.onload = () => {
                        const oc = document.createElement('canvas');
                        oc.width = img.width;
                        oc.height = img.height;
                        const ctx = oc.getContext('2d');
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, oc.width, oc.height);
                        ctx.drawImage(img, 0, 0);
                        downloadUrl(oc.toDataURL('image/jpeg', 0.92), PROJECT_NAME + '-region.jpg');
                    };
                    img.src = pngUrl;
                });
            } else {
                withResetViewport(() => downloadUrl(canvas.toDataURL({
                    format: 'png',
                    multiplier: 2,
                    ...b
                }), PROJECT_NAME + '-region.png'));
            }
            cancelFrame();
        }

        function cancelFrame() {
            if (_frameRect) {
                canvas.remove(_frameRect);
                _frameRect = null;
            }
            _frameStart = null;
            _frameActive = false;
            _frameBounds = null;
            canvas.off('mouse:down', _frameDown);
            canvas.off('mouse:move', _frameMove);
            canvas.off('mouse:up', _frameUp);
            document.getElementById('frame-banner').style.display = 'none';
            document.getElementById('frame-export-menu').style.display = 'none';
            canvas.selection = currentTool === 'select';
            canvas.defaultCursor = 'default';
            canvas.renderAll();
        }

        // ── Layout / Ajustar ──────────────────────────────────────────────────
        function autoLayout() {
            const nodes = canvas.getObjects().filter((o) => (o.nodeType === 'switch' || o.elementType === 'entity') && o.visible !== false);
            if (!nodes.length) return;
            const cols = Math.ceil(Math.sqrt(nodes.length)),
                gapX = 200,
                gapY = 170,
                startX = 120,
                startY = 120;
            nodes.forEach((n, i) => {
                n.set({
                    left: startX + (i % cols) * gapX,
                    top: startY + Math.floor(i / cols) * gapY
                });
                n.setCoords();
            });
            // Limpiar quiebres: al reacomodar, las rutas manuales viejas ya no aplican,
            // así las líneas se redibujan limpias entre las nuevas posiciones.
            canvas.getObjects().forEach((o) => { if (o.isEdge) o.edgeMeta.bends = []; });
            refreshAllEdges();
            refreshAnchorLines();
            canvas.renderAll();
            pushHistory();
        }

        // ── Ordenar en árbol jerárquico (topología) ──────────────────────────
        function elLabel(o) { return (o.nodeType === 'switch' ? (o.nodeData.label || '') : (o.entityData && o.entityData.name || '')); }
        function elIconKey(o) { return (o.nodeType === 'switch' ? (o.nodeData.iconKey || '') : ''); }
        function pickTreeRoot(nodes, adj) {
            // Prioriza el equipo "más arriba" de la red (internet/ISP/firewall/router/core)
            const kw = [['internet', 100], ['isp', 96], ['wan', 92], ['nube', 90], ['cloud', 90], ['firewall', 78], ['router', 72], ['core', 68], ['gateway', 64], ['modem', 60]];
            let best = nodes[0], bestScore = -Infinity;
            nodes.forEach((n) => {
                const key = (elIconKey(n) + ' ' + elLabel(n)).toLowerCase();
                let s = 0; kw.forEach(([k, v]) => { if (key.includes(k)) s = Math.max(s, v); });
                s += (adj.get(n.connId) ? adj.get(n.connId).length : 0) * 0.1; // desempate por conexiones
                if (s > bestScore) { bestScore = s; best = n; }
            });
            return best;
        }
        function applyTreeLayout(dir) {
            hideModal('topo-modal');
            const nodes = canvas.getObjects().filter((o) => (o.nodeType === 'switch' || o.elementType === 'entity') && o.visible !== false);
            if (!nodes.length) return;
            const byId = new Map(); nodes.forEach((n) => byId.set(n.connId, n));
            const adj = new Map(); nodes.forEach((n) => adj.set(n.connId, []));
            canvas.getObjects().forEach((e) => {
                if (!e.isEdge) return;
                const a = e.edgeMeta.fromId, b = e.edgeMeta.toId;
                if (adj.has(a) && adj.has(b)) { adj.get(a).push(b); adj.get(b).push(a); }
            });
            // Árbol de expansión por BFS desde la raíz (y raíces extra para desconectados)
            const children = new Map(); nodes.forEach((n) => children.set(n.connId, []));
            const visited = new Set();
            const roots = [];
            const seed = pickTreeRoot(nodes, adj);
            const order = [seed.connId, ...nodes.map((n) => n.connId)];
            order.forEach((rid) => {
                if (visited.has(rid)) return;
                roots.push(rid); visited.add(rid);
                const q = [rid];
                while (q.length) {
                    const u = q.shift();
                    adj.get(u).forEach((v) => { if (!visited.has(v)) { visited.add(v); children.get(u).push(v); q.push(v); } });
                }
            });
            // Posición: hojas en carriles consecutivos; padres centrados sobre sus hijos
            const pos = new Map(); let lane = 0;
            const place = (id, depth) => {
                const ch = children.get(id);
                if (!ch.length) { const c = lane++; pos.set(id, { depth, cross: c }); return c; }
                const cs = ch.map((c) => place(c, depth + 1));
                const cross = (cs[0] + cs[cs.length - 1]) / 2;
                pos.set(id, { depth, cross }); return cross;
            };
            roots.forEach((r) => { place(r, 0); lane += 0.6; }); // pequeña separación entre árboles
            // A coordenadas
            const gapMain = 190, gapCross = 210, startX = 140, startY = 120;
            pos.forEach((p, id) => {
                const n = byId.get(id); if (!n) return;
                if (dir === 'V') n.set({ left: startX + p.cross * gapCross, top: startY + p.depth * gapMain });
                else n.set({ left: startX + p.depth * gapMain, top: startY + p.cross * gapCross });
                n.setCoords();
            });
            // Líneas limpias entre las nuevas posiciones
            canvas.getObjects().forEach((o) => { if (o.isEdge) o.edgeMeta.bends = []; });
            refreshAllEdges(); refreshAnchorLines(); fitToContent(); canvas.renderAll(); pushHistory();
        }

        function fitToContent() {
            const objs = canvas.getObjects().filter((o) => o.elementType !== 'badge' && !o.isFrame && !o.isPage && !o
                .isHandle && o.visible !== false);
            if (!objs.length) return;
            const b = getContentBoundsViewport(60);
            const zoom = Math.min(canvas.width / b.width, canvas.height / b.height, 2);
            canvas.setViewportTransform([zoom, 0, 0, zoom, (canvas.width - b.width * zoom) / 2 - b.left * zoom, (canvas
                .height - b.height * zoom) / 2 - b.top * zoom]);
            canvas.renderAll();
        }

        // ── Minimapa (vista general + navegación) ────────────────────────────────
        const MM_W = 200, MM_H = 150;
        let _mmScale = 1, _mmBounds = null, _mmCollapsed = false, _mmPending = false, _mmDrag = false;
        function mmContentBounds() {
            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity, any = false;
            canvas.getObjects().forEach((o) => {
                if (o.isPage || o.isHandle || o.isPortHandle || o.isFrame || o.elementType === 'badge' || o.isAnchorLine) return;
                const r = o.getBoundingRect(true, true);
                minX = Math.min(minX, r.left); minY = Math.min(minY, r.top);
                maxX = Math.max(maxX, r.left + r.width); maxY = Math.max(maxY, r.top + r.height); any = true;
            });
            if (!any) return { x: 0, y: 0, w: 1200, h: 850 };
            const pad = 100; return { x: minX - pad, y: minY - pad, w: (maxX - minX) + 2 * pad, h: (maxY - minY) + 2 * pad };
        }
        function drawMinimap() {
            const cv = document.getElementById('minimap'); if (!cv || _mmCollapsed) return;
            const ctx = cv.getContext('2d'); ctx.clearRect(0, 0, MM_W, MM_H);
            const b = mmContentBounds(); _mmBounds = b;
            const scale = Math.min(MM_W / b.w, MM_H / b.h); _mmScale = scale;
            const offX = (MM_W - b.w * scale) / 2, offY = (MM_H - b.h * scale) / 2;
            const toMM = (x, y) => ({ x: offX + (x - b.x) * scale, y: offY + (y - b.y) * scale });
            // enlaces
            ctx.strokeStyle = '#94a3b8'; ctx.lineWidth = 1;
            canvas.getObjects().forEach((o) => {
                if (!o.isEdge) return;
                const from = findNodeById(o.edgeMeta.fromId), to = findNodeById(o.edgeMeta.toId); if (!from || !to) return;
                const a = nodeBox(from), c = nodeBox(to), pa = toMM(a.cx, a.cy), pc = toMM(c.cx, c.cy);
                ctx.beginPath(); ctx.moveTo(pa.x, pa.y); ctx.lineTo(pc.x, pc.y); ctx.stroke();
            });
            // equipos / entidades / shapes / anotaciones (tabla VLAN, info, leyenda)
            const MM_COLORS = {
                switch: '#2563eb', entity: '#b91c1c', device: '#0ea5e9',
                vlanTable: '#7c3aed', infoBox: '#f59e0b', legend: '#64748b',
            };
            const mmColor = (o) => o.nodeType === 'switch' ? MM_COLORS.switch : (MM_COLORS[o.elementType] || null);
            canvas.getObjects().forEach((o) => {
                if (o.isEdge || o.isPage || o.isHandle || o.isPortHandle || o.isFrame || o.isAnchorLine || o.elementType === 'badge') return;
                if (o.visible === false) return;
                const col = mmColor(o); if (!col) return;
                const r = o.getBoundingRect(true, true), p = toMM(r.left, r.top);
                ctx.fillStyle = col;
                ctx.fillRect(p.x, p.y, Math.max(3, r.width * scale), Math.max(3, r.height * scale));
            });
            // rectángulo de la vista actual
            const vpt = canvas.viewportTransform, zoom = vpt[0] || 1;
            const vx = -vpt[4] / zoom, vy = -vpt[5] / zoom, vw = canvas.width / zoom, vh = canvas.height / zoom;
            const p0 = toMM(vx, vy);
            ctx.strokeStyle = '#4f46e5'; ctx.lineWidth = 1.5;
            ctx.strokeRect(p0.x, p0.y, vw * scale, vh * scale);
        }
        function scheduleMinimap() { if (_mmPending) return; _mmPending = true; requestAnimationFrame(() => { _mmPending = false; drawMinimap(); }); }
        function minimapPanTo(e) {
            if (!_mmBounds) return;
            const cv = document.getElementById('minimap'), rect = cv.getBoundingClientRect();
            const mx = e.clientX - rect.left, my = e.clientY - rect.top, b = _mmBounds, scale = _mmScale;
            const offX = (MM_W - b.w * scale) / 2, offY = (MM_H - b.h * scale) / 2;
            const wx = b.x + (mx - offX) / scale, wy = b.y + (my - offY) / scale; // punto del mundo
            const zoom = canvas.getZoom(), vpt = canvas.viewportTransform.slice();
            vpt[4] = canvas.width / 2 - wx * zoom; vpt[5] = canvas.height / 2 - wy * zoom;
            canvas.setViewportTransform(vpt); canvas.requestRenderAll();
        }
        function toggleMinimap() {
            _mmCollapsed = !_mmCollapsed;
            document.getElementById('minimap').style.display = _mmCollapsed ? 'none' : 'block';
            document.querySelector('#mm-toggle i').className = _mmCollapsed ? 'ri-add-line' : 'ri-subtract-line';
            if (!_mmCollapsed) drawMinimap();
        }
        (function wireMinimap() {
            const cv = document.getElementById('minimap'); if (!cv) return;
            cv.addEventListener('mousedown', (e) => { _mmDrag = true; minimapPanTo(e); });
            window.addEventListener('mousemove', (e) => { if (_mmDrag) minimapPanTo(e); });
            window.addEventListener('mouseup', () => { _mmDrag = false; });
            canvas.on('after:render', scheduleMinimap);
        })();

        // ── Paneles / menú ────────────────────────────────────────────────────
        function toggleGrid(on) {
            document.getElementById('canvas-wrap').classList.toggle('grid-on', on);
            const c = document.getElementById('grid-check');
            if (c) c.checked = on;
            try {
                localStorage.setItem('editor-grid', on ? '1' : '0');
            } catch (e) {}
        }

        // ── Overlay de hojas (tamaño Carta horizontal, 11x8.5" @ 100 u/pulg) ─────
        const PAGE_W = 1100,
            PAGE_H = 850;
        let _pagesOn = false,
            _pageObjs = [],
            _pageLock = false,
            _pageTimer = null;

        function pageGridDims() {
            let maxX = PAGE_W,
                maxY = PAGE_H;
            canvas.getObjects().forEach((o) => {
                if (o.isPage || o.isHandle || o.elementType === 'badge' || o.isFrame || o.visible === false) return;
                const r = o.getBoundingRect(true, true);
                maxX = Math.max(maxX, r.left + r.width);
                maxY = Math.max(maxY, r.top + r.height);
            });
            return {
                cols: Math.max(1, Math.ceil(maxX / PAGE_W)),
                rows: Math.max(1, Math.ceil(maxY / PAGE_H))
            };
        }

        function clearPageOverlay() {
            _pageLock = true;
            _pageObjs.forEach((o) => canvas.remove(o));
            _pageObjs = [];
            _pageLock = false;
        }

        function rebuildPageOverlay() {
            _pageLock = true;
            _pageObjs.forEach((o) => canvas.remove(o));
            _pageObjs = [];
            if (_pagesOn) {
                const {
                    cols,
                    rows
                } = pageGridDims();
                let n = 1;
                for (let r = 0; r < rows; r++)
                    for (let c = 0; c < cols; c++) {
                        const x = c * PAGE_W,
                            y = r * PAGE_H;
                        const rect = new fabric.Rect({
                            left: x,
                            top: y,
                            width: PAGE_W,
                            height: PAGE_H,
                            fill: '',
                            stroke: '#6366F1',
                            strokeDashArray: [10, 6],
                            strokeWidth: 1.5,
                            selectable: false,
                            evented: false
                        });
                        rect.isPage = true;
                        const lbl = new fabric.Text('Hoja ' + n, {
                            left: x + 8,
                            top: y + 6,
                            fontSize: 13,
                            fontWeight: 'bold',
                            fill: '#6366F1',
                            selectable: false,
                            evented: false
                        });
                        lbl.isPage = true;
                        canvas.add(rect);
                        canvas.add(lbl);
                        canvas.sendToBack(lbl);
                        canvas.sendToBack(rect);
                        _pageObjs.push(rect, lbl);
                        n++;
                    }
                buildCajetinPreview(cols * rows);
            }
            _pageLock = false;
            canvas.requestRenderAll();
        }
        // Vista previa del cajetín encima de la Hoja 1 (no se exporta; es guía)
        function buildCajetinPreview(total) {
            if (!hasTitleBlock || !hasTitleBlock()) return;
            const bw = PAGE_W,
                bh = Math.round(PAGE_W * 0.085),
                scale = 2;
            const cap = new fabric.Text('Encabezado — se imprime en cada hoja', {
                left: 0,
                top: -bh - 34,
                fontSize: 12,
                fontWeight: 'bold',
                fill: '#6366F1',
                selectable: false,
                evented: false
            });
            cap.isPage = true;
            canvas.add(cap);
            canvas.sendToBack(cap);
            _pageObjs.push(cap);
            const off = document.createElement('canvas');
            off.width = bw * scale;
            off.height = bh * scale;
            const ctx = off.getContext('2d');
            ctx.scale(scale, scale);
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, bw, bh);
            drawTitleBlockCanvas(ctx, 0, 0, bw, bh, '1 de ' + total);
            fabric.Image.fromURL(off.toDataURL('image/png'), (img) => {
                img.set({
                    left: 0,
                    top: -bh - 16,
                    selectable: false,
                    evented: false,
                    scaleX: 1 / scale,
                    scaleY: 1 / scale
                });
                img.isPage = true;
                canvas.add(img);
                canvas.sendToBack(img);
                _pageObjs.push(img);
                canvas.requestRenderAll();
            });
        }

        function schedulePageRebuild() {
            if (!_pagesOn || _pageLock) return;
            clearTimeout(_pageTimer);
            _pageTimer = setTimeout(rebuildPageOverlay, 200);
        }

        function togglePages(on) {
            _pagesOn = on;
            const c = document.getElementById('pages-check');
            if (c) c.checked = on;
            try {
                localStorage.setItem('editor-pages', on ? '1' : '0');
            } catch (e) {}
            if (on) rebuildPageOverlay();
            else clearPageOverlay();
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('hidden-panel');
            setTimeout(resizeCanvas, 220);
        }

        function toggleProps() {
            document.getElementById('props-panel').classList.toggle('hidden-panel');
            setTimeout(resizeCanvas, 220);
        }

        function closeMenus() {
            const m = document.getElementById('export-menu');
            if (m) m.style.display = 'none';
        }
        document.addEventListener('click', closeMenus);

        // ── Paleta: acordeón + favoritas (estrella, ancladas, recordadas) ──────────
        let _favs = new Set(),
            _open = new Set();

        function catRank(cat) {
            if (cat.dataset.pinned === '1') return 0;
            return _favs.has(cat.dataset.slug) ? 1 : 2;
        }

        function reorderCats() {
            const c = document.getElementById('cats');
            [...c.querySelectorAll(':scope > .cat')].sort((a, b) => catRank(a) - catRank(b)).forEach((el) => c.appendChild(
                el));
        }

        function renderPaletteState() {
            reorderCats();
            document.querySelectorAll('#cats > .cat').forEach((cat) => {
                const s = cat.dataset.slug;
                cat.classList.toggle('collapsed', !_open.has(s));
                const star = cat.querySelector('.cat-star');
                if (star && cat.dataset.pinned !== '1') {
                    star.classList.toggle('on', _favs.has(s));
                    star.querySelector('i').className = _favs.has(s) ? 'ri-star-fill' : 'ri-star-line';
                }
            });
        }

        function saveFavs() {
            try {
                localStorage.setItem('palette-fav', JSON.stringify([..._favs]));
            } catch (e) {}
        }

        function saveOpen() {
            try {
                localStorage.setItem('palette-open', JSON.stringify([..._open]));
            } catch (e) {}
        }

        function toggleCat(header) {
            const cat = header.closest('.cat');
            const s = cat.dataset.slug;
            if (_open.has(s)) _open.delete(s);
            else _open.add(s);
            cat.classList.toggle('collapsed', !_open.has(s));
            saveOpen();
        }

        function toggleFav(slug) {
            if (_favs.has(slug)) _favs.delete(slug);
            else {
                _favs.add(slug);
                _open.add(slug);
            }
            saveFavs();
            saveOpen();
            renderPaletteState();
        }

        function expandAllCats(on) {
            document.querySelectorAll('#cats > .cat').forEach((cat) => {
                if (on) _open.add(cat.dataset.slug);
                else _open.delete(cat.dataset.slug);
            });
            saveOpen();
            renderPaletteState();
        }

        function initPalette() {
            let favs = null;
            try {
                favs = JSON.parse(localStorage.getItem('palette-fav') || 'null');
            } catch (e) {}
            if (!Array.isArray(favs)) favs = [...document.querySelectorAll('#cats > .cat[data-fav="1"]')].map((c) => c
                .dataset.slug);
            _favs = new Set(favs);
            let open = null;
            try {
                open = JSON.parse(localStorage.getItem('palette-open') || 'null');
            } catch (e) {}
            if (!Array.isArray(open)) open = [...favs, 'anotaciones', 'shapes'];
            _open = new Set(open);
            renderPaletteState();
        }

        function filterIcons(q) {
            q = (q || '').trim().toLowerCase();
            document.querySelectorAll('#cats > .cat').forEach((cat) => {
                let visible = 0;
                cat.querySelectorAll('.icon-btn').forEach((btn) => {
                    const m = !q || (btn.dataset.label || '').includes(q);
                    btn.style.display = m ? '' : 'none';
                    if (m) visible++;
                });
                cat.style.display = visible ? '' : 'none';
                if (q) cat.classList.remove('collapsed'); // al buscar, expandir
                else cat.classList.toggle('collapsed', !_open.has(cat.dataset.slug)); // restaurar estado
            });
        }

        function showModal(id) {
            document.getElementById(id).style.display = 'flex';
        }

        function hideModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        // ── Eventos ───────────────────────────────────────────────────────────
        canvas.on('mouse:dblclick', (e) => {
            if (!e.target) return;
            // F-PORTS2 (#8): en modo edición de puntos, el doble clic los gestiona:
            // sobre una X = quitar ese punto; sobre el elemento = agregar uno nuevo ahí.
            if (_portEditMode && _portEditTarget) {
                const tgt = _portEditTarget;
                if (e.target.isPortHandle && e.target.portTarget === tgt) { removeConnPoint(tgt, e.target.portIdx); return; }
                if (e.target === tgt && (tgt.nodeType === 'switch' || tgt.elementType === 'entity' || tgt.elementType === 'device')) { addConnPointAt(tgt, canvas.getPointer(e.e)); return; }
                return; // en edición no abrimos otros editores con doble clic
            }
            if (e.target.isHandle && e.target.handleType === 'vertex') {
                removeBend(e.target.edge, e.target.handleIdx);
                return;
            }
            if (e.target.nodeType === 'switch') openNodeEditor(e.target);
            else if (e.target.elementType === 'device') openDeviceEditor(e.target); // Fase C: renombrar Shape
            else if (e.target.isEdge) insertBendAtPointer(e.target, canvas.getPointer(e
                .e)); // doble clic en la línea agrega un punto
            else if (e.target.elementType === 'vlanTable') openVlanEditor(e.target);
            else if (e.target.elementType === 'infoBox') openInfoEditor(e.target);
            else if (e.target.elementType === 'entity') openEntityEditor(e.target);
            else if (e.target.elementType === 'legend') openLegendEditor(e.target);
        });
        canvas.on('object:added', (e) => {
            if (window.__neDeviceRebuild) return; // Fase B: swap interno del resize (un solo pushHistory al final)
            if (e.target && (e.target.isHandle || e.target.isPortHandle || e.target.isPage || e.target
                    .isAnchorLine)) return;
            updateStats();
            pushHistory();
            schedulePageRebuild();
        });
        canvas.on('object:removed', (e) => {
            if (window.__neDeviceRebuild) return; // Fase B: swap interno del resize
            if (e.target && (e.target.isHandle || e.target.isPortHandle || e.target.isPage || e.target
                    .isAnchorLine)) return;
            updateStats();
            pushHistory();
            schedulePageRebuild();
        });
        // Fase B: al soltar tras escalar un device, recomponerlo nítido al nuevo
        // tamaño (en vez de dejar el grupo estirado) y persistir w,h. Rebuild vía
        // el módulo; si no está, se hornea la escala como respaldo.
        function resizeDeviceFromScale(group) {
            const sx = group.scaleX || 1,
                sy = group.scaleY || 1;
            const baseW = group.deviceW || 300,
                baseH = group.deviceH || 74;
            // Shapes por imagen: proporción bloqueada (usa la escala dominante) para no deformar.
            const _dd = group.deviceData || {};
            const _tpl = (window.NE && window.NE.shapes && window.NE.shapes.getTemplate) ? window.NE.shapes.getTemplate(_dd.template) : null;
            let w, h;
            if (_tpl && _tpl.render === 'image') {
                const s = Math.abs(sx - 1) >= Math.abs(sy - 1) ? sx : sy;
                w = Math.max(60, Math.round(baseW * s));
                h = Math.max(30, Math.round(baseH * s));
            } else {
                w = Math.max(140, Math.round(baseW * sx));
                h = Math.max(48, Math.round(baseH * sy));
            }
            if (window.NE && window.NE.shapes && window.NE.shapes.resizeDevice) {
                window.__neDeviceRebuild = true;
                const ng = window.NE.shapes.resizeDevice(canvas, group, w, h);
                window.__neDeviceRebuild = false;
                if (ng) {
                    canvas.setActiveObject(ng);
                    if (typeof refreshAllEdges === 'function') refreshAllEdges(); // enlaces a devices (Fase D)
                    updateUsedPortDots(ng); // re-mostrar aros de puertos usados tras recrear
                    updateProps({ selected: [ng] });
                }
            } else { // respaldo sin módulo: hornear la escala para no dejar scaleX≠1
                group.set({ scaleX: 1, scaleY: 1, deviceW: w, deviceH: h });
                group.setCoords();
            }
            canvas.requestRenderAll();
            updateStats();
            pushHistory();
        }
        canvas.on('object:modified', (e) => {
            if (e.target && (e.target.isHandle || e.target.isPortHandle || e.target.isPage || e.target
                    .isAnchorLine)) return;
            // Fase B: redimensionado de un device (sólo si de verdad cambió la escala)
            if (e.target && e.target.elementType === 'device' &&
                (Math.abs((e.target.scaleX || 1) - 1) > 1e-3 || Math.abs((e.target.scaleY || 1) - 1) > 1e-3)) {
                resizeDeviceFromScale(e.target);
                return; // ya hizo su propio pushHistory
            }
            // Multi-selección: NO recalcular aquí (los enlaces aún están en la selección y
            // se les aplicaría el transform encima = doble). Fabric hornea el traslado al
            // deseleccionar; los quiebres ya se movieron en shiftSelectionBends.
            if (e.target && e.target.type === 'activeSelection') {
                e.target._lastLeft = undefined;
            }
            pushHistory();
            schedulePageRebuild();
        });

        function onSelect(e) {
            const t = (e.selected && e.selected[0]) || canvas.getActiveObject();
            if (t && (t.isHandle || t.isPortHandle || t.elementType === 'badge'))
                return; // handles/badges no alteran el panel
            if (_portEditMode && t !== _portEditTarget) exitPortEdit(false); // cambiar de elemento sale del modo
            updateProps(e);
            if (!t) return;
            if (t.isEdge) {
                showEdgeHandles(t);
                clearPortHandles();
            } else clearEdgeHandles();
        }
        canvas.on('selection:created', onSelect);
        canvas.on('selection:updated', onSelect);
        canvas.on('selection:cleared', () => {
            if (_portEditMode) exitPortEdit(false);
            clearEdgeHandles();
            clearPortHandles();
            document.getElementById('props-body').innerHTML = 'Selecciona un objeto para ver sus propiedades.';
        });

        function updateStats() {
            // Los contadores viven ahora en la barra de estado (statusbar.js). Se mantienen
            // estos por compatibilidad si existieran; si no, no pasa nada (null-safe).
            const objs = canvas.getObjects();
            const n = document.getElementById('stat-nodes');
            const e = document.getElementById('stat-edges');
            if (n) n.textContent = objs.filter((o) => o.nodeType === 'switch').length;
            if (e) e.textContent = objs.filter((o) => o.isEdge).length;
            if (window.NE && window.NE.statusbar && window.NE.statusbar.counts) window.NE.statusbar.counts();
        }
        // ── Inspector editable del elemento (panel Propiedades) ──────────────────
        function inspAttr(s) {
            return String(s == null ? '' : s).replace(/[&<>"]/g, (c) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;'
            } [c]));
        }

        function inspectorNodeHtml(o) {
            const d = o.nodeData || {};
            const props = '<div class="insp">' +
                '<label class="insp-lbl">Nombre</label>' +
                `<input class="insp-inp" id="insp-name" value="${inspAttr(d.label)}" onkeydown="if(event.key===&quot;Enter&quot;)applyNodeAll()">` +
                '<label class="insp-lbl">Tipo</label>' +
                `<div style="font-size:12px;color:var(--text);padding:2px 0 2px">${inspAttr(typeLabel(o))}</div>` +
                '<label class="insp-lbl">IP</label>' +
                `<input class="insp-inp" id="insp-ip" value="${inspAttr(d.ip || '')}" placeholder="Ej. 192.168.1.1" onkeydown="if(event.key===&quot;Enter&quot;)applyNodeAll()">` +
                '</div>' + portsInspectorHtml(o, d.ports || [], d.portSide || 'top', _portEditMode && _portEditTarget === o) +
                '<button class="mini-btn primary" style="margin-top:10px" onclick="applyNodeAll()"><i class="ri-check-line"></i> Aplicar cambios</button>';
            return inspTabsWrap(o, props);
        }

        function applyNodeInspector() {
            const o = canvas.getActiveObject();
            if (!o || o.nodeType !== 'switch') return;
            const name = (document.getElementById('insp-name')?.value || '').trim() || 'Nuevo elemento';
            const ip = (document.getElementById('insp-ip')?.value || '').trim();
            if (name === (o.nodeData.label || '') && ip === (o.nodeData.ip || '')) return;
            const nd = {
                ...o.nodeData,
                label: name,
                ip
            };
            const left = o.left,
                top = o.top;
            const xf = grabXform(o);
            canvas.remove(o);
            createSwitchNode(nd, left, top).then((g) => {
                applyXform(g, xf);
                refreshAllEdges();
                refreshAnchorLines();
                updateUsedPortDots(g); // mostrar solo los aros de puertos usados
            });
        }

        // Aplica de una sola vez nombre, IP y etiquetas de puertos (botón "Aplicar
        // cambios") — evita recrear el nodo con cada Enter/campo.
        function applyNodeAll() {
            const o = canvas.getActiveObject();
            if (!o || o.nodeType !== 'switch') return;
            const name = (document.getElementById('insp-name')?.value || '').trim() || 'Nuevo elemento';
            const ip = (document.getElementById('insp-ip')?.value || '').trim();
            const ports = buildPortsFromLabels(readPortInputs(), inspPortsData(o));
            const nd = { ...o.nodeData, label: name, ip, ports };
            const { left, top } = o;
            const xf = grabXform(o);
            canvas.remove(o);
            createSwitchNode(nd, left, top).then((g) => {
                applyXform(g, xf);
                refreshAllEdges();
                refreshAnchorLines();
                canvas.setActiveObject(g);
                updateUsedPortDots(g);
                updateProps({ selected: [g] });
                pushHistory();
            });
        }

        // Entidad: aplica nombre/modelo/IP/puerto + etiquetas de puertos en una sola vez.
        function applyEntityAll() {
            const o = canvas.getActiveObject();
            if (!o || o.elementType !== 'entity') return;
            const data = {
                ...o.entityData,
                name: (document.getElementById('insp-e-name')?.value || '').trim() || 'Entidad',
                model: (document.getElementById('insp-e-model')?.value || '').trim(),
                ip: (document.getElementById('insp-e-ip')?.value || '').trim(),
                port: (document.getElementById('insp-e-port')?.value || '').trim(),
                ports: buildPortsFromLabels(readPortInputs(), inspPortsData(o)),
            };
            const { left, top, layer } = o;
            const xf = grabXform(o);
            canvas.remove(o);
            const g = createEntity(left, top, data, layer);
            applyXform(g, xf);
            refreshAllEdges();
            refreshAnchorLines();
            canvas.setActiveObject(g);
            updateUsedPortDots(g);
            updateProps({ selected: [g] });
            pushHistory();
        }

        // ── Inspector editable del Shape (device) — Fase C.1 ─────────────────────
        function inspectorDeviceHtml(o) {
            const d = o.deviceData || {};
            const ns = (window.NE && window.NE.shapes) ? window.NE.shapes : null;
            const tplName = ns ? ns.getTemplate(d.template).label : (d.template || '');
            const tmplOpts = ns ? Object.values(ns.TEMPLATES).map((t) =>
                `<option value="${t.id}" ${t.id === d.template ? 'selected' : ''}>${inspAttr(t.label)}</option>`).join('') : '';
            return '<div class="insp">' +
                '<label class="insp-lbl">Nombre</label>' +
                `<input class="insp-inp" id="insp-dv-name" value="${inspAttr(d.label || '')}" onkeydown="if(event.key===&quot;Enter&quot;)applyDeviceInspector()">` +
                '<label class="insp-lbl">IP</label>' +
                `<input class="insp-inp" id="insp-dv-ip" value="${inspAttr(d.ip || '')}" placeholder="Ej. 192.168.1.1" onkeydown="if(event.key===&quot;Enter&quot;)applyDeviceInspector()">` +
                '<label class="insp-lbl">Plantilla</label>' +
                `<select class="insp-inp" id="insp-dv-tpl">${tmplOpts}</select>` +
                '<label class="insp-lbl">Tamaño del nombre (px)</label>' +
                `<input class="insp-inp" type="number" min="8" max="48" id="insp-dv-lsize" value="${Number(d.labelSize) || 12}" onkeydown="if(event.key===&quot;Enter&quot;)applyDeviceInspector()">` +
                '<label class="insp-lbl">Tamaño de la IP (px)</label>' +
                `<input class="insp-inp" type="number" min="6" max="36" id="insp-dv-ipsize" value="${Number(d.ipSize) || 9}" onkeydown="if(event.key===&quot;Enter&quot;)applyDeviceInspector()">` +
                '</div>' +
                '<button class="mini-btn primary" style="margin-top:10px" onclick="applyDeviceInspector()"><i class="ri-check-line"></i> Aplicar cambios</button>';
        }

        function applyDeviceInspector() {
            const o = canvas.getActiveObject();
            if (!o || o.elementType !== 'device') return;
            if (!(window.NE && window.NE.shapes && window.NE.shapes.updateDevice)) return;
            const patch = {
                label: (document.getElementById('insp-dv-name')?.value || '').trim() || 'Switch',
                ip: (document.getElementById('insp-dv-ip')?.value || '').trim(),
                labelSize: Math.max(8, Math.min(48, parseInt(document.getElementById('insp-dv-lsize')?.value, 10) || 12)),
                ipSize: Math.max(6, Math.min(36, parseInt(document.getElementById('insp-dv-ipsize')?.value, 10) || 9)),
                template: document.getElementById('insp-dv-tpl')?.value || o.deviceData.template
            };
            window.__neDeviceRebuild = true;
            const ng = window.NE.shapes.updateDevice(canvas, o, patch);
            window.__neDeviceRebuild = false;
            if (ng) {
                canvas.setActiveObject(ng);
                if (typeof refreshAllEdges === 'function') refreshAllEdges();
                updateUsedPortDots(ng); // re-mostrar aros de puertos usados tras recrear
                updateProps({ selected: [ng] });
            }
            canvas.requestRenderAll();
            updateStats();
            pushHistory();
        }
        // ── Inspector editable de la conexión ────────────────────────────────────
        function inspectorEdgeHtml(o) {
            const m = o.edgeMeta || {};
            const presetBtns = Object.entries(LINK_PRESETS).map(([k, p]) =>
                `<button type="button" class="swatch ${!m.color && k === m.preset ? 'sel' : ''}" onclick="setEdgePreset('${k}')" title="${p.label}"><span class="dot" style="background:${p.stroke}"></span><span class="swatch-lbl">${p.label}</span></button>`
            ).join('');
            return '<div class="insp">' +
                '<label class="insp-lbl">Puerto origen</label>' +
                `<input class="insp-inp" id="insp-ed-pf" value="${inspAttr(m.portFrom || '')}" placeholder="Ej. Gi0/1" onchange="applyEdgeInspector()" onkeydown="if(event.key===&quot;Enter&quot;)this.blur()">` +
                '<label class="insp-lbl">Puerto destino</label>' +
                `<input class="insp-inp" id="insp-ed-pt" value="${inspAttr(m.portTo || '')}" placeholder="Ej. 24" onchange="applyEdgeInspector()" onkeydown="if(event.key===&quot;Enter&quot;)this.blur()">` +
                '<label class="insp-lbl">Velocidad</label>' +
                `<input class="insp-inp" id="insp-ed-speed" value="${inspAttr(m.speed || '')}" placeholder="Ej. 1Gbps" onchange="applyEdgeInspector()">` +
                '<label class="insp-lbl">Medio</label>' +
                `<input class="insp-inp" id="insp-ed-media" value="${inspAttr(m.media || '')}" placeholder="Ej. Cat6" onchange="applyEdgeInspector()">` +
                '</div>' +
                '<label class="insp-lbl" style="margin-top:8px">Tipo de línea</label>' +
                `<div id="conn-colors" style="display:flex;flex-wrap:wrap;gap:4px;margin-top:4px">${presetBtns}</div>` +
                '<label class="insp-lbl" style="margin-top:8px">Color personalizado</label>' +
                `<div style="display:flex;gap:6px;align-items:center;margin-top:4px">` +
                `<input type="color" value="${m.color || (LINK_PRESETS[m.preset] || LINK_PRESETS.intra).stroke}" onchange="setEdgeColor(this.value)" style="width:34px;height:26px;border:1px solid #cbd5e1;border-radius:6px;padding:0;cursor:pointer">` +
                (m.color ?
                    `<button class="mini-btn" onclick="clearEdgeColor()"><i class="ri-close-line"></i> Quitar color</button>` :
                    '<span style="color:var(--text-muted);font-size:10px">Usa el color del tipo</span>') +
                '</div>' +
                `<button class="prop-btn" style="margin-top:8px" onclick="toggleActiveEdgeRouting()">Cambiar a ${m.routing === 'orthogonal' ? 'recto' : 'ortogonal'}</button>` +
                ((m.bends && m.bends.length) ?
                    `<button class="prop-btn" style="margin-top:6px" onclick="simplifyActiveEdge()"><i class="ri-eraser-line"></i> Simplificar trazo</button>` :
                    '') +
                `<div style="margin-top:6px;color:var(--text-muted);line-height:1.5;font-size:10px">Doble clic en la línea: agrega un punto. Arrastra los puntos azules. Doble clic en un punto: lo quita. Arrastra las etiquetas a lo largo de la línea.</div>`;
        }

        function activeEdge() {
            const o = canvas.getActiveObject();
            return (o && o.isEdge) ? o : null;
        }

        function applyEdgeInspector() {
            const o = activeEdge();
            if (!o) return;
            o.edgeMeta.portFrom = (document.getElementById('insp-ed-pf')?.value || '').trim();
            o.edgeMeta.portTo = (document.getElementById('insp-ed-pt')?.value || '').trim();
            o.edgeMeta.speed = (document.getElementById('insp-ed-speed')?.value || '').trim();
            o.edgeMeta.media = (document.getElementById('insp-ed-media')?.value || '').trim();
            refreshEdgeBadges(o);
            updateEdgeGeom(o);
            canvas.requestRenderAll();
            pushHistory();
        }

        function setEdgePreset(k) {
            const o = activeEdge();
            if (!o) return;
            o.edgeMeta.preset = k;
            delete o.edgeMeta.color;
            applyEdgeStyle(o);
            refreshEdgeBadges(o);
            updateProps();
            pushHistory();
        }

        function setEdgeColor(hex) {
            const o = activeEdge();
            if (!o) return;
            o.edgeMeta.color = hex;
            applyEdgeStyle(o);
            updateProps();
            pushHistory();
        }

        function clearEdgeColor() {
            const o = activeEdge();
            if (!o) return;
            delete o.edgeMeta.color;
            applyEdgeStyle(o);
            updateProps();
            pushHistory();
        }
        // Quita vértices redundantes: colineales (mismo x o y con vecinos) o casi duplicados
        function simplifyEdge(line) {
            const from = findNodeById(line.edgeMeta.fromId),
                to = findNodeById(line.edgeMeta.toId);
            if (!from || !to) return;
            const bends = line.edgeMeta.bends || [];
            if (!bends.length) return;
            const {
                a,
                b
            } = edgeAnchors(line, from, to);
            const pts = [a, ...bends, b];
            const out = [pts[0]];
            for (let i = 1; i < pts.length - 1; i++) {
                const p = out[out.length - 1],
                    q = pts[i],
                    r = pts[i + 1];
                if (Math.hypot(q.x - p.x, q.y - p.y) < 4) continue; // casi duplicado
                const colH = Math.abs(p.y - q.y) < 2 && Math.abs(q.y - r.y) < 2; // tramo horizontal continuo
                const colV = Math.abs(p.x - q.x) < 2 && Math.abs(q.x - r.x) < 2; // tramo vertical continuo
                if (colH || colV) continue; // vértice innecesario
                out.push(q);
            }
            out.push(pts[pts.length - 1]); // ancla final
            line.edgeMeta.bends = out.slice(1, -1).map((p) => ({
                x: p.x,
                y: p.y
            })); // sin las anclas
            updateEdgeGeom(line);
            if (_handleEdge === line) showEdgeHandles(line);
            canvas.requestRenderAll();
            pushHistory();
        }

        function simplifyActiveEdge() {
            const o = activeEdge();
            if (o) {
                simplifyEdge(o);
            }
        }

        function inspectorEntityHtml(o) {
            const d = o.entityData || {};
            const props = '<div class="insp">' +
                '<label class="insp-lbl">Nombre</label>' +
                `<input class="insp-inp" id="insp-e-name" value="${inspAttr(d.name)}" onkeydown="if(event.key===&quot;Enter&quot;)applyEntityAll()">` +
                '<label class="insp-lbl">Modelo</label>' +
                `<input class="insp-inp" id="insp-e-model" value="${inspAttr(d.model || '')}" onkeydown="if(event.key===&quot;Enter&quot;)applyEntityAll()">` +
                '<label class="insp-lbl">IP</label>' +
                `<input class="insp-inp" id="insp-e-ip" value="${inspAttr(d.ip || '')}" onkeydown="if(event.key===&quot;Enter&quot;)applyEntityAll()">` +
                '<label class="insp-lbl">Puerto de enlace</label>' +
                `<input class="insp-inp" id="insp-e-port" value="${inspAttr(d.port || '')}" onkeydown="if(event.key===&quot;Enter&quot;)applyEntityAll()">` +
                '</div>' + portsInspectorHtml(o, d.ports || [], d.portSide || 'top', _portEditMode && _portEditTarget === o) +
                '<button class="mini-btn primary" style="margin-top:10px" onclick="applyEntityAll()"><i class="ri-check-line"></i> Aplicar cambios</button>';
            return inspTabsWrap(o, props);
        }
        // ── Pestañas del inspector (Propiedades / Stats) ─────────────────────────
        let _inspTab = 'props';
        function setInspTab(t) { _inspTab = t; updateProps(); }
        function inspTabsWrap(o, propsHtml) {
            const editing = _portEditMode && _portEditTarget === o; // durante "mover puntos" siempre Propiedades
            const t = (!editing && _inspTab === 'stats') ? 'stats' : 'props';
            const btn = (k, l) => `<button class="insp-tab ${t === k ? 'on' : ''}" onclick="setInspTab('${k}')">${l}</button>`;
            return `<div class="insp-tabbar">${btn('props', 'Propiedades')}${btn('stats', 'Stats')}</div>` + (t === 'stats' ? inspStatsHtml(o) : propsHtml);
        }
        function portLabelById(nodeId, portId) {
            const n = findNodeById(nodeId); if (!n) return '';
            const arr = (n.nodeType === 'switch' ? n.nodeData : n.entityData).ports || [];
            const p = arr.find((x) => x.id === portId); return p ? p.label : '';
        }
        function inspStatsHtml(o) {
            const d = o.nodeType === 'switch' ? o.nodeData : o.entityData;
            const ports = d.ports || [], usedSet = usedPortIds(o), used = usedSet.size, total = ports.length;
            const conns = canvas.getObjects().filter((e) => e.isEdge && (e.edgeMeta.fromId === o.connId || e.edgeMeta.toId === o.connId)).length;
            const row = (k, v) => `<div class="stat-row"><span>${k}</span><b>${v}</b></div>`;
            let html = '<div class="insp-stats">';
            html += row('Tipo', inspAttr(typeLabel(o)));
            if (d.ip) html += row('IP', inspAttr(d.ip));
            html += row('Puertos', total);
            html += row('Usados', used);
            html += row('Libres', Math.max(0, total - used));
            html += row('Conexiones', conns);
            html += '</div>';
            if (total) {
                html += '<label class="insp-lbl" style="margin-top:8px">Interfaces</label><div class="insp-ifaces">';
                ports.forEach((p) => {
                    let peer = '';
                    canvas.getObjects().forEach((e) => {
                        if (!e.isEdge) return; const m = e.edgeMeta;
                        if (m.fromId === o.connId && m.fromPort === p.id) peer = nodeName(m.toId) + (m.toPort ? ' :' + portLabelById(m.toId, m.toPort) : '');
                        if (m.toId === o.connId && m.toPort === p.id) peer = nodeName(m.fromId) + (m.fromPort ? ' :' + portLabelById(m.fromId, m.fromPort) : '');
                    });
                    const on = usedSet.has(p.id);
                    html += `<div class="iface"><span class="ifdot ${on ? 'on' : ''}"></span><span class="ifname">${inspAttr(p.label)}</span><span class="ifpeer">${on ? ('→ ' + inspAttr(peer)) : 'libre'}</span></div>`;
                });
                html += '</div>';
            }
            return html;
        }
        // ── Gestor de puertos (inspector) ────────────────────────────────────────
        // Puertos usados (ids referenciados por algún enlace) de un elemento
        function usedPortIds(o) {
            const id = o && o.connId, set = new Set();
            if (!id) return set;
            canvas.getObjects().forEach((e) => {
                if (!e.isEdge) return;
                if (e.edgeMeta.fromId === id && e.edgeMeta.fromPort) set.add(e.edgeMeta.fromPort);
                if (e.edgeMeta.toId === id && e.edgeMeta.toPort) set.add(e.edgeMeta.toPort);
            });
            return set;
        }
        function portsInspectorHtml(o, list, side, editing) {
            side = side || 'top';
            const total = (list || []).length, used = usedPortIds(o).size;
            const rows = (list || []).map((p, i) =>
                `<div class="port-row"><input class="port-inp" value="${inspAttr(p.label)}" placeholder="Ej. Gi0/1" onkeydown="if(event.key===&quot;Enter&quot;)this.blur()"><button class="port-del" onclick="removePortInspector(${i})" title="Quitar puerto">&times;</button></div>`
            ).join('');
            const sBtn = (v, lbl) => {
                const on = side === v;
                return `<button onclick="setPortSide('${v}')" style="flex:1;padding:4px 2px;font-size:11px;border-radius:5px;border:1px solid ${on ? '#4F46E5' : '#c7d2fe'};background:${on ? '#4F46E5' : '#eef2ff'};color:${on ? '#fff' : '#4338CA'};cursor:pointer">${lbl}</button>`;
            };
            const hasPorts = total > 0;
            const editBtn = editing ?
                '<button class="mini-btn" onclick="togglePortEdit()"><i class="ri-check-line"></i> Terminar edición</button>' +
                '<div style="margin-top:4px;color:var(--text-muted);font-size:10px;line-height:1.4">Arrastra las <b style="color:#16A34A">X</b> para moverlas. <b>Doble clic</b> en el elemento: agrega un punto. <b>Doble clic</b> en una X: la quita. El elemento no se mueve mientras editas.</div>' :
                (hasPorts ?
                    '<button class="mini-btn" onclick="togglePortEdit()"><i class="ri-drag-move-2-line"></i> Editar puntos</button>' :
                    '');
            return '<label class="insp-lbl" style="margin-top:10px">Puertos</label>' +
                '<div style="display:flex;gap:6px;align-items:center;margin-bottom:4px">' +
                `<input type="number" min="0" max="96" id="insp-portcount" class="insp-inp" style="width:66px" value="${total}" title="Número total de puertos" onkeydown="if(event.key===&quot;Enter&quot;){event.preventDefault();setPortCount(this.value);}">` +
                '<button class="mini-btn" onclick="setPortCount(document.getElementById(&quot;insp-portcount&quot;).value)"><i class="ri-refresh-line"></i> Generar</button>' +
                '</div>' +
                `<div style="font-size:11px;color:var(--text-muted);margin-bottom:8px"><b style="color:#2563EB">${used}</b> usados&nbsp; · &nbsp;<b style="color:#16A34A">${Math.max(0, total - used)}</b> libres</div>` +
                `<div style="display:flex;gap:3px;margin:2px 0 6px">${sBtn('top', 'Arriba')}${sBtn('right', 'Der.')}${sBtn('bottom', 'Abajo')}${sBtn('left', 'Izq.')}</div>` +
                `<div id="insp-ports">${rows}</div>` +
                '<button class="mini-btn" onclick="addPortInspector()"><i class="ri-add-line"></i> Agregar puerto</button>' +
                editBtn;
        }
        // Genera N puertos (port1…portN) conservando los existentes (id/label/posición)
        function setPortCount(n) {
            const o = currentInspTarget(); if (!o) return;
            n = Math.max(0, Math.min(96, parseInt(n, 10) || 0));
            const existing = ((o.nodeType === 'switch' ? o.nodeData : o.entityData).ports || []).slice();
            const ports = [];
            for (let i = 0; i < n; i++) {
                if (existing[i]) ports.push(existing[i]); // conserva el puerto (id/label/posición) para no romper enlaces
                else ports.push({ id: 'port_' + Date.now() + '_' + i, label: 'port' + (i + 1) });
            }
            recreateWithPorts(o, ports);
        }

        function setPortSide(side) {
            const o = currentInspTarget() || _portEditTarget;
            if (!o) return;
            // Cambiar de lado descarta posiciones manuales (ángulo/offset) para re-distribuir
            const arr = (o.nodeType === 'switch' ? o.nodeData : o.entityData).ports || [];
            arr.forEach((p) => {
                delete p.ang;
                delete p.ox;
                delete p.oy;
            });
            if (o.nodeType === 'switch') o.nodeData = {
                ...o.nodeData,
                portSide: side
            };
            else o.entityData = {
                ...o.entityData,
                portSide: side
            };
            const wasEditing = _portEditMode && _portEditTarget === o;
            if (wasEditing) {
                _portEditMode = false;
                _portEditTarget = null;
                clearPortHandles();
                applyEditLock(o, false);
            }
            recreateElement(o, (g) => {
                canvas.setActiveObject(g);
                wasEditing ? enterPortEdit(g) : updateProps();
            });
            pushHistory();
        }

        function currentInspTarget() {
            const o = canvas.getActiveObject();
            return (o && (o.nodeType === 'switch' || o.elementType === 'entity')) ? o : null;
        }

        function inspPortsData(o) {
            return ((o.nodeType === 'switch' ? o.nodeData : o.entityData).ports) || [];
        }

        function readPortInputs() {
            return [...document.querySelectorAll('#insp-ports .port-inp')].map((inp) => inp.value.trim());
        }

        function buildPortsFromLabels(labels, existing) {
            return labels.map((label, i) => ({
                id: (existing[i] && existing[i].id) || ('port_' + Date.now() + '_' + i),
                label
            }));
        }

        function recreateWithPorts(o, ports) {
            const xf = grabXform(o);
            if (o.nodeType === 'switch') {
                const nd = {
                    ...o.nodeData,
                    ports
                };
                const {
                    left,
                    top
                } = o;
                canvas.remove(o);
                createSwitchNode(nd, left, top).then((g) => {
                    applyXform(g, xf);
                    refreshAllEdges();
                    refreshAnchorLines();
                    updateUsedPortDots(g);
                });
            } else {
                const data = {
                    ...o.entityData,
                    ports
                };
                const {
                    left,
                    top,
                    layer
                } = o;
                canvas.remove(o);
                const g = createEntity(left, top, data, layer);
                applyXform(g, xf);
                refreshAllEdges();
                refreshAnchorLines();
                updateUsedPortDots(g);
            }
        }

        function applyPortsInspector() {
            const o = currentInspTarget();
            if (!o) return;
            recreateWithPorts(o, buildPortsFromLabels(readPortInputs(), inspPortsData(o)));
        }

        function addPortInspector() {
            const o = currentInspTarget();
            if (!o) return;
            const labels = readPortInputs();
            labels.push('');
            recreateWithPorts(o, buildPortsFromLabels(labels, inspPortsData(o)));
        }

        function removePortInspector(idx) {
            const o = currentInspTarget();
            if (!o) return;
            const labels = readPortInputs();
            labels.splice(idx, 1);
            const existing = inspPortsData(o).slice();
            existing.splice(idx, 1);
            recreateWithPorts(o, buildPortsFromLabels(labels, existing));
        }

        function applyEntityInspector() {
            const o = canvas.getActiveObject();
            if (!o || o.elementType !== 'entity') return;
            const data = {
                ...(o.entityData || {}),
                name: (document.getElementById('insp-e-name')?.value || '').trim() || 'Equipo',
                model: (document.getElementById('insp-e-model')?.value || '').trim(),
                ip: (document.getElementById('insp-e-ip')?.value || '').trim(),
                port: (document.getElementById('insp-e-port')?.value || '').trim(),
            };
            const {
                left,
                top,
                layer
            } = o;
            canvas.remove(o);
            const g = createEntity(left, top, data, layer);
            refreshAllEdges();
            refreshAnchorLines();
            updateUsedPortDots(g); // mostrar solo los aros de puertos usados
        }

        function updateProps(e) {
            const o = (e && e.selected && e.selected[0]) || canvas.getActiveObject();
            if (!o || o.isHandle || o.isPortHandle || o.elementType === 'badge') return;
            const layerName = (layers.find((l) => l.id === (o.layer || 'layer1')) || {}).name || '';
            let html = '';
            if (o.nodeType === 'switch') html = inspectorNodeHtml(o);
            else if (o.elementType === 'device') html = inspectorDeviceHtml(o); // Fase C.1
            else if (o.isEdge) html = inspectorEdgeHtml(o);
            else if (o.elementType === 'vlanTable') html =
                `<div style="color:var(--text)">Tabla VLAN</div><div>${o.vlanTitle || ''}</div>`;
            else if (o.elementType === 'infoBox') html =
                `<div style="color:var(--text)">Info Box</div><div>${o.infoTitle || ''}</div>`;
            else if (o.elementType === 'entity') html = inspectorEntityHtml(o);
            else if (o.elementType === 'legend') html =
                `<div style="color:var(--text)">Leyenda</div><div>${o.legendTitle || ''}</div>`;
            else if (o.isFreeLabel) html = '<div style="color:var(--text)">Texto libre</div>' +
                '<div style="margin-top:8px;color:var(--text-muted);font-size:10px;text-transform:uppercase;letter-spacing:.04em">Color del texto</div>' +
                '<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:5px">' +
                TEXT_COLORS.map((c) =>
                    `<button onclick="setLabelColor('${c}')" title="${c}" style="width:20px;height:20px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px #94a3b8;background:${c};cursor:pointer;padding:0"></button>`
                ).join('') +
                '</div>';
            else html = '<div style="color:var(--text)">Objeto</div>';
            html += `<div style="margin-top:6px;color:var(--text-muted)">Capa: ${layerName}</div>`;
            document.getElementById('props-body').innerHTML = html;
        }

        function isEditingText() {
            const a = canvas.getActiveObject();
            return !!(a && a.isEditing);
        }

        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && (e.key === 's' || e.key === 'S')) {
                e.preventDefault();
                save();
                return;
            }
            if (e.ctrlKey && (e.key === 'z' || e.key === 'Z')) {
                e.preventDefault();
                undo();
                return;
            }
            if (e.ctrlKey && (e.key === 'y' || e.key === 'Y')) {
                e.preventDefault();
                redo();
                return;
            }
            if (e.ctrlKey && (e.key === 'a' || e.key === 'A')) {
                e.preventDefault();
                selectAllObjects();
                return;
            }
            if (e.ctrlKey && (e.key === 'd' || e.key === 'D')) {
                e.preventDefault();
                duplicateActive();
                return;
            }
            if (isEditingText()) return;
            const tag = (e.target.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea') return;
            if (e.key === '?' || e.key === 'F1') {
                e.preventDefault();
                showModal('help-modal');
                return;
            }
            if (e.key === 'Delete' || e.key === 'Backspace') deleteSelected();
            if (!e.ctrlKey && (e.key === 'v' || e.key === 'V')) setTool('select');
            if (!e.ctrlKey && (e.key === 'c' || e.key === 'C')) setTool('connect');
            if (e.key === 'Escape') {
                if (_portEditMode) exitPortEdit();
                cancelFrame();
                setTool('select');
                ['connect-modal', 'node-modal', 'vlan-modal', 'info-modal', 'help-modal', 'layer-modal',
                    'entity-modal', 'legend-modal', 'titleblock-modal', 'topo-modal'
                ].forEach(hideModal);
                closeMenus();
            }
        });

        document.getElementById('legend').innerHTML = Object.entries(LINK_PRESETS).map(([k, p]) =>
            `<div style="display:flex;align-items:center;gap:6px;margin-bottom:4px"><span style="display:inline-block;width:24px;height:0;border-top:${p.width}px ${p.dash ? 'dashed' : 'solid'} ${p.stroke}"></span><span style="font-size:10px;color:var(--text-muted)">${p.label}</span></div>`
        ).join('');

        // Fase A: cuando el módulo inserta un device (p. ej. NE.shapes.demo()),
        // lo integramos al historial y a las estadísticas como cualquier elemento.
        if (window.NE) window.NE.bus.on('device:added', () => { pushHistory(); updateStats(); });

        (async function init() {
            let skin = 'blue';
            try {
                skin = localStorage.getItem('editor-skin') || 'blue';
            } catch (e) {}
            setSkin(skin);
            setTool('select');
            initPalette();
            if (typeof LOGO_URL === 'string' && LOGO_URL) {
                try {
                    LOGO_IMG = await _loadImg(LOGO_URL);
                    const cc = document.createElement('canvas');
                    cc.width = LOGO_IMG.width;
                    cc.height = LOGO_IMG.height;
                    cc.getContext('2d').drawImage(LOGO_IMG, 0, 0);
                    LOGO_DATA = cc.toDataURL('image/png');
                } catch (e) {}
            }
            let grid = false;
            try {
                grid = localStorage.getItem('editor-grid') === '1';
            } catch (e) {}
            toggleGrid(grid);
            let pages = false;
            try {
                pages = localStorage.getItem('editor-pages') === '1';
            } catch (e) {}
            togglePages(pages);
            // Fase A: espera a que el módulo network-editor esté listo (createDevice
            // vive ahí y es diferido). Timeout de seguridad: si el build no corrió, el
            // editor abre igual; sólo no se pintarían devices (los nodes SVG sí).
            if (window.NE) {
                window.NE.state.activeLayerId = activeLayerId; // capa por defecto para devices nuevos
                if (window.NE.ready) await Promise.race([window.NE.ready, new Promise((r) => setTimeout(r, 1500))]);
            }
            if (SAVED_JSON && SAVED_JSON.version === '3.0') await restoreCanvas(SAVED_JSON);
            if (!hasTitleBlock()) {
                titleBlock.title = CLIENT_NAME || PROJECT_NAME;
                titleBlock.subtitle = PROJECT_NAME;
                titleBlock.date = new Date().toLocaleDateString('es-MX');
            }
            renderLayers();
            _history = [JSON.stringify(buildSaveJson())];
            _histIndex = 0;
            updateHistoryButtons();
            if (_pagesOn) rebuildPageOverlay(); // preview con título/logo ya cargados
            try {
                if (!localStorage.getItem('editor-help-seen')) {
                    showModal('help-modal');
                    localStorage.setItem('editor-help-seen', '1');
                }
            } catch (e) {}
            setInterval(save, 30000);
            // Fase 0: el editor terminó de inicializarse → avisa a los módulos.
            if (window.NE) { window.NE.state.ready = true; window.NE.bus.emit('editor:ready'); }
        })();
    </script>
</body>

</html>
