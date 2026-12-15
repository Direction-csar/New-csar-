<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_french_about_page_shows_institutional_content(): void
    {
        $html = $this->get('/fr/a-propos')->assertOk()->getContent();
        $text = $this->visibleText($html);

        foreach ([
            'Prévenir - Protéger - Renforcer',
            'Au service de la sécurité alimentaire durable du Sénégal',
            'Décret n°2024-11 du 5 janvier 2024',
            'Qui sommes-nous ?',
            'Notre Vision à l\'horizon 2035',
            'Devenir la structure de référence',
            'Collaboration', 'Solidarité', 'Anticipation', 'Redevabilité',
            'Gérer les stocks de sécurité alimentaire de l\'État',
            'Nos Chiffres Clés', 'Nos Axes d\'intervention', 'Axe 5',
            'Nous agissons ensemble',
            'Banque Africaine de Développement', 'Qatar Charity', 'Counterpart International',
        ] as $expected) {
            $this->assertStringContainsString($expected, $text, "Manquant (fr) : {$expected}");
        }
        $this->assertStringNotContainsString('jusqu\'en 2028', $html);
    }

    public function test_default_key_figures_match_official_values(): void
    {
        $html = $this->get('/fr/a-propos')->assertOk()->getContent();

        foreach (['data-target="71"', 'data-target="14"', 'data-target="90"', 'data-target="50"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
    }

    public function test_english_and_arabic_about_pages_are_translated(): void
    {
        $en = $this->get('/en/a-propos')->assertOk()->getContent();
        $this->assertStringContainsString('Prevent - Protect - Strengthen', $en);
        $this->assertStringContainsString('Who are we?', $en);
        $this->assertStringContainsString('Our Vision for 2035', $en);
        $this->assertStringContainsString('World Bank', $en);
        $this->assertStringNotContainsString('about.', strip_tags($en));

        $ar = $this->get('/ar/a-propos')->assertOk()->getContent();
        $this->assertStringContainsString('الوقاية - الحماية - التعزيز', $ar);
        $this->assertStringContainsString('من نحن؟', $ar);
        $this->assertStringContainsString('رؤيتنا في أفق 2035', $ar);
        $this->assertStringContainsString('قطر الخيرية', $ar);
        $this->assertStringNotContainsString('about.axis', strip_tags($ar));
        $this->assertStringNotContainsString('about.partners', strip_tags($ar));
    }

    public function test_partner_logos_exist_and_are_listed_publicly(): void
    {
        foreach (['fao.svg', 'banque-mondiale.png', 'bad.png', 'counterpart.png', 'qatar-charity.png', 'arabie-saoudite.png', 'japon.png'] as $file) {
            $this->assertFileExists(public_path('images/partners/' . $file));
        }

        $html = $this->get('/fr/partenaires')->assertOk()->getContent();
        foreach (['fao.svg', 'banque-mondiale.png', 'bad.png', 'counterpart.png', 'qatar-charity.png', 'fsrp.png', 'fongip.jpeg'] as $logo) {
            $this->assertStringContainsString($logo, $html);
        }
        $this->assertStringNotContainsString('logo arabie saudia.png', $html);
    }

    private function visibleText(string $html): string
    {
        return preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
    }
}
