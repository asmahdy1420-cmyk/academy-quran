<?php

namespace App\Filament\Teacher;

use Filament\Contracts\Plugin;
use Filament\Panel;

/** The teacher's own screens in this product: today's lessons and their meeting link. */
final class TeacherPlugin implements Plugin
{
    /** @var list<class-string> */
    public const PAGES = [Pages\TeacherHome::class, Pages\MyLessons::class];

    public static function make(): self
    {
        return new self;
    }

    public function getId(): string
    {
        return 'teacher-lite';
    }

    public function register(Panel $panel): void
    {
        $panel->pages(self::PAGES)->widgets([Widgets\TeacherToday::class]);
    }

    public function boot(Panel $panel): void {}
}
