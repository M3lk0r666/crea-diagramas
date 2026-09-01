<?php

namespace App\Providers;

use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fase 2 (Multiusuario) — Super Admin: acceso TOTAL por diseño. Concede
        // cualquier permiso/policy sin importar la matriz de roles. Es la red de
        // seguridad de la cuenta de último recurso (is_protected).
        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && $user->hasRole(PermissionCatalog::superRole())) {
                return true;
            }

            return null; // deja seguir la evaluación normal para el resto de roles.
        });

        // Aplica en runtime la configuración de correo guardada en BD (si la hay).
        \App\Support\MailConfig::apply();

        // W4.2 — correo de bienvenida al registrarse (respeta el toggle notify_register).
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Registered::class,
            fn ($event) => \App\Support\Notifier::welcome($event->user),
        );
    }
}
