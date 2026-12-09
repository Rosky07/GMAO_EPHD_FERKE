<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('equipements')
            ->where('quantite', '>', 1)
            ->orderBy('id')
            ->chunkById(100, function ($equipments): void {
                foreach ($equipments as $equipment) {
                    $hasHistory = DB::table('affectations')->where('equipement_id', $equipment->id)->exists()
                        || DB::table('maintenances')->where('equipement_id', $equipment->id)->exists();

                    if ($hasHistory) {
                        continue;
                    }

                    $attributes = (array) $equipment;
                    unset($attributes['id']);
                    $attributes['quantite'] = 1;
                    DB::table('equipements')->where('id', $equipment->id)->update(['quantite' => 1]);

                    for ($unit = 1; $unit < (int) $equipment->quantite; $unit++) {
                        do {
                            $code = 'EQ-'.now()->format('Y').'-'.Str::upper(Str::random(10));
                        } while (DB::table('equipements')->where('code_unique', $code)->exists());

                        $attributes['code_unique'] = $code;
                        $attributes['numero_serie'] = null;
                        DB::table('equipements')->insert($attributes);
                    }
                }
            });
    }

    public function down(): void
    {
    }
};
