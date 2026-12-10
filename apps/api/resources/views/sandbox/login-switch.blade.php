{{-- On a sandbox's sign-in pages, for whoever entered it from the landing page: straight in as any role, no password. --}}
@php
    $signIn = app(\App\Sandbox\SandboxSignIn::class);
@endphp
@if ($signIn->canSwitch(request()))
    <div style="margin-top: 1rem; display: grid; gap: .5rem; text-align: center;">
        <p style="margin: 0; font-size: .85rem; opacity: .8;">{{ __('sandbox.quick') }}</p>
        @foreach ($signIn->switches() as $role => $action)
            <form method="post" action="{{ $action }}" style="margin: 0;">
                @csrf
                <button type="submit" style="width: 100%; font: inherit; font-weight: 600; cursor: pointer; border: 1px solid #d97706; border-radius: .6rem; padding: .45rem .8rem; background: #fffbeb; color: #78350f;">{{ __('sandbox.enter_as.'.$role) }}</button>
            </form>
        @endforeach
    </div>
@endif
