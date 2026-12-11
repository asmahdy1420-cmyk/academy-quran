<?php

namespace App\Http\Api;

use App\Sandbox\Actions\ClaimSandbox;
use App\Sandbox\EmailClaims;
use App\Sandbox\Jobs\SendSandboxAccess;
use App\Sandbox\Sandboxes;
use App\Sandbox\SandboxExpired;
use App\Sandbox\SandboxSignIn;
use App\Sandbox\Turnstile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Modules\Platform\Models\Academy;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * POST /api/v1/public/sandbox (no sign-in, no academy): the landing page's "Try it yourself". The visitor gives a name and
 * an email; the answer is only "sent" (202) with the address masked. The sandbox and its accounts go by email only
 * (App\Sandbox\Jobs\SendSandboxAccess, queued): no password, token or sign-in link is ever in an HTTP answer.
 *
 * In order: a hidden field people leave empty (website), Cloudflare Turnstile (App\Sandbox\Turnstile), the fields
 * (an email whose domain takes mail), sandbox.rate_per_hour per address, then the email's claim together with the
 * live cap (App\Sandbox\EmailClaims): once per address ever (409), and no more than sandbox.max_live (503, the claim
 * not kept). A refusal before the claim consumes neither the claim nor the hourly allowance.
 */
final class SandboxController
{
    public function store(Request $request, EmailClaims $claims, Turnstile $turnstile): JsonResponse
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

        if (! $turnstile->passes($request->input('cf_turnstile_response'), $request->ip())) {
            return $this->problem('captcha-failed', __('sandbox.api.captcha'), 422);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'string', 'max:120', config('sandbox.email_dns', true) ? 'email:rfc,dns' : 'email:rfc'],
            'lang' => ['nullable', 'in:ar,en'],
            'tz' => ['nullable', 'string', 'max:64'],
        ], [
            'email.required' => __('sandbox.api.email_required'),
            'email.string' => __('sandbox.api.email_invalid'),
            'email.max' => __('sandbox.api.email_invalid'),
            'email.email' => __('sandbox.api.email_invalid'),
            'name.max' => __('sandbox.api.name_long'),
        ]);
        if ($validator->fails()) {
            return response()->json([
                'type' => 'https://rattil.progma.tech/problems/sandbox-invalid', 'title' => $validator->errors()->first(), 'status' => 422,
                'code' => 'sandbox-invalid', 'detail' => $validator->errors()->first(), 'errors' => $validator->errors()->toArray(),
            ], 422, ['Content-Type' => 'application/problem+json', 'Cache-Control' => 'no-store']);
        }
        $data = $validator->validated();
        $email = trim((string) $data['email']);
        $name = filled($data['name'] ?? null) ? trim((string) $data['name']) : null;

        $key = 'sandbox:create:'.sha1((string) $request->ip());
        $limit = max(1, (int) config('sandbox.rate_per_hour', 3));
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $retry = RateLimiter::availableIn($key);

            return $this->problem('sandbox-rate-limited', __('sandbox.api.rate_limited', ['minutes' => (int) ceil($retry / 60)]), 429)
                ->header('Retry-After', (string) $retry);
        }

        $claim = $claims->claim($email, $lang);
        if ($claim === 'full') {
            return $this->problem('sandbox-full', __('sandbox.api.full'), 503)->header('Retry-After', '600');
        }
        RateLimiter::hit($key, 3600);
        if ($claim === 'used') {
            return $this->problem('sandbox-email-used', __('sandbox.api.used'), 409);
        }

        $tz = $data['tz'] ?? null;
        SendSandboxAccess::dispatch($claim, $email, $name, $lang, is_string($tz) && in_array($tz, timezone_identifiers_list(), true) ? $tz : null);
        Log::info('Sandbox requested.', ['claim' => $claim, 'lang' => $lang]);

        return response()->json(['data' => [
            'status' => 'sent',
            'email' => EmailClaims::mask($email),
            'expected_minutes' => 2,
        ]], 202)->header('Cache-Control', 'no-store');
    }

    /**
     * POST /api/v1/public/sandbox/status {token}: what the landing page's box shows for the token from the email link
     * (the academy's name, its fixed end, the roles). Nothing secret. 404 unknown, 410 expired.
     */
    public function status(Request $request, Sandboxes $sandboxes): JsonResponse
    {
        $academy = $this->fromToken($request);
        if ($academy instanceof JsonResponse) {
            return $academy;
        }
        $state = $sandboxes->state((string) $academy->id, fresh: true);
        if ($state === null || $state->expired()) {
            throw new SandboxExpired;
        }
        $lang = app()->getLocale();

        return response()->json(['data' => [
            'academy' => ['name' => $lang === 'en' ? $academy->name_en : $academy->name_ar],
            'roles' => SandboxSignIn::roles(),
            'expires_at' => $state->expiresAt()?->toIso8601ZuluString(),
        ]])->header('Cache-Control', 'no-store');
    }

    /**
     * POST /api/v1/public/sandbox/enter {token, role}: a fresh one-click link into the visitor's sandbox as that role
     * (the landing page asks on each click, so a link never goes stale). Refused for an unknown token (404) and an
     * expired sandbox (410); sandbox.enter_rate_per_hour per address.
     */
    public function enter(Request $request, SandboxSignIn $signIn, Sandboxes $sandboxes): JsonResponse
    {
        $academy = $this->fromToken($request, withRole: true);
        if ($academy instanceof JsonResponse) {
            return $academy;
        }
        $state = $sandboxes->state((string) $academy->id, fresh: true);
        if ($state === null || $state->expired()) {
            throw new SandboxExpired;
        }

        return response()->json(['data' => [
            'enter_url' => $signIn->enterUrl($academy, (string) $request->input('role')),
            'expires_at' => $state->expiresAt()?->toIso8601ZuluString(),
        ]])->header('Cache-Control', 'no-store');
    }

    /** The sandbox the request's token names (sandbox.enter_rate_per_hour per address), or the problem to answer. */
    private function fromToken(Request $request, bool $withRole = false): Academy|JsonResponse
    {
        $lang = $request->getPreferredLanguage(['ar', 'en']) ?? 'ar';
        app()->setLocale($lang);
        $key = 'sandbox:enter-link:'.sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, max(1, (int) config('sandbox.enter_rate_per_hour', 120)))) {
            return $this->problem('sandbox-rate-limited', __('sandbox.api.busy', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]), 429);
        }
        RateLimiter::hit($key, 3600);

        $request->validate(['token' => ['required', 'string', 'max:200']]
            + ($withRole ? ['role' => ['required', 'in:'.implode(',', SandboxSignIn::roles())]] : []));
        $academy = Academy::query()->where('is_sandbox', true)->whereNotNull('sandbox_claimed_at')
            ->where('sandbox_token_hash', ClaimSandbox::hash((string) $request->input('token')))->first();

        return $academy ?? $this->problem('sandbox-unknown', __('sandbox.api.unknown'), 404);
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
