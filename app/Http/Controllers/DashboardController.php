<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Affectation;
use App\Models\Equipment;
use App\Models\InterventionRequest;
use App\Models\Maintenance;
use App\Models\Reception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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
        $equipmentByStatus = Equipment::query()
            ->selectRaw('etat, SUM(quantite) as total')
            ->groupBy('etat')
            ->pluck('total', 'etat')
            ->map(fn ($total): int => (int) $total);
        $inServiceFleet = $equipmentByStatus->sum() - $equipmentByStatus->get('retiré', 0);
        $unavailable = $equipmentByStatus->get('en panne', 0) + $equipmentByStatus->get('en maintenance', 0);
        $upcomingMaintenances = Maintenance::with('equipment')
            ->whereIn('statut', ['planifiée', 'en cours'])
            ->orderBy('date_prevue')
            ->limit(5)
            ->get();
        $myInterventions = $this->myInterventions();

        return view('dashboard', [
            'availabilityBreakdown' => [
                'operational' => $inServiceFleet - $unavailable,
                'maintenance' => $equipmentByStatus->get('en maintenance', 0),
                'broken' => $equipmentByStatus->get('en panne', 0),
            ],
            'interventions' => $myInterventions->isNotEmpty() ? $myInterventions : $upcomingMaintenances,
            'interventionsAreMine' => $myInterventions->isNotEmpty(),
            'weeklyTrends' => $this->weeklyTrends(),
            'weekPlanning' => $this->weekPlanning(),
            'categoryBreakdown' => $this->categoryBreakdown(),
            'recentRequests' => InterventionRequest::with(['equipment', 'service'])->latest()->limit(4)->get(),
            'brokenCount' => $equipmentByStatus->get('en panne', 0),
            'urgentRequests' => InterventionRequest::pending()->where('urgence', 'urgente')->count(),
            'availabilityRate' => $inServiceFleet > 0 ? round(($inServiceFleet - $unavailable) / $inServiceFleet * 100, 1) : null,
            'equipmentCount' => (int) Equipment::sum('quantite'),
            'availableStockCount' => $availableStockCount,
            'equipmentByStatus' => $equipmentByStatus,
            'activeAffectations' => (int) Affectation::whereIn('type_mouvement', ['affectation', 'transfert'])->sum('quantite'),
            'plannedMaintenances' => Maintenance::whereIn('statut', ['planifiée', 'en cours'])->count(),
            'overdueMaintenances' => Maintenance::overdue()->count(),
            'newRequests' => InterventionRequest::pending()->count(),
            'defectiveEquipmentCount' => (int) Equipment::whereIn('etat', ['en panne', 'retiré'])->sum('quantite'),
            'lowStockCount' => $lowStockItems->count(),
            'lowStockItems' => $lowStockItems,
            'recentEquipment' => Equipment::with('category')->latest()->limit(5)->get(),
            'upcomingMaintenances' => $upcomingMaintenances,
            'activityChart' => $this->activityChart(),
        ]);
    }

    /**
     * Interventions ouvertes assignées à l'utilisateur, plus celles qu'il a terminées aujourd'hui.
     */
    private function myInterventions(): Collection
    {
        return Maintenance::with('equipment')
            ->where('technicien_id', auth()->id())
            ->where(function ($query): void {
                $query->whereIn('statut', ['planifiée', 'en cours'])
                    ->orWhere(fn ($done) => $done->where('statut', 'terminée')->whereDate('date_execution', today()));
            })
            ->orderByRaw("CASE WHEN statut = 'terminée' THEN 1 ELSE 0 END")
            ->orderBy('date_prevue')
            ->limit(5)
            ->get();
    }

    /**
     * Quatre tendances sur 8 semaines : total des 4 dernières semaines, écart avec les 4 précédentes.
     *
     * @return list<array<string, mixed>>
     */
    private function weeklyTrends(): array
    {
        $weeks = 8;
        $start = now()->startOfWeek(Carbon::MONDAY)->subWeeks($weeks - 1);
        $bucket = function (iterable $rows) use ($start, $weeks): array {
            $series = array_fill(0, $weeks, 0);
            foreach ($rows as [$date, $weight]) {
                if ($date === null) {
                    continue;
                }
                $index = (int) floor($start->diffInDays(Carbon::parse($date)->startOfDay(), false) / 7);
                if ($index >= 0 && $index < $weeks) {
                    $series[$index] += (int) $weight;
                }
            }

            return $series;
        };
        $dates = fn ($values) => collect($values)->map(fn ($date): array => [$date, 1]);

        $definitions = [
            ['Maintenances réalisées', 'wrench', route('maintenances.index'), $bucket($dates(
                Maintenance::where('statut', 'terminée')->where('date_execution', '>=', $start->toDateString())->pluck('date_execution')
            ))],
            ['Pannes déclarées', 'alert', route('maintenances.index'), $bucket($dates(
                Maintenance::whereIn('type_maintenance', Maintenance::FAILURE_TYPES)->where('created_at', '>=', $start)->pluck('created_at')
            ))],
            ['Demandes reçues', 'request', route('interventions.index'), $bucket($dates(
                InterventionRequest::where('created_at', '>=', $start)->pluck('created_at')
            ))],
            ['Matériel reçu', 'reception', route('receptions.index'), $bucket(
                Reception::where('date_reception', '>=', $start->toDateString())->get(['date_reception', 'quantite_recue'])
                    ->map(fn (Reception $reception): array => [$reception->date_reception, $reception->quantite_recue])
            )],
        ];

        return array_map(function (array $definition) use ($start): array {
            [$label, $icon, $href, $series] = $definition;
            $current = array_sum(array_slice($series, 4));
            $previous = array_sum(array_slice($series, 0, 4));

            return [
                'label' => $label,
                'icon' => $icon,
                'href' => $href,
                'series' => $series,
                'weeks' => array_map(fn (int $i): string => $start->copy()->addWeeks($i)->format('d/m'), array_keys($series)),
                'total' => $current,
                'delta' => $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null,
            ];
        }, $definitions);
    }

    /**
     * Interventions de la semaine en cours, du lundi au vendredi (+ week-end s'il est occupé).
     *
     * @return list<array{date: Carbon, items: Collection}>
     */
    private function weekPlanning(): array
    {
        $monday = now()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $items = Maintenance::with('equipment')
            ->whereBetween('date_prevue', [$monday->toDateString(), $monday->copy()->addDays(6)->toDateString()])
            ->where('statut', '!=', 'annulée')
            ->orderBy('date_prevue')
            ->get()
            ->groupBy(fn (Maintenance $maintenance): string => $maintenance->date_prevue->toDateString());

        $days = [];
        foreach (range(0, 6) as $offset) {
            $date = $monday->copy()->addDays($offset);
            if ($offset < 5 || $items->has($date->toDateString())) {
                $days[] = ['date' => $date, 'items' => $items->get($date->toDateString(), collect())];
            }
        }

        return $days;
    }

    /**
     * Répartition du parc en service par catégorie : 4 premières + « Autres ».
     *
     * @return list<array{label: string, total: int, percent: float, color: string}>
     */
    private function categoryBreakdown(): array
    {
        // Ordre catégoriel fixe (palette validée du skill dataviz), « Autres » en gris neutre.
        $colors = ['#257de0', '#f47230', '#00b894', '#f2a600'];
        $rows = Equipment::query()
            ->leftJoin('categories', 'categories.id', '=', 'equipements.categorie_id')
            ->where('equipements.etat', '!=', 'retiré')
            ->selectRaw("COALESCE(categories.nom_categorie, 'Sans catégorie') as label, SUM(equipements.quantite) as total")
            ->groupByRaw("COALESCE(categories.nom_categorie, 'Sans catégorie')")
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row): array => ['label' => (string) $row->label, 'total' => (int) $row->total]);

        $grandTotal = $rows->sum('total');
        if ($grandTotal === 0) {
            return [];
        }

        $segments = $rows->take(4)->values()->map(fn (array $row, int $i): array => $row + ['color' => $colors[$i]]);
        $others = $rows->slice(4)->sum('total');
        if ($others > 0) {
            $segments->push(['label' => 'Autres', 'total' => $others, 'color' => '#94a3b8']);
        }

        return $segments->map(fn (array $segment): array => $segment + [
            'percent' => round($segment['total'] / $grandTotal * 100, 1),
        ])->all();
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
