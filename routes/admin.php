<?php

use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\DiagramAssemblerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('admin.dashboard');
})->name('dashboard');

/*
|--------------------------------------------------------------------------
| Clientes (CRUD gestionado por el componente Livewire ClientsManager)
|--------------------------------------------------------------------------
*/
Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');

/*
|--------------------------------------------------------------------------
| Administración — Usuarios y Roles/permisos (Fase 2 multiusuario)
|--------------------------------------------------------------------------
| Vistas contenedoras que montan componentes Livewire (UsersManager /
| RolesPermissions). El acceso se restringe por permiso; el rol super-admin
| pasa por el Gate::before (acceso total).
*/
Route::get('/users', function () {
    return view('admin.users.index');
})->middleware('can:usuarios.ver')->name('users.index');

Route::get('/roles', function () {
    return view('admin.roles.index');
})->middleware('can:roles.gestionar')->name('roles.index');

/*
|--------------------------------------------------------------------------
| Editor de Diagrama Vectorial (assembler)
|--------------------------------------------------------------------------
| Grupo bajo prefijo 'admin' y name 'admin.' (definido en bootstrap/app.php),
| middleware web + auth. Nombres finales: admin.assembler.*
|
| Fase 2: las acciones que crean/editan/eliminan se restringen por permiso
| (can:*). Ver el diagrama propio sigue gobernado por la propiedad (policy de
| Fase 1). El rol super-admin pasa por el Gate::before.
*/
Route::get('/assembler', [DiagramAssemblerController::class, 'index'])->name('assembler.index');
Route::get('/assembler/create', [DiagramAssemblerController::class, 'create'])->name('assembler.create');
Route::post('/assembler', [DiagramAssemblerController::class, 'store'])->middleware('can:diagramas.crear')->name('assembler.store');

Route::post('/assembler/custom-icon', [DiagramAssemblerController::class, 'uploadCustomIcon'])->middleware('can:imagenes.crear')->name('assembler.customIcon');
Route::post('/assembler/custom-icon/delete', [DiagramAssemblerController::class, 'deleteCustomIcon'])->middleware('can:imagenes.eliminar')->name('assembler.customIcon.delete');
Route::post('/assembler/custom-icon/rename', [DiagramAssemblerController::class, 'renameCustomIcon'])->middleware('can:imagenes.editar')->name('assembler.customIcon.rename');

Route::post('/assembler/shape-image', [DiagramAssemblerController::class, 'uploadShapeImage'])->middleware('can:shapes.crear')->name('assembler.shapeImage');
Route::post('/assembler/shape-template', [DiagramAssemblerController::class, 'saveShapeTemplate'])->middleware('can:shapes.crear')->name('assembler.shape.save');
Route::post('/assembler/shape-template/delete', [DiagramAssemblerController::class, 'deleteShapeTemplate'])->middleware('can:shapes.eliminar')->name('assembler.shape.delete');
Route::post('/assembler/shape-pack/export', [DiagramAssemblerController::class, 'exportShapeCategory'])->name('assembler.shape.export');
Route::post('/assembler/shape-pack/import', [DiagramAssemblerController::class, 'importShapePack'])->middleware('can:shapes.crear')->name('assembler.shape.import');

Route::get('/assembler/{project}/vectorial', [DiagramAssemblerController::class, 'vectorialEditor'])->name('assembler.vectorial');
Route::get('/assembler/{project}/iso', [DiagramAssemblerController::class, 'iso3d'])->name('assembler.iso');
Route::post('/assembler/{project}/presence', [DiagramAssemblerController::class, 'presence'])->name('assembler.presence');
Route::put('/assembler/{project}', [DiagramAssemblerController::class, 'update'])->middleware('can:diagramas.editar')->name('assembler.update');
Route::delete('/assembler/{project}', [DiagramAssemblerController::class, 'destroy'])->middleware('can:diagramas.eliminar')->name('assembler.destroy');
