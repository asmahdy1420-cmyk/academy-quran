<?php

namespace App\Sandbox;

use App\Sandbox\Actions\SeedSandbox;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoAcademySeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\URL;
use Modules\Identity\Models\User;
use Modules\Platform\Models\Academy;
use Modules\SharedKernel\Tenancy\TenantContext;

/**
 * Signing in to a sandbox as one of its four handed-out roles in one click: from the landing page (a signed,
 * short-lived link per role), from the banner's role switcher, the sign-in pages and the wrong-account page.
 *
 * Whatever session the browser had on the sandbox's host is ended first, then that role's demo account is signed in
 * and lands on its own panel. Only ever an account of the academy the request is for, found by its demo email.
 * Whoever entered once carries an encrypted cookie naming the sandbox: it lets them switch role there without a password.
 */
final class SandboxSignIn
{
    public const COOKIE = 'rattil_sandbox';

    /** Each role's panel. */
    public const PANELS = ['owner' => 'admin', 'teacher' => 'teach', 'guardian' => 'my', 'student' => 'my'];

    public function __construct(
        private readonly TenantContext $tenants,
        private readonly Sandboxes $sandboxes,
    ) {}

    public static function roles(): array
    {
        return array_keys(DemoAcademySeeder::ROLES);
    }

    /** The role's demo account in the sandbox the request is for (never another academy's: RLS and the sandbox's own domain). */
    public function user(string $role): ?User
    {
        $tenant = $this->tenants->current();
        $key = DemoAcademySeeder::ROLES[$role] ?? null;
        if ($tenant === null || $key === null || ! $this->sandboxes->current()) {
            return null;
        }

        return User::query()->where('email', $key.'@'.SeedSandbox::domain($tenant->slug))->first();
    }

    /** A signed one-click link into $academy as $role, good once for sandbox.enter_minutes, on that academy's host only. */
    public function enterUrl(Academy $academy, string $role): string
    {
        $path = URL::temporarySignedRoute('sandbox.enter', CarbonImmutable::now()->addMinutes((int) config('sandbox.enter_minutes', 15)),
            ['academy' => (string) $academy->id, 'role' => $role], absolute: false);

        return $this->sandboxes->baseUrl($academy->toTenantRef()).$path;
    }

    /** May this browser switch role here without a password: someone signed in to this sandbox, or who entered it from the landing page. */
    public function canSwitch(Request $request): bool
    {
        $id = $this->tenants->id();

        return $id !== null && $this->sandboxes->current()
            && (Auth::guard('web')->check() || $request->cookie(self::COOKIE) === $id);
    }

    /** Ends the browser's session here and signs $role in, onto its panel. */
    public function signIn(Request $request, string $role): RedirectResponse
    {
        $user = $this->user($role);
        if ($user === null) {
            return redirect()->to(url('/admin/login'));
        }

        $guard = Auth::guard('web');
        if ($guard->check()) {
            $guard->logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $guard->login($user);
        $request->session()->regenerate();

        Cookie::queue(Cookie::make(self::COOKIE, (string) $this->tenants->id(), 60 * 24 * 30, httpOnly: true, sameSite: 'lax'));

        return redirect()->to(url('/'.self::PANELS[$role]));
    }

    /** The role switcher's entries for a view: role => the form's action. */
    public function switches(): array
    {
        return array_combine(self::roles(), array_map(fn (string $role) => route('sandbox.switch', ['role' => $role]), self::roles()));
    }
}
