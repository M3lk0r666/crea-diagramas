<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 (Multiusuario) — Cuenta protegida "Super Admin" de último recurso.
 *
 * `is_protected` marca la cuenta que NO se puede borrar ni degradar desde la UI
 * (para recuperar acceso si otro admin queda fuera). El RoleSeeder marca al primer
 * usuario como protegido y lo pone en el rol super-admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_protected')->default(false)->after('password')
                ->comment('Cuenta protegida (super-admin de último recurso): no borrable');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_protected');
        });
    }
};
