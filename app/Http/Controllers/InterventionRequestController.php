<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\InterventionRequest;
use App\Models\Maintenance;
use App\Support\ActivityLogger;
use App\Support\EquipmentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InterventionRequestController extends Controller
{
    public function index(): View
    {
        return view('interventions.index', [
            'requests' => InterventionRequest::with(['equipment', 'service', 'processor', 'maintenance'])
                ->orderByRaw("CASE WHEN statut = 'nouvelle' THEN 0 ELSE 1 END")
                ->orderByRaw("CASE WHEN urgence = 'urgente' THEN 0 ELSE 1 END")
                ->latest()
                ->paginate(15),
        ]);
    }

    /**
     * Transforme la demande en maintenance corrective planifiée aujourd'hui, assignée au technicien qui l'accepte.
     */
    public function accept(Request $request, InterventionRequest $demande): RedirectResponse
    {
        $maintenance = DB::transaction(function () use ($request, $demande): Maintenance {
            $demande = InterventionRequest::query()->lockForUpdate()->findOrFail($demande->id);
            if (! $demande->isPending()) {
                throw ValidationException::withMessages(['demande' => 'Cette demande a déjà été traitée.']);
            }

            $equipment = Equipment::query()->lockForUpdate()->findOrFail($demande->equipement_id);
            if ($equipment->etat === 'retiré') {
                throw ValidationException::withMessages(['demande' => 'L’équipement est retiré du service : rejetez la demande.']);
            }

            $maintenance = Maintenance::create([
                'type_maintenance' => 'Corrective',
                'description' => $this->maintenanceDescription($demande),
                'date_prevue' => now()->toDateString(),
                'statut' => 'planifiée',
                'equipement_id' => $equipment->id,
                'technicien_id' => $request->user()->id,
                'user_id' => $request->user()->id,
            ]);
            $demande->update([
                'statut' => 'acceptée',
                'maintenance_id' => $maintenance->id,
                'traitee_par' => $request->user()->id,
                'traitee_le' => now(),
            ]);
            EquipmentStatus::refresh($equipment);
            ActivityLogger::record("Demande #{$demande->id} acceptée : maintenance corrective créée pour {$equipment->designation}", 'UPDATE', 'demandes_intervention', $demande->id);

            return $maintenance;
        });

        return redirect()->route('maintenances.edit', $maintenance)
            ->with('success', 'Demande acceptée : complétez l’intervention si besoin.');
    }

    public function reject(Request $request, InterventionRequest $demande): RedirectResponse
    {
        $data = $request->validate([
            'motif_rejet' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $demande, $data): void {
            $demande = InterventionRequest::query()->lockForUpdate()->findOrFail($demande->id);
            if (! $demande->isPending()) {
                throw ValidationException::withMessages(['demande' => 'Cette demande a déjà été traitée.']);
            }

            $demande->update([
                'statut' => 'rejetée',
                'motif_rejet' => $data['motif_rejet'],
                'traitee_par' => $request->user()->id,
                'traitee_le' => now(),
            ]);
            ActivityLogger::record("Demande #{$demande->id} rejetée", 'UPDATE', 'demandes_intervention', $demande->id);
        });

        return redirect()->route('interventions.index')->with('success', 'Demande rejetée.');
    }

    private function maintenanceDescription(InterventionRequest $demande): string
    {
        $origin = collect([
            "Signalé par {$demande->nom_demandeur}",
            $demande->service?->nom_service,
            $demande->telephone ? "tél. {$demande->telephone}" : null,
        ])->filter()->implode(' · ');
        $urgency = $demande->urgence === 'urgente' ? ' — URGENT' : '';

        return "{$origin} le {$demande->created_at->format('d/m/Y à H:i')}{$urgency}\n\n{$demande->description}";
    }
}
