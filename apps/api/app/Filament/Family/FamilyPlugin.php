<?php

namespace App\Filament\Family;

use Filament\Contracts\Plugin;
use Filament\Panel;

/** The family area's own screens in this product: the home and its card of the lessons to come. */
final class FamilyPlugin implements Plugin
{
    /** @var list<class-string> */
    public const PAGES = [];

    public static function make(): self
    {
        return new self;
    }

    public function getId(): string
    {
        return 'family-lite';
    }

    public function register(Panel $panel): void
    {
        $panel->pages(self::PAGES)->widgets([NextLessonsWidget::class]);
    }

    public function boot(Panel $panel): void {}
}
