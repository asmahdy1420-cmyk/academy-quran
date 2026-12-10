<?php

namespace App\Filament\Academy\Pages;

use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/** The office's home, where the logo leads: the academy at a glance (App\Filament\Academy\Widgets), then the Quran's board. */
final class Overview extends Dashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('academy.overview.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academy.overview.title');
    }

    public function getSubheading(): ?string
    {
        return __('academy.overview.subtitle');
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
