<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\Equipment;
use App\Models\Service;
use App\Support\ActivityLogger;
use App\Support\EquipmentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AffectationController extends Controller
{
    public function index(): View
    {
        return view('affectations.index', [
            'affectations' => Affectation::with(['equipment', 'service', 'user'])->latest('date_affectation')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('affectations.form', [
            'affectation' => new Affectation,
            'equipments' => Equipment::where('quantite', 1)
                ->where('etat', 'en stock')
                ->orderBy('designation')
                ->orderBy('code_unique')
                ->get(),
            'services' => Service::orderBy('nom_service')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $affectationData = $this->validatedData($request);
        $selectedEquipmentIds = $affectationData['equipement_ids']
            ?? [(int) $affectationData['equipement_id']];

        unset(
            $affectationData['equipement_ids'],
            $affectationData['equipement_id'],
            $affectationData['quantite'],
        );

        DB::transaction(function () use ($request, $affectationData, $selectedEquipmentIds): void {
            $equipments = Equipment::query()
                ->whereIn('id', $selectedEquipmentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($equipments->count() !== count(array_unique($selectedEquipmentIds))) {
                throw ValidationException::withMessages(['equipement_ids' => 'Un ou plusieurs appareils sélectionnés ne sont plus disponibles.']);
            }

            foreach ($equipments as $equipment) {
                if ($equipment->etat !== 'en stock' || $equipment->quantite !== 1) {
                    throw ValidationException::withMessages([
                        'equipement_ids' => 'Seuls les appareils individualisés et disponibles peuvent être affectés.',
                    ]);
                }

                $affectation = Affectation::create($affectationData + [
                    'equipement_id' => $equipment->id,
                    'quantite' => 1,
                    'type_mouvement' => 'affectation',
                    'user_id' => $request->user()->id,
                ]);
                $affectation->load('service');
                $equipment->update(['etat' => 'distribué']);
                ActivityLogger::record(
                    "Affectation de {$equipment->code_unique} ({$equipment->designation})
                     vers {$affectation->service->nom_service}",
                    'CREATE',
                    'affectations',
                    $affectation->id,
                );
            }
        });

        return redirect()->route('affectations.index')
            ->with('success', count($selectedEquipmentIds).' appareil(s) affecté(s) individuellement.');
    }

    public function edit(Affectation $affectation): View
    {
        return view('affectations.form', [
            'affectation' => $affectation->load(['equipment', 'service']),
            'equipments' => Equipment::where('quantite', 1)->orderBy('designation')->orderBy('code_unique')->get(),
            'services' => Service::orderBy('nom_service')->get(),
        ]);
    }

    public function update(Request $request, Affectation $affectation): RedirectResponse
    {
        $data = $this->validatedData($request, $affectation);

        DB::transaction(function () use ($data, $affectation): void {
            unset($data['equipement_id'], $data['date_affectation']);
            $affectation->update($data);
            $equipment = $affectation->equipment()->lockForUpdate()->firstOrFail();

            if ($affectation->type_mouvement === 'affectation') {
                $equipment->update(['etat' => 'distribué']);
            } elseif ($affectation->type_mouvement === 'perte') {
                $equipment->update(['etat' => 'retiré']);
            } elseif (in_array($affectation->type_mouvement, ['retour', 'transfert'], true)) {
                EquipmentStatus::refresh($equipment);
            }

            ActivityLogger::record("Mise à jour de l’affectation #{$affectation->id}", 'UPDATE', 'affectations', $affectation->id);
        });

        return redirect()->route('affectations.index')->with('success', 'Affectation mise à jour.');
    }

    public function destroy(Affectation $affectation): RedirectResponse
    {
        DB::transaction(function () use ($affectation): void {
            $equipment = $affectation->equipment()->lockForUpdate()->firstOrFail();
            $id = $affectation->id;
            $affectation->delete();
            EquipmentStatus::refresh($equipment);
            ActivityLogger::record("Suppression de l’affectation #{$id}", 'DELETE', 'affectations', $id);
        });

        return redirect()->route('affectations.index')->with('success', 'Affectation supprimée.');
    }

    private function validatedData(Request $request, ?Affectation $affectation = null): array
    {
        $rules = [
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'quantite' => ['nullable', 'integer', 'min:0'],
        ];

        if ($affectation === null) {
            $rules['equipement_ids'] = ['required_without:equipement_id', 'array', 'min:1'];
            $rules['equipement_ids.*'] = ['required', 'integer', 'distinct', 'exists:equipements,id'];
            $rules['equipement_id'] = ['required_without:equipement_ids', 'integer', 'exists:equipements,id'];
            $rules['date_affectation'] = ['required', 'date'];
        } else {
            $rules['type_mouvement'] = ['required', Rule::in(['affectation', 'retour', 'transfert', 'perte'])];
        }

        $data = $request->validate($rules);
        if (isset($data['quantite'])) {
            $data['quantite'] = (int) $data['quantite'];
        }

        if ($affectation === null) {
            $selectedCount = count($data['equipement_ids'] ?? [$data['equipement_id']]);
            if (isset($data['quantite']) && $data['quantite'] !== $selectedCount) {
                $message = $data['quantite'] > $selectedCount
                    ? "La quantité demandée dépasse les {$selectedCount} appareil(s) disponible(s) sélectionné(s)."
                    : 'La quantité doit correspondre au nombre d’appareils sélectionnés.';

                throw ValidationException::withMessages(['quantite' => $message]);
            }
        } elseif (isset($data['quantite']) && $data['quantite'] !== $affectation->quantite) {
            throw ValidationException::withMessages([
                'quantite' => 'La quantité ne peut pas dépasser celle de cette affectation.',
            ]);
        }

        return $data;
    }
}
