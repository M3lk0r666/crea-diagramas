<?php

/*
|--------------------------------------------------------------------------
| Plantillas de "Shapes" (equipos genéricos, sin marcas) del editor
|--------------------------------------------------------------------------
| A1 (docs/PLAN-SHAPES-DINAMICOS.md): las plantillas dejan de estar
| hardcodeadas en resources/js/network-editor/shapes.js y se sirven como
| DATOS desde aquí. El Blade las expone en window.NE.boot.shapeTemplates y
| el módulo shapes.js las hidrata (usando estas 7 como "semilla" por defecto
| si el archivo no existiera → retrocompatible).
|
| Estructura de cada plantilla (idéntica a la que consume shapes.js):
|   'id'          string  clave estable (no cambiar: rompería diagramas)
|   'label'       string  nombre visible en la paleta / menús
|   'shortLabel'  string  nombre por defecto al insertar en el lienzo
|   'aspect'      string  'variable' = se redimensiona (Fase B)
|   'body'        {w,h,fill,stroke,radius}  cuerpo redimensionable
|   'accent'      string  color de la franja superior (distingue el tipo)
|   'decor'       {portRows,portCount,...}  "look" decorativo de puertos
|                 (stack: members, portsPerMember, portRowsPerMember)
|   'port'        {fill,stroke,radius}      estilo de los rectangulitos-puerto
|   'labelStyle'  {fill}                    color del texto del nombre
|   'connectionPoints' array  []=autogenerados sobre la fila (Fase D)
|   'allowFloating'    bool   permite conexiones flotantes (bajo demanda)
|
| Agregar una plantilla: copia un bloque, cambia 'id' (único) y sus valores.
| Tras editar en producción con caché de config: php artisan config:clear.
*/

return [

    'templates' => [

        'switch-24' => [
            'id' => 'switch-24',
            'label' => 'Switch 24 puertos',
            'shortLabel' => 'Switch 24',
            'aspect' => 'variable',
            'body' => ['w' => 300, 'h' => 74, 'fill' => '#1f2937', 'stroke' => '#0b1220', 'radius' => 8],
            'accent' => '#14b8a6',
            'decor' => ['portRows' => 2, 'portCount' => 24, 'portsAsDrawing' => true],
            'port' => ['fill' => '#0b1a2b', 'stroke' => '#38bdf8', 'radius' => 2],
            'labelStyle' => ['fill' => '#0f172a'],
            'connectionPoints' => [],
            'allowFloating' => true,
        ],

        'switch-48' => [
            'id' => 'switch-48',
            'label' => 'Switch 48 puertos',
            'shortLabel' => 'Switch 48',
            'aspect' => 'variable',
            'body' => ['w' => 460, 'h' => 74, 'fill' => '#111827', 'stroke' => '#0b1220', 'radius' => 8],
            'accent' => '#6366f1',
            'decor' => ['portRows' => 2, 'portCount' => 48, 'portsAsDrawing' => true],
            'port' => ['fill' => '#0b1a2b', 'stroke' => '#818cf8', 'radius' => 2],
            'labelStyle' => ['fill' => '#0f172a'],
            'connectionPoints' => [],
            'allowFloating' => true,
        ],

        'router' => [
            'id' => 'router',
            'label' => 'Router',
            'shortLabel' => 'Router',
            'aspect' => 'variable',
            'body' => ['w' => 220, 'h' => 62, 'fill' => '#0f3d2e', 'stroke' => '#0b1220', 'radius' => 8],
            'accent' => '#22c55e',
            'decor' => ['portRows' => 1, 'portCount' => 4],
            'port' => ['fill' => '#0b2a1e', 'stroke' => '#22c55e', 'radius' => 2],
            'labelStyle' => ['fill' => '#0f172a'],
            'connectionPoints' => [],
            'allowFloating' => true,
        ],

        'firewall' => [
            'id' => 'firewall',
            'label' => 'Firewall',
            'shortLabel' => 'Firewall',
            'aspect' => 'variable',
            'body' => ['w' => 250, 'h' => 62, 'fill' => '#3b0d0d', 'stroke' => '#1f0808', 'radius' => 8],
            'accent' => '#ef4444',
            'decor' => ['portRows' => 1, 'portCount' => 6],
            'port' => ['fill' => '#2a0b0b', 'stroke' => '#f87171', 'radius' => 2],
            'labelStyle' => ['fill' => '#0f172a'],
            'connectionPoints' => [],
            'allowFloating' => true,
        ],

        'patch-panel' => [
            'id' => 'patch-panel',
            'label' => 'Patch panel 24',
            'shortLabel' => 'Patch 24',
            'aspect' => 'variable',
            'body' => ['w' => 470, 'h' => 50, 'fill' => '#334155', 'stroke' => '#1e293b', 'radius' => 5],
            'accent' => '#94a3b8',
            'decor' => ['portRows' => 1, 'portCount' => 24],
            'port' => ['fill' => '#0f172a', 'stroke' => '#cbd5e1', 'radius' => 1.5],
            'labelStyle' => ['fill' => '#0f172a'],
            'connectionPoints' => [],
            'allowFloating' => true,
        ],

        // AP dibujado como imagen (SVG con 4 antenas + 2 puertos RJ45). Los 2 puntos de
        // conexión (convención centrada −0.5..+0.5) caen sobre los puertos del SVG.
        'access-point' => [
            'id' => 'access-point',
            'label' => 'Access Point',
            'shortLabel' => 'AP',
            'aspect' => 'variable',
            'render' => 'image',
            // Ruta RELATIVA a storage/app/public (el controlador la resuelve con asset()
            // en tiempo de request; NO usar asset() aquí: rompe artisan/CLI, que no tiene Request).
            'image' => ['url' => 'media/shapes/access-point.svg', 'naturalW' => 440, 'naturalH' => 300],
            'body' => ['w' => 150, 'h' => 102],
            'labelStyle' => ['fill' => '#0f172a'],
            'connectionPoints' => [
                ['id' => 'eth0', 'rx' => -0.057, 'ry' => 0.36],
                ['id' => 'eth1', 'rx' => 0.057, 'ry' => 0.36],
            ],
            'allowFloating' => true,
        ],

        'switch-stack' => [
            'id' => 'switch-stack',
            'label' => 'Switch en stack (3)',
            'shortLabel' => 'Stack',
            'aspect' => 'variable',
            'body' => ['w' => 360, 'h' => 120, 'fill' => '#111827', 'stroke' => '#0b1220', 'radius' => 8],
            'accent' => '#7c3aed',
            'decor' => ['members' => 3, 'portsPerMember' => 12, 'portRowsPerMember' => 1, 'portRows' => 1, 'portCount' => 36],
            'port' => ['fill' => '#160a2b', 'stroke' => '#a78bfa', 'radius' => 2],
            'labelStyle' => ['fill' => '#0f172a'],
            'connectionPoints' => [],
            'allowFloating' => true,
        ],

    ],
];
