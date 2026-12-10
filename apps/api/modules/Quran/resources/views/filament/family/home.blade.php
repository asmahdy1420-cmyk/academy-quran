@php
    $d = $this->data();
    $f = 'quran::screens.family.'.($d['kids'] ? 'kids.' : '');
    $h = 'quran::hifz.'.($d['kids'] ? 'kids.' : '');
    $url = \Modules\Quran\Filament\Family\FamilyHifz::getUrl();
@endphp
<x-filament-widgets::widget>
    @include('learning::filament.family.styles')
    <div class="lf-stack">
        @foreach ($d['plans'] as $plan)
            <a class="lf-card lf-journey lms-lift" href="{{ $url }}" style="text-decoration: none; color: inherit">
                <div class="lf-head">
                    <div>
                        <h3>{{ $d['kids'] ? __('quran::screens.family.journey') : $plan['program']['name'] }}</h3>
                        <small>{{ $plan['finished'] ? __($f.'finished') : __($f.'where', ['where' => $plan['position']['title'] ?? '']) }}</small>
                    </div>
                    @unless ($d['kids'])<span class="lf-pct">{{ (int) round(100 * $plan['progress']) }}%</span>@endunless
                </div>
                <span class="lf-bar"><i class="lms-bar-fill" style="width: {{ (int) round(100 * $plan['progress']) }}%"></i></span>
                @if ($plan['portion'] && ! $plan['finished'])
                    <div class="lf-facts">
                        @foreach (['new', 'near', 'far'] as $part)
                            @if ($plan['portion'][$part])
                                <div class="lf-fact"><small>{{ __($f.'parts.'.$part) }}</small><strong>{{ collect($plan['portion'][$part]['ranges'])->pluck('title')->implode('، ') }}</strong></div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </a>
        @endforeach
        @if ($d['wird'])
            <a class="lf-card lms-lift" href="{{ $url }}" style="text-decoration: none; color: inherit">
                <div class="lf-head">
                    <h3>{{ __($h.'wird') }}</h3>
                    <span class="lf-pill" @if ($d['wird']['done_today'] >= $d['wird']['daily']) data-tone="good" @endif>{{ __('quran::hifz.wird_done', ['done' => $d['wird']['done_today'], 'daily' => $d['wird']['daily']]) }}</span>
                </div>
                @if ($d['wird']['pages'] !== [])
                    <small class="lf-muted">{{ collect($d['wird']['pages'])->pluck('title')->implode('، ') }}</small>
                @else
                    <small class="lf-muted">{{ __($h.'wird_empty') }}</small>
                @endif
            </a>
        @endif
    </div>
</x-filament-widgets::widget>
