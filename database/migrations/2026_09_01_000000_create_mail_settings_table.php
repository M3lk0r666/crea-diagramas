<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('host')->nullable();
            $table->unsignedSmallInteger('port')->default(587);
            $table->string('encryption')->default('tls'); // tls | ssl
            $table->string('username')->nullable();
            $table->text('password')->nullable(); // cifrada (cast 'encrypted')
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();
            $table->boolean('notify_register')->default(true); // correo de bienvenida
            $table->boolean('notify_share')->default(true);    // aviso al compartir
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
