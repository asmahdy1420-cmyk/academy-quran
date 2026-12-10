{{-- Signed in with an account this panel does not take (App\Http\Middleware\AuthenticateForPanel): who, and the ways out. --}}
@php $rtl = app()->getLocale() === 'ar'; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=cairo:400,600,700,800&display=swap">
    <title>{{ __('shared::panels.wrong.title', ['area' => $area]) }}</title>
    <style>
        :root { --ink: #12262C; --muted: #4E6268; --line: #dfe7e6; --bg: #FBFAF6; --card: #fff; --brand: #176E73; --brand-ink: #fff; color-scheme: light; }
        @media (prefers-color-scheme: dark) { :root { --ink: #e8f0f0; --muted: #a3b6b8; --line: #23393d; --bg: #0c1a1d; --card: #132629; --brand: #18777b; --brand-ink: #fff; color-scheme: dark; } }
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; padding: 1rem; background: radial-gradient(60rem 30rem at 100% -10rem, color-mix(in oklab, var(--brand) 14%, transparent), transparent 70%) var(--bg); color: var(--ink); font: 16px/1.6 'Cairo', system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif; }
        main { width: 100%; max-width: 27rem; box-shadow: 0 30px 60px -32px rgb(15 76 92 / .35); background: var(--card); border: 1px solid var(--line); border-radius: 1.1rem; padding: 1.6rem 1.3rem; text-align: center; display: grid; gap: .9rem; }
        h1 { margin: 0; font-size: 1.25rem; font-weight: 800; }
        p { margin: 0; color: var(--muted); font-size: .95rem; }
        form { margin: 0; }
        .actions { display: grid; gap: .5rem; }
        button, a.btn { display: block; width: 100%; box-sizing: border-box; border-radius: .7rem; padding: .7rem 1rem; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
        button { background: var(--brand); color: var(--brand-ink); border: 1px solid var(--brand); transition: filter .15s; }
        button:hover { filter: brightness(1.08); }
        a.btn { background: transparent; color: var(--ink); border: 1px solid var(--line); }
        :focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
    </style>
</head>
<body>
<main>
    <h1>{{ __('shared::panels.wrong.title', ['area' => $area]) }}</h1>
    <p>{{ __('shared::panels.wrong.body', ['name' => $name, 'area' => $area]) }}</p>
    @if (! empty($switches))
        {{-- The app may offer accounts to go straight into (a sandbox's demo roles): label => a form's action. --}}
        @if (! empty($switchNote))<p>{{ $switchNote }}</p>@endif
        <div class="actions">
            @foreach ($switches as $label => $action)
                <form method="post" action="{{ $action }}">
                    @csrf
                    <button type="submit">{{ $label }}</button>
                </form>
            @endforeach
        </div>
    @endif
    <div class="actions">
        <form method="post" action="{{ $logout }}">
            @csrf
            <button type="submit">{{ __('shared::panels.wrong.sign_out') }}</button>
        </form>
        @if ($own)
            <a class="btn" href="{{ $own }}">{{ __('shared::panels.wrong.own', ['area' => $ownArea]) }}</a>
        @endif
    </div>
</main>
</body>
</html>
