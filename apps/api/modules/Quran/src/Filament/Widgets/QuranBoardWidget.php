<?php

namespace Modules\Quran\Filament\Widgets;

use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Modules\Quran\Filament\Pages\QuranHomePage;
use Modules\Quran\Queries\Board\QuranHome;
use Modules\SharedKernel\Time\ViewerTimezone;

/** The Quran's board on the office's home: the same as its own page (QuranHomePage), under a heading of its own. */
final class QuranBoardWidget extends Widget
{
    protected string $view = 'quran::filament.admin.board-widget';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    /** Drawn with the page: no placeholder that jumps, no extra request. */
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return QuranHomePage::canAccess();
    }

    /** @return array<string, mixed> */
    public function home(): array
    {
        return app(QuranHome::class)->read(CarbonImmutable::now(), app(ViewerTimezone::class)->effective());
    }

    /** @return array<string, ?string> */
    public function links(): array
    {
        return (new QuranHomePage)->links();
    }
}
