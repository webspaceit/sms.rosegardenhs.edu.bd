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
}
