<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        // Fase 1b (Multiusuario) — sin fricción: al registrarse, el usuario queda
        // como EDITOR por defecto para poder trabajar de inmediato (crear/editar sus
        // propios diagramas), sin esperar aprobación de un admin. El admin podrá
        // luego ajustar su rol/permisos. Si el rol aún no está sembrado
        // (php artisan db:seed --class=RoleSeeder), no se rompe el registro.
        if (Role::where('name', 'editor')->where('guard_name', 'web')->exists()) {
            $user->assignRole('editor');
        }

        return $user;
    }
}
