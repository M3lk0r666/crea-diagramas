<?php

namespace App\Support;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Schema;

class MailConfig
{
    /**
     * Aplica en runtime la configuración de correo guardada en BD (si está
     * habilitada). Se llama en AppServiceProvider::boot(). Si la tabla no existe
     * o falla, no toca nada (el correo queda como en el .env).
     */
    public static function apply(): void
    {
        try {
            if (! Schema::hasTable('mail_settings')) {
                return;
            }
            $s = MailSetting::first();
            if (! $s || ! $s->enabled || ! $s->host) {
                return;
            }

            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $s->host,
                'mail.mailers.smtp.port' => $s->port ?: 587,
                'mail.mailers.smtp.username' => $s->username,
                'mail.mailers.smtp.password' => $s->password,
                'mail.mailers.smtp.encryption' => $s->encryption ?: 'tls',
                'mail.from.address' => $s->from_address ?: config('mail.from.address'),
                'mail.from.name' => $s->from_name ?: config('mail.from.name'),
            ]);
        } catch (\Throwable $e) {
            // Silencioso: si algo falla, se conserva la configuración del .env.
        }
    }
}
