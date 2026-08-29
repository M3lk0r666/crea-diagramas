<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('diagram_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')
                ->constrained('clients')
                ->cascadeOnDelete()
                ->comment('Cliente propietario del diagrama');
            $table->string('name', 120)->comment('Nombre del área / sitio / edificio');
            $table->enum('type', ['png', 'vectorial'])->default('vectorial')
                ->comment('Tipo de editor; en este módulo siempre vectorial');
            $table->longText('canvas_json')->nullable()
                ->comment('Estado completo del canvas en formato JSON v3.0');
            $table->timestamps();

            $table->index(['client_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diagram_projects');
    }
};
