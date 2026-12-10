<x-filament-widgets::widget>
    <h2 class="fi-header-heading" style="font-size: 1.25rem; margin: .5rem 0 .25rem">{{ __('quran::screens.home.title') }}</h2>
    <p class="fi-header-subheading" style="margin: 0 0 1rem; color: var(--gray-500)">{{ __('quran::screens.home.subtitle') }}</p>
    @include('quran::filament.admin.board', ['d' => $this->home(), 'links' => $this->links()])
</x-filament-widgets::widget>
