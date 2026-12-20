<?php

namespace App\Filament\Widgets;
use App\Support\Peran;

use Filament\Widgets\Widget;

class SelamatDatangAnggota extends Widget
{
    protected string $view = 'filament.widgets.selamat-datang-anggota';
    protected static ?int $sort = -10;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Peran::adalah('anggota');
    }
}
