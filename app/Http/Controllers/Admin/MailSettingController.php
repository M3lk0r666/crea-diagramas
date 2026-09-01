<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailSetting;
use App\Support\MailConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailSettingController extends Controller
{
    public function edit()
    {
        $s = MailSetting::current();

        return view('admin.settings.mail', compact('s'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'host' => 'nullable|string|max:255',
            'port' => 'nullable|integer|min:1|max:65535',
            'encryption' => 'nullable|in:tls,ssl',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'from_address' => 'nullable|email|max:255',
            'from_name' => 'nullable|string|max:255',
        ]);

        // Si el campo de contraseña viene vacío, conservar la actual.
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $s = MailSetting::current();
        $s->fill($data);
        $s->enabled = $request->boolean('enabled');
        $s->notify_register = $request->boolean('notify_register');
        $s->notify_share = $request->boolean('notify_share');
        $s->save();

        return back()->with('status', 'Configuración de correo guardada.');
    }

    public function test(Request $request): RedirectResponse
    {
        $request->validate(['test_email' => 'required|email']);

        // Aplica la config guardada (por si aún no se recacheó) y envía la prueba.
        MailConfig::apply();

        try {
            Mail::raw(
                "Este es un correo de prueba del Editor de Diagramas.\n\nSi lo recibiste, el SMTP está bien configurado.",
                function ($m) use ($request) {
                    $m->to($request->test_email)->subject('Prueba de correo — Editor de Diagramas');
                }
            );

            return back()->with('status', 'Correo de prueba enviado a '.$request->test_email.'.');
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo enviar: '.$e->getMessage());
        }
    }
}
