<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Fournisseur;
use App\Models\Reception;
use App\Support\ActivityLogger;
use App\Support\EquipmentUnits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReceptionController extends Controller
{
    public function index(Request $request): View
    {
        $fournisseurId = $request->integer('fournisseur_id') ?: null;

        return view('receptions.index', [
            'fournisseurs' => Fournisseur::orderBy('nom_fournisseur')->get(),
            'fournisseurId' => $fournisseurId,
            'receptions' => Reception::with(['fournisseur', 'user'])
                ->withMin('equipments as designation', 'designation')
                ->when($fournisseurId, fn ($query) => $query->where('fournisseur_id', $fournisseurId))
                ->latest('date_reception')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('receptions.form', [
            'fournisseurs' => Fournisseur::orderBy('nom_fournisseur')->get(),
            'categories' => Category::orderBy('nom_categorie')->get(),
            'selectedFournisseur' => $request->integer('fournisseur_id') ?: null,
        ]);
    }

    /**
     * Enregistre la réception et crée un appareil en stock par unité reçue, relié à la réception.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fournisseur_id' => ['required', 'integer', 'exists:fournisseurs,id'],
            'numero_bon_livraison' => ['required', 'string', 'max:50'],
            'date_reception' => ['required', 'date', 'before_or_equal:today'],
            'quantite_recue' => ['required', 'integer', 'min:1', 'max:500'],
            'designation' => ['required', 'string', 'max:150'],
            'marque' => ['nullable', 'string', 'max:100'],
            'modele' => ['nullable', 'string', 'max:100'],
            'categorie_id' => ['nullable', 'integer', 'exists:categories,id'],
            'seuil_alerte' => ['required', 'integer', 'min:0'],
            'numeros_serie' => ['nullable', 'string', 'max:60000'],
        ]);
        $quantity = (int) $data['quantite_recue'];
        $serialNumbers = EquipmentUnits::serialNumbers($data['numeros_serie'] ?? null, $quantity);
        $userId = $request->user()->id;

        $reception = DB::transaction(function () use ($data, $quantity, $serialNumbers, $userId): Reception {
            $fournisseur = Fournisseur::findOrFail($data['fournisseur_id']);
            $reception = Reception::create([
                'numero_bon_livraison' => $data['numero_bon_livraison'],
                'date_reception' => $data['date_reception'],
                'quantite_recue' => $quantity,
                'fournisseur_id' => $fournisseur->id,
                'user_id' => $userId,
            ]);

            EquipmentUnits::create([
                'designation' => $data['designation'],
                'marque' => $data['marque'] ?? null,
                'modele' => $data['modele'] ?? null,
                'categorie_id' => $data['categorie_id'] ?? null,
                'seuil_alerte' => $data['seuil_alerte'],
                'date_acquisition' => $data['date_reception'],
                'source_financement' => mb_substr($fournisseur->nom_fournisseur, 0, 100),
                'reception_id' => $reception->id,
            ], $quantity, $serialNumbers, $userId);

            ActivityLogger::record(
                "Réception de {$quantity} × {$data['designation']} (BL {$reception->numero_bon_livraison}) de {$fournisseur->nom_fournisseur}",
                'CREATE',
                'receptions',
                $reception->id,
            );

            return $reception;
        });

        return redirect()->route('receptions.show', $reception)
            ->with('success', "Réception enregistrée : {$quantity} appareil(s) ajouté(s) en stock.");
    }

    public function show(Reception $reception): View
    {
        return view('receptions.show', [
            'reception' => $reception->load(['fournisseur', 'user', 'equipments' => fn ($query) => $query->with('category')->orderBy('code_unique')]),
        ]);
    }
}
