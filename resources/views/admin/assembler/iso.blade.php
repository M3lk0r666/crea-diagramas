<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $project->name }} | Vista 3D</title>
    <link href="{{ asset('assets/remix-icon/remixicon.css') }}" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; overflow: hidden; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        #viewer { position: fixed; inset: 0; }
        .bar {
            position: fixed; top: 12px; left: 12px; z-index: 10;
            display: flex; align-items: center; gap: 8px;
            background: #1E293B; color: #E2E8F0; padding: 8px 12px; border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,.25); font-size: 13px;
        }
        .bar a, .bar button {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 10px; font-size: 13px; color: #E2E8F0; background: #334155;
            border: 1px solid #475569; border-radius: 7px; cursor: pointer; text-decoration: none;
        }
        .bar a:hover, .bar button:hover { background: #475569; }
        .bar button.active { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        .bar .title { font-weight: 600; margin-left: 4px; }
        .badge { font-size: 10px; color: #94A3B8; margin-left: 6px; }

        /* Estado vacío (V4.2) */
        .iso-empty {
            position: fixed; inset: 0; z-index: 8; display: flex; flex-direction: column;
            align-items: center; justify-content: center; text-align: center; gap: 6px;
            padding: 24px; color: #475569; pointer-events: none;
        }
        .iso-empty i { font-size: 52px; color: #94a3b8; margin-bottom: 6px; }
        .iso-empty h2 { margin: 0; font-size: 20px; color: #1e293b; }
        .iso-empty p { margin: 0; max-width: 440px; font-size: 14px; line-height: 1.5; }
        .iso-empty b { color: #334155; }
        .iso-empty .iso-empty-hint { margin-top: 8px; font-size: 12px; color: #94a3b8; }

        /* Leyenda de enlaces (V3) */
        .iso-legend {
            position: fixed; left: 12px; bottom: 12px; z-index: 9;
            background: rgba(30,41,59,.92); color: #E2E8F0; border-radius: 10px;
            padding: 8px 10px; font-size: 12px; box-shadow: 0 8px 24px rgba(0,0,0,.25);
            min-width: 120px; user-select: none;
        }
        .iso-legend .lg-title { font-weight: 700; font-size: 11px; letter-spacing: .03em; text-transform: uppercase; color: #94A3B8; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .iso-legend .lg-body { margin-top: 6px; display: grid; gap: 4px; }
        .iso-legend.collapsed .lg-body { display: none; }
        .iso-legend.collapsed .lg-title i { transform: rotate(-90deg); }
        .iso-legend .lg-row { display: flex; align-items: center; gap: 7px; }
        .iso-legend .lg-chip { width: 16px; height: 6px; border-radius: 3px; flex-shrink: 0; }

        /* Tooltip de cable (hover) */
        .iso-edge-tip {
            position: fixed; z-index: 20; pointer-events: none;
            background: #0f172a; color: #f1f5f9; border: 1px solid #334155;
            border-radius: 7px; padding: 5px 8px; font-size: 11px; line-height: 1.35;
            box-shadow: 0 6px 18px rgba(0,0,0,.3); max-width: 240px;
        }
        .iso-edge-tip b { display: block; font-weight: 600; }
        .iso-edge-tip span { color: #93c5fd; }

        /* Etiquetas de nodo (CSS2D) */
        .iso-label {
            padding: 2px 7px; border-radius: 6px; background: rgba(255,255,255,.92);
            border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,.12);
            font-size: 11px; line-height: 1.25; color: #1e293b; white-space: nowrap; text-align: center;
            transform: translateY(-4px);
        }
        .iso-label .l-name { font-weight: 600; }
        .iso-label .l-sub { font-size: 10px; color: #2563eb; }
        .iso-port {
            padding: 2px 7px; border-radius: 6px; background: #1e293b;
            border: 1px solid #0f172a; font-size: 11px; font-weight: 600; font-family: monospace;
            color: #f8fafc; white-space: nowrap; box-shadow: 0 1px 3px rgba(0,0,0,.25);
        }

        /* Paneles de documentación (VLAN / Info) sobre el mapa */
        .iso-panel {
            pointer-events: auto; min-width: 180px; max-width: 320px; background: #fff;
            border: 1px solid #cbd5e1; border-radius: 10px;
            box-shadow: 0 6px 20px rgba(0,0,0,.18); font-size: 11px; color: #1e293b;
        }
        .iso-panel-header {
            display: flex; align-items: center; justify-content: space-between; gap: 8px;
            padding: 6px 10px; font-weight: 700; color: #fff;
            border-top-left-radius: 9px; border-top-right-radius: 9px;
        }
        .iso-panel-body:last-child { border-bottom-left-radius: 9px; border-bottom-right-radius: 9px; }
        .iso-panel.vlan .iso-panel-header { background: #1e3a5f; }
        .iso-panel.info .iso-panel-header { background: #6b21a8; }
        .iso-panel .iso-toggle { background: rgba(255,255,255,.2); color: #fff; border: none; border-radius: 5px; width: 20px; height: 18px; cursor: pointer; line-height: 1; }
        .iso-panel-body { padding: 8px 10px; }
        .iso-panel.collapsed .iso-panel-body { display: none; }
        .iso-vlan { border-collapse: collapse; width: 100%; }
        .iso-vlan th, .iso-vlan td { border: 1px solid #e2e8f0; padding: 3px 6px; text-align: left; }
        .iso-vlan th { background: #f1f5f9; font-size: 10px; color: #475569; }
        .iso-note { margin: 0; white-space: pre-wrap; font-family: inherit; font-size: 11px; color: #1e293b; }

        /* Popover de información al seleccionar */
        .iso-popover {
            pointer-events: auto; min-width: 210px; max-width: 300px; background: #fff;
            border: 2px solid #4f46e5; border-radius: 12px; box-shadow: 0 12px 30px rgba(0,0,0,.22);
            font-size: 12px; color: #1e293b; overflow: hidden;
        }
        .iso-popover .pop-head { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-bottom: 1px solid #eef2f7; }
        .iso-popover .pop-badge { font-size: 9px; font-weight: 700; letter-spacing: .04em; color: #fff; background: #4f46e5; padding: 2px 6px; border-radius: 5px; }
        .iso-popover .pop-name { font-weight: 700; flex: 1; }
        .iso-popover .pop-close { background: none; border: none; color: #94a3b8; font-size: 18px; line-height: 1; cursor: pointer; }
        .iso-popover .pop-close:hover { color: #475569; }
        .iso-popover .pop-body { padding: 8px 10px; }
        .iso-popover .pop-row { margin-bottom: 3px; }
        .iso-popover .pop-row b { color: #475569; font-weight: 600; }
        .iso-popover .pop-conns { margin-top: 6px; border-top: 1px dashed #e2e8f0; padding-top: 6px; max-height: 160px; overflow-y: auto; }
        .iso-popover .pop-conn { display: flex; align-items: center; gap: 6px; padding: 2px 0; font-size: 11px; }
        .iso-popover .pop-conn.muted { color: #94a3b8; }
        .iso-popover .pop-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
        .iso-popover .pop-toggle { width: 100%; border: none; border-top: 1px solid #eef2f7; background: #f8fafc; color: #4f46e5; font-weight: 600; font-size: 11px; padding: 6px; cursor: pointer; }
        .iso-popover .pop-toggle:hover { background: #eef2ff; }
    </style>
    @vite(['resources/js/iso/main.js'])
</head>

<body>
    <div class="bar">
        <a href="{{ route('admin.assembler.vectorial', $project) }}" title="Volver al editor 2D"><i class="ri-arrow-left-line"></i> Editor</a>
        <button id="btn-iso" title="Vista isométrica"><i class="ri-box-3-line"></i> Iso</button>
        <button id="btn-top" title="Vista superior (planta)"><i class="ri-layout-top-line"></i> Top</button>
        <button id="btn-front" title="Vista frontal"><i class="ri-layout-bottom-line"></i> Frente</button>
        <button id="btn-fit" title="Ajustar todo el diagrama a la vista"><i class="ri-fullscreen-fill"></i> Ajustar</button>
        <button id="btn-rotate" title="Activar/desactivar giro libre en 3D"><i class="ri-3d-view"></i> Girar</button>
        <button id="btn-flow" title="Animar el flujo de datos por las conexiones"><i class="ri-flashlight-line"></i> Flujo</button>
        <button id="btn-labels" title="Mostrar siempre todas las etiquetas (o dejar que se oculten al alejar)"><i class="ri-price-tag-3-line"></i> Etiquetas</button>
        <select id="iso-layer" title="Ver una capa a la vez" style="display:none;padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;font-size:13px;cursor:pointer"></select>
        <button id="btn-shot" title="Descargar imagen del 3D"><i class="ri-camera-line"></i> Imagen</button>
        <span class="title">{{ $project->client->name ?? '' }} — {{ $project->name }}</span>
        <span class="badge">Doble clic: enfocar · hover: cable</span>
    </div>

    <div id="viewer"></div>

    <script>
        window.DIAGRAM = @json($project->canvas_json);
        window.DIAGRAM_META = @json(['id' => $project->id, 'name' => $project->name]);
    </script>
</body>

</html>
