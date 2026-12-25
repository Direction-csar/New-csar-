<?php

namespace App\Services\Magasin;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Source unique de vérité pour le catalogue produits du circuit stock.
 *
 * Toutes les entrées Web/API passent par ce service afin de garantir :
 * produit existant et actif, unité officielle, format autorisé et libellé
 * historique compatible avec l'ancien format « Produit [25kg] — motif ».
 */
class ProductCatalogService
{
    /** Produits actifs destinés aux sélecteurs Web et mobiles. */
    public function activeProducts()
    {
        return Product::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'unit', 'description', 'image']);
    }

    public function payload(Product $product): array
    {
        $unit = $this->unitFor($product);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'category' => $product->category,
            'unit' => $unit,
            'formats_kg' => $this->formatsFor($product),
            'container_label' => $this->containerLabel($product),
            'image_url' => $product->image_url,
        ];
    }

    public function unitFor(Product $product): string
    {
        $unit = mb_strtolower(trim((string) $product->unit));
        return ($unit === 'l' || str_starts_with($unit, 'litre')) ? 'L' : 'kg';
    }

    public function containerLabel(Product $product): string
    {
        return $this->unitFor($product) === 'L' ? 'Bidons' : 'Sacs';
    }

    /** Formats autorisés pour le produit (les valeurs par défaut historiques sont conservées). */
    public function formatsFor(Product $product): array
    {
        $unit = $this->unitFor($product);
        $decoded = json_decode((string) ($product->description ?? ''), true);
        $formats = [];

        if (is_array($decoded)) {
            $key = $unit === 'L' ? 'formats_l' : 'formats_kg';
            if (isset($decoded[$key]) && is_array($decoded[$key])) {
                $formats = $decoded[$key];
            }
        }

        if (empty($formats)) {
            $formats = $unit === 'L' ? [1, 5, 10, 20, 25] : [5, 10, 25, 50, 100];
        }

        return array_values(array_unique(array_map(
            fn ($v) => (float) $v,
            array_filter($formats, fn ($v) => is_numeric($v) && (float) $v > 0)
        )));
    }

    /**
     * Résout et valide le produit d'une requête métier.
     *
     * Compatibilité transitoire : une ancienne requête sans product_id est
     * acceptée uniquement si son libellé contient un produit officiel actif
     * au format « Nom [formatUnité] ». Les noms inconnus sont rejetés.
     *
     * @return array{ok:bool,message?:string,product?:Product,product_id?:int,format?:float,unit?:string,label?:string}
     */
    public function resolveForMovementPayload(array $data, bool $requireFormat = true): array
    {
        $label = trim((string) ($data['label'] ?? ''));
        $parsed = $this->parseProductLabel($label);

        $productResult = $this->resolveProduct(
            isset($data['product_id']) && $data['product_id'] !== null && $data['product_id'] !== ''
                ? (int) $data['product_id']
                : null,
            $parsed['name']
        );

        if (!$productResult['ok']) {
            return $productResult;
        }

        /** @var Product $product */
        $product = $productResult['product'];
        $officialUnit = $this->unitFor($product);

        $nameMismatch = $parsed['name'] !== null
            && $this->normalizeName($parsed['name']) !== ''
            && $this->normalizeName($parsed['name']) !== $this->normalizeName($product->name);

        if ($nameMismatch) {
            // Le produit structuré (product_id) fait foi : un texte qui ne
            // désigne aucun produit du catalogue est un simple motif libre —
            // le serveur régénère de toute façon le libellé canonique.
            // En revanche, un libellé structuré « AutreProduit [xkg] » ou le
            // nom exact d'un AUTRE produit officiel est un vrai conflit.
            $conflictsWithOtherProduct = Product::get(['id', 'name'])->contains(
                fn ($p) => (int) $p->id !== (int) $product->id
                    && $this->normalizeName($p->name) === $this->normalizeName($parsed['name'])
            );
            if ($parsed['format'] !== null || $conflictsWithOtherProduct) {
                return ['ok' => false, 'message' => 'Le libellé ne correspond pas au produit officiel sélectionné.'];
            }
        }

        if ($parsed['unit'] !== null && $parsed['unit'] !== $officialUnit) {
            return ['ok' => false, 'message' => sprintf('Unité incohérente pour %s : %s attendu.', $product->name, $officialUnit)];
        }

        $format = null;
        if (isset($data['format']) && $data['format'] !== null && $data['format'] !== '') {
            $format = (float) $data['format'];
        } elseif ($parsed['format'] !== null) {
            $format = (float) $parsed['format'];
        }

        if ($requireFormat && ($format === null || $format <= 0)) {
            return ['ok' => false, 'message' => 'Le format du contenant est obligatoire pour ce produit.'];
        }

        if ($format !== null && $format > 0 && !$this->formatAllowed($product, $format)) {
            return ['ok' => false, 'message' => sprintf(
                'Format %.2g %s non autorisé pour %s.',
                $format,
                $officialUnit,
                $product->name
            )];
        }

        if ($parsed['format'] !== null && $format !== null && abs((float) $parsed['format'] - $format) > 0.0001) {
            return ['ok' => false, 'message' => 'Le format du libellé ne correspond pas au format sélectionné.'];
        }

        $canonicalLabel = $label;
        if ($format !== null && $format > 0) {
            $suffix = $this->suffixAfterMotifSeparator($label);
            if ($suffix === null && $parsed['format'] === null && $nameMismatch) {
                // Motif libre sans séparateur « — » : il est conservé tel quel
                // dans le libellé canonique régénéré.
                $suffix = $label !== '' ? $label : null;
            }
            $canonicalLabel = $this->canonicalLabel($product, $format, $suffix);
        }

        return [
            'ok' => true,
            'product' => $product,
            'product_id' => (int) $product->id,
            'format' => $format,
            'unit' => $officialUnit,
            'label' => $canonicalLabel,
        ];
    }

    /**
     * Résolution stricte pour les nouvelles instructions DG.
     *
     * @return array{ok:bool,message?:string,product?:Product}
     */
    public function resolveForOperation(array $data): array
    {
        $productId = isset($data['product_id']) && $data['product_id'] !== '' ? (int) $data['product_id'] : null;
        $legacyName = trim((string) ($data['produit'] ?? ''));

        return $this->resolveProduct($productId, $legacyName !== '' ? $legacyName : null);
    }

    /** @return array{ok:bool,message?:string,product?:Product} */
    public function resolveProduct(?int $productId, ?string $legacyName = null): array
    {
        if ($productId) {
            $product = Product::find($productId);
            if (!$product) {
                return ['ok' => false, 'message' => 'Produit inexistant dans le catalogue officiel.'];
            }
            if (!$product->is_active) {
                return ['ok' => false, 'message' => sprintf('Le produit %s est inactif.', $product->name)];
            }

            if ($legacyName && $this->normalizeName($legacyName) !== '' && $this->normalizeName($legacyName) !== $this->normalizeName($product->name)) {
                // Conflit réel uniquement si le texte désigne exactement un
                // AUTRE produit du catalogue. Sinon c'est un motif libre :
                // product_id fait foi et le libellé canonique est régénéré.
                $conflict = Product::get(['id', 'name'])->contains(
                    fn ($p) => (int) $p->id !== (int) $product->id
                        && $this->normalizeName($p->name) === $this->normalizeName($legacyName)
                );
                if ($conflict) {
                    return ['ok' => false, 'message' => 'Le nom du produit ne correspond pas à l’identifiant transmis.'];
                }
            }

            return ['ok' => true, 'product' => $product];
        }

        $name = trim((string) $legacyName);
        if ($name === '') {
            return ['ok' => false, 'message' => 'Sélectionnez un produit officiel du catalogue.'];
        }

        $key = $this->normalizeName($name);
        $matches = Product::get(['id', 'name', 'is_active'])->filter(
            fn ($p) => $this->normalizeName($p->name) === $key
        )->values();

        if ($matches->isEmpty()) {
            return ['ok' => false, 'message' => 'Produit inconnu du catalogue officiel. Création automatique interdite.'];
        }

        $active = $matches->first(fn ($p) => (bool) $p->is_active);
        if (!$active) {
            return ['ok' => false, 'message' => 'Le produit correspondant est inactif.'];
        }

        return ['ok' => true, 'product' => Product::find($active->id)];
    }

    public function formatAllowed(Product $product, float $format): bool
    {
        foreach ($this->formatsFor($product) as $allowed) {
            if (abs((float) $allowed - $format) < 0.0001) {
                return true;
            }
        }
        return false;
    }

    /**
     * Libellé canonique rétrocompatible avec l'ancien parsing :
     * « Riz [25kg] — Motif métier éventuel ».
     */
    public function canonicalLabel(Product $product, float $format, ?string $suffix = null): string
    {
        $label = sprintf('%s [%s%s]', $product->name, $this->formatNumber($format), $this->unitFor($product));
        $suffix = trim((string) $suffix);
        return $suffix !== '' ? $label . ' — ' . $suffix : $label;
    }

    /** @return array{name:?string,format:?float,unit:?string} */
    public function parseProductLabel(?string $label): array
    {
        $label = trim((string) $label);

        if (preg_match('/^(.+?)\s*\[(\d+(?:[\.,]\d+)?)\s*(kg|L|litres?)\]/iu', $label, $m)) {
            return [
                'name' => trim($m[1]),
                'format' => (float) str_replace(',', '.', $m[2]),
                'unit' => mb_strtolower($m[3]) === 'kg' ? 'kg' : 'L',
            ];
        }

        if (preg_match('/Produit:\s*(.+?)\s*(?:\||$)/iu', $label, $m)) {
            return ['name' => trim($m[1]), 'format' => null, 'unit' => null];
        }

        // Un ancien client peut transmettre uniquement le nom exact du produit.
        return ['name' => $label !== '' ? trim(explode('—', $label)[0]) : null, 'format' => null, 'unit' => null];
    }

    public function suffixAfterMotifSeparator(?string $label): ?string
    {
        $label = trim((string) $label);
        if ($label === '' || !str_contains($label, '—')) {
            return null;
        }
        $parts = explode('—', $label, 2);
        $suffix = trim($parts[1] ?? '');
        return $suffix !== '' ? $suffix : null;
    }

    public function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    public function normalizeName(?string $name): string
    {
        $value = Str::ascii((string) $name);
        $value = preg_replace('/\s+/', ' ', trim($value)) ?? '';
        return mb_strtolower($value);
    }
}
