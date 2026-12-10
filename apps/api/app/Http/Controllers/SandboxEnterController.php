<?php

namespace App\Http\Controllers;

use App\Sandbox\Sandboxes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Modules\Identity\Models\User;

/**
 * GET /sandbox/enter on a sandbox's own host: the landing page's "Enter now". A short-lived signed link
 * (ClaimSandbox), good once, that signs the office's account in and opens /admin. A used, late or altered link
 * opens the sign-in page instead. Only on a sandbox (ResolveTenant refused an expired one already).
 */
final class SandboxEnterController
{
    public function __invoke(Request $request, Sandboxes $sandboxes): RedirectResponse
    {
        $login = url('/admin/login');
        if (! $request->hasValidSignature(absolute: false)
            || ! $sandboxes->current()
            || ! Cache::add('sandbox:enter:'.sha1((string) $request->query('signature')), true, now()->addMinutes((int) config('sandbox.enter_minutes', 15) + 1))) {
            return redirect()->to($login);
        }

        $user = User::query()->find((string) $request->query('user'));
        if ($user === null) {
            return redirect()->to($login);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->to(url('/admin'));
    }
}
