@php $d = $this->data(); $w = 'academy.teacher_home.'; @endphp
<x-filament-widgets::widget>
    @include('quran::filament.parts.styles')
    <style>
        .rt-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        @media (min-width: 1024px) { .rt-tiles { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    </style>
    <div class="qs">
        <div class="qs-stats rt-tiles lms-stagger">
            @foreach ($d['tiles'] as $s)
                <a href="{{ $s['url'] }}" wire:navigate class="qs-stat lms-lift" data-tone="{{ $s['tone'] }}">
                    <span class="qs-stat-ico"><x-filament::icon :icon="$s['icon']" /></span>
                    <div>
                        <strong data-count="{{ $s['n'] }}">{{ $s['n'] }}</strong>
                        <small>{{ __($w.'tiles.'.$s['k']) }}</small>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="qs-cols lms-stagger">
            <section class="qs-panel" aria-labelledby="th-lessons">
                <div class="qs-between">
                    <h2 class="qs-h2" id="th-lessons">{{ __($w.'lessons') }}</h2>
                    <x-filament::link :href="\App\Filament\Teacher\Pages\MyLessons::getUrl()" wire:navigate>{{ __($w.'all_lessons') }}</x-filament::link>
                </div>
                <div class="qs-list">
                    @foreach ($d['lessons'] as $l)
                        <div wire:key="th-l-{{ $l['id'] }}">
                            <div style="min-width: 0">
                                <div class="qs-name">{{ $l['day'] }} · {{ $l['time'] }}</div>
                                <div class="qs-muted qs-small">{{ $l['students'] }} · {{ $l['status'] }}</div>
                            </div>
                            @unless ($l['done'])
                                <x-filament::button tag="a" :href="$l['url']" target="_blank" size="sm" icon="heroicon-m-video-camera">{{ __('academy.my_lessons.open') }}</x-filament::button>
                            @else
                                <span class="qs-pill" data-tone="success">{{ $l['status'] }}</span>
                            @endunless
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="qs-panel" aria-labelledby="th-students">
                <div class="qs-between">
                    <h2 class="qs-h2" id="th-students">{{ __($w.'students') }}</h2>
                    <x-filament::link :href="\Modules\Learning\Filament\Teacher\MyStudents::getUrl()" wire:navigate>{{ __($w.'all_students') }}</x-filament::link>
                </div>
                <div class="qs-list">
                    @foreach ($d['students'] as $st)
                        <a href="{{ $st['url'] }}" wire:navigate wire:key="th-s-{{ $st['id'] }}" style="text-decoration: none; color: inherit">
                            <div style="min-width: 0; flex: 1">
                                <div class="qs-between"><span class="qs-name">{{ $st['student'] }}</span><span class="qs-muted qs-small">{{ $st['percent'] ?? 0 }}%</span></div>
                                <div class="qs-progress" style="block-size: .45rem; margin: .3rem 0"><i class="lms-bar-fill" style="inline-size: {{ $st['percent'] ?? 0 }}%; background: var(--primary-500)"></i></div>
                                <div class="qs-muted qs-small">{{ $st['here'] ? __('learning::teacher.students.here', ['lesson' => $st['here']]) : '' }}@if ($st['to_mark'] > 0) · {{ trans_choice($w.'to_mark', $st['to_mark'], ['n' => $st['to_mark']]) }}@endif</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-filament-widgets::widget>
