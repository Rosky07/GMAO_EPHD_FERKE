<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fournisseurs')) {
            Schema::create('fournisseurs', function (Blueprint $table): void {
                $table->id();
                $table->string('nom_fournisseur', 150)->unique();
                $table->string('type_fournisseur', 30); // fournisseur, partenaire, donateur
                $table->string('telephone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('adresse', 255)->nullable();
                $table->timestamps();
            });
        }

        // Une réception = une ligne d'un bon de livraison ; elle crée autant d'appareils que la quantité reçue.
        if (! Schema::hasTable('receptions')) {
            Schema::create('receptions', function (Blueprint $table): void {
                $table->id();
                $table->string('numero_bon_livraison', 50);
                $table->date('date_reception');
                $table->unsignedInteger('quantite_recue');
                $table->foreignId('fournisseur_id')->constrained('fournisseurs')->restrictOnDelete();
                // Nullable : supprimer un compte utilisateur ne doit pas effacer l'historique des réceptions.
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index('date_reception');
                $table->index('numero_bon_livraison');
            });
        }

        // Chaque appareil créé par une réception garde le lien vers celle-ci.
        if (! Schema::hasColumn('equipements', 'reception_id')) {
            Schema::table('equipements', function (Blueprint $table): void {
                $table->foreignId('reception_id')->nullable()->after('user_id')
                    ->constrained('receptions')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('equipements', 'reception_id')) {
            Schema::table('equipements', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('reception_id');
            });
        }
        Schema::dropIfExists('receptions');
        Schema::dropIfExists('fournisseurs');
    }
};
