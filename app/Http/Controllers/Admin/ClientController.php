<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ClientController extends Controller
{
    /**
     * Muestra la página de clientes. El CRUD (listado en vivo, búsqueda,
     * alta/edición y borrado) lo maneja el componente Livewire
     * App\Livewire\Admin\ClientsManager embebido en la vista.
     */
    public function index(): View
    {
        return view('admin.clients.index');
    }
}
