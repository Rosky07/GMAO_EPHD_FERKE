<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use App\Support\ActivityLogger;
use App\Support\ReliabilityMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $equipments = Equipment::query()
            ->with('category')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->trim()->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('code_unique', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%")
                        ->orWhere('marque', 'like', "%{$search}%")
                        ->orWhere('modele', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('date_acquisition'), function ($query) use ($request): void {
                $query->whereDate('date_acquisition', $request->date_acquisition);
            })
            ->when($request->filled('categorie_id'), function ($query) use ($request): void {
                $query->where('categorie_id', $request->categorie_id);
            })
            ->when($request->filled('etat'), function ($query) use ($request): void {
                $query->where('etat', $request->etat);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('equipments.index', [
            'equipments' => $equipments,
            'categories' => Category::orderBy('nom_categorie')->get(),
        ]);
    }

    public function create(): View
    {
        return view('equipments.form', $this->equipmentFormData(new Equipment));
    }

    public function show(Equipment $equipment): View
    {
        return view('equipments.show', [
            'reliability' => ReliabilityMetrics::forEquipment($equipment->loadMissing('maintenances')),
            'equipment' => $equipment->load([
                'category',
                'user',
                'affectations' => fn ($query) => $query
                    ->with(['service', 'user'])
                    ->latest('date_affectation')
                    ->latest('id'),
                'maintenances' => fn ($query) => $query
                    ->with('technicien')
                    ->latest('date_prevue')
                    ->latest('id'),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $quantity = (int) $data['quantite'];
        $serialNumbers = collect(preg_split('/\R/u', $data['numeros_serie'] ?? '') ?: [])
            ->map(fn (string $serial): string => trim($serial))
            ->filter()
            ->values();
        unset($data['quantite'], $data['numeros_serie']);

        if ($serialNumbers->isNotEmpty() && $serialNumbers->count() !== $quantity) {
            throw ValidationException::withMessages([
                'numeros_serie' => 'Indiquez un numéro de série par appareil, ou laissez ce champ vide.',
            ]);
        }
        if ($serialNumbers->count() !== $serialNumbers->unique()->count()) {
            throw ValidationException::withMessages(['numeros_serie' => 'Chaque numéro de série doit être unique.']);
        }
        if ($serialNumbers->isNotEmpty() && Equipment::whereIn('numero_serie', $serialNumbers)->exists()) {
            throw ValidationException::withMessages(['numeros_serie' => 'Un numéro de série existe déjà dans le parc.']);
        }

        $equipments = DB::transaction(function () use ($data, $quantity, $serialNumbers, $request) {
            $created = collect();
            for ($unit = 0; $unit < $quantity; $unit++) {
                $created->push(Equipment::create($data + [
                    'code_unique' => $this->generateUniqueCode(),
                    'numero_serie' => $serialNumbers->get($unit),
                    'quantite' => 1,
                    'etat' => 'en stock',
                    'user_id' => $request->user()->id,
                ]));
            }

            ActivityLogger::record(
                "Ajout de {$quantity} unité(s) de {$data['designation']}",
                'CREATE',
                'equipements',
                $created->first()->id,
            );

            return $created;
        });

        return redirect()->route('equipements.index')
            ->with('success', $equipments->count().' appareil(s) ajouté(s), chacun avec son propre code unique.');
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipments.form', $this->equipmentFormData($equipment));
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $data = $this->validatedData($request, $equipment);
        $latestMovement = $equipment->affectations()
            ->latest('date_affectation')
            ->latest('id')
            ->value('type_mouvement');
        $hasActiveAffectation = in_array($latestMovement, ['affectation', 'transfert'], true);
        $hasActiveMaintenance = $equipment->maintenances()->blocking()->exists();

        if ($data['etat'] === 'en stock' && ($hasActiveAffectation || $hasActiveMaintenance)) {
            return back()->withErrors(['etat' => 'Clôturez d’abord l’affectation ou la maintenance en cours.'])->withInput();
        }
        if ($data['etat'] === 'distribué' && ! $hasActiveAffectation) {
            return back()->withErrors(['etat' => 'Enregistrez une affectation pour attribuer cet état.'])->withInput();
        }
        if ($data['etat'] === 'en maintenance' && ! $hasActiveMaintenance) {
            return back()->withErrors(['etat' => 'Planifiez une maintenance pour attribuer cet état.'])->withInput();
        }

        $equipment->update($data);
        ActivityLogger::record("Modification de l’équipement {$equipment->designation}", 'UPDATE', 'equipements', $equipment->id);

        return redirect()->route('equipements.index')->with('success', 'Équipement mis à jour.');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        if ($equipment->affectations()->exists() || $equipment->maintenances()->exists()) {
            return back()->withErrors(['equipment' => 'Cet équipement possède un historique. Archivez-le en le passant à l’état « retiré » au lieu de le supprimer.']);
        }

        $name = $equipment->designation;
        $id = $equipment->id;
        $equipment->delete();
        ActivityLogger::record("Suppression de l’équipement {$name}", 'DELETE', 'equipements', $id);

        return redirect()->route('equipements.index')->with('success', 'Équipement supprimé.');
    }

    private function validatedData(Request $request, ?Equipment $equipment = null): array
    {
        $rules = [
            'designation' => ['required', 'string', 'max:150'],
            'marque' => ['nullable', 'string', 'max:100'],
            'modele' => ['nullable', 'string', 'max:100'],
            'seuil_alerte' => ['required', 'integer', 'min:0'],
            'date_acquisition' => ['nullable', 'date'],
            'source_financement' => ['nullable', 'string', 'max:100'],
            'categorie_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];

        if ($equipment !== null) {
            $rules['numero_serie'] = ['nullable', 'string', 'max:100'];
            $rules['etat'] = ['required', Rule::in(['en stock', 'distribué', 'en maintenance', 'en panne', 'retiré'])];
        } else {
            $rules['quantite'] = ['required', 'integer', 'min:1', 'max:1000'];
            $rules['numeros_serie'] = ['nullable', 'string', 'max:60000'];
        }

        return $request->validate($rules);
    }

    private function equipmentFormData(Equipment $equipment): array
    {
        return [
            'equipment' => $equipment,
            'categories' => Category::orderBy('nom_categorie')->get(),
        ];
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'EQ-'.now()->format('Y').'-'.Str::upper(Str::random(10));
        } while (Equipment::where('code_unique', $code)->exists());

        return $code;
    }
}
