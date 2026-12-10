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
 * Its clock starts now. The pool is filled again in the background.
 */
final class ClaimSandbox
{
    public function __construct(
        private readonly SeedSandbox $seed,
        private readonly Sandboxes $sandboxes,
        private readonly TenantContext $tenants,
        private readonly SandboxSignIn $signIn,
    ) {}

    /**
     * @param  array{name?: ?string, email?: ?string, lang?: ?string}  $visitor
     * @return array<string, mixed> what the landing page shows
     */
    public function handle(array $visitor): array
    {
        $lang = in_array($visitor['lang'] ?? null, ['ar', 'en'], true) ? $visitor['lang'] : 'ar';
        $source = 'pool';
        $academy = $this->fromPool();
        if ($academy === null) {
            $source = 'fresh';
            $academy = $this->seed->handle();
        }

        $now = CarbonImmutable::now();
        $token = Str::random(48);
        $academy->forceFill([
            'sandbox_token_hash' => self::hash($token),
            'sandbox_claimed_at' => $now, 'sandbox_last_access_at' => $now, 'default_locale' => $lang,
            'sandbox_contact' => array_filter(['name' => $visitor['name'] ?? null, 'email' => $visitor['email'] ?? null, 'lang' => $lang]),
        ])->save();
        $this->sandboxes->forget((string) $academy->id);

        $tenant = $academy->toTenantRef();
        $domain = SeedSandbox::domain($academy->slug);
        $accounts = $this->tenants->run($tenant, function () use ($domain, $lang, $visitor) {
            $accounts = [];
            foreach (DemoAcademySeeder::ROLES as $role => $key) {
                $password = Str::password(14, symbols: false);
                $user = User::query()->where('email', "{$key}@{$domain}")->firstOrFail();
                $user->forceFill(['password' => Hash::make($password, ['rounds' => self::rounds()]), 'locale' => $lang]
                    + ($role === 'owner' && filled($visitor['name'] ?? null) ? ['name' => Str::limit((string) $visitor['name'], 80, '')] : []))->save();
                $accounts[$role] = ['id' => (string) $user->id, 'email' => $user->email, 'password' => $password];
            }

            return $accounts;
        });

        if ((int) config('sandbox.pool_size', 0) > 0) {
            FillSandboxPool::dispatch();
        }

        $base = $this->sandboxes->baseUrl($tenant);
        $panels = SandboxSignIn::PANELS;

        return [
            'academy' => ['slug' => $academy->slug, 'name' => $lang === 'en' ? $academy->name_en : $academy->name_ar],
            'urls' => ['base' => $base, 'admin' => $base.'/admin', 'teach' => $base.'/teach', 'my' => $base.'/my'],
            'accounts' => array_map(fn (string $role) => [
                'role' => $role, 'email' => $accounts[$role]['email'], 'password' => $accounts[$role]['password'],
                'login_url' => $base.'/'.$panels[$role].'/login',
                'enter_url' => $this->signIn->enterUrl($academy, $role),
            ], array_keys($accounts)),
            'token' => $token,
            'enter_url' => $this->signIn->enterUrl($academy, 'owner'),
            'ttl_hours' => Sandboxes::ttlHours(),
            'expires_at' => $now->addHours(Sandboxes::ttlHours())->toIso8601ZuluString(),
            'source' => $source,
        ];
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
