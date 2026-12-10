<?php

namespace App\Filament\Family;

use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The family area's home, where the logo leads (not in the menu): the cards
 * each module adds (the next lessons, the Quran plan and today's review,
 * homework and the last report), with no heading of its own.
 */
final class FamilyHome extends Dashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationLabel(): string
    {
        return __('family.home.classic');
    }

    public function getTitle(): string|Htmlable
    {
        return __('family.home_title.classic', ['name' => (string) auth()->user()?->name]);
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
