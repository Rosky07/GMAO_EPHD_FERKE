<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chaque colonne n'est ajoutée qu'en son absence : la base historique peut déjà en posséder certaines.
        Schema::table('maintenances', function (Blueprint $table): void {
            if (! Schema::hasColumn('maintenances', 'periodicite_mois')) {
                $table->unsignedSmallInteger('periodicite_mois')->nullable()->after('statut');
            }
            if (! Schema::hasColumn('maintenances', 'maintenance_origine_id')) {
                $table->foreignId('maintenance_origine_id')->nullable()->after('periodicite_mois')
                    ->constrained('maintenances')->nullOnDelete();
            }
            if (! Schema::hasColumn('maintenances', 'duree_intervention_heures')) {
                $table->decimal('duree_intervention_heures', 6, 2)->nullable()->after('date_execution');
            }
            if (! Schema::hasColumn('maintenances', 'temps_arret_heures')) {
                $table->decimal('temps_arret_heures', 8, 2)->nullable()->after('duree_intervention_heures');
            }
        });
    }

    public function down(): void
    {
        Schema::table('maintenances', function (Blueprint $table): void {
            if (Schema::hasColumn('maintenances', 'maintenance_origine_id')) {
                $table->dropConstrainedForeignId('maintenance_origine_id');
            }
            foreach (['periodicite_mois', 'duree_intervention_heures', 'temps_arret_heures'] as $column) {
                if (Schema::hasColumn('maintenances', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
