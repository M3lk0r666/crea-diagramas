<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'logo_path', 'contact', 'phone', 'email', 'address'];

    /**
     * URL pública del logo (o null si no tiene).
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /**
     * Diagramas que pertenecen a este cliente.
     *
     * @return HasMany<DiagramProject>
     */
    public function diagramProjects(): HasMany
    {
        return $this->hasMany(DiagramProject::class);
    }
}
