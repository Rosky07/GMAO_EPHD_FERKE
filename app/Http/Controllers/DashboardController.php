<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Affectation;
use App\Models\Equipment;
use App\Models\InterventionRequest;
use App\Models\Maintenance;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $activeAllocations = Affectation::query()
            ->whereIn('type_mouvement', ['affectation', 'transfert'])
            ->select('equipement_id')
            ->selectRaw('SUM(quantite) as active_quantity')
            ->groupBy('equipement_id');
        $activeMaintenances = Maintenance::query()
            ->blocking()
            ->select('equipement_id')
            ->selectRaw('COUNT(*) as active_count')
            ->groupBy('equipement_id');
        $availableQuantity = <<<'SQL'
            CASE
                WHEN equipements.etat = 'en stock' THEN equipements.quantite
                WHEN equipements.etat = 'distribué' AND equipements.quantite > 1 THEN
                    CASE
                        WHEN equipements.quantite - COALESCE(active_allocations.active_quantity, 0) > 0
                        THEN equipements.quantite - COALESCE(active_allocations.active_quantity, 0)
                        ELSE 0
                    END
                WHEN equipements.etat = 'en maintenance' AND equipements.quantite > 1 THEN
                    CASE
                        WHEN equipements.quantite - COALESCE(active_allocations.active_quantity, 0) - COALESCE(active_maintenances.active_count, 0) > 0
                        THEN equipements.quantite - COALESCE(active_allocations.active_quantity, 0) - COALESCE(active_maintenances.active_count, 0)
                        ELSE 0
                    END
                ELSE 0
            END
            SQL;
        $stockByUnit = Equipment::query()
            ->leftJoin('categories', 'categories.id', '=', 'equipements.categorie_id')
            ->leftJoinSub($activeAllocations, 'active_allocations', 'active_allocations.equipement_id', '=', 'equipements.id')
            ->leftJoinSub($activeMaintenances, 'active_maintenances', 'active_maintenances.equipement_id', '=', 'equipements.id')
            ->select([
                'equipements.designation',
                'equipements.categorie_id',
                'categories.nom_categorie as category_name',
                'equipements.marque',
                'equipements.modele',
                'equipements.seuil_alerte',
                'equipements.quantite',
            ])
            ->selectRaw("{$availableQuantity} as available_quantity");
        $lowStockItems = DB::query()
            ->fromSub($stockByUnit, 'stock')
            ->select([
                'stock.designation',
                'stock.categorie_id',
                'stock.category_name',
                'stock.marque',
                'stock.modele',
                'stock.seuil_alerte',
            ])
            ->selectRaw('SUM(stock.quantite) as total_units')
            ->selectRaw('SUM(stock.available_quantity) as available_units')
            ->groupBy(
                'stock.designation',
                'stock.categorie_id',
                'stock.category_name',
                'stock.marque',
                'stock.modele',
                'stock.seuil_alerte',
            )
            ->havingRaw('SUM(stock.available_quantity) <= stock.seuil_alerte')
            ->orderBy('available_units')
            ->orderBy('stock.designation')
            ->get();
        $availableStockCount = (int) DB::query()->fromSub(clone $stockByUnit, 'stock')->sum('stock.available_quantity');

        return view('dashboard', [
            'equipmentCount' => (int) Equipment::sum('quantite'),
            'availableStockCount' => $availableStockCount,
            'equipmentByStatus' => Equipment::query()
                ->selectRaw('etat, SUM(quantite) as total')
                ->groupBy('etat')
                ->pluck('total', 'etat'),
            'activeAffectations' => (int) Affectation::whereIn('type_mouvement', ['affectation', 'transfert'])->sum('quantite'),
            'plannedMaintenances' => Maintenance::whereIn('statut', ['planifiée', 'en cours'])->count(),
            'overdueMaintenances' => Maintenance::overdue()->count(),
            'newRequests' => InterventionRequest::pending()->count(),
            'defectiveEquipmentCount' => (int) Equipment::whereIn('etat', ['en panne', 'retiré'])->sum('quantite'),
            'lowStockCount' => $lowStockItems->count(),
            'lowStockItems' => $lowStockItems,
            'recentEquipment' => Equipment::with('category')->latest()->limit(5)->get(),
            'upcomingMaintenances' => Maintenance::with('equipment')
                ->whereIn('statut', ['planifiée', 'en cours'])
                ->orderBy('date_prevue')
                ->limit(5)
                ->get(),
            'activityChart' => $this->activityChart(),
        ]);
    }

    private function activityChart(): array
    {
        $countsByDay = ActivityLog::query()
            ->selectRaw('DATE(date_action) as log_date, COUNT(*) as total')
            ->where('date_action', '>=', now()->startOfDay()->subDays(6))
            ->groupByRaw('DATE(date_action)')
            ->pluck('total', 'log_date');

        $chart = collect(range(6, 0))
            ->map(function (int $daysAgo) use ($countsByDay): array {
                $date = now()->startOfDay()->subDays($daysAgo);

                return [
                    'label' => $date->format('d/m'),
                    'count' => (int) $countsByDay->get($date->toDateString(), 0),
                ];
            });

        $maxCount = max(1, $chart->max('count'));

        return $chart->map(fn (array $day): array => $day + [
            'height' => $day['count'] === 0 ? 0 : max(8, (int) round($day['count'] / $maxCount * 100)),
        ])->all();
    }
}
