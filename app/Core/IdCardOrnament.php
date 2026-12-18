<?php
declare(strict_types=1);

namespace App\Core;

/** Vector artwork for the decorative card collection. */
final class IdCardOrnament
{
    public static function design(int $template): array
    {
        // Heading silhouette, border treatment, pattern, foil color.
        $designs = [
            ['M0 0H200V79L164 94H36L0 79Z', 'double', 'scroll', '#d9b66f'],
            ['M0 0H200V72Q100 113 0 72Z', 'corners', 'diamond', '#a9c8f4'],
            ['M0 0H200V86L178 86 164 99H36L22 86H0Z', 'double', 'trellis', '#96d3a6'],
            ['M0 0H200V89L150 79 100 100 50 79 0 89Z', 'steps', 'mosaic', '#df9c73'],
            ['M0 0H200V78Q145 96 100 94Q55 96 0 78Z', 'fine', 'waves', '#d7dce7'],
            ['M0 0H200V85L100 100 0 85Z', 'corners', 'stars', '#aab9ed'],
            ['M0 0H200V77C155 77 138 101 100 98C62 101 45 77 0 77Z', 'leaves', 'petal', '#e2a3be'],
            ['M0 0H200V83L170 83 150 99H50L30 83H0Z', 'steps', 'trellis', '#88cdbb'],
            ['M0 0H200V75Q150 80 100 100Q50 80 0 75Z', 'rays', 'rays', '#eac47b'],
            ['M0 0H200V82C140 108 60 70 0 91Z', 'fine', 'waves', '#b6c4ed'],
            ['M0 0H200V78L160 96 115 85 65 100 0 81Z', 'facets', 'mosaic', '#c6b7e7'],
            ['M0 0H200V92L145 82 100 100 55 82 0 92Z', 'double', 'diamond', '#edbb6e'],
            ['M0 0H200V78Q150 103 100 90Q50 103 0 78Z', 'leaves', 'petal', '#e59d90'],
            ['M0 0H200V85L170 97 130 85 90 98 45 85 0 97Z', 'fine', 'trellis', '#c3ade5'],
            ['M0 0H200V78C155 65 145 105 100 91S45 73 0 91Z', 'waves', 'waves', '#81cde3'],
            ['M0 0H200V90L145 90 120 98 80 90H0Z', 'facets', 'mosaic', '#a4dce8'],
            ['M0 0H200V79L150 95 100 100 50 95 0 79Z', 'corners', 'scroll', '#d49aab'],
            ['M0 0H200V83Q160 77 140 94Q100 106 60 94Q40 77 0 83Z', 'leaves', 'scroll', '#e3c996'],
            ['M0 0H200V83L125 83 100 100 75 83H0Z', 'rays', 'stars', '#e2a679'],
            ['M0 0H200V77L160 91 100 97 40 91 0 77Z', 'rosette', 'petal', '#c7d1df'],
            ['M0 0H200V70Q165 100 100 100Q35 100 0 70Z', 'double', 'scroll', '#d6b67b'],
            ['M0 0H200V88L150 88 100 100 50 88H0Z', 'facets', 'diamond', '#e9a0bc'],
        ];
        return $designs[$template - 30];
    }
}
