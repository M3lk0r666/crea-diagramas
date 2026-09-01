<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'enabled' => 'boolean',
        'notify_register' => 'boolean',
        'notify_share' => 'boolean',
        'port' => 'integer',
        'password' => 'encrypted', // se guarda cifrada; se descifra al leer
    ];

    /** Fila única de configuración (la crea si no existe). */
    public static function current(): self
    {
        return static::firstOrCreate([], []);
    }
}
