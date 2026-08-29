<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // AuthorizesRequests habilita $this->authorize() en los controladores hijos
    // (usado por las policies de Fase 1 multiusuario: DiagramProjectPolicy).
    use AuthorizesRequests;
}
