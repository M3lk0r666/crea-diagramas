<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

/**
 * Fase 2 (Multiusuario) — Gestión de usuarios (Administración → Usuarios).
 *
 * Lista/crea/edita/borra cuentas y asigna su rol. Reglas de protección:
 *   - La cuenta super-admin (is_protected) NO se puede borrar ni degradar.
 *   - Nadie se puede borrar a sí mismo.
 *   - El rol super-admin NO es asignable desde la UI (es el de último recurso).
 */
class UsersManager extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public bool $showForm = false;
    public bool $editing = false;
    public ?int $userId = null;

    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $role = '';

    public bool $confirmingDelete = false;
    public ?int $deleteId = null;
    public string $deleteName = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /** Roles asignables desde la UI (todos menos el super-admin protegido). */
    protected function assignableRoles(): array
    {
        return Role::where('name', '!=', PermissionCatalog::superRole())
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    protected function rules(): array
    {
        // Al editar la cuenta protegida (super-admin) no se valida el rol: no se cambia.
        $editingProtected = $this->editing && $this->userId
            && (bool) optional(User::find($this->userId))->is_protected;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => $this->editing ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
            'role' => $editingProtected ? ['nullable'] : ['required', Rule::in($this->assignableRoles())],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'El correo no tiene un formato válido.',
            'email.unique' => 'Ya existe un usuario con ese correo.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'role.required' => 'Debes seleccionar un rol.',
            'role.in' => 'El rol seleccionado no es válido.',
        ];
    }

    public function create(): void
    {
        abort_unless(Auth::user()->can('usuarios.crear'), 403);
        $this->reset(['userId', 'name', 'email', 'password', 'role']);
        $this->editing = false;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        abort_unless(Auth::user()->can('usuarios.editar'), 403);
        $user = User::findOrFail($id);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->role = $user->roles->pluck('name')->first() ?? '';
        $this->editing = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        abort_unless(Auth::user()->can($this->editing ? 'usuarios.editar' : 'usuarios.crear'), 403);
        $data = $this->validate();

        if ($this->editing && $this->userId) {
            $user = User::findOrFail($this->userId);
            $user->name = $data['name'];
            $user->email = $data['email'];
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();

            // Los usuarios protegidos (super-admin) conservan su rol; no se degradan.
            if (! $user->is_protected) {
                $user->syncRoles([$data['role']]);
            }
            session()->flash('status', 'Usuario actualizado correctamente.');
        } else {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->syncRoles([$data['role']]);
            session()->flash('status', 'Usuario creado correctamente.');
        }

        $this->showForm = false;
        $this->reset(['userId', 'name', 'email', 'password', 'role', 'editing']);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(Auth::user()->can('usuarios.eliminar'), 403);
        $user = User::findOrFail($id);
        if ($user->is_protected || $user->id === Auth::id()) {
            session()->flash('error', $user->is_protected
                ? 'La cuenta super-admin está protegida y no se puede eliminar.'
                : 'No puedes eliminar tu propia cuenta.');

            return;
        }
        $this->deleteId = $user->id;
        $this->deleteName = $user->name;
        $this->confirmingDelete = true;
    }

    public function delete(): void
    {
        abort_unless(Auth::user()->can('usuarios.eliminar'), 403);
        if ($this->deleteId) {
            $user = User::find($this->deleteId);
            if ($user && ! $user->is_protected && $user->id !== Auth::id()) {
                $user->delete();
                session()->flash('status', 'Usuario eliminado correctamente.');
            }
        }
        $this->confirmingDelete = false;
        $this->reset(['deleteId', 'deleteName']);
    }

    public function render()
    {
        $users = User::with('roles')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.users-manager', [
            'users' => $users,
            'roles' => $this->assignableRoles(),
        ]);
    }
}
