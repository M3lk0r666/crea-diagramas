<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Concurrencia (Multiusuario) — Versión para concurrencia optimista.
 *
 * `version` se incrementa en cada guardado. El editor manda la versión que
 * conoce (`base_version`); si el servidor ya avanzó (otra persona guardó),
 * se responde 409 en vez de sobrescribir en silencio ("último gana").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagram_projects', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(0)->after('canvas_json')
                ->comment('Versión para concurrencia optimista (se incrementa al guardar)');
        });
    }

    public function down(): void
    {
        Schema::table('diagram_projects', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
