<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('nom_categorie', 100)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('nom_service', 100)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('equipements', function (Blueprint $table): void {
            $table->id();
            $table->string('code_unique', 30)->unique();
            $table->string('designation', 150);
            $table->string('marque', 100)->nullable();
            $table->string('modele', 100)->nullable();
            $table->string('numero_serie', 100)->nullable();
            $table->unsignedInteger('quantite')->default(1);
            $table->unsignedInteger('seuil_alerte')->default(1);
            $table->string('etat', 30)->default('en stock');
            $table->date('date_acquisition')->nullable();
            $table->string('source_financement', 100)->nullable();
            $table->foreignId('categorie_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('etat');
        });

        Schema::create('maintenances', function (Blueprint $table): void {
            $table->id();
            $table->string('type_maintenance', 50);
            $table->text('description')->nullable();
            $table->date('date_prevue')->nullable();
            $table->date('date_execution')->nullable();
            $table->string('statut', 30)->default('planifiée');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('equipement_id')->constrained('equipements')->cascadeOnDelete();
            $table->foreignId('technicien_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('affectations', function (Blueprint $table): void {
            $table->id();
            $table->string('type_mouvement', 30);
            $table->unsignedInteger('quantite')->default(1);
            $table->date('date_affectation');
            $table->foreignId('equipement_id')->constrained('equipements')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->timestamps();
            $table->index('type_mouvement');
        });

        Schema::create('logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('action');
            $table->string('type_action', 50)->nullable();
            $table->string('entity_type', 50)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->timestamp('date_action')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logs');
        Schema::dropIfExists('affectations');
        Schema::dropIfExists('maintenances');
        Schema::dropIfExists('equipements');
        Schema::dropIfExists('services');
        Schema::dropIfExists('categories');
    }
};
