<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Étiquettes imprimables : un QR code par équipement, qui ouvre le formulaire de signalement de panne.
 */
class EquipmentLabelController extends Controller
{
    public function show(Equipment $equipment): View
    {
        return view('equipments.labels', [
            'labels' => [$this->label($equipment)],
            'single' => $equipment,
            'categories' => collect(),
            'selectedCategory' => null,
        ]);
    }

    public function index(Request $request): View
    {
        $selectedCategory = $request->integer('categorie_id') ?: null;

        $labels = Equipment::query()
            ->where('etat', '<>', 'retiré')
            ->when($selectedCategory, fn ($query) => $query->where('categorie_id', $selectedCategory))
            ->orderBy('designation')
            ->orderBy('code_unique')
            ->get()
            ->map(fn (Equipment $equipment): array => $this->label($equipment));

        return view('equipments.labels', [
            'labels' => $labels,
            'single' => null,
            'categories' => Category::orderBy('nom_categorie')->get(),
            'selectedCategory' => $selectedCategory,
        ]);
    }

    /**
     * @return array{equipment: Equipment, url: string, svg: string}
     */
    private function label(Equipment $equipment): array
    {
        $url = $equipment->reportUrl();

        return ['equipment' => $equipment, 'url' => $url, 'svg' => $this->qrSvg($url)];
    }

    private function qrSvg(string $data): string
    {
        $options = new QROptions([
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
            'drawLightModules' => false,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($data);
    }
}
