<?php

namespace App\Http\Controllers;

use App\Models\Fournisseur;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FournisseurController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->string('type')->toString();

        return view('fournisseurs.index', [
            'type' => array_key_exists($type, Fournisseur::TYPES) ? $type : null,
            'fournisseurs' => Fournisseur::withCount('receptions')
                ->when(array_key_exists($type, Fournisseur::TYPES), fn ($query) => $query->where('type_fournisseur', $type))
                ->orderBy('nom_fournisseur')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('fournisseurs.form', ['fournisseur' => new Fournisseur]);
    }

    public function store(Request $request): RedirectResponse
    {
        $fournisseur = Fournisseur::create($this->validatedData($request));
        ActivityLogger::record("Création du fournisseur {$fournisseur->nom_fournisseur}", 'CREATE', 'fournisseurs', $fournisseur->id);

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur enregistré.');
    }

    public function edit(Fournisseur $fournisseur): View
    {
        return view('fournisseurs.form', compact('fournisseur'));
    }

    public function update(Request $request, Fournisseur $fournisseur): RedirectResponse
    {
        $fournisseur->update($this->validatedData($request, $fournisseur));
        ActivityLogger::record("Modification du fournisseur {$fournisseur->nom_fournisseur}", 'UPDATE', 'fournisseurs', $fournisseur->id);

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur mis à jour.');
    }

    public function destroy(Fournisseur $fournisseur): RedirectResponse
    {
        // La clé étrangère receptions.fournisseur_id est en RESTRICT : on prévient l'erreur SQL.
        if ($fournisseur->receptions()->exists()) {
            return back()->withErrors(['fournisseur' => 'Ce fournisseur a des réceptions enregistrées et ne peut pas être supprimé.']);
        }

        $id = $fournisseur->id;
        $name = $fournisseur->nom_fournisseur;
        $fournisseur->delete();
        ActivityLogger::record("Suppression du fournisseur {$name}", 'DELETE', 'fournisseurs', $id);

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur supprimé.');
    }

    private function validatedData(Request $request, ?Fournisseur $fournisseur = null): array
    {
        return $request->validate([
            'nom_fournisseur' => ['required', 'string', 'max:150', Rule::unique('fournisseurs', 'nom_fournisseur')->ignore($fournisseur?->id)],
            'type_fournisseur' => ['required', Rule::in(array_keys(Fournisseur::TYPES))],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
