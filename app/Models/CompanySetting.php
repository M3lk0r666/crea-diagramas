<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CompanySetting extends Model
{
    protected $guarded = [];

    /** Fila única de datos de la empresa. */
    public static function current(): self
    {
        return static::firstOrCreate([], []);
    }

    /** URL pública del logo (o null). */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }
}
