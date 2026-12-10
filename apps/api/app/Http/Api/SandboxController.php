<?php

namespace App\Http\Api;

use App\Sandbox\Actions\ClaimSandbox;
use App\Sandbox\Sandboxes;
use App\Sandbox\SandboxExpired;
use App\Sandbox\SandboxSignIn;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Platform\Models\Academy;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * POST /api/v1/public/sandbox (no sign-in, no academy): the landing page's "Try it yourself". Answers a new
 * sandbox academy of the visitor's own with an account for each area and a one-click way into the office.
 *
 * Kept from abuse by a hidden field people leave empty (website), sandbox.rate_per_hour per address, and
 * sandbox.max_live sandboxes alive at once.
 */
final class SandboxController
{
    public function store(Request $request, ClaimSandbox $claim, Sandboxes $sandboxes): JsonResponse
    {
        if (! config('sandbox.enabled')) {
            throw new NotFoundHttpException;
        }
        $lang = in_array($request->input('lang'), ['ar', 'en'], true) ? $request->input('lang') : ($request->getPreferredLanguage(['ar', 'en']) ?? 'ar');
        app()->setLocale($lang);

        // The honeypot: a field hidden from people. Filled, it is a script; it is told no more than a person would be.
        if (filled($request->input('website'))) {
            Log::info('Sandbox refused: the hidden field was filled.', ['ip' => $request->ip()]);

            return $this->problem('sandbox-refused', __('sandbox.api.refused'), 422);
        }

        $key = 'sandbox:create:'.sha1((string) $request->ip());
        $limit = max(1, (int) config('sandbox.rate_per_hour', 3));
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $retry = RateLimiter::availableIn($key);

            return $this->problem('sandbox-rate-limited', __('sandbox.api.rate_limited', ['minutes' => (int) ceil($retry / 60)]), 429)
                ->header('Retry-After', (string) $retry);
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:120'],
            'lang' => ['nullable', 'in:ar,en'],
        ]);

        if ($sandboxes->live() >= max(0, (int) config('sandbox.max_live', 50))) {
            return $this->problem('sandbox-full', __('sandbox.api.full'), 503)->header('Retry-After', '3600');
        }

        RateLimiter::hit($key, 3600);
        $started = microtime(true);
        $sandbox = $claim->handle(['name' => $data['name'] ?? null, 'email' => $data['email'] ?? null, 'lang' => $lang]);
        Log::info('Sandbox handed out.', ['slug' => $sandbox['academy']['slug'], 'source' => $sandbox['source'], 'seconds' => round(microtime(true) - $started, 2)]);

        return response()->json(['data' => $sandbox], 201)->header('Cache-Control', 'no-store');
    }

    /**
     * POST /api/v1/public/sandbox/enter {token, role}: a fresh one-click link into the visitor's sandbox as that role
     * (the landing page asks on each click, so a link never goes stale). Refused for an unknown token (404) and an
     * expired sandbox (410); sandbox.enter_rate_per_hour per address.
     */
    public function enter(Request $request, SandboxSignIn $signIn, Sandboxes $sandboxes): JsonResponse
    {
        $lang = $request->getPreferredLanguage(['ar', 'en']) ?? 'ar';
        app()->setLocale($lang);
        $key = 'sandbox:enter-link:'.sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, max(1, (int) config('sandbox.enter_rate_per_hour', 120)))) {
            return $this->problem('sandbox-rate-limited', __('sandbox.api.busy', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]), 429);
        }
        RateLimiter::hit($key, 3600);

        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'role' => ['required', 'in:'.implode(',', SandboxSignIn::roles())],
        ]);
        $academy = Academy::query()->where('is_sandbox', true)->whereNotNull('sandbox_claimed_at')
            ->where('sandbox_token_hash', ClaimSandbox::hash($data['token']))->first();
        if ($academy === null) {
            return $this->problem('sandbox-unknown', __('sandbox.api.unknown'), 404);
        }
        $state = $sandboxes->state((string) $academy->id, fresh: true);
        if ($state === null || $state->expired()) {
            throw new SandboxExpired;
        }

        return response()->json(['data' => [
            'enter_url' => $signIn->enterUrl($academy, $data['role']),
            'expires_at' => CarbonImmutable::now()->addHours(Sandboxes::ttlHours())->toIso8601ZuluString(),
        ]])->header('Cache-Control', 'no-store');
    }

    private function problem(string $code, string $detail, int $status): JsonResponse
    {
        return response()->json([
            'type' => 'https://rattil.progma.tech/problems/'.$code,
            'title' => $detail,
            'status' => $status,
            'code' => $code,
            'detail' => $detail,
        ], $status, ['Content-Type' => 'application/problem+json', 'Cache-Control' => 'no-store']);
    }
}
