{{-- A self-serve sandbox (App\Sandbox) says so on every panel page, sign-in included, with a role switcher for whoever
     is signed in to it or entered it from the landing page. Nothing for any other academy. --}}
@if (app(\App\Sandbox\Sandboxes::class)->current())
    @php
        $signIn = app(\App\Sandbox\SandboxSignIn::class);
        $switches = $signIn->canSwitch(request()) ? $signIn->switches() : [];
        $mine = strstr((string) auth('web')->user()?->email, '@', true);
        $current = array_search($mine, \Database\Seeders\DemoAcademySeeder::ROLES, true);
    @endphp
    <div role="status" style="position: sticky; top: 0; z-index: 60; display: flex; flex-wrap: wrap; gap: .25rem .75rem; align-items: center; justify-content: center; padding: .4rem 1rem; background: #fef3c7; color: #78350f; border-bottom: 1px solid #fcd34d; font-size: .85rem; line-height: 1.4; text-align: center;">
        <span>{{ __('sandbox.banner', ['hours' => \App\Sandbox\Sandboxes::hoursLabel()]) }}</span>
        @if ($switches !== [])
            <span style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: .3rem;">
                <strong>{{ __('sandbox.switch') }}</strong>
                @foreach ($switches as $role => $action)
                    <form method="post" action="{{ $action }}" style="display: inline; margin: 0;">
                        @csrf
                        <button type="submit" @disabled($role === $current) style="font: inherit; font-weight: 600; cursor: pointer; border: 1px solid #f59e0b; border-radius: 999px; padding: .05rem .6rem; background: {{ $role === $current ? '#78350f' : '#fffbeb' }}; color: {{ $role === $current ? '#fffbeb' : '#78350f' }};">{{ __('sandbox.roles.'.$role) }}</button>
                    </form>
                @endforeach
            </span>
        @endif
        <a href="{{ config('sandbox.landing_url') }}" target="_blank" rel="noopener" style="color: inherit; font-weight: 600; text-decoration: underline;">{{ __('sandbox.banner_new') }}</a>
    </div>
@endif
