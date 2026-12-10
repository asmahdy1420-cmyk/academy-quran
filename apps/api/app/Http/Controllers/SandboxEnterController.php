<?php

namespace App\Http\Controllers;

use App\Sandbox\SandboxSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\SharedKernel\Tenancy\TenantContext;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * One click into a sandbox as one of its roles (App\Sandbox\SandboxSignIn).
 *
 * GET /sandbox/enter: the landing page's link, signed for one academy and role, short-lived and good once; a used,
 * late, altered or other academy's link opens the sign-in page instead.
 * POST /sandbox/switch/{role}: the banner's, sign-in pages' and wrong-account page's switcher, for whoever is signed
 * in to this sandbox or entered it from the landing page. Expired sandboxes never get here (ResolveTenant).
 */
final class SandboxEnterController
{
    public function enter(Request $request, SandboxSignIn $signIn, TenantContext $tenants): RedirectResponse
    {
        $role = (string) $request->query('role');
        if (! $request->hasValidSignature(absolute: false)
            || $request->query('academy') !== $tenants->id()
            || ! in_array($role, SandboxSignIn::roles(), true)
            || ! Cache::add('sandbox:enter:'.sha1((string) $request->query('signature')), true, now()->addMinutes((int) config('sandbox.enter_minutes', 15) + 1))) {
            return redirect()->to(url('/admin/login'));
        }

        return $signIn->signIn($request, $role);
    }

    public function switch(Request $request, string $role, SandboxSignIn $signIn): RedirectResponse
    {
        if (! in_array($role, SandboxSignIn::roles(), true) || ! $signIn->canSwitch($request)) {
            throw new AccessDeniedHttpException('Only inside a sandbox you entered.');
        }

        return $signIn->signIn($request, $role);
    }
}
