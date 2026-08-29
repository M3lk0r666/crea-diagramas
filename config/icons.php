<?php

/*
|--------------------------------------------------------------------------
| Catálogo de íconos del editor
|--------------------------------------------------------------------------
| Los SVG viven en storage/app/public/media/{clave}.svg. La categoría se
| deriva del prefijo del nombre de archivo (lo anterior al primer "_"),
| p. ej. servidores_web-server.svg → categoría "servidores".
|
| - 'categories': etiqueta bonita y ORDEN de cada categoría (por slug).
| - 'overrides' : para los íconos que no siguen la convención (los 23
|                 originales) o cuando se quiera forzar categoría/nombre.
| - 'favorites' : categorías favoritas por defecto (el usuario las cambia
|                 con la estrella; se recuerdan en su navegador).
|
| Agregar un ícono nuevo: solo suelta el SVG en media con el nombre
| categoria_nombre.svg — aparece solo en la paleta.
*/

return [

    'categories' => [
        'switching' => 'Switching',
        'routing' => 'Routing',
        'seguridad' => 'Seguridad',
        'wireless' => 'Inalámbrico',
        'servidores' => 'Servidores',
        'storage' => 'Almacenamiento',
        'virtualizacion' => 'Virtualización',
        'datafabric' => 'Data Fabric',
        'conectividad' => 'Conectividad',
        'internet' => 'Internet / WAN',
        'servicios' => 'Servicios',
        'telefonia' => 'Telefonía',
        'videovigilancia' => 'Videovigilancia',
        'clients' => 'Clientes / Usuarios',
        'iots' => 'IoT',
        'energia' => 'Energía',
        'infrafisica' => 'Infraestructura física',
        'elelogicos' => 'Elementos lógicos',
        'monitoreo' => 'Monitoreo',
        'vpn' => 'VPN',
    ],

    'overrides' => [
        // Switches (originales)
        'core_switch' => ['switching', 'Core'],
        'backbone_switch' => ['switching', 'Backbone'],
        'dist_switch' => ['switching', 'Distribución'],
        'access_switch' => ['switching', 'Acceso'],
        'stack_switch' => ['switching', 'Stack'],
        'switch_stack' => ['switching', 'Switch Stack'],
        // Red y seguridad
        'router' => ['routing', 'Router'],
        'firewall' => ['seguridad', 'Firewall'],
        'load_balancer' => ['seguridad', 'Balanceador'],
        'vpn_conector' => ['vpn', 'Conector VPN'],
        'internet' => ['internet', 'Internet'],
        'network_cloud' => ['internet', 'Nube de red'],
        // Inalámbrico
        'ap' => ['wireless', 'Access Point'],
        'wireless_controler' => ['wireless', 'Controlador WiFi'],
        'modem' => ['conectividad', 'Módem'],
        // Servidores y dispositivos
        'server_rack' => ['servidores', 'Server Rack'],
        'server_torre' => ['servidores', 'Servidor Torre'],
        'storage' => ['storage', 'Storage'],
        'ip_phone' => ['telefonia', 'Teléfono IP'],
        'pc_desktop' => ['clients', 'PC Desktop'],
        'laptop' => ['clients', 'Laptop'],
        'printer' => ['clients', 'Impresora'],
        'security_camera' => ['videovigilancia', 'Cámara'],
    ],

    'favorites' => ['switching', 'routing', 'seguridad', 'wireless', 'servidores'],
];
