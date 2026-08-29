<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Concurrencia (Multiusuario) — Presencia de edición.
 *
 * Registra quién tiene ABIERTO cada diagrama (latido/heartbeat). Sirve para
 * avisar "otra persona está editando este diagrama". Las filas se refrescan con
 * cada latido y se consideran vigentes ~30s; las viejas se podan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagram_project_editors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagram_project_id')->constrained('diagram_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['diagram_project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagram_project_editors');
    }
};
