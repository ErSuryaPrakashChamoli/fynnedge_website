<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The corner of a cover image an editor-placed button sits in.
 */
enum ImageButtonPosition: string implements HasLabel
{
    case TopLeft = 'top_left';
    case TopRight = 'top_right';
    case BottomLeft = 'bottom_left';
    case BottomRight = 'bottom_right';

    public function getLabel(): string
    {
        return match ($this) {
            self::TopLeft => 'Top left',
            self::TopRight => 'Top right',
            self::BottomLeft => 'Bottom left',
            self::BottomRight => 'Bottom right',
        };
    }
}
