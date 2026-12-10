<?php

namespace App\Filament\Academy;

use Filament\Contracts\Plugin;
use Filament\Panel;

/** The academy's own screens in this product: people, courses, groups and lessons. */
final class AcademyPlugin implements Plugin
{
    /** @var list<class-string> */
    public const PAGES = [Pages\Overview::class, Pages\Students::class, Pages\Teachers::class, Pages\Lessons::class, Pages\Groups::class];

    public static function make(): self
    {
        return new self;
    }

    public function getId(): string
    {
        return 'academy-lite';
    }

    public function register(Panel $panel): void
    {
        $panel->pages(self::PAGES)->widgets([Widgets\AcademyStats::class]);
    }

    public function boot(Panel $panel): void {}
}
