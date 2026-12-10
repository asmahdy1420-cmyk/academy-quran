<?php

namespace App\Filament\Academy\Pages;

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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Scheduling\Actions\CancelSession;
use Modules\Scheduling\Actions\FinalizeSession;
use Modules\Scheduling\Domain\Models\Session;
use Modules\SharedKernel\Authorization\Ability;

/**
 * Every lesson, today's first: who teaches whom, its kind and how it went.
 * The office cancels one still to come, and closes one held that the
 * attendance sweep left for review (completed, or who was absent).
 */
final class Lessons extends Page implements HasTable
{
    use Choices;
    use InteractsWithTable;

    protected string $view = 'filament.table';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'lessons';

    public const STATUSES = ['scheduled', 'in_progress', 'completed', 'student_absent', 'teacher_absent', 'needs_review', 'cancelled'];

    public static function canAccess(): bool
    {
        return Gate::allows(Ability::ManageSessions->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('academy.lessons.nav');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Session::query()->where('status', 'needs_review')->count();

        return $count > 0 ? (string) $count : null;
    }

    public function getTitle(): string|Htmlable
    {
        return __('academy.lessons.title');
    }

    public function table(Table $table): Table
    {
        $today = CarbonImmutable::now()->startOfDay();
        $students = DB::table('session_participants as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereColumn('p.session_id', 'sessions.id')->where('p.role', 'student')->where('p.is_active', true)
            ->selectRaw("string_agg(u.name, '، ' order by u.name)");

        return $table
            ->query(Session::query()->join('users as t', 't.id', '=', 'sessions.teacher_id')
                ->select('sessions.*', 't.name as teacher_name')->selectSub($students, 'student_names'))
            ->defaultSort(fn ($query) => $query->orderByRaw('case when sessions.starts_at >= ? then 0 else 1 end', [$today])
                ->orderByRaw('case when sessions.starts_at >= ? then extract(epoch from sessions.starts_at) else -extract(epoch from sessions.starts_at) end', [$today]))
            ->columns([
                TextColumn::make('starts_at')->label(__('academy.lessons.when'))->state(fn (Session $s) => self::when($s->starts_at))->weight('semibold')
                    ->description(fn (Session $s) => trans_choice('academy.lessons.minutes', $s->starts_at->diffInMinutes($s->ends_at), ['count' => (int) $s->starts_at->diffInMinutes($s->ends_at)])),
                TextColumn::make('teacher_name')->label(__('academy.fields.teacher'))->searchable(query: fn ($q, string $search) => $q->where('t.name', 'ilike', "%{$search}%")),
                TextColumn::make('student_names')->label(__('academy.lessons.students'))->wrap()->placeholder('—'),
                TextColumn::make('type')->label(__('academy.lessons.type'))->badge()->color('gray')->formatStateUsing(fn ($state) => __('academy.lessons.types.'.(is_string($state) ? $state : $state->value))),
                TextColumn::make('status')->label(__('academy.lessons.status'))->badge()
                    ->formatStateUsing(fn ($state) => __('academy.lessons.statuses.'.(is_string($state) ? $state : $state->value)))
                    ->color(fn ($state) => match (is_string($state) ? $state : $state->value) {
                        'completed' => 'success', 'in_progress' => 'info', 'needs_review' => 'warning', 'student_absent', 'teacher_absent' => 'danger', 'cancelled' => 'gray', default => 'primary',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('academy.lessons.status'))->options(collect(self::STATUSES)->mapWithKeys(fn ($s) => [$s => __('academy.lessons.statuses.'.$s)])->all())
                    ->query(fn ($query, array $data) => $query->when($data['value'] ?? null, fn ($q, $v) => $q->where('sessions.status', $v))),
                SelectFilter::make('teacher')->label(__('academy.fields.teacher'))->options(self::peopleWith('teacher'))
                    ->query(fn ($query, array $data) => $query->when($data['value'] ?? null, fn ($q, $v) => $q->where('sessions.teacher_id', $v))),
            ])
            ->recordActions([
                Action::make('close')->label(__('academy.lessons.close'))->button()->size('sm')->color('warning')
                    ->visible(fn (Session $s) => $s->ends_at->isPast() && in_array($this->state($s), ['scheduled', 'in_progress', 'needs_review'], true))
                    ->schema([Select::make('outcome')->label(__('academy.lessons.outcome'))->required()
                        ->options(collect(FinalizeSession::OUTCOMES)->mapWithKeys(fn ($o) => [$o => __('academy.lessons.statuses.'.$o)])->all())])
                    ->action(function (Session $s, array $data): void {
                        app(FinalizeSession::class)->handle($s->id, $data['outcome'], (string) auth()->id());
                        Notification::make()->success()->title(__('academy.lessons.closed'))->send();
                    }),
                Action::make('cancel')->label(__('academy.lessons.cancel'))->link()->color('danger')
                    ->visible(fn (Session $s) => $s->starts_at->isFuture() && $this->state($s) === 'scheduled')
                    ->requiresConfirmation()
                    ->schema([TextInput::make('reason')->label(__('academy.lessons.reason'))->maxLength(300)])
                    ->action(function (Session $s, array $data): void {
                        app(CancelSession::class)->handle($s->id, $data['reason'] ?? null, (string) auth()->id());
                        Notification::make()->success()->title(__('academy.lessons.cancelled'))->send();
                    }),
            ])
            ->emptyStateHeading(__('academy.lessons.empty'))
            ->paginated([25, 50, 100]);
    }

    private function state(Session $s): string
    {
        return is_string($s->status) ? $s->status : $s->status->value;
    }
}
