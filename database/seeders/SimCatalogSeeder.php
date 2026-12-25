<?php

namespace Database\Seeders;

use App\Models\SimProduct;
use App\Models\SimProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SimCatalogSeeder extends Seeder
{
    private const CATALOG = [
        'Céréales' => [
            ['MIL_SOUNA', 'Mil souna', 'kg'],
            ['SORGHO_LOCAL', 'Sorgho local', 'kg'],
            ['MAIS_LOCAL', 'Maïs local', 'kg'],
            ['MAIS_IMPORTE', 'Maïs importé', 'kg'],
            ['RIZ_LOCAL_DECORTIQUE', 'Riz local décortiqué', 'kg'],
            ['RIZ_ORD_BRISE_IMP', 'Riz ordinaire brisé importé', 'kg'],
            ['RIZ_BRISE_PARFUME_IMP', 'Riz brisé parfumé importé', 'kg'],
            ['RIZ_ENTIER_IMP', 'Riz entier importé', 'kg'],
        ],
        'Légumineuses' => [
            ['NIEBE_O1', 'Niébé 1ère qualité', 'kg'],
            ['NIEBE_O2', 'Niébé 2ème qualité', 'kg'],
            ['ARACHIDE_COQUE', 'Arachide coque', 'kg'],
            ['ARACHIDE_DECORTIQUEE', 'Arachide décortiquée', 'kg'],
        ],
        'Légumes' => [
            ['OIGNON_LOCAL', 'Oignon local', 'kg'],
            ['OIGNON_IMPORTE', 'Oignon importé', 'kg'],
            ['POT_LOCALE', 'Pomme de terre locale', 'kg'],
            ['POT_IMPORTEE', 'Pomme de terre importée', 'kg'],
            ['CAROTTE_LOCALE', 'Carotte locale', 'kg'],
            ['CAROTTE_IMPORTEE', 'Carotte importée', 'kg'],
            ['TOMATE_CONCENTREE', 'Tomate concentrée', 'kg'],
        ],
        'Fruits' => [
            ['BANANE_LOCALE', 'Banane locale', 'kg'],
            ['MANGUE', 'Mangue', 'kg'],
        ],
        'Bétail' => [
            ['BOVIN_MALE_MATURE', 'Bovin mâle mature (ndama, zébu — environ 5 ans)', 'tête'],
            ['OVIN_MALE_MATURE', 'Ovin mâle mature (peulh peulh, ndama, toubabiré — environ 2 ans)', 'tête'],
            ['CAPRIN_MALE_MATURE', 'Caprin mâle mature (ndama, chèvre ordinaire — environ 1 an)', 'tête'],
        ],
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::CATALOG as $categoryName => $products) {
            $category = SimProductCategory::where('slug', Str::slug($categoryName))
                ->orWhere('name', $categoryName)
                ->first();
            if (!$category) {
                $category = new SimProductCategory(['slug' => Str::slug($categoryName)]);
            }
            $category->name = $categoryName;
            $category->is_active = true;
            $category->display_order = $order;
            $category->save();

            foreach ($products as $i => [$code, $name, $unit]) {
                $product = SimProduct::where('code', $code)->first()
                    ?: SimProduct::where('sim_product_category_id', $category->id)->where('name', $name)->first()
                    ?: new SimProduct(['code' => $code]);
                if (!$product->code) {
                    $product->code = $code;
                }
                $product->sim_product_category_id = $category->id;
                $product->name = $name;
                $product->unit = $unit;
                $product->origin_type = $product->origin_type ?: 'local';
                $product->survey_type = 'collecte';
                $product->display_order = $i;
                $product->is_active = true;
                if (!$product->slug) {
                    $product->slug = Str::slug($name).'-'.Str::lower(Str::random(4));
                }
                $product->save();
            }
            $order++;
        }
    }
}
