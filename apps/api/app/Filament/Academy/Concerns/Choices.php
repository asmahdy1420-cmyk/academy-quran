<?php

namespace App\Filament\Academy\Concerns;

use Carbon\CarbonImmutable;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Illuminate\Support\Facades\DB;
use Modules\SharedKernel\Time\Clock;
use Modules\SharedKernel\Time\ViewerTimezone;

/** The lists the office's forms choose from: teachers, students, weekdays, zones; and a lesson's time as the viewer reads it. */
trait Choices
{
    /** @return array<string, string> */
    protected static function peopleWith(string $role): array
    {
        return DB::table('users as u')->join('user_roles as r', fn ($j) => $j->on('r.academy_id', '=', 'u.academy_id')->on('r.user_id', '=', 'u.id'))
            ->where('r.role', $role)->orderBy('u.name')->pluck('u.name', 'u.id')->map(fn ($n) => (string) $n)->all();
    }

    /** @return array<int, string> */
    protected static function weekdays(): array
    {
        return collect(range(1, 7))->mapWithKeys(fn (int $d) => [$d => CarbonImmutable::now()->startOfWeek()->addDays($d - 1)->locale(app()->getLocale())->dayName])->all();
    }

    /** @return array<string, string> */
    protected static function zones(): array
    {
        $zones = ['Asia/Riyadh', 'Africa/Cairo', 'Asia/Dubai', 'Asia/Kuwait', 'Asia/Qatar', 'Europe/Istanbul', 'Europe/London', 'Europe/Berlin', 'America/New_York', 'America/Toronto', 'Asia/Kuala_Lumpur', 'Australia/Sydney'];

        return array_combine($zones, $zones);
    }

    /** @return list<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field> */
    protected static function weeklyFields(): array
    {
        return [
            CheckboxList::make('days')->label(__('academy.fields.days'))->options(self::weekdays())->columns(4)->required(),
            TimePicker::make('time')->label(__('academy.fields.time'))->seconds(false)->required()->default('17:00'),
            Select::make('minutes')->label(__('academy.fields.minutes'))->options([30 => '30', 45 => '45', 60 => '60'])->default(30)->required(),
            TextInput::make('weeks')->label(__('academy.fields.weeks'))->numeric()->minValue(1)->maxValue(26)->default(8)->required(),
        ];
    }

    /** @return list<array{weekday: int, start: string}> */
    protected static function times(array $data): array
    {
        $start = substr((string) $data['time'], 0, 5);

        return array_values(array_map(fn ($d) => ['weekday' => (int) $d, 'start' => $start], (array) $data['days']));
    }

    protected static function when(?CarbonImmutable $at): ?string
    {
        return $at?->setTimezone(app(ViewerTimezone::class)->effective())->locale(app()->getLocale())->translatedFormat(Clock::pattern('D j M · H:i'));
    }
}
