<?php

namespace App\Policies;

use App\Models\DiagramProject;
use App\Models\User;

/**
 * Multiusuario — Autorización de proyectos.
 *
 * Fase 1: dueño (user_id).
 * Fase 2b: + compartición (pivote view/edit) y "ver todos" (permiso
 * diagramas.ver_todos, típico de admin). El rol super-admin pasa por un
 * Gate::before (acceso total), así que aquí no hace falta contemplarlo.
 *
 * Laravel 12 auto-descubre esta policy por convención de nombres.
 */
class DiagramProjectPolicy
{
    /** Dueño del proyecto. */
    protected function owns(User $user, DiagramProject $project): bool
    {
        return $project->user_id !== null && $project->user_id === $user->id;
    }

    /** Ver: dueño, o quien tiene "ver todos", o con quien se compartió (view/edit). */
    public function view(User $user, DiagramProject $project): bool
    {
        return $this->owns($user, $project)
            || $user->can('diagramas.ver_todos')
            || $project->sharePermissionFor($user) !== null;
    }

    /** Editar/guardar: dueño, o compartido con permiso 'edit'. */
    public function update(User $user, DiagramProject $project): bool
    {
        return $this->owns($user, $project)
            || $project->sharePermissionFor($user) === 'edit';
    }

    /** Eliminar: solo el dueño (super-admin pasa por el Gate::before). */
    public function delete(User $user, DiagramProject $project): bool
    {
        return $this->owns($user, $project);
    }

    /** Compartir/gestionar accesos: solo el dueño (super-admin por Gate::before). */
    public function share(User $user, DiagramProject $project): bool
    {
        return $this->owns($user, $project);
    }
}
