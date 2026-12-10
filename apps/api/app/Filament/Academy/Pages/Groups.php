<?php

namespace App\Filament\Academy\Pages;

use App\Filament\Academy\Concerns\Choices;
use App\Support\QuranSubject;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Scheduling\Actions\Groups\CreateGroup;
use Modules\Scheduling\Actions\Groups\JoinGroup;
use Modules\Scheduling\Contracts\DTOs\NewGroup;
use Modules\Scheduling\Domain\Models\LessonGroup;
use Modules\SharedKernel\Authorization\Ability;

/** The academy's halaqat: a teacher, their weekly times, the seats taken; a new halaqa, and a student added to one. */
final class Groups extends Page implements HasTable
{
    use Choices;
    use InteractsWithTable;

    protected string $view = 'filament.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 13;

    protected static ?string $slug = 'halaqat';

    public static function canAccess(): bool
    {
        return Gate::allows(Ability::ManageSessions->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('academy.groups.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academy.groups.title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label(__('academy.groups.add'))->icon(Heroicon::OutlinedPlus)
                ->schema([
                    TextInput::make('name')->label(__('academy.fields.group_name'))->maxLength(120),
                    Select::make('teacher')->label(__('academy.fields.teacher'))->options(self::peopleWith('teacher'))->required()->searchable(),
                    TextInput::make('capacity')->label(__('academy.fields.capacity'))->numeric()->minValue(2)->maxValue(40)->default(8)->required(),
                    ...self::weeklyFields(),
                ])
                ->action(function (array $data): void {
                    app(CreateGroup::class)->handle(new NewGroup(
                        teacherId: $data['teacher'], subjectId: QuranSubject::id(), sessionMinutes: (int) $data['minutes'], times: self::times($data),
                        capacity: (int) $data['capacity'], name: $data['name'] ?: null, weeks: (int) $data['weeks'],
                    ), (string) auth()->id());
                    Notification::make()->success()->title(__('academy.groups.added'))->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        $days = self::weekdays();

        return $table
            ->query(LessonGroup::query()->join('users as t', 't.id', '=', 'lesson_groups.teacher_id')
                ->select('lesson_groups.*', 't.name as teacher_name')
                ->selectSub(DB::table('group_members')->whereColumn('group_id', 'lesson_groups.id')->whereNull('left_on')->selectRaw('count(*)'), 'seated'))
            ->defaultSort('lesson_groups.created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('academy.fields.group_name'))->weight('semibold')->placeholder('—')->description(fn (LessonGroup $g) => $g->teacher_name),
                TextColumn::make('times')->label(__('academy.groups.times'))
                    ->state(fn (LessonGroup $g) => collect($g->times)->map(fn ($t) => ($days[$t['weekday']] ?? '').' '.$t['start'])->implode('، ')),
                TextColumn::make('seated')->label(__('academy.groups.seats'))->state(fn (LessonGroup $g) => $g->seated.' / '.$g->capacity)->badge()->color('gray'),
            ])
            ->recordActions([
                Action::make('join')->label(__('academy.groups.join'))->button()->size('sm')
                    ->schema([Select::make('student')->label(__('academy.fields.student'))->options(self::peopleWith('student'))->required()->searchable()])
                    ->action(function (LessonGroup $g, array $data): void {
                        $joined = app(JoinGroup::class)->handle($g->id, $data['student'], (string) auth()->id());
                        Notification::make()->success()->title(__('academy.groups.joined', ['count' => $joined->lessons]))->send();
                    }),
            ])
            ->emptyStateHeading(__('academy.groups.empty'));
    }
}
