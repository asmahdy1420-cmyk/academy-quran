{{-- A self-serve sandbox (App\Sandbox) says so on every panel page, sign-in included, with a role switcher for whoever
     is signed in to it or entered it from the landing page. Nothing for any other academy. --}}
@if (app(\App\Sandbox\Sandboxes::class)->current())
    @php
        $signIn = app(\App\Sandbox\SandboxSignIn::class);
        $switches = $signIn->canSwitch(request()) ? $signIn->switches() : [];
        $mine = strstr((string) auth('web')->user()?->email, '@', true);
        $current = array_search($mine, \Database\Seeders\DemoAcademySeeder::ROLES, true);
    @endphp
    <style>
        .sb-bar { position: relative; z-index: 60; display: flex; flex-wrap: wrap; gap: .3rem .9rem; align-items: center; justify-content: center; padding: .45rem 1rem; font-size: .85rem; line-height: 1.4; text-align: center; color: white; background: linear-gradient(90deg, var(--primary-800, #11585c), var(--primary-600, #1d8a8f)); box-shadow: inset 0 -1px 0 rgb(255 255 255 / .12); }
        .sb-bar form { display: inline; margin: 0; }
        .sb-roles { display: inline-flex; flex-wrap: wrap; align-items: center; gap: .3rem; }
        .sb-role { font: inherit; font-weight: 600; cursor: pointer; border-radius: 999px; padding: .1rem .7rem; color: white; background: rgb(255 255 255 / .1); border: 1px solid rgb(255 255 255 / .35); transition: background-color .15s; }
        .sb-role:hover:not(:disabled) { background: rgb(255 255 255 / .22); }
        .sb-role:disabled { cursor: default; color: #12262C; background: #F2C46D; border-color: #F2C46D; }
        .sb-new { color: #F7D896; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
        .sb-bar :focus-visible { outline: 2px solid #F2C46D; outline-offset: 2px; }
    </style>
    <div role="status" class="sb-bar">
        <span>{{ __('sandbox.banner', ['hours' => \App\Sandbox\Sandboxes::hoursLabel()]) }}</span>
        @if ($switches !== [])
            <span class="sb-roles">
                <strong>{{ __('sandbox.switch') }}</strong>
                @foreach ($switches as $role => $action)
                    <form method="post" action="{{ $action }}">
                        @csrf
                        <button type="submit" class="sb-role" @disabled($role === $current)>{{ __('sandbox.roles.'.$role) }}</button>
                    </form>
                @endforeach
            </span>
        @endif
        <a class="sb-new" href="{{ rtrim((string) config('sandbox.landing_url'), '/') }}/#demo" target="_blank" rel="noopener">{{ __('sandbox.banner_new') }}</a>
    </div>
@endif
