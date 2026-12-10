@php $d = $this->data(); $w = 'academy.overview.'; @endphp
<x-filament-widgets::widget>
    @include('quran::filament.parts.styles')
    <style>
        .rt-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        @media (min-width: 1024px) { .rt-tiles { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    </style>
    <div class="qs">
        <div class="qs-stats rt-tiles lms-stagger">
            @foreach ($d['tiles'] as $s)
                @php $tag = $s['url'] ? 'a' : 'div'; @endphp
                <{{ $tag }} @if ($s['url']) href="{{ $s['url'] }}" wire:navigate @endif class="qs-stat {{ $s['url'] ? 'lms-lift' : '' }}" data-tone="{{ $s['tone'] }}">
                    <span class="qs-stat-ico"><x-filament::icon :icon="$s['icon']" /></span>
                    <div>
                        <strong><span data-count="{{ $s['n'] }}">{{ $s['n'] }}</span>{{ $s['suffix'] ?? '' }}</strong>
                        <small>{{ __($w.'tiles.'.$s['k']) }}</small>
                    </div>
                </{{ $tag }}>
            @endforeach
        </div>

        <div class="qs-cols lms-stagger">
            <section class="qs-panel" aria-labelledby="ao-lessons">
                <div class="qs-between">
                    <h2 class="qs-h2" id="ao-lessons">{{ __($w.'lessons') }}</h2>
                    <x-filament::link :href="\App\Filament\Academy\Pages\Lessons::getUrl()" wire:navigate>{{ __($w.'all') }}</x-filament::link>
                </div>
                <div class="qs-list">
                    @foreach ($d['lessons'] as $l)
                        <div wire:key="ao-l-{{ $l['id'] }}">
                            <div style="min-width: 0">
                                <div class="qs-name">{{ $l['day'] }} · {{ $l['time'] }}</div>
                                <div class="qs-muted qs-small">{{ $l['teacher'] }} · {{ $l['students'] }}</div>
                            </div>
                            <span class="qs-pill" data-tone="{{ $l['done'] ? 'success' : 'info' }}">{{ $l['status'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="qs-panel" aria-labelledby="ao-reports">
                <h2 class="qs-h2" id="ao-reports">{{ __($w.'reports') }}</h2>
                <div class="qs-list">
                    @foreach ($d['reports'] as $r)
                        <div wire:key="ao-r-{{ $r['id'] }}">
                            <div style="min-width: 0">
                                <div class="qs-name">{{ $r['student'] }}</div>
                                <div class="qs-muted qs-small" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap">{{ $r['teacher'] }} · {{ $r['day'] }}@if ($r['note']) · {{ $r['note'] }}@endif</div>
                            </div>
                            @if ($r['overall'])<span class="qs-pill" data-tone="warning" aria-label="{{ $r['overall'] }}/5">{{ str_repeat('★', $r['overall']) }}</span>@endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-filament-widgets::widget>
