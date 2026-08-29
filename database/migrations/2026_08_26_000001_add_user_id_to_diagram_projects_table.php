<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1 (Multiusuario) — Propiedad de proyectos.
 *
 * Añade `user_id` (dueño) a diagram_projects. Estrategia segura:
 *   1) Se crea NULLABLE (no rompe filas existentes ni exige dato al vuelo).
 *   2) Backfill: los diagramas ya existentes se asignan al PRIMER usuario
 *      (menor id, normalmente el admin) para que no queden huérfanos.
 * Se deja nullable a propósito: un `user_id` NULL = diagrama heredado/sin dueño,
 * que en la Fase 2 (roles) un admin podrá ver/reasignar. La app asigna
 * Auth::id() al crear, así que los nuevos SIEMPRE llevan dueño.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagram_projects', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('client_id')
                ->comment('Usuario dueño del diagrama (Fase 1 multiusuario)')
                ->constrained('users')
                ->nullOnDelete();
            $table->index('user_id');
        });

        // Backfill: asigna los diagramas existentes al primer usuario si lo hay.
        $firstUserId = DB::table('users')->min('id');
        if ($firstUserId) {
            DB::table('diagram_projects')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }
    }

    public function down(): void
    {
        Schema::table('diagram_projects', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
