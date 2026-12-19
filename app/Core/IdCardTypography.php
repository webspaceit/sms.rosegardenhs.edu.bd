<?php
declare(strict_types=1);

namespace App\Core;

final class IdCardTypography
{
    public static function style(array $settings, float $automaticSize, string $prefix = 'id_card_school'): string
    {
        $families = [
            'dm-sans' => "'DM Sans', sans-serif", 'system' => 'system-ui, sans-serif',
            'arial' => 'Arial, sans-serif', 'georgia' => 'Georgia, serif',
            'verdana' => 'Verdana, sans-serif', 'monospace' => 'ui-monospace, monospace',
        ];
        $defaultWeight = match ($prefix) {
            'id_card_back_terms' => '400',
            'id_card_back_heading', 'id_card_back_signature' => '700',
            'id_card_back_footer', 'id_card_back_footer_address' => '600',
            default => '800',
        };
        $defaultTransform = in_array($prefix, ['id_card_school', 'id_card_back_school', 'id_card_back_heading'], true) ? 'uppercase' : 'none';
        $defaultLineHeight = match ($prefix) {
            'id_card_back_terms' => 1.17,
            'id_card_back_signature' => 1.12,
            'id_card_back_footer', 'id_card_back_footer_address' => 1.15,
            'id_card_back_heading' => 1.1,
            default => 1.14,
        };
        $defaultFontSize = match ($prefix) {
            'id_card_back_terms' => 11,
            'id_card_back_heading' => 13,
            'id_card_back_signature' => 9,
            'id_card_back_footer', 'id_card_back_footer_address' => 9,
            default => 14,
        };
        $choice = static function (string $key, array $allowed, string $default) use ($settings, $prefix): string {
            $value = (string) ($settings[$prefix . '_' . $key] ?? $default);
            return in_array($value, $allowed, true) ? $value : $default;
        };
        $number = static function (string $key, float $min, float $max, float $default) use ($settings, $prefix): float {
            $raw = preg_replace('/px$/', '', (string) ($settings[$prefix . '_' . $key] ?? ''));
            return is_numeric($raw) ? min($max, max($min, (float) $raw)) : $default;
        };
        $family = $choice('font_family', array_keys($families), 'dm-sans');
        $weight = $choice('font_weight', ['300','400','500','600','700','800','900'], $defaultWeight);
        $transform = $choice('text_transform', ['none','uppercase','lowercase','capitalize'], $defaultTransform);
        $style = $choice('font_style', ['normal','italic','oblique'], 'normal');
        $decoration = $choice('text_decoration', ['none','underline','overline','line-through'], 'none');
        // The editor's pixel sizes refer to a 280px-wide preview card.
        $size = $number('font_size', 8, 32, $automaticSize * 2.8 ?: $defaultFontSize) / 2.8;
        $letter = $number('letter_spacing', -2, 12, 0) / 2.8;
        $word = $number('word_spacing', -2, 20, 0) / 2.8;
        $line = $number('line_height', .8, 2.5, $defaultLineHeight);
        return "font-family:{$families[$family]};font-size:{$size}cqw;font-weight:{$weight};"
            . "text-transform:{$transform};font-style:{$style};text-decoration:{$decoration};"
            . "line-height:{$line};letter-spacing:{$letter}cqw;word-spacing:{$word}cqw";
    }
}
