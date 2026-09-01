<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use HasRoles; // spatie/laravel-permission: roles admin/editor/lector (Fase 1b/2)
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * Envía el correo de restablecimiento de contraseña con la plantilla ejecutiva
     * del portal (en vez de la notificación por defecto de Laravel). W4.
     */
    public function sendPasswordResetNotification($token): void
    {
        $url = route('password.reset', ['token' => $token, 'email' => $this->getEmailForPasswordReset()]);
        \Illuminate\Support\Facades\Mail::to($this->getEmailForPasswordReset())
            ->send(new \App\Mail\ResetPasswordMail($url));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_protected',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_protected' => 'boolean',
        ];
    }

    /**
     * Diagramas de los que este usuario es dueño (Fase 1 multiusuario).
     *
     * @return HasMany<DiagramProject>
     */
    public function diagramProjects(): HasMany
    {
        return $this->hasMany(DiagramProject::class);
    }

    /**
     * Diagramas COMPARTIDOS con este usuario (Fase 2b). El pivote lleva
     * `permission` = 'view' | 'edit'.
     *
     * @return BelongsToMany<DiagramProject>
     */
    public function sharedDiagramProjects(): BelongsToMany
    {
        return $this->belongsToMany(DiagramProject::class, 'diagram_project_user')
            ->withPivot('permission')
            ->withTimestamps();
    }
}
