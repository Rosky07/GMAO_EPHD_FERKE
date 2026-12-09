<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'maintenances_statut_date_prevue_index';

    public function up(): void
    {
        // La base historique peut déjà posséder un index équivalent : on ne le crée qu'en son absence.
        if (Schema::hasIndex('maintenances', ['statut', 'date_prevue'])) {
            return;
        }

        Schema::table('maintenances', function (Blueprint $table): void {
            $table->index(['statut', 'date_prevue'], self::INDEX);
        });
    }

    public function down(): void
    {
        if (! Schema::hasIndex('maintenances', self::INDEX)) {
            return;
        }

        Schema::table('maintenances', function (Blueprint $table): void {
            $table->dropIndex(self::INDEX);
        });
    }
};
