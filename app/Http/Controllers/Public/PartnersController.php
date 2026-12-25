<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\TechnicalPartner;
use App\Support\PartnerCatalog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PartnersController extends Controller
{
    public function index()
    {
        $partners = TechnicalPartner::where('status', 'active')
            ->orderBy('name')
            ->get();

        // Partners coming from database (normalized to a simple array structure)
        $dbItems = $partners->map(function (TechnicalPartner $p) {
            return [
                'name' => $p->name,
                'organization' => $p->organization,
                'type' => $p->type ?: 'institution',
                'website' => $p->website,
                'logo_url' => $p->logo ? \Storage::url($p->logo) : null,
            ];
        })->values()->all();

        $catalog = PartnerCatalog::featured();
        $historical = PartnerCatalog::historical();
        $known = PartnerCatalog::logoBasenames();

        $fileItems = [];
        $files = File::exists(public_path('images/partners')) ? File::files(public_path('images/partners')) : [];
        foreach ($files as $file) {
            $basename = $file->getFilename();
            if (in_array($basename, $known, true)) {
                continue;
            }
            $slug = strtolower(pathinfo($basename, PATHINFO_FILENAME));
            $fileItems[] = [
                'name' => Str::headline(str_replace(['_', '-'], ' ', $slug)),
                'organization' => null,
                'type' => 'agency',
                'website' => '#',
                'logo_url' => asset('images/partners/' . $basename),
            ];
        }

        $allItems = collect($catalog)
            ->merge($historical)
            ->merge($fileItems)
            ->unique(fn ($item) => ($item['logo_url'] ?? '') . '|' . ($item['name'] ?? ''))
            ->values();
        $grouped = $allItems->groupBy('type');

        return view('public.partners', [
            'grouped' => $grouped,
        ]);
    }
}