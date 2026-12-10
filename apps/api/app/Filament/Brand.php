<?php

namespace App\Filament;

use Filament\Support\Colors\Color;

/**
 * Rattil's look in every panel (the landing page's tokens): deep teal, emerald
 * for success, a warm gold accent, and greys with a little of the teal in them
 * (ink #12262C at the dark end), so light pages read warm and dark ones deep
 * rather than muddy; Cairo first for Arabic.
 */
final class Brand
{
    public const FONT = 'Cairo';

    /** @return array<string, array<int, string>|string> */
    public static function colors(): array
    {
        return [
            'primary' => Color::hex('#176E73'),
            'success' => Color::hex('#158566'),
            'warning' => Color::hex('#C8902B'),
            'info' => Color::hex('#2F7FA0'),
            'danger' => Color::Rose,
            'gray' => [
                50 => 'oklch(0.984 0.004 95)',
                100 => 'oklch(0.962 0.006 190)',
                200 => 'oklch(0.917 0.010 200)',
                300 => 'oklch(0.858 0.014 205)',
                400 => 'oklch(0.712 0.020 208)',
                500 => 'oklch(0.566 0.024 210)',
                600 => 'oklch(0.458 0.025 212)',
                700 => 'oklch(0.378 0.025 214)',
                800 => 'oklch(0.300 0.024 216)',
                900 => 'oklch(0.238 0.022 218)',
                950 => 'oklch(0.180 0.018 220)',
            ],
        ];
    }
}
