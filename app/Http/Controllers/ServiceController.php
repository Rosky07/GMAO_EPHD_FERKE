<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    private const CONFIG = [
        'route' => 'services',
        'field' => 'nom_service',
        'title' => 'Services',
        'singular' => 'service',
        'description' => 'Déclarez les services qui reçoivent les équipements affectés.',
        'usage' => 'affectation(s)',
    ];

    public function index(): View
    {
        return view('referentials.index', [
            'config' => self::CONFIG,
            'items' => Service::withCount('affectations as usage_count')->orderBy('nom_service')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('referentials.form', ['config' => self::CONFIG, 'item' => new Service]);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = Service::create($this->validatedData($request));
        ActivityLogger::record("Création du service {$service->nom_service}", 'CREATE', 'services', $service->id);

        return redirect()->route('services.index')->with('success', 'Service créé.');
    }

    public function edit(Service $service): View
    {
        return view('referentials.form', ['config' => self::CONFIG, 'item' => $service]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $service->update($this->validatedData($request, $service));
        ActivityLogger::record("Modification du service {$service->nom_service}", 'UPDATE', 'services', $service->id);

        return redirect()->route('services.index')->with('success', 'Service mis à jour.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        // La clé étrangère affectations.service_id est en RESTRICT : on prévient l'erreur SQL.
        if ($service->affectations()->exists()) {
            return back()->withErrors(['referential' => 'Ce service possède un historique d’affectations et ne peut pas être supprimé.']);
        }

        $id = $service->id;
        $name = $service->nom_service;
        $service->delete();
        ActivityLogger::record("Suppression du service {$name}", 'DELETE', 'services', $id);

        return redirect()->route('services.index')->with('success', 'Service supprimé.');
    }

    private function validatedData(Request $request, ?Service $service = null): array
    {
        return $request->validate([
            'nom_service' => ['required', 'string', 'max:100', Rule::unique('services', 'nom_service')->ignore($service?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
