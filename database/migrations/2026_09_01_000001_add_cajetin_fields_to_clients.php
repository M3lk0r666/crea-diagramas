<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Datos para el encabezado/cajetín al exportar.
            $table->string('contact')->nullable()->after('description'); // contacto
            $table->string('phone')->nullable()->after('contact');
            $table->string('email')->nullable()->after('phone');
            $table->string('address')->nullable()->after('email');       // dirección/ubicación
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['contact', 'phone', 'email', 'address']);
        });
    }
};
