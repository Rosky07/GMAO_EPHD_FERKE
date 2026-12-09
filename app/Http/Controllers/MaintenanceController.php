<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Maintenance;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\EquipmentStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(Request $request): View
    {
        $overdueOnly = $request->boolean('retard');

        return view('maintenances.index', [
            'overdueOnly' => $overdueOnly,
            'maintenances' => Maintenance::with(['equipment', 'user', 'technicien'])
                ->when($overdueOnly, fn ($query) => $query->overdue()->orderBy('date_prevue'))
                ->latest()
                ->paginate(10)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('maintenances.form', $this->maintenanceFormData(new Maintenance));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        DB::transaction(function () use ($request, $data): void {
            $equipment = Equipment::query()->lockForUpdate()->findOrFail($data['equipement_id']);
            if ($equipment->etat === 'retiré') {
                throw ValidationException::withMessages(['equipement_id' => 'Un équipement retiré ne peut pas être planifié en maintenance.']);
            }
            if ($equipment->quantite !== 1) {
                throw ValidationException::withMessages(['equipement_id' => 'La maintenance doit être rattachée à un appareil identifié individuellement.']);
            }

            $maintenance = Maintenance::create($data + [
                'user_id' => $request->user()->id,
            ]);
            ActivityLogger::record("Maintenance planifiée pour {$equipment->designation}", 'CREATE', 'maintenances', $maintenance->id);
            $this->planNextOccurrence($maintenance, $equipment, $request->user()->id);
            EquipmentStatus::refresh($equipment);
        });

        return redirect()->route('maintenances.index')->with('success', 'Maintenance enregistrée.');
    }

    public function edit(Maintenance $maintenance): View
    {
        return view('maintenances.form', $this->maintenanceFormData($maintenance));
    }

    public function update(Request $request, Maintenance $maintenance): RedirectResponse
    {
        $data = $this->validatedData($request, $maintenance);

        DB::transaction(function () use ($request, $data, $maintenance): void {
            unset($data['equipement_id'], $data['date_prevue']);
            $equipment = $maintenance->equipment()->lockForUpdate()->firstOrFail();
            $maintenance->update($data);
            ActivityLogger::record("Mise à jour de la maintenance #{$maintenance->id}", 'UPDATE', 'maintenances', $maintenance->id);
            $this->planNextOccurrence($maintenance, $equipment, $request->user()->id);
            EquipmentStatus::refresh($equipment);
        });

        return redirect()->route('maintenances.index')->with('success', 'Maintenance mise à jour.');
    }

    public function destroy(Maintenance $maintenance): RedirectResponse
    {
        DB::transaction(function () use ($maintenance): void {
            $equipment = $maintenance->equipment()->lockForUpdate()->firstOrFail();
            $id = $maintenance->id;
            $maintenance->delete();
            EquipmentStatus::refresh($equipment);
            ActivityLogger::record("Suppression de la maintenance #{$id}", 'DELETE', 'maintenances', $id);
        });

        return redirect()->route('maintenances.index')->with('success', 'Maintenance supprimée.');
    }

    private function validatedData(Request $request, ?Maintenance $maintenance = null): array
    {
        $rules = [
            'type_maintenance' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
            'technicien_id' => ['nullable', 'integer', 'exists:users,id'],
            'statut' => ['required', 'in:planifiée,en cours,terminée,annulée'],
            'periodicite_mois' => ['nullable', 'integer', 'between:1,60'],
            'duree_intervention_heures' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'temps_arret_heures' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
        ];

        if ($maintenance === null) {
            $rules['equipement_id'] = ['required', 'integer', 'exists:equipements,id'];
            $rules['date_prevue'] = ['required', 'date'];
        }

        $plannedDate = $maintenance?->date_prevue?->format('Y-m-d')
            ?? $request->input('date_prevue');

        $rules['date_execution'] = [
            'nullable',
            'required_if:statut,terminée',
            'date',
            'after_or_equal:'.$plannedDate,
        ];

        return $request->validate($rules);
    }

    private function maintenanceFormData(Maintenance $maintenance): array
    {
        return [
            'maintenance' => $maintenance,
            'equipments' => $this->maintenanceEquipmentOptions(),
            'techniciens' => User::whereIn('role', ['technicien', 'admin'])
                ->orderBy('nom')
                ->get(),
        ];
    }

    /**
     * Une intervention récurrente terminée génère l'occurrence suivante,
     * planifiée à la date d'exécution + périodicité. Jamais plus d'une suivante par intervention.
     */
    private function planNextOccurrence(Maintenance $maintenance, Equipment $equipment, int $userId): void
    {
        if ($maintenance->statut !== 'terminée'
            || $maintenance->periodicite_mois === null
            || $equipment->etat === 'retiré'
            || $maintenance->nextOccurrence()->exists()) {
            return;
        }

        $baseDate = $maintenance->date_execution ?? now();
        $next = Maintenance::create([
            'type_maintenance' => $maintenance->type_maintenance,
            'description' => $maintenance->description,
            'date_prevue' => $baseDate->copy()->addMonthsNoOverflow($maintenance->periodicite_mois),
            'statut' => 'planifiée',
            'periodicite_mois' => $maintenance->periodicite_mois,
            'maintenance_origine_id' => $maintenance->id,
            'equipement_id' => $equipment->id,
            'technicien_id' => $maintenance->technicien_id,
            'user_id' => $userId,
        ]);

        ActivityLogger::record(
            "Prochaine maintenance planifiée automatiquement le {$next->date_prevue->format('d/m/Y')} pour {$equipment->designation}",
            'CREATE',
            'maintenances',
            $next->id,
        );
    }

    private function maintenanceEquipmentOptions(): Collection
    {
        return Equipment::with(['affectations' => function ($query): void {
            $query->whereIn('type_mouvement', ['affectation', 'transfert'])
                ->latest('date_affectation')
                ->latest('id');
        }, 'affectations.service'])
            ->where('quantite', 1)
            ->where('etat', '<>', 'retiré')
            ->orderBy('designation')
            ->orderBy('code_unique')
            ->get();
    }
}
