<?php

namespace App\Livewire\Admin;

use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Fase 2 (Multiusuario) — Roles y permisos.
 *
 * Matriz módulo×(ver/crear/editar/eliminar) + permisos especiales, por rol.
 * El rol super-admin es de solo lectura: un Gate::before le concede todo, así
 * que la matriz no lo limita (se muestra todo marcado e inhabilitado).
 */
class RolesPermissions extends Component
{
    public string $roleName = '';

    /** @var array<string,array<string,bool>> grid[modulo][accion] = bool */
    public array $grid = [];

    /**
     * Permisos especiales por ÍNDICE (no por clave): las claves llevan punto
     * (p.ej. "diagramas.exportar") y Livewire interpretaría el punto como ruta
     * anidada en wire:model. Se enlaza special.{i} y se mapea al guardar.
     *
     * @var array<int,bool>
     */
    public array $special = [];

    /** @return list<string> claves reales de permisos especiales, en orden. */
    protected function specialKeys(): array
    {
        return array_keys(PermissionCatalog::special());
    }

    public function mount(): void
    {
        abort_unless(Auth::user()->can('roles.gestionar'), 403);
        $roles = $this->roleNames();
        // Arranca en el primer rol editable (no super-admin) si existe.
        $this->roleName = collect($roles)->first(fn ($r) => $r !== PermissionCatalog::superRole())
            ?? ($roles[0] ?? '');
        $this->loadGrid();
    }

    /** @return list<string> */
    protected function roleNames(): array
    {
        return Role::orderByRaw("name = '" . PermissionCatalog::superRole() . "' desc")
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    public function isSuper(): bool
    {
        return $this->roleName === PermissionCatalog::superRole();
    }

    public function updatedRoleName(): void
    {
        $this->loadGrid();
    }

    protected function loadGrid(): void
    {
        $modules = array_keys(PermissionCatalog::modules());
        $actions = array_keys(PermissionCatalog::actions());
        $super = $this->isSuper();

        $current = [];
        if (! $super && $this->roleName !== '') {
            $role = Role::where('name', $this->roleName)->first();
            $current = $role ? $role->permissions->pluck('name')->all() : [];
        }
        $has = fn (string $name) => $super || in_array($name, $current, true);

        $grid = [];
        foreach ($modules as $m) {
            foreach ($actions as $a) {
                $grid[$m][$a] = $has("{$m}.{$a}");
            }
        }
        $this->grid = $grid;

        $special = [];
        foreach ($this->specialKeys() as $i => $key) {
            $special[$i] = $has($key);
        }
        $this->special = $special;
    }

    public function save(): void
    {
        abort_unless(Auth::user()->can('roles.gestionar'), 403);

        if ($this->isSuper()) {
            session()->flash('error', 'El rol super-admin tiene acceso total por diseño; la matriz no lo modifica.');

            return;
        }

        $role = Role::where('name', $this->roleName)->first();
        if (! $role) {
            session()->flash('error', 'El rol seleccionado no existe.');

            return;
        }

        $valid = PermissionCatalog::allPermissionNames();
        $selected = [];
        foreach ($this->grid as $module => $actions) {
            foreach ($actions as $action => $on) {
                if ($on) {
                    $selected[] = "{$module}.{$action}";
                }
            }
        }
        $keys = $this->specialKeys();
        foreach ($this->special as $i => $on) {
            if ($on && isset($keys[$i])) {
                $selected[] = $keys[$i];
            }
        }
        $selected = array_values(array_intersect($selected, $valid));

        $role->syncPermissions($selected);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        session()->flash('status', 'Permisos del rol «' . ucwords(str_replace('-', ' ', $this->roleName)) . '» guardados.');
    }

    public function render()
    {
        return view('livewire.admin.roles-permissions', [
            'roles' => $this->roleNames(),
            'moduleDefs' => PermissionCatalog::modules(),
            'actionDefs' => PermissionCatalog::actions(),
            'specialDefs' => PermissionCatalog::special(),
            'super' => $this->isSuper(),
        ]);
    }
}
