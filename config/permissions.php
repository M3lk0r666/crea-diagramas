<?php

/*
|--------------------------------------------------------------------------
| Catálogo de permisos (Multiusuario · Fase 2)
|--------------------------------------------------------------------------
| Fuente ÚNICA de la taxonomía de permisos del editor de diagramas. La usan:
|   - RoleSeeder (crea los permisos y los asigna por rol).
|   - La pantalla "Roles y permisos" (dibuja la matriz módulo×acción + especiales).
|   - Los checks de la app (can:'diagramas.crear', etc.).
|
| Convención de nombre de permiso:  "{modulo}.{accion}"  (p.ej. diagramas.crear)
| Los permisos especiales llevan su nombre completo tal cual (clave => etiqueta).
|
| NOTA: el rol "super-admin" NO depende de esta matriz: un Gate::before le concede
| todo (ver AppServiceProvider). Aquí sólo se definen los permisos configurables.
*/

return [

    // Acciones estándar por módulo (columnas de la matriz).
    'actions' => [
        'ver'      => 'Ver',
        'crear'    => 'Crear',
        'editar'   => 'Editar',
        'eliminar' => 'Eliminar',
    ],

    // Módulos del sistema (filas de la matriz). Adaptados a ESTE editor de
    // diagramas (no al portal de inventario).
    'modules' => [
        'diagramas' => 'Diagramas',
        'clientes'  => 'Clientes',
        'shapes'    => 'Shapes (plantillas)',
        'imagenes'  => 'Imágenes personalizadas',
        'usuarios'  => 'Usuarios',
    ],

    // Permisos especiales (no encajan en el módulo×acción). clave => etiqueta.
    'special' => [
        'diagramas.exportar' => 'Exportar diagramas (PNG/PDF/HTML)',
        'diagramas.compartir' => 'Compartir diagramas',
        'diagramas.ver_todos' => 'Ver todos los diagramas (de cualquier usuario)',
        'roles.gestionar'    => 'Gestionar roles y permisos',
    ],

    // Roles base del sistema (además de super-admin, que es especial).
    // clave(role) => permisos por defecto ('*' = todos los del catálogo).
    // Estos defaults se aplican al sembrar; luego se editan desde la matriz.
    'roles' => [
        'admin' => '*', // acceso total configurable (a diferencia de super-admin).
        'editor' => [
            'diagramas.ver', 'diagramas.crear', 'diagramas.editar', 'diagramas.eliminar',
            'clientes.ver',
            'shapes.ver', 'shapes.crear', 'shapes.editar', 'shapes.eliminar',
            'imagenes.ver', 'imagenes.crear', 'imagenes.editar', 'imagenes.eliminar',
            'diagramas.exportar', 'diagramas.compartir',
        ],
        'lector' => [
            'diagramas.ver', 'clientes.ver', 'shapes.ver', 'imagenes.ver',
            'diagramas.exportar',
        ],
    ],

    // El rol protegido de último recurso: acceso total, cuenta no borrable.
    'super_role' => 'super-admin',
];
