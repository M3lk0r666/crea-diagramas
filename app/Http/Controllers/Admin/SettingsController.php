<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\MailSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /** Página de Configuración con pestañas: Empresa + Correo (SMTP). */
    public function index()
    {
        $company = CompanySetting::current();
        $s = MailSetting::current();

        return view('admin.settings.index', compact('company', 's'));
    }

    /** Guarda los datos de la empresa (pestaña Empresa). */
    public function updateCompany(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'nullable|string|max:150',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:2048',
        ]);

        $company = CompanySetting::current();
        $company->name = $request->input('name');

        if ($request->hasFile('logo')) {
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }
            $company->logo_path = $request->file('logo')->store('company', 'public');
        }
        $company->save();

        return back()->with('status', 'Datos de la empresa guardados.')->with('tab', 'empresa');
    }
}
