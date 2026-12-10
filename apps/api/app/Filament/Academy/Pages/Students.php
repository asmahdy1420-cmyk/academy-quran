<?php

namespace App\Filament\Academy\Pages;

use App\Actions\AddPerson;
use App\Filament\Academy\Concerns\Choices;
use App\Support\QuranSubject;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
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
use Modules\Curriculum\Models\Program;
use Modules\Identity\Models\User;
use Modules\Scheduling\Actions\EnrollStudent;
use Modules\SharedKernel\Authorization\Ability;

/** The academy's students: each one's courses and next lesson; a new student (and their guardian), and a course of weekly lessons with a teacher. */
final class Students extends Page implements HasTable
{
    use Choices;
    use InteractsWithTable;

    protected string $view = 'filament.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'students';

    public static function canAccess(): bool
    {
        return Gate::allows(Ability::ManageStudents->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('academy.students.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academy.students.title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label(__('academy.students.add'))->icon(Heroicon::OutlinedPlus)
                ->schema([
                    TextInput::make('name')->label(__('academy.fields.name'))->required(),
                    TextInput::make('email')->label(__('academy.fields.email'))->email()->required(),
                    TextInput::make('password')->label(__('academy.fields.password'))->password()->revealable()->required()->minLength(8),
                    Select::make('timezone')->label(__('academy.fields.timezone'))->options(self::zones())->searchable(),
                    DatePicker::make('birth_date')->label(__('academy.fields.birth_date')),
                    TextInput::make('guardian_name')->label(__('academy.fields.guardian_name')),
                    TextInput::make('guardian_email')->label(__('academy.fields.guardian_email'))->email(),
                ])
                ->action(function (array $data): void {
                    app(AddPerson::class)->handle($data + ['role' => 'student']);
                    Notification::make()->success()->title(__('academy.students.added'))->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(User::query()->whereIn('users.id', DB::table('user_roles')->where('role', 'student')->select('user_id'))
                ->select('users.*')
                ->selectSub(DB::table('enrollments')->whereColumn('student_id', 'users.id')->where('status', 'active')->selectRaw('count(*)'), 'courses')
                ->selectSub(DB::table('session_participants as p')->join('sessions as s', 's.id', '=', 'p.session_id')
                    ->whereColumn('p.user_id', 'users.id')->where('p.is_active', true)->where('s.status', 'scheduled')->where('s.starts_at', '>', CarbonImmutable::now())
                    ->selectRaw('min(s.starts_at)'), 'next_at'))
            ->defaultSort('name')
            ->searchable()
            ->columns([
                TextColumn::make('name')->label(__('academy.fields.name'))->weight('semibold')->description(fn (User $u) => $u->email)->searchable(['name', 'email'])->sortable(),
                TextColumn::make('courses')->label(__('academy.students.courses'))->badge()->color('gray'),
                TextColumn::make('next_at')->label(__('academy.students.next'))->state(fn (User $u) => self::when($u->next_at ? CarbonImmutable::parse($u->next_at) : null))->placeholder('—'),
                TextColumn::make('timezone')->label(__('academy.fields.timezone'))->placeholder('—')->toggleable(),
            ])
            ->recordActions([
                Action::make('enrol')->label(__('academy.students.enrol'))->button()->size('sm')
                    ->modalHeading(fn (User $u) => __('academy.students.enrol_title', ['name' => $u->name]))
                    ->schema([
                        Select::make('teacher')->label(__('academy.fields.teacher'))->options(self::peopleWith('teacher'))->required()->searchable(),
                        Select::make('program')->label(__('academy.fields.program'))->options(fn () => Program::query()->where('status', 'active')->pluck(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en', 'id')->all()),
                        ...self::weeklyFields(),
                    ])
                    ->action(function (User $u, array $data): void {
                        $booked = app(EnrollStudent::class)->weekly($u->id, QuranSubject::id(), $data['teacher'], self::times($data), (int) $data['weeks'], (int) $data['minutes'],
                            actorId: (string) auth()->id(), programId: $data['program'] ?: null);
                        Notification::make()->success()->title(__('academy.students.enrolled', ['count' => $booked->sessions]))
                            ->body($booked->skippedDates === [] ? null : __('academy.students.skipped', ['count' => count($booked->skippedDates)]))->send();
                    }),
            ])
            ->emptyStateHeading(__('academy.students.empty'))
            ->paginated([25, 50]);
    }
}
