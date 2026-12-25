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

    /** @return array<string, array<int, string>> */
    public static function templateGroups(): array
    {
        $templates = self::templates();
        $ranges = [
            'Curves and arcs' => [1, 4],
            'Crests and angles' => [5, 8],
            'Frames' => [9, 12],
            'Stripes' => [13, 16],
            'Bands and panels' => [17, 20],
            'Custom upload' => [21, 21],
            'Art Deco' => [22, 23],
            'Botanical' => [24, 25],
            'Aurora' => [26, 27],
            'Heritage' => [28, 29],
            'Decorative collection' => [30, 51],
        ];
        $groups = [];
        foreach ($ranges as $label => [$first, $last]) {
            $groups[$label] = array_filter($templates, static fn (int $id): bool => $id >= $first && $id <= $last, ARRAY_FILTER_USE_KEY);
        }
        return $groups;
    }

    public static function valid(int $id): bool
    {
        return isset(self::templates()[$id]);
    }

    public static function typeTemplateKey(string $type): string
    {
        return match ($type) {
            'teacher' => 'id_card_teacher_design_template',
            'staff' => 'id_card_staff_design_template',
            default => 'id_card_design_template',
        };
    }

    /** @return array<string, string> */
    public static function backColorDefaults(int $template, array $settings, string $type): array
    {
        $colors = self::colorsFor($template, $settings);
        $classicStaff = $template === 1 && in_array($type, ['teacher', 'staff'], true);
        $primary = $classicStaff ? ($settings['id_card_staff_classic_primary_color'] ?? '#6c2164') : $colors['primary'];
        $accent = $classicStaff ? ($settings['id_card_staff_classic_accent_color'] ?? '#fec810') : $colors['accent'];
        if (!preg_match('/^#[0-9a-f]{6}$/i', $primary)) $primary = $colors['primary'];
        if (!preg_match('/^#[0-9a-f]{6}$/i', $accent)) $accent = $colors['accent'];
        return [
            'header' => $primary, 'trim' => $accent, 'body' => '#ffffff',
            'heading' => $primary, 'heading_text' => '#ffffff', 'terms' => '#000000',
            'rails' => $primary, 'signature' => '#000000',
            'footer' => $template === 1 ? $primary : $colors['footer'],
            'decoration' => $colors['decoration'], 'pin' => '#ffffff',
        ];
    }

    public const COLOR_DEFAULTS = [
        'primary' => '#285b36', 'accent' => '#163c24', 'text' => '#17251c',
    ];
    public const ELEMENT_COLORS = [
        'id_badge', 'student_name', 'card_title', 'seal', 'footer', 'decoration', 'paper',
    ];

    private static function decorationColor(int $template, string $accent): string
    {
        return [22 => '#d7b56d', 23 => '#b8c7dc', 24 => '#a8c98e', 25 => '#db9caa',
            26 => '#61c9d0', 27 => '#b9a6ef', 28 => '#d7b56d', 29 => '#b8c7dc'][$template]
            ?? ($template >= 30 && self::valid($template) ? IdCardOrnament::design($template)[3] : $accent);
    }

    /** Add independently editable card elements to a template palette. */
    private static function withElements(array $colors, int $template): array
    {
        return $colors + [
            'id_badge' => $colors['primary'],
            'student_name' => $colors['primary'],
            'card_title' => $colors['primary'],
            'seal' => $colors['primary'],
            'footer' => self::mix($colors['primary'], '#08121f', .64),
            'decoration' => self::decorationColor($template, $colors['accent']),
            'paper' => self::mix($colors['primary'], '#ffffff', .93),
        ];
    }

    /** @return array<string, string> */
    public static function baseColors(array $settings): array
    {
        $colors = self::COLOR_DEFAULTS;
        foreach ($colors as $name => $default) {
            $value = (string) ($settings['id_card_' . $name . '_color'] ?? '');
            if (preg_match('/^#[0-9a-f]{6}$/i', $value)) $colors[$name] = strtolower($value);
        }
        return $colors;
    }

    /** Default colors for each design, with the existing school colors retained on Classic Curve. */
    public static function templateDefaults(int $template, array $settings): array
    {
        if ($template === 1) return self::withElements(self::baseColors($settings), $template);
        $pairs = [
            2 => ['#245c73', '#173c50'], 3 => ['#426747', '#253d2b'],
            4 => ['#594775', '#382849'], 5 => ['#244b70', '#152d45'],
            6 => ['#743f50', '#482635'], 7 => ['#365c58', '#203d39'],
            8 => ['#755431', '#49341d'], 9 => ['#284a70', '#172b46'],
            10 => ['#4b516c', '#2b3149'], 11 => ['#416044', '#263d28'],
            12 => ['#703f4b', '#46252f'], 13 => ['#285e68', '#173940'],
            14 => ['#55517a', '#302d4a'], 15 => ['#6b4930', '#422c1c'],
            16 => ['#31566d', '#1c3547'], 17 => ['#3c634e', '#213e2f'],
            18 => ['#654261', '#3e263d'], 19 => ['#44587b', '#28354d'],
            20 => ['#61583b', '#39331f'], 22 => ['#60491d', '#382b11'],
            23 => ['#374b65', '#202e43'], 24 => ['#315c39', '#1a3821'],
            25 => ['#713d55', '#432338'], 26 => ['#19606c', '#103b45'],
            27 => ['#534779', '#302647'], 28 => ['#674424', '#3e2814'],
            29 => ['#465269', '#293246'],
            30 => ['#603e64', '#38243d'], 31 => ['#234778', '#142a49'],
            32 => ['#216345', '#133c2a'], 33 => ['#864b35', '#502c20'],
            34 => ['#536276', '#303c50'], 35 => ['#292f59', '#171b37'],
            36 => ['#803d61', '#4b2338'], 37 => ['#23645e', '#143d38'],
            38 => ['#82501f', '#4e2e11'], 39 => ['#394576', '#222947'],
            40 => ['#584478', '#352748'], 41 => ['#785320', '#492f11'],
            42 => ['#84463e', '#502820'], 43 => ['#604c82', '#392d50'],
            44 => ['#1b5b78', '#103649'], 45 => ['#386477', '#203d4b'],
            46 => ['#743449', '#461e2b'], 47 => ['#695737', '#403420'],
            48 => ['#794731', '#48291b'], 49 => ['#485a70', '#293647'],
            50 => ['#38583e', '#213625'], 51 => ['#773e65', '#47253b'],
        ];
        if (!isset($pairs[$template])) return self::withElements(self::baseColors($settings), $template);
        [$primary, $accent] = $pairs[$template];
        return self::withElements(['primary' => $primary, 'accent' => $accent, 'text' => self::COLOR_DEFAULTS['text']], $template);
    }

    /** @return array<int, array<string, string>> */
    public static function colorOverrides(string $json): array
    {
        $input = json_decode($json, true);
        if (!is_array($input)) return [];
        $result = [];
        foreach ($input as $id => $colors) {
            if (!is_numeric($id) || !self::valid((int) $id) || (int) $id === 21 || !is_array($colors)) continue;
            foreach (array_merge(array_keys(self::COLOR_DEFAULTS), self::ELEMENT_COLORS) as $name) {
                $value = $colors[$name] ?? '';
                if (is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value)) {
                    $result[(int) $id][$name] = strtolower($value);
                }
            }
        }
        return $result;
    }

    /** @return array<string, string> */
    public static function colorsFor(int $template, array $settings): array
    {
        $overrides = self::colorOverrides((string) ($settings['id_card_template_colors'] ?? ''));
        $colors = array_replace(self::templateDefaults($template, $settings), $overrides[$template] ?? []);
        $elements = self::withElements(array_intersect_key($colors, self::COLOR_DEFAULTS), $template);
        return array_replace($elements, $overrides[$template] ?? []);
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
            'photo' => ['Person photo', 35, 28, 30, 20, 0],
            'id' => ['ID number', 15, 49, 70, 5, 4],
            'name' => ['Name', 5, 55, 90, 7, 6],
            'details' => ['Card details', 10, 63, 80, 21, 4],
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
