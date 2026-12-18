<?php

namespace App\Filament;

class IdentidadeVisual
{
    public const VERDE = '#33F573';

    public const CIANO = '#0FC2FF';

    public const MAGENTA = '#F71A63';

    /**
     * @return array<string, string|array<int, string>>
     */
    public static function cores(): array
    {
        return [
            'primary' => self::VERDE,
            'success' => self::VERDE,
            'info' => self::CIANO,
            'danger' => self::MAGENTA,
            'gray' => [
                50 => 'oklch(0.976 0 0)',
                100 => 'oklch(0.949 0 0)',
                200 => 'oklch(0.907 0 0)',
                300 => 'oklch(0.833 0 0)',
                400 => 'oklch(0.715 0 0)',
                500 => 'oklch(0.556 0 0)',
                600 => 'oklch(0.439 0 0)',
                700 => 'oklch(0.348 0 0)',
                800 => 'oklch(0.218 0 0)',
                900 => 'oklch(0.159 0 0)',
                950 => 'oklch(0 0 0)',
            ],
        ];
    }
}
