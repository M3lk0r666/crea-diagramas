<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2b (Multiusuario) — Compartir un diagrama con otros usuarios.
 *
 * Pivote diagram_project_user: además del dueño (diagram_projects.user_id), un
 * proyecto puede compartirse con usuarios concretos con permiso 'view' o 'edit'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagram_project_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagram_project_id')->constrained('diagram_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('permission', ['view', 'edit'])->default('view')
                ->comment('view = solo ver; edit = ver y editar');
            $table->timestamps();

            $table->unique(['diagram_project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagram_project_user');
    }
};
