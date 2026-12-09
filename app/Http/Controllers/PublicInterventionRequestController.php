<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\InterventionRequest;
use App\Models\Service;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Formulaire ouvert sans compte, atteint en scannant l'étiquette QR d'un équipement.
 * Les routes sont protégées par une signature et une limite de débit.
 */
class PublicInterventionRequestController extends Controller
{
    public function create(Equipment $equipment): View
    {
        return view('public.report-form', [
            'equipment' => $equipment,
            'services' => Service::orderBy('nom_service')->get(),
            'assignedServiceId' => $this->assignedServiceId($equipment),
        ]);
    }

    public function store(Request $request, Equipment $equipment): View
    {
        abort_if($equipment->etat === 'retiré', 410, 'Cet équipement est retiré du service.');

        $data = $request->validate([
            'nom_demandeur' => ['required', 'string', 'max:100'],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')],
            'telephone' => ['nullable', 'string', 'max:30'],
            'urgence' => ['required', Rule::in(['normale', 'urgente'])],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $interventionRequest = InterventionRequest::create($data + [
            'equipement_id' => $equipment->id,
            'statut' => 'nouvelle',
        ]);
        ActivityLogger::record(
            "Panne signalée sur {$equipment->designation} par {$interventionRequest->nom_demandeur}",
            'CREATE',
            'demandes_intervention',
            $interventionRequest->id,
        );

        return view('public.report-thanks', ['equipment' => $equipment]);
    }

    private function assignedServiceId(Equipment $equipment): ?int
    {
        $latestMovement = $equipment->affectations()
            ->latest('date_affectation')
            ->latest('id')
            ->first();

        return in_array($latestMovement?->type_mouvement, ['affectation', 'transfert'], true)
            ? $latestMovement->service_id
            : null;
    }
}
