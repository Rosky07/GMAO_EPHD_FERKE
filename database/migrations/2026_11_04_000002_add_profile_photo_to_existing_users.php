<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'photo')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->longText('photo')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep profile photos intact when rolling back compatibility migrations.
    }
};
