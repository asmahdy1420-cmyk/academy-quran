<?php

namespace App\Sandbox;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cloudflare Turnstile on the sandbox request: the landing page's widget token checked at siteverify before anything
 * else is done for the request. Without sandbox.turnstile.secret (local, tests) it is skipped, with one warning a process.
 * When sandbox.turnstile.hostnames is set, the widget must have been solved on one of those hosts.
 */
final class Turnstile
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private static bool $warned = false;

    public function enabled(): bool
    {
        return filled(config('sandbox.turnstile.secret'));
    }

    public function passes(?string $token, ?string $ip): bool
    {
        if (! $this->enabled()) {
            if (! self::$warned) {
                self::$warned = true;
                Log::warning('Turnstile is not configured (TURNSTILE_SECRET_KEY): sandbox requests are not checked for a captcha.');
            }

            return true;
        }
        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $answer = Http::asForm()->acceptJson()->timeout((int) config('sandbox.turnstile.timeout', 5))
                ->retry(2, 200, fn (Throwable $e) => $e instanceof ConnectionException, throw: false)
                ->post(self::VERIFY_URL, array_filter([
                    'secret' => (string) config('sandbox.turnstile.secret'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (Throwable $e) {
            Log::warning('Turnstile could not be reached.', ['error' => $e->getMessage()]);

            return false;
        }

        if (! $answer->successful() || $answer->json('success') !== true) {
            Log::info('Sandbox refused: Turnstile said no.', ['codes' => $answer->json('error-codes')]);

            return false;
        }

        $hosts = array_filter(array_map(fn ($h) => strtolower(trim($h)), explode(',', (string) config('sandbox.turnstile.hostnames', ''))));
        if ($hosts !== [] && ! in_array(strtolower((string) $answer->json('hostname')), $hosts, true)) {
            Log::info('Sandbox refused: Turnstile was solved on another host.', ['hostname' => $answer->json('hostname')]);

            return false;
        }

        return true;
    }
}
