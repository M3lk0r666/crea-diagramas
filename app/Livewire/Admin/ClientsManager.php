<?php

namespace App\Livewire\Admin;

use App\Models\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ClientsManager extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    // Formulario crear/editar
    public bool $showForm = false;
    public bool $editing = false;
    public ?int $clientId = null;
    public string $name = '';
    public ?string $description = '';

    // Datos para el cajetín (encabezado al exportar)
    public ?string $contact = '';
    public ?string $phone = '';
    public ?string $email = '';
    public ?string $address = '';

    // Logo
    public $logo = null;           // archivo temporal recién subido
    public ?string $logoPath = null; // ruta ya guardada (al editar)
    public bool $removeLogo = false;

    // Confirmación de borrado
    public bool $confirmingDelete = false;
    public ?int $deleteId = null;
    public string $deleteName = '';
    public int $deleteCount = 0;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('clients', 'name')->ignore($this->clientId)],
            'description' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'El nombre del cliente es obligatorio.',
            'name.max' => 'El nombre no puede superar los 120 caracteres.',
            'name.unique' => 'Ya existe un cliente con ese nombre.',
            'description.max' => 'La descripción no puede superar los 255 caracteres.',
            'email.email' => 'El correo del cliente no es válido.',
            'logo.mimes' => 'El logo debe ser una imagen PNG, JPG o WEBP.',
            'logo.max' => 'El logo no puede superar los 2 MB.',
        ];
    }

    public function create(): void
    {
        abort_unless(Auth::user()->can('clientes.crear'), 403);
        $this->reset(['clientId', 'name', 'description', 'contact', 'phone', 'email', 'address', 'logo', 'logoPath', 'removeLogo']);
        $this->editing = false;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        abort_unless(Auth::user()->can('clientes.editar'), 403);
        $client = Client::findOrFail($id);
        $this->clientId = $client->id;
        $this->name = $client->name;
        $this->description = $client->description;
        $this->contact = $client->contact;
        $this->phone = $client->phone;
        $this->email = $client->email;
        $this->address = $client->address;
        $this->logoPath = $client->logo_path;
        $this->logo = null;
        $this->removeLogo = false;
        $this->editing = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function removeLogo(): void
    {
        $this->logo = null;
        $this->removeLogo = true;
    }

    public function save(): void
    {
        abort_unless(Auth::user()->can($this->editing ? 'clientes.editar' : 'clientes.crear'), 403);
        $this->validate();

        // Resolver la ruta final del logo
        $path = $this->logoPath;
        if ($this->removeLogo && $path) {
            Storage::disk('public')->delete($path);
            $path = null;
        }
        if ($this->logo) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            $path = $this->logo->store('clients', 'public');
        }

        $payload = [
            'name' => $this->name,
            'description' => $this->description,
            'contact' => $this->contact,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'logo_path' => $path,
        ];

        if ($this->editing && $this->clientId) {
            Client::findOrFail($this->clientId)->update($payload);
            session()->flash('status', 'Cliente actualizado correctamente.');
        } else {
            Client::create($payload);
            session()->flash('status', 'Cliente creado correctamente.');
        }

        $this->showForm = false;
        $this->reset(['clientId', 'name', 'description', 'contact', 'phone', 'email', 'address', 'editing', 'logo', 'logoPath', 'removeLogo']);
    }

    public function confirmDelete(int $id): void
    {
        abort_unless(Auth::user()->can('clientes.eliminar'), 403);
        $client = Client::withCount('diagramProjects')->findOrFail($id);
        $this->deleteId = $client->id;
        $this->deleteName = $client->name;
        $this->deleteCount = $client->diagram_projects_count;
        $this->confirmingDelete = true;
    }

    public function delete(): void
    {
        abort_unless(Auth::user()->can('clientes.eliminar'), 403);
        if ($this->deleteId) {
            $client = Client::find($this->deleteId);
            if ($client) {
                if ($client->logo_path) {
                    Storage::disk('public')->delete($client->logo_path);
                }
                $client->delete();
            }
            session()->flash('status', 'Cliente eliminado correctamente.');
        }

        $this->confirmingDelete = false;
        $this->reset(['deleteId', 'deleteName', 'deleteCount']);
    }

    public function render()
    {
        $clients = Client::withCount('diagramProjects')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('description', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.clients-manager', compact('clients'));
    }
}
