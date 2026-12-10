<?php

namespace App\Filament\Teacher\Pages;

use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/** The teacher's home, where the logo leads: today's lessons, what waits to be written and marked, and how the students are doing. */
final class TeacherHome extends Dashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 0;

    public static function getNavigationLabel(): string
    {
        return __('academy.teacher_home.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academy.teacher_home.title');
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
