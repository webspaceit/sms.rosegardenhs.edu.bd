<?php
declare(strict_types=1);

namespace App\Core;

/** Student card designs, grouped by layout. Each layout has four artworks. */
final class IdCardDesign
{
    public static function templates(): array
    {
        return [
            1 => 'Classic Curve', 2 => 'Double Curve', 3 => 'Wave Curve', 4 => 'Arc Lines',
            5 => 'Angled Crest', 6 => 'Chevron Crest', 7 => 'Diagonal Crest', 8 => 'Facet Crest',
            9 => 'Classic Frame', 10 => 'Double Frame', 11 => 'Corner Frame', 12 => 'Line Frame',
            13 => 'Side Stripe', 14 => 'Double Stripe', 15 => 'Stepped Stripe', 16 => 'Diagonal Stripe',
            17 => 'Centered Bands', 18 => 'Offset Bands', 19 => 'Ribbon Bands', 20 => 'Panel Bands',
            21 => 'My uploaded template',
            22 => 'Art Deco Gold', 23 => 'Art Deco Silver',
            24 => 'Botanical Laurel', 25 => 'Botanical Bloom',
            26 => 'Aurora Ribbon', 27 => 'Aurora Prism',
            28 => 'Heritage Crest', 29 => 'Heritage Medal',
            30 => 'Vienna Filigree', 31 => 'Royal Sapphire',
            32 => 'Emerald Trellis', 33 => 'Copper Mosaic',
            34 => 'Pearl Meridian', 35 => 'Midnight Constellation',
            36 => 'Lotus Garden', 37 => 'Jade Pavilion',
            38 => 'Sunrise Fan', 39 => 'Moonlit Horizon',
            40 => 'Opal Facets', 41 => 'Amber Geometry',
            42 => 'Coral Petals', 43 => 'Lavender Weave',
            44 => 'Ocean Waves', 45 => 'Glacier Lines',
            46 => 'Burgundy Crest', 47 => 'Ivory Scroll',
            48 => 'Copper Compass', 49 => 'Silver Rosette',
            50 => 'Classic Archway', 51 => 'Festival Diamond',
        ];
    }

    public static function key(int $branchId, int $yearId): string
    {
        return 'id_card_template_b' . $branchId . '_y' . $yearId;
    }

    public static function valid(int $id): bool
    {
        return isset(self::templates()[$id]);
    }

    /** @return array{0:int,1:int} Layout and artwork variant */
    public static function layout(int $id): array
    {
        if ($id <= 20) return [intdiv($id - 1, 4), ($id - 1) % 4];
        if ($id >= 30) return [9 + $id - 30, 0];
        return [5 + intdiv($id - 22, 2), ($id - 22) % 2];
    }

    public static function mix(string $first, string $second, float $amount): string
    {
        $a = array_map('hexdec', str_split(substr($first, 1), 2));
        $b = array_map('hexdec', str_split(substr($second, 1), 2));
        return sprintf('#%02x%02x%02x',
            (int) round($a[0] * (1 - $amount) + $b[0] * $amount),
            (int) round($a[1] * (1 - $amount) + $b[1] * $amount),
            (int) round($a[2] * (1 - $amount) + $b[2] * $amount)
        );
    }

    public static function customKey(int $branchId): string
    {
        return 'id_card_custom_layout_b' . $branchId;
    }

    /** Coordinates are percentages of the card. Font size is a percentage of its width. */
    public static function customFields(): array
    {
        return [
            'logo' => ['Logo', 42, 2, 16, 11, 0],
            'school' => ['School name', 5, 14, 90, 7, 5],
            'campus' => ['Campus name', 5, 21, 90, 5, 4],
            'photo' => ['Student photo', 35, 28, 30, 20, 0],
            'id' => ['Student ID', 15, 49, 70, 5, 4],
            'name' => ['Student name', 5, 55, 90, 7, 6],
            'details' => ['Class, section, shift, roll, blood, mobile', 10, 63, 80, 21, 4],
            'type' => ['Card title', 10, 84, 80, 5, 4],
            'validity' => ['Validity year', 5, 91, 40, 5, 3],
            'signature' => ['Signature', 55, 89, 40, 8, 0],
        ];
    }

    public static function customLayout(?string $json = null): array
    {
        $saved = json_decode($json ?? '', true);
        $result = [];
        foreach (self::customFields() as $key => [$label, $x, $y, $w, $h, $font]) {
            $input = is_array($saved[$key] ?? null) ? $saved[$key] : [];
            $x = max(0, min(98, (float) ($input['x'] ?? $x)));
            $y = max(0, min(98, (float) ($input['y'] ?? $y)));
            $w = max(2, min(100 - $x, (float) ($input['w'] ?? $w)));
            $h = max(2, min(100 - $y, (float) ($input['h'] ?? $h)));
            $font = max(0, min(15, (float) ($input['font'] ?? $font)));
            $result[$key] = compact('x', 'y', 'w', 'h', 'font') + ['visible' => (bool) ($input['visible'] ?? true)];
        }
        return $result;
    }

}
