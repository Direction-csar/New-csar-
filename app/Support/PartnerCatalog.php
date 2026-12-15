<?php

namespace App\Support;

class PartnerCatalog
{
    public static function featured(): array
    {
        $items = [
            ['key' => 'pam', 'type' => 'agency', 'website' => 'https://fr.wfp.org/', 'logo' => 'images/logos/logo pam.jpeg'],
            ['key' => 'fao', 'type' => 'agency', 'website' => 'https://www.fao.org/', 'logo' => 'images/partners/fao.svg'],
            ['key' => 'bm', 'type' => 'agency', 'website' => 'https://www.worldbank.org/', 'logo' => 'images/partners/banque-mondiale.png'],
            ['key' => 'bad', 'type' => 'agency', 'website' => 'https://www.afdb.org/', 'logo' => 'images/partners/bad.png'],
            ['key' => 'araa', 'type' => 'agency', 'website' => 'https://www.araa.org/fr', 'logo' => 'images/logos/logo arra.png'],
            ['key' => 'arabie', 'type' => 'government', 'website' => 'https://my.gov.sa/', 'logo' => 'images/partners/arabie-saoudite.png'],
            ['key' => 'japon', 'type' => 'government', 'website' => 'https://www.japan.go.jp/', 'logo' => 'images/partners/japon.png'],
            ['key' => 'counterpart', 'type' => 'ong', 'website' => 'https://www.counterpart.org/', 'logo' => 'images/partners/counterpart.png'],
            ['key' => 'qatar', 'type' => 'ong', 'website' => 'https://www.qcharity.org/', 'logo' => 'images/partners/qatar-charity.png'],
        ];

        return array_map(fn ($i) => $i + [
            'name' => __('about.partners.' . $i['key']),
            'organization' => null,
            'logo_url' => asset($i['logo']),
        ], $items);
    }

    public static function historical(): array
    {
        $items = [
            ['name' => 'FSRP', 'organization' => 'Programme de Résilience du Système Alimentaire en Afrique de l\'Ouest', 'type' => 'agency', 'website' => 'https://fsrp.araa.org/fr', 'logo' => 'images/partners/fsrp.png'],
            ['name' => 'JICA – Agence Japonaise de Coopération Internationale', 'organization' => null, 'type' => 'agency', 'website' => 'https://www.jica.go.jp/french/', 'logo' => 'images/partners/jica.jpg'],
            ['name' => 'ANSD – Agence Nationale de la Statistique et de la Démographie', 'organization' => null, 'type' => 'institution', 'website' => 'https://recrute.ansd.sn/', 'logo' => 'images/partners/ansd.png'],
            ['name' => 'FONGIP – Fonds de Garantie des Investissements Prioritaires', 'organization' => null, 'type' => 'institution', 'website' => 'https://www.fongip.sn/', 'logo' => 'images/partners/fongip.jpeg'],
        ];

        return array_map(fn ($i) => $i + ['logo_url' => asset($i['logo'])], $items);
    }

    public static function marquee(): array
    {
        $historical = collect(self::historical())->keyBy(fn ($i) => strtok($i['name'], ' '));
        $featured = collect(self::featured())->keyBy('key');

        return collect([
            $historical['FSRP'], $historical['JICA'], $featured['araa'], $featured['pam'], $historical['ANSD'], $historical['FONGIP'],
            $featured['fao'], $featured['bm'], $featured['bad'], $featured['arabie'], $featured['japon'], $featured['counterpart'], $featured['qatar'],
        ])->map(fn ($i) => [
            'title' => isset($i['key']) ? $i['name'] : strtok($i['name'], ' '),
            'website' => $i['website'],
            'logo_url' => $i['logo_url'],
        ])->all();
    }

    public static function logoBasenames(): array
    {
        return collect(array_merge(self::featured(), self::historical()))
            ->map(fn ($i) => basename($i['logo']))
            ->all();
    }
}
