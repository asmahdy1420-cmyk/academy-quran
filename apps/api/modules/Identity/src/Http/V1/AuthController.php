<?php

namespace Modules\Identity\Http\V1;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Models\PersonalAccessToken;
use Modules\Identity\Models\User;
use Modules\SharedKernel\Time\LocalTimePresenter;
use Modules\SharedKernel\Time\ViewerClock;
use Modules\SharedKernel\Time\ViewerTimezone;

/** Signing in to the apps with an email (or username) and a password: a Sanctum token for the academy. */
final class AuthController
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);
        $key = 'login:'.mb_strtolower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        $user = User::query()->where('email', $data['login'])->orWhere('username', $data['login'])->first();
        if ($user === null || ! $user->isActive() || ! Hash::check($data['password'], (string) $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }
        RateLimiter::clear($key);

        $expires = CarbonImmutable::now()->addMinutes((int) config('sanctum.expiration'));
        $token = $user->createToken($data['device_name'], ['*'], $expires);
        $user->forceFill(['last_sign_in_at' => CarbonImmutable::now()])->saveQuietly();
        app(ViewerTimezone::class)->setUser($user);
        app(ViewerClock::class)->setUser($user);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => app(LocalTimePresenter::class)->present($expires),
            'user' => new UserResource($user->load('roleRecords')),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('roleRecords'));
    }

    public function updateMe(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'locale' => ['sometimes', 'nullable', 'in:ar,en'],
            'timezone' => ['sometimes', 'nullable', 'timezone:all'],
            'time_format' => ['sometimes', 'nullable', 'in:h12,h24'],
        ]);
        $user = $request->user();
        $user->update($data);

        return new UserResource($user->load('roleRecords'));
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}
