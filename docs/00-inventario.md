# 00 — Inventario de archivos — Editor de Diagrama Vectorial

> Auditoría de solo lectura. Fecha: 2026-08-01.  
> Módulo autónomo: cliente → diagrama → canvas vectorial.

---

## Backend

| Ruta | Tipo | Propósito | Líneas aprox. |
|---|---|---|---|
| `app/Http/Controllers/Admin/DiagramAssemblerController.php` | Controller | CRUD de proyectos de diagrama + guardado de canvas | ~120 |
| `app/Models/DiagramProject.php` | Model | Tabla `diagram_projects`; cast `canvas_json` → array; BelongsTo Client | ~20 |
| `database/migrations/XXXX_create_diagram_projects_table.php` | Migration | Crea tabla `diagram_projects` con `client_id` FK, `name`, `type`, `canvas_json` | ~25 |

## Frontend — Vistas Blade

| Ruta | Tipo | Propósito | Líneas aprox. |
|---|---|---|---|
| `resources/views/admin/assembler/index.blade.php` | Blade (x-admin-layout) | Listado paginado de diagramas agrupados por cliente | ~100 |
| `resources/views/admin/assembler/create.blade.php` | Blade (x-admin-layout) | Formulario: seleccionar cliente + nombre del área/sitio | ~80 |
| `resources/views/admin/assembler/vectorial.blade.php` | **Blade standalone** | **Editor principal**: paleta de íconos SVG, canvas Fabric.js, herramientas de conexión, tablas VLAN, info boxes, exportación | ~1481 |

## Assets SVG — Iconos de red

Ubicación: `storage/app/public/media/` (23 archivos SVG estáticos).  
URL pública: `/storage/media/{nombre}.svg` (requiere `php artisan storage:link`).

Organizados en el sidebar por categoría:

| Categoría | Íconos |
|---|---|
| SWITCHES | core_switch, backbone_switch, dist_switch, access_switch, stack_switch, switch_stack |
| RED Y SEGURIDAD | router, firewall, load_balancer, vpn_conector, internet, network_cloud |
| INALÁMBRICO | ap, wireless_controler, modem |
| SERVIDORES Y DISPOSITIVOS | server_rack, server_torre, storage, ip_phone, pc_desktop, laptop, printer, security_camera |

## Modelo relacionado

| Modelo | Tabla | Relación |
|---|---|---|
| `App\Models\Client` | `clients` | FK requerida en `diagram_projects.client_id`; cada diagrama pertenece a un cliente |

## Dependencias externas

| Librería | Versión | Carga | Uso |
|---|---|---|---|
| Fabric.js | 5.3.1 | CDN (vectorial.blade.php) | Motor de canvas: nodos, líneas, grupos, exportación |
| Tailwind CSS | vía CDN | CDN (vectorial.blade.php) | Estilos de toolbar y paneles del editor |
| Remix Icon | vía CDN | CDN (vectorial.blade.php) | Iconografía de botones y UI |
