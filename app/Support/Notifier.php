<?php

namespace App\Support;

use App\Mail\DiagramSharedMail;
use App\Mail\WelcomeMail;
use App\Models\DiagramProject;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Envío de correos transaccionales, respetando los toggles de configuración
 * (Administración → Correo). Todo va en try/catch: un fallo de correo nunca
 * debe romper el registro ni el compartir.
 */
class Notifier
{
    protected static function settings(): ?MailSetting
    {
        try {
            return Schema::hasTable('mail_settings') ? MailSetting::first() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Correo de bienvenida al registrarse (si está habilitado). */
    public static function welcome(User $user): void
    {
        $s = static::settings();
        if (! $s || ! $s->enabled || ! $s->notify_register) {
            return;
        }
        try {
            Mail::to($user->email)->send(new WelcomeMail($user->name, route('login')));
        } catch (\Throwable $e) {
            // silencioso
        }
    }

    /** Aviso al usuario con quien se compartió un diagrama (si está habilitado). */
    public static function diagramShared(DiagramProject $project, int $userId, string $permission): void
    {
        $s = static::settings();
        if (! $s || ! $s->enabled || ! $s->notify_share) {
            return;
        }
        $user = User::find($userId);
        if (! $user) {
            return;
        }
        try {
            $by = auth()->user()?->name ?? 'Un usuario';
            $url = route('admin.assembler.vectorial', $project);
            Mail::to($user->email)->send(new DiagramSharedMail($by, $project->name, $permission, $url));
        } catch (\Throwable $e) {
            // silencioso
        }
    }
}
