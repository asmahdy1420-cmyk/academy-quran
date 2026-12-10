{{-- A self-serve sandbox (App\Sandbox) says so on every panel page, sign-in included. Nothing for any other academy. --}}
@if (app(\App\Sandbox\Sandboxes::class)->current())
    <div role="status" style="position: sticky; top: 0; z-index: 60; display: flex; flex-wrap: wrap; gap: .25rem .75rem; align-items: center; justify-content: center; padding: .4rem 1rem; background: #fef3c7; color: #78350f; border-bottom: 1px solid #fcd34d; font-size: .85rem; line-height: 1.4; text-align: center;">
        <span>{{ __('sandbox.banner', ['hours' => \App\Sandbox\Sandboxes::hoursLabel()]) }}</span>
        <a href="{{ config('sandbox.landing_url') }}" target="_blank" rel="noopener" style="color: inherit; font-weight: 600; text-decoration: underline;">{{ __('sandbox.banner_new') }}</a>
    </div>
@endif
