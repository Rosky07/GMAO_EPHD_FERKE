<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private const CONFIG = [
        'route' => 'categories',
        'field' => 'nom_categorie',
        'title' => 'Catégories',
        'singular' => 'catégorie',
        'description' => 'Classez vos équipements par famille de matériel.',
        'usage' => 'équipement(s)',
    ];

    public function index(): View
    {
        return view('referentials.index', [
            'config' => self::CONFIG,
            'items' => Category::withCount('equipments as usage_count')->orderBy('nom_categorie')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('referentials.form', ['config' => self::CONFIG, 'item' => new Category]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = Category::create($this->validatedData($request));
        ActivityLogger::record("Création de la catégorie {$category->nom_categorie}", 'CREATE', 'categories', $category->id);

        return redirect()->route('categories.index')->with('success', 'Catégorie créée.');
    }

    public function edit(Category $category): View
    {
        return view('referentials.form', ['config' => self::CONFIG, 'item' => $category]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validatedData($request, $category));
        ActivityLogger::record("Modification de la catégorie {$category->nom_categorie}", 'UPDATE', 'categories', $category->id);

        return redirect()->route('categories.index')->with('success', 'Catégorie mise à jour.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->equipments()->exists()) {
            return back()->withErrors(['referential' => 'Cette catégorie est utilisée par des équipements : réaffectez-les avant de la supprimer.']);
        }

        $id = $category->id;
        $name = $category->nom_categorie;
        $category->delete();
        ActivityLogger::record("Suppression de la catégorie {$name}", 'DELETE', 'categories', $id);

        return redirect()->route('categories.index')->with('success', 'Catégorie supprimée.');
    }

    private function validatedData(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'nom_categorie' => ['required', 'string', 'max:100', Rule::unique('categories', 'nom_categorie')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
