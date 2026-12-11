<?php

namespace App\Sandbox\Actions;

use App\Sandbox\Jobs\FillSandboxPool;
use App\Sandbox\Sandboxes;
use App\Sandbox\SandboxSignIn;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoAcademySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Identity\Models\User;
use Modules\Platform\Models\Academy;
use Modules\SharedKernel\Tenancy\TenantContext;

/**
 * Hands a visitor a sandbox: one waiting in the pool if there is one (else one seeded now), its four accounts
 * (office, teacher, guardian, student) each with a new random password and a one-click sign-in link, the visitor's
 * language on them, and an access token (kept only hashed) for fresh links later (POST /api/v1/public/sandbox/enter).
 * Its clock starts when it is taken and is never moved. The pool is filled again in the background.
 * Only App\Sandbox\Jobs\SendSandboxAccess calls it outside tests: what it answers goes by email, never over HTTP.
 */
final class ClaimSandbox
{
    /** @var array<string, string> academies seeded on request (not from the pool) by this instance */
    private array $sources = [];

    public function __construct(
        private readonly SeedSandbox $seed,
        private readonly Sandboxes $sandboxes,
        private readonly TenantContext $tenants,
        private readonly SandboxSignIn $signIn,
    ) {}

    /**
     * Takes a sandbox and hands it out in one go.
     *
     * @param  array{name?: ?string, email?: ?string, lang?: ?string}  $visitor
     * @return array<string, mixed> what the email shows
     */
    public function handle(array $visitor): array
    {
        return $this->handOut($this->take(), $visitor);
    }

    /** A sandbox for one visitor: one waiting in the pool if there is one, else one seeded now. Its clock starts now. */
    public function take(): Academy
    {
        $academy = $this->fromPool();
        if ($academy === null) {
            $academy = $this->seed->handle(forPool: false);
            $academy->forceFill(['sandbox_claimed_at' => CarbonImmutable::now()])->save();
            $this->sources[(string) $academy->id] = 'fresh';
        }
        if ((int) config('sandbox.pool_size', 0) > 0) {
            FillSandboxPool::dispatch();
        }

        return $academy;
    }

    /**
     * Gives $academy (taken already) to the visitor: their language, a new random password on each of its four accounts
     * and a new access token. Called again for the same academy (a retried email), the earlier ones stop working.
     * Its clock is not moved: it expires ttl hours after it was taken.
     *
     * @param  array{name?: ?string, email?: ?string, lang?: ?string}  $visitor
     * @return array<string, mixed>
     */
    public function handOut(Academy $academy, array $visitor): array
    {
        $lang = in_array($visitor['lang'] ?? null, ['ar', 'en'], true) ? $visitor['lang'] : 'ar';
        $source = $this->sources[(string) $academy->id] ?? 'pool';
        $claimedAt = $academy->sandbox_claimed_at ?? CarbonImmutable::now();
        $token = Str::random(48);
        $academy->forceFill([
            'sandbox_token_hash' => self::hash($token),
            'sandbox_claimed_at' => $claimedAt, 'sandbox_last_access_at' => null, 'default_locale' => $lang,
            'sandbox_contact' => array_filter(['name' => $visitor['name'] ?? null, 'email' => $visitor['email'] ?? null, 'lang' => $lang]),
        ])->save();
        $this->sandboxes->forget((string) $academy->id);

        $tenant = $academy->toTenantRef();
        $domain = SeedSandbox::domain($academy->slug);
        $accounts = $this->tenants->run($tenant, function () use ($domain, $lang, $visitor) {
            $accounts = [];
            foreach (DemoAcademySeeder::ROLES as $role => $key) {
                $password = self::password();
                $user = User::query()->where('email', "{$key}@{$domain}")->firstOrFail();
                $user->forceFill(['password' => Hash::make($password, ['rounds' => self::rounds()]), 'locale' => $lang]
                    + ($role === 'owner' && filled($visitor['name'] ?? null) ? ['name' => Str::limit((string) $visitor['name'], 80, '')] : []))->save();
                $accounts[$role] = ['id' => (string) $user->id, 'email' => $user->email, 'name' => (string) $user->name, 'password' => $password];
            }

            return $accounts;
        });

        $base = $this->sandboxes->baseUrl($tenant);
        $panels = SandboxSignIn::PANELS;

        return [
            'academy' => ['slug' => $academy->slug, 'name' => $lang === 'en' ? $academy->name_en : $academy->name_ar],
            'urls' => ['base' => $base, 'admin' => $base.'/admin', 'teach' => $base.'/teach', 'my' => $base.'/my'],
            'accounts' => array_map(fn (string $role) => [
                'role' => $role, 'name' => $accounts[$role]['name'], 'email' => $accounts[$role]['email'], 'password' => $accounts[$role]['password'],
                'login_url' => $base.'/'.$panels[$role].'/login',
                'enter_url' => $this->signIn->enterUrl($academy, $role),
            ], array_keys($accounts)),
            'token' => $token,
            'enter_url' => $this->signIn->enterUrl($academy, 'owner'),
            'lang' => $lang,
            'ttl_hours' => Sandboxes::ttlHours(),
            'expires_at' => $claimedAt->addHours(Sandboxes::ttlHours())->toIso8601ZuluString(),
            'source' => $source,
        ];
    }

    /** A password read from an email and typed by hand: 14 letters and digits, none that look alike (0/O, 1/l/I). */
    public static function password(int $length = 14): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }

    /** How a sandbox's access token is kept. */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** A throwaway account's password needs no more than 10 rounds (four of them are hashed while the visitor waits). */
    private static function rounds(): int
    {
        return min(10, (int) config('hashing.bcrypt.rounds', 12));
    }

    /** The oldest sandbox waiting (and still fresh), taken so no other request gets it too. */
    private function fromPool(): ?Academy
    {
        $fresh = CarbonImmutable::now()->subHours((int) config('sandbox.pool_max_age_hours', 6));

        return DB::connection('pgsql_platform')->transaction(function () use ($fresh) {
            $academy = Academy::query()->where('is_sandbox', true)->whereNull('sandbox_claimed_at')->where('created_at', '>=', $fresh)
                ->orderBy('created_at')->lock('for update skip locked')->first();
            $academy?->forceFill(['sandbox_claimed_at' => CarbonImmutable::now()])->save();

            return $academy;
        });
    }
}
