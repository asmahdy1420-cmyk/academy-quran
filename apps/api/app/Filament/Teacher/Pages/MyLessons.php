<?php

namespace App\Filament\Teacher\Pages;

use App\Filament\Academy\Concerns\Choices;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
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
use Modules\Classroom\Actions\SaveMeetingLink;
use Modules\Classroom\Models\MeetingLink;
use Modules\Scheduling\Domain\Models\Session;

/**
 * The teacher's lessons, from yesterday to a week ahead: each opens its
 * class page (the plan, the shared mushaf, and the teacher's own meeting
 * link, set here once).
 */
final class MyLessons extends Page implements HasTable
{
    use Choices;
    use InteractsWithTable;

    protected string $view = 'filament.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'lessons';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole(\Modules\Identity\Enums\Role::Teacher);
    }

    public static function getNavigationLabel(): string
    {
        return __('academy.my_lessons.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academy.my_lessons.title');
    }

    public function getSubheading(): ?string
    {
        return $this->link() === null ? __('academy.my_lessons.no_link') : null;
    }

    private function link(): ?string
    {
        return MeetingLink::query()->where('teacher_id', auth()->id())->value('url');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('link')->label(__('academy.my_lessons.link'))->icon(Heroicon::OutlinedLink)
                ->fillForm(fn () => ['url' => $this->link()])
                ->schema([TextInput::make('url')->label(__('academy.my_lessons.link_url'))->url()->helperText(__('academy.my_lessons.link_help'))])
                ->action(function (array $data): void {
                    app(SaveMeetingLink::class)->handle((string) auth()->id(), $data['url'] ?? null);
                    Notification::make()->success()->title(__('academy.my_lessons.link_saved'))->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        $now = CarbonImmutable::now();
        $students = DB::table('session_participants as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereColumn('p.session_id', 'sessions.id')->where('p.role', 'student')->where('p.is_active', true)
            ->selectRaw("string_agg(u.name, '، ' order by u.name)");

        return $table
            ->query(Session::query()->where('teacher_id', auth()->id())->where('status', '!=', 'cancelled')
                ->whereBetween('starts_at', [$now->subDay()->startOfDay(), $now->addWeek()])
                ->select('sessions.*')->selectSub($students, 'student_names'))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')->label(__('academy.lessons.when'))->state(fn (Session $s) => self::when($s->starts_at))->weight('semibold'),
                TextColumn::make('student_names')->label(__('academy.lessons.students'))->wrap()->placeholder('—'),
                TextColumn::make('status')->label(__('academy.lessons.status'))->badge()
                    ->formatStateUsing(fn ($state) => __('academy.lessons.statuses.'.(is_string($state) ? $state : $state->value))),
            ])
            ->recordActions([
                Action::make('open')->label(__('academy.my_lessons.open'))->button()->size('sm')
                    ->url(fn (Session $s) => route('classroom.page', ['session' => $s->id]), shouldOpenInNewTab: true),
            ])
            ->emptyStateHeading(__('academy.my_lessons.empty'));
    }
}
