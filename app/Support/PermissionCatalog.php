<?php

namespace App\Support;

/**
 * Catálogo de permisos (Multiusuario · Fase 2).
 *
 * Lee config/permissions.php y expone helpers usados por el seeder, la pantalla
 * "Roles y permisos" y los checks de la app. Un solo lugar decide qué permisos
 * existen y sus valores por defecto por rol.
 */
class PermissionCatalog
{
    /** @return array<string,string> acciones (clave => etiqueta) */
    public static function actions(): array
    {
        return (array) config('permissions.actions', []);
    }

    /** @return array<string,string> módulos (clave => etiqueta) */
    public static function modules(): array
    {
        return (array) config('permissions.modules', []);
    }

    /** @return array<string,string> permisos especiales (clave => etiqueta) */
    public static function special(): array
    {
        return (array) config('permissions.special', []);
    }

    public static function superRole(): string
    {
        return (string) config('permissions.super_role', 'super-admin');
    }

    /** @return list<string> roles base (sin super-admin) */
    public static function baseRoles(): array
    {
        return array_keys((array) config('permissions.roles', []));
    }

    /**
     * Todos los nombres de permiso del sistema: módulo.acción + especiales.
     *
     * @return list<string>
     */
    public static function allPermissionNames(): array
    {
        $names = [];
        foreach (array_keys(self::modules()) as $module) {
            foreach (array_keys(self::actions()) as $action) {
                $names[] = "{$module}.{$action}";
            }
        }
        foreach (array_keys(self::special()) as $key) {
            $names[] = $key;
        }

        return array_values(array_unique($names));
    }

    /**
     * Permisos por defecto de un rol base. '*' en config = todos.
     *
     * @return list<string>
     */
    public static function defaultsFor(string $role): array
    {
        $def = config("permissions.roles.{$role}");
        if ($def === '*') {
            return self::allPermissionNames();
        }

        return is_array($def) ? array_values($def) : [];
    }
}
