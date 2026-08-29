<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DiagramProject extends Model
{
    protected $fillable = ['client_id', 'user_id', 'name', 'type', 'canvas_json', 'version'];

    protected $casts = ['canvas_json' => 'array'];

    /**
     * Cliente al que pertenece el diagrama (catálogo compartido de la empresa).
     *
     * @return BelongsTo<Client, DiagramProject>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Usuario dueño del diagrama (Fase 1 multiusuario).
     *
     * @return BelongsTo<User, DiagramProject>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Usuarios con los que se ha COMPARTIDO el diagrama (Fase 2b).
     * El pivote lleva `permission` = 'view' | 'edit'.
     *
     * @return BelongsToMany<User>
     */
    public function sharedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'diagram_project_user')
            ->withPivot('permission')
            ->withTimestamps();
    }

    /**
     * Permiso de compartición para un usuario dado ('view' | 'edit'), o null si
     * no lo tiene compartido. Usa la relación cargada si está disponible.
     */
    public function sharePermissionFor(User $user): ?string
    {
        if ($this->relationLoaded('sharedUsers')) {
            $match = $this->sharedUsers->firstWhere('id', $user->id);

            return $match?->pivot?->permission;
        }

        $match = $this->sharedUsers()->where('users.id', $user->id)->first();

        return $match?->pivot?->permission;
    }
}
