<?php

namespace App\Livewire\Admin;

use App\Models\DiagramProject;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Fase 2b (Multiusuario) — Compartir un diagrama con otros usuarios.
 *
 * Modal embebido una sola vez en el listado de diagramas. Cada tarjeta abre el
 * modal con `Livewire.dispatch('diagram-share:open', { projectId })`. Solo el
 * dueño (o super-admin, vía Gate::before) puede gestionar accesos.
 */
class DiagramShare extends Component
{
    public bool $showModal = false;
    public ?int $projectId = null;
    public string $projectName = '';

    public ?int $newUserId = null;
    public string $newPermission = 'view';

    #[On('diagram-share:open')]
    public function open(int $projectId): void
    {
        $project = DiagramProject::findOrFail($projectId);
        Gate::authorize('share', $project); // dueño o super-admin.
        $this->projectId = $project->id;
        $this->projectName = $project->name;
        $this->newUserId = null;
        $this->newPermission = 'view';
        $this->showModal = true;
    }

    protected function project(): DiagramProject
    {
        $project = DiagramProject::with('sharedUsers')->findOrFail($this->projectId);
        Gate::authorize('share', $project);

        return $project;
    }

    public function add(): void
    {
        $this->validate([
            'newUserId' => ['required', 'integer', 'exists:users,id'],
            'newPermission' => ['required', 'in:view,edit'],
        ], [], ['newUserId' => 'usuario', 'newPermission' => 'permiso']);

        $project = $this->project();

        // No compartir con el propio dueño.
        if ((int) $this->newUserId === (int) $project->user_id) {
            $this->addError('newUserId', 'Ese usuario es el dueño del diagrama.');

            return;
        }

        $project->sharedUsers()->syncWithoutDetaching([
            $this->newUserId => ['permission' => $this->newPermission],
        ]);

        // W4.3 — aviso por correo al usuario compartido (respeta el toggle notify_share).
        \App\Support\Notifier::diagramShared($project, (int) $this->newUserId, $this->newPermission);

        $this->newUserId = null;
        $this->newPermission = 'view';
        session()->flash('share-status', 'Acceso agregado.');
    }

    public function setPermission(int $userId, string $permission): void
    {
        if (! in_array($permission, ['view', 'edit'], true)) {
            return;
        }
        $this->project()->sharedUsers()->updateExistingPivot($userId, ['permission' => $permission]);
    }

    public function remove(int $userId): void
    {
        $this->project()->sharedUsers()->detach($userId);
        session()->flash('share-status', 'Acceso quitado.');
    }

    public function close(): void
    {
        $this->showModal = false;
        $this->reset(['projectId', 'projectName', 'newUserId', 'newPermission']);
    }

    public function render()
    {
        $shares = collect();
        $candidates = collect();

        if ($this->showModal && $this->projectId) {
            $project = DiagramProject::with('sharedUsers')->find($this->projectId);
            if ($project) {
                $shares = $project->sharedUsers()->orderBy('name')->get();
                $exclude = $shares->pluck('id')->push($project->user_id)->all();
                $candidates = User::whereNotIn('id', $exclude)->orderBy('name')->get();
            }
        }

        return view('livewire.admin.diagram-share', compact('shares', 'candidates'));
    }
}
