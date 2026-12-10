<?php

namespace App\Filament\Academy\Pages;

use App\Actions\AddPerson;
use App\Filament\Academy\Concerns\Choices;
use BackedEnum;
use Carbon\CarbonImmutable;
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
use Modules\Identity\Models\User;
use Modules\SharedKernel\Authorization\Ability;

/** The academy's teachers: their students and this week's lessons; a new teacher. */
final class Teachers extends Page implements HasTable
{
    use Choices;
    use InteractsWithTable;

    protected string $view = 'filament.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 11;

    protected static ?string $slug = 'teachers';

    public static function canAccess(): bool
    {
        return Gate::allows(Ability::ManageTeachers->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('academy.teachers.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academy.teachers.title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label(__('academy.teachers.add'))->icon(Heroicon::OutlinedPlus)
                ->schema([
                    TextInput::make('name')->label(__('academy.fields.name'))->required(),
                    TextInput::make('email')->label(__('academy.fields.email'))->email()->required(),
                    TextInput::make('password')->label(__('academy.fields.password'))->password()->revealable()->required()->minLength(8),
                    Select::make('timezone')->label(__('academy.fields.timezone'))->options(self::zones())->searchable(),
                ])
                ->action(function (array $data): void {
                    app(AddPerson::class)->handle($data + ['role' => 'teacher']);
                    Notification::make()->success()->title(__('academy.teachers.added'))->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        $week = [CarbonImmutable::now()->startOfWeek(), CarbonImmutable::now()->endOfWeek()];

        return $table
            ->query(User::query()->whereIn('users.id', DB::table('user_roles')->where('role', 'teacher')->select('user_id'))
                ->select('users.*')
                ->selectSub(DB::table('enrollments')->whereColumn('teacher_id', 'users.id')->where('status', 'active')->selectRaw('count(distinct student_id)'), 'students')
                ->selectSub(DB::table('sessions')->whereColumn('teacher_id', 'users.id')->whereBetween('starts_at', $week)->where('status', '!=', 'cancelled')->selectRaw('count(*)'), 'this_week'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('academy.fields.name'))->weight('semibold')->description(fn (User $u) => $u->email)->searchable(['name', 'email'])->sortable(),
                TextColumn::make('students')->label(__('academy.teachers.students'))->badge()->color('gray'),
                TextColumn::make('this_week')->label(__('academy.teachers.this_week'))->badge()->color('info'),
                TextColumn::make('timezone')->label(__('academy.fields.timezone'))->placeholder('—'),
            ])
            ->emptyStateHeading(__('academy.teachers.empty'))
            ->paginated([25, 50]);
    }
}
