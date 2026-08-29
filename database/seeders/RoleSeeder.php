<?php

namespace Database\Seeders;

use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Fase 2 (Multiusuario) — Roles + permisos (NO crea usuarios).
 *
 * Idempotente y NO interactivo (apto para deploy/CI). Crea:
 *   - Todos los permisos del catálogo (config/permissions.php).
 *   - Roles: super-admin (acceso total vía Gate::before, sin permisos asignados),
 *     admin, editor, lector, con sus permisos por defecto (editables luego en la
 *     matriz "Roles y permisos").
 *
 * La cuenta Super Admin se crea aparte, en el deploy, con:
 *   php artisan app:create-super-admin   (pregunta correo + contraseña)
 *
 * Correr:  php artisan db:seed --class=RoleSeeder   (luego permission:cache-reset)
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1) Permisos del catálogo.
        foreach (PermissionCatalog::allPermissionNames() as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // 2) Super-admin (sin permisos: Gate::before le concede todo).
        Role::firstOrCreate(['name' => PermissionCatalog::superRole(), 'guard_name' => 'web']);

        // 3) Roles base + defaults (sin pisar ajustes previos del admin).
        foreach (PermissionCatalog::baseRoles() as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            if ($role->permissions()->count() === 0) {
                $role->syncPermissions(PermissionCatalog::defaultsFor($roleName));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Roles y permisos listos. Crea el Super Admin con: php artisan app:create-super-admin');
    }
}
