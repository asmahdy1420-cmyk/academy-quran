@php $l = 'family.next.'; $lessons = $this->lessons(); @endphp
<x-filament-widgets::widget>
    @include('learning::filament.family.styles')
    <section class="lf-card">
        <div class="lf-head"><h3>{{ __($l.'title') }}</h3></div>
        @forelse ($lessons as $lesson)
            <div class="lf-head" style="border-top: 1px dashed var(--gray-200); padding-top: .6rem" wire:key="next-{{ $lesson['id'] }}">
                <div>
                    <strong>{{ $lesson['day'] }} · {{ $lesson['time'] }}</strong>
                    <small class="lf-muted" style="display: block">{{ $lesson['subject'] }} · {{ __($l.'with', ['teacher' => $lesson['teacher']]) }}</small>
                </div>
                @if ($lesson['live'])
                    <span class="lf-pill" data-tone="good">{{ __($l.'live') }}</span>
                @elseif ($lesson['today'])
                    <span class="lf-pill" data-tone="warn">{{ __($l.'today') }}</span>
                @endif
            </div>
        @empty
            <div class="lf-empty">{{ __($l.'none') }}</div>
        @endforelse
    </section>
</x-filament-widgets::widget>
