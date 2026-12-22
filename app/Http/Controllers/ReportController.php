<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\Equipment;
use App\Models\Fournisseur;
use App\Models\Maintenance;
use App\Models\Reception;
use App\Support\ReliabilityMetrics;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const REPORTS = [
        'inventaire' => [
            'title' => 'Inventaire',
            'description' => 'Matériels identifiés, état, catégorie et quantité.',
            'headers' => ['Catégorie', 'Désignation', 'Code unique', 'Marque', 'Modèle', 'État', 'Quantité'],
        ],
        'affectations' => [
            'title' => 'Affectations',
            'description' => 'Entrées, sorties, transferts et pertes sur la période.',
            'headers' => ['Date', 'Mouvement', 'Code unique', 'Matériel', 'Service', 'Quantité', 'Enregistré par'],
        ],
        'alertes' => [
            'title' => 'Matériels en alerte',
            'description' => 'Articles dont le stock disponible est au seuil ou sous le seuil.',
            'headers' => ['Catégorie', 'Désignation', 'Marque', 'Modèle', 'Stock total', 'Disponible', 'Seuil d’alerte'],
        ],
        'maintenances' => [
            'title' => 'Maintenances',
            'description' => 'Pannes et interventions prévues ou réalisées sur la période.',
            'headers' => ['Date prévue', 'Date d’exécution', 'Code unique', 'Matériel', 'Type', 'Statut', 'Technicien', 'Description'],
        ],
        'receptions' => [
            'title' => 'Réceptions par fournisseur',
            'description' => 'Livraisons et appareils reçus de chaque fournisseur, partenaire ou donateur sur la période.',
            'headers' => ['Fournisseur', 'Type', 'Réceptions', 'Appareils reçus', 'Première réception', 'Dernière réception'],
        ],
        'fiabilite' => [
            'title' => 'Fiabilité',
            'description' => 'Pannes, temps d’arrêt, MTTR, MTBF et disponibilité par matériel.',
            'headers' => ['Code unique', 'Matériel', 'Interventions', 'Pannes', 'Temps d’arrêt (h)', 'MTTR (h)', 'MTBF (h)', 'Disponibilité (%)'],
        ],
    ];

    public function index(): View
    {
        return view('reports.index', [
            'reports' => self::REPORTS,
        ]);
    }

    public function show(Request $request, string $report): View
    {
        $definition = $this->definition($report);
        $filters = $this->validatedFilters($request);
        $rows = $this->reportRows($report, $filters);

        return view('reports.show', [
            'report' => $report,
            'definition' => $definition,
            'filters' => $filters,
            'rows' => $rows,
        ]);
    }

    public function exportCsv(Request $request, string $report): StreamedResponse
    {
        $definition = $this->definition($report);
        $filters = $this->validatedFilters($request);
        $rows = $this->reportRows($report, $filters);
        $filename = Str::slug($definition['title']).'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($definition, $rows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Impossible d’ouvrir le flux du rapport CSV.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $definition['headers'], ';', '"', '');
            foreach ($rows as $row) {
                fputcsv($output, $row, ';', '"', '');
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function definition(string $report): array
    {
        abort_unless(isset(self::REPORTS[$report]), 404);

        return self::REPORTS[$report];
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
    }

    private function reportRows(string $report, array $filters): array
    {
        return match ($report) {
            'inventaire' => $this->inventoryRows(),
            'affectations' => $this->affectationRows($filters),
            'alertes' => $this->alertRows(),
            'maintenances' => $this->maintenanceRows($filters),
            'fiabilite' => $this->reliabilityRows($filters),
            'receptions' => $this->receptionRows($filters),
        };
    }

    /**
     * Une ligne par fournisseur ayant livré sur la période : nombre de réceptions, d'appareils et dates extrêmes.
     */
    private function receptionRows(array $filters): array
    {
        return Reception::query()
            ->join('fournisseurs', 'fournisseurs.id', '=', 'receptions.fournisseur_id')
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('receptions.date_reception', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('receptions.date_reception', '<=', $to))
            ->groupBy('fournisseurs.id', 'fournisseurs.nom_fournisseur', 'fournisseurs.type_fournisseur')
            ->orderBy('fournisseurs.nom_fournisseur')
            ->select(['fournisseurs.nom_fournisseur', 'fournisseurs.type_fournisseur'])
            ->selectRaw('COUNT(*) as reception_count')
            ->selectRaw('SUM(receptions.quantite_recue) as unit_count')
            ->selectRaw('MIN(receptions.date_reception) as first_date')
            ->selectRaw('MAX(receptions.date_reception) as last_date')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                $row->nom_fournisseur,
                Fournisseur::TYPES[$row->type_fournisseur] ?? ucfirst($row->type_fournisseur),
                (int) $row->reception_count,
                (int) $row->unit_count,
                Carbon::parse($row->first_date)->format('d/m/Y'),
                Carbon::parse($row->last_date)->format('d/m/Y'),
            ])
            ->all();
    }

    /**
     * Une ligne par matériel ayant connu au moins une panne terminée sur la période.
     */
    private function reliabilityRows(array $filters): array
    {
        $from = isset($filters['from']) ? Carbon::parse($filters['from']) : null;
        $to = isset($filters['to']) ? Carbon::parse($filters['to']) : null;
        $hours = fn (?float $value): string => $value === null ? '' : number_format($value, 1, ',', ' ');

        return Equipment::query()
            ->whereHas('maintenances', fn (Builder $query) => $query
                ->where('statut', 'terminée')
                ->whereIn('type_maintenance', Maintenance::FAILURE_TYPES))
            ->with(['maintenances' => fn ($query) => $query->where('statut', 'terminée')])
            ->orderBy('designation')
            ->orderBy('code_unique')
            ->get()
            ->map(fn (Equipment $equipment): array => [$equipment, ReliabilityMetrics::forEquipment($equipment, $from, $to)])
            ->filter(fn (array $entry): bool => $entry[1]['failures'] > 0)
            ->map(fn (array $entry): array => [
                $entry[0]->code_unique,
                $entry[0]->designation,
                $entry[1]['interventions'],
                $entry[1]['failures'],
                $hours($entry[1]['downtime_hours']),
                $hours($entry[1]['mttr_hours']),
                $hours($entry[1]['mtbf_hours']),
                $hours($entry[1]['availability_percent']),
            ])
            ->values()
            ->all();
    }

    private function inventoryRows(): array
    {
        return Equipment::query()
            ->with('category')
            ->orderBy('designation')
            ->orderBy('code_unique')
            ->get()
            ->map(fn (Equipment $equipment): array => [
                $equipment->category?->nom_categorie ?? 'Sans catégorie',
                $equipment->designation,
                $equipment->code_unique,
                $equipment->marque ?? '',
                $equipment->modele ?? '',
                ucfirst($equipment->etat),
                $equipment->quantite,
            ])
            ->all();
    }

    private function affectationRows(array $filters): array
    {
        return Affectation::query()
            ->with(['equipment', 'service', 'user'])
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('date_affectation', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('date_affectation', '<=', $to))
            ->orderBy('date_affectation')
            ->orderBy('id')
            ->get()
            ->map(fn (Affectation $affectation): array => [
                $affectation->date_affectation?->format('d/m/Y') ?? '',
                ucfirst($affectation->type_mouvement),
                $affectation->equipment?->code_unique ?? '',
                $affectation->equipment?->designation ?? 'Matériel supprimé',
                $affectation->service?->nom_service ?? '',
                $affectation->quantite,
                $affectation->user?->full_name ?? '',
            ])
            ->all();
    }

    private function alertRows(): array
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

        return DB::query()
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
            ->orderBy('stock.designation')
            ->get()
            ->map(fn (object $item): array => [
                $item->category_name ?? 'Sans catégorie',
                $item->designation,
                $item->marque ?? '',
                $item->modele ?? '',
                (int) $item->total_units,
                (int) $item->available_units,
                (int) $item->seuil_alerte,
            ])
            ->all();
    }

    private function maintenanceRows(array $filters): array
    {
        return Maintenance::query()
            ->with(['equipment', 'technicien'])
            ->when(
                ($filters['from'] ?? null) || ($filters['to'] ?? null),
                function (Builder $query) use ($filters): void {
                    $query->where(function (Builder $query) use ($filters): void {
                        foreach (['date_prevue', 'date_execution'] as $dateColumn) {
                            $query->orWhere(function (Builder $query) use ($filters, $dateColumn): void {
                                if ($filters['from'] ?? null) {
                                    $query->whereDate($dateColumn, '>=', $filters['from']);
                                }
                                if ($filters['to'] ?? null) {
                                    $query->whereDate($dateColumn, '<=', $filters['to']);
                                }
                            });
                        }
                    });
                },
            )
            ->orderBy('date_prevue')
            ->orderBy('id')
            ->get()
            ->map(fn (Maintenance $maintenance): array => [
                $maintenance->date_prevue?->format('d/m/Y') ?? '',
                $maintenance->date_execution?->format('d/m/Y') ?? '',
                $maintenance->equipment?->code_unique ?? '',
                $maintenance->equipment?->designation ?? 'Matériel supprimé',
                $maintenance->type_maintenance,
                ucfirst($maintenance->statut),
                $maintenance->technicien?->full_name ?? '',
                $maintenance->description ?? '',
            ])
            ->all();
    }
}
