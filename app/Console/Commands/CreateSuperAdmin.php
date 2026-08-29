<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Fase 2 (Multiusuario) — Alta/recuperación del Super Admin protegido.
 *
 * Paso de DEPLOY: crea (o actualiza) la cuenta super-admin de último recurso
 * preguntando el correo y la contraseña en la terminal. La cuenta queda
 * `is_protected` (no borrable ni degradable desde la UI). Re-ejecutarlo sirve
 * para RESTABLECER la contraseña si se pierde el acceso.
 *
 * Interactivo:      php artisan app:create-super-admin
 * No interactivo:   php artisan app:create-super-admin --email=jefe@empresa.com --password=Secreta123 --name="Admin"
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin
        {--name= : Nombre para mostrar}
        {--email= : Correo de acceso}
        {--password= : Contraseña (mín. 8 caracteres)}';

    protected $description = 'Crea o actualiza la cuenta Super Admin protegida (correo + contraseña).';

    public function handle(): int
    {
        $superRole = PermissionCatalog::superRole();
        // Asegura que el rol exista aunque no se haya corrido el RoleSeeder.
        Role::firstOrCreate(['name' => $superRole, 'guard_name' => 'web']);

        $name = $this->option('name') ?: $this->ask('Nombre del Super Admin', 'Administrador del Sistema');

        $email = $this->option('email') ?: $this->ask('Correo del Super Admin');
        $v = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);
        if ($v->fails()) {
            $this->error('Correo inválido: ' . $v->errors()->first('email'));

            return self::FAILURE;
        }

        $password = $this->option('password');
        if (! $password) {
            $password = $this->secret('Contraseña (mín. 8 caracteres)');
            $confirm = $this->secret('Confirma la contraseña');
            if ($password !== $confirm) {
                $this->error('Las contraseñas no coinciden.');

                return self::FAILURE;
            }
        }
        if (strlen((string) $password) < 8) {
            $this->error('La contraseña debe tener al menos 8 caracteres.');

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();
        if ($existing) {
            if (! $this->option('password') && ! $this->confirm("Ya existe «{$email}». ¿Actualizar su contraseña y marcarlo como Super Admin?", true)) {
                $this->warn('Operación cancelada.');

                return self::SUCCESS;
            }
            $existing->forceFill([
                'name' => $name,
                'password' => Hash::make($password),
                'is_protected' => true,
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ])->save();
            $user = $existing;
            $this->info("Cuenta «{$email}» actualizada como Super Admin protegido.");
        } else {
            $user = new User();
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'is_protected' => true,
                'email_verified_at' => now(),
            ])->save();
            $this->info("Super Admin creado: {$email}");
        }

        $user->syncRoles([$superRole]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->line('Listo. Inicia sesión con ese correo y contraseña.');

        return self::SUCCESS;
    }
}
